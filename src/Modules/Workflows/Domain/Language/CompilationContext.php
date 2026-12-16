<?php

/**
 * Resolve typed references within a workflow compilation scope.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;

\defined('ABSPATH') || exit;

class CompilationContext
{
    /** @var array<string, array{type: string, variable: string}> */
    private array $references = [
        'site.admin_email' => ['type' => 'email', 'variable' => 'global.site.admin_email'],
        'workflow.current' => ['type' => 'workflow', 'variable' => 'global.workflow'],
    ];

    /**
     * Site capabilities and registered values are supplied at the application boundary.
     *
     * @param list<string> $postTypes
     * @param list<string> $postStatuses
     *
     * @since 4.13.0
     */
    public function __construct(
        private readonly array $postTypes,
        private readonly array $postStatuses,
        public readonly string $path = 'blueprint',
        private readonly array $userRoles = [],
        private readonly array $taxonomies = [],
        private readonly ?\Closure $termResolver = null
    ) {
    }

    /** @since 4.13.0 */
    public function at(string $path): self
    {
        $context = new self($this->postTypes, $this->postStatuses, $path, $this->userRoles, $this->taxonomies, $this->termResolver);
        $context->references = $this->references;
        return $context;
    }

    /** @since 4.13.0 */
    public function register(string $name, string $type, string $variable): void
    {
        if (isset($this->references[$name])) {
            $this->fail('id', 'duplicate reference name ' . $name);
        }
        $this->references[$name] = ['type' => $type, 'variable' => $variable];
    }

    /** @since 4.14.0 */
    public function role(mixed $role, string $field): string
    {
        if (! is_string($role) || ! in_array($role, $this->userRoles, true)) {
            $this->fail($field, 'unknown user role');
        }
        return $role;
    }

    /** @since 4.14.0 */
    public function taxonomy(mixed $taxonomy, string $field): string
    {
        if (! is_string($taxonomy) || ! in_array($taxonomy, $this->taxonomies, true)) {
            $this->fail($field, 'unknown taxonomy');
        }
        return $taxonomy;
    }

    /** @since 4.14.0 */
    public function term(mixed $term, string $taxonomy, string $field): int
    {
        if ((! is_int($term) && ! is_string($term)) || $this->termResolver === null) {
            $this->fail($field, 'unknown term');
        }
        $resolved = ($this->termResolver)($term, $taxonomy);
        if (! is_int($resolved) || $resolved < 1) {
            $this->fail($field, 'unknown term');
        }
        return $resolved;
    }

    /** @since 4.13.0 */
    public function resolve(mixed $value, string $type, string $field): string
    {
        if (! is_array($value) || array_keys($value) !== ['ref'] || ! is_string($value['ref'])) {
            $this->fail($field, 'expected {ref: name}');
        }
        $reference = $this->references[$value['ref']] ?? null;
        if ($reference === null) {
            $this->fail($field, 'unknown or out-of-scope reference ' . $value['ref']);
        }
        if (
            $type !== 'scalar' && $reference['type'] !== $type
            && ! ($type === 'post' && $reference['type'] === 'posts')
        ) {
            $this->fail($field, 'expected ' . $type . ' reference');
        }
        if (
            $type === 'scalar'
            && ! in_array($reference['type'], ['string', 'integer', 'email', 'boolean', 'datetime'], true)
        ) {
            $this->fail($field, 'expected scalar reference');
        }
        return $reference['variable'];
    }

    /** @since 4.13.0 */
    public function referenceType(mixed $value, string $field): string
    {
        $this->resolve($value, 'scalar', $field);
        return $this->references[$value['ref']]['type'];
    }

    /**
     * @param array<mixed> $values
     * @return list<string>
     * @since 4.13.0
     */
    public function postTypes(array $values): array
    {
        if ($values === [] || ! array_is_list($values)) {
            $this->fail('post_types', 'expected a nonempty list');
        }
        foreach ($values as $value) {
            if (! is_string($value) || ! in_array($value, $this->postTypes, true)) {
                $this->fail('post_types', 'unknown post type');
            }
        }
        return array_values(array_unique($values));
    }

    /**
     * WordPress bookkeeping statuses are never workflow targets, even when a caller lists them.
     *
     * @since 4.13.0
     */
    public static function isInternalStatus(string $status): bool
    {
        return in_array($status, ['auto-draft', 'inherit'], true) || str_starts_with($status, 'request-');
    }

    /** @since 4.13.0 */
    public function status(mixed $value): string
    {
        if (! is_string($value) || ! in_array($value, $this->postStatuses, true) || self::isInternalStatus($value)) {
            $this->fail('status', 'unknown post status');
        }
        return $value;
    }

    /** @since 4.13.0 */
    public function fail(string $field, string $message): never
    {
        throw new InvalidArgumentException($this->path . ($field === '' ? '' : '.' . $field) . ': ' . $message);
    }
}
