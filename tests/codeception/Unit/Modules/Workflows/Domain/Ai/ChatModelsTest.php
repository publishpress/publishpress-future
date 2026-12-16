<?php

/**
 * Verify the chat only offers, and accepts, the default model and the allowed list.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Ai;

use Codeception\Test\Unit;
use PublishPress\Future\Modules\Settings\SettingsFacade;
use PublishPress\Future\Modules\Workflows\Domain\Ai\ChatModels;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiModelCatalog;

class ChatModelsTest extends Unit
{
    private function settings(array $allowed): SettingsFacade
    {
        $settings = $this->createMock(SettingsFacade::class);
        $settings->method('getAiWorkflowModel')->willReturn('main');
        $settings->method('getAiWorkflowProvider')->willReturn('acme');
        $settings->method('getAiWorkflowModelMeta')->willReturn(['label' => 'Main (main)', 'providerLabel' => 'Acme']);
        $settings->method('getAiWorkflowAllowedModels')->willReturn($allowed);
        return $settings;
    }

    public function test_should_list_the_default_first_without_duplicates(): void
    {
        $models = new ChatModels($this->settings([
            ['provider' => 'acme', 'model' => 'main', 'label' => 'Main', 'providerLabel' => 'Acme'],
            ['provider' => 'acme', 'model' => 'fast', 'label' => 'Fast (fast)', 'providerLabel' => 'Acme'],
        ]));
        $options = $models->options();
        $this->assertSame(['main', 'fast'], array_column($options, 'model'));
        $this->assertSame('Main (main)', $options[0]['label']);
        $this->assertTrue($options[0]['isDefault']);
        $this->assertFalse($options[1]['isDefault']);
    }

    public function test_should_resolve_only_listed_models(): void
    {
        $models = new ChatModels($this->settings([
            ['provider' => 'acme', 'model' => 'fast', 'label' => 'Fast', 'providerLabel' => ''],
        ]));
        $this->assertSame(
            ['provider' => 'acme', 'model' => 'fast'],
            $models->resolve(WordPressAiModelCatalog::selectionValue('acme', 'fast'))
        );
        $this->assertNull($models->resolve(WordPressAiModelCatalog::selectionValue('acme', 'secret')));
        $this->assertNull($models->resolve('not json'));
    }
}
