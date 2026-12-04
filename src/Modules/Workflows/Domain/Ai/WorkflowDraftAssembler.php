<?php

/**
 * Builds a disabled workflow draft from a model proposal and the step catalog.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Ai;

\defined('ABSPATH') || exit;

/**
 * Turns a model proposal into React Flow data. No WordPress and no HTTP.
 *
 * @since 4.13.0
 */
class WorkflowDraftAssembler
{
    private const MAX_NODES = 8;

    private const MAX_TITLE_LENGTH = 120;

    private const MAX_DESCRIPTION_LENGTH = 300;

    private const MAX_TEXT_LENGTH = 500;

    private const MAX_POST_FILTER_TYPES = 5;

    private const FALLBACK_TITLE = 'New workflow';

    private const NODE_WIDTH = 160;

    private const NODE_HEIGHT = 68;

    private const NODE_Y_GAP = 140;

    private const ERROR_NODE_COUNT = 'A workflow must contain between 1 and 8 steps.';

    private const ERROR_TRIGGER = 'The workflow must start with exactly one trigger.';

    private const DATE_OFFSET_PATTERN = '/^[+-][0-9]{1,4} (minutes|hours|days|weeks|months)$/';

    private const POST_SLUG_PATTERN = '/^[a-z0-9_-]{1,20}$/';

    /**
     * Used when a schedule field has no default of its own.
     *
     * @var array<string, mixed>
     */
    private const SCHEDULE_DEFAULT = [
        'whenToRun' => 'offset',
        'dateSource' => 'event',
        'recurrence' => 'single',
        'repeatUntil' => 'forever',
        'repeatInterval' => 3600,
        'repeatIntervalUnit' => 'seconds',
        'repeatTimes' => 1,
        'unique' => true,
        'priority' => 10,
        'dateOffset' => '+1 day',
    ];

    /**
     * @param array<string, mixed> $proposal Decoded model JSON.
     * @param array<string, array<string, mixed>> $catalog Step name to definition.
     *
     * @return array{ok: bool, error: string, title: string, description: string, flow: array<string, mixed>}
     *
     * @since 4.13.0
     */
    public function assemble(array $proposal, array $catalog): array
    {
        $title = $this->title($proposal['title'] ?? null);
        $description = $this->description($proposal['description'] ?? null);
        $nodes = $proposal['nodes'] ?? null;

        if (! $this->isNodeList($nodes)) {
            return $this->failure(self::ERROR_NODE_COUNT, $title, $description);
        }

        $prepared = [];

        foreach ($nodes as $index => $node) {
            $name = $node['name'] ?? null;

            if (! is_string($name) || ! isset($catalog[$name]) || ! is_array($catalog[$name])) {
                $shown = is_string($name) ? $this->limit($name, self::MAX_TITLE_LENGTH) : '';

                return $this->failure(
                    sprintf('Unknown step "%s".', $shown),
                    $title,
                    $description
                );
            }

            $prepared[] = [
                'index' => $index,
                'name' => $name,
                'step' => $catalog[$name],
                'settings' => is_array($node['settings'] ?? null) ? $node['settings'] : [],
            ];
        }

        $triggerCount = 0;

        foreach ($prepared as $item) {
            if (($item['step']['elementaryType'] ?? '') === 'trigger') {
                $triggerCount++;
            }
        }

        $firstIsTrigger = ($prepared[0]['step']['elementaryType'] ?? '') === 'trigger';

        if ($triggerCount !== 1 || ! $firstIsTrigger) {
            return $this->failure(self::ERROR_TRIGGER, $title, $description);
        }

        $flowNodes = [];
        $edges = [];

        foreach ($prepared as $item) {
            $fields = is_array($item['step']['fields'] ?? null) ? $item['step']['fields'] : [];
            $flowNodes[] = $this->buildNode(
                $item['index'],
                $item['name'],
                $item['step'],
                $this->mergeSettings($item['settings'], $fields)
            );
        }

        $nodeCount = count($flowNodes);

        for ($index = 0; $index < $nodeCount - 1; $index++) {
            $edges[] = $this->buildEdge($flowNodes[$index]['id'], $flowNodes[$index + 1]['id']);
        }

        return [
            'ok' => true,
            'error' => '',
            'title' => $title,
            'description' => $description,
            'flow' => [
                'nodes' => $flowNodes,
                'edges' => $edges,
                'viewport' => [
                    'x' => 360,
                    'y' => 80,
                    'zoom' => 1,
                ],
            ],
        ];
    }

    /**
     * @param mixed $nodes
     */
    private function isNodeList(mixed $nodes): bool
    {
        if (! is_array($nodes) || ! array_is_list($nodes)) {
            return false;
        }

        $count = count($nodes);

        if ($count < 1 || $count > self::MAX_NODES) {
            return false;
        }

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $modelSettings
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function mergeSettings(array $modelSettings, array $fields): array
    {
        $settings = [];

        foreach ($fields as $name => $field) {
            if (! is_array($field)) {
                continue;
            }

            $fieldName = (string) $name;
            $type = (string) ($field['type'] ?? '');
            $default = $field['default'] ?? null;
            $hasModel = array_key_exists($fieldName, $modelSettings);
            $settings[$fieldName] = $this->mergeField(
                $type,
                $default,
                $hasModel,
                $hasModel ? $modelSettings[$fieldName] : null
            );
        }

        return $settings;
    }

    private function mergeField(string $type, mixed $default, bool $hasModel, mixed $modelValue): mixed
    {
        if ($type === 'schedule') {
            return $this->scheduleValue($default, $hasModel, $modelValue);
        }

        if (! $hasModel) {
            return $default;
        }

        return match ($type) {
            'expression' => $this->expressionValue($default, $modelValue),
            'text', 'string', 'textarea' => $this->textValue($default, $modelValue),
            'integer' => $this->integerValue($default, $modelValue),
            'boolean' => $this->booleanValue($default, $modelValue),
            'postStatus' => $this->postStatusValue($default, $modelValue),
            'postFilter' => $this->postFilterValue($default, $modelValue),
            default => $default,
        };
    }

    private function expressionValue(mixed $default, mixed $modelValue): mixed
    {
        $raw = null;

        if (is_string($modelValue)) {
            $raw = $modelValue;
        } elseif (is_array($modelValue) && isset($modelValue['expression']) && is_string($modelValue['expression'])) {
            $raw = $modelValue['expression'];
        }

        if ($raw === null) {
            return $default;
        }

        $clean = trim($this->stripTags($raw));

        if ($clean === '') {
            return $default;
        }

        return [
            'expression' => $this->limit($clean, self::MAX_TEXT_LENGTH),
        ];
    }

    private function textValue(mixed $default, mixed $modelValue): mixed
    {
        if (! is_string($modelValue)) {
            return $default;
        }

        return $this->limit(trim($this->stripTags($modelValue)), self::MAX_TEXT_LENGTH);
    }

    private function integerValue(mixed $default, mixed $modelValue): mixed
    {
        if (is_int($modelValue)) {
            return $modelValue;
        }

        if (is_string($modelValue) && preg_match('/^-?[0-9]+$/', $modelValue) === 1) {
            return (int) $modelValue;
        }

        return $default;
    }

    private function booleanValue(mixed $default, mixed $modelValue): mixed
    {
        if (is_bool($modelValue)) {
            return $modelValue;
        }

        if ($modelValue === '0' || $modelValue === '1') {
            return $modelValue === '1';
        }

        return $default;
    }

    private function postStatusValue(mixed $default, mixed $modelValue): mixed
    {
        $slug = null;

        if (is_string($modelValue)) {
            $slug = $modelValue;
        } elseif (is_array($modelValue) && isset($modelValue['status']) && is_string($modelValue['status'])) {
            $slug = $modelValue['status'];
        }

        if (! is_string($slug) || preg_match(self::POST_SLUG_PATTERN, $slug) !== 1) {
            return $default;
        }

        return [
            'status' => $slug,
        ];
    }

    private function postFilterValue(mixed $default, mixed $modelValue): mixed
    {
        if (! is_array($modelValue) || ! isset($modelValue['postType']) || ! is_array($modelValue['postType'])) {
            return $default;
        }

        $slugs = [];

        foreach ($modelValue['postType'] as $slug) {
            if (! is_string($slug) || preg_match(self::POST_SLUG_PATTERN, $slug) !== 1) {
                continue;
            }

            if (in_array($slug, $slugs, true)) {
                continue;
            }

            $slugs[] = $slug;

            if (count($slugs) >= self::MAX_POST_FILTER_TYPES) {
                break;
            }
        }

        if ($slugs === []) {
            return $default;
        }

        $merged = is_array($default) ? $default : [];
        $merged['postType'] = array_values($slugs);

        return $merged;
    }

    /**
     * @return array<string, mixed>
     */
    private function scheduleValue(mixed $default, bool $hasModel, mixed $modelValue): array
    {
        if (is_array($default) && $default !== []) {
            $schedule = $default;
        } else {
            $schedule = self::SCHEDULE_DEFAULT;
        }

        if (! $hasModel || ! is_array($modelValue)) {
            return $schedule;
        }

        $offset = $modelValue['dateOffset'] ?? null;

        if (is_string($offset) && preg_match(self::DATE_OFFSET_PATTERN, $offset) === 1) {
            $schedule['dateOffset'] = $offset;
        }

        return $schedule;
    }

    /**
     * @param array<string, mixed> $step
     * @param array<string, mixed> $settings
     *
     * @return array<string, mixed>
     */
    private function buildNode(int $index, string $name, array $step, array $settings): array
    {
        $baseSlug = (string) ($step['baseSlug'] ?? 'node');
        $number = $index + 1;
        $y = $index * self::NODE_Y_GAP;

        return [
            'id' => $baseSlug . '_' . $number,
            'type' => (string) ($step['reactFlowType'] ?? 'generic'),
            'position' => [
                'x' => 0,
                'y' => $y,
            ],
            'positionAbsolute' => [
                'x' => 0,
                'y' => $y,
            ],
            'data' => [
                'name' => $name,
                'elementaryType' => (string) ($step['elementaryType'] ?? ''),
                'version' => (int) ($step['version'] ?? 1),
                'slug' => $baseSlug . $number,
                'settings' => $settings,
            ],
            'width' => self::NODE_WIDTH,
            'height' => self::NODE_HEIGHT,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildEdge(string $sourceId, string $targetId): array
    {
        return [
            'source' => $sourceId,
            'target' => $targetId,
            'sourceHandle' => 'output',
            'targetHandle' => 'input',
            'type' => 'genericEdge',
            'id' => $sourceId . '-output-' . $targetId . '-input',
            'markerEnd' => [
                'type' => 'arrowclosed',
            ],
        ];
    }

    private function title(mixed $value): string
    {
        $title = is_string($value) ? $this->singleLine($value, self::MAX_TITLE_LENGTH) : '';

        if ($title === '') {
            return self::FALLBACK_TITLE;
        }

        return $title;
    }

    private function description(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return $this->singleLine($value, self::MAX_DESCRIPTION_LENGTH);
    }

    private function singleLine(string $value, int $max): string
    {
        $value = $this->stripTags($value);
        $collapsed = preg_replace('/\s+/u', ' ', $value);

        if (! is_string($collapsed)) {
            $collapsed = preg_replace('/\s+/', ' ', $value);
        }

        if (! is_string($collapsed)) {
            $collapsed = $value;
        }

        return $this->limit(trim($collapsed), $max);
    }

    private function stripTags(string $value): string
    {
        $value = str_replace("\0", '', $value);
        $withoutEmbedded = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $value);

        if (is_string($withoutEmbedded)) {
            $value = $withoutEmbedded;
        }

        // phpcs:ignore WordPressVIPMinimum.Functions.StripTags.StripTagsOneParameter -- This class stays free of WordPress.
        return strip_tags($value);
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

    /**
     * @return array{ok: bool, error: string, title: string, description: string, flow: array<string, mixed>}
     */
    private function failure(string $error, string $title, string $description): array
    {
        return [
            'ok' => false,
            'error' => $error,
            'title' => $title,
            'description' => $description,
            'flow' => [],
        ];
    }
}
