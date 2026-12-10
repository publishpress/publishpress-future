<?php

/**
 * Matches PublishPress Cart trigger field filters.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits;

use PublishPress\Future\Framework\WordPress\Models\CurrentUserModel;
use PublishPress\Future\Framework\WordPress\Models\UserModel;

\defined('ABSPATH') || exit;

/**
 * Expects the using class to define logger, step, and stepSlug.
 *
 * Each filter passes when its setting is empty. Values inside one filter are OR-ed.
 * The runner AND-s the filters by calling each one in turn.
 *
 * @since 4.13.0
 */
trait ValidatesCartTriggerFieldFilters
{
    /**
     * @return mixed
     */
    private function getCartTriggerFilterSetting(string $name)
    {
        return $this->step['node']['data']['settings'][$name] ?? null;
    }

    /**
     * @since 4.13.0
     */
    private function passesCartCustomerFilter(int $postId, ?object $cartEntity = null): bool
    {
        $filter = $this->getCartTriggerFilterSetting('customerFilter');
        $mode = $filter['mode'] ?? 'any';
        if ($mode === 'any') {
            return true;
        }

        // Before a coupon has an order, identify the shopper from the authenticated session.
        // The checkout object can derive user_account from an email supplied by a guest.
        $customerId = $postId > 0
            ? $this->resolveCartCustomerUserId($postId, $cartEntity)
            : (new CurrentUserModel())->getId();

        $matches = match ($mode) {
            'guest' => $customerId <= 0,
            'user' => in_array($customerId, $this->normalizeCartFilterIntegerList($filter['userIds'] ?? []), true),
            'role' => $this->cartCustomerMatchesRoles($customerId, $filter['roles'] ?? []),
            default => false,
        };

        if (! $matches) {
            $this->logger->debugWithArgs('Trigger skipped: Customer filter did not match for step %s.', $this->stepSlug);
        }

        return $matches;
    }

    /**
     * @since 4.13.0
     */
    private function cartCustomerMatchesRoles(int $customerId, mixed $selectedRoles): bool
    {
        if ($customerId <= 0 || ! is_array($selectedRoles)) {
            return false;
        }

        $selectedRoles = array_filter($selectedRoles, 'is_string');
        if ($selectedRoles === []) {
            return false;
        }

        $customer = (new UserModel($customerId))->getUserInstance();

        return $customer instanceof \WP_User && array_intersect($selectedRoles, $customer->roles) !== [];
    }

    /**
     * @param mixed $value
     *
     * @return int[]
     */
    private function normalizeCartFilterIntegerList($value): array
    {
        if (is_string($value)) {
            $value = preg_split('/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY);
        }

        if (! is_array($value)) {
            return [];
        }

        $ids = [];
        foreach ($value as $item) {
            if (is_int($item) || (is_string($item) && ctype_digit(trim($item)))) {
                $id = (int) $item;
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        }

        return array_values($ids);
    }

    /**
     * Accepts an array of strings or a string of values split by line breaks, spaces, or commas.
     *
     * Workflow saves pass text settings through sanitize_text_field(), which turns line breaks into spaces.
     *
     * @param mixed $value
     *
     * @return string[] Lowercase, trimmed, unique values.
     */
    private function normalizeCartFilterStringList($value): array
    {
        if (is_string($value)) {
            $value = preg_split('/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY);
        }

        if (! is_array($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $item) {
            if (! is_scalar($item)) {
                continue;
            }

            $item = strtolower(trim((string) $item));
            if ($item !== '') {
                $items[$item] = $item;
            }
        }

        return array_values($items);
    }

    /**
     * @param \Closure $resolveProductIds Returns the event product IDs. Only called when the filter is set.
     */
    private function passesCartProductFilter(\Closure $resolveProductIds, int $entityId): bool
    {
        $allowed = $this->normalizeCartFilterIntegerList($this->getCartTriggerFilterSetting('productIds'));
        if ($allowed === []) {
            return true;
        }

        $eventIds = $this->normalizeCartFilterIntegerList($resolveProductIds());
        if ($eventIds === []) {
            $this->logger->debugWithArgs(
                'Trigger skipped: Product filter is set but no Cart product IDs were found for step %s and #%d.',
                $this->stepSlug,
                $entityId
            );

            return false;
        }

        if (array_intersect($allowed, $eventIds) !== []) {
            return true;
        }

        $this->logger->debugWithArgs(
            'Trigger skipped: Cart products do not match the product filter for step %s and #%d.',
            $this->stepSlug,
            $entityId
        );

        return false;
    }

    /**
     * @param array<int, array<string, mixed>> $products Rows from resolveCartOrderProducts().
     *
     * @return int[]
     */
    private function extractCartProductIds(array $products): array
    {
        $ids = [];
        foreach ($products as $product) {
            if (is_array($product) && isset($product['productId'])) {
                $ids[] = (int) $product['productId'];
            }
        }

        return $this->normalizeCartFilterIntegerList($ids);
    }

    private function passesCartCouponCodeFilter(string $couponCode): bool
    {
        $allowed = $this->normalizeCartFilterStringList($this->getCartTriggerFilterSetting('couponCodes'));
        if ($allowed === []) {
            return true;
        }

        if (in_array(strtolower(trim($couponCode)), $allowed, true)) {
            return true;
        }

        $this->logger->debugWithArgs(
            'Trigger skipped: Coupon %s does not match the coupon code filter for step %s.',
            $couponCode,
            $this->stepSlug
        );

        return false;
    }

    private function passesCartStatusFilter(string $settingName, string $status, int $entityId): bool
    {
        $allowed = $this->normalizeCartFilterStringList($this->getCartTriggerFilterSetting($settingName));
        if ($allowed === []) {
            return true;
        }

        if ($status !== '' && in_array(strtolower(trim($status)), $allowed, true)) {
            return true;
        }

        $this->logger->debugWithArgs(
            'Trigger skipped: Status "%s" does not match filter %s for step %s and #%d.',
            $status,
            $settingName,
            $this->stepSlug,
            $entityId
        );

        return false;
    }

    private function isCartRestrictToOrderEnabled(): bool
    {
        return (bool) $this->getCartTriggerFilterSetting('restrictToOrder');
    }

    /**
     * Returns a real Unix timestamp. get_post_time('U') without $gmt adds the site's UTC offset.
     */
    private function resolveCartTriggerEventTimestampFromPost(\WP_Post $post): int
    {
        $timestamp = get_post_time('U', true, $post, false);

        return is_numeric($timestamp) ? (int) $timestamp : 0;
    }

    private function resolveCartCouponTriggerEventTimestamp(int $orderId, ?\WP_Post $orderPost): int
    {
        if ($orderId > 0 && $orderPost instanceof \WP_Post) {
            return $this->resolveCartTriggerEventTimestampFromPost($orderPost);
        }

        return time();
    }

    /**
     * @return int|null Unix timestamp, or null when the value is missing or invalid.
     */
    private function parseCartTriggerIsoDateBound(string $isoDate): ?int
    {
        $isoDate = trim($isoDate);
        if ($isoDate === '') {
            return null;
        }

        $timestamp = strtotime($isoDate);

        return $timestamp === false ? null : (int) $timestamp;
    }

    private function isCartEventDateRangeFilterActive(): bool
    {
        $range = $this->getCartTriggerFilterSetting('eventDateRange');
        if (! is_array($range)) {
            return false;
        }

        $start = isset($range['start']) ? trim((string) $range['start']) : '';
        $end = isset($range['end']) ? trim((string) $range['end']) : '';

        return $start !== '' || $end !== '';
    }

    private function passesCartEventDateRangeFilter(int $eventTimestamp, int $entityId): bool
    {
        if (! $this->isCartEventDateRangeFilterActive()) {
            return true;
        }

        $range = $this->getCartTriggerFilterSetting('eventDateRange');
        $startRaw = isset($range['start']) ? trim((string) $range['start']) : '';
        $endRaw = isset($range['end']) ? trim((string) $range['end']) : '';

        if (
            ! $this->passesCartEventDateBound($startRaw, 'start', $eventTimestamp, $entityId)
            || ! $this->passesCartEventDateBound($endRaw, 'end', $eventTimestamp, $entityId)
        ) {
            return false;
        }

        $this->logger->debugWithArgs(
            'Event date %s is within the event date range (%s to %s) for step %s and #%d. Current date: %s.',
            $this->formatCartTriggerDebugDate($eventTimestamp),
            $this->describeCartEventDateBound($startRaw),
            $this->describeCartEventDateBound($endRaw),
            $this->stepSlug,
            $entityId,
            $this->formatCartTriggerDebugDate(time())
        );

        return true;
    }

    /**
     * A bound saved as "YYYY-MM-DD" has no time: it is compared by calendar date in the
     * site timezone, so the time of the event does not matter. A bound with a time
     * (ISO 8601) is compared to the exact moment of the event.
     *
     * @since 4.13.0
     */
    private function isCartTriggerDateOnlyBound(string $bound): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $bound);
    }

    /**
     * @param string $side "start" or "end".
     *
     * @since 4.13.0
     */
    private function passesCartEventDateBound(string $bound, string $side, int $eventTimestamp, int $entityId): bool
    {
        if ($bound === '') {
            return true;
        }

        $isStart = $side === 'start';

        if ($this->isCartTriggerDateOnlyBound($bound)) {
            [$year, $month, $day] = array_map('intval', explode('-', $bound));
            $isValid = checkdate($month, $day, $year);
            $eventValue = (string) wp_date('Y-m-d', $eventTimestamp);
            $boundValue = $bound;
        } else {
            $boundTimestamp = $this->parseCartTriggerIsoDateBound($bound);
            $isValid = $boundTimestamp !== null;
            $eventValue = $eventTimestamp;
            $boundValue = $boundTimestamp;
        }

        if (! $isValid) {
            $this->logger->debugWithArgs(
                'Trigger skipped: Event date range %s "%s" is invalid for step %s and #%d. Current date: %s.',
                $side,
                $bound,
                $this->stepSlug,
                $entityId,
                $this->formatCartTriggerDebugDate(time())
            );

            return false;
        }

        // Date-only values are "Y-m-d" strings, which compare correctly as strings.
        $passes = $isStart ? $eventValue >= $boundValue : $eventValue <= $boundValue;

        if (! $passes) {
            $this->logger->debugWithArgs(
                'Trigger skipped: Event date %s is %s the %s of the event date range (%s) for step %s and #%d. Current date: %s.',
                $this->formatCartTriggerDebugDate($eventTimestamp),
                $isStart ? 'before' : 'after',
                $side,
                $this->describeCartEventDateBound($bound),
                $this->stepSlug,
                $entityId,
                $this->formatCartTriggerDebugDate(time())
            );
        }

        return $passes;
    }

    /**
     * @since 4.13.0
     */
    private function describeCartEventDateBound(string $bound): string
    {
        if ($bound === '') {
            return 'any';
        }

        if ($this->isCartTriggerDateOnlyBound($bound)) {
            return $bound . ', date only';
        }

        $timestamp = $this->parseCartTriggerIsoDateBound($bound);

        return $timestamp === null ? $bound : $this->formatCartTriggerDebugDate($timestamp);
    }

    /**
     * Formats a timestamp for debug messages in the site timezone, with the offset.
     *
     * @since 4.13.0
     */
    private function formatCartTriggerDebugDate(int $timestamp): string
    {
        $date = wp_date('Y-m-d H:i:s P', $timestamp);

        return is_string($date) ? $date : (string) $timestamp;
    }
}
