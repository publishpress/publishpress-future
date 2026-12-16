<?php

/**
 * Models an editor may pick in the workflow chat: the configured default plus the allowed list.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Ai;

use PublishPress\Future\Modules\Settings\SettingsFacade;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiModelCatalog;

\defined('ABSPATH') || exit;

class ChatModels
{
    /** @since 4.13.0 */
    public function __construct(private readonly SettingsFacade $settings)
    {
    }

    /**
     * @return list<array{value: string, provider: string, model: string, label: string, providerLabel: string, isDefault: bool}>
     * @since 4.13.0
     */
    public function options(): array
    {
        $default = ['provider' => $this->settings->getAiWorkflowProvider(), 'model' => $this->settings->getAiWorkflowModel()];
        $meta = $this->settings->getAiWorkflowModelMeta();
        $options = [$this->option(
            $default['provider'],
            $default['model'],
            ($meta['label'] ?? '') !== '' ? $meta['label'] : $default['model'],
            true,
            $meta['providerLabel'] ?? ''
        )];
        foreach ($this->settings->getAiWorkflowAllowedModels() as $item) {
            $option = $this->option($item['provider'], $item['model'], $item['label'], false, $item['providerLabel'] ?? '');
            if ($option['value'] !== $options[0]['value']) {
                $options[$option['value']] = $option;
            }
        }
        return array_values($options);
    }

    /**
     * Never trust the browser: only a listed option is accepted.
     *
     * @return array{provider: string, model: string}|null
     * @since 4.13.0
     */
    public function resolve(string $value): ?array
    {
        foreach ($this->options() as $option) {
            if ($option['value'] === $value) {
                return ['provider' => $option['provider'], 'model' => $option['model']];
            }
        }
        return null;
    }

    /**
     * @return array{value: string, provider: string, model: string, label: string, providerLabel: string, isDefault: bool}
     * @since 4.13.0
     */
    private function option(string $provider, string $model, string $label, bool $isDefault, string $providerLabel = ''): array
    {
        return ['value' => WordPressAiModelCatalog::selectionValue($provider, $model), 'provider' => $provider,
            'model' => $model, 'label' => $label, 'providerLabel' => $providerLabel, 'isDefault' => $isDefault];
    }
}
