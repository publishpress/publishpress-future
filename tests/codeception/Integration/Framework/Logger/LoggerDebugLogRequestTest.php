<?php

namespace Tests\Framework\Logger;

use Codeception\Stub;
use PublishPress\Future\Framework\Logger\Logger;
use PublishPress\Future\Framework\WordPress\Facade\DatabaseFacade;
use PublishPress\Future\Framework\WordPress\Facade\SiteFacade;
use PublishPress\Future\Modules\Settings\SettingsFacade;
use Tests\NoTransactionWPTestCase;

class LoggerDebugLogRequestTest extends NoTransactionWPTestCase
{
    /**
     * @var \IntegrationTester
     */
    protected $tester;

    /**
     * @var Logger
     */
    private $logger;

    private $originalRequestUri;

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

        $this->originalRequestUri = $_SERVER['REQUEST_URI'] ?? null;
        unset($_GET['rest_route']);
    }

    protected function tearDown(): void
    {
        $_SERVER['REQUEST_URI'] = $this->originalRequestUri;
        unset($_GET['rest_route']);

        $this->logger->deleteLogs();

        parent::tearDown();
    }

    public function testDebugLogRestRequestWithPrettyPermalinksIsDetected(): void
    {
        $_SERVER['REQUEST_URI'] = '/wp-json/publishpress-future/v1/debug-log?log_count=500&workflow_id=12';

        $this->assertTrue($this->logger->isDownloadLogRequested());
    }

    public function testDebugLogRestRequestWithRestRouteParamIsDetected(): void
    {
        $_SERVER['REQUEST_URI'] = '/index.php?rest_route=/publishpress-future/v1/debug-log';
        $_GET['rest_route'] = '/publishpress-future/v1/debug-log';

        $this->assertTrue($this->logger->isDownloadLogRequested());
    }

    public function testOtherRestRequestsAreNotDetected(): void
    {
        $_SERVER['REQUEST_URI'] = '/wp-json/publishpress-future/v1/workflows/12';

        $this->assertFalse($this->logger->isDownloadLogRequested());

        $_SERVER['REQUEST_URI'] = '/wp-json/publishpress-future/v1/debug-log-other';

        $this->assertFalse($this->logger->isDownloadLogRequested());
    }

    public function testDebugLogRestRequestDoesNotWriteLogEntries(): void
    {
        $_SERVER['REQUEST_URI'] = '/wp-json/publishpress-future/v1/debug-log';

        $this->logger->debug('[WorkflowEngine:12]: Initializing workflow');

        $this->assertSame(0, $this->logger->getTotalLogs());
    }
}
