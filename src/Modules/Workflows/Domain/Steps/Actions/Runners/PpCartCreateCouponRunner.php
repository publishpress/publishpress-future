<?php

/**
 * Creates or updates a PublishPress Cart global coupon.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartCreateCoupon;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;

\defined('ABSPATH') || exit;

class PpCartCreateCouponRunner implements StepRunnerInterface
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
        return PpCartCreateCoupon::getNodeTypeName();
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

                $code = $this->resolveExpressionField($nodeSettings, 'code');
                if ($code === '') {
                    $this->logger->debugWithArgs('No coupon code, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                $discountType = $this->resolveDiscountType($nodeSettings);
                $amount = $this->parseCouponAmount(
                    $this->resolveExpressionField($nodeSettings, 'amount'),
                    $discountType
                );
                if ($amount === null) {
                    $this->logger->debugWithArgs('Invalid coupon amount, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                $expires = $this->expiresFromWorkflowDate(
                    $this->resolveExpressionField($nodeSettings, 'expiryDate')
                );
                if ($expires === null) {
                    $this->logger->debugWithArgs('Invalid expiry date, skipping | Slug: %1$s', $nodeSlug);
                    return;
                }

                $existingId = $this->locateCouponId($code);
                if ($existingId > 0) {
                    $postId = $this->storeCoupon(
                        $existingId,
                        [
                            'code' => $code,
                            'type' => $discountType,
                            'amount' => $amount,
                            'expires' => $expires,
                        ]
                    );
                    if ($postId <= 0) {
                        $this->logger->errorWithArgs(
                            'Cart coupon %1$s was not stored | Slug: %2$s',
                            $code,
                            $nodeSlug
                        );
                        return;
                    }

                    $this->logger->debugWithArgs(
                        'Cart coupon %1$s updated | Coupon ID: %2$s | Slug: %3$s',
                        $code,
                        $postId,
                        $nodeSlug
                    );
                    $this->stepProcessor->runNextSteps($step);
                    return;
                }

                $postId = $this->storeCoupon(
                    0,
                    [
                        'code' => $code,
                        'type' => $discountType,
                        'amount' => $amount,
                        'starts' => '',
                        'expires' => $expires,
                        'products' => [],
                        'excluded_products' => [],
                    ]
                );
                if ($postId <= 0) {
                    $this->logger->errorWithArgs(
                        'Cart coupon %1$s was not stored | Slug: %2$s',
                        $code,
                        $nodeSlug
                    );
                    return;
                }

                $this->logger->debugWithArgs(
                    'Cart coupon %1$s created | Coupon ID: %2$s | Slug: %3$s',
                    $code,
                    $postId,
                    $nodeSlug
                );
                $this->stepProcessor->runNextSteps($step);
            }
        );
    }
}
