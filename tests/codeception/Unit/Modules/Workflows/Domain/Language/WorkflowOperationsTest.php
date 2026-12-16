<?php

/**
 * Verify targeted edit operations change only the addressed steps.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Language;

use Codeception\Test\Unit;
use InvalidArgumentException;
use PublishPress\Future\Modules\Workflows\Domain\Language\WorkflowOperations;

class WorkflowOperationsTest extends Unit
{
    private function blueprint(): array
    {
        return ['version' => 1, 'title' => 'Orders',
            'trigger' => ['id' => 'node_1', 'type' => 'cart.order_created', 'with' => []],
            'steps' => [
                ['id' => 'node_2', 'if' => ['left' => ['ref' => 'event.order.amount'], 'op' => 'gt', 'right' => '120'],
                    'then' => [['id' => 'node_3', 'type' => 'email.send', 'with' => ['subject' => 'Big']]],
                    'else' => []],
                ['id' => 'node_4', 'type' => 'email.send', 'with' => ['subject' => 'Done', 'message' => 'x']],
            ]];
    }

    public function test_should_update_only_listed_parameters(): void
    {
        $result = (new WorkflowOperations())->apply($this->blueprint(), ['operations' => [
            ['op' => 'update', 'id' => 'node_4', 'with' => ['subject' => 'New', 'message' => null]],
            ['op' => 'update', 'id' => 'node_2', 'with' => ['right' => '200']],
        ]]);
        $this->assertSame(['subject' => 'New'], $result['steps'][1]['with']);
        $this->assertSame('200', $result['steps'][0]['if']['right']);
        $this->assertSame($this->blueprint()['steps'][0]['then'], $result['steps'][0]['then']);
    }

    public function test_should_add_after_into_branches_and_remove(): void
    {
        $step = ['type' => 'wait', 'with' => ['for' => '1 day']];
        $result = (new WorkflowOperations())->apply($this->blueprint(), ['operations' => [
            ['op' => 'add', 'after' => 'trigger', 'step' => $step],
            ['op' => 'add', 'into' => 'node_2', 'branch' => 'else', 'step' => $step],
            ['op' => 'add', 'after' => 'node_3', 'step' => $step],
            ['op' => 'remove', 'id' => 'node_4'],
        ]]);
        $this->assertSame($step, $result['steps'][0]);
        $this->assertSame([$step], $result['steps'][1]['else']);
        $this->assertSame('node_3', $result['steps'][1]['then'][0]['id']);
        $this->assertSame($step, $result['steps'][1]['then'][1]);
        $this->assertCount(2, $result['steps']);
    }

    public function test_should_reject_unknown_ids_and_trigger_removal(): void
    {
        foreach ([['op' => 'remove', 'id' => 'node_9'], ['op' => 'remove', 'id' => 'trigger']] as $operation) {
            try {
                (new WorkflowOperations())->apply($this->blueprint(), ['operations' => [$operation]]);
                $this->fail('Invalid operation was accepted');
            } catch (InvalidArgumentException $exception) {
                $this->assertNotSame('', $exception->getMessage());
            }
        }
    }

    public function test_should_accept_metadata_only_changes_and_reject_empty_ones(): void
    {
        $blueprint = $this->blueprint() + ['description' => 'Old'];
        $renamed = (new WorkflowOperations())->apply($blueprint, ['operations' => [], 'title' => 'Big orders']);
        $this->assertSame('Big orders', $renamed['title']);
        $this->assertSame($blueprint['steps'], $renamed['steps']);
        $this->assertSame($blueprint['trigger'], $renamed['trigger']);
        $this->assertSame('Old', $renamed['description']);

        $cleared = (new WorkflowOperations())->apply($blueprint, ['operations' => [], 'description' => null]);
        $this->assertArrayNotHasKey('description', $cleared);
        $this->assertSame($blueprint['steps'], $cleared['steps']);

        foreach ([['operations' => []], ['operations' => [], 'title' => 'Orders'], ['operations' => [], 'title' => null],
            ['operations' => [], 'description' => 'Old'], ['title' => 'New']] as $document) {
            try {
                (new WorkflowOperations())->apply($blueprint, $document);
                $this->fail('An empty change was accepted: ' . json_encode($document));
            } catch (InvalidArgumentException $exception) {
                $this->assertStringStartsWith('operations:', $exception->getMessage());
            }
        }
        // Clearing an absent description changes nothing either.
        $this->expectException(InvalidArgumentException::class);
        (new WorkflowOperations())->apply($this->blueprint(), ['operations' => [], 'description' => null]);
    }

    public function test_should_replace_the_trigger_and_report_the_change(): void
    {
        $operations = new WorkflowOperations();
        $trigger = ['type' => 'post.published', 'with' => ['post_types' => ['post']]];
        $result = $operations->apply($this->blueprint(), ['operations' => [
            ['op' => 'replace', 'id' => 'trigger', 'step' => $trigger],
        ]], ['node_1' => 'onCartOrderCreated1']);
        $this->assertSame($trigger, $result['trigger']);
        $this->assertSame([['op' => 'replace', 'step' => 'post.published',
            'target' => ['kind' => 'trigger', 'label' => 'onCartOrderCreated1']]], $operations->getChanges());
    }
}
