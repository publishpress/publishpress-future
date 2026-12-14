<?php

/**
 * Validates trigger post-query settings against a WordPress post.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits;

\defined('ABSPATH') || exit;

/**
 * Expects the using class to define postQueryValidator, logger, step, stepSlug, and stepProcessor.
 */
trait ValidatesTriggerPostQuery
{
    private function passesPostQueryFilter(\WP_Post $post): bool
    {
        $postId = (int) $post->ID;

        $postQueryArgs = [
            'post' => $post,
            'node' => $this->stepProcessor->getNodeFromStep($this->step),
        ];

        if ($this->postQueryValidator->validate($postQueryArgs)) {
            return true;
        }

        $this->logger->debugWithArgs(
            'Trigger skipped: Post query conditions not met for step %s and post #%d.',
            $this->stepSlug,
            $postId
        );

        return false;
    }
}
