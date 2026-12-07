<?php

namespace Tests\Modules\Workflows\Services;

use PublishPress\Future\Core\DI\Container as DIContainer;
use PublishPress\Future\Core\DI\ServicesAbstract;
use PublishPress\Future\Modules\Settings\HooksAbstract as SettingsHooksAbstract;
use PublishPress\Future\Modules\Workflows\Services\WorkflowAiDraftDebug;
use PublishPress\Future\Modules\Workflows\Services\WorkflowAiStepCatalog;
use WP_REST_Request;
use lucatume\WPBrowser\TestCase\WPTestCase;

class WorkflowAiDraftDebugTest extends WPTestCase
{
    public function testGroupsCatalogByElementaryType(): void
    {
        $grouped = WorkflowAiStepCatalog::groupByElementaryType([
            ['name' => 't1', 'elementaryType' => 'trigger'],
            ['name' => 'a1', 'elementaryType' => 'action'],
            ['name' => 's1', 'elementaryType' => 'advanced'],
        ]);

        $this->assertCount(1, $grouped['trigger']);
        $this->assertCount(1, $grouped['action']);
        $this->assertCount(1, $grouped['advanced']);
    }

    public function testShouldCollectRequiresDebugFlag(): void
    {
        $adminId = self::factory()->user->create(['role' => 'administrator']);
        wp_set_current_user($adminId);

        $hooks = DIContainer::getInstance()->get(ServicesAbstract::HOOKS);
        $request = new WP_REST_Request('POST', '/workflows/ai-draft');
        $request->set_param('debug', false);

        add_filter(SettingsHooksAbstract::FILTER_WORKFLOW_AI_DEBUG_ENABLED, '__return_true');

        $this->assertFalse(WorkflowAiDraftDebug::shouldCollect($hooks, $request));

        $request->set_param('debug', true);

        $this->assertTrue(WorkflowAiDraftDebug::shouldCollect($hooks, $request));

        remove_filter(SettingsHooksAbstract::FILTER_WORKFLOW_AI_DEBUG_ENABLED, '__return_true');
    }

    public function testShouldCollectRequiresWorkflowAiDebugSetting(): void
    {
        $adminId = self::factory()->user->create(['role' => 'administrator']);
        wp_set_current_user($adminId);

        $hooks = DIContainer::getInstance()->get(ServicesAbstract::HOOKS);
        $request = new WP_REST_Request('POST', '/workflows/ai-draft');
        $request->set_param('debug', true);

        add_filter(SettingsHooksAbstract::FILTER_WORKFLOW_AI_DEBUG_ENABLED, '__return_false');

        $this->assertFalse(WorkflowAiDraftDebug::shouldCollect($hooks, $request));
        $this->assertFalse(WorkflowAiDraftDebug::isWorkflowAiDebugEnabled($hooks));

        remove_filter(SettingsHooksAbstract::FILTER_WORKFLOW_AI_DEBUG_ENABLED, '__return_false');
    }
}