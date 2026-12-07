<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Processors;

use PublishPress\Future\Framework\WordPress\Facade\HooksFacade;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\UserResolver;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use WP_User;

\defined('ABSPATH') || exit;

/**
 * Step processor for user-related actions. Mirrors the Post processor: it reads
 * the node's "Target User" field (a `userQuery` field) and resolves it into a
 * list of user IDs, then invokes the runner callback once per user.
 *
 * Resolution rules for the stored `userQuery` value:
 *  - userSource "custom": explicit user IDs that exist, plus users in the
 *    selected roles, capped by a query limit.
 *  - otherwise (default "input"): the user id stored on `userQuery.variable`.
 */
class User implements StepProcessorInterface
{
    public const LOG_PREFIX = '[WorkflowStepsProcessorsUser:%d]: ';

    /**
     * @since 4.12.0
     */
    public const DEFAULT_QUERY_LIMIT = 100;

    /**
     * @var HooksFacade
     */
    private $hooks;

    /**
     * @var StepProcessorInterface
     */
    private $generalProcessor;

    /**
     * @var ExecutionContextInterface
     */
    private $executionContext;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var int
     */
    private $workflowId;

    public function __construct(
        HooksFacade $hooks,
        StepProcessorInterface $generalProcessor,
        LoggerInterface $logger,
        ExecutionContextInterface $executionContext
    ) {
        $this->hooks = $hooks;
        $this->generalProcessor = $generalProcessor;
        $this->executionContext = $executionContext;
        $this->logger = $logger;
        $this->workflowId = $executionContext->getVariable('global.workflow.id');
    }

    private function getLogPrefix(): string
    {
        return sprintf(self::LOG_PREFIX, $this->workflowId);
    }

    public function setup(array $step, callable $setupCallback): void
    {
        $node = $this->getNodeFromStep($step);
        $nodeSettings = $this->getNodeSettings($node);

        $userIds = $this->resolveUserIds($nodeSettings);

        if (empty($userIds)) {
            $this->logger->debugWithArgs(
                $this->getLogPrefix() . 'Step %s didn\'t find any users, skipping',
                $step['node']['data']['slug']
            );

            return;
        }

        foreach ($userIds as $userId) {
            $this->logger->debugWithArgs(
                $this->getLogPrefix() . 'Processing user %s on step %s',
                $userId,
                $step['node']['data']['slug']
            );

            call_user_func($setupCallback, $userId, $nodeSettings, $step);
        }

        $this->runNextSteps($step);
    }

    /**
     * @return int[]
     */
    private function resolveUserIds(array $nodeSettings): array
    {
        $userQuery = isset($nodeSettings['userQuery']) && is_array($nodeSettings['userQuery'])
            ? $nodeSettings['userQuery']
            : [];

        $userSource = $userQuery['userSource'] ?? 'input';

        if ($userSource === 'custom') {
            return $this->resolveCustomUserIds($userQuery);
        }

        return $this->resolveInputUserIds($userQuery);
    }

    /**
     * @param array<string, mixed> $userQuery
     *
     * @return int[]
     *
     * @since 4.12.0
     */
    private function resolveCustomUserIds(array $userQuery): array
    {
        $userIds = [];

        foreach ((array) ($userQuery['userId'] ?? []) as $userId) {
            $userId = (int) $userId;

            if ($userId > 0 && get_userdata($userId) instanceof WP_User) {
                $userIds[] = $userId;
            }
        }

        $roles = [];

        foreach ((array) ($userQuery['userRole'] ?? []) as $role) {
            if (is_string($role) && $role !== '' && wp_roles()->is_role($role)) {
                $roles[] = $role;
            }
        }

        if ($roles === []) {
            return array_values(array_unique($userIds));
        }

        $limit = $this->userQueryLimit();
        $usersByRole = get_users([
            'role__in' => $roles,
            'fields' => 'ID',
            'number' => $limit,
        ]);

        if (is_array($usersByRole) && count($usersByRole) === $limit) {
            $this->logger->debugWithArgs(
                $this->getLogPrefix() . 'User role query reached the cap of %d users',
                $limit
            );
        }

        foreach ((array) $usersByRole as $userId) {
            $userId = (int) $userId;

            if ($userId > 0) {
                $userIds[] = $userId;
            }
        }

        return array_values(array_unique($userIds));
    }

    /**
     * @param array<string, mixed> $userQuery
     *
     * @return int[]
     *
     * @since 4.12.0
     */
    private function resolveInputUserIds(array $userQuery): array
    {
        $variable = $userQuery['variable'] ?? '';

        if (! is_string($variable) || trim($variable) === '') {
            $this->logger->debugWithArgs(
                $this->getLogPrefix() . 'Input user variable is missing, skipping'
            );

            return [];
        }

        $userId = $this->userIdFromResolvedValue($this->executionContext->getVariable($variable));

        if ($userId <= 0) {
            $this->logger->debugWithArgs(
                $this->getLogPrefix() . 'Input user variable %s did not resolve to a user, skipping',
                $variable
            );

            return [];
        }

        return [$userId];
    }

    /**
     * @since 4.12.0
     */
    private function userIdFromResolvedValue(mixed $value): int
    {
        if ($value instanceof UserResolver) {
            $value = $value->getValue('id');
        }

        if ($value instanceof WP_User) {
            return (int) $value->ID;
        }

        if (is_int($value) || (is_string($value) && is_numeric($value))) {
            return (int) $value;
        }

        if (is_array($value)) {
            if (isset($value['ID']) && is_numeric($value['ID'])) {
                return (int) $value['ID'];
            }

            if (isset($value['id']) && is_numeric($value['id'])) {
                return (int) $value['id'];
            }

            return 0;
        }

        if (is_object($value)) {
            if (isset($value->ID) && is_numeric($value->ID)) {
                return (int) $value->ID;
            }

            if (isset($value->id) && is_numeric($value->id)) {
                return (int) $value->id;
            }
        }

        return 0;
    }

    /**
     * @since 4.12.0
     */
    private function userQueryLimit(): int
    {
        $limit = $this->hooks->applyFilters(
            HooksAbstract::FILTER_USER_ACTION_QUERY_LIMIT,
            self::DEFAULT_QUERY_LIMIT
        );

        if (! is_numeric($limit) || (int) $limit < 1) {
            return self::DEFAULT_QUERY_LIMIT;
        }

        return (int) $limit;
    }

    public function runNextSteps(array $step, string $branch = 'output'): void
    {
        $this->generalProcessor->runNextSteps($step, $branch);
    }

    public function getNextSteps(array $step, string $branch = 'output'): array
    {
        return $this->generalProcessor->getNextSteps($step, $branch);
    }

    public function getNodeFromStep(array $step)
    {
        return $this->generalProcessor->getNodeFromStep($step);
    }

    public function getSlugFromStep(array $step)
    {
        return $this->generalProcessor->getSlugFromStep($step);
    }

    public function getNodeSettings(array $node)
    {
        return $this->generalProcessor->getNodeSettings($node);
    }

    /**
     * @deprecated 4.10.0 Use the logger instead
     */
    public function logError(string $message, int $workflowId, array $step)
    {
        $this->logger->errorWithArgs($message);
    }

    public function triggerCallbackIsRunning(): void
    {
        $this->generalProcessor->triggerCallbackIsRunning();
    }

    /**
     * @deprecated 4.10.0 Use the logger instead
     */
    public function prepareLogMessage(string $message, ...$args): string
    {
        return $this->generalProcessor->prepareLogMessage($message, ...$args);
    }

    public function executeSafelyWithErrorHandling(array $step, callable $callback, ...$args): void
    {
        $this->generalProcessor->executeSafelyWithErrorHandling($step, $callback, ...$args);
    }
}
