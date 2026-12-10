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
     * @param array<int, array<string, mixed>> $trailingFields Fields shown after the customer filter.
     *
     * @return array<int, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public static function section(array $fields, array $trailingFields = []): array
    {
        return [
            [
                'label' => __('Trigger Filters', 'post-expirator'),
                'description' => '',
                'fields' => [...$fields, self::customerField(), ...$trailingFields],
            ],
        ];
    }

    /**
     * @since 4.13.0
     */
    private static function customerField(): array
    {
        return [
            'name' => 'customerFilter',
            'type' => 'cartCustomerFilter',
            'label' => __('Customer', 'post-expirator'),
            'settings' => [
                'options' => [
                    ['value' => 'any', 'label' => __('Any', 'post-expirator')],
                    ['value' => 'guest', 'label' => __('Guest', 'post-expirator')],
                    ['value' => 'user', 'label' => __('User', 'post-expirator')],
                    ['value' => 'role', 'label' => __('User role', 'post-expirator')],
                ],
            ],
            'default' => ['mode' => 'any'],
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
                'Search and select Cart products. When you choose more than one, the trigger runs if any of them match.',
                'post-expirator'
            );
        }

        return [
            'name' => 'productIds',
            'type' => 'cartProductPickerInline',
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
    public static function eventDateRangeField(): array
    {
        return [
            'name' => 'eventDateRange',
            'type' => 'dateRangeInline',
            'label' => __('Event date range', 'post-expirator'),
            'description' => __(
                'Run only when the event date and time fall within this range. Leave either bound empty for no limit.',
                'post-expirator'
            ),
            'default' => [
                'start' => '',
                'end' => '',
            ],
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $fields
     *
     * @return array<int, array<string, mixed>>
     */
    private static function withEventDateRange(array $fields): array
    {
        $fields[] = self::eventDateRangeField();

        return $fields;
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
        return self::section(self::withEventDateRange([self::productIdsField()]));
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public static function couponSettingsSchema(): array
    {
        return self::section(self::withEventDateRange([
            self::couponCodesField(),
            self::productIdsField(
                __(
                    'Search and select Cart products on the order. When you choose more than one, the trigger runs if any of them match.',
                    'post-expirator'
                )
            ),
        ]), [self::restrictToOrderField()]);
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public static function subscriptionCreatedSettingsSchema(): array
    {
        return self::section(self::withEventDateRange([
            self::subscriptionStatusField(
                'subscriptionStatuses',
                __('Subscription status', 'post-expirator'),
                __('Run only when the new subscription has one of these statuses.', 'post-expirator')
            ),
            self::subscriptionProductIdsField(),
        ]));
    }

    /**
     * @return array<int, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public static function subscriptionStatusChangedSettingsSchema(): array
    {
        return self::section(self::withEventDateRange([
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
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private static function subscriptionProductIdsField(): array
    {
        return self::productIdsField(
            __(
                'Search and select Cart products for the subscription. Products come from the first order. '
                . 'When you choose more than one, the trigger runs if any of them match.',
                'post-expirator'
            )
        );
    }
}
