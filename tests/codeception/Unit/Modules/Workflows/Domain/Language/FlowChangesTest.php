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
            ['op' => 'update', 'name' => 'Send email', 'slug' => 'sendEmail2', 'params' => ['subject']],
            ['op' => 'add', 'name' => 'Send email', 'slug' => 'sendEmail3'],
        ], $changes);
        $removed = (new FlowChanges())->describe($after, $before, ['action/core.send-email' => 'Send email']);
        $this->assertContains(['op' => 'remove', 'name' => 'Send email', 'slug' => 'sendEmail3'], $removed);
    }

    public function test_should_report_connection_only_changes(): void
    {
        $nodes = [$this->node('a', 'one'), $this->node('b', 'two')];
        $before = ['nodes' => $nodes, 'edges' => [['source' => 'a', 'sourceHandle' => 'output', 'target' => 'b']]];
        $after = ['nodes' => $nodes, 'edges' => []];
        $this->assertSame([['op' => 'connections']], (new FlowChanges())->describe($before, $after));
        $this->assertSame([], (new FlowChanges())->describe($before, $before));
    }
}
