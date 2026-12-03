<?php

/**
 * Shared PublishPress Cart global-coupon storage for workflow action runners.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

\defined('ABSPATH') || exit;

/**
 * Stores coupons through PPCart_Pro_Global_Coupons.
 *
 * Requires the using class to expose $executionContext and $logger.
 */
trait PpCartCouponStorageTrait
{
    private function cartCouponProIsActive(): bool
    {
        return class_exists(\PPCart_Pro_Global_Coupons::class)
            && method_exists(\PPCart_Pro_Global_Coupons::class, 'store')
            && method_exists(\PPCart_Pro_Global_Coupons::class, 'locate')
            && method_exists(\PPCart_Pro_Global_Coupons::class, 'through_day')
            && method_exists(\PPCart_Pro_Global_Coupons::class, 'already_expired');
    }

    private function resolveDiscountType(array $nodeSettings): string
    {
        $type = $nodeSettings['discountType'] ?? 'percent';

        if (is_array($type)) {
            $type = $type['value'] ?? 'percent';
        }

        $type = is_string($type) ? trim($type) : '';

        return $type === '' ? 'percent' : $type;
    }

    private function parseCouponAmount(string $raw, string $type): ?float
    {
        if ($type !== 'percent' && $type !== 'fixed') {
            return null;
        }

        if (! is_numeric($raw)) {
            return null;
        }

        $amount = (float) $raw;
        if (! is_finite($amount) || $amount < 0.01) {
            return null;
        }

        if ($type === 'percent' && $amount > 100) {
            return null;
        }

        return round($amount, 2);
    }

    /**
     * Empty input clears the expiry. A Y-m-d stays valid through that calendar day.
     */
    private function expiresFromWorkflowDate(string $value): ?string
    {
        if ($value === '') {
            return '';
        }

        $expires = \PPCart_Pro_Global_Coupons::through_day($value);

        return $expires === false ? null : $expires;
    }

    private function couponAlreadyExpired(): string
    {
        return \PPCart_Pro_Global_Coupons::already_expired();
    }

    private function locateCouponId(string $code): int
    {
        return (int) \PPCart_Pro_Global_Coupons::locate($code);
    }

    /**
     * @param array<string, mixed> $input
     */
    private function storeCoupon(int $postId, array $input): int
    {
        $storedId = \PPCart_Pro_Global_Coupons::store($postId, $input);
        if (is_wp_error($storedId)) {
            return 0;
        }

        return (int) $storedId;
    }

    private function resolveCouponPostId(string $reference): int
    {
        if ($reference !== '' && ctype_digit($reference)) {
            $postId = (int) $reference;
            if (get_post_type($postId) === \PPCart_Pro_Global_Coupons::POST_TYPE) {
                return $postId;
            }
        }

        if ($reference === '') {
            return 0;
        }

        return $this->locateCouponId($reference);
    }

    /**
     * Expiry only. A legacy coupon with no stored code sends its post title.
     *
     * @return array<string, mixed>
     */
    private function couponExpiryInput(int $postId, string $expires): array
    {
        $input = [
            'expires' => $expires,
        ];
        $code = get_post_meta($postId, \PPCart_Pro_Global_Coupons::CODE_META, true);
        if (! is_string($code) || $code === '') {
            $input['code'] = get_the_title($postId);
        }

        return $input;
    }
}
