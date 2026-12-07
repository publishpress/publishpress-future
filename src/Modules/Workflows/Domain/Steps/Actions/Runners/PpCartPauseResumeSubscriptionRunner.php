<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartPauseResumeSubscription;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;

\defined('ABSPATH') || exit;

/**
 * Pauses or resumes a PublishPress Cart subscription.
 *
 * Uses PPCart_Stripe_Sync for Stripe and the ppcart_subscription_pause_restart
 * filter for other gateways. A failed gateway call does not continue the chain.
 */
class PpCartPauseResumeSubscriptionRunner implements StepRunnerInterface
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
        return PpCartPauseResumeSubscription::getNodeTypeName();
    }

    public function setup(array $step): void
    {
        $this->stepProcessor->executeSafelyWithErrorHandling(
            $step,
            function ($step) {
                $nodeSlug = $this->stepProcessor->getSlugFromStep($step);

                if (! class_exists('PPCart_Subscription')) {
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

                $action = $nodeSettings['action'] ?? 'pause';
                if (is_array($action)) {
                    $action = $action['value'] ?? 'pause';
                }
                if (! in_array($action, ['pause', 'resume'], true)) {
                    $this->logger->debugWithArgs('Invalid pause action, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                $type = ($action === 'resume') ? 'started' : 'paused';
                $sub = new \PPCart_Subscription($subscriptionId);
                if (empty($sub->id)) {
                    return;
                }

                $currentStatus = (string) $sub->status;
                $allowed = ($type === 'paused')
                    ? in_array($currentStatus, ['active', 'trialing', 'past_due'], true)
                    : $currentStatus === 'paused';
                if (! $allowed) {
                    $this->logger->debugWithArgs(
                        'Subscription %1$s cannot move from %2$s | Slug: %3$s',
                        $subscriptionId,
                        $currentStatus,
                        $nodeSlug
                    );
                    return;
                }

                try {
                    if ($sub->pay_method === 'stripe' && class_exists('PPCart_Stripe_Sync')) {
                        $response = ($type === 'started')
                            ? \PPCart_Stripe_Sync::resume_subscription($sub)
                            : \PPCart_Stripe_Sync::pause_subscription($sub);
                    } else {
                        $response = apply_filters('ppcart_subscription_pause_restart', false, $sub, $type);
                        if ($response) {
                            $sub->status = ($type === 'started') ? 'active' : 'paused';
                            $sub->sub_status = $sub->status;
                            $sub->store();
                        }
                    }
                } catch (\Throwable $error) {
                    $this->logger->errorWithArgs(
                        'Subscription %1$s pause/resume failed: %2$s | Slug: %3$s',
                        $subscriptionId,
                        $error->getMessage(),
                        $nodeSlug
                    );
                    return;
                }

                if (! $response) {
                    $this->logger->debugWithArgs(
                        'Subscription %1$s pause/resume not applied | Slug: %2$s',
                        $subscriptionId,
                        $nodeSlug
                    );
                    return;
                }

                $this->logger->debugWithArgs(
                    'Subscription %1$s %2$s | Slug: %3$s',
                    $subscriptionId,
                    ($type === 'started') ? 'resumed' : 'paused',
                    $nodeSlug
                );

                $this->stepProcessor->runNextSteps($step);
            }
        );
    }
}
