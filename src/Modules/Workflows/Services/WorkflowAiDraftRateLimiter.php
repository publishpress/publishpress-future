<?php

namespace PublishPress\Future\Modules\Workflows\Services;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Modules\Workflows\HooksAbstract;

\defined('ABSPATH') || exit;

class WorkflowAiDraftRateLimiter
{
    private const TRANSIENT_PREFIX = 'ppfuture_ai_draft_';

    private const DEFAULT_MAX_ATTEMPTS = 20;

    private const DEFAULT_WINDOW_SECONDS = 600;

    private ?HookableInterface $hooks;

    public function __construct(?HookableInterface $hooks = null)
    {
        $this->hooks = $hooks;
    }

    /**
     * Record an attempt and report whether the user is rate limited.
     *
     * @since 4.13.0
     */
    public function isLimited(): bool
    {
        if ($this->hooks !== null && WorkflowAiDraftDebug::isWorkflowAiDebugEnabled($this->hooks)) {
            return false;
        }

        $userId = get_current_user_id();

        if ($userId < 1) {
            return true;
        }

        $config = $this->getRateLimitConfig();

        $key = self::TRANSIENT_PREFIX . $userId;
        $count = (int) get_transient($key);

        if ($count >= $config['max_attempts']) {
            return true;
        }

        set_transient($key, $count + 1, $config['window_seconds']);

        return false;
    }

    /**
     * @return array{max_attempts: int, window_seconds: int}
     */
    private function getRateLimitConfig(): array
    {
        $config = [
            'max_attempts' => self::DEFAULT_MAX_ATTEMPTS,
            'window_seconds' => self::DEFAULT_WINDOW_SECONDS,
        ];

        if ($this->hooks === null) {
            return $config;
        }

        $filtered = $this->hooks->applyFilters(HooksAbstract::FILTER_WORKFLOW_AI_DRAFT_RATE_LIMIT, $config);

        if (! is_array($filtered)) {
            return $config;
        }

        if (isset($filtered['max_attempts'])) {
            $config['max_attempts'] = max(1, (int) $filtered['max_attempts']);
        }

        if (isset($filtered['window_seconds'])) {
            $config['window_seconds'] = max(60, (int) $filtered['window_seconds']);
        }

        return $config;
    }
}