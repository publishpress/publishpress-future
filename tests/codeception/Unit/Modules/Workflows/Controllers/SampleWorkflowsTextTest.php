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
    public function test_should_pass_only_template_sentences_through_gettext(): void
    {
        $samples = $this->samplesFrom(new RecordingSampleWorkflows());
        $seen = $this->recorder->seen;

        $expected = $this->templateSentences();
        $this->assertSame([], array_values(array_diff($seen, $expected)));
        $this->assertSame([], array_values(array_diff($expected, $seen)));

        $encoded = json_encode($samples);
        $this->assertTrue(is_string($encoded));
        $this->assertStringContainsString('T:Post updated:', $encoded);
        $this->assertStringContainsString('T:PublishPress Workflow:', $encoded);
        $this->assertStringContainsString('{{global.site.admin_email}}', $encoded);
        $this->assertStringNotContainsString('T:{{global.site.admin_email}}', $encoded);
        $this->assertStringNotContainsString('T:{{onPostPublish1.postAfter}}', $encoded);
        $this->assertSame('Notify when a post is updated', $samples[0]['title']);
    }

    /**
     * @since 4.13.0
     */
    public function test_should_leave_text_that_is_not_a_sample_sentence_unchanged(): void
    {
        $method = new ReflectionMethod(SampleWorkflows::class, 'templateText');
        $method->setAccessible(true);
        $samples = new SampleWorkflows();

        $this->assertSame('My custom workflow', $method->invoke($samples, 'My custom workflow'));
        $this->assertSame(
            'PublishPress Workflow: {{global.workflow.title}}',
            $method->invoke($samples, 'PublishPress Workflow: {{global.workflow.title}}')
        );
    }

    /**
     * @var RecordingSampleWorkflows
     */
    private $recorder;

    /**
     * @param RecordingSampleWorkflows $recorder
     * @return array<int, array<string, string>>
     * @since 4.13.0
     */
    private function samplesFrom(RecordingSampleWorkflows $recorder): array
    {
        $this->recorder = $recorder;
        $method = new ReflectionMethod(SampleWorkflows::class, 'getSamples');
        $method->setAccessible(true);

        $samples = $method->invoke($recorder);
        $this->assertTrue(is_array($samples));

        return $samples;
    }

    /**
     * @return array<int, string>
     * @since 4.13.0
     */
    private function templateSentences(): array
    {
        return [
            'Post updated: {{onPostUpdated1.postBefore.title}}',
            "The post \"{{onPostUpdated1.postBefore.title}} was updated.\n\nThe new title is \"{{onPostUpdated1.postAfter.title}}\".",
            "{{onPostUpdated1.postAfter.type}} is 'post'",
            "{{onPostPublish1.postBefore.type}} is 'post'",
            'PublishPress Workflow: {{global.workflow.title}}',
            'This is a message sent by PublishPress Workflow: {{global.workflow.title}}.',
        ];
    }
}

/**
 * @since 4.13.0
 */
class RecordingSampleWorkflows extends SampleWorkflows
{
    /**
     * @var array<int, string>
     */
    public $seen = [];

    /**
     * @since 4.13.0
     */
    protected function templateText(string $english): string
    {
        $this->seen[] = $english;

        return 'T:' . $english;
    }
}
