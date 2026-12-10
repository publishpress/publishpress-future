<?php

/**
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Modules\Workflows\HooksAbstract;

require_once __DIR__ . '/CartTriggerRunnerTestCase.php';

/**
 * Product filter on Cart order triggers (order created, checkout complete, order refunded).
 */
class CartOrderTriggersProductFilterTest extends CartTriggerRunnerTestCase
{
    public function testOrderCreatedWithoutFieldFiltersStillFires(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-created-no-field-filters');
        $orderId = $this->haveCartOrder();

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

        $this->assertTriggerFired($workflowId);
    }

    public function testOrderCreatedFiresWhenAnyOrderProductMatches(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-created-product-filter');
        $orderId = $this->haveCartOrder([500, 102]);

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

        $this->assertTriggerFired($workflowId);
    }

    public function testOrderCreatedSkipsWhenNoOrderProductMatches(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-created-product-filter');
        $orderId = $this->haveCartOrder([500]);

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

        $this->assertTriggerSkipped($workflowId);
    }

    public function testOrderCreatedFiresWhenBundledHiddenProductMatchesFilter(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-created-product-filter');
        $orderId = $this->haveCartOrder([500]);
        $GLOBALS['ppfuture_test_cart_order_items'][$orderId][] = [
            'product_id' => 101,
            'product_name' => 'Bundled child',
            'quantity' => 1,
            'total_amount' => '0.00',
            'hidden' => true,
        ];

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

        $this->assertTriggerFired($workflowId);
    }


    public function testOrderCreatedSkipsWhenOrderProductsCannotBeResolved(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-created-product-filter');
        $orderId = $this->haveCartOrder();

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

        $this->assertTriggerSkipped($workflowId);
    }

    public function testSkippedOrderDoesNotBlockALaterMatchingEventForTheSameOrder(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-created-product-filter');
        $orderId = $this->haveCartOrder([500]);

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);
        $this->assertTriggerSkipped($workflowId);

        $GLOBALS['ppfuture_test_cart_order_items'][$orderId][] = ['product_id' => 101];
        do_action(HooksAbstract::ACTION_PPCART_ORDER_CREATED, (object) ['id' => $orderId, 'status' => 'publish']);

        $this->assertTriggerFired($workflowId);
    }

    public function testCheckoutCompleteFiresWhenOrderProductMatches(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-checkout-complete-product-filter');
        $orderId = $this->haveCartOrder([101]);

        do_action(HooksAbstract::ACTION_PPCART_CHECKOUT_COMPLETE, $orderId, null);

        $this->assertTriggerFired($workflowId);
    }

    public function testCheckoutCompleteSkipsWhenOrderProductDoesNotMatch(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-checkout-complete-product-filter');
        $orderId = $this->haveCartOrder([999]);

        do_action(HooksAbstract::ACTION_PPCART_CHECKOUT_COMPLETE, $orderId, null);

        $this->assertTriggerSkipped($workflowId);
    }

    public function testOrderRefundedFiresWhenOrderProductMatches(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-refunded-product-filter');
        $orderId = $this->haveCartOrder([101], 'paid');

        $this->refundOrder($orderId);

        $this->assertTriggerFired($workflowId);
    }

    public function testOrderRefundedSkipsWhenOrderProductDoesNotMatch(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-refunded-product-filter');
        $orderId = $this->haveCartOrder([999], 'paid');

        $this->refundOrder($orderId);

        $this->assertTriggerSkipped($workflowId);
    }

    private function refundOrder(int $orderId): void
    {
        wp_update_post(['ID' => $orderId, 'post_status' => 'refunded']);

        do_action(HooksAbstract::ACTION_PPCART_ORDER_UPDATED, (object) ['id' => $orderId, 'status' => 'refunded']);
    }
}
