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
}