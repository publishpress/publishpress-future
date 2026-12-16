<?php

/**
 * Verify native AI requests, budgets, and errors without using provider credits.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Infrastructure\Ai;

use PHPUnit\Framework\TestCase;
use PublishPress\Future\Modules\Workflows\Domain\Ai\LanguageModelLimitException;
use PublishPress\Future\Modules\Workflows\Domain\Ai\LanguageModelQuotaException;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiClient;
use RuntimeException;
use WP_Error;

class WordPressAiClientTest extends TestCase
{
    private object $builder;
    private array $inputs = [];
    private array $models = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->inputs = $this->models = [];
        $this->builder = new class {
            public array $options = [];
            public int $generations = 0;
            public bool $supported = true;
            public bool $truncated = false;
            public string $content = "```yaml\nversion: 1\n```";
            public ?WP_Error $error = null;

            public function using_system_instruction($value): self { $this->options['system'] = $value; return $this; }
            public function using_model($value): self { $this->options['model'] = $value; return $this; }
            public function using_max_tokens($value): self { $this->options['tokens'] = $value; return $this; }
            public function using_request_options($value): self { $this->options['request'] = $value; return $this; }
            public function is_supported_for_text_generation(): bool { return $this->supported; }

            public function generate_text_result(): object
            {
                $this->generations++;
                if ($this->error !== null) { return $this->error; }
                return new class ($this->content, $this->truncated) {
                    public function __construct(private string $text, private bool $truncated) {}
                    public function toText(): string { return $this->text; }
                    public function getCandidates(): array
                    {
                        return [new class ($this->truncated) {
                            public function __construct(private bool $truncated) {}
                            public function getFinishReason(): object { return $this; }
                            public function isLength(): bool { return $this->truncated; }
                        }];
                    }
                };
            }
        };
    }

    private function client(): WordPressAiClient
    {
        return new WordPressAiClient(function ($input) {
            $this->inputs[] = $input;
            return $this->builder;
        }, function ($model) {
            $this->models[] = $model;
            return (object) ['id' => $model];
        });
    }

    private function messages(): array
    {
        return [['role' => 'system', 'content' => 'Return YAML.'], ['role' => 'user', 'content' => 'Review posts.']];
    }

    public function testShouldUseNativeGenerationWithExactModelAndBoundedOutput(): void
    {
        $this->assertSame('version: 1', $this->client()->complete($this->messages(), 'gpt-4.1-mini'));
        $this->assertSame(['Review posts.'], $this->inputs);
        $this->assertSame(['gpt-4.1-mini'], $this->models);
        $this->assertSame('Return YAML.', $this->builder->options['system']);
        $this->assertSame(2048, $this->builder->options['tokens']);
        $this->assertSame(45.0, $this->builder->options['request']->getTimeout());
        $this->assertSame(0, $this->builder->options['request']->getMaxRedirects());
        $this->assertSame(1, $this->builder->generations);
    }

    public function testShouldRejectOversizedInputBeforeCallingTheNativeClient(): void
    {
        try {
            $this->client()->complete([
                ['role' => 'system', 'content' => str_repeat('a', 10000)],
                ['role' => 'user', 'content' => str_repeat('b', WordPressAiClient::MAX_PROMPT_BYTES - 9999)],
            ], 'model');
            $this->fail('Oversized prompts must be rejected before generation.');
        } catch (LanguageModelLimitException $error) {
            $this->assertFalse($error->outputLimitReached);
        }
        $this->assertSame([], $this->inputs);
        $this->assertSame(0, $this->builder->generations);
    }

    public function testShouldHonorConfiguredPromptLimit(): void
    {
        $client = new WordPressAiClient(
            fn() => $this->builder,
            static fn($model) => (object) ['id' => $model],
            64 * 1024
        );
        $this->assertSame('version: 1', $client->complete([
            ['role' => 'user', 'content' => str_repeat('a', 50 * 1024)],
        ], 'model'));
        $this->expectException(LanguageModelLimitException::class);
        $client->complete([['role' => 'user', 'content' => str_repeat('a', 65 * 1024)]], 'model');
    }

    public function testShouldNotGenerateOrFallBackWhenTheSelectedModelIsUnsupported(): void
    {
        $this->builder->supported = false;
        try {
            $this->client()->complete($this->messages(), 'specific-model');
            $this->fail('Unsupported models must not generate.');
        } catch (RuntimeException $error) {
            $this->assertSame('The language model request failed.', $error->getMessage());
        }
        $this->assertSame(['specific-model'], $this->models);
        $this->assertSame(0, $this->builder->generations);
    }

    public function testShouldRejectTruncatedResultsWithoutRetrying(): void
    {
        $this->builder->truncated = true;
        try {
            $this->client()->complete($this->messages(), 'model');
            $this->fail('Truncated results must not be compiled.');
        } catch (LanguageModelLimitException $error) {
            $this->assertTrue($error->outputLimitReached);
        }
        $this->assertSame(1, $this->builder->generations);
    }

    public function testShouldTranslateNativeTokenLimitErrors(): void
    {
        $this->builder->error = new WP_Error('wp_ai_client_token_limit_reached', 'Private details');
        $this->expectException(LanguageModelLimitException::class);
        $this->client()->complete($this->messages(), 'model');
    }

    public function testShouldExplainQuotaWithoutExposingProviderDetails(): void
    {
        $this->builder->error = new WP_Error('wp_ai_client_client_error', 'You exceeded your current quota. Private details.',
            ['status' => 429]);
        $this->expectException(LanguageModelQuotaException::class);
        $this->expectExceptionMessage('The language model API account has no available credit.');
        $this->client()->complete($this->messages(), 'model');
    }

    public function testShouldHideOtherProviderErrorDetails(): void
    {
        $this->builder->error = new WP_Error('wp_ai_client_client_error', 'Private provider details', ['status' => 400]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The language model request failed.');
        $this->client()->complete($this->messages(), 'model');
    }

    public function testShouldRecognizeTheNativeAdapterNoCreditsRemainingMessage(): void
    {
        $this->builder->error = new WP_Error(
            'prompt_client_error',
            'Too Many Requests (429) - You have no credits remaining. Add credits to continue using the API.',
            ['status' => 429]
        );
        $this->expectException(LanguageModelQuotaException::class);
        $this->client()->complete($this->messages(), 'model');
    }

    public function testShouldNotTreatTemporaryRateLimitsAsExhaustedCredit(): void
    {
        $this->builder->error = new WP_Error('wp_ai_client_client_error', 'Rate limit reached. Private details.',
            ['status' => 429]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The language model request failed.');
        $this->client()->complete($this->messages(), 'model');
    }

    public function testShouldRespectWordPressPromptPrevention(): void
    {
        add_filter('wp_ai_client_prevent_prompt', '__return_true');
        try {
            $this->assertFalse((new WordPressAiClient())->isAvailable());
        } finally {
            remove_filter('wp_ai_client_prevent_prompt', '__return_true');
        }
    }

    private function jsonBuilder(bool $jsonSupported): object
    {
        return new class ($jsonSupported) {
            public array $options = [];
            public int $generations = 0;
            public bool $json = false;
            public function __construct(private bool $jsonSupported) {}
            public function using_system_instruction($value): self { $this->options['system'] = $value; return $this; }
            public function using_model($value): self { $this->options['model'] = $value; return $this; }
            public function using_max_tokens($value): self { return $this; }
            public function using_request_options($value): self { return $this; }
            public function as_json_response(): self { $this->json = true; return $this; }
            public function is_supported_for_text_generation(): bool { return ! $this->json || $this->jsonSupported; }
            public function generate_text_result(): object
            {
                $this->generations++;
                return new class {
                    public function toText(): string { return '{"type": "answer", "message": "Hi"}'; }
                    public function getCandidates(): array { return []; }
                };
            }
        };
    }

    public function testShouldRequestJsonOutputWhenTheModelSupportsIt(): void
    {
        $builders = [];
        $models = 0;
        $jsonSupported = true;
        $factory = function () use (&$builders, &$jsonSupported) {
            return $builders[] = $this->jsonBuilder($jsonSupported);
        };
        $client = new WordPressAiClient($factory, static function ($model) use (&$models) {
            $models++;
            return (object) ['id' => $model];
        });
        $this->assertSame('{"type": "answer", "message": "Hi"}', $client->complete($this->messages(), 'model'));
        $this->assertCount(1, $builders);
        $this->assertTrue($builders[0]->json);
        $this->assertSame(1, $builders[0]->generations);

        // Without JSON support the same model is used without JSON mode, and resolved only once.
        $builders = [];
        $jsonSupported = false;
        $client->complete($this->messages(), 'model');
        $this->assertCount(2, $builders);
        $this->assertSame(0, $builders[0]->generations);
        $this->assertFalse($builders[1]->json);
        $this->assertSame(1, $builders[1]->generations);
        $this->assertSame(2, $models);
    }

    public function testShouldPassTheSelectedProviderWithoutFallingBack(): void
    {
        $pairs = [];
        $client = new WordPressAiClient(fn() => $this->builder, static function ($model, $provider) use (&$pairs) {
            $pairs[] = [$provider, $model];
            return (object) ['id' => $model];
        });
        $client->complete($this->messages(), 'shared-model', 'selected-provider');
        $this->assertSame([['selected-provider', 'shared-model']], $pairs);
        $this->assertSame(1, $this->builder->generations);
    }
}
