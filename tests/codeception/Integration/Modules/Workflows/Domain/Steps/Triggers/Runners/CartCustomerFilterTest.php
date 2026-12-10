<?php

/**
 * Exercises Cart customer filters through workflow trigger hooks.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Modules\Workflows\HooksAbstract;

require_once __DIR__ . '/CartTriggerRunnerTestCase.php';

class CartCustomerFilterTest extends CartTriggerRunnerTestCase
{
    public function testGuestMatchesAnOrderWithoutAnAccountEvenWhenTheActorIsSignedIn(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-order-created-no-field-filters', [
            'customerFilter' => ['mode' => 'guest'],
        ]);
        $actor = self::factory()->user->create(['role' => 'administrator']);
        wp_set_current_user($actor);

        $registeredOrder = $this->haveCartOrder();
        update_post_meta($registeredOrder, '_ppcart_user_account', $actor);
        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $registeredOrder, 'publish');
        $this->assertTriggerSkipped($workflowId);

        do_action(HooksAbstract::ACTION_PPCART_AFTER_ORDER_CREATED, $this->haveCartOrder(), 'publish');
        $this->assertTriggerFired($workflowId);
    }

    public function testSelectedUserAndProductMustBothMatchAtCheckout(): void
    {
        $customer = self::factory()->user->create();
        $workflowId = $this->startWorkflowFromFile('on-cart-checkout-complete-product-filter', [
            'customerFilter' => ['mode' => 'user', 'userIds' => [$customer]],
        ]);

        do_action(HooksAbstract::ACTION_PPCART_CHECKOUT_COMPLETE, $this->haveCartOrder([101]));
        $this->assertTriggerSkipped($workflowId);

        $otherProduct = $this->haveCartOrder([999]);
        update_post_meta($otherProduct, '_ppcart_user_account', $customer);
        do_action(HooksAbstract::ACTION_PPCART_CHECKOUT_COMPLETE, $otherProduct);
        $this->assertTriggerSkipped($workflowId);

        $matchingOrder = $this->haveCartOrder([101]);
        update_post_meta($matchingOrder, '_ppcart_user_account', $customer);
        do_action(HooksAbstract::ACTION_PPCART_CHECKOUT_COMPLETE, $matchingOrder);
        $this->assertTriggerFired($workflowId);
    }

    public function testSubscriptionMatchesAnyOfTheCustomersRoles(): void
    {
        $customer = self::factory()->user->create(['role' => 'subscriber']);
        (new \WP_User($customer))->add_role('editor');
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-created-status-product-filter', [
            'customerFilter' => ['mode' => 'role', 'roles' => ['author', 'editor']],
        ]);

        $subscription = (object) [
            'id' => $this->haveCartSubscription('trialing'),
            'status' => 'trialing',
            'product_id' => 301,
            'user_account' => self::factory()->user->create(['role' => 'subscriber']),
        ];
        do_action(HooksAbstract::ACTION_PPCART_SUBSCRIPTION_CREATED, $subscription);
        $this->assertTriggerSkipped($workflowId);

        $subscription->user_account = $customer;
        do_action(HooksAbstract::ACTION_PPCART_SUBSCRIPTION_CREATED, $subscription);
        $this->assertTriggerFired($workflowId);
    }

    public function testCouponWithoutAnOrderUsesTheSignedInShopper(): void
    {
        $customer = self::factory()->user->create();
        $workflowId = $this->startWorkflowFromFile('on-cart-coupon-applied-product-filter', [
            'customerFilter' => ['mode' => 'user', 'userIds' => [$customer]],
            'productIds' => [],
        ]);
        $cart = (object) [
            'user_account' => $customer,
            'product_id' => 101,
            'coupon' => ['code' => 'SAVE'],
        ];

        wp_set_current_user(0);
        do_action(HooksAbstract::ACTION_PPCART_ORDER_AFTER_APPLY_CART_COUPON, $cart);
        $this->assertTriggerSkipped($workflowId);

        wp_set_current_user($customer);
        do_action(HooksAbstract::ACTION_PPCART_ORDER_AFTER_APPLY_CART_COUPON, $cart);
        $this->assertTriggerFired($workflowId);
    }
}
