<?php

/**
 * Link site administrators to native AI provider setup.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Infrastructure\Ai;

use WordPress\AiClient\AiClient;

\defined('ABSPATH') || exit;

class WordPressAiSetup
{
    /**
     * @param array<string, mixed>|null $plugins Optional installed-plugin inventory.
     * @return array{url: string, label: string}
     * @since 4.13.0
     */
    public function getAction(?array $plugins = null): array
    {
        if ($plugins === null) {
            if (! function_exists('get_plugins')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            $plugins = get_plugins();
        }
        $hasAdapter = class_exists(AiClient::class)
            && AiClient::defaultRegistry()->getRegisteredProviderIds() !== [];
        foreach (array_keys($plugins) as $file) {
            if (str_starts_with($file, 'ai-provider-for-')) {
                $hasAdapter = true;
            }
        }
        if (! $hasAdapter && current_user_can('install_plugins')) {
            return [
                'url' => add_query_arg([
                    'action' => 'install-plugin',
                    'plugin' => 'ai-provider-for-openai',
                    '_wpnonce' => wp_create_nonce('install-plugin_ai-provider-for-openai'),
                ], self_admin_url('update.php')),
                'label' => __('Install OpenAI adapter', 'post-expirator'),
            ];
        }
        return ['url' => admin_url('options-connectors.php'),
            'label' => __('Open WordPress Connections', 'post-expirator')];
    }
}
