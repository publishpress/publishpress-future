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
}