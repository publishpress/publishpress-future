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

    public function testValidDraftIsNormalized(): void
    {
        $result = $this->validator->validateAndNormalize([
            'nodes' => [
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
            ],
            'edges' => [
                [
                    'id' => 'edge1',
                    'source' => 'trigger1',
                    'target' => 'action1',
                    'sourceHandle' => 'output',
                    'targetHandle' => 'input',
                ],
            ],
        ], $this->catalog);

        $this->assertIsArray($result);
        $this->assertCount(2, $result['nodes']);
        $this->assertSame('action/test-status', $result['nodes'][1]['data']['name']);
        $this->assertSame(['status' => 'draft'], $result['nodes'][1]['data']['settings']['newStatus']);
        $this->assertArrayNotHasKey('ignored', $result['nodes'][1]['data']['settings']);
        $this->assertCount(1, $result['edges']);
    }

    public function testDuplicateNodeIdsReturnError(): void
    {
        $result = $this->validator->validateAndNormalize([
            'nodes' => [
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
            ],
            'edges' => [],
        ], $this->catalog);

        $this->assertInstanceOf(WP_Error::class, $result);
    }

    public function testUnknownNodeNameIsRejected(): void
    {
        $result = $this->validator->validateAndNormalize([
            'nodes' => [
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
            ],
            'edges' => [],
        ], $this->catalog);

        $this->assertInstanceOf(WP_Error::class, $result);
    }

    public function testDanglingEdgeIsDropped(): void
    {
        $result = $this->validator->validateAndNormalize([
            'nodes' => [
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
            ],
            'edges' => [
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
            ],
        ], $this->catalog);

        $this->assertIsArray($result);
        $this->assertCount(1, $result['edges']);
    }

    public function testMissingTriggerOrActionFails(): void
    {
        $result = $this->validator->validateAndNormalize([
            'nodes' => [
                [
                    'id' => 'action1',
                    'name' => 'action/test-status',
                    'slug' => 'movePostToStatus1',
                    'position' => ['x' => 0, 'y' => 100],
                ],
            ],
            'edges' => [],
        ], $this->catalog);

        $this->assertInstanceOf(WP_Error::class, $result);
    }

    public function testDynamicSourceHandleEdgeIsRetained(): void
    {
        $result = $this->validator->validateAndNormalize([
            'nodes' => [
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
            ],
            'edges' => [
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
            ],
        ], $this->catalog);

        $this->assertIsArray($result);
        $this->assertCount(2, $result['edges']);
        $this->assertSame('approve', $result['edges'][1]['sourceHandle']);
    }
}