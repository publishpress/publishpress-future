<?php

/**
 * Event date range filter on all PublishPress Cart workflow triggers.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Modules\Workflows\HooksAbstract;

require_once __DIR__ . '/CartTriggerRunnerTestCase.php';

class CartTriggersDateRangeFilterTest extends CartTriggerRunnerTestCase
{
    private const EVENT_POST_DATE = '2020-06-15 12:00:00';

    public function testOrderCreatedFiresWhenPostDateIsInRange(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-created-event-date-in-range');
        $orderId = $this->haveCartOrder([], 'publish', self::EVENT_POST_DATE);

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

        $this->assertTriggerFired($workflowId);
    }

    public function testOrderCreatedSkipsWhenPostDateIsOutsideRange(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-created-event-date-out-range');
        $orderId = $this->haveCartOrder([], 'publish', self::EVENT_POST_DATE);

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

        $this->assertTriggerSkipped($workflowId);
    }

    public function testCheckoutCompleteFiresWhenPostDateIsInRange(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-checkout-complete-event-date-in-range');
        $orderId = $this->haveCartOrder([], 'publish', self::EVENT_POST_DATE);

        do_action(HooksAbstract::ACTION_PPCART_CHECKOUT_COMPLETE, $orderId, null);

        $this->assertTriggerFired($workflowId);
    }

    public function testOrderRefundedFiresWhenPostDateIsInRange(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-refunded-event-date-in-range');
        $orderId = $this->haveCartOrder([], 'paid', self::EVENT_POST_DATE);

        wp_update_post(['ID' => $orderId, 'post_status' => 'refunded']);
        do_action(HooksAbstract::ACTION_PPCART_ORDER_UPDATED, (object) ['id' => $orderId, 'status' => 'refunded']);

        $this->assertTriggerFired($workflowId);
    }

    public function testCouponOnOrderUsesOrderPostDate(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-event-date-in-range');
        $orderId = $this->haveCartOrder([], 'publish', self::EVENT_POST_DATE);

        $this->applyCoupon('SAVE10', 0, $orderId);

        $this->assertTriggerFired($workflowId);
    }

    public function testCouponWithoutOrderUsesCurrentTime(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-event-date-now-open');

        $this->applyCoupon('SAVE10');

        $this->assertTriggerFired($workflowId);
    }

    public function testSubscriptionCreatedFiresWhenPostDateIsInRange(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-created-event-date-in-range');
        $subscriptionId = $this->haveCartSubscription('active', self::EVENT_POST_DATE);

        do_action(
            HooksAbstract::ACTION_PPCART_SUBSCRIPTION_CREATED,
            (object) ['id' => $subscriptionId, 'status' => 'active']
        );

        $this->assertTriggerFired($workflowId);
    }

    public function testSubscriptionStatusChangedFiresWhenPostDateIsInRange(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-status-changed-event-date-in-range');
        $subscriptionId = $this->haveCartSubscription('active', self::EVENT_POST_DATE);

        wp_update_post(['ID' => $subscriptionId, 'post_status' => 'paused']);
        do_action(
            HooksAbstract::ACTION_PPCART_SUBSCRIPTION_UPDATED,
            (object) ['id' => $subscriptionId, 'status' => 'paused']
        );

        $this->assertTriggerFired($workflowId);
    }

    /**
     * @dataProvider dateOnlyRangeProvider
     */
    public function testDateOnlyBoundsCompareByDateIgnoringTime(string $start, string $end, bool $shouldFire): void
    {
        $workflowId = $this->startWorkflowFromFile(
            'on-cart-order-created-event-date-in-range',
            ['eventDateRange' => ['start' => $start, 'end' => $end]]
        );
        $orderId = $this->haveCartOrder([], 'publish', self::EVENT_POST_DATE);

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

        if ($shouldFire) {
            $this->assertTriggerFired($workflowId);
        } else {
            $this->assertTriggerSkipped($workflowId);
        }
    }

    /**
     * The event is on 2020-06-15 at 12:00.
     *
     * @return array<string, array{string, string, bool}>
     */
    public function dateOnlyRangeProvider(): array
    {
        return [
            'exact date, same day' => ['2020-06-15', '2020-06-15', true],
            'until the same day' => ['', '2020-06-15', true],
            'from the same day' => ['2020-06-15', '', true],
            'exact date, next day' => ['2020-06-16', '2020-06-16', false],
            'until the day before' => ['', '2020-06-14', false],
            'from the next day' => ['2020-06-16', '', false],
            'invalid date' => ['2020-02-30', '', false],
        ];
    }

    public function testDateOnlyBoundUsesSiteTimezoneDate(): void
    {
        $originalTimezone = get_option('timezone_string');
        $originalOffset = get_option('gmt_offset');
        update_option('timezone_string', 'America/Sao_Paulo');

        try {
            $workflowId = $this->startWorkflowFromFile(
                'on-cart-order-created-event-date-in-range',
                ['eventDateRange' => ['start' => '2020-06-15', 'end' => '2020-06-15']]
            );
            // 22:30 in Sao Paulo is already 2020-06-16 in UTC.
            $orderId = $this->haveCartOrder([], 'publish', '2020-06-15 22:30:00');

            do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

            $this->assertTriggerFired($workflowId);
        } finally {
            update_option('timezone_string', $originalTimezone);
            update_option('gmt_offset', $originalOffset);
        }
    }

    public function testBoundWithTimeComparesTheExactMoment(): void
    {
        $workflowId = $this->startWorkflowFromFile(
            'on-cart-order-created-event-date-in-range',
            // Same day as the event, but before 12:00 UTC.
            ['eventDateRange' => ['start' => '', 'end' => '2020-06-15T11:00:00.000Z']]
        );
        $orderId = $this->haveCartOrder([], 'publish', self::EVENT_POST_DATE);

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $orderId, 'publish', null);

        $this->assertTriggerSkipped($workflowId);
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
