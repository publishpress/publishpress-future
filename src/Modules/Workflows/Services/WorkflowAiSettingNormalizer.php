<?php

namespace PublishPress\Future\Modules\Workflows\Services;

\defined('ABSPATH') || exit;

class WorkflowAiSettingNormalizer
{
    /**
     * @param array<string, mixed> $field Catalog field: name, type, default
     * @param mixed $value Raw value from AI
     *
     * @return mixed|null Null when the value cannot be normalized and should fall back to default
     */
    public function normalize(array $field, $value)
    {
        $type = isset($field['type']) && is_string($field['type']) ? $field['type'] : '';
        $default = $field['default'] ?? null;

        if ($value === null) {
            return $default;
        }

        if ($type === 'schedule') {
            return $this->normalizeSchedule($value, $default);
        }

        return match ($type) {
            'postStatus' => $this->normalizePostStatus($value),
            'expression' => $this->normalizeExpression($value),
            'postInput' => $this->normalizePostInput($value, $default),
            'interactiveCustomOptions', 'customOptions' => $this->normalizeOptionsList($value, $default),
            'select', 'text', 'emailList', 'number', 'integer', 'boolean' => $this->normalizeScalar($value),
            'postQuery', 'userQuery', 'postFilter', 'postSearchQuery', 'conditional', 'dateOffset', 'recurrence' => $this->normalizeComplex($value, $default),
            default => $this->normalizeGeneric($value, $default),
        };
    }

    /**
     * Deep-merge catalog field default under normalized values (normalized wins).
     *
     * @param array<string, mixed> $default
     * @param array<string, mixed> $normalized
     *
     * @return array<string, mixed>
     */
    public function mergeWithFieldDefault(array $default, array $normalized): array
    {
        return array_replace_recursive($default, $normalized);
    }

    /**
     * @return array{status: string}|null
     */
    private function normalizePostStatus($value): ?array
    {
        if (is_string($value) && $value !== '') {
            return ['status' => \sanitize_key($value)];
        }

        if (! is_array($value)) {
            return null;
        }

        if (isset($value['status']) && is_string($value['status']) && $value['status'] !== '') {
            return ['status' => \sanitize_key($value['status'])];
        }

        return null;
    }

    /**
     * @return array{expression: string}|null
     */
    private function normalizeExpression($value): ?array
    {
        if (is_string($value)) {
            return ['expression' => $value];
        }

        if (is_array($value) && isset($value['expression']) && is_string($value['expression'])) {
            return ['expression' => $value['expression']];
        }

        return null;
    }

    /**
     * @param mixed $default
     *
     * @return array<string, mixed>|null
     */
    private function normalizePostInput($value, $default): ?array
    {
        if (is_array($value) && isset($value['variable'])) {
            if (is_array($value['variable'])) {
                return $value;
            }

            if (is_string($value['variable']) && $value['variable'] !== '') {
                return [
                    'variable' => $value['variable'],
                ];
            }
        }

        if (is_array($default)) {
            return $default;
        }

        return null;
    }

    /**
     * @param mixed $default
     *
     * @return list<array<string, string>>|null
     */
    private function normalizeOptionsList($value, $default): ?array
    {
        if (! is_array($value)) {
            return is_array($default) ? $default : null;
        }

        if (! array_is_list($value)) {
            return is_array($default) ? $default : null;
        }

        $normalized = [];

        foreach ($value as $option) {
            if (! is_array($option) || empty($option['name']) || ! is_string($option['name'])) {
                continue;
            }

            $normalized[] = [
                'name' => \sanitize_key($option['name']),
                'label' => isset($option['label']) && is_string($option['label'])
                    ? \sanitize_text_field($option['label'])
                    : $option['name'],
            ];
        }

        if ($normalized === []) {
            return is_array($default) ? $default : null;
        }

        return $normalized;
    }

    /**
     * @return mixed
     */
    private function normalizeScalar($value)
    {
        if (is_string($value) || is_int($value) || is_float($value) || is_bool($value)) {
            return $value;
        }

        return null;
    }

    /**
     * @param mixed $default
     *
     * @return mixed
     */
    private function normalizeComplex($value, $default)
    {
        if (is_array($value) && $value !== []) {
            return $value;
        }

        return $default;
    }

    /**
     * @param mixed $default
     *
     * @return mixed
     */
    private function normalizeGeneric($value, $default)
    {
        if ($value === '' || $value === []) {
            return $default;
        }

        return $value;
    }

    /**
     * @param mixed $default
     *
     * @return array<string, mixed>|null
     */
    private function normalizeSchedule($value, $default): ?array
    {
        $base = is_array($default) ? $default : [];
        $partial = is_array($value) ? $value : [];

        if ($partial === [] && $base === []) {
            return null;
        }

        $merged = $this->mergeWithFieldDefault($base, $partial);

        return $this->applyScheduleDateSourceDefault($merged, $partial);
    }

    /**
     * @param array<string, mixed> $schedule
     * @param array<string, mixed> $partial Raw schedule from AI before catalog defaults were merged
     *
     * @return array<string, mixed>
     */
    private function applyScheduleDateSourceDefault(array $schedule, array $partial = []): array
    {
        $whenToRun = isset($schedule['whenToRun']) && is_string($schedule['whenToRun'])
            ? $schedule['whenToRun']
            : '';

        if ($whenToRun !== 'offset' && $whenToRun !== 'date') {
            return $schedule;
        }

        $partialDateSource = $partial['dateSource'] ?? null;
        $partialHadDateSource = is_string($partialDateSource) && $partialDateSource !== '';

        if ($partialHadDateSource) {
            return $schedule;
        }

        $schedule['dateSource'] = 'event';

        return $schedule;
    }
}