<?php

/**
 * Matches PublishPress Cart trigger field filters (products, coupon codes, statuses).
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\Traits;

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

    private function resolveCartTriggerEventTimestampFromPost(\WP_Post $post): int
    {
        $timestamp = get_post_time('U', false, $post, false);

        return is_numeric($timestamp) ? (int) $timestamp : 0;
    }

    private function resolveCartCouponTriggerEventTimestamp(int $orderId, ?\WP_Post $orderPost): int
    {
        if ($orderId > 0 && $orderPost instanceof \WP_Post) {
            return $this->resolveCartTriggerEventTimestampFromPost($orderPost);
        }

        $timestamp = mysql2date('U', current_time('mysql'), false);

        return is_numeric($timestamp) ? (int) $timestamp : 0;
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
        if (! is_array($range)) {
            return true;
        }

        $startRaw = isset($range['start']) ? trim((string) $range['start']) : '';
        $endRaw = isset($range['end']) ? trim((string) $range['end']) : '';

        if ($startRaw === '' && $endRaw === '') {
            return true;
        }

        if ($startRaw !== '') {
            $startTimestamp = $this->parseCartTriggerIsoDateBound($startRaw);
            if ($startTimestamp === null) {
                $this->logger->debugWithArgs(
                    'Trigger skipped: Event date range start is invalid for step %s and #%d.',
                    $this->stepSlug,
                    $entityId
                );

                return false;
            }

            if ($eventTimestamp < $startTimestamp) {
                $this->logger->debugWithArgs(
                    'Trigger skipped: Event date is before the start of the event date range for step %s and #%d.',
                    $this->stepSlug,
                    $entityId
                );

                return false;
            }
        }

        if ($endRaw !== '') {
            $endTimestamp = $this->parseCartTriggerIsoDateBound($endRaw);
            if ($endTimestamp === null) {
                $this->logger->debugWithArgs(
                    'Trigger skipped: Event date range end is invalid for step %s and #%d.',
                    $this->stepSlug,
                    $entityId
                );

                return false;
            }

            if ($eventTimestamp > $endTimestamp) {
                $this->logger->debugWithArgs(
                    'Trigger skipped: Event date is after the end of the event date range for step %s and #%d.',
                    $this->stepSlug,
                    $entityId
                );

                return false;
            }
        }

        return true;
    }
}
