<?php

/**
 * Shared workflow language field validation and native representations.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

\defined('ABSPATH') || exit;

class FieldCompiler
{
    /**
     * Reject unknown, missing, and incorrectly typed parameters using the node contract.
     *
     * @param array<string, mixed> $parameters
     * @param array<string, array<string, mixed>> $schema
     *
     * @since 4.13.0
     */
    public static function validate(array $parameters, array $schema, CompilationContext $context): void
    {
        foreach ($parameters as $name => $value) {
            if (! isset($schema[$name])) {
                $context->fail((string) $name, 'unknown parameter');
            }
            $valid = match ($schema[$name]['type']) {
                'string', 'text', 'duration', 'status', 'choice', 'role' => is_string($value),
                'integer' => is_int($value),
                'boolean' => is_bool($value),
                'post_types', 'post_statuses', 'post_ids', 'post_authors', 'post_terms', 'roles', 'user_ids' => is_array($value),
                'post', 'user', 'workflow' => is_array($value),
                'expression', 'email', 'debug_data' => is_array($value) || is_string($value),
                'condition', 'options', 'terms', 'date_range', 'customer_filter', 'confirmation', 'choice_list', 'schedule', 'args', 'post_data' => is_array($value),
                default => false,
            };
            if (! $valid) {
                $context->fail((string) $name, 'invalid parameter type');
            }
            $field = $schema[$name];
            if ($field['type'] === 'choice' && isset($field['choices']) && ! in_array($value, $field['choices'], true)) {
                $context->fail((string) $name, 'unknown choice');
            }
            if ($field['type'] === 'integer' && (($value < ($field['min'] ?? PHP_INT_MIN)) || ($value > ($field['max'] ?? PHP_INT_MAX)))) {
                $context->fail((string) $name, 'value is outside the allowed range');
            }
            if ($field['type'] === 'args') {
                if (! array_is_list($value) || count($value) > 20) {
                    $context->fail((string) $name, 'expected at most 20 arguments');
                }
                $names = [];
                foreach ($value as $arg) {
                    if (
                        ! is_array($arg) || array_diff(array_keys($arg), ['name', 'type', 'expression']) ||
                        ! is_string($arg['name'] ?? null) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $arg['name']) !== 1 ||
                        in_array($arg['name'], $names, true) ||
                        ! in_array($arg['type'] ?? null, ['integer', 'string', 'boolean', 'object', 'array', 'post', 'user'], true)
                    ) {
                        $context->fail((string) $name, 'invalid or duplicate argument');
                    }
                    $names[] = $arg['name'];
                }
            }
            if ($field['type'] === 'schedule') {
                $allowed = ['whenToRun', 'dateSource', 'recurrence', 'repeatUntil', 'repeatInterval',
                    'repeatIntervalUnit', 'repeatTimes', 'repeatUntilDate', 'unique', 'priority',
                    'specificDate', 'dateOffset', 'customDateSource', 'uniqueIdExpression'];
                if (array_diff(array_keys($value), $allowed) || $value === []) {
                    $context->fail((string) $name, 'invalid schedule');
                }
                foreach ($value as $item) {
                    if (! is_scalar($item) && ! (is_array($item) && array_keys($item) === ['expression'] && is_string($item['expression']))) {
                        $context->fail((string) $name, 'invalid schedule value');
                    }
                }
            }
            if ($field['type'] === 'choice_list') {
                if (! array_is_list($value) || array_diff($value, $field['choices'] ?? [])) {
                    $context->fail((string) $name, 'unknown choices');
                }
            }
            if (
                $field['type'] === 'confirmation' && (
                array_diff(array_keys($value), ['enabled', 'message']) ||
                ! is_bool($value['enabled'] ?? null) || ! is_string($value['message'] ?? null)
                )
            ) {
                $context->fail((string) $name, 'expected enabled and message');
            }
            if ($field['type'] === 'date_range') {
                if (
                    array_diff(array_keys($value), ['start', 'end']) ||
                    (isset($value['start']) && ! is_string($value['start'])) ||
                    (isset($value['end']) && ! is_string($value['end']))
                ) {
                    $context->fail((string) $name, 'expected start and end dates');
                }
            }
            if ($field['type'] === 'customer_filter') {
                if (
                    array_diff(array_keys($value), ['mode', 'userIds', 'roles']) ||
                    ! in_array($value['mode'] ?? null, ['any', 'guest', 'user', 'role'], true) ||
                    (isset($value['userIds']) && ! is_array($value['userIds'])) ||
                    (isset($value['roles']) && ! is_array($value['roles']))
                ) {
                    $context->fail((string) $name, 'invalid customer filter');
                }
                foreach ($value['userIds'] ?? [] as $id) {
                    if (! is_int($id) || $id < 1) {
                        $context->fail((string) $name, 'expected positive user IDs');
                    }
                }
                foreach ($value['roles'] ?? [] as $role) {
                    $context->role($role, (string) $name);
                }
            }
            if ($field['type'] === 'options') {
                self::options($value, $context, (string) $name);
            }
        }
        foreach ($schema as $name => $definition) {
            if (($definition['required'] ?? false) && ! array_key_exists($name, $parameters)) {
                $context->fail($name, 'required parameter');
            }
        }
    }

    /** @param array<mixed> $options @since 4.14.0 */
    public static function options(array $options, CompilationContext $context, string $field): void
    {
        if (! array_is_list($options) || count($options) < 1 || count($options) > 5) {
            $context->fail($field, 'expected one to five options');
        }
        $names = [];
        foreach ($options as $option) {
            if (
                ! is_array($option) || array_diff(array_keys($option), ['name', 'label', 'hint'])
                || ! is_string($option['name'] ?? null) || preg_match('/^[A-Za-z0-9_]{1,100}$/D', $option['name']) !== 1
                || ! is_string($option['label'] ?? null) || trim($option['label']) === ''
                || (isset($option['hint']) && ! is_string($option['hint']))
                || in_array($option['name'], $names, true)
            ) {
                $context->fail($field, 'expected unique names and nonempty labels');
            }
            $names[] = $option['name'];
        }
    }

    /** @param array<string, mixed> $value @return array<string, mixed> @since 4.14.0 */
    public static function terms(array $value, CompilationContext $context, string $field, bool $allowSelectAll): array
    {
        if (array_diff(array_keys($value), ['taxonomy', 'terms', 'selectAll'])) {
            $context->fail($field, 'unknown term selection field');
        }
        if (($value['selectAll'] ?? false) !== true && empty($value['terms'])) {
            $context->fail($field, 'provide at least one term or select all');
        }
        $taxonomy = $context->taxonomy($value['taxonomy'] ?? null, $field);
        $result = ['taxonomy' => $taxonomy];
        if (array_key_exists('terms', $value)) {
            if (! is_array($value['terms']) || ! array_is_list($value['terms'])) {
                $context->fail($field, 'expected a list of term IDs or slugs');
            }
            $result['terms'] = array_map(fn($term) => $context->term($term, $taxonomy, $field), $value['terms']);
        }
        if (array_key_exists('selectAll', $value)) {
            if (! $allowSelectAll || ! is_bool($value['selectAll'])) {
                $context->fail($field, 'selectAll is not available for this action');
            }
            $result['selectAll'] = $value['selectAll'] ? '1' : '0';
        }
        return $result;
    }

    /**
     * @return array{expression: string}
     * @since 4.13.0
     */
    public static function expression(
        mixed $value,
        CompilationContext $context,
        string $field,
        string $type = 'scalar',
        bool $allowEmpty = false
    ): array {
        if (is_array($value)) {
            return ['expression' => '{{' . $context->resolve($value, $type, $field) . '}}'];
        }
        if (! is_string($value) || (! $allowEmpty && trim($value) === '') || strlen($value) > 4000) {
            $context->fail($field, 'expected nonempty text, at most 4000 bytes');
        }
        $reference = '\{\{\s*([A-Za-z_][A-Za-z0-9_.]*)\s*\}\}';
        $pattern = '/' . $reference . '/';
        if ($type === 'email') {
            // Each recipient is either a literal address or exactly one email reference.
            foreach (explode(',', $value) as $email) {
                $email = trim($email);
                if (preg_match('/^' . $reference . '$/D', $email, $match) === 1) {
                    $context->resolve(['ref' => $match[1]], 'email', $field);
                } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $context->fail($field, 'invalid email address');
                }
            }
        }
        // Text may embed declared references as {{name}}; undeclared names and raw editor variables fail.
        if (str_contains($value, '{{') || str_contains($value, '}}')) {
            $leftover = preg_replace($pattern, '', $value);
            if (str_contains($leftover, '{{') || str_contains($leftover, '}}')) {
                $context->fail($field, 'use {{reference_name}} with a declared reference name');
            }
            $value = preg_replace_callback(
                $pattern,
                static fn (array $match): string => '{{' . $context->resolve(['ref' => $match[1]], 'scalar', $field) . '}}',
                $value
            );
        }
        return ['expression' => $value];
    }

    /**
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public static function duration(string $value, CompilationContext $context): array
    {
        if (preg_match('/^([1-9][0-9]{0,3}) (minute|hour|day|week|month)s?$/D', $value, $matches) !== 1) {
            $context->fail('for', 'expected a positive duration, such as "7 days"');
        }
        return [
            'whenToRun' => 'offset', 'dateSource' => 'step', 'recurrence' => 'single',
            'repeatUntil' => 'forever', 'repeatInterval' => 3600, 'repeatIntervalUnit' => 'seconds',
            'repeatTimes' => 1, 'unique' => true, 'priority' => 10,
            'dateOffset' => '+' . $matches[1] . ' ' . $matches[2] . ($matches[1] === '1' ? '' : 's'),
        ];
    }

    /**
     * @param array<string, mixed> $condition
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public static function condition(array $condition, CompilationContext $context): array
    {
        if (array_keys($condition) === ['all'] || array_keys($condition) === ['any']) {
            $key = array_key_first($condition);
            $items = $condition[$key];
            if (! is_array($items) || ! array_is_list($items) || $items === []) {
                $context->fail($key, 'expected a nonempty list of conditions');
            }
            $rules = [];
            $labels = [];
            foreach ($items as $item) {
                if (! is_array($item)) {
                    $context->fail($key, 'expected a condition');
                }
                $compiled = self::condition($item, $context);
                $rules[] = $compiled['json'];
                $labels[] = '(' . $compiled['natural'] . ')';
            }
            return ['json' => [$key === 'all' ? 'and' : 'or' => $rules],
                'natural' => implode($key === 'all' ? ' AND ' : ' OR ', $labels)];
        }
        $unknown = array_diff(array_keys($condition), ['left', 'op', 'right']);
        if ($unknown !== []) {
            $context->fail((string) reset($unknown), 'unknown condition field; expected only left, op, right');
        }
        foreach (['left', 'op', 'right'] as $key) {
            if (! array_key_exists($key, $condition)) {
                $context->fail($key, 'required condition field');
            }
        }
        $operators = ['eq' => '==', 'neq' => '!=', 'gt' => '>', 'gte' => '>=', 'lt' => '<', 'lte' => '<=',
            'contains' => 'contains', 'not_contains' => 'doesNotContain',
            'starts_with' => 'startsWith', 'ends_with' => 'endsWith'];
        $operator = is_string($condition['op']) ? ($operators[$condition['op']] ?? null) : null;
        if ($operator === null) {
            $context->fail('op', 'unknown comparison operator');
        }
        $type = $context->referenceType($condition['left'], 'left');
        $left = ['var' => $context->resolve($condition['left'], 'scalar', 'left')];
        $right = $condition['right'];
        if (is_array($right)) {
            $right = ['var' => $context->resolve($right, $type, 'right')];
        } else {
            $valid = match ($type) {
                'integer' => is_int($right),
                'boolean' => is_bool($right),
                default => is_string($right) && strlen($right) <= 4000,
            };
            if (! $valid || (is_string($right) && str_contains($right, '{{'))) {
                $context->fail('right', 'value must match the left reference type');
            }
        }
        return ['json' => [$operator => [$left, $right]],
            'natural' => $condition['left']['ref'] . ' ' . $operator . ' '
                . (is_array($condition['right']) ? $condition['right']['ref'] : (string) $condition['right'])];
    }
}
