<?php

/**
 * Each bundled sample workflow that the AI language can express, paired with the
 * simple prompt that should produce it. The blueprint is what the model is expected to return.
 *
 * Samples that need steps without a language contract yet (terms, sticky, delete post) are listed
 * in self::UNSUPPORTED_SAMPLES so a new contract makes the gap visible.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Language;

use Codeception\Test\Unit;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\ChangeStatusToDraftOneWeekAfterPublishing;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\NotifyWhenAPostIsUpdated;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\UnpublishToDraftAfterAWeek;
use PublishPress\Future\Modules\Workflows\Domain\Language\BlueprintParser;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\StepCatalog;
use PublishPress\Future\Modules\Workflows\Domain\Language\WorkflowCompiler;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ChangePostStatus;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\Conditional;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ScheduleDelay;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostPublish;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostUpdate;

class SampleWorkflowPromptsTest extends Unit
{
    /**
     * Sample classes that cannot be written as a blueprint yet, with the missing contract.
     */
    public const UNSUPPORTED_SAMPLES = [
        'Unpublish and change category after 15 days' => 'terms.replace',
        'Add extra categories one month after publishing' => 'terms.add',
        'Delete post one week after publishing' => 'post.delete',
        'Remove all categories one week after publishing' => 'terms.remove',
        'Remove selected categories one week after publishing' => 'terms.remove',
        'Replace all categories one week after publishing' => 'terms.replace',
        'Stick post one week after publishing' => 'post.stick',
        'Unstick post one week after publishing' => 'post.unstick',
    ];

    /**
     * @return array<string, array{0: string, 1: string, 2: class-string}>
     */
    public function promptProvider(): array
    {
        return [
            'notify when a post is updated' => [
                'Email the site admin whenever a post is updated.',
                <<<'YAML'
version: 1
title: Notify when a post is updated
description: Notify the site admin when a post is updated.
trigger: {type: post.updated, with: {post_types: [post]}}
steps:
  - {type: email.send, with: {to: {ref: site.admin_email}, subject: Post updated, message: A post was updated.}}
YAML,
                NotifyWhenAPostIsUpdated::class,
            ],
            'unpublish to draft after a week' => [
                'A week after a post is published, move it back to draft and email the site admin.',
                <<<'YAML'
version: 1
title: Unpublish to Draft after a week
description: Change the post status to Draft a week after it was published.
trigger: {type: post.published, with: {post_types: [post]}}
steps:
  - {type: wait, with: {for: "7 days"}}
  - {type: post.set_status, with: {post: {ref: event.post}, status: draft}}
  - {type: email.send, with: {to: {ref: site.admin_email}, subject: Post moved to draft, message: The post was changed to draft.}}
YAML,
                UnpublishToDraftAfterAWeek::class,
            ],
            'change status to draft one week after publishing' => [
                'Change posts to draft one week after publishing and notify the admin.',
                <<<'YAML'
version: 1
title: Change status to draft one week after publishing
description: Sample workflow to change status to draft one week after publishing
trigger: {type: post.published, with: {post_types: [post]}}
steps:
  - {type: wait, with: {for: "7 days"}}
  - {type: post.set_status, with: {post: {ref: event.post}, status: draft}}
  - {type: email.send, with: {to: {ref: site.admin_email}, subject: Post moved to draft, message: The post was changed to draft.}}
YAML,
                ChangeStatusToDraftOneWeekAfterPublishing::class,
            ],
        ];
    }

    /**
     * @dataProvider promptProvider
     */
    public function test_should_compile_the_blueprint_to_the_same_structure_as_the_bundled_sample(
        string $prompt,
        string $yaml,
        string $sampleClass
    ): void {
        $this->assertNotSame('', $prompt);

        $compiled = (new WorkflowCompiler())->compile(
            (new BlueprintParser())->parse($yaml),
            (new StepCatalog())->build([
                new OnPostPublish(),
                new OnPostUpdate(),
                new ScheduleDelay(),
                new ChangePostStatus(),
                new Conditional(),
                new SendEmail(),
            ], true),
            new CompilationContext(['post', 'page'], ['publish', 'draft'])
        );
        $sample = (new $sampleClass())->definition();
        $sample['flow'] = json_decode($sample['flow'], true);

        $this->assertSame($sample['title'], $compiled['title']);
        $this->assertSame($this->chain($sample['flow']), $this->chain($compiled['flow']));
    }

    /**
     * Fails when a contract is added, as a reminder to add the sample prompt to promptProvider().
     */
    public function test_should_still_lack_contracts_for_the_remaining_samples(): void
    {
        $catalog = (new StepCatalog())->build([
            new OnPostPublish(),
            new OnPostUpdate(),
            new ScheduleDelay(),
            new ChangePostStatus(),
            new Conditional(),
            new SendEmail(),
        ], true);

        foreach (self::UNSUPPORTED_SAMPLES as $title => $contract) {
            $this->assertArrayNotHasKey($contract, $catalog, $title);
        }
    }

    /**
     * Ordered, comparable summary of a graph: step type plus the settings the samples configure.
     *
     * @param array<string, mixed> $flow
     * @return list<array<string, mixed>>
     */
    private function chain(array $flow): array
    {
        $nodes = [];
        foreach ($flow['nodes'] as $node) {
            $nodes[$node['id']] = $node;
        }
        $next = [];
        foreach ($flow['edges'] as $edge) {
            $next[$edge['source']] = $edge['target'];
        }
        $current = null;
        foreach ($nodes as $id => $node) {
            if ($node['data']['elementaryType'] === 'trigger') {
                $current = $id;
            }
        }

        $summary = [];
        while ($current !== null) {
            $data = $nodes[$current]['data'];
            $settings = $data['settings'];
            $entry = ['name' => $data['name']];
            if ($data['name'] === 'advanced/core.schedule') {
                $entry['dateOffset'] = $settings['schedule']['dateOffset'];
            }
            if ($data['name'] === 'action/core.post-change-status') {
                $entry['status'] = $settings['newStatus']['status'];
                // ExecutionContext::getVariable() trims braces, so "{{slug.postAfter}}" and "slug.postAfter"
                // name the same variable. Compare without braces and without the trigger's own slug.
                $entry['post'] = preg_replace('/^\w+\./', 'trigger.', trim($settings['post']['variable'], '{}'));
            }
            if ($data['name'] === 'trigger/core.post-published') {
                $entry['postType'] = $settings['postQuery']['postType'];
            }
            $summary[] = $entry;
            $current = $next[$current] ?? null;
        }

        return $summary;
    }
}
