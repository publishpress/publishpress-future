<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\IntegerResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\PostResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\StringResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartOrderRefunded;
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

class OnCartOrderRefundedRunner implements TriggerRunnerInterface
{
    use BuildsCartOrderTriggerVariables;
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

    /** @var array<int, array<string, mixed>> */
    private $refundMetaBefore = [];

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
        return OnCartOrderRefunded::getNodeTypeName();
    }

    public function setup(int $workflowId, array $step): void
    {
        $this->step = $step;
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($this->step);
        $this->workflowId = $workflowId;

        $this->hooks->addFilter(
            'update_post_metadata',
            [$this, 'onUpdatePostMetadata'],
            10,
            4
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_POST_UPDATED,
            [$this, 'onPostUpdated'],
            10,
            3
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_ORDER_UPDATED,
            [$this, 'onOrderUpdated'],
            20,
            1
        );
    }

    public function onUpdatePostMetadata($check, $postId, $metaKey, $metaValue)
    {
        if ($metaKey !== '_ppcart_refund_amount' && $metaKey !== '_ppcart_refund_log') {
            return $check;
        }

        $postId = (int) $postId;
        if ($postId <= 0 || ! $this->isCartOrderPostType($postId)) {
            return $check;
        }

        if (! isset($this->refundMetaBefore[$postId][$metaKey])) {
            $this->refundMetaBefore[$postId][$metaKey] = get_post_meta($postId, $metaKey, true);
        }

        return $check;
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

    public function onOrderUpdated($order): void
    {
        if (! is_object($order)) {
            return;
        }

        $orderId = isset($order->id) ? (int) $order->id : 0;
        if ($orderId <= 0) {
            return;
        }

        if (! $this->isCartOrderPostType($orderId)) {
            return;
        }

        $newStatus = isset($order->status) ? (string) $order->status : '';
        $previousStatus = $this->postStatusBefore[$orderId] ?? '';
        $becameRefunded = $newStatus === 'refunded'
            && $previousStatus !== ''
            && $previousStatus !== 'refunded';

        $refundChanged = false;
        if (isset($this->refundMetaBefore[$orderId])) {
            foreach ($this->refundMetaBefore[$orderId] as $metaKey => $oldValue) {
                $newValue = get_post_meta($orderId, $metaKey, true);
                if ($newValue != $oldValue && $newValue !== '' && $newValue !== []) {
                    $refundChanged = true;
                }
            }
            unset($this->refundMetaBefore[$orderId]);
        }

        unset($this->postStatusBefore[$orderId]);

        if (! $becameRefunded && ! $refundChanged) {
            return;
        }

        $post = get_post($orderId);
        if (! ($post instanceof \WP_Post)) {
            return;
        }

        if (isset($order->refund_amount)) {
            $refundAmount = (string) $order->refund_amount;
        } else {
            $refundAmount = (string) get_post_meta($orderId, '_ppcart_refund_amount', true);
        }

        $status = $newStatus !== '' ? $newStatus : (string) $post->post_status;

        $this->executionContext->setVariable($this->stepSlug, array_merge(
            [
                'post' => new PostResolver($post, $this->hooks, '', $this->expirablePostModelFactory),
                'orderId' => new IntegerResolver($orderId),
                'refundAmount' => new StringResolver($refundAmount),
            ],
            $this->buildCartOrderStatusAndEmailVariables($orderId, $status, $order),
            $this->buildCartOrderTriggerVariables($orderId, $post)
        ));

        $this->executionContext->setVariable('global.trigger.postId', $orderId);

        if (! $this->passesCartCustomerFilter($orderId, $order)) {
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

        if ($this->shouldAbortExecution($orderId, $refundAmount)) {
            return;
        }

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $this->step,
            [$this, 'processTriggerExecution'],
            $orderId
        );
    }

    private function shouldAbortExecution(int $orderId, string $refundAmount): bool
    {
        $uniqueId = $this->executionSafeguard->generateUniqueExecutionIdentifier([
            $this->workflowId,
            $this->step['node']['id'],
            $orderId,
            $refundAmount,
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

        $this->logger->debugWithArgs('Trigger executed: %s for Cart order refund #%d.', $this->stepSlug, $orderId);

        $this->hooks->doAction(
            HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED,
            $this->workflowId,
            $this->step
        );

        $this->stepProcessor->runNextSteps($this->step);
    }

    private function isCartOrderPostType(int $postId): bool
    {
        $postType = get_post_type($postId);

        if (function_exists('ppcart_is_order_post_type')) {
            return ppcart_is_order_post_type($postType);
        }

        return $postType === 'ppcart_order';
    }
}
