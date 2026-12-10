<?php

/**
 * Runs the PublishPress Cart coupon-applied trigger.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\IntegerResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\PostResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\StringResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartCouponApplied;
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

class OnCartCouponAppliedRunner implements TriggerRunnerInterface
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
        return OnCartCouponApplied::getNodeTypeName();
    }

    public function setup(int $workflowId, array $step): void
    {
        $this->step = $step;
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($this->step);
        $this->workflowId = $workflowId;

        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_ORDER_AFTER_APPLY_PLAN_COUPON,
            [$this, 'onCouponAppliedCallback'],
            20,
            2
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_ORDER_AFTER_APPLY_CART_COUPON,
            [$this, 'onCouponAppliedCallback'],
            20,
            2
        );
    }

    /**
     * Fires on both Cart coupon hooks. Each passes the order, then posted data.
     *
     * @param mixed $order
     * @param mixed $postedData
     */
    public function onCouponAppliedCallback($order, $postedData = null): void
    {
        unset($postedData);

        if (! is_object($order) || ! isset($order->coupon) || ! is_array($order->coupon)) {
            return;
        }

        $couponCode = isset($order->coupon['code']) ? trim((string) $order->coupon['code']) : '';
        if ($couponCode === '') {
            return;
        }

        $couponId = isset($order->coupon['global_coupon_id']) ? (int) $order->coupon['global_coupon_id'] : 0;
        $productId = isset($order->product_id) ? (int) $order->product_id : 0;

        $orderId = 0;
        if (isset($order->id)) {
            $orderId = (int) $order->id;
        } elseif (isset($order->ID)) {
            $orderId = (int) $order->ID;
        }

        $stepVariables = [
            'couponCode' => new StringResolver($couponCode),
            'couponId' => new IntegerResolver($couponId),
            'productId' => new IntegerResolver($productId),
            'orderId' => new IntegerResolver($orderId),
        ];

        $orderPost = null;
        if ($orderId > 0) {
            $orderPost = get_post($orderId);
            if ($orderPost instanceof \WP_Post) {
                $stepVariables['post'] = new PostResolver(
                    $orderPost,
                    $this->hooks,
                    '',
                    $this->expirablePostModelFactory
                );
            }
        }

        $this->executionContext->setVariable(
            $this->stepSlug,
            array_merge($stepVariables, $this->buildCartCustomerEmailVariable($orderId, $order))
        );

        if ($orderId > 0) {
            $this->executionContext->setVariable('global.trigger.postId', $orderId);
        }

        if (! $this->passesCartCustomerFilter($orderId)) {
            return;
        }

        if (! $this->passesCartCouponCodeFilter($couponCode)) {
            return;
        }

        if (
            ! $this->passesCartProductFilter(function () use ($productId) {
                return [$productId];
            }, $orderId)
        ) {
            return;
        }

        if (
            ! $this->passesCartEventDateRangeFilter(
                $this->resolveCartCouponTriggerEventTimestamp($orderId, $orderPost),
                $orderId > 0 ? $orderId : $productId
            )
        ) {
            return;
        }

        if ($orderId <= 0 && $this->isCartRestrictToOrderEnabled()) {
            $this->logger->debugWithArgs(
                'Trigger skipped: Coupon %s is not on an order and step %s only runs for orders.',
                $couponCode,
                $this->stepSlug
            );

            return;
        }

        if ($orderId > 0) {
            if (! ($orderPost instanceof \WP_Post)) {
                $this->logger->debugWithArgs(
                    'Trigger skipped: Cart order post not found for step %s and order #%d.',
                    $this->stepSlug,
                    $orderId
                );

                return;
            }

            if (! $this->passesPostQueryFilter($orderPost)) {
                return;
            }
        }

        if ($this->shouldAbortExecution($couponCode, $productId)) {
            return;
        }

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $this->step,
            [$this, 'processTriggerExecution'],
            $couponCode
        );
    }

    private function shouldAbortExecution(string $couponCode, int $productId): bool
    {
        if (
            $this->executionSafeguard->detectInfiniteLoop(
                $this->executionContext,
                $this->step,
                $couponCode
            )
        ) {
            $this->logger->debugWithArgs(
                'Trigger skipped: Infinite loop detected for step %s and coupon %s.',
                $this->stepSlug,
                $couponCode
            );

            return true;
        }

        $uniqueId = $this->executionSafeguard->generateUniqueExecutionIdentifier([
            $this->workflowId,
            $this->step['node']['id'],
            $couponCode,
            $productId,
            get_current_user_id(),
        ]);

        if ($this->executionSafeguard->preventDuplicateExecution($uniqueId)) {
            $this->logger->debugWithArgs(
                'Duplicate execution detected for step "%s" and coupon %s.',
                $this->stepSlug,
                $couponCode
            );

            return true;
        }

        return false;
    }

    /**
     * @param array $step
     * @param string $couponCode
     */
    public function processTriggerExecution($step, $couponCode)
    {
        unset($step);

        $this->stepProcessor->triggerCallbackIsRunning();

        $this->logger->debugWithArgs(
            'Trigger executed: %s for Cart coupon %s.',
            $this->stepSlug,
            $couponCode
        );

        $this->hooks->doAction(
            HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED,
            $this->workflowId,
            $this->step
        );

        $this->stepProcessor->runNextSteps($this->step);
    }
}
