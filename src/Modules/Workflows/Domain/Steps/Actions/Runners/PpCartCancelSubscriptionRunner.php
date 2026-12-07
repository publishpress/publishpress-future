<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartCancelSubscription;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;

\defined('ABSPATH') || exit;

class PpCartCancelSubscriptionRunner implements StepRunnerInterface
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
        return PpCartCancelSubscription::getNodeTypeName();
    }

    public function setup(array $step): void
    {
        $this->stepProcessor->executeSafelyWithErrorHandling(
            $step,
            function ($step) {
                $nodeSlug = $this->stepProcessor->getSlugFromStep($step);

                if (! function_exists('ppcart_do_cancel_subscription')) {
                    $this->logger->debugWithArgs('PublishPress Cart not active, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                $nodeSettings = $this->stepProcessor->getNodeSettings(
                    $this->stepProcessor->getNodeFromStep($step)
                );

                $subscriptionId = $this->resolveExpressionField($nodeSettings, 'subscriptionId');
                if ($subscriptionId === '' || ! ctype_digit($subscriptionId)) {
                    $this->logger->debugWithArgs('No valid subscription ID, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }
                $subscriptionId = (int) $subscriptionId;

                if (! $this->isCartSubscriptionPostType($subscriptionId)) {
                    $this->logger->debugWithArgs(
                        'Post %1$s is not a Cart subscription, skipping | Slug: %2$s',
                        $subscriptionId,
                        $nodeSlug
                    );
                    return;
                }

                $when = $nodeSettings['when'] ?? 'now';
                if (is_array($when)) {
                    $when = $when['value'] ?? '';
                }
                $when = is_string($when) ? trim($when) : '';

                if ($when !== 'now' && $when !== 'period_end') {
                    $this->logger->debugWithArgs(
                        'Invalid cancel timing "%1$s", skipping | Slug: %2$s',
                        $when,
                        $nodeSlug
                    );
                    return;
                }

                ob_start();
                try {
                    $result = ppcart_do_cancel_subscription($subscriptionId, false, $when === 'now', false);
                } finally {
                    ob_end_clean();
                }

                if ($result === 'OK') {
                    $this->logger->debugWithArgs(
                        'Cart subscription %1$s cancelled (%2$s) | Slug: %3$s',
                        $subscriptionId,
                        $when === 'now' ? 'immediately' : 'at period end',
                        $nodeSlug
                    );
                    $this->stepProcessor->runNextSteps($step);
                    return;
                }

                if (is_string($result) && substr($result, 0, 17) === 'OK_REFUND_FAILED|') {
                    $this->logger->debugWithArgs(
                        'Cart subscription %1$s cancelled; refund part failed | Slug: %2$s',
                        $subscriptionId,
                        $nodeSlug
                    );
                    $this->stepProcessor->runNextSteps($step);
                    return;
                }

                $this->logger->errorWithArgs(
                    'Cart subscription %1$s cancel failed: %2$s | Slug: %3$s',
                    $subscriptionId,
                    is_string($result) ? $result : 'cancel failed',
                    $nodeSlug
                );
            }
        );
    }
}
