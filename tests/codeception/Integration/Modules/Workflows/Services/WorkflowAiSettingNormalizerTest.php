<?php

namespace Tests\Modules\Workflows\Services;

use PublishPress\Future\Modules\Workflows\Services\WorkflowAiSettingNormalizer;
use lucatume\WPBrowser\TestCase\WPTestCase;

class WorkflowAiSettingNormalizerTest extends WPTestCase
{
    private WorkflowAiSettingNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->normalizer = new WorkflowAiSettingNormalizer();
    }

    public function testPostStatusStringNormalizesToStatusObject(): void
    {
        $result = $this->normalizer->normalize([
            'name' => 'newStatus',
            'type' => 'postStatus',
        ], 'draft');

        $this->assertSame(['status' => 'draft'], $result);
    }

    public function testExpressionStringNormalizesToExpressionObject(): void
    {
        $result = $this->normalizer->normalize([
            'name' => 'message',
            'type' => 'expression',
        ], 'Hello');

        $this->assertSame(['expression' => 'Hello'], $result);
    }

    public function testPostInputStringVariableIsNormalized(): void
    {
        $result = $this->normalizer->normalize([
            'name' => 'postInput',
            'type' => 'postInput',
        ], [
            'variable' => 'workflow.post',
        ]);

        $this->assertSame(['variable' => 'workflow.post'], $result);
    }

    public function testScheduleOffsetWithoutDateSourceDefaultsToEvent(): void
    {
        $result = $this->normalizer->normalize([
            'name' => 'schedule',
            'type' => 'schedule',
            'default' => [
                'whenToRun' => 'now',
                'dateSource' => 'calendar',
                'recurrence' => 'single',
            ],
        ], [
            'whenToRun' => 'offset',
            'dateOffset' => '+7 days',
        ]);

        $this->assertIsArray($result);
        $this->assertSame('event', $result['dateSource']);
        $this->assertSame('offset', $result['whenToRun']);
        $this->assertSame('+7 days', $result['dateOffset']);
        $this->assertSame('single', $result['recurrence']);
    }

    public function testScheduleDateWhenToRunWithoutDateSourceDefaultsToEvent(): void
    {
        $result = $this->normalizer->normalize([
            'name' => 'schedule',
            'type' => 'schedule',
        ], [
            'whenToRun' => 'date',
            'specificDate' => '2026-01-01T00:00:00.000Z',
        ]);

        $this->assertIsArray($result);
        $this->assertSame('event', $result['dateSource']);
    }

    public function testSchedulePreservesExplicitDateSource(): void
    {
        $result = $this->normalizer->normalize([
            'name' => 'schedule',
            'type' => 'schedule',
        ], [
            'whenToRun' => 'offset',
            'dateSource' => 'calendar',
            'dateOffset' => '+1 day',
        ]);

        $this->assertIsArray($result);
        $this->assertSame('calendar', $result['dateSource']);
    }
}