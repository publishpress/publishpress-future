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
}
