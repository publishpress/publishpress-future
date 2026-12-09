<?php

/**
 * Builds shared output variables for PublishPress Cart subscription triggers.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits;

use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\ArrayResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\DatetimeResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\StringResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\UserResolver;

\defined('ABSPATH') || exit;

trait BuildsCartSubscriptionTriggerVariables
{
    use BuildsCartOrderTriggerVariables;

    /**
     * @return array<string, \PublishPress\Future\Modules\Workflows\Interfaces\VariableResolverInterface>
     */
    protected function buildCartSubscriptionTriggerVariables(
        int $subscriptionId,
        string $oldStatus,
        string $newStatus,
        ?\WP_Post $post = null,
        $subscription = null
    ): array {
        if ($subscription === null && class_exists('PPCart_Subscription')) {
            $subscription = new \PPCart_Subscription($subscriptionId);
        }

        if (! ($post instanceof \WP_Post)) {
            $post = get_post($subscriptionId);
        }

        return array_merge(
            $this->buildCartSubscriptionCreatedOutputVariables($subscriptionId, $post, $subscription),
            [
                'oldStatus' => new StringResolver($oldStatus),
                'newStatus' => new StringResolver($newStatus),
            ]
        );
    }

    protected function buildCartSubscriptionCreatedOutputVariables(
        int $subscriptionId,
        ?\WP_Post $post = null,
        $subscription = null
    ): array {
        if ($subscription === null && class_exists('PPCart_Subscription')) {
            $subscription = new \PPCart_Subscription($subscriptionId);
        }

        if (! ($post instanceof \WP_Post)) {
            $post = get_post($subscriptionId);
        }

        $orderDate = $post instanceof \WP_Post ? (string) $post->post_date : '';

        return [
            'customerEmail' => new StringResolver($this->resolveCartCustomerEmail($subscriptionId, $subscription)),
            'orderAmount' => new StringResolver($this->resolveCartSubscriptionAmount($subscriptionId, $subscription)),
            'customerName' => new StringResolver($this->resolveCartCustomerName($subscriptionId, $subscription)),
            'customerUser' => new UserResolver($this->resolveCartCustomerUserId($subscriptionId, $subscription) ?: null),
            'products' => new ArrayResolver($this->resolveCartSubscriptionProducts($subscriptionId, $subscription)),
            'orderDate' => new DatetimeResolver($orderDate),
        ];
    }

    /**
     * @param object|null $subscription
     */
    protected function resolveCartSubscriptionAmount(int $subscriptionId, $subscription): string
    {
        if (is_object($subscription)) {
            if (isset($subscription->amount)) {
                return (string) $subscription->amount;
            }

            if (isset($subscription->sub_amount)) {
                return (string) $subscription->sub_amount;
            }
        }

        $amount = $this->readCartPostMeta($subscriptionId, 'amount');
        if ($amount !== '') {
            return $amount;
        }

        $amount = $this->readCartPostMeta($subscriptionId, 'sub_amount');
        if ($amount !== '') {
            return $amount;
        }

        $legacy = get_post_meta($subscriptionId, '_ppcart_amount', true);
        if ($legacy !== '' && $legacy !== false) {
            return (string) $legacy;
        }

        return (string) get_post_meta($subscriptionId, '_ppcart_sub_amount', true);
    }

    /**
     * @param object|null $subscription
     *
     * @return array<int, array<string, int|string>>
     */
    protected function resolveCartSubscriptionProducts(int $subscriptionId, $subscription): array
    {
        $firstOrderId = 0;
        if (is_object($subscription) && isset($subscription->first_order)) {
            $firstOrderId = (int) $subscription->first_order;
        }

        if ($firstOrderId <= 0) {
            $meta = $this->readCartPostMeta($subscriptionId, 'first_order');
            if ($meta !== '' && is_numeric($meta)) {
                $firstOrderId = (int) $meta;
            }
        }

        if ($firstOrderId > 0) {
            $fromOrder = $this->resolveCartOrderProducts($firstOrderId, null);
            if ($fromOrder !== []) {
                return $fromOrder;
            }
        }

        $productId = 0;
        if (is_object($subscription) && isset($subscription->product_id)) {
            $productId = (int) $subscription->product_id;
        }
        if ($productId <= 0) {
            $meta = $this->readCartPostMeta($subscriptionId, 'product_id');
            if ($meta !== '' && is_numeric($meta)) {
                $productId = (int) $meta;
            }
        }

        $name = '';
        if (is_object($subscription)) {
            if (isset($subscription->product_name)) {
                $name = (string) $subscription->product_name;
            } elseif (isset($subscription->sub_item_name)) {
                $name = (string) $subscription->sub_item_name;
            }
        }
        if ($name === '') {
            $name = $this->readCartPostMeta($subscriptionId, 'product_name');
        }
        if ($name === '') {
            $name = $this->readCartPostMeta($subscriptionId, 'sub_item_name');
        }

        $quantity = 0;
        if (is_object($subscription) && isset($subscription->quantity)) {
            $quantity = (int) $subscription->quantity;
        }
        if ($quantity <= 0) {
            $meta = $this->readCartPostMeta($subscriptionId, 'quantity');
            if ($meta !== '' && is_numeric($meta)) {
                $quantity = (int) $meta;
            }
        }

        $total = $this->resolveCartSubscriptionAmount($subscriptionId, $subscription);

        if ($productId <= 0 && $name === '' && $quantity <= 0 && $total === '') {
            return [];
        }

        return [
            [
                'productId' => $productId,
                'name' => $name,
                'quantity' => $quantity,
                'total' => $total,
            ],
        ];
    }

    /**
     * Product IDs for workflow field filters (includes bundled/hidden line items from first order).
     *
     * @param object|null $subscription
     *
     * @return int[]
     */
    protected function resolveCartSubscriptionProductIdsForFilter(int $subscriptionId, $subscription = null): array
    {
        $firstOrderId = 0;
        if (is_object($subscription) && isset($subscription->first_order)) {
            $firstOrderId = (int) $subscription->first_order;
        }

        if ($firstOrderId <= 0) {
            $meta = $this->readCartPostMeta($subscriptionId, 'first_order');
            if ($meta !== '' && is_numeric($meta)) {
                $firstOrderId = (int) $meta;
            }
        }

        if ($firstOrderId > 0) {
            $fromOrder = $this->resolveCartOrderProductIdsForFilter($firstOrderId, null);
            if ($fromOrder !== []) {
                return $fromOrder;
            }
        }

        $productId = 0;
        if (is_object($subscription) && isset($subscription->product_id)) {
            $productId = (int) $subscription->product_id;
        }
        if ($productId <= 0) {
            $meta = $this->readCartPostMeta($subscriptionId, 'product_id');
            if ($meta !== '' && is_numeric($meta)) {
                $productId = (int) $meta;
            }
        }

        if ($productId <= 0) {
            return [];
        }

        return [$productId];
    }
}
