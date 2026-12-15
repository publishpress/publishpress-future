<?php

/**
 * Verify provider catalogs and model eligibility without external requests.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Infrastructure\Ai;

use PHPUnit\Framework\TestCase;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiModelCatalog;
use RuntimeException;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;

class CatalogProviderFixture
{
    public static function metadata(): object
    {
        return new class {
            public function getName(): string { return 'Example provider'; }
        };
    }
}

class WordPressAiModelCatalogTest extends TestCase
{
    private function catalog(bool $broken = false): WordPressAiModelCatalog
    {
        return new WordPressAiModelCatalog(static fn() => new class ($broken) {
            public function __construct(private bool $broken) {}
            public function getRegisteredProviderIds(): array { return ['second', 'first', 'disconnected']; }
            public function isProviderConfigured(string $id): bool { return $id !== 'disconnected'; }
            public function getProviderClassName(string $id): string { return CatalogProviderFixture::class; }
            public function findProviderModelsMetadataForSupport($id, $requirements): array
            {
                if ($this->broken && $id === 'second') { throw new RuntimeException('Private provider error'); }
                $options = [new SupportedOption(OptionEnum::maxTokens()), new SupportedOption(OptionEnum::systemInstruction())];
                $models = [
                    new ModelMetadata('shared-model', 'Text model', [CapabilityEnum::textGeneration()], $options),
                    new ModelMetadata('image-model', 'Image model', [CapabilityEnum::imageGeneration()], $options),
                    new ModelMetadata('unbounded-model', 'Missing token cap', [CapabilityEnum::textGeneration()], []),
                ];
                return array_values(array_filter($models, static fn($model) => $requirements->areMetBy($model)));
            }
        });
    }

    public function testShouldListOnlyConnectedTextModelsSupportingTheWorkflowBudget(): void
    {
        $result = $this->catalog()->getModels();
        $this->assertCount(2, $result['providers']);
        $this->assertSame([], $result['failedProviders']);
        foreach ($result['providers'] as $provider) {
            $this->assertSame(['shared-model'], array_column($provider['models'], 'id'));
        }
        $this->assertNotSame($result['providers'][0]['models'][0]['value'], $result['providers'][1]['models'][0]['value']);
    }

    public function testShouldValidateTheProviderAndModelTogether(): void
    {
        $catalog = $this->catalog();
        $value = WordPressAiModelCatalog::selectionValue('first', 'shared-model');
        $this->assertSame(['provider' => 'first', 'model' => 'shared-model'], $catalog->findSelection($value));
        $this->assertSame(['provider' => 'second', 'model' => 'shared-model'],
            $catalog->findSelection(WordPressAiModelCatalog::selectionValue('second', 'shared-model')));
        $this->assertNull($catalog->findSelection(WordPressAiModelCatalog::selectionValue('disconnected', 'shared-model')));
        $this->assertNull($catalog->findSelection(WordPressAiModelCatalog::selectionValue('first', 'image-model')));
        $this->assertNull($catalog->findSelection('arbitrary-model'));
    }

    public function testShouldKeepWorkingProvidersWhenOneCatalogFails(): void
    {
        $result = $this->catalog(true)->getModels();
        $this->assertSame(['first'], array_column($result['providers'], 'id'));
        $this->assertSame(['second'], $result['failedProviders']);
        $this->assertStringNotContainsString('Private provider error', json_encode($result));
    }
}
