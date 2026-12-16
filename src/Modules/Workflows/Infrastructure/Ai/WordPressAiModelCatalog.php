<?php

/**
 * Discover selectable workflow models from connected WordPress providers.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Infrastructure\Ai;

use Closure;
use Throwable;
use WordPress\AiClient\AiClient;
use WordPress\AiClient\Providers\Models\DTO\ModelRequirements;
use WordPress\AiClient\Providers\Models\DTO\RequiredOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;

\defined('ABSPATH') || exit;

class WordPressAiModelCatalog
{
    /** @since 4.13.0 */
    public function __construct(private readonly ?Closure $registryFactory = null)
    {
    }

    /**
     * Discover metadata only; the SDK caches provider catalogs. Never generate text.
     *
     * @return array{providers: list<array{id: string, label: string, models: list<array{id: string, label: string, value: string}>}>, failedProviders: list<string>}
     * @since 4.13.0
     */
    public function getModels(): array
    {
        $result = ['providers' => [], 'failedProviders' => []];
        if ($this->registryFactory === null && ! class_exists(AiClient::class)) {
            return $result;
        }
        $registry = $this->registryFactory !== null ? ($this->registryFactory)() : AiClient::defaultRegistry();
        $requirements = new ModelRequirements([CapabilityEnum::textGeneration()], [
            new RequiredOption(OptionEnum::maxTokens(), WordPressAiClient::MAX_COMPLETION_TOKENS),
            new RequiredOption(OptionEnum::systemInstruction(), ''),
        ]);
        foreach ($registry->getRegisteredProviderIds() as $providerId) {
            try {
                if (! $registry->isProviderConfigured($providerId)) {
                    continue;
                }
                $providerClass = $registry->getProviderClassName($providerId);
                $models = [];
                foreach ($registry->findProviderModelsMetadataForSupport($providerId, $requirements) as $model) {
                    $id = $model->getId();
                    $name = $model->getName();
                    $models[] = [
                        'id' => $id,
                        'label' => $name === $id ? $id : $name . ' (' . $id . ')',
                        'value' => self::selectionValue($providerId, $id),
                    ];
                }
                if ($models === []) {
                    continue;
                }
                usort($models, static fn(array $left, array $right): int => strnatcasecmp($left['label'], $right['label']));
                $result['providers'][] = ['id' => $providerId,
                    'label' => $providerClass::metadata()->getName(), 'models' => $models];
            } catch (Throwable) {
                // One failing connection must not hide models from working providers.
                $result['failedProviders'][] = $providerId;
            }
        }
        usort($result['providers'], static fn(array $left, array $right): int => strnatcasecmp($left['label'], $right['label']));
        return $result;
    }

    /** @since 4.13.0 */
    public static function selectionValue(string $provider, string $model): string
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Stable form value, not HTML.
        return json_encode(
            ['provider' => $provider, 'model' => $model],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS
        );
    }

    /**
     * Validate several submitted selections with one catalog lookup, dropping unknown values.
     *
     * @param list<string> $values
     * @param array<string, mixed>|null $models A getModels() result to reuse, so one save discovers models once.
     * @return list<array{provider: string, model: string, label: string, providerLabel: string}>
     * @since 4.13.0
     */
    public function findSelections(array $values, ?array $models = null): array
    {
        $wanted = array_flip(array_filter($values, static fn($value): bool => is_string($value) && strlen($value) <= 2048));
        $found = [];
        foreach (($models ?? $this->getModels())['providers'] ?? [] as $provider) {
            foreach ($provider['models'] as $model) {
                if (isset($wanted[$model['value']])) {
                    $found[] = ['provider' => $provider['id'], 'model' => $model['id'], 'label' => $model['label'],
                        'providerLabel' => $provider['label']];
                }
            }
        }
        return $found;
    }

    /**
     * Validate submitted selections against currently available metadata.
     *
     * @param array<string, mixed>|null $models A getModels() result to reuse, so one save discovers models once.
     * @return array{provider: string, model: string}|null
     * @since 4.13.0
     */
    public function findSelection(string $value, ?array $models = null): ?array
    {
        if (strlen($value) > 2048) {
            return null;
        }
        foreach (($models ?? $this->getModels())['providers'] ?? [] as $provider) {
            foreach ($provider['models'] as $model) {
                if ($model['value'] === $value) {
                    return ['provider' => $provider['id'], 'model' => $model['id']];
                }
            }
        }
        return null;
    }
}
