<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\ArrayResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\IntegerResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\PostResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\StringResolver;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners\AuthorsResolverTrait;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostAuthorsChanged;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\TriggerRunnerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowExecutionSafeguardInterface;

\defined('ABSPATH') || exit;

class OnPostAuthorsChangedRunner implements TriggerRunnerInterface
{
    /**
     * @var HookableInterface
     */
    private $hooks;

    /**
     * @var StepProcessorInterface
     */
    private $stepProcessor;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var \Closure
     */
    private $expirablePostModelFactory;

    /**
     * @var WorkflowExecutionSafeguardInterface
     */
    private $executionSafeguard;

    /**
     * @var ExecutionContextInterface
     */
    private $executionContext;

    /**
     * @var array
     */
    private $step;

    /**
     * @var string
     */
    private $stepSlug;

    /**
     * @var int
     */
    private $workflowId;

    /**
     * Post IDs that gained an author term during the current set_object_terms call.
     *
     * @var array<int, true>
     */
    private $postsWithNewAuthorRelationships = [];

    public function __construct(
        HookableInterface $hooks,
        StepProcessorInterface $stepProcessor,
        LoggerInterface $logger,
        \Closure $expirablePostModelFactory,
        WorkflowExecutionSafeguardInterface $executionSafeguard,
        ExecutionContextInterface $executionContext
    ) {
        $this->hooks = $hooks;
        $this->stepProcessor = $stepProcessor;
        $this->logger = $logger;
        $this->expirablePostModelFactory = $expirablePostModelFactory;
        $this->executionSafeguard = $executionSafeguard;
        $this->executionContext = $executionContext;
    }

    public static function getNodeTypeName(): string
    {
        return OnPostAuthorsChanged::getNodeTypeName();
    }

    public function setup(int $workflowId, array $step): void
    {
        $this->step = $step;
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($this->step);
        $this->workflowId = $workflowId;

        $this->hooks->addAction(
            'added_term_relationship',
            [$this, 'recordAddedAuthorRelationship'],
            10,
            3
        );

        $this->hooks->addAction(
            HooksAbstract::ACTION_SET_OBJECT_TERMS,
            [$this, 'onAuthorsSavedCallback'],
            20,
            6
        );
    }

    /**
     * @param int|string $objectId
     * @param int|string $ttId
     * @param string $taxonomy
     */
    public function recordAddedAuthorRelationship($objectId, $ttId, $taxonomy): void
    {
        if ($taxonomy !== 'author') {
            return;
        }

        $this->postsWithNewAuthorRelationships[(int) $objectId] = true;
    }

    public function onAuthorsSavedCallback($objectId, $terms, $ttIds, $taxonomy, $append, $oldTtIds): void
    {
        if ($taxonomy !== 'author') {
            return;
        }

        $postIdForChange = (int) $objectId;
        $addedRelationship = ! empty($this->postsWithNewAuthorRelationships[$postIdForChange]);
        unset($this->postsWithNewAuthorRelationships[$postIdForChange]);

        if ($append) {
            if (! $addedRelationship) {
                return;
            }
        } else {
            $newIds = $this->normalizeTermTaxonomyIds($ttIds);
            $oldIds = $this->normalizeTermTaxonomyIds($oldTtIds);
            if ($newIds === $oldIds) {
                return;
            }
        }

        $postId = (int) $objectId;

        $post = get_post($postId);
        if (! ($post instanceof \WP_Post)) {
            return;
        }

        $names = [];
        $emails = [];
        foreach (AuthorsResolverTrait::readAssignedAuthors($postId) as $author) {
            if (! empty($author->display_name)) {
                $names[] = $author->display_name;
            }
            $email = isset($author->user_email) ? (string) $author->user_email : '';
            if ($email !== '') {
                $emails[] = $email;
            }
        }

        $this->executionContext->setVariable($this->stepSlug, [
            'post' => new PostResolver($post, $this->hooks, '', $this->expirablePostModelFactory),
            'postId' => new IntegerResolver($postId),
            'authors' => new ArrayResolver($names),
            'authorEmails' => new StringResolver(implode(', ', $emails)),
        ]);

        $this->executionContext->setVariable('global.trigger.postId', $postId);

        if ($this->shouldAbortExecution($postId)) {
            $this->logger->debugWithArgs(
                'Trigger skipped: Execution should be aborted for step "%s" and post #%d.',
                $this->stepSlug,
                $postId
            );

            return;
        }

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $this->step,
            [$this, 'processTriggerExecution'],
            $postId
        );
    }

    private function shouldAbortExecution(int $postId): bool
    {
        $uniqueId = $this->executionSafeguard->generateUniqueExecutionIdentifier([
            $this->workflowId,
            $this->step['node']['id'],
            $postId,
        ]);

        if ($this->executionSafeguard->preventDuplicateExecution($uniqueId)) {
            $this->logger->debugWithArgs(
                'Duplicate execution detected for step "%s" and post #%d.',
                $this->stepSlug,
                $postId
            );

            return true;
        }

        return false;
    }

    /**
     * @param mixed $ids
     * @return int[]
     */
    private function normalizeTermTaxonomyIds($ids): array
    {
        $normalized = array_map('intval', (array) $ids);
        $normalized = array_values(array_unique($normalized));
        sort($normalized);

        return $normalized;
    }

    public function processTriggerExecution($step, $postId)
    {
        $this->stepProcessor->triggerCallbackIsRunning();

        $this->logger->debugWithArgs('Trigger executed: %s for post #%d.', $this->stepSlug, $postId);

        $this->hooks->doAction(
            HooksAbstract::ACTION_WORKFLOW_TRIGGER_EXECUTED,
            $this->workflowId,
            $this->step
        );

        $this->stepProcessor->runNextSteps($this->step);
    }
}
