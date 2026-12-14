<?php

/**
 * Builds shared output variables for PublishPress Cart order triggers.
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

trait BuildsCartOrderTriggerVariables
{
    /**
     * @return array<string, \PublishPress\Future\Modules\Workflows\Interfaces\VariableResolverInterface>
     */
    protected function buildCartOrderTriggerVariables(int $orderId, ?\WP_Post $post = null): array
    {
        $order = null;
        if (class_exists('PPCart_Order')) {
            $order = new \PPCart_Order($orderId);
        }

        if (! ($post instanceof \WP_Post)) {
            $post = get_post($orderId);
        }

        $orderDate = $post instanceof \WP_Post ? (string) $post->post_date : '';

        return [
            'orderAmount' => new StringResolver($this->resolveCartOrderAmount($orderId, $order)),
            'customerName' => new StringResolver($this->resolveCartCustomerName($orderId, $order)),
            'customerEmail' => new StringResolver($this->resolveCartCustomerEmail($orderId, $order)),
            'customerUser' => new UserResolver($this->resolveCartCustomerUserId($orderId, $order) ?: null),
            'products' => new ArrayResolver($this->resolveCartOrderProducts($orderId, $order)),
            'orderDate' => new DatetimeResolver($orderDate),
        ];
    }

    /**
     * @param object|null $cartEntity
     *
     * @return array<string, \PublishPress\Future\Modules\Workflows\Interfaces\VariableResolverInterface>
     */
    protected function buildCartCustomerEmailVariable(int $postId, $cartEntity = null): array
    {
        return [
            'customerEmail' => new StringResolver($this->resolveCartCustomerEmail($postId, $cartEntity)),
        ];
    }

    /**
     * @param object|null $order
     *
     * @return array<string, \PublishPress\Future\Modules\Workflows\Interfaces\VariableResolverInterface>
     */
    protected function buildCartOrderStatusAndEmailVariables(int $orderId, string $status, $order = null): array
    {
        if ($order === null && class_exists('PPCart_Order')) {
            $order = new \PPCart_Order($orderId);
        }

        return [
            'status' => new StringResolver($status),
        ];
    }

    /**
     * @param object|null $order
     */
    protected function resolveCartOrderAmount(int $orderId, $order): string
    {
        if (is_object($order) && isset($order->amount)) {
            return (string) $order->amount;
        }

        $amount = $this->readCartPostMeta($orderId, 'amount');
        if ($amount !== '') {
            return $amount;
        }

        return (string) get_post_meta($orderId, '_ppcart_amount', true);
    }

    /**
     * @param object|null $order
     */
    protected function resolveCartCustomerName(int $orderId, $order): string
    {
        $name = '';
        if (is_object($order) && isset($order->customer_name)) {
            $name = trim((string) $order->customer_name);
        }

        if ($name === '' && is_object($order)) {
            $first = trim((string) ($order->first_name ?? ''));
            $last = trim((string) ($order->last_name ?? ''));
            $name = trim($first . ' ' . $last);
        }

        if ($name === '') {
            $name = trim($this->readCartPostMeta($orderId, 'customer_name'));
        }

        if ($name === '') {
            $first = trim($this->readCartPostMeta($orderId, 'first_name'));
            $last = trim($this->readCartPostMeta($orderId, 'last_name'));
            $name = trim($first . ' ' . $last);
        }

        return $name;
    }

    /**
     * @param object|null $order
     */
    protected function resolveCartCustomerUserId(int $orderId, $order): int
    {
        if (is_object($order) && isset($order->user_account)) {
            $userId = (int) $order->user_account;
            if ($userId > 0) {
                return $userId;
            }
        }

        $meta = $this->readCartPostMeta($orderId, 'user_account');
        if ($meta !== '' && is_numeric($meta)) {
            return (int) $meta;
        }

        return (int) get_post_meta($orderId, '_ppcart_user_account', true);
    }

    /**
     * @param object|null $order
     *
     * @return array<int, array<string, int|string>>
     */
    protected function resolveCartOrderProducts(int $orderId, $order): array
    {
        if (! function_exists('ppcart_get_order_items')) {
            return [];
        }

        $orderRef = $order;
        if (! is_object($orderRef) && class_exists('PPCart_Order')) {
            $orderRef = new \PPCart_Order($orderId);
        }
        if (! is_object($orderRef)) {
            $orderRef = $orderId;
        }

        $items = ppcart_get_order_items($orderRef);
        if (! is_array($items)) {
            return [];
        }

        $products = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $total = $item['total_amount'] ?? $item['subtotal'] ?? '';
            $products[] = [
                'productId' => (int) ($item['product_id'] ?? 0),
                'name' => (string) ($item['product_name'] ?? ''),
                'quantity' => (int) ($item['quantity'] ?? 0),
                'total' => (string) $total,
            ];
        }

        return $products;
    }

    /**
     * Product IDs for workflow field filters (includes bundled/hidden line items).
     *
     * @param object|null $order
     *
     * @return int[]
     */
    protected function resolveCartOrderProductIdsForFilter(int $orderId, $order = null): array
    {
        if (! function_exists('ppcart_get_order_items')) {
            return [];
        }

        $orderRef = $order;
        if (! is_object($orderRef) && class_exists('PPCart_Order')) {
            $orderRef = new \PPCart_Order($orderId);
        }
        if (! is_object($orderRef)) {
            $orderRef = $orderId;
        }

        $items = ppcart_get_order_items($orderRef, true, true);
        if (! is_array($items)) {
            return [];
        }

        $productIds = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId > 0) {
                $productIds[$productId] = $productId;
            }
        }

        return array_values($productIds);
    }

    protected function readCartPostMeta(int $postId, string $key): string
    {
        if (function_exists('ppcart_get_post_meta')) {
            return (string) ppcart_get_post_meta($postId, $key, true);
        }

        return (string) get_post_meta($postId, '_ppcart_' . $key, true);
    }

    /**
     * @param object|null $cartEntity Order or subscription object when available.
     */
    protected function resolveCartCustomerEmail(int $postId, $cartEntity = null): string
    {
        $email = '';

        if (is_object($cartEntity) && isset($cartEntity->email)) {
            $email = (string) $cartEntity->email;
        }

        if ($email === '') {
            $email = $this->readCartPostMeta($postId, 'email');
        }

        if ($email === '') {
            $email = (string) get_post_meta($postId, '_ppcart_email', true);
        }

        $email = sanitize_email($email);

        return is_email($email) ? $email : '';
    }
}
