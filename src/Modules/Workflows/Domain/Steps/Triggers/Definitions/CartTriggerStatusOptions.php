<?php

/**
 * Shared PublishPress Cart status options for workflow trigger filters.
 *
 * @package     PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

\defined('ABSPATH') || exit;

/**
 * @since 4.13.0
 */
class CartTriggerStatusOptions
{
    /**
     * Subscription statuses stored by PublishPress Cart (sub_status meta / post status).
     *
     * @return array<int, array{value: string, label: string}>
     *
     * @since 4.13.0
     */
    public static function subscriptionStatusOptions(): array
    {
        return [
            ['value' => 'pending-payment', 'label' => __('Pending payment', 'post-expirator')],
            ['value' => 'active', 'label' => __('Active', 'post-expirator')],
            ['value' => 'trialing', 'label' => __('Trialing', 'post-expirator')],
            ['value' => 'past_due', 'label' => __('Past due', 'post-expirator')],
            ['value' => 'paused', 'label' => __('Paused', 'post-expirator')],
            ['value' => 'canceled', 'label' => __('Canceled', 'post-expirator')],
            ['value' => 'completed', 'label' => __('Completed', 'post-expirator')],
            ['value' => 'unpaid', 'label' => __('Unpaid', 'post-expirator')],
            ['value' => 'incomplete', 'label' => __('Incomplete', 'post-expirator')],
        ];
    }
}
