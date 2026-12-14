<?php

/**
 * Shared setup for PublishPress Cart trigger runner integration tests.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Domain\Steps\Triggers\Runners;

use lucatume\WPBrowser\TestCase\WPTestCase;
use PublishPress\Future\Core\DI\Container;
use PublishPress\Future\Core\DI\ServicesAbstract;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Module;

require_once __DIR__ . '/cart-order-items-stub.php';

abstract class CartTriggerRunnerTestCase extends WPTestCase
{
    protected const WORKFLOWS_PATH = __DIR__ . '/../../../../../../../Support/Data/Workflows/';

    /**
     * @var array<int, array{workflowId: int, step: array}>
     */
    protected $triggerTrace = [];

    /**
     * @var int[]
     */
    private $workflowIds = [];

    public function setUp(): void
    {
        parent::setUp();

        foreach (['ppcart_order', 'ppcart_subscription'] as $postType) {
            if (! post_type_exists($postType)) {
                register_post_type($postType, ['public' => false, 'label' => $postType]);
            }
        }

        $this->resetCachedTriggerSteps();

        $GLOBALS['ppfuture_test_cart_order_items'] = [];
        $this->triggerTrace = [];

        add_action(HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED, [$this, 'recordTrigger'], 10, 2);
    }

    public function tearDown(): void
    {
        remove_action(HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED, [$this, 'recordTrigger'], 10);

        foreach ($this->workflowIds as $workflowId) {
            wp_delete_post($workflowId, true);
        }

        unset($GLOBALS['ppfuture_test_cart_order_items']);

        parent::tearDown();
    }

    /**
     * @param int $workflowId
     * @param array $step
     */
    public function recordTrigger($workflowId, $step): void
    {
        $this->triggerTrace[] = ['workflowId' => (int) $workflowId, 'step' => $step];
    }

    /**
     * The model caches trigger steps at boot, before the PPCart_Order test double exists.
     */
    private function resetCachedTriggerSteps(): void
    {
        $model = Container::getInstance()->get(ServicesAbstract::STEP_TYPES_MODEL);
        $property = new \ReflectionProperty($model, 'triggerSteps');
        $property->setAccessible(true);
        $property->setValue($model, []);
    }

    protected function startWorkflowFromFile(string $fileName, array $triggerSettings = []): int
    {
        $json = file_get_contents(self::WORKFLOWS_PATH . $fileName . '.json');
        $this->assertIsString($json, 'Workflow fixture not found: ' . $fileName);

        if ($triggerSettings !== []) {
            $flow = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            $flow['nodes'][0]['data']['settings'] = array_replace($flow['nodes'][0]['data']['settings'], $triggerSettings);
            $json = wp_json_encode($flow);
        }

        $workflowId = wp_insert_post([
            'post_type' => Module::POST_TYPE_WORKFLOW,
            'post_title' => $fileName,
            'post_content' => wp_slash($json),
            'post_status' => 'publish',
        ]);

        $this->assertIsInt($workflowId);
        $this->workflowIds[] = $workflowId;

        Container::getInstance()->get(ServicesAbstract::WORKFLOW_ENGINE)->runWorkflows([$workflowId]);

        return $workflowId;
    }

    /**
     * @param int[] $productIds
     */
    protected function haveCartOrder(array $productIds = [], string $status = 'publish', string $postDate = ''): int
    {
        $orderArgs = [
            'post_type' => 'ppcart_order',
            'post_title' => 'Cart order',
            'post_status' => $status,
        ];

        if ($postDate !== '') {
            $orderArgs['post_date'] = $postDate;
            $orderArgs['post_date_gmt'] = get_gmt_from_date($postDate);
        }

        $orderId = wp_insert_post($orderArgs);

        $GLOBALS['ppfuture_test_cart_order_items'][$orderId] = array_map(
            static function (int $productId): array {
                return [
                    'product_id' => $productId,
                    'product_name' => 'Product ' . $productId,
                    'quantity' => 1,
                    'total_amount' => '10.00',
                ];
            },
            $productIds
        );

        return $orderId;
    }

    protected function haveCartSubscription(string $status, string $postDate = ''): int
    {
        $subscriptionArgs = [
            'post_type' => 'ppcart_subscription',
            'post_title' => 'Cart subscription',
            'post_status' => $status,
        ];

        if ($postDate !== '') {
            $subscriptionArgs['post_date'] = $postDate;
            $subscriptionArgs['post_date_gmt'] = get_gmt_from_date($postDate);
        }

        return wp_insert_post($subscriptionArgs);
    }

    protected function assertTriggerFired(int $workflowId): void
    {
        $this->assertSame(
            [$workflowId],
            array_column($this->triggerTrace, 'workflowId'),
            'Expected the trigger to run once for workflow ' . $workflowId
        );
    }

    protected function assertTriggerSkipped(int $workflowId): void
    {
        $this->assertNotContains(
            $workflowId,
            array_column($this->triggerTrace, 'workflowId'),
            'Expected the trigger to be skipped for workflow ' . $workflowId
        );
    }
}
