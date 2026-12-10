<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

\defined('ABSPATH') || exit;

/**
 * Shared helper for PublishPress Cart action runners: reads an `expression`
 * field and resolves {{...}} variables through the execution context.
 * Requires the using class to expose an $executionContext property.
 */
trait PpCartResolverTrait
{
    private function resolveExpressionField(array $nodeSettings, string $fieldName): string
    {
        $value = $nodeSettings[$fieldName] ?? '';

        if (is_array($value)) {
            $value = $value['expression'] ?? '';
        }

        return trim($this->executionContext->resolveExpressionsInText((string)$value));
    }

    private function isCartOrderPostType(int $postId): bool
    {
        $postType = get_post_type($postId);

        if (function_exists('ppcart_is_order_post_type')) {
            return ppcart_is_order_post_type($postType);
        }

        return $postType === 'ppcart_order';
    }

    private function isCartSubscriptionPostType(int $postId): bool
    {
        $postType = get_post_type($postId);

        if (function_exists('ppcart_is_subscription_post_type')) {
            return ppcart_is_subscription_post_type($postType);
        }

        return $postType === 'ppcart_subscription';
    }
}
