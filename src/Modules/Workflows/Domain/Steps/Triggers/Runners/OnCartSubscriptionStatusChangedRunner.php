<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\IntegerResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\PostResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\StringResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartSubscriptionStatusChanged;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits\BuildsCartSubscriptionTriggerVariables;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits\ValidatesCartTriggerFieldFilters;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits\ValidatesTriggerPostQuery;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\InputValidatorsInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\TriggerRunnerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowExecutionSafeguardInterface;

\defined('ABSPATH') || exit;

class OnCartSubscriptionStatusChangedRunner implements TriggerRunnerInterface
{
    use BuildsCartSubscriptionTriggerVariables;
    use ValidatesTriggerPostQuery;
    use ValidatesCartTriggerFieldFilters;

    private $hooks;
    private $stepProcessor;
    private $logger;
    private $expirablePostModelFactory;
    private $executionSafeguard;
    private $executionContext;
    private $step;
    private $stepSlug;
    private $workflowId;

    /**
     * @var InputValidatorsInterface
     */
    private $postQueryValidator;

    /** @var array<int, string> */
    private $postStatusBefore = [];

    /** @var int */
    private $latestCreatedSubscriptionId = 0;

    public function __construct(
        HookableInterface $hooks,
        StepProcessorInterface $stepProcessor,
        InputValidatorsInterface $postQueryValidator,
        LoggerInterface $logger,
        \Closure $expirablePostModelFactory,
        WorkflowExecutionSafeguardInterface $executionSafeguard,
        ExecutionContextInterface $executionContext
    ) {
        $this->hooks = $hooks;
        $this->stepProcessor = $stepProcessor;
        $this->postQueryValidator = $postQueryValidator;
        $this->logger = $logger;
        $this->expirablePostModelFactory = $expirablePostModelFactory;
        $this->executionSafeguard = $executionSafeguard;
        $this->executionContext = $executionContext;
    }

    public static function getNodeTypeName(): string
    {
        return OnCartSubscriptionStatusChanged::getNodeTypeName();
    }

    public function setup(int $workflowId, array $step): void
    {
        $this->step = $step;
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($this->step);
        $this->workflowId = $workflowId;

        $this->hooks->addAction(
            HooksAbstract::ACTION_POST_UPDATED,
            [$this, 'onPostUpdated'],
            10,
            3
        );

        $this->hooks->addAction(
            'wp_insert_post',
            [$this, 'onWpInsertPost'],
            10,
            3
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED,
            [$this, 'onAfterOrderCreated'],
            20,
            3
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_SUBSCRIPTION_CREATED,
            [$this, 'onSubscriptionCreated'],
            20,
            1
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_SUBSCRIPTION_UPDATED,
            [$this, 'onSubscriptionUpdated'],
            20,
            1
        );
    }

    public function onPostUpdated($postId, $postAfter, $postBefore): void
    {
        $postId = (int) $postId;

        if (isset($this->postStatusBefore[$postId])) {
            return;
        }

        if ($postBefore instanceof \WP_Post && isset($postBefore->post_status)) {
            $this->postStatusBefore[$postId] = (string) $postBefore->post_status;
        }
    }

    public function onWpInsertPost($postId, $post, $update): void
    {
        if ($update) {
            return;
        }

        $postId = (int) $postId;
        if ($postId > 0 && $this->isCartSubscriptionPostType($postId)) {
            $this->latestCreatedSubscriptionId = $postId;
        }
    }

    public function onAfterOrderCreated($postId, $status = '', $order = null): void
    {
        $postId = (int) $postId;
        if ($postId <= 0 || ! $this->isCartSubscriptionPostType($postId)) {
            return;
        }

        $subscription = new \stdClass();
        $subscription->id = $postId;
        $subscription->status = (string) $status;

        $this->dispatchSubscriptionStatus($subscription, true);
    }

    public function onSubscriptionCreated($subscription): void
    {
        if (
            is_object($subscription)
            && (int) ($subscription->id ?? 0) <= 0
            && $this->latestCreatedSubscriptionId > 0
        ) {
            $subscription->id = $this->latestCreatedSubscriptionId;
        }

        $this->dispatchSubscriptionStatus($subscription, true);
    }

    public function onSubscriptionUpdated($subscription): void
    {
        $this->dispatchSubscriptionStatus($subscription, false);
    }

    private function dispatchSubscriptionStatus($subscription, $created): void
    {
        if (! is_object($subscription)) {
            return;
        }

        $postId = isset($subscription->id) ? (int) $subscription->id : 0;
        if ($postId <= 0) {
            return;
        }

        if (! $this->isCartSubscriptionPostType($postId)) {
            return;
        }

        $newStatus = isset($subscription->status) ? (string) $subscription->status : '';
        if ($newStatus === '') {
            return;
        }

        $oldStatus = '';
        if (! $created) {
            if (! array_key_exists($postId, $this->postStatusBefore)) {
                return;
            }

            $oldStatus = $this->postStatusBefore[$postId];
            unset($this->postStatusBefore[$postId]);

            if ($oldStatus === $newStatus) {
                return;
            }
        }

        $post = get_post($postId);
        if (! ($post instanceof \WP_Post)) {
            return;
        }

        if (class_exists('PPCart_Subscription')) {
            $subscriptionEntity = new \PPCart_Subscription($postId);
        } else {
            $subscriptionEntity = $subscription;
        }

        $this->executionContext->setVariable($this->stepSlug, array_merge(
            [
                'post' => new PostResolver($post, $this->hooks, '', $this->expirablePostModelFactory),
                'subscriptionId' => new IntegerResolver($postId),
                'status' => new StringResolver($newStatus),
            ],
            $this->buildCartSubscriptionTriggerVariables(
                $postId,
                $oldStatus,
                $newStatus,
                $post,
                $subscriptionEntity
            )
        ));

        $this->executionContext->setVariable('global.trigger.postId', $postId);

        if (! $this->passesCartCustomerFilter($postId, $subscription)) {
            return;
        }

        if (
            ! $this->passesCartStatusFilter('newStatuses', $newStatus, $postId)
            || ! $this->passesCartStatusFilter('oldStatuses', $oldStatus, $postId)
        ) {
            return;
        }

        if (
            ! $this->passesCartProductFilter(function () use ($postId, $subscriptionEntity) {
                return $this->resolveCartSubscriptionProductIdsForFilter($postId, $subscriptionEntity);
            }, $postId)
        ) {
            return;
        }

        if (! $this->passesCartEventDateRangeFilter($this->resolveCartTriggerEventTimestampFromPost($post), $postId)) {
            return;
        }

        if (! $this->passesPostQueryFilter($post)) {
            return;
        }

        if ($this->shouldAbortExecution($postId, $newStatus)) {
            return;
        }

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $this->step,
            [$this, 'processTriggerExecution'],
            $postId
        );
    }

    private function shouldAbortExecution(int $postId, string $status): bool
    {
        $uniqueId = $this->executionSafeguard->generateUniqueExecutionIdentifier([
            $this->workflowId,
            $this->step['node']['id'],
            $postId,
            $status,
        ]);

        if ($this->executionSafeguard->preventDuplicateExecution($uniqueId)) {
            $this->logger->debugWithArgs(
                'Duplicate execution detected for step "%s" and subscription #%d.',
                $this->stepSlug,
                $postId
            );

            return true;
        }

        return false;
    }

    public function processTriggerExecution($step, $postId)
    {
        $this->stepProcessor->triggerCallbackIsRunning();

        $this->logger->debugWithArgs('Trigger executed: %s for Cart subscription #%d.', $this->stepSlug, $postId);

        $this->hooks->doAction(
            HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED,
            $this->workflowId,
            $this->step
        );

        $this->stepProcessor->runNextSteps($this->step);
    }

    private function isCartSubscriptionPostType(int $postId): bool
    {
        $postType = get_post_type($postId);

        if (function_exists('ppcart_is_subscription_post_type')) {
            return ppcart_is_subscription_post_type($postType);
        }

        return $postType === 'ppcart_subscription';
    }
}
