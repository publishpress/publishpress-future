<?php

/**
 * Verify strict blueprint compilation and native branch graphs.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Ai;

use Codeception\Test\Unit;
use InvalidArgumentException;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftAssembler;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftPrompt;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\StepCatalog;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ChangePostStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\Conditional;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ScheduleDelay;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostPublish;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostUpdate;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;

class WorkflowDraftAssemblerTest extends Unit
{
    private function catalog(bool $pro = true): array
    {
        return (new StepCatalog())->build([new OnPostPublish(), new OnPostUpdate(), new ScheduleDelay(),
            new ChangePostStatus(), new SendEmail(), new Conditional()], $pro);
    }

    private function email(string $subject = 'Review'): array
    {
        return ['type' => 'email.send', 'with' => ['to' => ['ref' => 'site.admin_email'],
            'subject' => $subject, 'message' => 'Please review.']];
    }

    private function blueprint(): array
    {
        return ['version' => 1, 'title' => 'Review posts',
            'trigger' => ['type' => 'post.published', 'with' => ['post_types' => ['post', 'page']]],
            'steps' => [ ['type' => 'wait', 'with' => ['for' => '7 days']],
                ['type' => 'post.set_status', 'with' => ['post' => ['ref' => 'event.post'], 'status' => 'draft']]]];
    }

    private function compile(array|string $blueprint, bool $pro = true): array
    {
        return (new WorkflowDraftAssembler())->assemble(
            is_string($blueprint) ? $blueprint : json_encode($blueprint, JSON_THROW_ON_ERROR),
            $this->catalog($pro), new CompilationContext(['post', 'page'], ['publish', 'draft', 'private'])
        );
    }

    private function condition(array $then = [], array $else = []): array
    {
        return ['if' => ['left' => ['ref' => 'event.post.type'], 'op' => 'eq', 'right' => 'post'],
            'then' => $then, 'else' => $else];
    }

    public function test_should_compile_native_settings_and_concrete_references_deterministically(): void
    {
        $result = $this->compile($this->blueprint());
        $this->assertTrue($result['ok'], $result['error']);
        $this->assertSame($result, $this->compile($this->blueprint()));
        $nodes = $result['flow']['nodes'];
        $this->assertSame(['post', 'page'], $nodes[0]['data']['settings']['postQuery']['postType']);
        $this->assertSame('+7 days', $nodes[1]['data']['settings']['schedule']['dateOffset']);
        $this->assertSame('single', $nodes[1]['data']['settings']['schedule']['recurrence']);
        $this->assertSame('step', $nodes[1]['data']['settings']['schedule']['dateSource']);
        $this->assertSame(['variable' => 'onPostPublish1.postAfter'], $nodes[2]['data']['settings']['post']);
        $this->assertSame(['status' => 'draft'], $nodes[2]['data']['settings']['newStatus']);
    }

    public function test_should_parse_yaml_and_compile_updated_trigger_and_email_references(): void
    {
        $result = $this->compile(<<<'YAML'
version: 1
title: Review updates
trigger:
  type: post.updated
  with: {post_types: [post]}
steps:
  - type: email.send
    with:
      to: {ref: site.admin_email}
      subject: {ref: event.post.title}
      message: |
        Please review this update.
        Thank you.
YAML);
        $this->assertTrue($result['ok'], $result['error']);
        $settings = $result['flow']['nodes'][1]['data']['settings'];
        $this->assertSame('{{global.site.admin_email}}', $settings['recipient']['expression']);
        $this->assertSame('{{onPostUpdate1.postAfter.title}}', $settings['subject']['expression']);
        $this->assertStringContainsString("\n", $settings['message']['expression']);
    }

    public function test_should_compile_declared_references_embedded_in_text(): void
    {
        $result = $this->compile(<<<'YAML'
version: 1
title: Notify
trigger:
  type: post.published
  with: {post_types: [post]}
steps:
  - type: email.send
    with:
      to: {ref: site.admin_email}
      subject: 'The post {{event.post.title}} is live'
      message: 'Hey, heads up! {{ event.post.title }}'
YAML);
        $this->assertTrue($result['ok'], $result['error']);
        $settings = $result['flow']['nodes'][1]['data']['settings'];
        $this->assertSame('The post {{onPostPublish1.postAfter.title}} is live', $settings['subject']['expression']);
        $this->assertSame('Hey, heads up! {{onPostPublish1.postAfter.title}}', $settings['message']['expression']);
    }

    public function test_should_accept_email_references_as_recipients(): void
    {
        $author = '{{onPostPublish1.postAfter.author.email}}';
        $cases = [
            [['ref' => 'event.post.author.email'], $author],
            ['{{ event.post.author.email }}', $author],
            ['editor@example.com, {{event.post.author.email}}', 'editor@example.com, ' . $author],
        ];
        foreach ($cases as [$to, $expected]) {
            $blueprint = $this->blueprint();
            $blueprint['steps'] = [$this->email()];
            $blueprint['steps'][0]['with']['to'] = $to;
            $result = $this->compile($blueprint);
            $this->assertTrue($result['ok'], $result['error']);
            $this->assertSame($expected, $result['flow']['nodes'][1]['data']['settings']['recipient']['expression']);
        }
    }

    public function test_should_reject_embedded_references_that_do_not_form_email_addresses(): void
    {
        $cases = [
            ['{{event.post.title}}', 'expected email'],
            ['editor@example.com, {{event.post.title}}', 'expected email'],
            ['not-an-email {{event.post.author.email}}', 'invalid email'],
            ['bad-email, {{event.post.author.email}}', 'invalid email'],
            ['{{event.post.author.email}}{{site.admin_email}}', 'invalid email'],
        ];
        foreach ($cases as [$to, $error]) {
            $blueprint = $this->blueprint();
            $blueprint['steps'] = [$this->email()];
            $blueprint['steps'][0]['with']['to'] = $to;
            $result = $this->compile($blueprint);
            $this->assertFalse($result['ok'], $to);
            $this->assertStringContainsString($error, $result['error']);
        }
    }

    public function test_should_reject_invalid_blueprints_with_paths_and_no_partial_flow(): void
    {
        $cases = [];
        $base = $this->blueprint();
        $case = $base; $case['version'] = 2; $cases[] = [$case, 'version'];
        $case = $base; $case['nodes'] = []; $cases[] = [$case, 'nodes'];
        $case = $base; unset($case['title']); $cases[] = [$case, 'title'];
        $case = $base; $case['description'] = null; $cases[] = [$case, 'description'];
        $case = $base; $case['trigger']['type'] = 'email.send'; $cases[] = [$case, 'trigger.type'];
        $case = $base; $case['steps'][] = $case['trigger']; $cases[] = [$case, 'steps[2].type'];
        $case = $base; $case['steps'][0]['type'] = 'cart.refund'; $cases[] = [$case, 'steps[0].type'];
        $case = $base; $case['steps'][0]['with']['for'] = '-7 days'; $cases[] = [$case, 'steps[0].with.for'];
        $case = $base; $case['steps'][0]['with']['extra'] = true; $cases[] = [$case, 'steps[0].with.extra'];
        $case = $base; $case['steps'][0]['with'] = []; $cases[] = [$case, 'steps[0].with.for'];
        $case = $base; $case['steps'][0]['with'] = null; $cases[] = [$case, 'steps[0].with'];
        $case = $base; $case['steps'][1]['with']['status'] = 'invented'; $cases[] = [$case, 'steps[1].with.status'];
        $case = $base; unset($case['steps'][1]['with']['post']); $cases[] = [$case, 'steps[1].with.post'];
        $case = $base; $case['steps'][1]['with']['post'] = ['ref' => 'site.admin_email']; $cases[] = [$case, 'expected post'];
        $case = $base; $case['steps'][1]['with']['post'] = ['ref' => 'missing']; $cases[] = [$case, 'out-of-scope'];
        $case = $base; $case['trigger']['with']['post_types'] = ['unknown']; $cases[] = [$case, 'unknown post type'];
        $case = $base; $case['steps'] = []; $cases[] = [$case, 'steps'];
        $case = $base; $case['steps'] = array_fill(0, 32, $this->email()); $cases[] = [$case, '32 nodes'];
        $case = $base; $case['steps'] = [$this->email('{{global.site.admin_email}}')]; $cases[] = [$case, 'out-of-scope'];
        $case = $base; $case['steps'] = [$this->email()]; $case['steps'][0]['with']['to'] = 'bad-email'; $cases[] = [$case, 'invalid email'];
        $case = $base; $case['steps'] = [$this->email()]; $case['steps'][0]['with']['to'] = ['ref' => 'event.post.title']; $cases[] = [$case, 'expected email'];
        $case = $base; array_pop($case['steps']); $cases[] = [$case, 'hasOutgoingConnection'];
        foreach ($cases as [$blueprint, $error]) {
            $result = $this->compile($blueprint);
            $this->assertFalse($result['ok'], json_encode($blueprint));
            $this->assertStringContainsString($error, $result['error']);
            $this->assertSame([], $result['flow']);
        }
    }

    public function test_should_reject_unsafe_ambiguous_oversized_and_deep_yaml(): void
    {
        foreach (["title: One\ntitle: Two", 'a: !php/object test', "a: &value test\nb: *value",
            "a: &value [1]\nb: *value", "---\ntitle: One\n---\ntitle: Two", 'title: !!str test',
            str_repeat('a', 32769), 'a: ' . str_repeat('[', 40) . '1' . str_repeat(']', 40),
            'Not a workflow', '```yaml\nversion: 1\n```'] as $yaml) {
            $result = $this->compile($yaml);
            $this->assertFalse($result['ok']);
            $this->assertSame([], $result['flow']);
        }
    }

    public function test_should_compile_nested_branches_shared_continuations_and_empty_paths(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [$this->condition(
            [['type' => 'wait', 'with' => ['for' => '1 hour']], $this->condition([$this->email('Nested')])],
            [$this->email('Else')]), $this->email('Continuation')];
        $result = $this->compile($blueprint);
        $this->assertTrue($result['ok'], $result['error']);
        $nodes = $result['flow']['nodes'];
        $this->assertSame(['==' => [['var' => 'onPostPublish1.postAfter.type'], 'post']],
            $nodes[1]['data']['settings']['conditions']['json']);
        $incoming = array_values(array_filter($result['flow']['edges'], static fn($edge) => $edge['target'] === $nodes[6]['id']));
        $this->assertCount(3, $incoming);
        $this->assertSame(['output', 'false', 'output'], array_column($incoming, 'sourceHandle'));
        $this->assertNotSame($nodes[2]['position']['x'], $nodes[5]['position']['x']);
    }

    public function test_should_reject_pro_conditions_and_omit_them_from_the_catalog(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [$this->condition([$this->email()]), $this->email()];
        $this->assertFalse($this->compile($blueprint, false)['ok']);
        $this->assertArrayNotHasKey('if', $this->catalog(false));
        $this->assertArrayHasKey('if', $this->catalog(true));
        $blueprint['steps'][0]['then'] = null;
        $invalid = $this->compile($blueprint);
        $this->assertFalse($invalid['ok']);
        $this->assertStringContainsString('steps[0].then', $invalid['error']);
    }

    public function test_should_type_check_conditions(): void
    {
        foreach ([
            ['left' => ['ref' => 'event.post'], 'op' => 'eq', 'right' => 'post'],
            ['left' => ['ref' => 'event.post.id'], 'op' => 'eq', 'right' => '1'],
            ['left' => ['ref' => 'event.post.id'], 'op' => 'eq', 'right' => ['ref' => 'event.post.title']],
            ['left' => ['ref' => 'event.post.type'], 'op' => 'invalid', 'right' => 'post'],
            ['left' => ['ref' => 'event.post.type'], 'op' => 'eq'],
        ] as $condition) {
            $blueprint = $this->blueprint();
            $blueprint['steps'] = [['if' => $condition, 'then' => [$this->email()]], $this->email()];
            $this->assertFalse($this->compile($blueprint)['ok']);
        }
    }

    public function test_should_scope_outputs_and_allow_earlier_outputs_in_the_same_branch(): void
    {
        $wait = ['id' => 'delay', 'type' => 'wait', 'with' => ['for' => '1 hour']];
        $email = $this->email(); $email['with']['subject'] = ['ref' => 'steps.delay.repeat_count'];
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [$this->condition([$wait, $email]), $this->email()];
        $valid = $this->compile($blueprint);
        $this->assertTrue($valid['ok'], $valid['error']);
        $blueprint['steps'][0]['else'] = [$email];
        $this->assertFalse($this->compile($blueprint)['ok']);
        $blueprint['steps'][0]['else'] = []; $blueprint['steps'][] = $email;
        $this->assertFalse($this->compile($blueprint)['ok']);
        $blueprint['steps'] = [$email, $wait, $this->email()];
        $this->assertFalse($this->compile($blueprint)['ok']);
    }

    public function test_should_bound_nested_branches_and_reset_after_failed_compilation(): void
    {
        $nested = $this->email();
        for ($depth = 0; $depth < 10; $depth++) { $nested = $this->condition([$nested]); }
        $blueprint = $this->blueprint(); $blueprint['steps'] = [$nested, $this->email()];
        $this->assertFalse($this->compile($blueprint)['ok']);
        $assembler = new WorkflowDraftAssembler();
        $context = new CompilationContext(['post', 'page'], ['draft', 'publish']);
        $this->assertFalse($assembler->assemble('bad', $this->catalog(), $context)['ok']);
        $this->assertTrue($assembler->assemble(json_encode($this->blueprint()), $this->catalog(), $context)['ok']);
        $this->assertTrue($assembler->assemble(json_encode($this->blueprint()), $this->catalog(), $context)['ok']);
    }

    public function test_should_trace_compiled_nodes_and_keep_partial_results_when_validation_fails(): void
    {
        $assembler = new WorkflowDraftAssembler();
        $blueprint = $this->blueprint();
        $context = new CompilationContext(['post', 'page'], ['publish', 'draft']);
        $yaml = json_encode($blueprint, JSON_THROW_ON_ERROR);
        $normal = $assembler->assemble($yaml, $this->catalog(), $context);
        $this->assertArrayNotHasKey('debug', $normal);
        $debug = $assembler->assemble($yaml, $this->catalog(), $context, true);
        $this->assertTrue($debug['ok']);
        $this->assertSame($yaml, $debug['debug']['blueprint']);
        $this->assertSame($blueprint, $debug['debug']['parsed']);
        $this->assertCount(3, $debug['debug']['nodes']);
        $this->assertSame($normal['flow']['nodes'], array_column($debug['debug']['nodes'], 'node'));
        $this->assertSame(['trigger', 'steps[0]', 'steps[1]'], array_column($debug['debug']['nodes'], 'path'));
        $blueprint['steps'][1]['with']['status'] = 'unknown';
        $failed = $assembler->assemble(json_encode($blueprint, JSON_THROW_ON_ERROR), $this->catalog(), $context, true);
        $this->assertFalse($failed['ok']);
        $this->assertSame('failed', $failed['debug']['nodes'][2]['status']);
        $this->assertSame($failed['error'], $failed['debug']['nodes'][2]['error']);
        $parseFailure = $assembler->assemble('invalid', $this->catalog(), $context, true);
        $this->assertSame([], $parseFailure['debug']['nodes']);
        $this->assertFalse($parseFailure['ok']);
    }

    public function test_should_build_prompt_from_the_compiler_contracts(): void
    {
        $messages = (new WorkflowDraftPrompt())->messages('Review posts.', $this->catalog());
        $this->assertStringContainsString('JSON workflow blueprint', $messages[0]['content']);
        foreach ((new StepCatalog())->describe($this->catalog()) as $contract) {
            $this->assertStringContainsString(json_encode($contract), $messages[0]['content']);
        }
        $this->assertSame('Review posts.', $messages[1]['content']);
        $free = (new WorkflowDraftPrompt())->messages(str_repeat('é', 2000), $this->catalog(false));
        $this->assertSame(str_repeat('é', 2000), $free[1]['content']);
        $this->assertStringNotContainsString('Conditional example', $free[0]['content']);
    }

    public function test_should_build_a_compact_edit_specification_without_the_creation_output_rule(): void
    {
        $prompt = new WorkflowDraftPrompt();
        $create = $prompt->messages('Review posts.', $this->catalog(), ['post_statuses' => ['draft']])[0]['content'];
        $edit = $prompt->editSpecification($this->catalog(), ['post_statuses' => ['draft']]);
        $this->assertStringContainsString('exactly one JSON workflow blueprint', $create);
        $this->assertStringNotContainsString('exactly one JSON workflow blueprint', $edit);
        $this->assertStringNotContainsString('Sequence example', $edit);
        $this->assertStringNotContainsString('"examples"', $edit);
        $this->assertStringContainsString('"examples"', $create);
        $this->assertStringContainsString('References and text:', $edit);
        $this->assertStringContainsString('Conditions (only when', $edit);
        $this->assertStringContainsString('"post_statuses":["draft"]', $edit);
        $this->assertLessThan(strlen($create), strlen($edit));
        // The stable prefix of every chat request depends only on the catalog and site values.
        $this->assertSame($edit, $prompt->editSpecification($this->catalog(), ['post_statuses' => ['draft']]));
        $this->assertStringNotContainsString('Conditions (only when', $prompt->editSpecification($this->catalog(false)));
    }

    public function test_should_publish_a_conditional_example_that_compiles_without_internal_wrappers(): void
    {
        $contracts = (new StepCatalog())->describe($this->catalog());
        $contract = array_values(array_filter($contracts, static fn(array $item): bool => $item['name'] === 'if'))[0];
        $this->assertArrayNotHasKey('parameters', $contract);
        foreach ($contract['examples'] as $example) {
            $blueprint = $this->blueprint();
            $blueprint['steps'] = [$example, $this->email()];
            $result = $this->compile($blueprint);
            $this->assertTrue($result['ok'], $result['error']);
            $this->assertSame(['==' => [['var' => 'onPostPublish1.postAfter.type'], 'post']],
                $result['flow']['nodes'][1]['data']['settings']['conditions']['json']);
        }
    }

    public function test_should_report_the_blueprint_path_for_an_invalid_condition_wrapper(): void
    {
        $blueprint = $this->blueprint();
        $condition = $this->condition();
        $condition['if'] = ['condition' => $condition['if']];
        $blueprint['steps'] = [$condition, $this->email()];
        $result = $this->compile($blueprint);
        $this->assertFalse($result['ok']);
        $this->assertSame('steps[0].if.condition: unknown condition field; expected only left, op, right', $result['error']);
    }

    public function test_should_bound_the_existing_engines_routine_tree_expansion(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = array_fill(0, 12, $this->condition());
        $blueprint['steps'][] = $this->email();
        $result = $this->compile($blueprint);
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('2048 steps', $result['error']);
    }

    public function test_should_use_extension_metadata_and_omit_steps_without_language_support(): void
    {
        $email = new class extends SendEmail {
            public static function getNodeTypeName(): string
            {
                return 'action/example.notify';
            }

            public function getHandleSchema(): array
            {
                return ['target' => [['id' => 'entry']], 'source' => [['id' => 'next']]];
            }
        };
        $catalog = (new StepCatalog())->build([
            new OnPostPublish(), $email, $this->createMock(StepTypeInterface::class),
        ], false);
        $this->assertCount(2, $catalog);
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [$this->email(), $this->email()];
        $result = (new WorkflowDraftAssembler())->assemble(json_encode($blueprint), $catalog,
            new CompilationContext(['post', 'page'], ['draft']));
        $this->assertTrue($result['ok'], $result['error']);
        $this->assertSame('action/example.notify', $result['flow']['nodes'][1]['data']['name']);
        $this->assertSame('entry', $result['flow']['edges'][0]['targetHandle']);
        $this->assertSame('next', $result['flow']['edges'][1]['sourceHandle']);
    }

    public function test_should_reject_duplicate_language_names(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new StepCatalog())->build([new SendEmail(), new SendEmail()], false);
    }
}
