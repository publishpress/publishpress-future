<?php

/**
 * Runs the "User is deleted" workflow trigger.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 * @since       4.13.0
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\ArrayResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\IntegerResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\UserSnapshotResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnUserDelete;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\TriggerRunnerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowExecutionSafeguardInterface;

\defined('ABSPATH') || exit;

class OnUserDeleteRunner implements TriggerRunnerInterface
{
    /**
     * @var HookableInterface
     */
    private $hooks;

    /**
     * @var StepProcessorInterface
     */
    private $stepProcessor;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var WorkflowExecutionSafeguardInterface
     */
    private $executionSafeguard;

    /**
     * @var ExecutionContextInterface
     */
    private $executionContext;

    /**
     * @var array
     */
    private $step;

    /**
     * @var string
     */
    private $stepSlug;

    /**
     * @var int
     */
    private $workflowId;

    /**
     * Blog id captured when the workflow step is set up.
     *
     * @var int
     */
    private $workflowBlogId = 0;

    /**
     * User ids in an in-progress network delete.
     *
     * `do_action('wpmu_delete_user')` returns before `remove_user_from_blog`.
     * `doing_action()` is false by then, so the id is recorded here instead.
     *
     * @var array<int, true>
     */
    private $networkDeleteUserIds = [];

    /**
     * User ids already handled in this request.
     *
     * Multisite `wp_delete_user()` fires `remove_user_from_blog` and then
     * `deleted_user`. The duplicate guard expires after 2 seconds.
     *
     * @var array<int, true>
     */
    private $handledUserIds = [];

    /**
     * @since 4.13.0
     */
    public function __construct(
        HookableInterface $hooks,
        StepProcessorInterface $stepProcessor,
        LoggerInterface $logger,
        WorkflowExecutionSafeguardInterface $executionSafeguard,
        ExecutionContextInterface $executionContext
    ) {
        $this->hooks = $hooks;
        $this->stepProcessor = $stepProcessor;
        $this->logger = $logger;
        $this->executionSafeguard = $executionSafeguard;
        $this->executionContext = $executionContext;
    }

    /**
     * @since 4.13.0
     */
    public static function getNodeTypeName(): string
    {
        return OnUserDelete::getNodeTypeName();
    }

    /**
     * @since 4.13.0
     */
    public function setup(int $workflowId, array $step): void
    {
        $this->step = $step;
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($this->step);
        $this->workflowId = $workflowId;
        $this->workflowBlogId = function_exists('get_current_blog_id') ? (int) get_current_blog_id() : 0;

        $this->hooks->addAction(
            HooksAbstract::ACTION_WPMU_DELETE_USER,
            [$this, 'onWpmuDeleteUser'],
            10,
            2
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_DELETED_USER,
            [$this, 'onDeletedUser'],
            10,
            3
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_REMOVE_USER_FROM_BLOG,
            [$this, 'onRemoveUserFromBlog'],
            10,
            3
        );
    }

    /**
     * Records a network delete before WordPress removes the user from each site.
     *
     * @param int           $userId
     * @param \WP_User|null $user
     *
     * @since 4.13.0
     */
    public function onWpmuDeleteUser($userId, $user = null): void
    {
        unset($user);

        $userId = (int) $userId;
        if ($userId <= 0) {
            return;
        }

        $this->networkDeleteUserIds[$userId] = true;
    }

    /**
     * `deleted_user` passes the user id, the reassignment target, and the user.
     *
     * The user row is already gone. Use the passed user object.
     *
     * @param int           $userId
     * @param int|null      $reassign
     * @param \WP_User|null $user
     *
     * @since 4.13.0
     */
    public function onDeletedUser($userId, $reassign = null, $user = null): void
    {
        unset($reassign);

        unset($this->networkDeleteUserIds[(int) $userId]);

        if (! $this->isCurrentWorkflowBlog()) {
            return;
        }

        if (! ($user instanceof \WP_User)) {
            return;
        }

        $this->dispatchUserDeleted($user);
    }

    /**
     * `remove_user_from_blog` passes the user id, the blog id, and the reassignment target.
     *
     * WordPress has already switched to that blog. Roles are still on the user.
     *
     * @param int      $userId
     * @param int      $blogId
     * @param int|null $reassign
     *
     * @since 4.13.0
     */
    public function onRemoveUserFromBlog($userId, $blogId = 0, $reassign = null): void
    {
        unset($reassign);

        $userId = (int) $userId;
        if (isset($this->networkDeleteUserIds[$userId])) {
            return;
        }

        $blogId = (int) $blogId;
        if ($blogId > 0 && $blogId !== $this->workflowBlogId) {
            return;
        }

        $user = get_userdata((int) $userId);
        if (! ($user instanceof \WP_User)) {
            return;
        }

        $this->dispatchUserDeleted($user);
    }

    /**
     * @since 4.13.0
     */
    private function dispatchUserDeleted(\WP_User $user): void
    {
        if (! $this->userMatchesFilters($user)) {
            return;
        }

        $userId = (int) $user->ID;

        if (isset($this->handledUserIds[$userId])) {
            return;
        }

        $this->handledUserIds[$userId] = true;

        if ($this->shouldAbortExecution($userId)) {
            return;
        }

        $roles = isset($user->roles) && is_array($user->roles) ? array_values($user->roles) : [];

        $this->executionContext->setVariable($this->stepSlug, [
            'user' => new UserSnapshotResolver($user),
            'userId' => new IntegerResolver($userId),
            'roles' => new ArrayResolver($roles),
        ]);

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $this->step,
            [$this, 'processTriggerExecution'],
            $userId
        );
    }

    /**
     * A site deletion belongs to the blog that loaded this workflow.
     *
     * @since 4.13.0
     */
    private function isCurrentWorkflowBlog(): bool
    {
        if ($this->workflowBlogId <= 0 || ! function_exists('get_current_blog_id')) {
            return true;
        }

        return (int) get_current_blog_id() === $this->workflowBlogId;
    }

    /**
     * Role and user ID filters both apply. An empty list matches any user.
     *
     * @since 4.13.0
     */
    private function userMatchesFilters(\WP_User $user): bool
    {
        $userQuery = $this->getUserQuery();
        $roleFilter = $userQuery['userRole'] ?? [];
        $idFilter = $userQuery['userId'] ?? [];

        if (! is_array($roleFilter)) {
            $roleFilter = [];
        }

        if (! is_array($idFilter)) {
            $idFilter = [];
        }

        if ($roleFilter !== []) {
            $roles = isset($user->roles) && is_array($user->roles) ? $user->roles : [];
            if (array_intersect($roles, $roleFilter) === []) {
                return false;
            }
        }

        if ($idFilter !== []) {
            $allowedIds = $this->normalizeUserIds($idFilter);
            if (! in_array((int) $user->ID, $allowedIds, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array $tokens
     * @return int[]
     *
     * @since 4.13.0
     */
    private function normalizeUserIds(array $tokens): array
    {
        $ids = [];

        foreach ($tokens as $token) {
            if (is_int($token)) {
                $ids[] = $token;
                continue;
            }

            if (! is_string($token)) {
                continue;
            }

            $token = trim($token);
            if ($token === '' || ! is_numeric($token)) {
                continue;
            }

            $ids[] = (int) $token;
        }

        return $ids;
    }

    /**
     * Settings store the query under `userQuery`. Tests pass that array directly.
     *
     * @return array
     *
     * @since 4.13.0
     */
    private function getUserQuery(): array
    {
        $node = $this->stepProcessor->getNodeFromStep($this->step);
        $settings = $this->stepProcessor->getNodeSettings(is_array($node) ? $node : []);

        if (isset($settings['userQuery']) && is_array($settings['userQuery'])) {
            return $settings['userQuery'];
        }

        return is_array($settings) ? $settings : [];
    }

    /**
     * @since 4.13.0
     */
    private function shouldAbortExecution(int $userId): bool
    {
        $uniqueId = $this->executionSafeguard->generateUniqueExecutionIdentifier([
            $this->workflowId,
            $this->step['node']['id'],
            $userId,
        ]);

        if ($this->executionSafeguard->preventDuplicateExecution($uniqueId)) {
            $this->logger->debugWithArgs(
                'Duplicate execution detected for step "%s" and user #%d.',
                $this->stepSlug,
                $userId
            );

            return true;
        }

        return false;
    }

    /**
     * @param array $step
     * @param int   $userId
     *
     * @since 4.13.0
     */
    public function processTriggerExecution($step, $userId): void
    {
        unset($step);

        $this->stepProcessor->triggerCallbackIsRunning();

        $this->logger->debugWithArgs(
            'Trigger executed: %s for user #%d.',
            $this->stepSlug,
            $userId
        );

        $this->hooks->doAction(
            HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED,
            $this->workflowId,
            $this->step
        );

        $this->stepProcessor->runNextSteps($this->step);
    }
}
