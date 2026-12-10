<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Processors;

use PublishPress\Future\Modules\Workflows\Module;

\defined('ABSPATH') || exit;

/**
 * Builds the WP_Query arguments for a bulk post action.
 *
 * Every stored filter is required together. An empty or invalid filter aborts
 * the query so a destructive step cannot widen itself.
 *
 * @since 4.12.0
 */
final class BulkPostQueryArgs
{
    public const FILTER_MAX_POSTS = 'publishpressfuture_bulk_action_max_posts';

    public const DEFAULT_MAX_POSTS = 1000;

    /**
     * @param array<string, mixed> $query
     * @param string[] $registeredStatuses Statuses returned by get_post_stati().
     * @return array{args: array<string, mixed>, maxPosts: int}|null
     */
    public static function build(array $query, int $maxPosts, array $registeredStatuses): ?array
    {
        if ($maxPosts < 1) {
            $maxPosts = 1;
        }

        $postTypes = self::postTypes($query);
        $postStatuses = self::postStatuses($query, $registeredStatuses);

        if ($postTypes === null || $postTypes === [] || $postStatuses === null || $postStatuses === []) {
            return null;
        }

        $postIds = self::idList($query['postId'] ?? null);
        $authors = self::idList($query['postAuthor'] ?? null);
        $taxQuery = self::taxQuery($query['postTerms'] ?? null);

        if ($postIds === null || $authors === null || $taxQuery === null) {
            return null;
        }

        $args = [
            'post_type' => $postTypes,
            'post_status' => $postStatuses,
            'posts_per_page' => $maxPosts,
            'fields' => 'ids',
            'orderby' => 'ID',
            'order' => 'ASC',
            'no_found_rows' => true,
            'ignore_sticky_posts' => true,
            'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- A bulk action must not let filters widen the query.
        ];

        if ($postIds !== []) {
            $args['post__in'] = $postIds;
        }

        if ($authors !== []) {
            $args['author__in'] = $authors;
        }

        if ($taxQuery !== []) {
            $args['tax_query'] = $taxQuery; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- The stored term filter is part of the bulk query.
        }

        return [
            'args' => $args,
            'maxPosts' => $maxPosts,
        ];
    }

    /**
     * An unregistered status, including the literal "any", makes WP_Query drop
     * the status clause and match every status. Abort instead.
     *
     * @param array<string, mixed> $query
     * @param string[] $registeredStatuses
     * @return string[]|null
     */
    private static function postStatuses(array $query, array $registeredStatuses): ?array
    {
        $postStatuses = self::stringList($query['postStatus'] ?? null);

        if ($postStatuses === null || $postStatuses === []) {
            return $postStatuses;
        }

        $allowed = [];

        foreach ($registeredStatuses as $status) {
            if (is_string($status) && $status !== '' && $status !== 'any') {
                $allowed[$status] = true;
            }
        }

        foreach ($postStatuses as $status) {
            if ($status === 'any' || ! isset($allowed[$status])) {
                return null;
            }
        }

        return $postStatuses;
    }

    /**
     * @param array<string, mixed> $query
     * @return string[]|null
     */
    private static function postTypes(array $query): ?array
    {
        $postTypes = self::stringList($query['postType'] ?? null);

        if ($postTypes === null) {
            return null;
        }

        return array_values(array_filter(
            $postTypes,
            static fn (string $postType): bool => $postType !== Module::POST_TYPE_WORKFLOW
        ));
    }

    /**
     * @return string[]|null Null when a value is not a non-empty string.
     *                       An empty list is a valid "not set" result.
     */
    private static function stringList(mixed $values): ?array
    {
        if ($values === null || $values === []) {
            return [];
        }

        if (! is_array($values)) {
            return null;
        }

        $list = [];

        foreach ($values as $value) {
            if (! is_string($value) || $value === '') {
                return null;
            }

            $list[] = $value;
        }

        return array_values(array_unique($list));
    }

    /**
     * @return int[]|null Null when a value is not a positive integer.
     */
    private static function idList(mixed $values): ?array
    {
        if ($values === null || $values === []) {
            return [];
        }

        if (! is_array($values)) {
            return null;
        }

        $ids = [];

        foreach ($values as $value) {
            $id = self::positiveInt($value);

            if ($id === null) {
                return null;
            }

            $ids[] = $id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<int|string, mixed>|null
     */
    private static function taxQuery(mixed $values): ?array
    {
        if ($values === null || $values === []) {
            return [];
        }

        if (! is_array($values)) {
            return null;
        }

        $grouped = [];

        foreach ($values as $value) {
            if (! is_string($value)) {
                return null;
            }

            $parts = explode(':', $value, 2);

            if (count($parts) !== 2 || $parts[0] === '') {
                return null;
            }

            $termId = self::positiveInt($parts[1]);

            if ($termId === null) {
                return null;
            }

            $grouped[$parts[0]][] = $termId;
        }

        $clauses = [];

        foreach ($grouped as $taxonomy => $termIds) {
            $clauses[] = [
                'taxonomy' => $taxonomy,
                'field' => 'term_id',
                'terms' => array_values(array_unique($termIds)),
                'operator' => 'IN',
                'include_children' => false,
            ];
        }

        if (count($clauses) > 1) {
            $clauses['relation'] = 'OR';
        }

        return $clauses;
    }

    private static function positiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_string($value) && preg_match('/^[1-9][0-9]*$/', $value) === 1) {
            return (int) $value;
        }

        return null;
    }
}
