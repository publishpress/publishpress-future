<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\IntegerResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\PostResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\StringResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartOrderCreated;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\TriggerRunnerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowExecutionSafeguardInterface;

\defined('ABSPATH') || exit;

class OnCartOrderCreatedRunner implements TriggerRunnerInterface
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

    public function __construct(
        HookableInterface $hooks,
        StepProcessorInterface $stepProcessor,
        LoggerInterface $logger,
        \Closure $expirablePostModelFactory,
        WorkflowExecutionSafeguardInterface $executionSafeguard,
        ExecutionContextInterface $executionContext
    ) {
        $this->hooks = $hooks;
        $this->stepProcessor = $stepProcessor;
        $this->logger = $logger;
        $this->expirablePostModelFactory = $expirablePostModelFactory;
        $this->executionSafeguard = $executionSafeguard;
        $this->executionContext = $executionContext;
    }

    public static function getNodeTypeName(): string
    {
        return OnCartOrderCreated::getNodeTypeName();
    }

    public function setup(int $workflowId, array $step): void
    {
        $this->step = $step;
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($this->step);
        $this->workflowId = $workflowId;

        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED,
            [$this, 'onOrderCreatedCallback'],
            20,
            3
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_PPCART_ORDER_CREATED,
            [$this, 'onOrderObjectCreated'],
            20,
            1
        );
    }

    public function onOrderCreatedCallback($postId, $status = '', $order = null): void
    {
        $postId = (int) $postId;

        $this->dispatchOrderCreated($postId, (string) $status);
    }

    /**
     * @param object $order
     */
    public function onOrderObjectCreated($order): void
    {
        if (! is_object($order)) {
            return;
        }

        $postId = isset($order->id) ? (int) $order->id : 0;
        if ($postId <= 0) {
            return;
        }

        $status = isset($order->status) ? (string) $order->status : '';

        $this->dispatchOrderCreated($postId, $status);
    }

    private function dispatchOrderCreated(int $postId, string $status): void
    {
        if (! $this->isCartOrderPostType($postId)) {
            return;
        }

        $post = get_post($postId);
        if (! ($post instanceof \WP_Post)) {
            return;
        }

        $this->executionContext->setVariable($this->stepSlug, [
            'post' => new PostResolver($post, $this->hooks, '', $this->expirablePostModelFactory),
            'orderId' => new IntegerResolver($postId),
            'status' => new StringResolver($status),
            'customerEmail' => new StringResolver($this->customerEmail($postId)),
        ]);

        $this->executionContext->setVariable('global.trigger.postId', $postId);

        if ($this->shouldAbortExecution($postId)) {
            return;
        }

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $this->step,
            [$this, 'processTriggerExecution'],
            $postId
        );
    }

    private function customerEmail(int $postId): string
    {
        $email = '';

        if (function_exists('ppcart_get_post_meta')) {
            $email = (string) ppcart_get_post_meta($postId, 'email', true);
        }

        if ($email === '') {
            $email = (string) get_post_meta($postId, '_ppcart_email', true);
        }

        $email = sanitize_email($email);

        return is_email($email) ? $email : '';
    }

    private function isCartOrderPostType(int $postId): bool
    {
        $postType = get_post_type($postId);

        if (function_exists('ppcart_is_order_post_type')) {
            return ppcart_is_order_post_type($postType);
        }

        return $postType === 'ppcart_order';
    }

    private function shouldAbortExecution(int $postId): bool
    {
        $uniqueId = $this->executionSafeguard->generateUniqueExecutionIdentifier([
            $this->workflowId,
            $this->step['node']['id'],
            $postId,
        ]);

        if ($this->executionSafeguard->preventDuplicateExecution($uniqueId)) {
            $this->logger->debugWithArgs(
                'Duplicate execution detected for step "%s" and order #%d.',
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

        $this->logger->debugWithArgs('Trigger executed: %s for Cart order #%d.', $this->stepSlug, $postId);

        $this->hooks->doAction(
            HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED,
            $this->workflowId,
            $this->step
        );

        $this->stepProcessor->runNextSteps($this->step);
    }
}
