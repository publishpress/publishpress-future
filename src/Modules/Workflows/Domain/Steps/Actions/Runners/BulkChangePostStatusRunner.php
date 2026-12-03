<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\BulkChangePostStatus;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;

\defined('ABSPATH') || exit;

class BulkChangePostStatusRunner implements StepRunnerInterface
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
     * @var \Closure
     */
    private $expirablePostModelFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(
        HookableInterface $hooks,
        StepProcessorInterface $stepProcessor,
        \Closure $expirablePostModelFactory,
        LoggerInterface $logger
    ) {
        $this->hooks = $hooks;
        $this->stepProcessor = $stepProcessor;
        $this->expirablePostModelFactory = $expirablePostModelFactory;
        $this->logger = $logger;
    }

    public static function getNodeTypeName(): string
    {
        return BulkChangePostStatus::getNodeTypeName();
    }

    public function setup(array $step): void
    {
        $this->stepProcessor->setup($step, [$this, 'setupCallback']);
    }

    public function setupCallback(int $postId, array $nodeSettings, array $step)
    {
        $this->stepProcessor->executeSafelyWithErrorHandling(
            $step,
            function ($step, $postId, $nodeSettings) {
                $this->hooks->addFilter(HooksAbstract::FILTER_IGNORE_SAVE_POST_EVENT, '__return_true', 10);

                try {
                    $this->changePostStatus($postId, $nodeSettings, $step);
                } finally {
                    $this->hooks->removeFilter(HooksAbstract::FILTER_IGNORE_SAVE_POST_EVENT, '__return_true', 10);
                }
            },
            $postId,
            $nodeSettings
        );
    }

    /**
     * @param array<string, mixed> $nodeSettings
     * @param array<string, mixed> $step
     */
    private function changePostStatus(int $postId, array $nodeSettings, array $step): void
    {
        $nodeSlug = $this->stepProcessor->getSlugFromStep($step);

        $newStatus = $nodeSettings['newStatus']['status'] ?? '';
        if ($newStatus === '') {
            $this->logger->debugWithArgs('No status selected, skipping | Slug: %1$s', $nodeSlug);
            return;
        }

        $postModel = call_user_func($this->expirablePostModelFactory, $postId);

        $oldStatus = $postModel->getPostStatus();

        if ($oldStatus === $newStatus) {
            $this->logger->debugWithArgs(
                'Post status is the same, skipping | Post ID: %1$s | Slug: %2$s',
                $postId,
                $nodeSlug
            );
            return;
        }

        if ('publish' === $newStatus) {
            $postModel->publish();
            $this->logger->debugWithArgs('Post published | Post ID: %1$s | Slug: %2$s', $postId, $nodeSlug);
            return;
        }

        $postModel->setPostStatus($newStatus);
        $this->logger->debugWithArgs(
            'Post status changed from %1$s to %2$s | Post ID: %3$s | Slug: %4$s',
            $oldStatus,
            $newStatus,
            $postId,
            $nodeSlug
        );
    }
}
