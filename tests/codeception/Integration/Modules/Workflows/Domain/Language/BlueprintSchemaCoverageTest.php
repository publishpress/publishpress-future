<?php

/** Verify declarative blueprint fields refer to real editor settings.
 *
 * @package PublishPress\Future
 * @since 4.14.0
 */

namespace Tests\Modules\Workflows\Domain\Language;

use lucatume\WPBrowser\TestCase\WPTestCase;
use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;

class BlueprintSchemaCoverageTest extends WPTestCase
{
    public function test_declarative_fields_map_to_editor_settings(): void
    {
        foreach (['Triggers', 'Actions'] as $family) {
            $directory = dirname(__DIR__, 7) . '/src/Modules/Workflows/Domain/Steps/' . $family . '/Definitions';
            foreach (glob($directory . '/*.php') as $file) {
                $class = 'PublishPress\\Future\\Modules\\Workflows\\Domain\\Steps\\' . $family
                    . '\\Definitions\\' . basename($file, '.php');
                $reflection = new \ReflectionClass($class);
                if (! $reflection->implementsInterface(StepTypeInterface::class)) {
                    continue;
                }
                $this->assertTrue($reflection->implementsInterface(BlueprintStepInterface::class), $class);
                $step = $reflection->getConstructor()
                    ? $reflection->newInstance($this->createMock(HookableInterface::class))
                    : $reflection->newInstance();
                $fields = [];
                foreach ($step->getSettingsSchema() as $group) {
                    foreach ($group['fields'] ?? [] as $field) {
                        $fields[] = $field['name'];
                    }
                }
                foreach ($step->getBlueprintDefinition()['parameters'] ?? [] as $parameter) {
                    if (isset($parameter['setting'])) {
                        $this->assertContains($parameter['setting'], $fields, $class);
                    }
                }
            }
        }
    }
}
