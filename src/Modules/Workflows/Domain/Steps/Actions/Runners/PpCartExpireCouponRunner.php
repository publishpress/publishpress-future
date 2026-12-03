<?php

/**
 * Sets the expiry on a PublishPress Cart global coupon.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartExpireCoupon;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;

\defined('ABSPATH') || exit;

class PpCartExpireCouponRunner implements StepRunnerInterface
{
    use PpCartResolverTrait;
    use PpCartCouponStorageTrait;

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
        return PpCartExpireCoupon::getNodeTypeName();
    }

    public function setup(array $step): void
    {
        $this->stepProcessor->executeSafelyWithErrorHandling(
            $step,
            function ($step) {
                $nodeSlug = $this->stepProcessor->getSlugFromStep($step);

                if (! $this->cartCouponProIsActive()) {
                    $this->logger->debugWithArgs(
                        'PublishPress Cart coupons not active, skipping | Slug: %1$s',
                        $nodeSlug
                    );
                    return;
                }

                $nodeSettings = $this->stepProcessor->getNodeSettings(
                    $this->stepProcessor->getNodeFromStep($step)
                );

                $couponRef = $this->resolveExpressionField($nodeSettings, 'coupon');
                if ($couponRef === '') {
                    $this->logger->debugWithArgs('No coupon specified, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                $postId = $this->resolveCouponPostId($couponRef);
                if ($postId <= 0) {
                    $this->logger->debugWithArgs(
                        'Cart coupon %1$s not found, skipping | Slug: %2$s',
                        $couponRef,
                        $nodeSlug
                    );
                    return;
                }

                $expiryInput = $this->resolveExpressionField($nodeSettings, 'expiryDate');
                if ($expiryInput === '') {
                    $expires = $this->couponAlreadyExpired();
                } else {
                    $expires = $this->expiresFromWorkflowDate($expiryInput);
                    if ($expires === null || $expires === '') {
                        $this->logger->debugWithArgs('Invalid expiry date, skipping | Slug: %1$s', $nodeSlug);
                        return;
                    }
                }

                $storedId = $this->storeCoupon($postId, $this->couponExpiryInput($postId, $expires));
                if ($storedId <= 0) {
                    $this->logger->errorWithArgs(
                        'Cart coupon %1$s expiry was not stored | Slug: %2$s',
                        $couponRef,
                        $nodeSlug
                    );
                    return;
                }

                $this->logger->debugWithArgs(
                    'Cart coupon %1$s expiry set | Coupon ID: %2$s | Slug: %3$s',
                    $couponRef,
                    $postId,
                    $nodeSlug
                );
                $this->stepProcessor->runNextSteps($step);
            }
        );
    }
}
