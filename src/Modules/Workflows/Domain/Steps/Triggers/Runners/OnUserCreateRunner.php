<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\ArrayResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\IntegerResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\UserResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnUserCreate;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\TriggerRunnerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowExecutionSafeguardInterface;

\defined('ABSPATH') || exit;

class OnUserCreateRunner implements TriggerRunnerInterface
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
     * @var ExecutionContextInterface
     */
    private $executionContext;

    /**
     * @var WorkflowExecutionSafeguardInterface
     */
    private $executionSafeguard;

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
     * User IDs to process on shutdown, keyed by user ID.
     *
     * @var array<int, int>
     */
    private $queuedUserIds = [];

    /**
     * @var bool
     */
    private $shutdownScheduled = false;

    public function __construct(
        HookableInterface $hooks,
        StepProcessorInterface $stepProcessor,
        LoggerInterface $logger,
        ExecutionContextInterface $executionContext,
        WorkflowExecutionSafeguardInterface $executionSafeguard
    ) {
        $this->hooks = $hooks;
        $this->stepProcessor = $stepProcessor;
        $this->logger = $logger;
        $this->executionContext = $executionContext;
        $this->executionSafeguard = $executionSafeguard;
    }

    public static function getNodeTypeName(): string
    {
        return OnUserCreate::getNodeTypeName();
    }

    public function setup(int $workflowId, array $step): void
    {
        $this->step = $step;
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($this->step);
        $this->workflowId = $workflowId;

        $this->hooks->addAction(
            HooksAbstract::ACTION_USER_REGISTER,
            [$this, 'onUserRegister'],
            20,
            1
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_REST_AFTER_INSERT_USER,
            [$this, 'onRestAfterInsertUser'],
            10,
            3
        );
    }

    /**
     * @param int|string $userId
     */
    public function onUserRegister($userId): void
    {
        if ($this->isRestRequest()) {
            return;
        }

        $this->queueUserId((int) $userId);
    }

    /**
     * @param mixed $user
     * @param mixed $request
     * @param mixed $creating
     */
    public function onRestAfterInsertUser($user, $request, $creating): void
    {
        unset($request);

        if ($creating !== true) {
            return;
        }

        $userId = 0;
        if (is_object($user) && isset($user->ID)) {
            $userId = (int) $user->ID;
        }

        $this->queueUserId($userId);
    }

    public function onShutdown(): void
    {
        $userIds = $this->queuedUserIds;
        $this->queuedUserIds = [];

        foreach ($userIds as $userId) {
            $this->triggerForUser((int) $userId);
        }
    }

    /**
     * @param mixed $step
     * @param int|string $userId
     */
    public function processTriggerExecution($step, $userId): void
    {
        unset($step);

        $this->stepProcessor->triggerCallbackIsRunning();

        $this->logger->debugWithArgs('Trigger executed: %s for user #%d.', $this->stepSlug, $userId);

        $this->hooks->doAction(
            HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED,
            $this->workflowId,
            $this->step
        );

        $this->stepProcessor->runNextSteps($this->step);
    }

    protected function isRestRequest(): bool
    {
        return defined('REST_REQUEST') && REST_REQUEST;
    }

    private function queueUserId(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $this->queuedUserIds[$userId] = $userId;

        if ($this->shutdownScheduled) {
            return;
        }

        $this->shutdownScheduled = true;

        $this->hooks->addAction(
            HooksAbstract::ACTION_SHUTDOWN,
            [$this, 'onShutdown'],
            20,
            0
        );
    }

    private function triggerForUser(int $userId): void
    {
        $user = get_userdata($userId);

        if (! ($user instanceof \WP_User)) {
            $this->logger->debugWithArgs(
                'User #%d was not found for step "%s".',
                $userId,
                $this->stepSlug
            );

            return;
        }

        $roles = [];
        if (isset($user->roles) && is_array($user->roles)) {
            $roles = $user->roles;
        }

        if (! $this->userRolesMatchFilter($roles)) {
            return;
        }

        $this->executionContext->setVariable($this->stepSlug, [
            'user' => new UserResolver($user),
            'userId' => new IntegerResolver($userId),
            'roles' => new ArrayResolver($roles),
        ]);

        $this->executionContext->setVariable('global.trigger.userId', $userId);

        if ($this->shouldAbortExecution($userId)) {
            return;
        }

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $this->step,
            [$this, 'processTriggerExecution'],
            $userId
        );
    }

    /**
     * @param array<int, string> $userRoles
     */
    private function userRolesMatchFilter(array $userRoles): bool
    {
        $node = isset($this->step['node']) && is_array($this->step['node']) ? $this->step['node'] : [];
        $settings = $this->stepProcessor->getNodeSettings($node);
        $selectedRoles = [];

        if (isset($settings['userQuery']['userRole']) && is_array($settings['userQuery']['userRole'])) {
            $selectedRoles = $settings['userQuery']['userRole'];
        }

        if ($selectedRoles === []) {
            return true;
        }

        return array_intersect($selectedRoles, $userRoles) !== [];
    }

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
}
