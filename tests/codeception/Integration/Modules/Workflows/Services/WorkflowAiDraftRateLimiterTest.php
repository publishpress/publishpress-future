<?php

namespace Tests\Modules\Workflows\Services;

use PublishPress\Future\Modules\Workflows\Services\WorkflowAiDraftRateLimiter;
use lucatume\WPBrowser\TestCase\WPTestCase;

class WorkflowAiDraftRateLimiterTest extends WPTestCase
{
    private WorkflowAiDraftRateLimiter $rateLimiter;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rateLimiter = new WorkflowAiDraftRateLimiter();
        $this->userId = $this->factory->user->create();
        wp_set_current_user($this->userId);
    }

    protected function tearDown(): void
    {
        delete_transient('ppfuture_ai_draft_' . $this->userId);
        wp_set_current_user(0);

        parent::tearDown();
    }

    public function testUnauthenticatedUserIsLimited(): void
    {
        wp_set_current_user(0);

        $this->assertTrue($this->rateLimiter->isLimited());
    }

    public function testAllowsMaxAttemptsThenLimits(): void
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->assertFalse($this->rateLimiter->isLimited());
        }

        $this->assertTrue($this->rateLimiter->isLimited());
    }
}