<?php

/**
 * @package     PublishPress\Future
 */

namespace Tests\Modules\Workflows\Services;

use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;
use PublishPress\Future\Modules\Workflows\Services\WorkflowAiDraftValidator;
use lucatume\WPBrowser\TestCase\WPTestCase;
use WP_Error;

class WorkflowAiDraftValidatorTest extends WPTestCase
{
    private WorkflowAiDraftValidator $validator;

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $catalog;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new WorkflowAiDraftValidator();
        $this->catalog = [
            'trigger/test-publish' => [
                'name' => 'trigger/test-publish',
                'type' => 'generic',
                'elementaryType' => StepTypesModel::STEP_TYPE_TRIGGER,
                'version' => 1,
                'baseSlug' => 'onPublish',
                'handleSchema' => [
                    'source' => [['id' => 'output']],
                    'target' => [],
                ],
                'settingFields' => [],
            ],
            'action/test-status' => [
                'name' => 'action/test-status',
                'type' => 'generic',
                'elementaryType' => StepTypesModel::STEP_TYPE_ACTION,
                'version' => 1,
                'baseSlug' => 'movePostToStatus',
                'handleSchema' => [
                    'source' => [['id' => 'output']],
                    'target' => [['id' => 'input']],
                ],
                'settingFields' => [
                    [
                        'name' => 'newStatus',
                        'type' => 'postStatus',
                    ],
                ],
            ],
            'advanced/interaction' => [
                'name' => 'advanced/interaction',
                'type' => 'generic',
                'elementaryType' => StepTypesModel::STEP_TYPE_ADVANCED,
                'version' => 1,
                'baseSlug' => 'userInteraction',
                'handleSchema' => [
                    'source' => [
                        [
                            'id' => 'output',
                            'type' => '__dynamic__:options',
                        ],
                    ],
                    'target' => [['id' => 'input']],
                ],
                'settingFields' => [
                    [
                        'name' => 'options',
                        'type' => 'interactiveCustomOptions',
                        'default' => [
                            [
                                'name' => 'approve',
                                'label' => 'Approve',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $nodes
     * @param list<array<string, mixed>> $edges
     *
     * @return array{title: string, nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>}
     */
    private function draftPayload(array $nodes, array $edges, string $title = 'Test workflow'): array
    {
        return [
            'title' => $title,
            'nodes' => $nodes,
            'edges' => $edges,
        ];
    }

    public function testValidDraftIsNormalized(): void
    {
        $result = $this->validator->validateAndNormalize($this->draftPayload([
                [
                    'id' => 'trigger1',
                    'name' => 'trigger/test-publish',
                    'slug' => 'onPublish1',
                    'position' => ['x' => 10, 'y' => 20],
                    'settings' => [],
                ],
                [
                    'id' => 'action1',
                    'name' => 'action/test-status',
                    'slug' => 'movePostToStatus1',
                    'position' => ['x' => 10, 'y' => 200],
                    'settings' => [
                        'newStatus' => 'draft',
                        'ignored' => 'drop-me',
                    ],
                ],
        ], [
            [
                'id' => 'edge1',
                'source' => 'trigger1',
                'target' => 'action1',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
            ],
        ]), $this->catalog);

        $this->assertIsArray($result);
        $this->assertSame('Test workflow', $result['title']);
        $this->assertCount(2, $result['nodes']);
        $this->assertSame('action/test-status', $result['nodes'][1]['data']['name']);
        $this->assertSame(['status' => 'draft'], $result['nodes'][1]['data']['settings']['newStatus']);
        $this->assertArrayNotHasKey('ignored', $result['nodes'][1]['data']['settings']);
        $this->assertCount(1, $result['edges']);
        $this->assertSame('genericEdge', $result['edges'][0]['type']);
        $this->assertSame(['type' => 'arrowclosed'], $result['edges'][0]['markerEnd']);
    }

    public function testSettingsJsonStringIsParsed(): void
    {
        $result = $this->validator->validateAndNormalize($this->draftPayload([
            [
                'id' => 'trigger1',
                'name' => 'trigger/test-publish',
                'slug' => 'onPublish1',
                'position' => ['x' => 0, 'y' => 0],
                'settings' => '{}',
            ],
            [
                'id' => 'action1',
                'name' => 'action/test-status',
                'slug' => 'movePostToStatus1',
                'position' => ['x' => 0, 'y' => 100],
                'settings' => wp_json_encode([
                    'newStatus' => 'draft',
                ]),
            ],
        ], [
            [
                'id' => 'edge1',
                'source' => 'trigger1',
                'target' => 'action1',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
            ],
        ]), $this->catalog);

        $this->assertIsArray($result);
        $this->assertSame(
            ['status' => 'draft'],
            $result['nodes'][1]['data']['settings']['newStatus']
        );
    }

    public function testDuplicateNodeIdsReturnError(): void
    {
        $result = $this->validator->validateAndNormalize($this->draftPayload([
            [
                'id' => 'step1',
                'name' => 'trigger/test-publish',
                'slug' => 'onPublish1',
                'position' => ['x' => 0, 'y' => 0],
            ],
            [
                'id' => 'step1',
                'name' => 'action/test-status',
                'slug' => 'movePostToStatus1',
                'position' => ['x' => 0, 'y' => 100],
            ],
        ], []), $this->catalog);

        $this->assertInstanceOf(WP_Error::class, $result);
    }

    public function testUnknownNodeNameIsRejected(): void
    {
        $result = $this->validator->validateAndNormalize($this->draftPayload([
            [
                'id' => 'trigger1',
                'name' => 'trigger/unknown',
                'slug' => 'onPublish1',
                'position' => ['x' => 0, 'y' => 0],
            ],
            [
                'id' => 'action1',
                'name' => 'action/test-status',
                'slug' => 'movePostToStatus1',
                'position' => ['x' => 0, 'y' => 100],
            ],
        ], []), $this->catalog);

        $this->assertInstanceOf(WP_Error::class, $result);
    }

    public function testDanglingEdgeIsDropped(): void
    {
        $result = $this->validator->validateAndNormalize($this->draftPayload([
            [
                'id' => 'trigger1',
                'name' => 'trigger/test-publish',
                'slug' => 'onPublish1',
                'position' => ['x' => 0, 'y' => 0],
            ],
            [
                'id' => 'action1',
                'name' => 'action/test-status',
                'slug' => 'movePostToStatus1',
                'position' => ['x' => 0, 'y' => 100],
                'settings' => ['newStatus' => 'draft'],
            ],
        ], [
            [
                'id' => 'edge1',
                'source' => 'trigger1',
                'target' => 'missing',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
            ],
            [
                'id' => 'edge2',
                'source' => 'trigger1',
                'target' => 'action1',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
            ],
        ]), $this->catalog);

        $this->assertIsArray($result);
        $this->assertCount(1, $result['edges']);
    }

    public function testMissingTriggerOrActionFails(): void
    {
        $result = $this->validator->validateAndNormalize($this->draftPayload([
            [
                'id' => 'action1',
                'name' => 'action/test-status',
                'slug' => 'movePostToStatus1',
                'position' => ['x' => 0, 'y' => 100],
            ],
        ], []), $this->catalog);

        $this->assertInstanceOf(WP_Error::class, $result);
    }

    public function testTitleIsSanitizedTrimmedAndMaxLength(): void
    {
        $suffix = str_repeat('extra ', 40);
        $rawTitle = "  <strong>Publish</strong>   pages\n\tafter\t delay  " . $suffix;

        $result = $this->validator->validateAndNormalize(
            $this->draftPayload([
                [
                    'id' => 'trigger1',
                    'name' => 'trigger/test-publish',
                    'slug' => 'onPublish1',
                    'position' => ['x' => 0, 'y' => 0],
                ],
                [
                    'id' => 'action1',
                    'name' => 'action/test-status',
                    'slug' => 'movePostToStatus1',
                    'position' => ['x' => 0, 'y' => 100],
                    'settings' => ['newStatus' => 'draft'],
                ],
            ], [
                [
                    'source' => 'trigger1',
                    'target' => 'action1',
                    'sourceHandle' => 'output',
                    'targetHandle' => 'input',
                ],
            ], $rawTitle),
            $this->catalog
        );

        $this->assertIsArray($result);
        $this->assertStringStartsWith('Publish pages after delay', $result['title']);
        $this->assertStringNotContainsString('<', $result['title']);
        $this->assertLessThanOrEqual(80, mb_strlen($result['title']));
        $this->assertSame(80, mb_strlen($result['title']));
    }

    public function testDynamicSourceHandleEdgeIsRetained(): void
    {
        $result = $this->validator->validateAndNormalize($this->draftPayload([
            [
                'id' => 'trigger1',
                'name' => 'trigger/test-publish',
                'slug' => 'onPublish1',
                'position' => ['x' => 0, 'y' => 0],
            ],
            [
                'id' => 'interaction1',
                    'name' => 'advanced/interaction',
                    'slug' => 'userInteraction1',
                    'position' => ['x' => 0, 'y' => 100],
                    'settings' => [
                        'options' => [
                            ['name' => 'approve', 'label' => 'Approve'],
                            ['name' => 'reject', 'label' => 'Reject'],
                        ],
                    ],
            ],
            [
                'id' => 'action1',
                'name' => 'action/test-status',
                'slug' => 'movePostToStatus1',
                'position' => ['x' => 0, 'y' => 200],
                'settings' => ['newStatus' => ['status' => 'draft']],
            ],
        ], [
            [
                'id' => 'edge1',
                'source' => 'trigger1',
                'target' => 'interaction1',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
            ],
            [
                'id' => 'edge2',
                'source' => 'interaction1',
                'target' => 'action1',
                'sourceHandle' => 'approve',
                'targetHandle' => 'input',
            ],
        ]), $this->catalog);

        $this->assertIsArray($result);
        $this->assertCount(2, $result['edges']);
        $this->assertSame('approve', $result['edges'][1]['sourceHandle']);
    }

    public function testEdgeWithoutIdUsesSourceHandleTargetPattern(): void
    {
        $result = $this->validator->validateAndNormalize($this->draftPayload([
            [
                'id' => 'trigger1',
                'name' => 'trigger/test-publish',
                'slug' => 'onPublish1',
                'position' => ['x' => 0, 'y' => 0],
            ],
            [
                'id' => 'action1',
                'name' => 'action/test-status',
                'slug' => 'movePostToStatus1',
                'position' => ['x' => 0, 'y' => 100],
                'settings' => ['newStatus' => 'draft'],
            ],
        ], [
            [
                'source' => 'trigger1',
                'target' => 'action1',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
            ],
        ]), $this->catalog);

        $this->assertIsArray($result);
        $this->assertSame('trigger1-output-action1-input', $result['edges'][0]['id']);
        $this->assertSame('genericEdge', $result['edges'][0]['type']);
    }

    public function testScheduleSettingsGainDateSourceEventAndCatalogDefaults(): void
    {
        $catalog = $this->catalog;
        $catalog['advanced/core.schedule'] = [
            'name' => 'advanced/core.schedule',
            'type' => 'generic',
            'elementaryType' => StepTypesModel::STEP_TYPE_ADVANCED,
            'version' => 1,
            'baseSlug' => 'scheduleDelay',
            'handleSchema' => [
                'source' => [['id' => 'output']],
                'target' => [['id' => 'input']],
            ],
            'settingFields' => [
                [
                    'name' => 'schedule',
                    'type' => 'schedule',
                    'default' => [
                        'whenToRun' => 'now',
                        'dateSource' => 'calendar',
                        'recurrence' => 'single',
                        'repeatUntil' => 'forever',
                    ],
                ],
            ],
        ];

        $result = $this->validator->validateAndNormalize($this->draftPayload([
            [
                'id' => 'trigger1',
                'name' => 'trigger/test-publish',
                'slug' => 'onPublish1',
                'position' => ['x' => 0, 'y' => 0],
            ],
            [
                'id' => 'schedule1',
                'name' => 'advanced/core.schedule',
                'slug' => 'scheduleDelay1',
                'position' => ['x' => 0, 'y' => 100],
                'settings' => [
                    'schedule' => [
                        'whenToRun' => 'offset',
                        'dateOffset' => '+7 days',
                    ],
                ],
            ],
            [
                'id' => 'action1',
                'name' => 'action/test-status',
                'slug' => 'movePostToStatus1',
                'position' => ['x' => 0, 'y' => 200],
                'settings' => ['newStatus' => 'draft'],
            ],
        ], [
            [
                'source' => 'trigger1',
                'target' => 'schedule1',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
            ],
            [
                'source' => 'schedule1',
                'target' => 'action1',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
            ],
        ]), $catalog);

        $this->assertIsArray($result);
        $schedule = $result['nodes'][1]['data']['settings']['schedule'];
        $this->assertSame('event', $schedule['dateSource']);
        $this->assertSame('offset', $schedule['whenToRun']);
        $this->assertSame('+7 days', $schedule['dateOffset']);
        $this->assertSame('single', $schedule['recurrence']);
        $this->assertSame('forever', $schedule['repeatUntil']);
    }

    public function testPostQueryPartialSettingsMergeCatalogDefaults(): void
    {
        $catalog = $this->catalog;
        $catalog['trigger/test-publish']['settingFields'] = [
            [
                'name' => 'postQuery',
                'type' => 'postQuery',
                'default' => [
                    'postSource' => 'all',
                    'postType' => [],
                    'postId' => [],
                    'postStatus' => [],
                ],
            ],
        ];

        $result = $this->validator->validateAndNormalize($this->draftPayload([
            [
                'id' => 'trigger1',
                'name' => 'trigger/test-publish',
                'slug' => 'onPublish1',
                'position' => ['x' => 0, 'y' => 0],
                'settings' => [
                    'postQuery' => [
                        'postSource' => 'custom',
                        'postType' => ['page'],
                    ],
                ],
            ],
            [
                'id' => 'action1',
                'name' => 'action/test-status',
                'slug' => 'movePostToStatus1',
                'position' => ['x' => 0, 'y' => 100],
                'settings' => ['newStatus' => 'draft'],
            ],
        ], [
            [
                'source' => 'trigger1',
                'target' => 'action1',
                'sourceHandle' => 'output',
                'targetHandle' => 'input',
            ],
        ]), $catalog);

        $this->assertIsArray($result);
        $postQuery = $result['nodes'][0]['data']['settings']['postQuery'];
        $this->assertSame('custom', $postQuery['postSource']);
        $this->assertSame(['page'], $postQuery['postType']);
        $this->assertSame([], $postQuery['postId']);
        $this->assertSame([], $postQuery['postStatus']);
    }
}