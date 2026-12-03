<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

\defined('ABSPATH') || exit;

/**
 * Shared helper for WooCommerce action runners: reads an `expression` field from
 * the node settings and resolves any {{...}} variables through the execution
 * context. Requires the using class to expose an $executionContext property.
 */
trait WooExpressionResolverTrait
{
    private function resolveExpressionField(array $nodeSettings, string $fieldName): string
    {
        $value = $nodeSettings[$fieldName] ?? '';

        if (is_array($value)) {
            $value = $value['expression'] ?? '';
        }

        return trim($this->executionContext->resolveExpressionsInText((string)$value));
    }

    /**
     * Read a `select` field value, tolerating scalar or array-shaped storage.
     */
    private function resolveSelectField(array $nodeSettings, string $fieldName, string $default = ''): string
    {
        $value = $nodeSettings[$fieldName] ?? $default;

        if (is_array($value)) {
            $value = $value['value'] ?? $default;
        }

        return is_string($value) ? trim($value) : $default;
    }

    /**
     * Resolve a product reference (numeric ID or SKU) to a product ID.
     *
     * An all-digit reference is a product ID only when that product exists and
     * no different product uses the reference as a SKU. Numeric SKUs are valid.
     */
    private function resolveProductId(string $reference): int
    {
        if ($reference === '') {
            return 0;
        }

        $skuId = 0;
        if (function_exists('wc_get_product_id_by_sku')) {
            $skuId = (int) wc_get_product_id_by_sku($reference);
        }

        if (ctype_digit($reference) && function_exists('wc_get_product')) {
            $product = wc_get_product((int) $reference);
            if ($product && ($skuId === 0 || $skuId === (int) $product->get_id())) {
                return (int) $reference;
            }
        }

        return $skuId;
    }

    /**
     * A non-empty coupon expiry must be a real Y-m-d date.
     *
     * WooCommerce stores the string as a site-local date. A timestamp shifts
     * the calendar day on a site that is not UTC.
     */
    private function normalizeCouponExpiryDate(string $expiryDate): ?string
    {
        if ($expiryDate === '') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $expiryDate);
        if ($date === false || $date->format('Y-m-d') !== $expiryDate) {
            return null;
        }

        return $expiryDate;
    }
}
