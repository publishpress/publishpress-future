<?php

/**
 * Verify proposal changes are described by step name and editor name.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Language;

use Codeception\Test\Unit;
use PublishPress\Future\Modules\Workflows\Domain\Language\FlowChanges;

class FlowChangesTest extends Unit
{
    private function node(string $id, string $slug, array $settings = []): array
    {
        return ['id' => $id, 'data' => ['name' => 'action/core.send-email', 'slug' => $slug, 'settings' => $settings]];
    }

    public function test_should_list_added_edited_and_removed_steps_by_name_and_slug(): void
    {
        $before = ['nodes' => [
            $this->node('a', 'sendEmail1', ['subject' => ['expression' => 'Hi'], 'message' => '']),
            $this->node('b', 'sendEmail2', ['subject' => ['expression' => 'Old']]),
        ], 'edges' => []];
        $after = ['nodes' => [
            $this->node('a', 'sendEmail1', ['subject' => ['expression' => 'Hi'], 'extra' => []]),
            $this->node('b', 'sendEmail2', ['subject' => ['expression' => 'New']]),
            $this->node('c', 'sendEmail3'),
        ], 'edges' => []];
        $changes = (new FlowChanges())->describe($before, $after, ['action/core.send-email' => 'Send email']);
        $this->assertSame([
            ['op' => 'update', 'name' => 'Send email', 'slug' => 'sendEmail2', 'params' => ['subject'],
                'fields' => [['name' => 'subject', 'before' => 'Old', 'after' => 'New']]],
            ['op' => 'add', 'name' => 'Send email', 'slug' => 'sendEmail3', 'fields' => []],
        ], $changes);
        $removed = (new FlowChanges())->describe($after, $before, ['action/core.send-email' => 'Send email']);
        $this->assertContains(['op' => 'remove', 'name' => 'Send email', 'slug' => 'sendEmail3'], $removed);
    }

    public function test_should_show_values_computed_from_the_compiled_flows_as_plain_text(): void
    {
        $status = ['id' => 's', 'data' => ['name' => 'action/core.post-change-status', 'slug' => 'changeStatus1',
            'settings' => ['post' => ['variable' => 'onPostPublish1.postAfter'], 'newStatus' => ['status' => 'draft']]]];
        $trigger = ['id' => 't', 'data' => ['name' => 'trigger/core.post-published', 'slug' => 'onPostPublish1',
            'settings' => ['postQuery' => ['postSource' => 'custom', 'postType' => ['post'], 'postId' => [], 'postStatus' => []]]]];
        $before = ['nodes' => [$trigger, $status], 'edges' => []];
        $after = $before;
        $after['nodes'][0]['data']['settings']['postQuery']['postType'] = ['post', 'page'];
        $after['nodes'][1]['data']['settings']['newStatus']['status'] = 'trash';
        $after['nodes'][] = ['id' => 'w', 'data' => ['name' => 'advanced/core.schedule', 'slug' => 'wait1',
            'settings' => ['schedule' => ['whenToRun' => 'offset', 'dateOffset' => '+7 days']]]];
        $changes = (new FlowChanges())->describe($before, $after);
        $this->assertSame([['name' => 'postQuery', 'before' => 'postSource: custom; postType: post',
            'after' => 'postSource: custom; postType: post, page']], $changes[0]['fields']);
        $this->assertSame([['name' => 'newStatus', 'before' => 'draft', 'after' => 'trash']], $changes[1]['fields']);
        $this->assertSame([['name' => 'schedule', 'after' => '7 days']], $changes[2]['fields']);

        $long = $this->node('a', 'sendEmail1', ['message' => ['expression' => str_repeat('x', 1000) . "\0"]]);
        $field = (new FlowChanges())->describe(['nodes' => []], ['nodes' => [$long]])[0]['fields'][0];
        $this->assertLessThanOrEqual(310, strlen($field['after']));
        $this->assertStringNotContainsString("\0", $field['after']);
    }

    public function test_should_flag_new_and_external_recipients(): void
    {
        $before = ['nodes' => [
            $this->node('a', 'sendEmail1', ['recipient' => ['expression' => 'editor@example.com']]),
        ], 'edges' => []];
        $after = ['nodes' => [
            $this->node('a', 'sendEmail1', ['recipient' => ['expression' => 'editor@example.com, Boss@Other.test']]),
            $this->node('b', 'sendEmail2', ['recipient' => ['expression' => 'news@mail.example.com']]),
            $this->node('c', 'sendEmail3', ['recipient' => ['expression' => '{{global.site.admin_email}}']]),
        ], 'edges' => []];
        $changes = array_column((new FlowChanges())->describe($before, $after, [], ['example.com']), null, 'slug');
        $this->assertTrue($changes['sendEmail1']['recipientChanged']);
        $this->assertSame([['address' => 'boss@other.test', 'external' => true]], $changes['sendEmail1']['newRecipients']);
        $this->assertSame([['address' => 'news@mail.example.com', 'external' => false]], $changes['sendEmail2']['newRecipients']);
        $this->assertTrue($changes['sendEmail3']['recipientChanged']);
        $this->assertSame([], $changes['sendEmail3']['newRecipients']);
        $this->assertSame('editor@example.com', $changes['sendEmail1']['fields'][0]['before']);

        $unchanged = (new FlowChanges())->describe($before, ['nodes' => [
            $this->node('a', 'sendEmail1', ['recipient' => ['expression' => 'editor@example.com'], 'subject' => ['expression' => 'Hi']]),
        ]], [], ['example.com']);
        $this->assertArrayNotHasKey('recipientChanged', $unchanged[0]);

        $interaction = $this->node('i', 'interaction1', [
            'responders' => ['expression' => 'administrator, reviewer@other.test'],
            'emailTo' => ['expression' => 'reviewer@other.test, editor@example.com'],
        ]);
        $notes = array_column(
            (new FlowChanges())->describe($before, ['nodes' => [$interaction]], [], ['example.com']),
            null,
            'slug'
        )['interaction1'];
        $this->assertTrue($notes['recipientChanged']);
        $this->assertSame([['address' => 'reviewer@other.test', 'external' => true]], $notes['newRecipients']);
    }

    private function edge(string $source, string $target, string $handle = 'output', string $input = 'input'): array
    {
        return ['id' => $source . $handle . $target, 'source' => $source, 'sourceHandle' => $handle,
            'target' => $target, 'targetHandle' => $input, 'type' => 'genericEdge'];
    }

    public function test_should_warn_for_added_or_changed_risky_steps_but_not_unchanged_steps(): void
    {
        $node = $this->node('a', 'sendEmail1', ['subject' => ['expression' => 'Hi']]);
        $risks = ['action/core.send-email' => 'Review the recipients.'];
        $added = (new FlowChanges())->describe([], ['nodes' => [$node]], [], [], $risks);
        $this->assertSame('Review the recipients.', $added[0]['risk']);
        $updated = $node;
        $updated['data']['settings']['subject']['expression'] = 'Changed';
        $changes = (new FlowChanges())->describe(['nodes' => [$node]], ['nodes' => [$updated]], [], [], $risks);
        $this->assertSame('Review the recipients.', $changes[0]['risk']);
        $this->assertSame([], (new FlowChanges())->describe(['nodes' => [$node]], ['nodes' => [$node]], [], [], $risks));
    }

    public function test_should_warn_when_pending_interaction_behavior_changes(): void
    {
        $pause = ['id' => 'p', 'data' => ['name' => 'advanced/user-interaction', 'slug' => 'interaction1',
            'settings' => ['options' => [['name' => 'yes', 'label' => 'Yes']]]]];
        $email = $this->node('e', 'email1', ['subject' => ['expression' => 'Old']]);
        $before = ['nodes' => [$pause, $email], 'edges' => [$this->edge('p', 'e', 'yes')]];
        $after = $before;
        $after['nodes'][1]['data']['settings']['subject']['expression'] = 'New';
        $changes = (new FlowChanges())->describe($before, $after);
        $this->assertStringContainsString('Pending runs or old links', $changes[0]['risk']);
        $this->assertSame([], (new FlowChanges())->describe($before, $before));
    }

    public function test_should_warn_when_a_pausing_step_is_removed(): void
    {
        $pause = ['id' => 'p', 'data' => ['name' => 'advanced/core.send-choice-email',
            'slug' => 'sendChoiceEmail1', 'settings' => []]];
        $changes = (new FlowChanges())->describe(['nodes' => [$pause]], ['nodes' => []]);
        $this->assertStringContainsString('may no longer resume', $changes[0]['risk']);
    }

    public function test_should_warn_when_a_notification_branch_introduces_a_shared_step(): void
    {
        $notification = ['id' => 'n', 'data' => ['name' => 'action/core.send-in-site-notification',
            'slug' => 'notification1', 'settings' => []]];
        $email = $this->node('e', 'email1');
        $before = ['nodes' => [$notification, $email], 'edges' => [$this->edge('n', 'e')]];
        $after = $before;
        $after['edges'][] = $this->edge('n', 'e', 'read');
        $changes = (new FlowChanges())->describe($before, $after);
        $this->assertStringContainsString('more than once', $changes[0]['risk']);
    }

    public function test_should_report_connection_only_changes(): void
    {
        $nodes = [$this->node('a', 'one'), $this->node('b', 'two')];
        $before = ['nodes' => $nodes, 'edges' => [$this->edge('a', 'b')]];
        $after = ['nodes' => $nodes, 'edges' => []];
        $this->assertSame([['op' => 'connect', 'name' => 'Send email', 'slug' => 'two',
            'fields' => [['name' => 'follows', 'before' => 'Send email (one)', 'after' => '']]]],
            (new FlowChanges())->describe($before, $after, ['action/core.send-email' => 'Send email']));
        $this->assertSame([], (new FlowChanges())->describe($before, $before));
        // Edge order, edge ids and layout are not changes.
        $moved = $before;
        $moved['edges'][0]['id'] = 'other';
        $moved['nodes'][0]['position'] = ['x' => 99, 'y' => 99];
        $this->assertSame([], (new FlowChanges())->describe($before, $moved));
        // The input handle is part of the connection.
        $input = $before;
        $input['edges'][0]['targetHandle'] = 'other';
        $this->assertSame('action/core.send-email (one) → other', (new FlowChanges())->describe($before, $input)[0]['fields'][0]['after']);
    }

    public function test_should_show_a_branch_change_next_to_a_settings_change(): void
    {
        $condition = ['id' => 'c', 'data' => ['name' => 'advanced/core.conditional', 'slug' => 'conditionalSplit1', 'settings' => []]];
        $email = $this->node('e', 'sendEmail1', ['subject' => ['expression' => 'Old']]);
        $before = ['nodes' => [$condition, $email], 'edges' => [$this->edge('c', 'e', 'true')]];
        $after = ['nodes' => [$condition, $this->node('e', 'sendEmail1', ['subject' => ['expression' => 'New']])],
            'edges' => [$this->edge('c', 'e', 'false')]];
        $changes = (new FlowChanges())->describe($before, $after,
            ['action/core.send-email' => 'Send email', 'advanced/core.conditional' => 'Condition']);
        $this->assertSame([
            ['op' => 'update', 'name' => 'Send email', 'slug' => 'sendEmail1', 'params' => ['subject'],
                'fields' => [['name' => 'subject', 'before' => 'Old', 'after' => 'New']]],
            ['op' => 'connect', 'name' => 'Send email', 'slug' => 'sendEmail1', 'fields' => [['name' => 'follows',
                'before' => 'Condition (conditionalSplit1): true', 'after' => 'Condition (conditionalSplit1): false']]],
        ], $changes);
    }

    public function test_should_not_report_rewiring_that_an_added_or_removed_step_explains(): void
    {
        $before = ['nodes' => [$this->node('a', 'one'), $this->node('b', 'two')], 'edges' => [$this->edge('a', 'b')]];
        $after = ['nodes' => [$this->node('a', 'one'), $this->node('n', 'new'), $this->node('b', 'two')],
            'edges' => [$this->edge('a', 'n'), $this->edge('n', 'b')]];
        $this->assertSame(['add'], array_column((new FlowChanges())->describe($before, $after), 'op'));
        // A new step says where it runs.
        $this->assertSame([['name' => 'follows', 'after' => 'action/core.send-email (one)']],
            (new FlowChanges())->describe($before, $after)[0]['fields']);
        $this->assertSame(['remove'], array_column((new FlowChanges())->describe($after, $before), 'op'));
    }

    public function test_should_describe_title_and_description_changes(): void
    {
        $changes = new FlowChanges();
        $this->assertSame([], $changes->describeDetails(['title' => 'A', 'description' => ''], ['title' => 'A']));
        $this->assertSame([['op' => 'workflow', 'fields' => [
            ['name' => 'title', 'before' => 'A', 'after' => 'B'],
            ['name' => 'description', 'before' => 'Old', 'after' => ''],
        ]]], $changes->describeDetails(['title' => 'A', 'description' => 'Old'], ['title' => 'B', 'description' => '']));
    }
}
