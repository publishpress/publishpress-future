<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\IntegerResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\PostResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartCheckoutComplete;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits\BuildsCartOrderTriggerVariables;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits\ValidatesCartTriggerFieldFilters;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits\ValidatesTriggerPostQuery;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\InputValidatorsInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\TriggerRunnerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowExecutionSafeguardInterface;

\defined('ABSPATH') || exit;

class OnCartCheckoutCompleteRunner implements TriggerRunnerInterface
{
    use BuildsCartOrderTriggerVariables;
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
        return OnCartCheckoutComplete::getNodeTypeName();
    }

    public function setup(int $workflowId, array $step): void
    {
        $this->step = $step;
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($this->step);
        $this->workflowId = $workflowId;

        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_CHECKOUT_COMPLETE,
            [$this, 'onCheckoutCompleteCallback'],
            20,
            2
        );
    }

    /**
     * Fires on ppcart_checkout_complete($order_id, $product).
     *
     * @param int $orderId
     * @param mixed $product
     */
    public function onCheckoutCompleteCallback($orderId, $product = null): void
    {
        $orderId = (int) $orderId;
        if ($orderId <= 0) {
            return;
        }

        $post = get_post($orderId);
        if (! ($post instanceof \WP_Post)) {
            return;
        }

        $isOrder = function_exists('ppcart_is_order_post_type')
            ? ppcart_is_order_post_type($post->post_type)
            : $post->post_type === 'ppcart_order';
        if (! $isOrder) {
            return;
        }

        $this->executionContext->setVariable($this->stepSlug, array_merge(
            [
                'post' => new PostResolver($post, $this->hooks, '', $this->expirablePostModelFactory),
                'orderId' => new IntegerResolver($orderId),
            ],
            $this->buildCartOrderTriggerVariables($orderId, $post)
        ));

        $this->executionContext->setVariable('global.trigger.postId', $orderId);

        if (! $this->passesCartCustomerFilter($orderId)) {
            return;
        }

        if (
            ! $this->passesCartProductFilter(function () use ($orderId) {
                return $this->resolveCartOrderProductIdsForFilter($orderId, null);
            }, $orderId)
        ) {
            return;
        }

        if (! $this->passesCartEventDateRangeFilter($this->resolveCartTriggerEventTimestampFromPost($post), $orderId)) {
            return;
        }

        if (! $this->passesPostQueryFilter($post)) {
            return;
        }

        if ($this->shouldAbortExecution($orderId)) {
            return;
        }

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $this->step,
            [$this, 'processTriggerExecution'],
            $orderId
        );
    }

    private function shouldAbortExecution(int $orderId): bool
    {
        $uniqueId = $this->executionSafeguard->generateUniqueExecutionIdentifier([
            $this->workflowId,
            $this->step['node']['id'],
            $orderId,
        ]);

        if ($this->executionSafeguard->preventDuplicateExecution($uniqueId)) {
            $this->logger->debugWithArgs(
                'Duplicate execution detected for step "%s" and order #%d.',
                $this->stepSlug,
                $orderId
            );

            return true;
        }

        return false;
    }

    public function processTriggerExecution($step, $orderId)
    {
        $this->stepProcessor->triggerCallbackIsRunning();

        $this->logger->debugWithArgs('Trigger executed: %s for Cart checkout #%d.', $this->stepSlug, $orderId);

        $this->hooks->doAction(
            HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED,
            $this->workflowId,
            $this->step
        );

        $this->stepProcessor->runNextSteps($this->step);
    }
}
