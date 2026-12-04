<?php

/**
 * User action input resolution and authorization.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Domain\Steps\Actions;

use PublishPress\Future\Core\DI\Container;
use PublishPress\Future\Core\DI\ServicesAbstract;
use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Framework\WordPress\Facade\HooksFacade;
use PublishPress\Future\Framework\WordPress\Utils\WorkflowSanitizationUtil;
use PublishPress\Future\Modules\Workflows\Domain\Engine\ExecutionContext;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\UserResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners\ChangeUserRoleRunner;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners\RemoveUserRoleRunner;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners\UpdateUserMetaRunner;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners\UpdateUserProfileRunner;
use PublishPress\Future\Framework\WordPress\Facade\McpFacade;
use PublishPress\Future\Modules\Mcp\Services\WorkflowChoices;
use PublishPress\Future\Modules\Mcp\Services\WorkflowGraph;
use PublishPress\Future\Modules\Mcp\Services\WorkflowsService;
use PublishPress\Future\Modules\Settings\SettingsFacade;
use PublishPress\Future\Modules\Workflows\Controllers\WorkflowsList;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\UserActionGuard;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypesModelInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Processors\User;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Module;
use PublishPress\Future\Modules\Workflows\Rest\RestApiV1;
use lucatume\WPBrowser\TestCase\WPTestCase;
use WP_REST_Request;
use WP_User;
use WP_User_Query;

class UserActionsTest extends WPTestCase
{
    /**
     * @var \IntegrationTester
     */
    protected $tester;

    public function testInputModeReadsTheExecutionContextVariable(): void
    {
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $decoyId = self::factory()->user->create(['role' => 'subscriber']);
        $context = $this->executionContext();
        $context->setVariable('global.workflow.id', 1);
        $context->setVariable('global.trigger.userId', $decoyId);
        $context->setVariable('global.user', ['id' => $decoyId]);
        $context->setVariable('onUserRoleChange1', [
            'user' => new UserResolver($targetId),
        ]);

        $ids = $this->resolveUsers($context, [
            'userSource' => 'input',
            'variable' => '{{onUserRoleChange1.user}}',
        ]);

        $this->assertSame([$targetId], $ids);
    }

    public function testInputModeAcceptsAUserResolverObject(): void
    {
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $resolver = new UserResolver($targetId);
        $context = $this->createMock(ExecutionContextInterface::class);
        $context->method('getVariable')->willReturnCallback(
            static function (string $name) use ($targetId, $resolver) {
                if ($name === 'global.workflow.id') {
                    return 1;
                }

                if ($name === 'global.trigger.userId') {
                    return $targetId + 50;
                }

                return $resolver;
            }
        );

        $ids = $this->resolveUsers($context, [
            'userSource' => 'input',
            'variable' => '{{onUserRoleChange1.user}}',
        ]);

        $this->assertSame([$targetId], $ids);
    }

    public function testCustomModeDropsAUserIdThatDoesNotExist(): void
    {
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $context = $this->executionContext();
        $context->setVariable('global.workflow.id', 1);

        $ids = $this->resolveUsers($context, [
            'userSource' => 'custom',
            'userId' => [$targetId, 987654321],
            'userRole' => [],
        ]);

        $this->assertSame([$targetId], $ids);
    }

    public function testCustomRoleQueryPassesANumberLimit(): void
    {
        add_role('ppf_query_cap', 'PPF Query Cap');
        self::factory()->user->create(['role' => 'ppf_query_cap']);
        self::factory()->user->create(['role' => 'ppf_query_cap']);
        self::factory()->user->create(['role' => 'ppf_query_cap']);

        $seen = null;
        $listener = static function (WP_User_Query $query) use (&$seen): void {
            $roles = (array) $query->get('role__in');
            if (! in_array('ppf_query_cap', $roles, true)) {
                return;
            }

            $seen = [
                'number' => $query->get('number'),
                'fields' => $query->get('fields'),
            ];
        };
        add_action('pre_get_users', $listener);
        add_filter('publishpress_future_user_action_query_limit', static function (): int {
            return 2;
        });

        $context = $this->executionContext();
        $context->setVariable('global.workflow.id', 1);

        try {
            $ids = $this->resolveUsers($context, [
                'userSource' => 'custom',
                'userId' => [],
                'userRole' => ['ppf_query_cap', 'not-a-role'],
            ]);
        } finally {
            remove_action('pre_get_users', $listener);
            remove_all_filters('publishpress_future_user_action_query_limit');
        }

        $this->assertSame(['number' => 2, 'fields' => 'ID'], $seen);
        $this->assertCount(2, $ids);
    }

    public function testRoleRunnerSkipsWhenTheAuthorCannotPromoteUsers(): void
    {
        $authorId = self::factory()->user->create(['role' => 'subscriber']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $this->runRoleChange($authorId, $targetId, 'editor');

        $user = get_userdata($targetId);
        $this->assertInstanceOf(WP_User::class, $user);
        $this->assertSame(['subscriber'], array_values($user->roles));
    }

    public function testRoleRunnerSkipsAnUnknownRole(): void
    {
        $authorId = self::factory()->user->create(['role' => 'administrator']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $this->runRoleChange($authorId, $targetId, 'not-a-role');

        $user = get_userdata($targetId);
        $this->assertInstanceOf(WP_User::class, $user);
        $this->assertSame(['subscriber'], array_values($user->roles));
    }

    public function testRoleRunnerSkipsARoleOutsideTheAuthorEditableRoles(): void
    {
        add_role('ppf_promoter', 'PPF Promoter', [
            'read' => true,
            'promote_users' => true,
        ]);
        $authorId = self::factory()->user->create(['role' => 'ppf_promoter']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $previousUserId = get_current_user_id();
        $filter = static function (array $roles) use ($authorId): array {
            if (get_current_user_id() === $authorId) {
                unset($roles['administrator']);
            }

            return $roles;
        };
        add_filter('editable_roles', $filter);

        try {
            $this->runRoleChange($authorId, $targetId, 'administrator');
        } finally {
            remove_filter('editable_roles', $filter);
        }

        $user = get_userdata($targetId);
        $this->assertInstanceOf(WP_User::class, $user);
        $this->assertSame(['subscriber'], array_values($user->roles));
        $this->assertSame($previousUserId, get_current_user_id());
    }

    public function testRemoveRoleSkipsTheUsersLastRole(): void
    {
        $authorId = self::factory()->user->create(['role' => 'administrator']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $workflowId = $this->workflowPost($authorId);
        $context = $this->executionContext();
        $context->setVariable('global.workflow.id', $workflowId);
        $runner = new RemoveUserRoleRunner(
            $this->stepProcessor(),
            $this->logger(),
            new UserActionGuard($this->logger(), $context)
        );

        $runner->setupCallback($targetId, ['role' => 'subscriber'], $this->step());

        $user = get_userdata($targetId);
        $this->assertInstanceOf(WP_User::class, $user);
        $this->assertSame(['subscriber'], array_values($user->roles));
    }

    public function testMetaRunnerDoesNotWriteProtectedKeysOrMissingUsers(): void
    {
        $authorId = self::factory()->user->create(['role' => 'administrator']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $workflowId = $this->workflowPost($authorId);
        update_user_meta($targetId, 'session_tokens', 'kept');
        $capabilitiesBefore = get_user_meta($targetId, 'wp_capabilities', true);
        $runner = $this->metaRunner($workflowId);

        $runner->setupCallback($targetId, [
            'metaKey' => 'wp_capabilities',
            'metaValue' => 'hacked',
        ], $this->step());
        $runner->setupCallback($targetId, [
            'metaKey' => 'session_tokens',
            'metaValue' => 'replaced',
        ], $this->step());
        $runner->setupCallback($targetId, [
            'metaKey' => 'WP_Capabilities',
            'metaValue' => 'hacked',
        ], $this->step());
        $runner->setupCallback(987654321, [
            'metaKey' => 'nickname',
            'metaValue' => 'orphan',
        ], $this->step());

        $this->assertSame($capabilitiesBefore, get_user_meta($targetId, 'wp_capabilities', true));
        $this->assertSame('kept', get_user_meta($targetId, 'session_tokens', true));

        global $wpdb;
        $orphanCount = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key = %s",
            987654321,
            'nickname'
        ));
        $this->assertSame(0, $orphanCount);
    }

    public function testMetaRunnerKeepsBackslashesAndRejectsASlashedProtectedKey(): void
    {
        $authorId = self::factory()->user->create(['role' => 'administrator']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $workflowId = $this->workflowPost($authorId);
        $capabilitiesBefore = get_user_meta($targetId, 'wp_capabilities', true);
        $runner = $this->metaRunner($workflowId);
        $metaValue = 'C:\\Users\\ada';

        $runner->setupCallback($targetId, [
            'metaKey' => 'ppf_path',
            'metaValue' => $metaValue,
        ], $this->step());
        $runner->setupCallback($targetId, [
            'metaKey' => 'wp_capabilitie\\s',
            'metaValue' => 'hacked',
        ], $this->step());
        $runner->setupCallback($targetId, [
            'metaKey' => 'wp_capabilitiés',
            'metaValue' => 'hacked',
        ], $this->step());

        $this->assertSame($metaValue, get_user_meta($targetId, 'ppf_path', true));
        $this->assertSame($capabilitiesBefore, get_user_meta($targetId, 'wp_capabilities', true));
    }

    public function testProtectedMetaIncludesAPrefixWithoutAnUnderscore(): void
    {
        global $wpdb;
        $prefix = $wpdb->prefix;
        $basePrefix = $wpdb->base_prefix;
        $wpdb->prefix = 'site';
        $wpdb->base_prefix = 'site';

        try {
            $guard = new UserActionGuard();
            $this->assertTrue($guard->isProtectedUserMetaKey('sitecapabilities'));
            $this->assertTrue($guard->isProtectedUserMetaKey('siteuser_level'));
            $this->assertTrue($guard->isProtectedUserMetaKey('wp_capabilitie\\s'));
            $this->assertTrue($guard->isProtectedUserMetaKey('session_token\\s'));
            $this->assertTrue($guard->isProtectedUserMetaKey('\\_application_passwords'));
            $this->assertTrue($guard->isProtectedUserMetaKey('wp_capabilitiés'));
            $this->assertTrue($guard->isProtectedUserMetaKey("wp_capabilitie\u{0301}s"));
            $this->assertFalse($guard->isProtectedUserMetaKey('nickname'));
        } finally {
            $wpdb->prefix = $prefix;
            $wpdb->base_prefix = $basePrefix;
        }
    }

    public function testProfileRunnerSkipsAnInvalidEmail(): void
    {
        $authorId = self::factory()->user->create(['role' => 'administrator']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $original = get_userdata($targetId);
        $this->assertInstanceOf(WP_User::class, $original);
        $workflowId = $this->workflowPost($authorId);
        $context = $this->executionContext();
        $context->setVariable('global.workflow.id', $workflowId);
        $runner = new UpdateUserProfileRunner(
            $this->stepProcessor(),
            $context,
            $this->logger(),
            new UserActionGuard($this->logger(), $context)
        );

        $runner->setupCallback($targetId, ['email' => 'not-an-email'], $this->step());

        $updated = get_userdata($targetId);
        $this->assertInstanceOf(WP_User::class, $updated);
        $this->assertSame($original->user_email, $updated->user_email);
    }

    public function testProfileRunnerKeepsBackslashes(): void
    {
        $authorId = self::factory()->user->create(['role' => 'administrator']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $workflowId = $this->workflowPost($authorId);
        $context = $this->executionContext();
        $context->setVariable('global.workflow.id', $workflowId);
        $runner = new UpdateUserProfileRunner(
            $this->stepProcessor(),
            $context,
            $this->logger(),
            new UserActionGuard($this->logger(), $context)
        );
        $description = 'C:\\Users\\ada';

        $runner->setupCallback($targetId, ['description' => $description], $this->step());

        $updated = get_userdata($targetId);
        $this->assertInstanceOf(WP_User::class, $updated);
        $this->assertSame($description, $updated->description);
    }

    public function testPublishGuardFailsWhenTheSavingUserCannotPromoteUsers(): void
    {
        add_role('ppf_workflow_publisher', 'PPF Workflow Publisher', [
            'read' => true,
            'publish_publishpress_workflows' => true,
        ]);
        $userId = self::factory()->user->create(['role' => 'ppf_workflow_publisher']);
        $workflowId = $this->workflowPost($userId);
        wp_set_current_user($userId);

        $hooks = $this->createMock(HookableInterface::class);
        $api = $this->restApiV1($hooks);
        $request = new WP_REST_Request('PUT');
        $request->set_param('id', $workflowId);
        $request->set_param('status', 'publish');
        $request->set_param('flow', [
            'nodes' => [
                [
                    'id' => 'node-1',
                    'type' => 'generic',
                    'data' => [
                        'name' => 'action/core.user-change-role',
                    ],
                ],
            ],
            'edges' => [],
        ]);

        $result = $api->updateWorkflow($request);

        $this->assertInstanceOf(\WP_Error::class, $result);
        $this->assertSame(403, $result->get_error_data()['status']);
        $this->assertSame('draft', get_post_status($workflowId));
    }

    public function testRoleRunnerSkipsWhenTheAuthorCannotPromoteThatUser(): void
    {
        $authorId = self::factory()->user->create(['role' => 'administrator']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $filter = static function ($caps, $cap, $userId, $args) use ($authorId, $targetId) {
            if ($cap === 'promote_user' && (int) $userId === $authorId && (int) ($args[0] ?? 0) === $targetId) {
                return ['do_not_allow'];
            }

            return $caps;
        };
        add_filter('map_meta_cap', $filter, 10, 4);

        try {
            $this->runRoleChange($authorId, $targetId, 'editor');
        } finally {
            remove_filter('map_meta_cap', $filter, 10);
        }

        $user = get_userdata($targetId);
        $this->assertInstanceOf(WP_User::class, $user);
        $this->assertSame(['subscriber'], array_values($user->roles));
    }

    public function testPublishGuardFailsWhenTheSavingUserCannotEditUsers(): void
    {
        $userId = $this->workflowPublisher();
        $workflowId = $this->workflowPost($userId);
        wp_set_current_user($userId);

        $hooks = $this->createMock(HookableInterface::class);
        $api = $this->restApiV1($hooks);
        $request = new WP_REST_Request('PUT');
        $request->set_param('id', $workflowId);
        $request->set_param('status', 'publish');
        $request->set_param('flow', $this->userActionFlow('action/core.user-meta-update'));

        $result = $api->updateWorkflow($request);

        $this->assertInstanceOf(\WP_Error::class, $result);
        $this->assertSame(403, $result->get_error_data()['status']);
        $this->assertSame('draft', get_post_status($workflowId));
    }

    public function testMcpSaveFailsWhenTheSavingUserCannotPromoteUsers(): void
    {
        wp_set_current_user($this->workflowPublisher());
        $type = (object) ['cap' => (object) ['create_posts' => 'edit_publishpress_workflows']];
        $wordpress = $this->createMock(McpFacade::class);
        $wordpress->method('postType')->willReturn($type);
        $wordpress->method('can')->willReturn(true);
        $graph = $this->createMock(WorkflowGraph::class);
        $graph->method('prepare')->willReturnArgument(0);
        $service = new WorkflowsService(
            $wordpress,
            $graph,
            static function (): void {
            },
            $this->createMock(WorkflowChoices::class)
        );

        $result = $service->save([
            'title' => 'Role change',
            'status' => 'publish',
            'flow' => $this->userActionFlow('action/core.user-change-role'),
        ]);

        $this->assertInstanceOf(\WP_Error::class, $result);
        $this->assertSame(403, $result->get_error_data()['status']);
    }

    public function testListPublishRefusesARoleStep(): void
    {
        $userId = $this->workflowPublisher();
        $workflowId = $this->workflowPost($userId);
        wp_update_post([
            'ID' => $workflowId,
            'post_content' => (string) wp_json_encode($this->userActionFlow('action/core.user-change-role')),
        ]);
        wp_set_current_user($userId);
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['workflow_id'] = $workflowId;
        $_POST['new_status'] = 'publish';
        $_POST['workflow_nonce'] = wp_create_nonce('workflow_status_change');

        $list = new WorkflowsListStatusSpy(
            $this->createMock(HookableInterface::class),
            $this->createMock(StepTypesModelInterface::class),
            $this->logger(),
            $this->createMock(SettingsFacade::class)
        );
        $list->updateWorkflowStatus();

        unset($_POST['workflow_id'], $_POST['new_status'], $_POST['workflow_nonce']);
        $this->assertSame('user_action_forbidden', $list->notice);
        $this->assertSame('draft', get_post_status($workflowId));
    }

    public function testPublishRecordsTheCurrentUserInsteadOfThePostAuthor(): void
    {
        $authorId = self::factory()->user->create(['role' => 'subscriber']);
        $publisherId = self::factory()->user->create(['role' => 'administrator']);
        $workflowId = $this->workflowPost($authorId);
        wp_set_current_user($publisherId);

        $workflow = new \PublishPress\Future\Modules\Workflows\Models\WorkflowModel();
        $workflow->load($workflowId);
        $workflow->publish();

        $this->assertSame(
            $publisherId,
            (int) get_post_meta($workflowId, UserActionGuard::META_KEY_APPROVER, true)
        );
    }

    public function testRuntimeUsesTheApproverInsteadOfThePostAuthor(): void
    {
        $authorId = self::factory()->user->create(['role' => 'administrator']);
        $approverId = self::factory()->user->create(['role' => 'subscriber']);
        $targetId = self::factory()->user->create(['role' => 'subscriber']);
        $workflowId = $this->workflowPost($authorId);
        update_post_meta($workflowId, UserActionGuard::META_KEY_APPROVER, $approverId);
        $context = $this->executionContext();
        $context->setVariable('global.workflow.id', $workflowId);
        $runner = new ChangeUserRoleRunner(
            $this->stepProcessor(),
            $this->logger(),
            new UserActionGuard($this->logger(), $context)
        );

        $runner->setupCallback($targetId, ['role' => 'editor'], $this->step());

        $user = get_userdata($targetId);
        $this->assertInstanceOf(WP_User::class, $user);
        $this->assertSame(['subscriber'], array_values($user->roles));
    }

    /**
     * @return array<string, mixed>
     */
    private function userActionFlow(string $nodeName): array
    {
        return [
            'nodes' => [
                [
                    'id' => 'node-1',
                    'type' => 'generic',
                    'data' => [
                        'name' => $nodeName,
                    ],
                ],
            ],
            'edges' => [],
        ];
    }

    private function workflowPublisher(): int
    {
        remove_role('ppf_workflow_publisher');
        add_role('ppf_workflow_publisher', 'PPF Workflow Publisher', [
            'read' => true,
            'edit_publishpress_workflows' => true,
            'publish_publishpress_workflows' => true,
        ]);

        return (int) self::factory()->user->create(['role' => 'ppf_workflow_publisher']);
    }

    /**
     * @param array<string, mixed> $userQuery
     *
     * @return int[]
     */
    private function resolveUsers(ExecutionContextInterface $context, array $userQuery): array
    {
        $general = $this->createMock(StepProcessorInterface::class);
        $general->method('getNodeFromStep')->willReturnCallback(
            static function (array $step): array {
                return $step['node'];
            }
        );
        $general->method('getNodeSettings')->willReturnCallback(
            static function (array $node): array {
                return $node['data']['settings'] ?? [];
            }
        );

        $processor = new User(new HooksFacade(), $general, $this->logger(), $context);
        $ids = [];
        $processor->setup([
            'node' => [
                'data' => [
                    'slug' => 'changeUserRole1',
                    'settings' => [
                        'userQuery' => $userQuery,
                    ],
                ],
            ],
        ], static function (int $userId) use (&$ids): void {
            $ids[] = $userId;
        });

        return $ids;
    }

    private function runRoleChange(int $authorId, int $targetId, string $role): void
    {
        $workflowId = $this->workflowPost($authorId);
        $context = $this->executionContext();
        $context->setVariable('global.workflow.id', $workflowId);
        $runner = new ChangeUserRoleRunner(
            $this->stepProcessor(),
            $this->logger(),
            new UserActionGuard($this->logger(), $context)
        );

        $runner->setupCallback($targetId, ['role' => $role], $this->step());
    }

    private function metaRunner(int $workflowId): UpdateUserMetaRunner
    {
        $context = $this->executionContext();
        $context->setVariable('global.workflow.id', $workflowId);

        return new UpdateUserMetaRunner(
            $this->stepProcessor(),
            $context,
            $this->logger(),
            new UserActionGuard($this->logger(), $context)
        );
    }

    private function workflowPost(int $authorId): int
    {
        $postType = post_type_exists(Module::POST_TYPE_WORKFLOW)
            ? Module::POST_TYPE_WORKFLOW
            : 'post';

        $workflowId = (int) self::factory()->post->create([
            'post_type' => $postType,
            'post_status' => 'draft',
            'post_author' => $authorId,
            'post_title' => 'User action workflow',
        ]);
        update_post_meta($workflowId, UserActionGuard::META_KEY_APPROVER, $authorId);

        return $workflowId;
    }

    private function executionContext(): ExecutionContext
    {
        $container = Container::getInstance();

        return $container->get(ServicesAbstract::EXECUTION_CONTEXT_REGISTRY)->getExecutionContext(
            'user-actions-' . uniqid('', true)
        );
    }

    private function stepProcessor(): StepProcessorInterface
    {
        $processor = $this->createMock(StepProcessorInterface::class);
        $processor->method('executeSafelyWithErrorHandling')->willReturnCallback(
            static function (array $step, callable $callback, ...$args): void {
                $callback($step, ...$args);
            }
        );
        $processor->method('getSlugFromStep')->willReturn('changeUserRole1');

        return $processor;
    }

    /**
     * @return array<string, mixed>
     */
    private function step(): array
    {
        return [
            'node' => [
                'data' => [
                    'slug' => 'changeUserRole1',
                ],
            ],
        ];
    }

    private function logger(): LoggerInterface
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('debugWithArgs');

        return $logger;
    }

    private function restApiV1(HookableInterface $hooks): RestApiV1
    {
        $stepTypesModel = $this->createMock(StepTypesModelInterface::class);

        return new RestApiV1($hooks, new WorkflowSanitizationUtil(), $stepTypesModel);
    }
}

class WorkflowsListStatusSpy extends WorkflowsList
{
    public string $notice = '';

    protected function denyWorkflowStatusChange(string $notice): void
    {
        $this->notice = $notice;
    }
}
