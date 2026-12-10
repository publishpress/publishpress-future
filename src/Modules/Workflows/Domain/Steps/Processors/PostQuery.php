<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Processors;

use PublishPress\Future\Framework\WordPress\Facade\HooksFacade;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use WP_Query;

\defined('ABSPATH') || exit;

/**
 * Step processor for self-contained bulk post actions.
 *
 * Reads the node postQuery field, resolves matching post IDs, and invokes the
 * runner callback once per post. Downstream steps still run when the query
 * matches nothing.
 *
 * @since 4.12.0
 */
class PostQuery implements StepProcessorInterface
{
    public const LOG_PREFIX = '[WorkflowStepsProcessorsPostQuery:%d]: ';

    /**
     * @var HooksFacade
     */
    private $hooks;

    /**
     * @var StepProcessorInterface
     */
    private $generalProcessor;

    /**
     * @var ExecutionContextInterface
     */
    private $executionContext;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var int
     */
    private $workflowId;

    public function __construct(
        HooksFacade $hooks,
        StepProcessorInterface $generalProcessor,
        LoggerInterface $logger,
        ExecutionContextInterface $executionContext
    ) {
        $this->hooks = $hooks;
        $this->generalProcessor = $generalProcessor;
        $this->executionContext = $executionContext;
        $this->logger = $logger;
        $this->workflowId = $executionContext->getVariable('global.workflow.id');
    }

    private function getLogPrefix(): string
    {
        return sprintf(self::LOG_PREFIX, $this->workflowId);
    }

    public function setup(array $step, callable $setupCallback): void
    {
        $node = $this->getNodeFromStep($step);
        $nodeSettings = $this->getNodeSettings($node);

        $postIds = $this->resolvePostIds($nodeSettings, $step);

        foreach ($postIds as $postId) {
            $this->logger->debugWithArgs(
                $this->getLogPrefix() . 'Processing post %s on step %s',
                $postId,
                $step['node']['data']['slug']
            );

            call_user_func($setupCallback, $postId, $nodeSettings, $step);
        }

        $this->runNextSteps($step);
    }

    /**
     * @param array<string, mixed> $step
     * @return int[]
     */
    private function resolvePostIds(array $nodeSettings, array $step): array
    {
        $slug = $step['node']['data']['slug'] ?? '';
        $query = isset($nodeSettings['postQuery']) && is_array($nodeSettings['postQuery'])
            ? $nodeSettings['postQuery']
            : [];

        foreach (['postId', 'postAuthor', 'postTerms'] as $key) {
            if (! isset($query[$key]) || ! is_array($query[$key])) {
                continue;
            }

            $query[$key] = $this->resolveList($query[$key]);
        }

        $maxPosts = (int) $this->hooks->applyFilters(
            BulkPostQueryArgs::FILTER_MAX_POSTS,
            BulkPostQueryArgs::DEFAULT_MAX_POSTS
        );
        $built = BulkPostQueryArgs::build($query, $maxPosts, array_values(get_post_stati()));

        if ($built === null) {
            $this->logger->debugWithArgs(
                $this->getLogPrefix() . 'Step %s has an incomplete post query, skipping',
                $slug
            );

            return [];
        }

        $wpQuery = new WP_Query($built['args']);
        $postIds = [];

        foreach ($wpQuery->posts as $postId) {
            $postIds[] = (int) $postId;
        }

        if ($postIds === []) {
            $this->logger->debugWithArgs(
                $this->getLogPrefix() . 'Step %s didn\'t match any posts, skipping',
                $slug
            );

            return [];
        }

        if (count($postIds) === $built['maxPosts']) {
            $this->logger->debugWithArgs(
                $this->getLogPrefix() . 'Step %s hit the post ceiling of %d. Later posts were not included',
                $slug,
                $built['maxPosts']
            );
        }

        return $postIds;
    }

    /**
     * @param array<int, mixed> $values
     * @return array<int, mixed>
     */
    private function resolveList(array $values): array
    {
        $resolved = [];

        foreach ($values as $value) {
            if (! is_scalar($value)) {
                $resolved[] = '';
                continue;
            }

            $resolved[] = $this->executionContext->resolveExpressionsInText((string) $value);
        }

        return $resolved;
    }

    public function runNextSteps(array $step, string $branch = 'output'): void
    {
        $this->generalProcessor->runNextSteps($step, $branch);
    }

    public function getNextSteps(array $step, string $branch = 'output'): array
    {
        return $this->generalProcessor->getNextSteps($step, $branch);
    }

    public function getNodeFromStep(array $step)
    {
        return $this->generalProcessor->getNodeFromStep($step);
    }

    public function getSlugFromStep(array $step)
    {
        return $this->generalProcessor->getSlugFromStep($step);
    }

    public function getNodeSettings(array $node)
    {
        return $this->generalProcessor->getNodeSettings($node);
    }

    /**
     * @deprecated 4.10.0 Use the logger instead
     */
    public function logError(string $message, int $workflowId, array $step)
    {
        $this->logger->errorWithArgs($message);
    }

    public function triggerCallbackIsRunning(): void
    {
        $this->generalProcessor->triggerCallbackIsRunning();
    }

    /**
     * @deprecated 4.10.0 Use the logger instead
     */
    public function prepareLogMessage(string $message, ...$args): string
    {
        return $this->generalProcessor->prepareLogMessage($message, ...$args);
    }

    public function executeSafelyWithErrorHandling(array $step, callable $callback, ...$args): void
    {
        $this->generalProcessor->executeSafelyWithErrorHandling($step, $callback, ...$args);
    }
}
