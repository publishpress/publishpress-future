<?php

/**
 * Translate native variables and fields into typed blueprint references.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;

\defined('ABSPATH') || exit;

class DecompilationContext
{
    /**
     * @param array<string, string> $references Blueprint reference names by native variable.
     * @param list<string> $emailReferences Names of the references that hold an email address.
     * @since 4.13.0
     */
    public function __construct(private readonly array $references, private readonly array $emailReferences = [])
    {
    }

    /** @since 4.14.0 */
    public function withReferences(array $references): self
    {
        return new self($references + $this->references, $this->emailReferences);
    }

    /** @return array{ref: string} @since 4.13.0 */
    public function reference(mixed $variable): array
    {
        if (! is_string($variable) || ! isset($this->references[$variable])) {
            throw new InvalidArgumentException('workflow: variable cannot be represented by a blueprint reference');
        }
        return ['ref' => $this->references[$variable]];
    }

    /** @return array{ref: string} @since 4.14.0 */
    public function userQuery(mixed $value): array
    {
        if (! is_array($value) || ($value['userSource'] ?? 'input') !== 'input') {
            throw new InvalidArgumentException('workflow: user selection cannot be represented as a reference');
        }
        return $this->reference($value['variable'] ?? null);
    }

    /** @return array<string, mixed> @since 4.14.0 */
    public function terms(mixed $value): array
    {
        if (! is_array($value) || ! is_string($value['taxonomy'] ?? null)) {
            throw new InvalidArgumentException('workflow: invalid taxonomy selection');
        }
        $result = ['taxonomy' => $value['taxonomy']];
        if (array_key_exists('terms', $value)) {
            if (! is_array($value['terms']) || ! array_is_list($value['terms'])) {
                throw new InvalidArgumentException('workflow: invalid taxonomy terms');
            }
            $result['terms'] = $value['terms'];
        }
        if (array_key_exists('selectAll', $value)) {
            if (! in_array($value['selectAll'], ['0', '1', false, true], true)) {
                throw new InvalidArgumentException('workflow: invalid select all value');
            }
            $result['selectAll'] = $value['selectAll'] === '1' || $value['selectAll'] === true;
        }
        return $result;
    }

    /** @return string|array{ref: string} @since 4.13.0 */
    public function expression(mixed $value): string|array
    {
        if (! is_string($value)) {
            throw new InvalidArgumentException('workflow: expected a native expression');
        }
        if (preg_match('/^\{\{([^{}]+)\}\}$/D', $value, $match) === 1) {
            return $this->reference($match[1]);
        }
        if (str_contains($value, '{{') || str_contains($value, '}}')) {
            $pattern = '/\{\{\s*([^{}\s]+)\s*\}\}/';
            $leftover = preg_replace($pattern, '', $value);
            if (str_contains($leftover, '{{') || str_contains($leftover, '}}')) {
                throw new InvalidArgumentException('workflow: mixed expressions cannot be represented in a blueprint');
            }
            $text = preg_replace_callback(
                $pattern,
                fn (array $match): string => '{{' . $this->reference($match[1])['ref'] . '}}',
                $value
            );
            return $text;
        }
        return $value;
    }

    /**
     * Reject recipients the compiler would not accept, so the step is kept unchanged instead.
     *
     * @return string|array{ref: string}
     * @since 4.13.0
     */
    public function recipients(mixed $value): string|array
    {
        $result = $this->expression($value);
        foreach (is_array($result) ? ['{{' . $result['ref'] . '}}'] : explode(',', $result) as $recipient) {
            $recipient = trim($recipient);
            $valid = preg_match('/^\{\{([^{}]+)\}\}$/D', $recipient, $match) === 1
                ? in_array($match[1], $this->emailReferences, true)
                : filter_var($recipient, FILTER_VALIDATE_EMAIL) !== false;
            if (! $valid) {
                throw new InvalidArgumentException('workflow: recipient cannot be represented in a blueprint');
            }
        }
        return $result;
    }

    /** @return array<string, mixed> @since 4.13.0 */
    public function condition(mixed $value): array
    {
        if (! is_array($value)) {
            throw new InvalidArgumentException('workflow: condition does not contain a rule');
        }
        if (count($value) === 1 && (isset($value['and']) || isset($value['or']))) {
            $key = isset($value['and']) ? 'and' : 'or';
            if (! is_array($value[$key]) || ! array_is_list($value[$key]) || $value[$key] === []) {
                throw new InvalidArgumentException('workflow: empty condition group cannot be represented');
            }
            $rules = [];
            foreach ($value[$key] as $rule) {
                if (! is_array($rule)) {
                    throw new InvalidArgumentException('workflow: invalid condition group');
                }
                $rules[] = $this->condition($rule);
            }
            return [$key === 'and' ? 'all' : 'any' => $rules];
        }
        $operators = ['==' => 'eq', '!=' => 'neq', '>' => 'gt', '>=' => 'gte', '<' => 'lt', '<=' => 'lte',
            'contains' => 'contains', 'doesNotContain' => 'not_contains',
            'startsWith' => 'starts_with', 'endsWith' => 'ends_with'];
        $operator = array_key_first($value);
        $operands = $value[$operator] ?? null;
        if (
            count($value) !== 1 || ! isset($operators[$operator]) || ! is_array($operands)
            || ! array_is_list($operands) || count($operands) !== 2
            || ! is_array($operands[0]) || array_keys($operands[0]) !== ['var']
        ) {
            throw new InvalidArgumentException('workflow: condition cannot be represented in a blueprint');
        }
        $right = $operands[1];
        if (is_array($right)) {
            if (array_keys($right) !== ['var']) {
                throw new InvalidArgumentException('workflow: unsupported condition operand');
            }
            $right = $this->reference($this->conditionVariable($right['var']));
        }
        return ['left' => $this->reference($this->conditionVariable($operands[0]['var'])),
            'op' => $operators[$operator], 'right' => $right];
    }

    /** @since 4.14.0 */
    private function conditionVariable(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^\{\{\s*([^{}\s]+)\s*\}\}$/D', $value, $match) === 1
            ? $match[1] : $value;
    }
}
