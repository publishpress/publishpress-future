<?php

/**
 * Typed references shared by workflow event contracts.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

\defined('ABSPATH') || exit;

class ReferenceSets
{
    /** @return array<string, array{type: string, path: string}> @since 4.14.0 */
    public static function post(string $path, string $name = 'event.post', ?string $idPath = 'postId'): array
    {
        return [
            $name => ['type' => 'post', 'path' => $path],
            $name . '.id' => ['type' => 'integer', 'path' => $idPath ?? $path . '.id'],
            $name . '.type' => ['type' => 'string', 'path' => $path . '.type'],
            $name . '.status' => ['type' => 'string', 'path' => $path . '.status'],
            $name . '.title' => ['type' => 'string', 'path' => $path . '.title'],
            $name . '.author.name' => ['type' => 'string', 'path' => $path . '.author.display_name'],
            $name . '.author.email' => ['type' => 'email', 'path' => $path . '.author.email'],
            $name . '.tags' => ['type' => 'string', 'path' => $path . '.terms.post_tag.name'],
            $name . '.categories' => ['type' => 'string', 'path' => $path . '.terms.category.name'],
        ];
    }

    /** @return array<string, array{type: string, path: string}> @since 4.14.0 */
    public static function user(): array
    {
        return [
            'event.user' => ['type' => 'user', 'path' => 'user'],
            'event.user.id' => ['type' => 'integer', 'path' => 'user.id'],
            'event.user.email' => ['type' => 'email', 'path' => 'user.email'],
            'event.user.login' => ['type' => 'string', 'path' => 'user.login'],
            'event.user.display_name' => ['type' => 'string', 'path' => 'user.display_name'],
        ];
    }

    /** @return array<string, array{type: string, path: string}> @since 4.14.0 */
    public static function deletedUser(): array
    {
        $references = self::user();
        unset($references['event.user']);
        return $references;
    }
}
