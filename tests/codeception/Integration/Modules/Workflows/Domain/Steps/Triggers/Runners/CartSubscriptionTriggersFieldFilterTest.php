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
 * Status and product filters on the Cart subscription triggers.
 */
class CartSubscriptionTriggersFieldFilterTest extends CartTriggerRunnerTestCase
{
    public function testSubscriptionCreatedFiresWhenStatusAndProductMatch(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-created-status-product-filter');
        $subscriptionId = $this->haveCartSubscription('trialing');

        $this->createSubscription($subscriptionId, 'trialing', 301);

        $this->assertTriggerFired($workflowId);
    }

    public function testSubscriptionCreatedSkipsWhenStatusIsNotListed(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-created-status-product-filter');
        $subscriptionId = $this->haveCartSubscription('paused');

        $this->createSubscription($subscriptionId, 'paused', 301);

        $this->assertTriggerSkipped($workflowId);
    }

    public function testSubscriptionCreatedSkipsWhenProductDoesNotMatch(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-created-status-product-filter');
        $subscriptionId = $this->haveCartSubscription('active');

        $this->createSubscription($subscriptionId, 'active', 999);

        $this->assertTriggerSkipped($workflowId);
    }

    public function testStatusChangedFiresWhenNewAndPreviousStatusMatch(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-status-changed-status-filter');
        $subscriptionId = $this->haveCartSubscription('active');

        $this->changeSubscriptionStatus($subscriptionId, 'paused');

        $this->assertTriggerFired($workflowId);
    }

    public function testStatusChangedSkipsWhenNewStatusIsNotListed(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-status-changed-status-filter');
        $subscriptionId = $this->haveCartSubscription('active');

        $this->changeSubscriptionStatus($subscriptionId, 'canceled');

        $this->assertTriggerSkipped($workflowId);
    }

    public function testStatusChangedSkipsWhenPreviousStatusIsNotListed(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-status-changed-status-filter');
        $subscriptionId = $this->haveCartSubscription('past_due');

        $this->changeSubscriptionStatus($subscriptionId, 'paused');

        $this->assertTriggerSkipped($workflowId);
    }

    public function testStatusChangedSkipsCreationWhenPreviousStatusFilterIsSet(): void
    {
        $workflowId = $this->startWorkflowFromFile('on-cart-subscription-status-changed-status-filter');
        $subscriptionId = $this->haveCartSubscription('paused');

        do_action(
            HooksAbstract::ACTION_PPCART_SUBSCRIPTION_CREATED,
            (object) ['id' => $subscriptionId, 'status' => 'paused']
        );

        $this->assertTriggerSkipped($workflowId);
    }

    private function createSubscription(int $subscriptionId, string $status, int $productId): void
    {
        do_action(
            HooksAbstract::ACTION_PPCART_SUBSCRIPTION_CREATED,
            (object) ['id' => $subscriptionId, 'status' => $status, 'product_id' => $productId]
        );
    }

    private function changeSubscriptionStatus(int $subscriptionId, string $newStatus): void
    {
        wp_update_post(['ID' => $subscriptionId, 'post_status' => $newStatus]);

        do_action(
            HooksAbstract::ACTION_PPCART_SUBSCRIPTION_UPDATED,
            (object) ['id' => $subscriptionId, 'status' => $newStatus]
        );
    }
}
