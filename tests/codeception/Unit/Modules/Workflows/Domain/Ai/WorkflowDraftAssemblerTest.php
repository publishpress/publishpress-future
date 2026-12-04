<?php

/**
 * Unit tests for assembling a workflow draft from a model proposal.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Ai;

use Codeception\Test\Unit;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftAssembler;

/**
 * @since 4.13.0
 */
class WorkflowDraftAssemblerTest extends Unit
{
    /**
     * @var \UnitTester
     */
    protected $tester;

    /**
     * @return array<string, array<string, mixed>>
     */
    private function catalog(): array
    {
        return [
            'trigger/core.post-published' => [
                'elementaryType' => 'trigger',
                'reactFlowType' => 'trigger',
                'baseSlug' => 'onPostPublish',
                'version' => 1,
                'fields' => [
                    'postQuery' => [
                        'type' => 'postFilter',
                        'default' => [
                            'postSource' => 'custom',
                            'postType' => ['post'],
                        ],
                    ],
                ],
            ],
            'advanced/core.schedule' => [
                'elementaryType' => 'advanced',
                'reactFlowType' => 'generic',
                'baseSlug' => 'scheduleDelay',
                'version' => 1,
                'fields' => [
                    'schedule' => [
                        'type' => 'schedule',
                        'default' => [],
                    ],
                ],
            ],
            'action/core.send-email' => [
                'elementaryType' => 'action',
                'reactFlowType' => 'generic',
                'baseSlug' => 'sendEmail',
                'version' => 2,
                'fields' => [
                    'recipient' => [
                        'type' => 'expression',
                        'default' => [
                            'expression' => 'admin@example.com',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @since 4.13.0
     */
    public function test_should_build_a_trigger_then_an_action_with_an_edge_and_draft_ready_flow(): void
    {
        $result = (new WorkflowDraftAssembler())->assemble(
            [
                'title' => '  <b>Publish</b>  later  ',
                'description' => '<i>After</i> publish',
                'nodes' => [
                    [
                        'name' => 'trigger/core.post-published',
                        'settings' => [
                            'postQuery' => [
                                'postType' => ['post', 'page'],
                            ],
                        ],
                    ],
                    [
                        'name' => 'action/core.send-email',
                        'settings' => [
                            'recipient' => 'editor@example.com',
                        ],
                    ],
                ],
            ],
            $this->catalog()
        );

        $this->assertTrue($result['ok']);
        $this->assertSame('', $result['error']);
        $this->assertSame('Publish later', $result['title']);
        $this->assertSame('After publish', $result['description']);
        $this->assertArrayNotHasKey('editorVersion', $result['flow']);
        $this->assertSame(['x' => 360, 'y' => 80, 'zoom' => 1], $result['flow']['viewport']);
        $this->assertCount(2, $result['flow']['nodes']);
        $this->assertCount(1, $result['flow']['edges']);

        $trigger = $result['flow']['nodes'][0];
        $action = $result['flow']['nodes'][1];

        $this->assertSame('onPostPublish_1', $trigger['id']);
        $this->assertSame('trigger', $trigger['type']);
        $this->assertSame(['x' => 0, 'y' => 0], $trigger['position']);
        $this->assertSame(['x' => 0, 'y' => 0], $trigger['positionAbsolute']);
        $this->assertSame(160, $trigger['width']);
        $this->assertSame(68, $trigger['height']);
        $this->assertSame('trigger/core.post-published', $trigger['data']['name']);
        $this->assertSame('trigger', $trigger['data']['elementaryType']);
        $this->assertSame(1, $trigger['data']['version']);
        $this->assertSame('onPostPublish1', $trigger['data']['slug']);
        $this->assertSame(['post', 'page'], $trigger['data']['settings']['postQuery']['postType']);
        $this->assertSame('custom', $trigger['data']['settings']['postQuery']['postSource']);

        $this->assertSame('sendEmail_2', $action['id']);
        $this->assertSame('generic', $action['type']);
        $this->assertSame(['x' => 0, 'y' => 140], $action['position']);
        $this->assertSame('sendEmail2', $action['data']['slug']);
        $this->assertSame(
            ['expression' => 'editor@example.com'],
            $action['data']['settings']['recipient']
        );

        $this->assertSame(
            [
                'source' => 'onPostPublish_1',
                'target' => 'sendEmail_2',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
                'type' => 'genericEdge',
                'id' => 'onPostPublish_1-output-sendEmail_2-input',
                'markerEnd' => ['type' => 'arrowclosed'],
            ],
            $result['flow']['edges'][0]
        );
    }

    /**
     * @since 4.13.0
     */
    public function test_should_reject_an_unknown_node_name(): void
    {
        $result = (new WorkflowDraftAssembler())->assemble(
            [
                'title' => 'Broken',
                'description' => 'Has an unknown step',
                'nodes' => [
                    [
                        'name' => 'trigger/core.post-published',
                        'settings' => [],
                    ],
                    [
                        'name' => 'action/missing.step',
                        'settings' => [],
                    ],
                ],
            ],
            $this->catalog()
        );

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('action/missing.step', $result['error']);
        $this->assertSame([], $result['flow']);
    }

    /**
     * @since 4.13.0
     */
    public function test_should_reject_a_trigger_that_is_not_first(): void
    {
        $result = (new WorkflowDraftAssembler())->assemble(
            [
                'title' => 'Backwards',
                'description' => 'Action before trigger',
                'nodes' => [
                    [
                        'name' => 'action/core.send-email',
                        'settings' => [],
                    ],
                    [
                        'name' => 'trigger/core.post-published',
                        'settings' => [],
                    ],
                ],
            ],
            $this->catalog()
        );

        $this->assertFalse($result['ok']);
        $this->assertSame('The workflow must start with exactly one trigger.', $result['error']);
        $this->assertSame([], $result['flow']);
    }

    /**
     * @since 4.13.0
     */
    public function test_should_reject_more_than_8_nodes(): void
    {
        $nodes = [];

        for ($index = 0; $index < 9; $index++) {
            $nodes[] = [
                'name' => 'trigger/core.post-published',
                'settings' => [],
            ];
        }

        $result = (new WorkflowDraftAssembler())->assemble(
            [
                'title' => 'Too long',
                'description' => 'Nine steps',
                'nodes' => $nodes,
            ],
            $this->catalog()
        );

        $this->assertFalse($result['ok']);
        $this->assertSame('A workflow must contain between 1 and 8 steps.', $result['error']);
        $this->assertSame([], $result['flow']);
    }

    /**
     * @since 4.13.0
     */
    public function test_should_keep_schedule_date_offset_only_when_it_matches(): void
    {
        $assembler = new WorkflowDraftAssembler();
        $valid = $assembler->assemble(
            [
                'title' => 'Wait',
                'description' => 'Wait a week',
                'nodes' => [
                    [
                        'name' => 'trigger/core.post-published',
                        'settings' => [],
                    ],
                    [
                        'name' => 'advanced/core.schedule',
                        'settings' => [
                            'schedule' => [
                                'whenToRun' => 'date',
                                'dateOffset' => '+7 days',
                                'priority' => 1,
                            ],
                        ],
                    ],
                ],
            ],
            $this->catalog()
        );
        $schedule = $valid['flow']['nodes'][1]['data']['settings']['schedule'];

        $this->assertTrue($valid['ok']);
        $this->assertSame('+7 days', $schedule['dateOffset']);
        $this->assertSame('offset', $schedule['whenToRun']);
        $this->assertSame(10, $schedule['priority']);

        $invalid = $assembler->assemble(
            [
                'title' => 'Wait',
                'description' => 'Bad offset',
                'nodes' => [
                    [
                        'name' => 'trigger/core.post-published',
                        'settings' => [],
                    ],
                    [
                        'name' => 'advanced/core.schedule',
                        'settings' => [
                            'schedule' => [
                                'whenToRun' => 'date',
                                'dateOffset' => 'tomorrow',
                            ],
                        ],
                    ],
                ],
            ],
            $this->catalog()
        );
        $fallback = $invalid['flow']['nodes'][1]['data']['settings']['schedule'];

        $this->assertTrue($invalid['ok']);
        $this->assertSame('+1 day', $fallback['dateOffset']);
        $this->assertSame('offset', $fallback['whenToRun']);
    }

    /**
     * @since 4.13.0
     */
    public function test_should_drop_unknown_setting_keys(): void
    {
        $result = (new WorkflowDraftAssembler())->assemble(
            [
                'title' => 'Mail',
                'description' => 'Drops extra keys',
                'nodes' => [
                    [
                        'name' => 'trigger/core.post-published',
                        'settings' => [
                            'leaked' => 'secret',
                        ],
                    ],
                    [
                        'name' => 'action/core.send-email',
                        'settings' => [
                            'recipient' => 'editor@example.com',
                            'leaked' => 'secret',
                        ],
                    ],
                ],
            ],
            $this->catalog()
        );

        $this->assertTrue($result['ok']);
        $this->assertArrayNotHasKey('leaked', $result['flow']['nodes'][0]['data']['settings']);
        $this->assertArrayNotHasKey('leaked', $result['flow']['nodes'][1]['data']['settings']);
        $this->assertArrayHasKey('recipient', $result['flow']['nodes'][1]['data']['settings']);
    }

    /**
     * @since 4.13.0
     */
    public function test_should_store_expression_string_as_expression_object(): void
    {
        $result = (new WorkflowDraftAssembler())->assemble(
            [
                'title' => 'Mail',
                'description' => 'Expression string',
                'nodes' => [
                    [
                        'name' => 'trigger/core.post-published',
                        'settings' => [],
                    ],
                    [
                        'name' => 'action/core.send-email',
                        'settings' => [
                            'recipient' => '<b>editor@example.com</b>',
                        ],
                    ],
                ],
            ],
            $this->catalog()
        );

        $this->assertTrue($result['ok']);
        $this->assertSame(
            ['expression' => 'editor@example.com'],
            $result['flow']['nodes'][1]['data']['settings']['recipient']
        );
    }
}
