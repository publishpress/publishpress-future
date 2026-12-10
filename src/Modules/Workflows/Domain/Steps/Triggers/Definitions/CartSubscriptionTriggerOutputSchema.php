<?php

/**
 * Shared output variable schema for PublishPress Cart subscription triggers.
 *
 * @package     PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

\defined('ABSPATH') || exit;

/**
 * Output schema entries for Cart subscription workflow triggers.
 *
 * @since 4.13.0
 */
class CartSubscriptionTriggerOutputSchema
{
    /**
     * Step-scoped variables shared with Cart order triggers, plus subscription status fields.
     *
     * @return array
     *
     * @since 4.13.0
     */
    public static function createdOutputVariablesSchema(): array
    {
        return CartOrderTriggerOutputSchema::additionalOutputVariablesSchema();
    }

    public static function sharedOutputVariablesSchema(): array
    {
        return array_merge(
            self::createdOutputVariablesSchema(),
            [
                [
                    'name' => 'oldStatus',
                    'type' => 'string',
                    'label' => __('Previous subscription status', 'post-expirator'),
                    'description' => __(
                        'The subscription status before this change. Empty when the subscription was just created.',
                        'post-expirator'
                    ),
                ],
                [
                    'name' => 'newStatus',
                    'type' => 'string',
                    'label' => __('New subscription status', 'post-expirator'),
                    'description' => __('The subscription status after this change.', 'post-expirator'),
                ],
            ]
        );
    }
}
