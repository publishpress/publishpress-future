<?php

/**
 * Generates a new PublishPress Cart global coupon and can email the code.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\PpCartGenerateCoupon;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;

\defined('ABSPATH') || exit;

class PpCartGenerateCouponRunner implements StepRunnerInterface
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
        return PpCartGenerateCoupon::getNodeTypeName();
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

                $code = $this->generateUniqueCode(
                    $this->resolveExpressionField($nodeSettings, 'codePrefix')
                );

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
                    'Cart coupon %1$s generated | Coupon ID: %2$s | Slug: %3$s',
                    $code,
                    $postId,
                    $nodeSlug
                );

                $this->maybeEmailCode($nodeSettings, $code, $nodeSlug);
                $this->stepProcessor->runNextSteps($step);
            }
        );
    }

    private function generateUniqueCode(string $prefix): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = $prefix . strtoupper(wp_generate_password(8, false, false));
            if ($this->locateCouponId($code) === 0) {
                return $code;
            }
        }

        return $prefix . strtoupper(wp_generate_password(12, false, false));
    }

    private function maybeEmailCode(array $nodeSettings, string $code, string $nodeSlug): void
    {
        $emailTo = $this->resolveExpressionField($nodeSettings, 'emailTo');
        if ($emailTo === '') {
            return;
        }

        if (! is_email($emailTo)) {
            $this->logger->debugWithArgs('Invalid email, coupon kept | Slug: %1$s', $nodeSlug);
            return;
        }

        $subject = __('Your coupon code', 'post-expirator');
        $message = sprintf(
            /* translators: %s: coupon code */
            __('Here is your coupon code: %s', 'post-expirator'),
            $code
        );

        // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.wp_mail_wp_mail
        wp_mail($emailTo, $subject, $message);

        $this->logger->debugWithArgs('Coupon code emailed to %1$s | Slug: %2$s', $emailTo, $nodeSlug);
    }
}
