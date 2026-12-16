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

    public function testShouldClampPromptSizeAndDefaultInvalidValues(): void
    {
        $this->assertSame(48, $this->settings->getAiWorkflowMaxPromptKb());
        foreach ([['12', 32], ['900', 512], ['96', 96], ['invalid', 48]] as [$value, $expected]) {
            $this->save(['future-ai-workflow-max-prompt-kb' => $value]);
            $this->assertSame($expected, $this->settings->getAiWorkflowMaxPromptKb());
        }
        $this->values[SettingsFacade::OPTION_AI_WORKFLOW_MAX_PROMPT_KB] = 'invalid';
        $this->assertSame(48, $this->settings->getAiWorkflowMaxPromptKb());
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

    public function testShouldDiscoverModelsOnlyOncePerSave(): void
    {
        $models = ['providers' => [['id' => 'openai', 'label' => 'OpenAI', 'models' => [['id' => 'gpt-4.1-mini',
            'label' => 'GPT', 'value' => WordPressAiModelCatalog::selectionValue('openai', 'gpt-4.1-mini')]]]],
            'failedProviders' => []];
        $catalog = $this->getMockBuilder(WordPressAiModelCatalog::class)->onlyMethods(['getModels'])->getMock();
        $catalog->expects($this->once())->method('getModels')->willReturn($models);
        $hooks = $this->createMock(HookableInterface::class);
        $emptyFactory = static fn() => null;
        $this->controller = new Controller($hooks, $this->settings, $emptyFactory, $emptyFactory, null, $emptyFactory,
            $this->createMock(LoggerInterface::class), $catalog);
        $value = WordPressAiModelCatalog::selectionValue('openai', 'gpt-4.1-mini');
        $this->save([
            'future-ai-workflow-model' => $value,
            'future-ai-workflow-allowed-models-loaded' => '1',
            'future-ai-workflow-allowed-models' => [$value, 'unknown'],
        ]);
        $this->assertSame('gpt-4.1-mini', $this->settings->getAiWorkflowModel());
        $this->assertSame('openai', $this->settings->getAiWorkflowProvider());
        $this->assertSame(['gpt-4.1-mini'], array_column($this->settings->getAiWorkflowAllowedModels(), 'model'));
    }

    /**
     * Use a catalog whose discovery returns these providers, by id, with their model ids.
     *
     * @param array<string, list<string>> $providers
     * @param list<string> $failed
     */
    private function useCatalog(array $providers, array $failed = []): void
    {
        $models = ['providers' => [], 'failedProviders' => $failed];
        foreach ($providers as $id => $ids) {
            $models['providers'][] = ['id' => $id, 'label' => ucfirst($id), 'models' => array_map(
                static fn(string $model): array => ['id' => $model, 'label' => $model,
                    'value' => WordPressAiModelCatalog::selectionValue($id, $model)],
                $ids
            )];
        }
        $catalog = $this->getMockBuilder(WordPressAiModelCatalog::class)->onlyMethods(['getModels'])->getMock();
        $catalog->method('getModels')->willReturn($models);
        $hooks = $this->createMock(HookableInterface::class);
        $emptyFactory = static fn() => null;
        $this->controller = new Controller($hooks, $this->settings, $emptyFactory, $emptyFactory, null, $emptyFactory,
            $this->createMock(LoggerInterface::class), $catalog);
    }

    private function allow(string ...$values): void
    {
        $this->settings->setAiWorkflowAllowedModels(array_map(static function (string $value): array {
            [$provider, $model] = explode(':', $value);
            return ['provider' => $provider, 'model' => $model, 'label' => $model, 'providerLabel' => ucfirst($provider)];
        }, $values));
    }

    /** @return list<string> */
    private function allowed(): array
    {
        $values = array_map(static fn(array $item): string => $item['provider'] . ':' . $item['model'],
            $this->settings->getAiWorkflowAllowedModels());
        sort($values);
        return $values;
    }

    private function saveAllowed(array $checked, array $listed, array $failed = []): void
    {
        $this->save([
            'future-ai-workflow-allowed-models-loaded' => '1',
            'future-ai-workflow-allowed-models' => array_map(static function (string $value): string {
                [$provider, $model] = explode(':', $value);
                return WordPressAiModelCatalog::selectionValue($provider, $model);
            }, $checked),
            'future-ai-workflow-allowed-models-providers' => $listed,
            'future-ai-workflow-allowed-models-failed' => $failed,
        ]);
    }

    public function testShouldKeepAllowedModelsOfProvidersThatFailedToLoad(): void
    {
        $this->allow('openai:gpt-4.1-mini', 'anthropic:claude');
        $this->useCatalog(['openai' => ['gpt-4.1-mini', 'gpt-4o']], ['anthropic']);
        // Anthropic was not shown, so it could not be unchecked; a new OpenAI model is validated and added.
        $this->saveAllowed(['openai:gpt-4.1-mini', 'openai:gpt-4o', 'openai:invented', 'other:model'], ['openai'], ['anthropic']);
        $this->assertSame(['anthropic:claude', 'openai:gpt-4.1-mini', 'openai:gpt-4o'], $this->allowed());

        // The provider loads again at save time: saved models are kept only while they still exist.
        $this->allow('openai:gpt-4.1-mini', 'anthropic:claude', 'anthropic:retired');
        $this->useCatalog(['openai' => ['gpt-4.1-mini'], 'anthropic' => ['claude']]);
        $this->saveAllowed(['openai:gpt-4.1-mini'], ['openai'], ['anthropic']);
        $this->assertSame(['anthropic:claude', 'openai:gpt-4.1-mini'], $this->allowed());
    }

    public function testShouldKeepCheckedModelsOfAProviderThatFailsBetweenLoadAndSave(): void
    {
        $this->allow('openai:gpt-4.1-mini', 'openai:gpt-4o');
        $this->useCatalog([], ['openai']);
        // Nothing changed in the browser: both stay, although they cannot be verified now.
        $this->saveAllowed(['openai:gpt-4.1-mini', 'openai:gpt-4o'], ['openai']);
        $this->assertSame(['openai:gpt-4.1-mini', 'openai:gpt-4o'], $this->allowed());
        // A model unchecked in the browser is removed; a newly checked one cannot be verified and is not added.
        $this->saveAllowed(['openai:gpt-4.1-mini', 'openai:o3'], ['openai']);
        $this->assertSame(['openai:gpt-4.1-mini'], $this->allowed());
        // A form that does not list providers still keeps the unverifiable ones.
        $this->save(['future-ai-workflow-allowed-models-loaded' => '1']);
        $this->assertSame(['openai:gpt-4.1-mini'], $this->allowed());
    }

    public function testShouldRemoveModelsAndClearTheListAfterACompleteLoad(): void
    {
        $this->allow('openai:gpt-4.1-mini', 'openai:gpt-4o');
        $this->useCatalog(['openai' => ['gpt-4.1-mini', 'gpt-4o']]);
        $this->saveAllowed(['openai:gpt-4o'], ['openai']);
        $this->assertSame(['openai:gpt-4o'], $this->allowed());
        $this->saveAllowed([], ['openai']);
        $this->assertSame([], $this->allowed());
    }

    private function save(array $post): void
    {
        $_POST = $post;
        // Exercise the AI save handler without processFormSubmission() redirecting and exiting PHPUnit.
        (new ReflectionMethod(Controller::class, 'saveAiWorkflowSettings'))->invoke($this->controller);
    }
}
