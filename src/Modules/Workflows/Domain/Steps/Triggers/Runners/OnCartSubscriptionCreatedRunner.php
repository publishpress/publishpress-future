<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\IntegerResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\PostResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\StringResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartSubscriptionCreated;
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

class OnCartSubscriptionCreatedRunner implements TriggerRunnerInterface
{
    use BuildsCartSubscriptionTriggerVariables;
    use ValidatesTriggerPostQuery;
    use ValidatesCartTriggerFieldFilters;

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
     * @var \Closure
     */
    private $expirablePostModelFactory;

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
     * @var InputValidatorsInterface
     */
    private $postQueryValidator;

    /**
     * Cart fires ppcart_subscription_created before it assigns the post ID.
     *
     * @var int
     */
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
        return OnCartSubscriptionCreated::getNodeTypeName();
    }

    public function setup(int $workflowId, array $step): void
    {
        $this->step = $step;
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($this->step);
        $this->workflowId = $workflowId;

        $this->hooks->addAction('wp_insert_post', [$this, 'onWpInsertPost'], 10, 3);
        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_SUBSCRIPTION_CREATED,
            [$this, 'onSubscriptionCreatedCallback'],
            20,
            1
        );
    }

    /**
     * @param int $postId
     * @param \WP_Post $post
     * @param bool $update
     */
    public function onWpInsertPost($postId, $post, $update): void
    {
        if ($update) {
            return;
        }

        $postId = (int) $postId;
        $postType = $post instanceof \WP_Post ? $post->post_type : get_post_type($postId);
        $isSubscription = function_exists('ppcart_is_subscription_post_type')
            ? ppcart_is_subscription_post_type($postType)
            : $postType === 'ppcart_subscription';

        if ($postId > 0 && $isSubscription) {
            $this->latestCreatedSubscriptionId = $postId;
        }
    }

    /**
     * Fires on ppcart_subscription_created($sub). Cart assigns the post ID after this hook.
     *
     * @param mixed $sub
     */
    public function onSubscriptionCreatedCallback($sub): void
    {
        $subscriptionId = (is_object($sub) && isset($sub->id)) ? (int) $sub->id : 0;
        if ($subscriptionId <= 0 && $this->latestCreatedSubscriptionId > 0) {
            $subscriptionId = $this->latestCreatedSubscriptionId;
            if (is_object($sub)) {
                $sub->id = $subscriptionId;
            }
        }
        if ($subscriptionId <= 0) {
            return;
        }

        $post = get_post($subscriptionId);
        if (! ($post instanceof \WP_Post)) {
            return;
        }

        $status = (is_object($sub) && isset($sub->status)) ? (string) $sub->status : '';

        if (class_exists('PPCart_Subscription')) {
            $subscriptionEntity = new \PPCart_Subscription($subscriptionId);
        } else {
            $subscriptionEntity = is_object($sub) ? $sub : null;
        }

        $this->executionContext->setVariable($this->stepSlug, array_merge(
            [
                'post' => new PostResolver($post, $this->hooks, '', $this->expirablePostModelFactory),
                'subscriptionId' => new IntegerResolver($subscriptionId),
                'status' => new StringResolver($status),
            ],
            $this->buildCartSubscriptionCreatedOutputVariables($subscriptionId, $post, $subscriptionEntity)
        ));

        $this->executionContext->setVariable('global.trigger.postId', $subscriptionId);

        if (! $this->passesCartCustomerFilter($subscriptionId, is_object($sub) ? $sub : null)) {
            return;
        }

        if (! $this->passesCartStatusFilter('subscriptionStatuses', $status, $subscriptionId)) {
            return;
        }

        if (
            ! $this->passesCartProductFilter(function () use ($subscriptionId, $subscriptionEntity) {
                return $this->resolveCartSubscriptionProductIdsForFilter($subscriptionId, $subscriptionEntity);
            }, $subscriptionId)
        ) {
            return;
        }

        if (
            ! $this->passesCartEventDateRangeFilter(
                $this->resolveCartTriggerEventTimestampFromPost($post),
                $subscriptionId
            )
        ) {
            return;
        }

        if (! $this->passesPostQueryFilter($post)) {
            return;
        }

        if ($this->shouldAbortExecution($subscriptionId)) {
            return;
        }

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $this->step,
            [$this, 'processTriggerExecution'],
            $subscriptionId
        );
    }

    private function shouldAbortExecution(int $subscriptionId): bool
    {
        $uniqueId = $this->executionSafeguard->generateUniqueExecutionIdentifier([
            $this->workflowId,
            $this->step['node']['id'],
            $subscriptionId,
        ]);

        if ($this->executionSafeguard->preventDuplicateExecution($uniqueId)) {
            $this->logger->debugWithArgs(
                'Duplicate execution detected for step "%s" and subscription #%d.',
                $this->stepSlug,
                $subscriptionId
            );

            return true;
        }

        return false;
    }

    public function processTriggerExecution($step, $subscriptionId)
    {
        $this->stepProcessor->triggerCallbackIsRunning();

        $this->logger->debugWithArgs(
            'Trigger executed: %s for Cart subscription #%d.',
            $this->stepSlug,
            $subscriptionId
        );

        $this->hooks->doAction(
            HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED,
            $this->workflowId,
            $this->step
        );

        $this->stepProcessor->runNextSteps($this->step);
    }
}
