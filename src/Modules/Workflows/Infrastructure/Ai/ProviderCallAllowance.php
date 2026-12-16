<?php

/**
 * Atomic fixed-window budgets for language model provider calls.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Infrastructure\Ai;

use Closure;
use wpdb;

\defined('ABSPATH') || exit;

class ProviderCallAllowance
{
    public const WINDOW = 10 * MINUTE_IN_SECONDS;

    private const PREFIX = '_ppfuture_ai_calls_';

    private const GROUP = 'ppfuture_ai';

    /**
     * @param wpdb|null $db Defaults to the global connection.
     * @param Closure|null $clock Returns the current Unix time; for tests.
     * @param bool|null $objectCache Use the object cache; null uses it when it is persistent.
     * @since 4.13.0
     */
    public function __construct(
        private readonly ?wpdb $db = null,
        private readonly ?Closure $clock = null,
        private readonly ?bool $objectCache = null
    ) {
    }

    /**
     * Reserve one call in the current window. Each reservation is a single atomic increment that only succeeds
     * below the limit, so simultaneous requests cannot both take the last call. Any storage error denies the
     * call: without a working counter there is no limit.
     *
     * @since 4.13.0
     */
    public function reserve(string $key, int $limit): bool
    {
        if ($limit < 1) {
            return false;
        }
        $name = $this->name($key, $this->window());
        if ($this->objectCache ?? wp_using_ext_object_cache()) {
            // The window is ten minutes; PHPCS cannot infer the constant value.
            // phpcs:ignore WordPressVIPMinimum.Performance.LowExpiryCacheTime.CacheTimeUndetermined
            wp_cache_add($name, 0, self::GROUP, self::WINDOW);
            $count = wp_cache_incr($name, 1, self::GROUP);
            return is_int($count) && $count > 0 && $count <= $limit;
        }
        $db = $this->db();
        // A dedicated row per key and window; never autoloaded, and never read through the options cache.
        $inserted = $db->query($db->prepare(
            "INSERT IGNORE INTO {$db->options} (option_name, option_value, autoload) VALUES (%s, '0', 'off')",
            $name
        ));
        if ($inserted === false) {
            return false;
        }
        if ($inserted === 1) {
            // The first call of a window removes this key's earlier windows.
            $db->query($db->prepare(
                "DELETE FROM {$db->options} WHERE option_name LIKE %s AND option_name <> %s",
                $db->esc_like($this->name($key, null)) . '%',
                $name
            ));
        }
        $updated = $db->query($db->prepare(
            "UPDATE {$db->options} SET option_value = CAST(option_value AS UNSIGNED) + 1
                WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d",
            $name,
            $limit
        ));
        return $updated === 1;
    }

    /**
     * Calls reserved in the current window.
     *
     * @since 4.13.0
     */
    public function count(string $key): int
    {
        $name = $this->name($key, $this->window());
        if ($this->objectCache ?? wp_using_ext_object_cache()) {
            return (int) wp_cache_get($name, self::GROUP);
        }
        $db = $this->db();
        return (int) $db->get_var($db->prepare(
            "SELECT option_value FROM {$db->options} WHERE option_name = %s",
            $name
        ));
    }

    /** @since 4.13.0 */
    private function window(): int
    {
        return intdiv($this->clock !== null ? (int) ($this->clock)() : time(), self::WINDOW);
    }

    /** @since 4.13.0 */
    private function name(string $key, ?int $window): string
    {
        return self::PREFIX . $key . '_' . ($window === null ? '' : (string) $window);
    }

    /** @since 4.13.0 */
    private function db(): wpdb
    {
        global $wpdb;
        return $this->db ?? $wpdb;
    }
}
