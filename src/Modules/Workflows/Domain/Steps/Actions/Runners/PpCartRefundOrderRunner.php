<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartRefundOrder;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;

\defined('ABSPATH') || exit;

class PpCartRefundOrderRunner implements StepRunnerInterface
{
    use PpCartResolverTrait;

    /**
     * @var StepProcessorInterface
     */
    private $stepProcessor;

    /**
     * @var ExecutionContextInterface
     */
    private $executionContext;

    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(
        StepProcessorInterface $stepProcessor,
        ExecutionContextInterface $executionContext,
        LoggerInterface $logger
    ) {
        $this->stepProcessor = $stepProcessor;
        $this->executionContext = $executionContext;
        $this->logger = $logger;
    }

    public static function getNodeTypeName(): string
    {
        return PpCartRefundOrder::getNodeTypeName();
    }

    public function setup(array $step): void
    {
        $this->stepProcessor->executeSafelyWithErrorHandling(
            $step,
            function ($step) {
                $nodeSlug = $this->stepProcessor->getSlugFromStep($step);

                if (! class_exists('PPCart_Order') || ! function_exists('ppcart_order_refund')) {
                    $this->logger->debugWithArgs('PublishPress Cart not active, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                $nodeSettings = $this->stepProcessor->getNodeSettings(
                    $this->stepProcessor->getNodeFromStep($step)
                );

                $orderId = $this->resolveExpressionField($nodeSettings, 'orderId');
                if ($orderId === '' || ! ctype_digit($orderId)) {
                    $this->logger->debugWithArgs('No valid order ID, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }
                $orderId = (int) $orderId;

                if (! $this->isCartOrderPostType($orderId)) {
                    $this->logger->debugWithArgs(
                        'Post %1$s is not a Cart order, skipping | Slug: %2$s',
                        $orderId,
                        $nodeSlug
                    );
                    return;
                }

                $order = new \PPCart_Order($orderId);
                if (empty($order->id)) {
                    $this->logger->debugWithArgs(
                        'Cart order %1$s could not be loaded, skipping | Slug: %2$s',
                        $orderId,
                        $nodeSlug
                    );
                    return;
                }

                $restock = $nodeSettings['restock'] ?? 'NO';
                if (is_array($restock)) {
                    $restock = $restock['value'] ?? 'NO';
                }

                // ppcart_order_refund() reads $data['restock'] without an isset guard, so it must always be set.
                $data = [
                    'id' => $orderId,
                    'restock' => ($restock === 'YES') ? 'YES' : 'NO',
                ];

                $refundAmount = trim($this->resolveExpressionField($nodeSettings, 'refundAmount'));
                if ($refundAmount !== '') {
                    if (! preg_match('/^\d+(\.\d{1,2})?$/', $refundAmount)) {
                        $this->logger->debugWithArgs(
                            'Invalid refund amount "%1$s", skipping | Slug: %2$s',
                            $refundAmount,
                            $nodeSlug
                        );
                        return;
                    }

                    $amountFloat = (float) $refundAmount;
                    if ($amountFloat <= 0) {
                        $this->logger->debugWithArgs(
                            'Invalid refund amount "%1$s", skipping | Slug: %2$s',
                            $refundAmount,
                            $nodeSlug
                        );
                        return;
                    }

                    $remaining = $this->getRemainingRefundBalance($order);
                    if ((int) round($amountFloat * 100) > (int) round($remaining * 100)) {
                        $this->logger->debugWithArgs(
                            'Refund amount %1$s exceeds remaining balance %2$s, skipping | Slug: %3$s',
                            $refundAmount,
                            $remaining,
                            $nodeSlug
                        );
                        return;
                    }

                    $data['refund_amount'] = $amountFloat;
                }

                $result = ppcart_order_refund($data);

                if ($result === 'OK') {
                    $this->logger->debugWithArgs(
                        'Cart order %1$s refunded | Slug: %2$s',
                        $orderId,
                        $nodeSlug
                    );
                    $this->stepProcessor->runNextSteps($step);
                    return;
                }

                $this->logger->errorWithArgs(
                    'Cart order %1$s refund failed: %2$s | Slug: %3$s',
                    $orderId,
                    is_string($result) ? $result : 'unknown error',
                    $nodeSlug
                );
            }
        );
    }

    /**
     * @param \PPCart_Order $order
     */
    private function getRemainingRefundBalance($order): float
    {
        $orderAmount = isset($order->amount) ? (float) $order->amount : 0.0;
        $refundLog = isset($order->refund_log) ? $order->refund_log : null;

        if (class_exists('PPCart_Order_Refunds') && ! empty($order->id)) {
            return (float) \PPCart_Order_Refunds::get_net_amount(
                (int) $order->id,
                $orderAmount,
                is_array($refundLog) ? $refundLog : null
            );
        }

        if (! is_array($refundLog)) {
            return $orderAmount;
        }

        $refunded = 0.0;
        foreach ($refundLog as $entry) {
            if (is_array($entry) && isset($entry['amount'])) {
                $refunded += (float) $entry['amount'];
            }
        }

        return $orderAmount - $refunded;
    }
}
