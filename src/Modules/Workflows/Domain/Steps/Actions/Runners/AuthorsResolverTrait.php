<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use MultipleAuthors\Classes\Objects\Author;
use MultipleAuthors\Classes\Utils;
use MultipleAuthors\Factory;

\defined('ABSPATH') || exit;

/**
 * Shared helpers for PublishPress Authors action runners.
 *
 * Resolves a comma-separated list of author references (term ID, slug, or
 * email) into Author objects. A reference that does not match a real author
 * term aborts the whole list.
 */
trait AuthorsResolverTrait
{
    /**
     * Resolve an `expression` field into its trimmed string value.
     */
    private function resolveExpressionField(array $nodeSettings, string $fieldName): string
    {
        $value = $nodeSettings[$fieldName] ?? '';

        if (is_array($value)) {
            $value = $value['expression'] ?? '';
        }

        return trim($this->executionContext->resolveExpressionsInText((string) $value));
    }

    /**
     * Resolve a comma-separated list of author references into Author objects.
     *
     * @return Author[]|null Null when any reference fails to resolve.
     */
    private function resolveAuthors(string $referenceList): ?array
    {
        if (! class_exists(Author::class)) {
            return [];
        }

        $references = array_filter(
            array_map('trim', explode(',', $referenceList)),
            static function ($reference) {
                return $reference !== '';
            }
        );

        if ($references === []) {
            return [];
        }

        $authors = [];

        foreach ($references as $reference) {
            $author = $this->resolveSingleAuthor($reference);

            if (! $this->isRealAuthor($author)) {
                $this->logger->debugWithArgs(
                    'Author reference did not resolve, aborting step | Reference: %1$s',
                    $reference
                );

                return null;
            }

            $authors[(int) $author->term_id] = $author;
        }

        return array_values($authors);
    }

    /**
     * @return Author|false
     */
    private function resolveSingleAuthor(string $reference)
    {
        if (ctype_digit($reference) && $this->authorTermExists((int) $reference)) {
            return Author::get_by_term_id((int) $reference);
        }

        $author = Author::get_by_term_slug($reference);
        if ($this->isRealAuthor($author)) {
            return $author;
        }

        return Author::get_by_email($reference);
    }

    /**
     * @param mixed $author
     */
    private function isRealAuthor($author): bool
    {
        if (! is_object($author) || empty($author->term_id)) {
            return false;
        }

        return $this->authorTermExists((int) $author->term_id);
    }

    private function authorTermExists(int $termId): bool
    {
        if ($termId <= 0) {
            return false;
        }

        return ! empty(term_exists($termId, 'author'));
    }

    private function canEditPostAuthors(int $postId): bool
    {
        $taxonomy = get_taxonomy('author');
        if (! $taxonomy || empty($taxonomy->cap->assign_terms)) {
            return false;
        }

        $assignCap = $taxonomy->cap->assign_terms;
        $userIds = [];

        $currentUserId = (int) get_current_user_id();
        if ($currentUserId > 0) {
            $userIds[] = $currentUserId;
        }

        $workflowId = (int) $this->executionContext->getWorkflowId();
        if ($workflowId > 0) {
            $workflowAuthorId = (int) get_post_field('post_author', $workflowId);
            if ($workflowAuthorId > 0) {
                $userIds[] = $workflowAuthorId;
            }
        }

        foreach (array_unique($userIds) as $userId) {
            if (user_can($userId, 'edit_post', $postId) && user_can($userId, $assignCap)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Authors currently stored on the post. This does not call
     * get_post_authors(), which can restore post_author when the term list is empty.
     *
     * @return Author[]
     */
    public static function readAssignedAuthors(int $postId): array
    {
        if ($postId <= 0 || ! taxonomy_exists('author') || ! class_exists(Author::class)) {
            return [];
        }

        $terms = wp_get_object_terms($postId, 'author');
        if (is_wp_error($terms) || ! is_array($terms)) {
            return [];
        }

        $authors = [];
        foreach ($terms as $term) {
            if (! is_object($term) || empty($term->term_id)) {
                continue;
            }

            $author = Author::get_by_term_id((int) $term->term_id);
            if (is_object($author) && ! empty($author->term_id)) {
                $authors[] = $author;
            }
        }

        return $authors;
    }

    /**
     * @param Author[] $authors
     */
    private function savePostAuthors(int $postId, array $authors): void
    {
        Utils::set_post_authors($postId, $authors, true, $this->getAuthorSyncFallbackUserId());
        do_action('publishpress_authors_flush_cache_for_post', $postId);
    }

    private function getAuthorSyncFallbackUserId(): int
    {
        if (class_exists(Factory::class)) {
            $legacyPlugin = Factory::getLegacyPlugin();
            if (isset($legacyPlugin->modules->multiple_authors->options->fallback_user_for_guest_post)) {
                return (int) $legacyPlugin->modules->multiple_authors->options->fallback_user_for_guest_post;
            }
        }

        $currentUserId = (int) get_current_user_id();
        if ($currentUserId > 0) {
            return $currentUserId;
        }

        $workflowId = (int) $this->executionContext->getWorkflowId();
        if ($workflowId > 0) {
            return (int) get_post_field('post_author', $workflowId);
        }

        return 0;
    }
}
