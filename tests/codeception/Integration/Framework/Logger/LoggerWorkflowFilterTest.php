<?php

namespace Tests\Framework\Logger;

use Codeception\Stub;
use PublishPress\Future\Framework\Logger\Logger;
use PublishPress\Future\Framework\WordPress\Facade\DatabaseFacade;
use PublishPress\Future\Framework\WordPress\Facade\SiteFacade;
use PublishPress\Future\Modules\Settings\SettingsFacade;
use Tests\NoTransactionWPTestCase;

class LoggerWorkflowFilterTest extends NoTransactionWPTestCase
{
    /**
     * @var \IntegrationTester
     */
    protected $tester;

    /**
     * @var Logger
     */
    private $logger;

    protected function setUp(): void
    {
        parent::setUp();

        global $wpdb;

        Logger::resetDebugTableEnsureCacheForTesting();

        $settings = Stub::makeEmpty(SettingsFacade::class, [
            'getDebugIsEnabled' => true,
        ]);

        $this->logger = new Logger(new DatabaseFacade($wpdb), new SiteFacade(), $settings);
        $this->logger->deleteLogs();

        $this->logger->debug('[Plugin] Module initialized');
        $this->logger->debug('[WorkflowEngine] Loading all published workflows');
        $this->logger->debug('[WorkflowEngine:12]: Initializing workflow');
        $this->logger->debug('[WorkflowStepsProcessorsPost:12]: Running step');
        $this->logger->debug('[WorkflowExecutionContext#12]: Variable resolved');
        $this->logger->debug('[PostQueryValidator:12]: Query is valid');
        $this->logger->debug('[WorkflowEngine:123]: Initializing workflow');
        $this->logger->debug('[WorkflowEngine:1]: Initializing workflow');
    }

    protected function tearDown(): void
    {
        $this->logger->deleteLogs();

        parent::tearDown();
    }

    public function testFetchLatestReturnsOnlyEntriesOfTheWorkflow(): void
    {
        $messages = array_column($this->logger->fetchLatest(500, false, 12), 'message');

        $this->assertSame([
            'DEBUG: [WorkflowEngine:12]: Initializing workflow',
            'DEBUG: [WorkflowStepsProcessorsPost:12]: Running step',
            'DEBUG: [WorkflowExecutionContext#12]: Variable resolved',
            'DEBUG: [PostQueryValidator:12]: Query is valid',
        ], $messages);
    }

    public function testWorkflowFilterDoesNotMatchOtherIdsWithSamePrefix(): void
    {
        $messages = array_column($this->logger->fetchLatest(500, false, 1), 'message');

        $this->assertSame(['DEBUG: [WorkflowEngine:1]: Initializing workflow'], $messages);
    }

    public function testCountAndSizeRespectWorkflowFilter(): void
    {
        $this->assertSame(4, $this->logger->getTotalLogs(false, 12));
        $this->assertSame(8, $this->logger->getTotalLogs(false));

        $this->assertGreaterThan(0, $this->logger->getLogSizeInBytes(false, 12));
        $this->assertLessThan(
            $this->logger->getLogSizeInBytes(false),
            $this->logger->getLogSizeInBytes(false, 12)
        );
    }

    public function testTriggerActivatedOnlyKeepsRequestsWhereThisWorkflowWasActivated(): void
    {
        // Each Logger instance is a new request id.
        $activatedRequest = $this->newLogger();
        $activatedRequest->debug('[WorkflowEngine:12]: Registering trigger "onCartOrderCreated1"');
        $activatedRequest->debug(sprintf(Logger::TRIGGER_ACTIVATED_LOG_PREFIX, 12) . 'Workflow trigger activated');
        $activatedRequest->markCurrentRequestHasTriggerActivated();
        $activatedRequest->debug('[WorkflowEngine:12]: Executing step "action1"');

        // Another workflow was activated here; workflow 12 only registered its trigger.
        $otherRequest = $this->newLogger();
        $otherRequest->debug('[WorkflowEngine:12]: Registering trigger "onCartOrderCreated1"');
        $otherRequest->debug(sprintf(Logger::TRIGGER_ACTIVATED_LOG_PREFIX, 123) . 'Workflow trigger activated');
        $otherRequest->markCurrentRequestHasTriggerActivated();

        $messages = array_column($this->logger->fetchLatest(500, true, 12), 'message');

        $this->assertSame([
            'DEBUG: [WorkflowEngine:12]: Registering trigger "onCartOrderCreated1"',
            'DEBUG: [WorkflowTriggerActivated:12]: Workflow trigger activated',
            'DEBUG: [WorkflowEngine:12]: Executing step "action1"',
        ], $messages);
        $this->assertSame(3, $this->logger->getTotalLogs(true, 12));
    }

    private function newLogger(): Logger
    {
        global $wpdb;

        $settings = Stub::makeEmpty(SettingsFacade::class, [
            'getDebugIsEnabled' => true,
        ]);

        return new Logger(new DatabaseFacade($wpdb), new SiteFacade(), $settings);
    }

    public function testWorkflowIdZeroDisablesFilter(): void
    {
        $this->assertCount(8, $this->logger->fetchLatest(500, false, 0));
    }
}
