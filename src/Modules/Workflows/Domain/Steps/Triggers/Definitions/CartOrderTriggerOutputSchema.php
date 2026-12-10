<?php

/**
 * Shared output variable schema for PublishPress Cart order triggers.
 *
 * @package     PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

\defined('ABSPATH') || exit;

/**
 * Output schema entries for Cart order workflow triggers.
 *
 * @since 4.13.0
 */
class CartOrderTriggerOutputSchema
{
    /**
     * Additional step-scoped variables common to Cart order triggers.
     *
     * @return array
     *
     * @since 4.13.0
     */
    public static function additionalOutputVariablesSchema(): array
    {
        return [
            [
                'name' => 'orderAmount',
                'type' => 'string',
                'label' => __('Order amount', 'post-expirator'),
                'description' => __('The order total amount as a decimal string.', 'post-expirator'),
            ],
            [
                'name' => 'customerName',
                'type' => 'string',
                'label' => __('Customer name', 'post-expirator'),
                'description' => __('The customer name stored on the Cart order.', 'post-expirator'),
            ],
            [
                'name' => 'customerEmail',
                'type' => 'string',
                'label' => __('Customer email', 'post-expirator'),
                'description' => __(
                    'The customer email stored on the Cart order. A WordPress account is not required.',
                    'post-expirator'
                ),
            ],
            [
                'name' => 'customerUser',
                'type' => 'user',
                'label' => __('Customer user', 'post-expirator'),
                'description' => __(
                    'The WordPress user linked to the order. Empty when the customer checked out as a guest.',
                    'post-expirator'
                ),
            ],
            [
                'name' => 'products',
                'type' => 'array',
                'label' => __('Products', 'post-expirator'),
                'description' => __('Line items on the order (product ID, name, quantity, and total).', 'post-expirator'),
            ],
            [
                'name' => 'orderDate',
                'type' => 'datetime',
                'label' => __('Order date', 'post-expirator'),
                'description' => __('The date and time the order post was created.', 'post-expirator'),
            ],
        ];
    }
}
