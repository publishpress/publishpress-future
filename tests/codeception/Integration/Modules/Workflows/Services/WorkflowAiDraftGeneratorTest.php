<?php

/**
 * @package     PublishPress\Future
 */

namespace Tests\Modules\Workflows\Services;

use PublishPress\Future\Modules\Workflows\Services\WorkflowAiDraftGenerator;
use lucatume\WPBrowser\TestCase\WPTestCase;

class WorkflowAiDraftGeneratorTest extends WPTestCase
{
    public function testCompactFlowForPromptReturnsNullForEmpty(): void
    {
        $this->assertNull(WorkflowAiDraftGenerator::compactFlowForPrompt(null));
        $this->assertNull(WorkflowAiDraftGenerator::compactFlowForPrompt(['nodes' => []]));
    }

    public function testCompactFlowForPromptBuildsAiShape(): void
    {
        $compact = WorkflowAiDraftGenerator::compactFlowForPrompt([
            'nodes' => [
                [
                    'id' => 'n1',
                    'position' => ['x' => 10, 'y' => 20],
                    'data' => [
                        'name' => 'trigger/test',
                        'slug' => 'onPublish1',
                        'settings' => ['postType' => ['post']],
                    ],
                ],
            ],
            'edges' => [
                [
                    'id' => 'e1',
                    'source' => 'n1',
                    'target' => 'n2',
                    'sourceHandle' => 'output',
                    'targetHandle' => 'input',
                ],
            ],
        ]);

        $this->assertIsArray($compact);
        $this->assertCount(1, $compact['nodes']);
        $this->assertSame('n1', $compact['nodes'][0]['id']);
        $this->assertSame('trigger/test', $compact['nodes'][0]['name']);
        $this->assertSame('{"postType":["post"]}', $compact['nodes'][0]['settings']);
        $this->assertCount(1, $compact['edges']);
    }
}