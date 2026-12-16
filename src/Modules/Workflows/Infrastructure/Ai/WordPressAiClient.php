<?php

/**
 * Generate blueprints using WordPress's connected AI providers.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Infrastructure\Ai;

use Closure;
use PublishPress\Future\Modules\Workflows\Domain\Ai\LanguageModelLimitException;
use PublishPress\Future\Modules\Workflows\Domain\Ai\LanguageModelQuotaException;
use PublishPress\Future\Modules\Workflows\Interfaces\LanguageModelClientInterface;
use RuntimeException;
use Throwable;
use WordPress\AiClient\AiClient;
use WordPress\AiClient\Providers\Http\DTO\RequestOptions;

\defined('ABSPATH') || exit;

class WordPressAiClient implements LanguageModelClientInterface
{
    public const MAX_COMPLETION_TOKENS = 2048;
    public const MAX_PROMPT_BYTES = 49152;

    /** @since 4.13.0 */
    public function __construct(
        private readonly ?Closure $promptFactory = null,
        private readonly ?Closure $modelResolver = null,
        private readonly int $maxPromptBytes = self::MAX_PROMPT_BYTES
    ) {
    }

    /**
     * Check local configuration without generating text or discovering models.
     *
     * @since 4.13.0
     */
    public function isAvailable(): bool
    {
        if ($this->promptFactory !== null) {
            return true;
        }
        if (! function_exists('wp_ai_client_prompt') || ! wp_supports_ai() || ! class_exists(AiClient::class)) {
            return false;
        }
        if (apply_filters('wp_ai_client_prevent_prompt', false, wp_ai_client_prompt(''))) {
            return false;
        }
        $registry = AiClient::defaultRegistry();
        foreach ($registry->getRegisteredProviderIds() as $providerId) {
            if ($registry->isProviderConfigured($providerId)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<int, array<string, mixed>> $messages
     * @since 4.13.0
     */
    public function complete(array $messages, string $model, string $provider = ''): string
    {
        $system = $user = '';
        $promptBytes = 0;
        // The prompt builder takes one user text, so earlier turns are sent as a labeled transcript.
        $hasHistory = in_array('assistant', array_column($messages, 'role'), true);
        foreach ($messages as $message) {
            $content = $message['content'] ?? null;
            if (! is_string($content)) {
                throw new LanguageModelLimitException();
            }
            $promptBytes += strlen($content);
            if (($message['role'] ?? '') === 'system') {
                $system .= $content . "\n";
            } elseif (($message['role'] ?? '') === 'user') {
                $user .= ($hasHistory ? "[User]\n" : '') . $content . "\n";
            } elseif (($message['role'] ?? '') === 'assistant') {
                $user .= "[Assistant]\n" . $content . "\n";
            } else {
                throw new RuntimeException('Unsupported workflow prompt role.');
            }
        }
        if ($promptBytes > $this->maxPromptBytes) {
            throw new LanguageModelLimitException();
        }
        if (! $this->isAvailable()) {
            throw new RuntimeException('No WordPress AI connection is available.');
        }

        try {
            $options = new RequestOptions();
            $options->setTimeout(45);
            $options->setMaxRedirects(0);
            $resolved = $this->resolveModel($model, $provider);
            $build = function (bool $json) use ($user, $system, $resolved, $options): array {
                $builder = $this->promptFactory !== null
                    ? ($this->promptFactory)(trim($user)) : wp_ai_client_prompt(trim($user));
                $builder = $builder->using_system_instruction(trim($system))
                    ->using_model($resolved)
                    ->using_max_tokens(self::MAX_COMPLETION_TOKENS)
                    ->using_request_options($options);
                // Every workflow reply is one JSON object. Ask for the provider's JSON mode where the client has it.
                if ($json && is_callable([$builder, 'as_json_response'])) {
                    return [$builder->as_json_response(), true];
                }
                return [$builder, false];
            };
            [$builder, $json] = $build(true);
            if ($json && ! $builder->is_supported_for_text_generation()) {
                // The model does not offer JSON output; the prompt still asks for JSON.
                [$builder] = $build(false);
            }
            if (! $builder->is_supported_for_text_generation()) {
                throw new RuntimeException('The selected model is unavailable on the WordPress AI connection.');
            }
            $result = $builder->generate_text_result();
        } catch (Throwable $exception) {
            throw new RuntimeException('The language model request failed.', 0, $exception);
        }

        if (is_wp_error($result)) {
            if (str_ends_with((string) $result->get_error_code(), '_token_limit_reached')) {
                throw new LanguageModelLimitException(true);
            }
            $data = $result->get_error_data();
            $status = is_array($data) ? ($data['status'] ?? 0) : 0;
            $quotaPattern = '/insufficient_quota|credit_balance_exhausted|billing_hard_limit_reached'
                . '|exceeded.{0,30}quota|quota.{0,30}(?:exceeded|exhausted)'
                . '|credit.{0,30}(?:exhausted|insufficient)'
                . '|(?:no|insufficient|out of) credits?\b|credits? (?:balance )?(?:is )?(?:empty|depleted)/i';
            if (
                $status === 402 || ($status === 429
                && preg_match($quotaPattern, $result->get_error_message()) === 1)
            ) {
                throw new LanguageModelQuotaException();
            }
            throw new RuntimeException('The language model request failed.');
        }
        foreach ($result->getCandidates() as $candidate) {
            if ($candidate->getFinishReason()->isLength()) {
                throw new LanguageModelLimitException(true);
            }
        }
        $content = $result->toText();
        if (trim($content) === '') {
            throw new RuntimeException('The language model returned an empty response.');
        }
        if (preg_match('/\A\s*```(?:yaml|yml|json)?[ \t]*\R(.*?)\R```\s*\z/s', $content, $matches) === 1) {
            return trim($matches[1]);
        }
        return $content;
    }

    /**
     * Select the exact configured model; never fall back to a different billed model.
     *
     * @since 4.13.0
     */
    private function resolveModel(string $model, string $provider): object
    {
        if ($this->modelResolver !== null) {
            return ($this->modelResolver)($model, $provider);
        }
        $registry = AiClient::defaultRegistry();
        $providers = $provider !== '' ? [$provider] : $registry->getRegisteredProviderIds();
        foreach ($providers as $providerId) {
            if (! $registry->isProviderConfigured($providerId)) {
                continue;
            }
            try {
                $instance = $registry->getProviderModel($providerId, $model);
                if ($instance->metadata()->getId() === $model) {
                    return $instance;
                }
            } catch (Throwable) {
                continue;
            }
        }
        throw new RuntimeException('The selected model is unavailable on the WordPress AI connection.');
    }
}
