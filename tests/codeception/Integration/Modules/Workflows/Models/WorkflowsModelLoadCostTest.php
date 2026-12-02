<?php

/**
 * Compares published-workflow load cost before and after cache priming.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Models;

use lucatume\WPBrowser\TestCase\WPTestCase;
use PublishPress\Future\Modules\Workflows\Models\WorkflowModel;
use PublishPress\Future\Modules\Workflows\Models\WorkflowsModel;
use PublishPress\Future\Modules\Workflows\Module;
use WP_Query;

class WorkflowsModelLoadCostTest extends WPTestCase
{
    private const REPEATS = 11;

    /**
     * @var int[]
     */
    private array $createdIds = [];

    protected function tearDown(): void
    {
        foreach ($this->createdIds as $id) {
            wp_delete_post($id, true);
        }

        $this->createdIds = [];

        parent::tearDown();
    }

    public function testPrimedLoadUsesFewerQueriesAndReportsTime(): void
    {
        $lines = [];

        foreach ([10, 100] as $count) {
            $this->replaceWorkflows($count);
            $this->assertCount($count, $this->createdIds);

            foreach ([false, true] as $readMeta) {
                $mode = $readMeta ? 'setup-and-meta' : 'setup';
                $old = $this->sample('old', $readMeta);
                $new = $this->sample('new', $readMeta);

                $this->assertGreaterThan(
                    $new['queries'],
                    $old['queries'],
                    $mode . ' N=' . $count . ' must run fewer queries after priming.'
                );
                $this->assertSame(0, $new['hydrateQueries']);

                $lines[] = sprintf(
                    'N=%d %s old queries=%d median_ms=%.2f new queries=%d median_ms=%.2f hydrate_queries=%d',
                    $count,
                    $mode,
                    $old['queries'],
                    $old['medianMs'],
                    $new['queries'],
                    $new['medianMs'],
                    $new['hydrateQueries']
                );
            }
        }

        $report = implode(PHP_EOL, $lines) . PHP_EOL;
        $directory = codecept_output_dir();
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($directory . 'workflow-load-bench.txt', $report);
        fwrite(STDERR, PHP_EOL . $report);
    }

    /**
     * @return array{queries: int, hydrateQueries: int, medianMs: float}
     */
    private function sample(string $path, bool $readMeta): array
    {
        $samples = [];
        $queries = 0;
        $hydrateQueries = 0;

        for ($run = 0; $run < self::REPEATS; $run++) {
            $measured = $this->measure($path, $readMeta);
            if ($run === 0) {
                $queries = $measured['queries'];
                $hydrateQueries = $measured['hydrateQueries'];
                continue;
            }

            $samples[] = $measured['ms'];
            $this->assertSame($queries, $measured['queries']);
        }

        sort($samples);
        $middle = intdiv(count($samples), 2);

        return [
            'queries' => $queries,
            'hydrateQueries' => $hydrateQueries,
            'medianMs' => $samples[$middle],
        ];
    }

    /**
     * @return array{queries: int, hydrateQueries: int, ms: float}
     */
    private function measure(string $path, bool $readMeta): array
    {
        global $wpdb;

        wp_cache_flush();
        $before = $wpdb->num_queries;
        $start = hrtime(true);

        $ids = $path === 'old' ? $this->legacyPublishedIds() : (new WorkflowsModel())->getPublishedWorkflowsIds();
        $afterIds = $wpdb->num_queries;

        foreach ($ids as $id) {
            $workflow = new WorkflowModel();
            $this->assertTrue($workflow->load((int) $id));
            $workflow->getTitle();
            $workflow->getFlow();
            if ($readMeta) {
                $workflow->isDebugRayShowQueriesEnabled();
            }
        }

        return [
            'queries' => $wpdb->num_queries - $before,
            'hydrateQueries' => $wpdb->num_queries - $afterIds,
            'ms' => (hrtime(true) - $start) / 1e6,
        ];
    }

    /**
     * The load path before #1784: ID query only, then one get_post() per workflow.
     *
     * @return int[]
     */
    private function legacyPublishedIds(): array
    {
        $query = new WP_Query([
            'post_type' => Module::POST_TYPE_WORKFLOW,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
        ]);

        return $query->posts;
    }

    private function replaceWorkflows(int $count): void
    {
        $existingIds = get_posts([
            'post_type' => Module::POST_TYPE_WORKFLOW,
            'post_status' => 'any',
            'numberposts' => -1,
            'fields' => 'ids',
            'suppress_filters' => true,
        ]);
        foreach ($existingIds as $id) {
            wp_delete_post((int) $id, true);
        }
        $this->createdIds = [];

        $flow = wp_json_encode([
            'nodes' => [
                [
                    'id' => 'trigger-1',
                    'type' => 'trigger',
                    'data' => [
                        'name' => 'future/post-published',
                        'settings' => [
                            'postType' => ['post'],
                        ],
                    ],
                ],
            ],
            'edges' => [],
        ]);

        for ($index = 0; $index < $count; $index++) {
            $id = wp_insert_post([
                'post_type' => Module::POST_TYPE_WORKFLOW,
                'post_status' => 'publish',
                'post_title' => 'Load cost ' . $count . ' ' . $index,
                'post_content' => $flow,
            ]);
            $this->assertIsInt($id);
            $this->assertGreaterThan(0, $id);
            update_post_meta($id, WorkflowModel::META_KEY_DEBUG_RAY_SHOW_QUERIES, '1');
            $this->createdIds[] = $id;
        }

        new WorkflowModel();
    }
}
