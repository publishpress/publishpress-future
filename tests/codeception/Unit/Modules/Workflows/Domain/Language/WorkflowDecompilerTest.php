<?php

/**
 * Verify native graph conversion preserves settings, references and structured branches.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Language;

use Codeception\Test\Unit;
use InvalidArgumentException;
use PublishPress\Future\Modules\Workflows\Domain\Language\BlueprintParser;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\StepCatalog;
use PublishPress\Future\Modules\Workflows\Domain\Language\WorkflowCompiler;
use PublishPress\Future\Modules\Workflows\Domain\Language\WorkflowDecompiler;
use PublishPress\Future\Modules\Workflows\Domain\Language\WorkflowOperations;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ChangePostStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\Conditional;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ScheduleDelay;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostPublish;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartOrderCreated;

class WorkflowDecompilerTest extends Unit
{
    private function catalog(bool $pro = true): array
    {
        return (new StepCatalog())->build([new OnPostPublish(), new ScheduleDelay(), new ChangePostStatus(),
            new Conditional(), new SendEmail(), new OnCartOrderCreated()], $pro);
    }

    private function context(): CompilationContext
    {
        return new CompilationContext(['post', 'page'], ['publish', 'draft']);
    }

    private function blueprint(): array
    {
        return ['version' => 1, 'title' => 'Review', 'description' => 'Review posts',
            'trigger' => ['type' => 'post.published', 'with' => ['post_types' => ['post']]],
            'steps' => [['id' => 'delay', 'type' => 'wait', 'with' => ['for' => '7 days']],
                ['type' => 'post.set_status', 'with' => ['post' => ['ref' => 'event.post'], 'status' => 'draft']],
                $this->email(['ref' => 'steps.delay.repeat_count'])]];
    }

    private function email(mixed $subject = 'Review'): array
    {
        return ['type' => 'email.send', 'with' => ['to' => ['ref' => 'site.admin_email'],
            'subject' => $subject, 'message' => "Please review.\nThank you."]];
    }

    private function compile(array $blueprint): array
    {
        return (new WorkflowCompiler())->compile($blueprint, $this->catalog(), $this->context());
    }

    private function roundTrip(array $workflow): array
    {
        $yaml = (new WorkflowDecompiler())->decompile($workflow, $this->catalog(), $this->context());
        return $this->compile((new BlueprintParser())->parse($yaml));
    }

    public function test_should_preserve_all_supported_settings_and_typed_references(): void
    {
        $workflow = $this->compile($this->blueprint());
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_preserve_nested_branches_and_shared_continuations(): void
    {
        $condition = ['left' => ['ref' => 'event.post.type'], 'op' => 'eq', 'right' => 'post'];
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [['if' => $condition, 'then' => [
            ['if' => $condition, 'then' => [$this->email('Nested')], 'else' => []], $this->email('Branch')],
            'else' => [$this->email('Else')]], $this->email('Continuation')];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_accept_arbitrary_native_ids_slugs_and_node_order(): void
    {
        $workflow = $this->compile($this->blueprint());
        $flow = str_replace(['onPostPublish1', 'onPostPublish_1'], ['customTrigger', 'arbitrary-id'], json_encode($workflow['flow']));
        $workflow['flow'] = json_decode($flow, true);
        $workflow['flow']['nodes'] = array_reverse($workflow['flow']['nodes']);
        $result = $this->roundTrip($workflow);
        $this->assertSame('onPostPublish1.postAfter', $result['flow']['nodes'][2]['data']['settings']['post']['variable']);
        $this->assertCount(4, $result['flow']['nodes']);
    }

    public function test_should_reject_unsupported_settings_instead_of_losing_them(): void
    {
        $workflow = $this->compile($this->blueprint());
        foreach ([['postQuery', 'postId', [123]], ['postQuery', 'postStatus', ['private']]] as [$group, $key, $value]) {
            $modified = $workflow;
            $modified['flow']['nodes'][0]['data']['settings'][$group][$key] = $value;
            try {
                $this->roundTrip($modified);
                $this->fail('Unsupported filter was discarded');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString($key, $exception->getMessage());
            }
        }
        $workflow['flow']['nodes'][1]['data']['settings']['schedule']['recurrence'] = 'repeat';
        $this->expectException(InvalidArgumentException::class);
        $this->roundTrip($workflow);
    }

    public function test_should_reject_mixed_expressions_unknown_nodes_cycles_and_disconnected_nodes(): void
    {
        $base = $this->compile($this->blueprint());
        $cases = [];
        $case = $base; $case['flow']['nodes'][3]['data']['settings']['subject']['expression'] = 'Post {{custom.title}}'; $cases[] = $case;
        $case = $base; $case['flow']['nodes'][1]['data']['name'] = 'unknown'; $cases[] = $case;
        $case = $base; $case['flow']['edges'][2]['target'] = $case['flow']['nodes'][1]['id']; $cases[] = $case;
        $case = $base; array_pop($case['flow']['edges']); $cases[] = $case;
        foreach ($cases as $case) {
            try {
                $this->roundTrip($case);
                $this->fail('Unsafe conversion accepted');
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

    public function test_should_preserve_cart_event_references_and_enforce_pro_availability(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['trigger'] = ['type' => 'cart.order_created', 'with' => []];
        $blueprint['steps'] = [['if' => ['left' => ['ref' => 'event.order.amount'], 'op' => 'gt', 'right' => '100'],
            'then' => [$this->email()], 'else' => []]];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
        $this->expectException(InvalidArgumentException::class);
        (new WorkflowDecompiler())->decompile($workflow, $this->catalog(false), $this->context());
    }

    public function test_should_keep_native_ids_and_slugs_of_unchanged_steps_after_an_edit(): void
    {
        $workflow = $this->compile($this->blueprint());
        $decompiler = new WorkflowDecompiler();
        $base = (new BlueprintParser())->parse(
            $decompiler->decompile($workflow, $this->catalog(), $this->context())
        );
        $edited = (new WorkflowOperations())->apply($base, ['operations' => [
            ['op' => 'add', 'after' => 'trigger', 'step' => ['type' => 'wait', 'with' => ['for' => '1 day']]],
        ]]);
        $result = (new WorkflowCompiler())->compile(
            $edited,
            $this->catalog(),
            $this->context(),
            false,
            $decompiler->getPreserved(),
            $decompiler->getIdentities()
        );
        $oldIds = array_column($workflow['flow']['nodes'], 'id');
        $newIds = array_column($result['flow']['nodes'], 'id');
        foreach ($oldIds as $id) {
            $this->assertContains($id, $newIds);
        }
        $this->assertCount(count($oldIds) + 1, array_unique($newIds));
        $slugs = array_column(array_column($result['flow']['nodes'], 'data'), 'slug');
        $this->assertCount(count($slugs), array_unique($slugs));
    }

    public function test_should_accept_a_workflow_with_only_a_trigger(): void
    {
        $workflow = $this->compile($this->blueprint());
        $workflow['flow']['nodes'] = [$workflow['flow']['nodes'][0]];
        $workflow['flow']['edges'] = [];
        $json = (new WorkflowDecompiler())->decompile($workflow, $this->catalog(), $this->context());
        $this->assertSame([], (new BlueprintParser())->parse($json)['steps']);
    }
}
