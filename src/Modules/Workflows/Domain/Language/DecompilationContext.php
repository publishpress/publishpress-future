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
    /** @param array<string, string> $references @since 4.13.0 */
    public function __construct(private readonly array $references)
    {
    }

    /** @return array{ref: string} @since 4.13.0 */
    public function reference(mixed $variable): array
    {
        if (! is_string($variable) || ! isset($this->references[$variable])) {
            throw new InvalidArgumentException('workflow: variable cannot be represented by a blueprint reference');
        }
        return ['ref' => $this->references[$variable]];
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

    /** @param array<string, mixed> $value @return array<string, mixed> @since 4.13.0 */
    public function condition(array $value): array
    {
        $operators = ['==' => 'eq', '!=' => 'neq', '>' => 'gt', '>=' => 'gte', '<' => 'lt', '<=' => 'lte'];
        $operator = array_key_first($value);
        $operands = $value[$operator] ?? null;
        if (count($value) !== 1 || ! isset($operators[$operator]) || ! is_array($operands)
            || ! array_is_list($operands) || count($operands) !== 2
            || ! is_array($operands[0]) || array_keys($operands[0]) !== ['var']) {
            throw new InvalidArgumentException('workflow: condition cannot be represented in a blueprint');
        }
        $right = $operands[1];
        if (is_array($right)) {
            if (array_keys($right) !== ['var']) {
                throw new InvalidArgumentException('workflow: unsupported condition operand');
            }
            $right = $this->reference($right['var']);
        }
        return ['left' => $this->reference($operands[0]['var']), 'op' => $operators[$operator], 'right' => $right];
    }
}
