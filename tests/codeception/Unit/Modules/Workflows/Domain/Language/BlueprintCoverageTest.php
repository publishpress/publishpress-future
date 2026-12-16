<?php

/** Verify built-in blueprint contracts and the full catalog prompt budget.
 *
 * @package PublishPress\Future
 * @since 4.14.0
 */

namespace unit\Modules\Workflows\Domain\Language;

use Codeception\Test\Unit;
use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftPrompt;
use PublishPress\Future\Modules\Workflows\Domain\Language\StepCatalog;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;

class BlueprintCoverageTest extends Unit
{
    public function test_all_builtin_steps_have_unique_contracts_and_fit_the_prompt_budget(): void
    {
        $steps = [];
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
                $steps[] = $reflection->getConstructor()
                    ? $reflection->newInstance($this->createMock(HookableInterface::class))
                    : $reflection->newInstance();
            }
        }
        $this->assertNotEmpty($steps);
        $catalog = (new StepCatalog())->build($steps, true);
        $this->assertCount(count($steps), $catalog);
        $instructions = (new WorkflowDraftPrompt())->editSpecification($catalog);
        $node = ['type' => 'email.send', 'with' => ['to' => 'admin@example.com',
            'subject' => 'Review this item', 'message' => 'Please review the workflow item.']];
        $workflow = json_encode(['version' => 1, 'title' => 'Review',
            'trigger' => ['type' => 'post.published', 'with' => ['post_types' => ['post']]],
            'steps' => array_fill(0, 31, $node)]);
        $this->assertLessThan(32 * 1024, strlen($instructions));
        $this->assertLessThan(48 * 1024, strlen($instructions) + strlen($workflow));
    }
    public function test_every_contract_example_round_trips(): void
    {
        $references = [
            'event.post' => ['post', 'event.post'],
            'event.post.type' => ['string', 'event.post.type'],
            'event.user' => ['user', 'event.user'],
            'event.order.id' => ['integer', 'event.order.id'],
        ];
        $context = new CompilationContext(['post', 'page'], ['draft', 'publish'], 'example', ['editor', 'administrator'],
            ['category', 'post_tag'], static fn($term, $taxonomy) => is_int($term) ? $term : 1);
        $nativeReferences = ['global.site.admin_email' => 'site.admin_email', 'global.workflow' => 'workflow.current'];
        foreach ($references as $name => [$type, $native]) {
            $context->register($name, $type, $native);
            $nativeReferences[$native] = $name;
        }
        $decompilation = new DecompilationContext($nativeReferences, ['site.admin_email']);
        foreach (['Triggers', 'Actions'] as $family) {
            $directory = dirname(__DIR__, 7) . '/src/Modules/Workflows/Domain/Steps/' . $family . '/Definitions';
            foreach (glob($directory . '/*.php') as $file) {
                $class = 'PublishPress\\Future\\Modules\\Workflows\\Domain\\Steps\\' . $family
                    . '\\Definitions\\' . basename($file, '.php');
                $reflection = new \ReflectionClass($class);
                if (! $reflection->implementsInterface(BlueprintStepInterface::class)) {
                    continue;
                }
                $step = $reflection->getConstructor()
                    ? $reflection->newInstance($this->createMock(HookableInterface::class))
                    : $reflection->newInstance();
                foreach ($step->getBlueprintDefinition()['examples'] ?? [] as $example) {
                    if (($step->getBlueprintDefinition()['name'] ?? '') === 'if') {
                        $example = ['condition' => $example['if']];
                    }
                    $settings = $step->convertBlueprintToSettings($example, $context);
                    $roundTrip = $step->convertSettingsToBlueprint($settings, $decompilation);
                    $this->assertEquals($settings, $step->convertBlueprintToSettings($roundTrip, $context), $class);
                }
            }
        }
    }

}
