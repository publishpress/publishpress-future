<?php

/**
 * Apply targeted edit operations to a workflow blueprint.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;

\defined('ABSPATH') || exit;

class WorkflowOperations
{
    private const MAX_OPERATIONS = 32;

    /** @var list<array<string, mixed>> */
    private array $changes = [];

    /** @var array<string, string> */
    private array $labels = [];

    /**
     * Structured description of what the last apply() did, for the review card.
     *
     * @return list<array<string, mixed>>
     * @since 4.13.0
     */
    public function getChanges(): array
    {
        return $this->changes;
    }

    /**
     * Steps are addressed by the id shown in the current blueprint. The result is still compiled and validated.
     *
     * @param array<string, mixed> $blueprint
     * @param array<string, mixed> $document Parsed `operations` document.
     * @param array<string, string> $labels Visible editor name of each blueprint id.
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public function apply(array $blueprint, array $document, array $labels = []): array
    {
        $this->changes = [];
        $this->labels = $labels;
        $this->only($document, ['operations', 'title', 'description'], 'operations');
        $operations = $document['operations'] ?? null;
        if (
            ! is_array($operations) || ! array_is_list($operations)
            || count($operations) > self::MAX_OPERATIONS
        ) {
            $this->fail('operations', 'expected 0-' . self::MAX_OPERATIONS . ' operations');
        }
        $original = $blueprint;
        foreach ($operations as $index => $operation) {
            $at = 'operations[' . $index . ']';
            if (! is_array($operation) || array_is_list($operation)) {
                $this->fail($at, 'expected a mapping');
            }
            match ($operation['op'] ?? null) {
                'add' => $this->add($blueprint, $operation, $at),
                'update' => $this->update($blueprint, $operation, $at),
                'replace' => $this->replace($blueprint, $operation, $at),
                'remove' => $this->remove($blueprint, $operation, $at),
                default => $this->fail($at . '.op', 'expected add, update, replace or remove, got ' . $this->quote($operation['op'] ?? null)),
            };
        }
        foreach (['title', 'description'] as $field) {
            if (array_key_exists($field, $document)) {
                // A null description clears it; a title cannot be cleared. The compiler validates the text.
                if ($document[$field] === null) {
                    if ($field === 'description') {
                        unset($blueprint['description']);
                    }
                    continue;
                }
                $blueprint[$field] = $document[$field];
            }
        }
        if ($operations === [] && $blueprint === $original) {
            // Renaming the workflow or changing its description needs no step operations, but a change must change something.
            $this->fail('operations', 'expected 1-' . self::MAX_OPERATIONS
                . ' operations, or a new title or description');
        }
        return $blueprint;
    }

    /**
     * @param array<string, mixed> $blueprint
     * @param array<string, mixed> $operation
     * @since 4.13.0
     */
    private function add(array &$blueprint, array $operation, string $at): void
    {
        $this->only($operation, ['op', 'after', 'into', 'branch', 'at', 'step'], $at);
        $step = $this->step($operation['step'] ?? null, $at . '.step');
        $index = null;
        if (isset($operation['after'])) {
            if ($this->isTrigger($blueprint, $operation['after'])) {
                $listPath = ['steps'];
                $index = 0;
            } else {
                $path = $this->find($blueprint, $operation['after'], $at . '.after');
                $listPath = array_slice($path, 0, -1);
                $index = end($path) + 1;
            }
        } elseif (isset($operation['into'])) {
            $path = $this->isTrigger($blueprint, $operation['into'])
                ? ['trigger'] : $this->find($blueprint, $operation['into'], $at . '.into');
            $node = $this->reference($blueprint, $path);
            $branch = $operation['branch'] ?? null;
            if (isset($node['if']) && in_array($branch, ['then', 'else'], true)) {
                $listPath = array_merge($path, [$branch]);
            } elseif ((isset($node['keep']) || isset($node['type'])) && is_string($branch) && $branch !== '') {
                $listPath = array_merge($path, ['branches', $branch]);
            } else {
                $this->fail($at . '.branch', 'expected then or else of a condition, or an output of an existing step');
            }
            $index = ($operation['at'] ?? 'end') === 'start' ? 0 : null;
        } else {
            $this->fail($at, 'expected after or into');
        }
        $this->changes[] = ['op' => 'add', 'step' => $this->kind($step),
            'where' => isset($operation['after']) ? 'after' : 'into',
            'target' => $this->target($blueprint, $operation['after'] ?? $operation['into']),
            'branch' => $operation['branch'] ?? null];
        $list = &$this->reference($blueprint, $listPath);
        if ($list === null) {
            $list = [];
        }
        if (! is_array($list) || ! array_is_list($list)) {
            $this->fail($at, 'target is not a sequence');
        }
        array_splice($list, $index ?? count($list), 0, [$step]);
    }

    /**
     * @param array<string, mixed> $blueprint
     * @param array<string, mixed> $operation
     * @since 4.13.0
     */
    private function update(array &$blueprint, array $operation, string $at): void
    {
        $this->only($operation, ['op', 'id', 'with'], $at);
        $with = $operation['with'] ?? null;
        if (! is_array($with) || ($with !== [] && array_is_list($with))) {
            $this->fail($at . '.with', 'expected parameter mapping');
        }
        if ($this->isTrigger($blueprint, $operation['id'] ?? null)) {
            if (isset($blueprint['trigger']['keep'])) {
                $this->fail($at . '.id', 'this existing trigger cannot be edited by AI; replace it instead');
            }
            $node = &$blueprint['trigger'];
            $key = 'with';
        } else {
            $path = $this->find($blueprint, $operation['id'] ?? null, $at . '.id');
            $node = &$this->reference($blueprint, $path);
            if (isset($node['keep'])) {
                $this->fail($at . '.id', 'this existing step cannot be edited by AI');
            }
            $key = isset($node['if']) ? 'if' : 'with';
        }
        $this->changes[] = ['op' => 'update', 'target' => $this->target($blueprint, $operation['id']),
            'params' => array_map('strval', array_keys($with))];
        $current = is_array($node[$key] ?? null) ? $node[$key] : [];
        foreach ($with as $name => $value) {
            if ($value === null) {
                unset($current[$name]);
            } else {
                $current[$name] = $value;
            }
        }
        $node[$key] = $current;
    }

    /**
     * @param array<string, mixed> $blueprint
     * @param array<string, mixed> $operation
     * @since 4.13.0
     */
    private function replace(array &$blueprint, array $operation, string $at): void
    {
        $this->only($operation, ['op', 'id', 'step'], $at);
        $step = $this->step($operation['step'] ?? null, $at . '.step');
        if ($this->isTrigger($blueprint, $operation['id'] ?? null)) {
            // A workflow has exactly one trigger; replacing it changes when the workflow starts.
            $this->changes[] = ['op' => 'replace', 'step' => $this->kind($step),
                'target' => $this->target($blueprint, $operation['id'])];
            $blueprint['trigger'] = $step;
            return;
        }
        $this->splice($blueprint, $operation['id'] ?? null, [$step], $at, ['op' => 'replace', 'step' => $this->kind($step)]);
    }

    /**
     * @param array<string, mixed> $blueprint
     * @param array<string, mixed> $operation
     * @since 4.13.0
     */
    private function remove(array &$blueprint, array $operation, string $at): void
    {
        $this->only($operation, ['op', 'id'], $at);
        $this->splice($blueprint, $operation['id'] ?? null, [], $at, ['op' => 'remove']);
    }

    /**
     * @param array<string, mixed> $blueprint
     * @param list<array<string, mixed>> $replacement
     * @param array<string, mixed> $change
     * @since 4.13.0
     */
    private function splice(array &$blueprint, mixed $id, array $replacement, string $at, array $change): void
    {
        if ($this->isTrigger($blueprint, $id)) {
            $this->fail($at . '.id', 'the trigger cannot be removed; replace or update it instead');
        }
        $path = $this->find($blueprint, $id, $at . '.id');
        $this->changes[] = $change + ['target' => $this->target($blueprint, $id)];
        $list = &$this->reference($blueprint, array_slice($path, 0, -1));
        array_splice($list, (int) end($path), 1, $replacement);
    }

    /**
     * @param array<string, mixed> $blueprint
     * @return list<string|int>
     * @since 4.13.0
     */
    private function find(array $blueprint, mixed $id, string $at): array
    {
        $path = is_string($id) && $id !== '' ? $this->locate($blueprint['steps'] ?? [], $id, ['steps']) : null;
        if ($path === null && is_string($id) && $id !== '') {
            foreach ($blueprint['trigger']['branches'] ?? [] as $handle => $steps) {
                if (is_array($steps)) {
                    $path = $this->locate($steps, $id, ['trigger', 'branches', $handle]);
                    if ($path !== null) {
                        break;
                    }
                }
            }
        }
        if ($path === null) {
            $this->fail($at, 'unknown step id');
        }
        return $path;
    }

    /**
     * @param array<mixed> $steps
     * @param list<string|int> $path
     * @return list<string|int>|null
     * @since 4.13.0
     */
    private function locate(array $steps, string $id, array $path): ?array
    {
        foreach ($steps as $index => $step) {
            if (! is_array($step)) {
                continue;
            }
            $here = array_merge($path, [$index]);
            if (($step['id'] ?? $step['keep'] ?? null) === $id) {
                return $here;
            }
            $lists = [];
            foreach (['then', 'else'] as $branch) {
                $lists[$branch] = $step[$branch] ?? null;
            }
            foreach (is_array($step['branches'] ?? null) ? $step['branches'] : [] as $handle => $list) {
                $lists['branches.' . $handle] = $list;
            }
            foreach ($lists as $name => $list) {
                if (! is_array($list)) {
                    continue;
                }
                $branchPath = str_starts_with((string) $name, 'branches.')
                    ? [...$here, 'branches', substr((string) $name, 9)] : [...$here, $name];
                $found = $this->locate($list, $id, $branchPath);
                if ($found !== null) {
                    return $found;
                }
            }
        }
        return null;
    }

    /**
     * @param array<string, mixed> $blueprint
     * @param list<string|int> $path
     * @since 4.13.0
     */
    private function &reference(array &$blueprint, array $path): mixed
    {
        $reference = &$blueprint;
        foreach ($path as $key) {
            if (! is_array($reference)) {
                $this->fail('operations', 'invalid step location');
            }
            $reference = &$reference[$key];
        }
        return $reference;
    }

    /**
     * @param array<string, mixed> $step
     * @since 4.13.0
     */
    private function kind(array $step): string
    {
        return isset($step['if']) ? 'condition' : (isset($step['keep']) ? 'existing' : (string) ($step['type'] ?? 'step'));
    }

    /**
     * @param array<string, mixed> $blueprint
     * @return array{kind: string, label: string}
     * @since 4.13.0
     */
    private function target(array $blueprint, mixed $id): array
    {
        $id = (string) $id;
        if ($this->isTrigger($blueprint, $id)) {
            $id = (string) ($blueprint['trigger']['id'] ?? $blueprint['trigger']['keep'] ?? 'trigger');
            return ['kind' => 'trigger', 'label' => $this->labels[$id] ?? $id];
        }
        $node = $this->reference($blueprint, $this->find($blueprint, $id, 'operations'));
        return ['kind' => $this->kind(is_array($node) ? $node : []), 'label' => $this->labels[$id] ?? $id];
    }

    /** @param array<string, mixed> $blueprint @since 4.13.0 */
    private function isTrigger(array $blueprint, mixed $id): bool
    {
        return is_string($id)
            && ($id === 'trigger' || $id === ($blueprint['trigger']['id'] ?? $blueprint['trigger']['keep'] ?? null));
    }

    /** @return array<string, mixed> @since 4.13.0 */
    private function step(mixed $step, string $at): array
    {
        if (! is_array($step) || array_is_list($step)) {
            $this->fail($at, 'expected a step mapping');
        }
        return $step;
    }

    /**
     * @param array<string, mixed> $value
     * @param list<string> $allowed
     * @since 4.13.0
     */
    private function only(array $value, array $allowed, string $at): void
    {
        foreach (array_diff(array_keys($value), $allowed) as $key) {
            $this->fail($at . '.' . $key, 'unknown field');
        }
    }

    /** @since 4.13.0 */
    private function quote(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : gettype($value);
        return '"' . substr(preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '', 0, 40) . '"';
    }

    /** @since 4.13.0 */
    private function fail(string $at, string $message): never
    {
        throw new InvalidArgumentException($at . ': ' . $message);
    }
}
