<?php

/**
 * Test doubles for the PublishPress Cart API. Cart is not loaded in the integration suite.
 *
 * Future registers the Cart workflow steps only when PPCart_Order exists.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

if (! function_exists('ppcart_get_order_items')) {
    /**
     * @param int|object $order
     *
     * @return array<int, array<string, mixed>>
     */
    function ppcart_get_order_items($order, $qty_col = true, $show_hidden = false)
    {
        $orderId = is_object($order) ? (int) ($order->id ?? 0) : (int) $order;

        $items = $GLOBALS['ppfuture_test_cart_order_items'][$orderId] ?? [];
        if ($show_hidden) {
            return $items;
        }

        return array_values(array_filter(
            $items,
            static function (array $item): bool {
                return empty($item['hidden']);
            }
        ));
    }
}

if (! class_exists('PPCart_Order')) {
    // phpcs:ignore PSR1.Classes.ClassDeclaration.MissingNamespace, Squiz.Classes.ValidClassName.NotCamelCaps
    class PPCart_Order
    {
        /**
         * @var int
         */
        public $id;

        public function __construct($orderId = 0)
        {
            $this->id = (int) $orderId;
        }
    }
}
