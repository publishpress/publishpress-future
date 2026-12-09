<?php

/**
 * Reusable post-filter settings schema for PublishPress Cart workflow triggers.
 *
 * @package     PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

\defined('ABSPATH') || exit;

/**
 * Post-filter schema helpers for Cart order and subscription triggers.
 *
 * @since 4.13.0
 */
class CartTriggerPostFilterSchema
{
    /**
     * Post filter settings for Cart order triggers.
     *
     * @return array
     *
     * @since 4.13.0
     */
    public static function orderFilterSettingsSchema(): array
    {
        return [
            [
                'label' => __('Post Filter', 'post-expirator'),
                'description' => __(
                    'Specify the criteria for orders that will trigger this action.',
                    'post-expirator'
                ),
                'fields' => [
                    [
                        'name' => 'postQuery',
                        'type' => 'postFilter',
                        'label' => __('Post filter', 'post-expirator'),
                        'description' => __(
                            'The filter defines the orders that will trigger this action.',
                            'post-expirator'
                        ),
                        'default' => [
                            'postSource' => 'custom',
                            'postType' => ['ppcart_order'],
                            'postId' => [],
                            'postStatus' => [],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Post filter settings for Cart subscription triggers.
     *
     * @return array
     *
     * @since 4.13.0
     */
    public static function subscriptionFilterSettingsSchema(): array
    {
        return [
            [
                'label' => __('Post Filter', 'post-expirator'),
                'description' => __(
                    'Specify the criteria for subscriptions that will trigger this action.',
                    'post-expirator'
                ),
                'fields' => [
                    [
                        'name' => 'postQuery',
                        'type' => 'postFilter',
                        'label' => __('Post filter', 'post-expirator'),
                        'description' => __(
                            'The filter defines the subscriptions that will trigger this action.',
                            'post-expirator'
                        ),
                        'default' => [
                            'postSource' => 'custom',
                            'postType' => ['ppcart_subscription'],
                            'postId' => [],
                            'postStatus' => [],
                        ],
                    ],
                ],
            ],
        ];
    }
}