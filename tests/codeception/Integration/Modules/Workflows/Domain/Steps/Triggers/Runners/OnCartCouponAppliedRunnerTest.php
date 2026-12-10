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
 * Coupon code, product, and restrict-to-order filters on the Cart coupon trigger.
 */
class OnCartCouponAppliedRunnerTest extends CartTriggerRunnerTestCase
{
    public function testFiresWhenCouponCodeIsListedIgnoringCaseAndSpaces(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-code-filter');

        $this->applyCoupon('Welcome');

        $this->assertTriggerFired($workflowId);
    }

    public function testFiresForCodesSeparatedBySpacesAfterWorkflowSave(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-code-filter');

        $this->applyCoupon('VIP');

        $this->assertTriggerFired($workflowId);
    }

    public function testSkipsWhenCouponCodeIsNotListed(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-code-filter');

        $this->applyCoupon('OTHER');

        $this->assertTriggerSkipped($workflowId);
    }

    public function testFiresWhenOrderProductMatches(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-product-filter');

        $this->applyCoupon('SAVE10', 101);

        $this->assertTriggerFired($workflowId);
    }

    public function testSkipsWhenOrderProductDoesNotMatch(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-product-filter');

        $this->applyCoupon('SAVE10', 202);

        $this->assertTriggerSkipped($workflowId);
    }

    public function testSkipsWhenProductFilterIsSetAndCouponHasNoProduct(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-product-filter');

        $this->applyCoupon('SAVE10', 0);

        $this->assertTriggerSkipped($workflowId);
    }

    public function testRestrictToOrderSkipsCouponWithoutOrder(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-restrict-to-order');

        $this->applyCoupon('SAVE10');

        $this->assertTriggerSkipped($workflowId);
    }

    public function testRestrictToOrderFiresForCouponOnOrder(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-restrict-to-order');
        $orderId = $this->haveCartOrder();

        $this->applyCoupon('SAVE10', 0, $orderId);

        $this->assertTriggerFired($workflowId);
    }

    private function applyCoupon(string $code, int $productId = 0, int $orderId = 0): void
    {
        $order = (object) [
            'coupon' => ['code' => $code, 'global_coupon_id' => 7],
            'product_id' => $productId,
            'id' => $orderId,
        ];

        do_action(HooksAbstract::ACTION_PPCART_ORDER_AFTER_APPLY_CART_COUPON, $order, []);
    }
}
