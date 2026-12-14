<?php

/**
 * Search and hydrate PublishPress Cart product posts for the workflow editor.
 *
 * @package     PublishPress\Future\Modules\Workflows\Models
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Models;

use WP_Query;

\defined('ABSPATH') || exit;

class CartProductsModel
{
    public function search(string $search, int $limit = 20): array
    {
        $postTypes = $this->getProductPostTypes();
        if ($postTypes === []) {
            return [];
        }

        $limit = max(1, min($limit, 100));

        $query = new WP_Query([
            'post_type' => $postTypes,
            'post_status' => ['publish', 'private'],
            'posts_per_page' => $limit,
            'orderby' => 'title',
            'order' => 'ASC',
            's' => $search,
            'no_found_rows' => true,
        ]);

        return $this->postsToProductRows($query->posts);
    }

    public function getByIds(array $ids): array
    {
        $postTypes = $this->getProductPostTypes();
        if ($postTypes === []) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static function (int $id): bool {
            return $id > 0;
        })));

        if ($ids === []) {
            return [];
        }

        $query = new WP_Query([
            'post_type' => $postTypes,
            'post_status' => ['publish', 'private'],
            'post__in' => $ids,
            'posts_per_page' => count($ids),
            'orderby' => 'post__in',
            'no_found_rows' => true,
        ]);

        return $this->postsToProductRows($query->posts);
    }

    private function getProductPostTypes(): array
    {
        if (! function_exists('ppcart_query_post_types')) {
            return [];
        }

        $postTypes = ppcart_query_post_types('product');
        if (! is_array($postTypes) || $postTypes === []) {
            return [];
        }

        return array_values(array_filter($postTypes, 'is_string'));
    }

    private function postsToProductRows(array $posts): array
    {
        $rows = [];

        foreach ($posts as $post) {
            if (! $post instanceof \WP_Post) {
                continue;
            }

            $rows[] = [
                'id' => (int) $post->ID,
                'label' => $this->formatLabel($post),
            ];
        }

        return $rows;
    }

    private function formatLabel(\WP_Post $post): string
    {
        $title = trim((string) get_post_field('post_title', $post->ID, 'raw'));

        if ($title === '') {
            return sprintf(
                __('Product #%d', 'post-expirator'),
                (int) $post->ID
            );
        }

        return $title . ' (#' . (int) $post->ID . ')';
    }
}
