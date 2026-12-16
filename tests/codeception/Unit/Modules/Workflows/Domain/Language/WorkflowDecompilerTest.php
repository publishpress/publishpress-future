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
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AddUserRole;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AddPostMeta;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UpdatePostMeta;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DeletePostMeta;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DeletePost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AddPostTerm;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DuplicatePost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UpdatePost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DeactivatePostWorkflow;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\QueryPosts;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\BulkChangePostStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\BulkDeletePosts;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AddPostAuthor;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\RemovePostAuthor;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SetPostAuthors;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\AppendDebugLog;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendRay;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartAddOrderNote;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartChangeOrderStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartRefundOrder;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartCancelSubscription;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartExpireCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartDuplicateProduct;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartPauseResumeSubscription;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooExpireCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooCreateProduct;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartCreateCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartGenerateCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooCreateCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooGenerateCoupon;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooAddMembership;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooRemoveMembership;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooCancelSubscription;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooChangeSubscriptionStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooAddOrderNote;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooSetProductStock;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\WooSetProductSalePrice;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\RemovePostTerm;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SetPostTerm;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\Conditional;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ScheduleDelay;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendConfirmationEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendInSiteNotification;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\StickPost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UserInteraction;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\UnstickPost;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostPublish;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCustomAction;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\DoAction;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnSchedule;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostMetaChange;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostRowAction;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostWorkflowEnable;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnTermsAdded;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooCouponApplied;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooMembershipStatusChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooOrderStatusChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooProductPriceChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooProductStockChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnWooSubscriptionStatusChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostAuthorsChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartOrderCreated;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartCheckoutComplete;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartCouponApplied;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartOrderRefunded;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartSubscriptionCreated;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartSubscriptionStatusChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnUserCreate;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnUserDelete;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnUserRoleChange;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostSave;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostCreate;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostStatusChange;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostSchedule;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostAuthorChange;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnInit;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnAdminInit;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnLegacyActionTrigger;

class WorkflowDecompilerTest extends Unit
{
    private function catalog(bool $pro = true): array
    {
        return (new StepCatalog())->build([new OnPostPublish(), new ScheduleDelay(), new ChangePostStatus(),
            new Conditional(), new SendEmail(), new OnCartOrderCreated(),
            new OnCartCheckoutComplete(), new OnCartCouponApplied(), new OnCartOrderRefunded(),
            new OnCartSubscriptionCreated(), new OnCartSubscriptionStatusChanged(), new StickPost(), new UnstickPost(),
            new UserInteraction(), new SendConfirmationEmail(), new SendInSiteNotification(),
            new OnUserCreate(), new OnUserDelete(), new OnUserRoleChange(),
            new OnWooCouponApplied(), new OnWooMembershipStatusChanged(), new OnWooOrderStatusChanged(),
            new OnWooProductPriceChanged(), new OnWooProductStockChanged(), new OnWooSubscriptionStatusChanged(),
            new OnCustomAction(), new DoAction(), new OnSchedule(), new OnPostMetaChange(), new OnPostRowAction(), new OnPostWorkflowEnable(), new OnTermsAdded(),
            new OnPostAuthorsChanged(), new OnPostSave(), new OnPostCreate(), new OnPostStatusChange(), new OnPostSchedule(), new OnPostAuthorChange(),
            new OnInit(), new OnAdminInit(), new OnLegacyActionTrigger(
                $this->createMock(\PublishPress\Future\Core\HookableInterface::class)
            ),
            new AddPostMeta(), new UpdatePostMeta(), new DeletePostMeta(), new DeletePost(),
            new UpdatePost(), new DeactivatePostWorkflow(), new QueryPosts(), new BulkChangePostStatus(), new BulkDeletePosts(), new DuplicatePost(), new AddPostAuthor(), new RemovePostAuthor(), new SetPostAuthors(),
            new AddPostTerm(), new RemovePostTerm(), new SetPostTerm(), new AppendDebugLog(), new SendRay(),
            new PpCartAddOrderNote(), new PpCartChangeOrderStatus(), new PpCartRefundOrder(), new PpCartCancelSubscription(),
            new PpCartExpireCoupon(), new PpCartDuplicateProduct(), new PpCartPauseResumeSubscription(),
            new PpCartCreateCoupon(), new PpCartGenerateCoupon(), new WooCreateCoupon(), new WooGenerateCoupon(),
            new WooCreateProduct(), new WooAddMembership(), new WooRemoveMembership(), new WooCancelSubscription(), new WooChangeSubscriptionStatus(),
            new WooExpireCoupon(), new WooAddOrderNote(), new WooSetProductStock(), new WooSetProductSalePrice(),
            new class extends AddUserRole {
                public function getSettingsSchema(): array
                {
                    return [['fields' => [['name' => 'userQuery', 'type' => 'userQuery'],
                        ['name' => 'role', 'type' => 'select']]]];
                }
            }], $pro);
    }

    private function context(): CompilationContext
    {
        return new CompilationContext(['post', 'page'], ['publish', 'draft'], 'blueprint', ['editor']);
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

    public function test_should_round_trip_nested_conditions_and_text_operators(): void
    {
        $blueprint = $this->blueprint();
        $rules = [];
        foreach (['contains', 'not_contains', 'starts_with', 'ends_with'] as $op) {
            $rules[] = ['left' => ['ref' => 'event.post.title'], 'op' => $op, 'right' => 'News'];
        }
        $blueprint['steps'] = [['if' => ['all' => [$rules[0], ['any' => array_slice($rules, 1)]]],
            'then' => [$this->email()], 'else' => []]];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_keep_editor_post_filter_rules_during_an_unrelated_edit(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['trigger']['with'] = ['where' => ['all' => [
            ['left' => ['ref' => 'event.post.type'], 'op' => 'eq', 'right' => 'post'],
            ['left' => ['ref' => 'event.post.title'], 'op' => 'contains', 'right' => 'News'],
            ['left' => ['ref' => 'event.post.id'], 'op' => 'eq', 'right' => 4],
        ]]];
        $workflow = $this->compile($blueprint);
        $filter = &$workflow['flow']['nodes'][0]['data']['settings']['postQuery'];
        $filter['json']['and'][0]['=='][0]['var'] = '{{onPostPublish1.postAfter.type}}';
        $filter['json']['and'][2]['=='][0]['var'] = '{{onPostPublish1.postAfter.id}}';
        $filter['postType'] = ['page']; // Runtime ignores this leftover list while JSON is present.
        $filter['natural'] = 'Editor formatting';
        $original = $filter;
        unset($filter);
        $decompiler = null;
        [$base] = $this->editRoundTrip($workflow, $decompiler);
        $base['steps'][2]['with']['subject'] = 'Changed';
        $result = (new WorkflowCompiler())->compile($base, $this->catalog(), $this->context(), false,
            $decompiler->getPreserved(), $decompiler->getIdentities());
        $this->assertSame($original, $result['flow']['nodes'][0]['data']['settings']['postQuery']);
        $this->assertSame('Changed', $result['flow']['nodes'][3]['data']['settings']['subject']['expression']);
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

    /**
     * Decompile, then compile the unchanged blueprint the way the editor chat does.
     */
    private function editRoundTrip(array $workflow, ?WorkflowDecompiler &$decompiler = null): array
    {
        $decompiler = new WorkflowDecompiler();
        $base = (new BlueprintParser())->parse($decompiler->decompile($workflow, $this->catalog(), $this->context()));
        return [$base, (new WorkflowCompiler())->compile(
            $base,
            $this->catalog(),
            $this->context(),
            false,
            $decompiler->getPreserved(),
            $decompiler->getIdentities()
        )];
    }

    private function assertSameBehavior(array $expected, array $actual): void
    {
        $settings = static fn(array $flow): array => array_map(
            static fn(array $node): array => [$node['data']['name'], $node['data']['slug'], $node['data']['settings']],
            array_column($flow['nodes'], null, 'id')
        );
        $edges = static function (array $flow): array {
            $list = array_map(static fn(array $edge): string => implode('|', [$edge['source'], $edge['sourceHandle'],
                $edge['target'], $edge['targetHandle']]), $flow['edges']);
            sort($list);
            return $list;
        };
        $this->assertEquals($settings($expected), $settings($actual));
        $this->assertSame($edges($expected), $edges($actual));
    }

    public function test_should_keep_steps_with_unsupported_settings_unchanged_instead_of_failing(): void
    {
        $workflow = $this->compile($this->blueprint());
        $cases = [
            // An unregistered status or expression-based author filter keeps the trigger and its references.
            [0, ['postQuery', 'postStatus'], ['private'], 'node_1'],
            [0, ['postQuery', 'postAuthor'], ['{{unknown.user}}'], 'node_1'],
            // A repeating wait: kept, and its outputs stay available to later steps.
            [1, ['schedule', 'recurrence'], 'repeat', 'node_2'],
            // An email subject mixing text and a variable without a declared reference.
            [3, ['subject', 'expression'], 'Post {{onPostPublish1.postAfter.undeclared}}', 'node_4'],
            // Recipients the compiler would reject.
            [3, ['recipient', 'expression'], 'Jo {{onPostPublish1.postAfter.author.email}}', 'node_4'],
            [3, ['recipient', 'expression'], '{{onPostPublish1.postAfter.title}}', 'node_4'],
            [3, ['recipient', 'expression'], 'not-an-email', 'node_4'],
        ];
        foreach ($cases as [$index, [$group, $key], $value, $label]) {
            $modified = $workflow;
            $modified['flow']['nodes'][$index]['data']['settings'][$group][$key] = $value;
            [$base, $compiled] = $this->editRoundTrip($modified, $decompiler);
            $this->assertArrayHasKey($label, $decompiler->getDegraded(), $label);
            $this->assertSame([$label], array_keys($decompiler->getDegraded()));
            $kept = $label === 'node_1' ? $base['trigger'] : $base['steps'][$index - 1];
            $this->assertSame(['keep' => $label], $kept);
            // Every other step stays editable.
            $this->assertCount(3 - ($index === 0 ? 0 : 1), array_filter($base['steps'], static fn(array $step): bool => isset($step['type'])));
            $this->assertSameBehavior($modified['flow'], $compiled['flow']);
        }
    }

    public function test_should_preserve_declared_references_embedded_in_text_and_recipients(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [$this->email('Post {{event.post.title}} by {{event.post.author.name}}')];
        $blueprint['steps'][0]['with']['to'] = 'editor@example.com, {{event.post.author.email}}';
        $workflow = $this->compile($blueprint);
        [$base, $compiled] = $this->editRoundTrip($workflow, $decompiler);
        $this->assertSame([], $decompiler->getDegraded());
        $this->assertSame($blueprint['steps'][0]['with'], $base['steps'][0]['with']);
        $this->assertSameBehavior($workflow['flow'], $compiled['flow']);
    }

    public function test_should_keep_unknown_steps_and_the_steps_that_depend_on_them(): void
    {
        $workflow = $this->compile($this->blueprint());
        $workflow['flow']['nodes'][1]['data']['name'] = 'unknown';
        [$base, $compiled] = $this->editRoundTrip($workflow, $decompiler);
        // The email reads the unknown step's output, which the language cannot name, so it is kept too.
        $this->assertSame(['node_4'], array_keys($decompiler->getDegraded()));
        $this->assertSame(['keep' => 'node_2'], $base['steps'][0]);
        $this->assertSame('post.set_status', $base['steps'][1]['type']);
        $this->assertSame(['keep' => 'node_4'], $base['steps'][2]);
        $this->assertSameBehavior($workflow['flow'], $compiled['flow']);
    }

    public function test_should_edit_around_a_kept_trigger_and_refuse_to_update_it(): void
    {
        $workflow = $this->compile($this->blueprint());
        $workflow['flow']['nodes'][0]['data']['settings']['postQuery']['postStatus'] = ['private'];
        [$base] = $this->editRoundTrip($workflow, $decompiler);
        $edited = (new WorkflowOperations())->apply($base, ['operations' => [
            ['op' => 'update', 'id' => 'node_4', 'with' => ['subject' => 'Changed']],
        ]]);
        $result = (new WorkflowCompiler())->compile($edited, $this->catalog(), $this->context(), false,
            $decompiler->getPreserved(), $decompiler->getIdentities());
        $this->assertSame($workflow['flow']['nodes'][0], array_merge($result['flow']['nodes'][0],
            ['position' => $workflow['flow']['nodes'][0]['position'],
                'positionAbsolute' => $workflow['flow']['nodes'][0]['positionAbsolute']]));
        $this->assertSame('Changed', $result['flow']['nodes'][3]['data']['settings']['subject']['expression']);
        $this->assertSame(
            ['variable' => $workflow['flow']['nodes'][0]['data']['slug'] . '.postAfter'],
            $result['flow']['nodes'][2]['data']['settings']['post']
        );
        foreach (['node_1', 'trigger'] as $id) {
            try {
                (new WorkflowOperations())->apply($base, ['operations' => [
                    ['op' => 'update', 'id' => $id, 'with' => ['post_types' => ['page']]],
                ]]);
                $this->fail('A kept trigger was edited');
            } catch (InvalidArgumentException $exception) {
                $this->assertStringContainsString('cannot be edited', $exception->getMessage());
            }
        }
        $replaced = (new WorkflowOperations())->apply($base, ['operations' => [
            ['op' => 'replace', 'id' => 'node_1', 'step' => ['type' => 'post.published', 'with' => ['post_types' => ['page']]]],
        ]]);
        $this->assertSame('post.published', $replaced['trigger']['type']);
    }

    public function test_should_reject_unsupported_topology(): void
    {
        $base = $this->compile($this->blueprint());
        $cases = [];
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

    public function test_should_give_a_moved_step_a_new_identity(): void
    {
        $workflow = $this->compile($this->blueprint());
        $decompiler = new WorkflowDecompiler();
        $base = (new BlueprintParser())->parse($decompiler->decompile($workflow, $this->catalog(), $this->context()));
        $ids = array_column($workflow['flow']['nodes'], 'id');
        $compile = fn(array $blueprint): array => array_column((new WorkflowCompiler())->compile(
            $blueprint,
            $this->catalog(),
            $this->context(),
            false,
            $decompiler->getPreserved(),
            $decompiler->getIdentities()
        )['flow']['nodes'], 'id');

        // Unchanged positions, and steps added or removed around them, keep identities.
        $this->assertSame($ids, $compile($base));
        $added = $base;
        array_splice($added['steps'], 1, 0, [['type' => 'wait', 'with' => ['for' => '1 day']]]);
        $this->assertSame([$ids[0], $ids[1], $ids[2], $ids[3]], array_values(array_intersect($compile($added), $ids)));

        // A wait moved after the status change would otherwise resume its scheduled actions at the new place.
        $moved = $base;
        $moved['steps'] = [$base['steps'][1], $base['steps'][0], $this->email()];
        $result = $compile($moved);
        $this->assertSame($ids[2], $result[1]);
        $this->assertNotContains($ids[1], $result);

        // Moving a step into a branch also gives it a new identity.
        $branched = $base;
        $branched['steps'] = [['id' => 'check', 'if' => ['left' => ['ref' => 'event.post.type'], 'op' => 'eq', 'right' => 'post'],
            'then' => [$base['steps'][0]], 'else' => []], $base['steps'][1], $this->email()];
        $this->assertNotContains($ids[1], $compile($branched));
    }

    /**
     * A workflow with a step before a wait, and a condition and an email after it, as the editor chat sees it.
     *
     * @return array{array<string, mixed>, WorkflowDecompiler, array<string, mixed>}
     */
    private function waitWorkflow(bool $keepWait = false): array
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [
            ['type' => 'post.set_status', 'with' => ['post' => ['ref' => 'event.post'], 'status' => 'draft']],
            ['type' => 'wait', 'with' => ['for' => '7 days']],
            ['if' => ['left' => ['ref' => 'event.post.type'], 'op' => 'eq', 'right' => 'post'],
                'then' => [$this->email('Branch')], 'else' => []],
            $this->email('After'),
        ];
        $workflow = $this->compile($blueprint);
        if ($keepWait) {
            // Settings the language cannot regenerate: the wait is carried through as a {keep} entry.
            $workflow['flow']['nodes'][2]['data']['settings']['schedule']['recurrence'] = 'repeat';
        }
        $decompiler = new WorkflowDecompiler();
        $base = (new BlueprintParser())->parse($decompiler->decompile($workflow, $this->catalog(), $this->context()));
        return [$base, $decompiler, $workflow];
    }

    /**
     * Compile an edited blueprint and list the blueprint ids whose native identity survived.
     *
     * @return list<string>
     */
    private function survivors(array $blueprint, WorkflowDecompiler $decompiler, ?array &$flow = null): array
    {
        $identities = $decompiler->getIdentities();
        $flow = (new WorkflowCompiler())->compile($blueprint, $this->catalog(), $this->context(), false,
            $decompiler->getPreserved(), $identities)['flow'];
        $ids = array_column($flow['nodes'], 'id');
        $oldSlugs = array_column($identities, 'slug');
        foreach ($flow['nodes'] as $node) {
            if (! in_array($node['id'], array_column($identities, 'id'), true)) {
                // A new identity never takes an old id or slug, so nothing scheduled for the old step finds it.
                $this->assertNotContains($node['data']['slug'], $oldSlugs);
            }
        }
        $survivors = [];
        foreach ($identities as $label => $identity) {
            if (in_array($identity['id'], $ids, true)) {
                $survivors[] = $label;
            }
        }
        sort($survivors);
        return $survivors;
    }

    public function test_should_give_a_wait_a_new_identity_when_an_existing_step_crosses_it(): void
    {
        foreach ([false, true] as $keepWait) {
            [$base, $decompiler] = $this->waitWorkflow($keepWait);
            [$status, $wait, $condition, $after] = $base['steps'];
            $label = static fn(array $step): string => $step['id'] ?? $step['keep'];
            $all = array_keys($decompiler->getIdentities());
            sort($all);
            $without = static fn(array $step): array => array_values(array_diff($all, [$label($step)]));
            $this->assertSame($keepWait ? ['keep' => $label($wait)] : 'wait', $keepWait ? $wait : $wait['type']);
            $blueprint = static fn(array $steps): array => ['steps' => $steps] + $base;
            $case = $keepWait ? 'kept wait: ' : 'wait: ';

            $this->assertSame($all, $this->survivors($base, $decompiler), $case . 'unchanged');
            // A → Wait → B becomes Wait → A → B: runs paused at the wait already ran A.
            $this->assertSame($without($wait), $this->survivors($blueprint([$wait, $status, $condition, $after]), $decompiler), $case . 'earlier');
            // Moved later, across a condition: runs paused at the wait would run the condition and its branch again.
            $this->assertSame($without($wait), $this->survivors($blueprint([$status, $condition, $wait, $after]), $decompiler), $case . 'later');
            // Moved into a branch.
            $branched = $condition;
            $branched['then'] = [$wait, ...$condition['then']];
            $this->assertSame($without($wait), $this->survivors($blueprint([$status, $branched, $after]), $decompiler), $case . 'into a branch');
            // Unrelated neighbours inserted or removed move nothing.
            $this->assertSame($all, $this->survivors($blueprint([$status, $this->email('New'), $wait, $condition, $this->email('Also new'), $after]), $decompiler), $case . 'inserted');
            $this->assertSame($without($status), $this->survivors($blueprint([$wait, $condition, $after]), $decompiler), $case . 'removed');

            // The same move expressed as operations: remove the wait, then add it again earlier under its old id.
            $moved = (new WorkflowOperations())->apply($base, ['operations' => [
                ['op' => 'remove', 'id' => $label($wait)],
                ['op' => 'add', 'after' => 'trigger', 'step' => $wait],
            ]]);
            $this->assertSame($without($wait), $this->survivors($moved, $decompiler, $flow), $case . 'operations');
            if ($keepWait) {
                // The kept wait still has its unchanged settings, under its new identity.
                $node = $flow['nodes'][1];
                $this->assertSame('repeat', $node['data']['settings']['schedule']['recurrence']);
                $this->assertStringStartsWith('scheduleDelay', $node['data']['slug']);
            }
        }
    }

    public function test_should_keep_identities_of_steps_a_moved_step_did_not_cross(): void
    {
        [$base, $decompiler] = $this->waitWorkflow();
        [$status, $wait, $condition, $after] = $base['steps'];
        $all = array_keys($decompiler->getIdentities());
        sort($all);
        // Swapping the condition and the last email moves one of them, never the wait or the steps before it.
        $survivors = $this->survivors(['steps' => [$status, $wait, $after, $condition]] + $base, $decompiler);
        $this->assertCount(count($all) - 1, $survivors);
        foreach ([$base['trigger']['id'], $status['id'], $wait['id'], $condition['then'][0]['id']] as $label) {
            $this->assertContains($label, $survivors);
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
        // Without Pro the condition cannot be edited, so it is carried through unchanged.
        $decompiler = new WorkflowDecompiler();
        $free = (new BlueprintParser())->parse(
            $decompiler->decompile($workflow, $this->catalog(false), $this->context())
        );
        $this->assertSame('node_2', $free['steps'][0]['keep']);
        $this->assertSame('email.send', $free['steps'][0]['branches']['true'][0]['type']);
        $this->assertSame(['node_2'], array_keys($decompiler->getPreserved()));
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

    public function test_should_preserve_omitted_native_settings_when_editing_other_parameters(): void
    {
        $workflow = $this->compile($this->blueprint());
        unset($workflow['flow']['nodes'][0]['data']['settings']['postQuery']['postId']);
        unset($workflow['flow']['nodes'][0]['data']['settings']['postQuery']['postStatus']);
        $decompiler = null;
        [$base] = $this->editRoundTrip($workflow, $decompiler);
        $base['trigger']['with']['post_types'] = ['page'];
        $result = (new WorkflowCompiler())->compile(
            $base,
            $this->catalog(),
            $this->context(),
            false,
            $decompiler->getPreserved(),
            $decompiler->getIdentities()
        );
        $expected = $workflow['flow']['nodes'][0]['data']['settings'];
        $expected['postQuery']['postType'] = ['page'];
        $this->assertSame($expected, $result['flow']['nodes'][0]['data']['settings']);
        $this->assertSame($workflow['flow']['nodes'][1]['data']['settings'], $result['flow']['nodes'][1]['data']['settings']);
    }

    public function test_should_preserve_connected_interaction_branches_without_creating_other_paths(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [[
            'type' => 'interaction.ask',
            'with' => [
                'responders' => 'administrator', 'subject' => 'Review', 'message' => 'Choose',
                'notification_type' => 'info',
                'options' => [['name' => 'yes', 'label' => 'Yes'], ['name' => 'no', 'label' => 'No']],
            ],
            'branches' => ['yes' => [['type' => 'post.stick', 'with' => ['post' => ['ref' => 'event.post']]]]],
        ]];
        $workflow = $this->compile($blueprint);
        $this->assertSame(['output', 'yes'], array_column($workflow['flow']['edges'], 'sourceHandle'));
        [$base, $result] = $this->editRoundTrip($workflow);
        $this->assertArrayHasKey('yes', $base['steps'][0]['branches']);
        $this->assertArrayNotHasKey('no', $base['steps'][0]['branches']);
        $this->assertSameBehavior($workflow['flow'], $result['flow']);

        $blueprint['steps'][0]['branches'] = ['yes' => [], 'no' => []];
        $blueprint['steps'][] = $this->email('Decision received');
        $workflow = $this->compile($blueprint);
        $this->assertSame(['output', 'yes', 'no'], array_column($workflow['flow']['edges'], 'sourceHandle'));
        [, $result] = $this->editRoundTrip($workflow);
        $this->assertSameBehavior($workflow['flow'], $result['flow']);
    }

    public function test_should_compile_and_round_trip_stick_and_unstick_actions(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [
            ['type' => 'post.stick', 'with' => ['post' => ['ref' => 'event.post']]],
            ['type' => 'post.unstick', 'with' => ['post' => ['ref' => 'event.post']]],
        ];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
        $contracts = (new StepCatalog())->describe($this->catalog());
        $contracts = array_column($contracts, null, 'name');
        $this->assertArrayNotHasKey('setting', $contracts['post.unstick']['parameters']['post']);
    }

    public function test_should_round_trip_user_registration_filter_and_email_reference(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['trigger'] = ['type' => 'user.created', 'with' => ['roles' => ['editor']]];
        $blueprint['steps'] = [['type' => 'user.add_role', 'with' => [
            'user' => ['ref' => 'event.user'], 'role' => 'editor',
        ]], ['type' => 'email.send', 'with' => [
            'to' => ['ref' => 'event.user.email'], 'subject' => 'Welcome', 'message' => 'Hello',
        ]]];
        $workflow = $this->compile($blueprint);
        $this->assertSame(['editor'], $workflow['flow']['nodes'][0]['data']['settings']['userQuery']['userRole']);
        $this->assertSame('onUserCreate1.user', $workflow['flow']['nodes'][1]['data']['settings']['userQuery']['variable']);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_user_filters_and_pro_role_change(): void
    {
        foreach ([
            ['type' => 'user.deleted', 'with' => ['roles' => ['editor'], 'user_ids' => [7]]],
            ['type' => 'user.role_changed', 'with' => ['roles_before' => ['editor'], 'user_ids' => [7]]],
        ] as $trigger) {
            $blueprint = $this->blueprint();
            $blueprint['trigger'] = $trigger;
            $blueprint['steps'] = [['type' => 'email.send', 'with' => [
                'to' => ['ref' => 'event.user.email'], 'subject' => 'User changed', 'message' => 'Review',
            ]]];
            $workflow = $this->compile($blueprint);
            $this->assertSame($workflow, $this->roundTrip($workflow));
        }
    }

    public function test_should_round_trip_post_trigger_filters_and_post_references(): void
    {
        foreach (['post.saved', 'post.created', 'post.status_changed', 'post.scheduled', 'post.author_changed'] as $type) {
            $blueprint = $this->blueprint();
            $blueprint['trigger'] = ['type' => $type, 'with' => [
                'post_types' => ['post'], 'post_statuses' => ['draft'], 'post_ids' => [7],
            ]];
            $blueprint['steps'] = [['type' => 'post.stick', 'with' => ['post' => ['ref' => 'event.post']]]];
            $workflow = $this->compile($blueprint);
            $this->assertSame($workflow, $this->roundTrip($workflow), $type);
        }
    }

    public function test_should_resolve_post_filter_terms_and_leave_omitted_lists_out(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['trigger']['with'] = ['post_types' => ['post'], 'post_authors' => [9],
            'post_terms' => [['taxonomy' => 'category', 'term' => 'news']]];
        $context = new CompilationContext(['post'], ['draft'], 'blueprint', [], ['category'],
            static fn($term, $taxonomy) => $taxonomy === 'category' && $term === 'news' ? 5 : null);
        $result = (new WorkflowCompiler())->compile($blueprint, $this->catalog(), $context);
        $filter = $result['flow']['nodes'][0]['data']['settings']['postQuery'];
        $this->assertSame([9], $filter['postAuthor']);
        $this->assertSame(['category:5'], $filter['postTerms']);
        $this->assertArrayNotHasKey('postStatus', $filter);
        $this->assertArrayNotHasKey('postId', $filter);
    }

    public function test_should_round_trip_post_metadata_actions_and_empty_delete_value(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [];
        foreach (['post.add_meta', 'post.update_meta', 'post.delete_meta'] as $type) {
            $blueprint['steps'][] = ['type' => $type, 'with' => ['post' => ['ref' => 'event.post'],
                'key' => 'reviewed', 'value' => $type === 'post.delete_meta' ? '' : 'yes']];
        }
        $workflow = $this->compile($blueprint);
        $this->assertSame('', $workflow['flow']['nodes'][3]['data']['settings']['metaValue']['expression']);
        $this->assertArrayNotHasKey('isSingle', $workflow['flow']['nodes'][1]['data']['settings']);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_choice_email_options_and_expiry(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [['type' => 'email.ask', 'with' => [
            'to' => ['ref' => 'site.admin_email'], 'subject' => 'Approve', 'message' => 'Please choose',
            'expires_minutes' => 90, 'options' => [['name' => 'yes', 'label' => 'Yes'], ['name' => 'no', 'label' => 'No']],
        ], 'branches' => ['yes' => [$this->email()]]]];
        $workflow = $this->compile($blueprint);
        $this->assertSame(90, $workflow['flow']['nodes'][1]['data']['settings']['expiresInMinutes']);
        [, $result] = $this->editRoundTrip($workflow);
        $this->assertSameBehavior($workflow['flow'], $result['flow']);
        $blueprint['steps'][0]['with']['options'][1]['name'] = 'yes';
        $this->expectException(InvalidArgumentException::class);
        $this->compile($blueprint);
    }

    public function test_should_scope_notification_reader_to_its_read_branch(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [['id' => 'notice', 'type' => 'notification.send', 'with' => [
            'to' => 'administrator', 'subject' => 'Review', 'message' => 'Please read', 'notification_type' => 'info',
        ], 'branches' => ['read' => [['type' => 'user.add_role', 'with' => [
            'user' => ['ref' => 'steps.notice.readBy'], 'role' => 'editor',
        ]]]]]];
        $workflow = $this->compile($blueprint);
        [, $result] = $this->editRoundTrip($workflow);
        $this->assertSameBehavior($workflow['flow'], $result['flow']);
        $blueprint['steps'][0]['branches']['output'] = $blueprint['steps'][0]['branches']['read'];
        $this->expectException(InvalidArgumentException::class);
        $this->compile($blueprint);
    }

    public function test_should_compile_post_terms_and_remove_all(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [
            ['type' => 'post.add_terms', 'with' => ['post' => ['ref' => 'event.post'],
                'terms' => ['taxonomy' => 'category', 'terms' => ['news']]]],
            ['type' => 'post.remove_terms', 'with' => ['post' => ['ref' => 'event.post'],
                'terms' => ['taxonomy' => 'category', 'selectAll' => true]]],
        ];
        $context = new CompilationContext(['post'], ['draft'], 'blueprint', [], ['category'],
            static fn($term, $taxonomy) => $taxonomy === 'category' && ($term === 'news' || $term === 5) ? 5 : null);
        $workflow = (new WorkflowCompiler())->compile($blueprint, $this->catalog(), $context);
        $this->assertSame([5], $workflow['flow']['nodes'][1]['data']['settings']['taxonomyTerms']['terms']);
        $this->assertSame('1', $workflow['flow']['nodes'][2]['data']['settings']['taxonomyTerms']['selectAll']);
        $decompiler = new WorkflowDecompiler();
        $json = $decompiler->decompile($workflow, $this->catalog(), $context);
        $parsed = (new BlueprintParser())->parse($json);
        $result = (new WorkflowCompiler())->compile($parsed, $this->catalog(), $context, false,
            $decompiler->getPreserved(), $decompiler->getIdentities());
        $this->assertSameBehavior($workflow['flow'], $result['flow']);
    }

    public function test_should_round_trip_initialization_and_legacy_triggers(): void
    {
        foreach (['site.initialized', 'site.admin_initialized', 'post.legacy_action'] as $type) {
            $blueprint = $this->blueprint();
            $blueprint['trigger'] = ['type' => $type, 'with' => []];
            $blueprint['steps'] = [$this->email()];
            $workflow = $this->compile($blueprint);
            $this->assertSame($workflow, $this->roundTrip($workflow), $type);
        }
    }

    public function test_should_round_trip_debug_actions_and_omit_optional_settings(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [
            ['type' => 'debug.log', 'with' => ['message' => 'Saved {{event.post.title}}']],
            ['type' => 'debug.ray', 'with' => ['data' => ['input' => true], 'color' => 'blue']],
        ];
        $workflow = $this->compile($blueprint);
        $this->assertArrayNotHasKey('level', $workflow['flow']['nodes'][1]['data']['settings']);
        $this->assertSame('{{input}}', $workflow['flow']['nodes'][2]['data']['settings']['data']['expression']);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_cart_order_actions_and_optional_refund_fields(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['trigger'] = ['type' => 'cart.order_created', 'with' => []];
        $order = ['ref' => 'event.order.id'];
        $blueprint['steps'] = [
            ['type' => 'cart.add_order_note', 'with' => ['order_id' => $order, 'note' => 'Review']],
            ['type' => 'cart.set_order_status', 'with' => ['order_id' => $order, 'status' => 'completed']],
            ['type' => 'cart.refund_order', 'with' => ['order_id' => $order]],
        ];
        $workflow = $this->compile($blueprint);
        $this->assertArrayNotHasKey('refundAmount', $workflow['flow']['nodes'][3]['data']['settings']);
        $this->assertArrayNotHasKey('restock', $workflow['flow']['nodes'][3]['data']['settings']);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_cart_and_woocommerce_actions(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [
            ['type' => 'cart.expire_coupon', 'with' => ['coupon' => 'SAVE10']],
            ['type' => 'cart.duplicate_product', 'with' => ['product_id' => '12']],
            ['type' => 'cart.change_subscription_pause', 'with' => ['subscription_id' => '18', 'action' => 'pause']],
            ['type' => 'woo.expire_coupon', 'with' => ['coupon' => 'SAVE10']],
            ['type' => 'woo.add_order_note', 'with' => ['order_id' => '18', 'note' => 'Review']],
            ['type' => 'woo.set_product_stock', 'with' => ['product' => '12', 'quantity' => '5']],
            ['type' => 'woo.set_product_price', 'with' => ['product' => '12', 'sale_price' => '9.99']],
        ];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }
    public function test_should_round_trip_post_author_actions(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [];
        foreach (['post.add_author', 'post.remove_author', 'post.set_authors'] as $type) {
            $blueprint['steps'][] = ['type' => $type, 'with' => [
                'post' => ['ref' => 'event.post'], 'authors' => 'editor, author',
            ]];
        }
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_woocommerce_membership_and_subscription_actions(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [
            ['type' => 'woo.add_membership', 'with' => ['user_id' => '2', 'plan_id' => '3']],
            ['type' => 'woo.remove_membership', 'with' => ['user_id' => '2', 'plan_id' => '3']],
            ['type' => 'woo.cancel_subscription', 'with' => ['subscription_id' => '4']],
            ['type' => 'woo.change_subscription_status', 'with' => ['subscription_id' => '4', 'status' => 'on-hold']],
        ];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_woocommerce_and_author_events(): void
    {
        foreach (['woo.coupon_applied', 'woo.membership_status_changed', 'woo.order_status_changed',
            'woo.product_price_changed', 'woo.product_stock_changed', 'woo.subscription_status_changed',
            'post.authors_changed'] as $type) {
            $blueprint = $this->blueprint();
            $blueprint['trigger'] = ['type' => $type, 'with' => []];
            $blueprint['steps'] = [$this->email()];
            $workflow = $this->compile($blueprint);
            $this->assertSame($workflow, $this->roundTrip($workflow));
        }
    }

    public function test_should_use_duplicate_post_ids_in_a_later_action(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [
            ['id' => 'copies', 'type' => 'post.duplicate', 'with' => [
                'post' => ['ref' => 'event.post'], 'status' => 'draft',
                'title_prefix' => 'Copy of ', 'copy_featured_image' => false,
            ]],
            ['type' => 'post.add_author', 'with' => [
                'post' => ['ref' => 'steps.copies.newPostIds'], 'authors' => 'editor',
            ]],
        ];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_cart_and_woocommerce_coupon_creation(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [
            ['type' => 'cart.create_coupon', 'with' => ['code' => 'SAVE', 'discount_type' => 'percent', 'amount' => '10']],
            ['type' => 'cart.generate_coupon', 'with' => ['discount_type' => 'fixed', 'amount' => '5', 'email_to' => 'admin@example.com']],
            ['type' => 'woo.create_coupon', 'with' => ['code' => 'SAVE', 'discount_type' => 'fixed_cart', 'amount' => '5']],
            ['type' => 'woo.generate_coupon', 'with' => ['discount_type' => 'percent', 'amount' => '10']],
        ];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_cart_order_filters(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['trigger'] = ['type' => 'cart.order_created', 'with' => [
            'product_ids' => [12, 34], 'customer' => ['mode' => 'role', 'roles' => ['editor']],
            'date_range' => ['start' => '2026-01-01', 'end' => '2026-12-31'],
            'where' => ['left' => ['ref' => 'event.order.amount'], 'op' => 'gt', 'right' => '100'],
        ]];
        $blueprint['steps'] = [$this->email()];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_woocommerce_product_creation(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [['type' => 'woo.create_product', 'with' => [
            'name' => 'Example', 'regular_price' => '12.00', 'sku' => 'EXAMPLE', 'status' => 'draft',
        ]]];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_query_and_bulk_post_actions(): void
    {
        $blueprint = $this->blueprint();
        $filter = ['post_types' => ['post'], 'post_statuses' => ['draft']];
        $blueprint['steps'] = [
            ['id' => 'matches', 'type' => 'post.query', 'with' => $filter],
            ['type' => 'post.add_author', 'with' => ['post' => ['ref' => 'steps.matches.posts'], 'authors' => 'editor']],
            ['type' => 'post.bulk_set_status', 'with' => $filter + ['status' => 'publish']],
            ['type' => 'post.bulk_delete', 'with' => $filter + ['mode' => 'trash']],
        ];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_post_metadata_and_editor_triggers(): void
    {
        foreach ([
            ['post.meta_changed', ['meta_keys' => 'review']],
            ['post.row_action', ['label' => 'Review', 'confirmation' => ['enabled' => true, 'message' => 'Continue?']]],
            ['post.workflow_enabled', ['label' => 'Review']],
        ] as [$type, $extra]) {
            $blueprint = $this->blueprint();
            $blueprint['trigger'] = ['type' => $type, 'with' => ['post_types' => ['post']] + $extra];
            $blueprint['steps'] = [$this->email()];
            $workflow = $this->compile($blueprint);
            $this->assertSame($workflow, $this->roundTrip($workflow));
        }
    }

    public function test_should_round_trip_cart_event_filters(): void
    {
        foreach ([
            ['cart.checkout_completed', ['product_ids' => [1, 2]]],
            ['cart.coupon_applied', ['coupon_codes' => 'SAVE', 'restrict_to_order' => true]],
            ['cart.order_refunded', ['customer' => ['mode' => 'guest']]],
            ['cart.subscription_created', ['subscription_statuses' => ['active']]],
            ['cart.subscription_status_changed', ['old_statuses' => ['active'], 'new_statuses' => ['paused']]],
        ] as [$type, $with]) {
            $blueprint = $this->blueprint();
            $blueprint['trigger'] = ['type' => $type, 'with' => $with];
            $blueprint['steps'] = [$this->email()];
            $workflow = $this->compile($blueprint);
            $this->assertSame($workflow, $this->roundTrip($workflow));
        }
    }

    public function test_should_round_trip_schedule_finished_branch(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['trigger'] = ['type' => 'schedule.trigger', 'with' => ['schedule' => [
            'whenToRun' => 'now', 'dateSource' => 'calendar', 'recurrence' => 'daily',
            'repeatUntil' => 'times', 'repeatTimes' => '2',
        ]], 'branches' => ['output' => [$this->email()], 'finished' => [$this->email('Finished')]]];
        $blueprint['steps'] = [];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_custom_hook_arguments_and_references(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['trigger'] = ['type' => 'hook.received', 'with' => ['hook' => 'my_event',
            'args' => [['name' => 'count', 'type' => 'integer']]]];
        $blueprint['steps'] = [
            ['id' => 'hook', 'type' => 'hook.execute', 'with' => ['hook' => 'my_action',
                'args' => [['name' => 'total', 'type' => 'integer', 'expression' => ['ref' => 'event.count']]]]],
            $this->email(['ref' => 'steps.hook.total']),
        ];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_deactivation_of_current_workflow(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [['type' => 'post.deactivate_workflow', 'with' => [
            'post' => ['ref' => 'event.post'], 'workflow' => ['ref' => 'workflow.current'],
        ]]];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_round_trip_post_updates(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [['type' => 'post.update', 'with' => [
            'post' => ['ref' => 'event.post'],
            'data' => ['title' => 'Updated', 'author' => [2],
                'discussion' => ['commentStatus' => 'open', 'pingStatus' => 'closed']],
        ]]];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_keep_post_password_private_and_preserve_dormant_fields(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [['type' => 'post.update', 'with' => [
            'post' => ['ref' => 'event.post'], 'data' => ['title' => 'Original'],
        ]]];
        $workflow = $this->compile($blueprint);
        $workflow['flow']['nodes'][1]['data']['settings']['postData']['password'] = [
            'update' => false, 'expression' => 'secret-password',
        ];
        $decompiler = new WorkflowDecompiler();
        $json = $decompiler->decompile($workflow, $this->catalog(), $this->context());
        $this->assertStringNotContainsString('secret-password', $json);
        $edited = (new BlueprintParser())->parse($json);
        $edited['steps'][0]['with']['data']['title'] = 'Revised';
        $result = (new WorkflowCompiler())->compile(
            $edited, $this->catalog(), $this->context(), false,
            $decompiler->getPreserved(), $decompiler->getIdentities()
        );
        $this->assertSame(['update' => false, 'expression' => 'secret-password'],
            $result['flow']['nodes'][1]['data']['settings']['postData']['password']);
        $workflow['flow']['nodes'][1]['data']['settings']['postData']['password']['update'] = true;
        $json = (new WorkflowDecompiler())->decompile($workflow, $this->catalog(), $this->context());
        $this->assertStringNotContainsString('secret-password', $json);
        $this->assertArrayHasKey('keep', (new BlueprintParser())->parse($json)['steps'][0]);
    }

    public function test_should_round_trip_query_rules_against_post_fields(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [['type' => 'post.query', 'with' => ['where' => [
            'all' => [
                ['left' => ['ref' => 'query.type'], 'op' => 'eq', 'right' => 'post'],
                ['left' => ['ref' => 'query.status'], 'op' => 'eq', 'right' => 'draft'],
            ],
        ]]], $this->email()];
        $workflow = $this->compile($blueprint);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

    public function test_should_query_by_status_without_filling_optional_post_types(): void
    {
        $blueprint = $this->blueprint();
        $blueprint['steps'] = [
            ['type' => 'post.query', 'with' => ['post_statuses' => ['draft']]],
            $this->email(),
        ];
        $workflow = $this->compile($blueprint);
        $this->assertArrayNotHasKey('postType', $workflow['flow']['nodes'][1]['data']['settings']['postQuery']);
        $this->assertSame($workflow, $this->roundTrip($workflow));
    }

}
