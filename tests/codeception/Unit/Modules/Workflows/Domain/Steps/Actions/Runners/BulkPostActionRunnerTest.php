<?php

/**
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Steps\Actions\Runners;

use Codeception\Test\Feature\Stub;
use Codeception\Test\Unit;
use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners\BulkChangePostStatusRunner;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners\BulkDeletePostsRunner;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use RuntimeException;

/**
 * The Codeception Unit suite loads this file. No production caller.
 *
 * @since 4.12.0
 */
class BulkPostActionRunnerTest extends Unit
{
    use Stub;

    public function testDeleteRemovesTheIgnoreFilterBeforeTheNextStep(): void
    {
        $hooks = new RecordingHooks();
        $post = new RecordingPost($hooks);
        $filterAfterPost = false;

        $processor = $this->makeEmpty(StepProcessorInterface::class, [
            'getSlugFromStep' => static fn (): string => 'bulkDeletePosts1',
            'executeSafelyWithErrorHandling' => static function (array $step, callable $callback, ...$args): void {
                try {
                    $callback($step, ...$args);
                } catch (\Throwable $throwable) {
                    unset($throwable);
                }
            },
            'setup' => function (array $step, callable $callback) use ($hooks, &$filterAfterPost): void {
                $callback(21, ['mode' => 'trash'], $step);
                $filterAfterPost = $hooks->hasFilter(HooksAbstract::FILTER_IGNORE_SAVE_POST_EVENT);
            },
        ]);

        $runner = new BulkDeletePostsRunner(
            $hooks,
            $processor,
            static fn (): RecordingPost => $post,
            $this->makeEmpty(LoggerInterface::class)
        );

        $runner->setup(['node' => ['data' => ['slug' => 'bulkDeletePosts1']]]);

        $this->assertTrue($post->filterWasOn);
        $this->assertTrue($post->trashed);
        $this->assertFalse($filterAfterPost);
    }

    public function testDeleteRemovesTheIgnoreFilterWhenThePostThrows(): void
    {
        $hooks = new RecordingHooks();
        $post = new RecordingPost($hooks, true);
        $filterAfterPost = true;

        $processor = $this->makeEmpty(StepProcessorInterface::class, [
            'getSlugFromStep' => static fn (): string => 'bulkDeletePosts1',
            'executeSafelyWithErrorHandling' => static function (array $step, callable $callback, ...$args): void {
                try {
                    $callback($step, ...$args);
                } catch (\Throwable $throwable) {
                    unset($throwable);
                }
            },
            'setup' => function (array $step, callable $callback) use ($hooks, &$filterAfterPost): void {
                $callback(21, ['mode' => 'trash'], $step);
                $filterAfterPost = $hooks->hasFilter(HooksAbstract::FILTER_IGNORE_SAVE_POST_EVENT);
            },
        ]);

        $runner = new BulkDeletePostsRunner(
            $hooks,
            $processor,
            static fn (): RecordingPost => $post,
            $this->makeEmpty(LoggerInterface::class)
        );

        $runner->setup(['node' => ['data' => ['slug' => 'bulkDeletePosts1']]]);

        $this->assertFalse($filterAfterPost);
    }

    public function testStatusChangeRemovesTheIgnoreFilterBeforeTheNextStep(): void
    {
        $hooks = new RecordingHooks();
        $post = new RecordingPost($hooks);
        $filterAfterPost = true;

        $processor = $this->makeEmpty(StepProcessorInterface::class, [
            'getSlugFromStep' => static fn (): string => 'bulkChangePostStatus1',
            'executeSafelyWithErrorHandling' => static function (array $step, callable $callback, ...$args): void {
                try {
                    $callback($step, ...$args);
                } catch (\Throwable $throwable) {
                    unset($throwable);
                }
            },
            'setup' => function (array $step, callable $callback) use ($hooks, &$filterAfterPost): void {
                $callback(21, ['newStatus' => ['status' => 'draft']], $step);
                $filterAfterPost = $hooks->hasFilter(HooksAbstract::FILTER_IGNORE_SAVE_POST_EVENT);
            },
        ]);

        $runner = new BulkChangePostStatusRunner(
            $hooks,
            $processor,
            static fn (): RecordingPost => $post,
            $this->makeEmpty(LoggerInterface::class)
        );

        $runner->setup(['node' => ['data' => ['slug' => 'bulkChangePostStatus1']]]);

        $this->assertSame('draft', $post->status);
        $this->assertTrue($post->filterWasOn);
        $this->assertFalse($filterAfterPost);
    }
}

class RecordingHooks implements HookableInterface
{
    /**
     * @var array<int, array{0: string, 1: callable, 2: int}>
     */
    private array $filters = [];

    public function addFilter($filterName, $callback, $priority = 10, $acceptedArgs = 1)
    {
        unset($acceptedArgs);
        $this->filters[] = [(string) $filterName, $callback, (int) $priority];

        return true;
    }

    public function removeFilter($filterName, $callback, $priority = 10)
    {
        foreach ($this->filters as $index => $filter) {
            if ($filter[0] === $filterName && $filter[1] === $callback && $filter[2] === (int) $priority) {
                unset($this->filters[$index]);
            }
        }
    }

    public function hasFilter(string $filterName): bool
    {
        foreach ($this->filters as $filter) {
            if ($filter[0] === $filterName) {
                return true;
            }
        }

        return false;
    }

    public function applyFilters($filterName, $valueToBeFiltered, ...$args)
    {
        unset($filterName, $args);

        return $valueToBeFiltered;
    }

    public function addAction($actionName, $callback, $priority = 10, $acceptedArgs = 1)
    {
        unset($actionName, $callback, $priority, $acceptedArgs);

        return true;
    }

    public function doAction($actionName, ...$args)
    {
        unset($actionName, $args);
    }

    public static function registerActivationHook($pluginFile, $callback)
    {
        unset($pluginFile, $callback);
    }

    public static function registerDeactivationHook($pluginFile, $callback)
    {
        unset($pluginFile, $callback);
    }

    public function ksesRemoveFilters()
    {
    }

    public function removeAction($actionName, $callback, $priority = 10)
    {
        unset($actionName, $callback, $priority);
    }
}

class RecordingPost
{
    public bool $trashed = false;

    public bool $filterWasOn = false;

    public string $status = 'publish';

    public function __construct(
        private RecordingHooks $hooks,
        private bool $throwOnWrite = false
    ) {
    }

    public function getPostStatus(): string
    {
        return $this->status;
    }

    public function setPostStatus(string $status): void
    {
        $this->rememberFilter();
        $this->status = $status;
        $this->maybeThrow();
    }

    public function publish(): void
    {
        $this->rememberFilter();
        $this->status = 'publish';
        $this->maybeThrow();
    }

    public function trash(): void
    {
        $this->rememberFilter();
        $this->trashed = true;
        $this->maybeThrow();
    }

    public function delete(bool $force): void
    {
        unset($force);
        $this->rememberFilter();
        $this->maybeThrow();
    }

    private function rememberFilter(): void
    {
        $this->filterWasOn = $this->hooks->hasFilter(HooksAbstract::FILTER_IGNORE_SAVE_POST_EVENT);
    }

    private function maybeThrow(): void
    {
        if ($this->throwOnWrite) {
            throw new RuntimeException('post write failed');
        }
    }
}
