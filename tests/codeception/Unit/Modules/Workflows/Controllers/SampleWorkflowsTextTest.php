<?php

/**
 * Unit tests for gettext on bundled sample workflow text.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Controllers;

use Codeception\Test\Unit;
use PublishPress\Future\Modules\Workflows\Controllers\SampleWorkflows;
use ReflectionMethod;

/**
 * @since 4.13.0
 */
class SampleWorkflowsTextTest extends Unit
{
    /**
     * @since 4.13.0
     */
    public function test_should_store_template_sentences_from_gettext_calls_in_the_sample_array(): void
    {
        $method = new ReflectionMethod(SampleWorkflows::class, 'getSamples');
        $method->setAccessible(true);
        $samples = $method->invoke(new SampleWorkflows());
        $this->assertTrue(is_array($samples));
        $this->assertCount(11, $samples);

        $found = [];
        $encodedFlows = '';
        foreach ($samples as $sample) {
            $this->assertArrayHasKey('flow', $sample);
            $flow = json_decode($sample['flow'], true);
            $this->assertTrue(is_array($flow));
            $this->assertNotEmpty($flow['nodes']);
            $this->assertNotEmpty($flow['edges']);
            $this->collectTemplateText($flow, $found);
            $encoded = json_encode($flow);
            $this->assertTrue(is_string($encoded));
            $encodedFlows .= $encoded;
        }
        $this->assertStringContainsString('{{global.site.admin_email}}', $encodedFlows);

        $expected = [
            'Post updated: {{onPostUpdated1.postBefore.title}}',
            "The post \"{{onPostUpdated1.postBefore.title}} was updated.\n\nThe new title is \"{{onPostUpdated1.postAfter.title}}\".",
            "{{onPostUpdated1.postAfter.type}} is 'post'",
            "{{onPostPublish1.postBefore.type}} is 'post'",
            'PublishPress Workflow: {{global.workflow.title}}',
            'This is a message sent by PublishPress Workflow: {{global.workflow.title}}.',
        ];
        $unique = array_values(array_unique($found));
        sort($unique);
        $sortedExpected = $expected;
        sort($sortedExpected);
        $this->assertSame($sortedExpected, $unique);
        $this->assertSame('Notify when a post is updated', $samples[0]['title']);

        $root = dirname(__DIR__, 6);
        $sampleDir = $root . '/src/Modules/Workflows/Controllers/Samples';
        $files = glob($sampleDir . '/*.php');
        $this->assertTrue(is_array($files));
        $this->assertCount(12, $files);
        $source = '';
        foreach ($files as $file) {
            $contents = file_get_contents($file);
            $this->assertTrue(is_string($contents));
            $source .= $contents;
            if (basename($file) === 'AbstractSampleDefinition.php') {
                continue;
            }
            $this->assertStringContainsString('function definition', $contents);
            $this->assertStringContainsString("__('", $contents);
        }
        $this->assertStringContainsString('SendEmail::getDefaultSubject()', $source);
        $this->assertStringContainsString('SendEmail::getDefaultMessage()', $source);
        $this->assertStringContainsString(
            "__('Post updated: {{onPostUpdated1.postBefore.title}}', 'post-expirator')",
            $source
        );
        $this->assertStringNotContainsString('function translateSampleFlow', $source);
        $this->assertStringNotContainsString('function templateText', $source);
        $controller = file_get_contents($root . '/src/Modules/Workflows/Controllers/SampleWorkflows.php');
        $this->assertTrue(is_string($controller));
        $this->assertStringNotContainsString('function translateSampleFlow', $controller);
        $this->assertStringNotContainsString("'flow' =>", $controller);
    }

    /**
     * @param array<string, mixed> $node
     * @param array<int, string>   $found
     * @since 4.13.0
     */
    private function collectTemplateText(array $node, array &$found): void
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                if (
                    ($key === 'subject' || $key === 'message')
                    && isset($value['expression'])
                    && is_string($value['expression'])
                ) {
                    $found[] = $value['expression'];
                }
                $this->collectTemplateText($value, $found);
                continue;
            }
            if (!is_string($value)) {
                continue;
            }
            if ($key === 'subject' || $key === 'message' || $key === 'natural') {
                $found[] = $value;
            }
        }
    }
}
