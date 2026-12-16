<?php

/**
 * Verify provider setup links without installing plugins or exposing credentials.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Infrastructure\Ai;

use lucatume\WPBrowser\TestCase\WPTestCase;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiSetup;

class WordPressAiSetupTest extends WPTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
    }

    public function testShouldOfferTheOfficialAdapterInstallerWhenNoAdapterIsInstalled(): void
    {
        $action = (new WordPressAiSetup())->getAction([]);
        $this->assertSame('Install OpenAI adapter', $action['label']);
        $this->assertStringContainsString('action=install-plugin', $action['url']);
        $this->assertStringContainsString('plugin=ai-provider-for-openai', $action['url']);
        $this->assertStringContainsString('_wpnonce=', $action['url']);
        parse_str(wp_parse_url($action['url'], PHP_URL_QUERY), $query);
        $this->assertSame('ai-provider-for-openai', $query['plugin']);
        $this->assertNotFalse(wp_verify_nonce($query['_wpnonce'], 'install-plugin_ai-provider-for-openai'));
    }

    public function testShouldLinkToConnectionsForAnInstalledInactiveAdapter(): void
    {
        $action = (new WordPressAiSetup())->getAction(['ai-provider-for-openai/plugin.php' => []]);
        $this->assertSame('Open WordPress Connections', $action['label']);
        $this->assertSame(admin_url('options-connectors.php'), $action['url']);
    }

    public function testShouldNotOfferInstallationToUsersWithoutInstallationPermission(): void
    {
        wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));
        $this->assertSame('Open WordPress Connections', (new WordPressAiSetup())->getAction([])['label']);
    }

    public function testShouldRenderSetupInsteadOfCustomCredentialFields(): void
    {
        $showSideBar = false;
        ob_start();
        include dirname(__DIR__, 7) . '/src/Views/menu-advanced.php';
        $markup = ob_get_clean();
        $this->assertStringNotContainsString('future-ai-workflow-api-key', $markup);
        $this->assertStringNotContainsString('future-ai-workflow-base-url', $markup);
        $this->assertStringContainsString('future-ai-workflow-model', $markup);
        $this->assertStringContainsString('future-ai-workflow-model-picker', $markup);
        $this->assertStringContainsString('<select id="future-ai-workflow-model"', $markup);
        $this->assertStringContainsString(esc_url((new WordPressAiSetup())->getAction()['url']), $markup);
    }
}
