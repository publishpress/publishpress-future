<?php

/**
 * Verifies AI settings saves using WordPress sanitization and in-memory storage.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Settings;

use PHPUnit\Framework\TestCase;
use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Framework\WordPress\Facade\OptionsFacade;
use PublishPress\Future\Modules\Settings\Controllers\Controller;
use PublishPress\Future\Modules\Settings\SettingsFacade;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiModelCatalog;
use ReflectionMethod;

class AiWorkflowSettingsTest extends TestCase
{
    private array $values = [];

    private array $autoload = [];

    private array $originalPost;

    private SettingsFacade $settings;

    private Controller $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalPost = $_POST;
        $hooks = $this->createMock(HookableInterface::class);
        $hooks->method('applyFilters')->willReturnCallback(static fn($name, $value) => $value);
        $options = $this->createMock(OptionsFacade::class);
        $options->method('getOption')->willReturnCallback(fn($name, $default = false) => $this->values[$name] ?? $default);
        $options->method('updateOption')->willReturnCallback(function ($name, $value, $autoload = null) {
            $this->values[$name] = $value;
            $this->autoload[$name] = $autoload;
            return true;
        });
        $options->method('deleteOption')->willReturnCallback(function ($name) {
            unset($this->values[$name]);
            return true;
        });
        $this->settings = new SettingsFacade($hooks, $options, []);
        $emptyFactory = static fn() => null;
        $catalog = $this->createMock(WordPressAiModelCatalog::class);
        $catalog->method('findSelection')->willReturnCallback(static function ($value) {
            return $value === WordPressAiModelCatalog::selectionValue('openai', 'gpt-4.1-mini')
                ? ['provider' => 'openai', 'model' => 'gpt-4.1-mini'] : null;
        });
        $this->controller = new Controller(
            $hooks,
            $this->settings,
            $emptyFactory,
            $emptyFactory,
            null,
            $emptyFactory,
            $this->createMock(LoggerInterface::class),
            $catalog
        );
    }

    protected function tearDown(): void
    {
        $_POST = $this->originalPost;
        parent::tearDown();
    }

    public function testShouldSaveTheModelAndIgnoreLegacyCredentialFields(): void
    {
        $this->save([
            'future-ai-workflow-base-url' => 'https://api.openai.com/v1/',
            'future-ai-workflow-model' => WordPressAiModelCatalog::selectionValue('openai', 'gpt-4.1-mini'),
            'future-ai-workflow-api-key' => 'test-private-key',
        ]);

        $this->assertSame('https://api.openai.com/v1', $this->settings->getAiWorkflowBaseUrl());
        $this->assertSame('gpt-4.1-mini', $this->settings->getAiWorkflowModel());
        $this->assertSame('openai', $this->settings->getAiWorkflowProvider());
        $this->assertSame('', $this->settings->getAiWorkflowApiKey());
        $this->assertArrayNotHasKey(SettingsFacade::OPTION_AI_WORKFLOW_API_KEY, $this->values);
        $this->assertArrayNotHasKey(SettingsFacade::OPTION_AI_WORKFLOW_BASE_URL, $this->values);
        $this->assertStringNotContainsString('test-private-key', wp_json_encode($this->settings->getAdvancedSettings()));
    }

    public function testShouldKeepTheSavedKeyWhenTheFieldIsBlank(): void
    {
        $this->settings->setAiWorkflowApiKey('existing-private-key');
        $this->save(['future-ai-workflow-api-key' => '']);

        $this->assertSame('existing-private-key', $this->settings->getAiWorkflowApiKey());
        $this->assertTrue($this->settings->getAiWorkflowApiKeyConfigured());
    }

    public function testShouldIgnoreTheRetiredKeyCheckbox(): void
    {
        $this->settings->setAiWorkflowApiKey('existing-private-key');
        $this->save(['future-ai-workflow-clear-key' => '1']);

        $this->assertSame('existing-private-key', $this->settings->getAiWorkflowApiKey());
    }

    public function testShouldPreserveTheEndpointWhenAnUnsafeUrlIsSubmitted(): void
    {
        $this->settings->setAiWorkflowBaseUrl('https://api.openai.com/v1');
        $this->save(['future-ai-workflow-base-url' => 'https://user:password@api.openai.com/v1']);

        $this->assertSame('https://api.openai.com/v1', $this->settings->getAiWorkflowBaseUrl());
        $this->assertSame('gpt-4.1-mini', $this->settings->getAiWorkflowModel());
    }

    public function testShouldIgnoreLegacyEndpointChanges(): void
    {
        $this->save(['future-ai-workflow-base-url' => 'https://other.example/v1']);
        $this->assertArrayNotHasKey(SettingsFacade::OPTION_AI_WORKFLOW_BASE_URL, $this->values);
    }

    public function testShouldPreserveTheSavedSelectionWhenModelsAreUnavailableOrTamperedWith(): void
    {
        $this->settings->setAiWorkflowModel('saved-model');
        $this->settings->setAiWorkflowProvider('saved-provider');
        foreach ([[], ['future-ai-workflow-model' => ''], ['future-ai-workflow-model' => 'unlisted-model'],
            ['future-ai-workflow-model' => WordPressAiModelCatalog::selectionValue('unknown', 'gpt-4.1-mini')]] as $post) {
            $this->save($post);
            $this->assertSame('saved-model', $this->settings->getAiWorkflowModel());
            $this->assertSame('saved-provider', $this->settings->getAiWorkflowProvider());
        }
    }

    private function save(array $post): void
    {
        $_POST = $post;
        // Exercise the AI save handler without processFormSubmission() redirecting and exiting PHPUnit.
        (new ReflectionMethod(Controller::class, 'saveAiWorkflowSettings'))->invoke($this->controller);
    }
}
