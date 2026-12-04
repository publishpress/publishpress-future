<?php

/**
 * Builds the chat messages that ask a model for one workflow draft.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Ai;

\defined('ABSPATH') || exit;

/**
 * Compact step catalog and the editor's description, sent to the site's model.
 *
 * @since 4.13.0
 */
class WorkflowDraftPrompt
{
    private const MAX_DESCRIPTION_LENGTH = 2000;

    private const MAX_LABEL_LENGTH = 80;

    private const CATALOG_JSON_LIMIT = 48000;

    /**
     * @param array<string, array<string, mixed>> $catalog
     *
     * @return array<int, array{role: string, content: string}>
     *
     * @since 4.13.0
     */
    public function messages(string $description, array $catalog): array
    {
        $description = $this->plainText($description, self::MAX_DESCRIPTION_LENGTH);

        return [
            [
                'role' => 'system',
                'content' => 'Return only JSON, with no markdown, matching '
                    . '{"title":"","description":"","nodes":[{"name":"","settings":{}}]}. '
                    . 'Use exact step names from the catalog. The first node must be a trigger. '
                    . 'Use at most 8 nodes. Include only the setting keys described for each step.',
            ],
            [
                'role' => 'user',
                'content' => "Description:\n" . $description . "\n\nCatalog:\n" . $this->catalogJson($catalog),
            ],
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $catalog
     */
    private function catalogJson(array $catalog): string
    {
        $withHints = $this->encodeCatalog($catalog, true);

        if (is_string($withHints) && strlen($withHints) <= self::CATALOG_JSON_LIMIT) {
            return $withHints;
        }

        $withoutHints = $this->encodeCatalog($catalog, false);

        if (! is_string($withoutHints)) {
            return '[]';
        }

        if (strlen($withoutHints) <= self::CATALOG_JSON_LIMIT) {
            return $withoutHints;
        }

        $withoutLabels = $this->encodeCatalog($catalog, false, false);

        return is_string($withoutLabels) ? $withoutLabels : $withoutHints;
    }

    /**
     * @param array<string, array<string, mixed>> $catalog
     */
    private function encodeCatalog(array $catalog, bool $includeHints, bool $includeLabels = true): string|false
    {
        $steps = [];

        foreach ($catalog as $name => $step) {
            if (! is_array($step)) {
                continue;
            }

            $fields = [];
            $rawFields = is_array($step['fields'] ?? null) ? $step['fields'] : [];

            foreach ($rawFields as $fieldName => $field) {
                if (! is_array($field)) {
                    continue;
                }

                $entry = [
                    'name' => (string) $fieldName,
                    'type' => (string) ($field['type'] ?? ''),
                ];

                if ($includeHints) {
                    $entry['hint'] = $this->fieldHint($entry['type']);
                }

                $fields[] = $entry;
            }

            $label = $includeLabels
                ? $this->limit($this->stripTags((string) ($step['label'] ?? $name)), self::MAX_LABEL_LENGTH)
                : (string) $name;

            $steps[] = [
                'name' => (string) $name,
                'label' => $label,
                'elementaryType' => (string) ($step['elementaryType'] ?? ''),
                'fields' => $fields,
            ];
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- This class stays free of WordPress.
        return json_encode($steps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function fieldHint(string $type): string
    {
        return match ($type) {
            'expression' => 'string or {expression}',
            'text', 'string', 'textarea' => 'plain text',
            'integer' => 'integer',
            'boolean' => 'true or false',
            'postStatus' => 'status slug',
            'postFilter' => '{postType: slugs}',
            'schedule' => 'dateOffset such as +7 days',
            default => $type,
        };
    }

    private function plainText(string $value, int $max): string
    {
        return $this->limit($this->stripTags($value), $max);
    }

    private function stripTags(string $value): string
    {
        $value = str_replace("\0", '', $value);
        $withoutEmbedded = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $value);

        if (is_string($withoutEmbedded)) {
            $value = $withoutEmbedded;
        }

        // phpcs:ignore WordPressVIPMinimum.Functions.StripTags.StripTagsOneParameter -- This class stays free of WordPress.
        return trim(strip_tags($value));
    }

    private function limit(string $value, int $max): string
    {
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($value) <= $max) {
                return $value;
            }

            return mb_substr($value, 0, $max);
        }

        if (strlen($value) <= $max) {
            return $value;
        }

        return substr($value, 0, $max);
    }
}
