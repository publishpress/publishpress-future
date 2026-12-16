<?php

/**
 * Describe what differs between two native workflow graphs, for the proposal review card.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

\defined('ABSPATH') || exit;

class FlowChanges
{
    /**
     * Nodes are matched by native id, which edits keep for untouched steps.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @param array<string, string> $labels Step label by native step name, such as "Send email".
     * @return list<array<string, mixed>>
     * @since 4.13.0
     */
    public function describe(array $before, array $after, array $labels = []): array
    {
        $old = array_column((array) ($before['nodes'] ?? []), null, 'id');
        $new = array_column((array) ($after['nodes'] ?? []), null, 'id');
        $changes = [];
        foreach ($new as $id => $node) {
            if (! isset($old[$id])) {
                $changes[] = $this->entry('add', $node, $labels);
                continue;
            }
            $params = $this->changedSettings(
                (array) ($old[$id]['data']['settings'] ?? []),
                (array) ($node['data']['settings'] ?? [])
            );
            if ($params !== []) {
                $changes[] = $this->entry('update', $node, $labels) + ['params' => $params];
            }
        }
        foreach ($old as $id => $node) {
            if (! isset($new[$id])) {
                $changes[] = $this->entry('remove', $node, $labels);
            }
        }
        if ($changes === [] && $this->edges($before) !== $this->edges($after)) {
            $changes[] = ['op' => 'connections'];
        }
        return $changes;
    }

    /**
     * @param array<string, mixed> $node
     * @param array<string, string> $labels
     * @return array<string, mixed>
     * @since 4.13.0
     */
    private function entry(string $op, array $node, array $labels): array
    {
        $name = (string) ($node['data']['name'] ?? '');
        return ['op' => $op, 'name' => $labels[$name] ?? $name, 'slug' => (string) ($node['data']['slug'] ?? '')];
    }

    /**
     * Empty values count as missing, so regenerated defaults do not look like edits.
     *
     * @param array<mixed> $old
     * @param array<mixed> $new
     * @return list<string>
     * @since 4.13.0
     */
    private function changedSettings(array $old, array $new): array
    {
        $changed = [];
        foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $key) {
            if ($this->normalize($old[$key] ?? null) !== $this->normalize($new[$key] ?? null)) {
                $changed[] = (string) $key;
            }
        }
        return $changed;
    }

    /** @since 4.13.0 */
    private function normalize(mixed $value): string
    {
        $clean = static function (mixed $item) use (&$clean): mixed {
            if (! is_array($item)) {
                return $item;
            }
            $item = array_map($clean, $item);
            $item = array_filter($item, static fn($entry): bool => $entry !== null && $entry !== '' && $entry !== []);
            if (! array_is_list($item)) {
                ksort($item);
            }
            return $item;
        };
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Pure comparison key.
        return (string) json_encode($clean($value));
    }

    /**
     * @param array<string, mixed> $flow
     * @return list<string>
     * @since 4.13.0
     */
    private function edges(array $flow): array
    {
        $edges = array_map(
            static fn(array $edge): string => ($edge['source'] ?? '') . '|' . ($edge['sourceHandle'] ?? '') . '|'
                . ($edge['target'] ?? ''),
            array_filter((array) ($flow['edges'] ?? []), 'is_array')
        );
        sort($edges);
        return $edges;
    }
}
