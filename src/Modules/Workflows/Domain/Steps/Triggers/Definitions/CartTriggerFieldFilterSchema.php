<?php

/**
 * Reusable field-filter settings schema for PublishPress Cart workflow triggers.
 *
 * @package     PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

\defined('ABSPATH') || exit;

/**
 * Field filters run before the post filter. Empty fields do not narrow the trigger.
 *
 * @since 4.13.0
 */
class CartTriggerFieldFilterSchema
{
    /**
     * @param array<int, array<string, mixed>> $fields
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public static function section(array $fields): array
    {
        return [
            [
                'label' => __('Trigger Filters', 'post-expirator'),
                'description' => __(
                    'Leave a filter empty to allow any value. Every filter you fill must match.',
                    'post-expirator'
                ),
                'fields' => $fields,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @since 4.13.0
     */
    public static function productIdsField(string $description = ''): array
    {
        if ($description === '') {
            $description = __(
                'Run only when the order has one of these Cart product IDs. Type an ID and press Enter.',
                'post-expirator'
            );
        }

        return [
            'name' => 'productIds',
            'type' => 'integerList',
            'label' => __('Products', 'post-expirator'),
            'description' => $description,
            'default' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @since 4.13.0
     */
    public static function couponCodesField(): array
    {
        return [
            'name' => 'couponCodes',
            'type' => 'textarea',
            'label' => __('Coupon codes', 'post-expirator'),
            'description' => __(
                'One code per line, or separate codes with spaces or commas. Case does not matter.',
                'post-expirator'
            ),
            'settings' => [
                'placeholder' => __('One code per line', 'post-expirator'),
            ],
            'default' => '',
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @since 4.13.0
     */
    public static function restrictToOrderField(): array
    {
        return [
            'name' => 'restrictToOrder',
            'type' => 'toggle',
            'label' => __('Only when the coupon is on an order', 'post-expirator'),
            'description' => __(
                'Skip coupons applied before an order exists. The post filter then checks the order.',
                'post-expirator'
            ),
            'default' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @since 4.13.0
     */
    public static function subscriptionStatusField(string $name, string $label, string $description): array
    {
        return [
            'name' => $name,
            'type' => 'select',
            'label' => $label,
            'description' => $description,
            'settings' => [
                'multiple' => true,
                'options' => CartTriggerStatusOptions::subscriptionStatusOptions(),
            ],
            'default' => [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public static function orderProductSettingsSchema(): array
    {
        return self::section([self::productIdsField()]);
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public static function couponSettingsSchema(): array
    {
        return self::section([
            self::couponCodesField(),
            self::productIdsField(
                __(
                    'Run only when the order product is one of these Cart product IDs. Type an ID and press Enter.',
                    'post-expirator'
                )
            ),
            self::restrictToOrderField(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public static function subscriptionCreatedSettingsSchema(): array
    {
        return self::section([
            self::subscriptionStatusField(
                'subscriptionStatuses',
                __('Subscription status', 'post-expirator'),
                __('Run only when the new subscription has one of these statuses.', 'post-expirator')
            ),
            self::subscriptionProductIdsField(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public static function subscriptionStatusChangedSettingsSchema(): array
    {
        return self::section([
            self::subscriptionStatusField(
                'newStatuses',
                __('New status', 'post-expirator'),
                __('Run only when the subscription changes to one of these statuses.', 'post-expirator')
            ),
            self::subscriptionStatusField(
                'oldStatuses',
                __('Previous status', 'post-expirator'),
                __(
                    'Run only when the subscription changes from one of these statuses. '
                    . 'A new subscription has no previous status, so it is skipped when this is set.',
                    'post-expirator'
                )
            ),
            self::subscriptionProductIdsField(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function subscriptionProductIdsField(): array
    {
        return self::productIdsField(
            __(
                'Run only when the subscription is for one of these Cart product IDs. '
                . 'Products come from the first order, so any product on that order matches.',
                'post-expirator'
            )
        );
    }
}
