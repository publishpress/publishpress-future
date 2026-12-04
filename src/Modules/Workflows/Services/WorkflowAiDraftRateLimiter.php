<?php

namespace PublishPress\Future\Modules\Workflows\Services;

\defined('ABSPATH') || exit;

class WorkflowAiDraftRateLimiter
{
    private const TRANSIENT_PREFIX = 'ppfuture_ai_draft_';

    private const MAX_ATTEMPTS = 8;

    private const WINDOW_SECONDS = 600;

    /**
     * Record an attempt and report whether the user is rate limited.
     *
     * @since 4.13.0
     */
    public function isLimited(): bool
    {
        $userId = get_current_user_id();

        if ($userId < 1) {
            return true;
        }

        $key = self::TRANSIENT_PREFIX . $userId;
        $count = (int) get_transient($key);

        if ($count >= self::MAX_ATTEMPTS) {
            return true;
        }

        set_transient($key, $count + 1, self::WINDOW_SECONDS);

        return false;
    }
}
