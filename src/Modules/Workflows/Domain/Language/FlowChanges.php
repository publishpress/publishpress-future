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
    private const MAX_VALUE_LENGTH = 300;

    private const PAUSING_STEPS = [
        'advanced/core.schedule', 'advanced/user-interaction',
        'advanced/core.send-choice-email', 'action/core.send-in-site-notification',
    ];

    /**
     * Nodes are matched by native id, which edits keep for untouched steps. Values are computed from the
     * compiled graphs, never from the model's own summary, and are plain text for the review card. Connections
     * are compared by both endpoints and both handles; their order and the layout are ignored.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @param array<string, string> $labels Step label by native step name, such as "Send email".
     * @param list<string> $siteDomains Email domains that belong to this site; other addresses are external.
     * @return list<array<string, mixed>>
     * @since 4.13.0
     */
    public function describe(array $before, array $after, array $labels = [], array $siteDomains = [], array $risks = []): array
    {
        $old = array_column((array) ($before['nodes'] ?? []), null, 'id');
        $new = array_column((array) ($after['nodes'] ?? []), null, 'id');
        $known = $this->recipients($old);
        // Where each new step runs, including which branch, without looking through other new steps.
        $placement = $this->incoming($after, $new);
        $changes = [];
        foreach ($new as $id => $node) {
            $settings = (array) ($node['data']['settings'] ?? []);
            if (! isset($old[$id])) {
                $fields = [];
                foreach ($settings as $key => $value) {
                    if ($this->normalize($value) !== 'null') {
                        $fields[] = ['name' => (string) $key, 'after' => $this->display($value)];
                    }
                }
                if (($placement[$id] ?? []) !== []) {
                    $fields[] = ['name' => 'follows', 'after' => $this->sources($placement[$id], $new, $labels)];
                }
                $changes[] = $this->entry('add', $node, $labels) + ['fields' => $fields]
                    + $this->recipientNotes(null, $settings, $known, $siteDomains)
                    + $this->riskNote($node, $risks);
                continue;
            }
            $previous = (array) ($old[$id]['data']['settings'] ?? []);
            $params = $this->changedSettings($previous, $settings);
            if ($params !== []) {
                $fields = array_map(fn(string $key): array => ['name' => $key,
                    'before' => $this->display($previous[$key] ?? null),
                    'after' => $this->display($settings[$key] ?? null)], $params);
                $changes[] = $this->entry('update', $node, $labels) + ['params' => $params, 'fields' => $fields]
                    + $this->recipientNotes($previous, $settings, $known, $siteDomains)
                    + $this->riskNote($node, $risks);
            }
        }
        foreach ($old as $id => $node) {
            if (! isset($new[$id])) {
                $entry = $this->entry('remove', $node, $labels);
                if (in_array($node['data']['name'] ?? '', self::PAUSING_STEPS, true)) {
                    $entry['risk'] = sprintf(
                        /* translators: %s: workflow step name. */
                        __('Pending runs or old links for %s may no longer resume.', 'post-expirator'),
                        $node['data']['slug'] ?? $node['data']['name']
                    );
                }
                $changes[] = $entry;
            }
        }
        // Connections are compared on their own, so a settings edit cannot hide that a step moved to another branch.
        array_push($changes, ...$this->rewiring($before, $after, $old, $new, $labels));
        if ($changes === [] && $this->edges($before) !== $this->edges($after)) {
            $changes[] = ['op' => 'connections'];
        }
        if ($changes !== []) {
            $warnings = [];
            foreach ($new as $id => $node) {
                $name = $node['data']['name'] ?? '';
                $slug = $node['data']['slug'] ?? $name;
                if (
                    isset($old[$id]) && in_array($name, self::PAUSING_STEPS, true)
                ) {
                    $oldOptions = $old[$id]['data']['settings']['options'] ?? null;
                    $newOptions = $node['data']['settings']['options'] ?? null;
                    if (
                        $this->normalize($oldOptions) !== $this->normalize($newOptions)
                        || $this->downstream($before, (string) $id) !== $this->downstream($after, (string) $id)
                    ) {
                        $warnings[] = sprintf(
                            /* translators: %s: workflow step name. */
                            __('Pending runs or old links for %s may continue with the new behavior.', 'post-expirator'),
                            $slug
                        );
                    }
                }
                $secondary = match ($name) {
                    'action/core.send-in-site-notification' => 'read',
                    'trigger/core.cron-schedule' => 'finished',
                    default => null,
                };
                if ($secondary !== null) {
                    $beforeJoins = $this->sharedDescendants($before, (string) $id, $secondary);
                    $afterJoins = $this->sharedDescendants($after, (string) $id, $secondary);
                    if (array_diff($afterJoins, $beforeJoins) !== []) {
                        $warnings[] = sprintf(
                            /* translators: %s: workflow step name. */
                            __('Both outputs of %s may run, so their shared steps may run more than once.', 'post-expirator'),
                            $slug
                        );
                    }
                }
            }
            if ($warnings !== []) {
                $changes[0]['risk'] = trim(($changes[0]['risk'] ?? '') . ' ' . implode(' ', array_unique($warnings)));
            }
        }
        return $changes;
    }

    /** @return list<string> @since 4.14.0 */
    private function reachable(array $flow, string $id, ?string $handle = null): array
    {
        $queue = [];
        foreach ($flow['edges'] ?? [] as $edge) {
            if (($edge['source'] ?? null) === $id && ($handle === null || ($edge['sourceHandle'] ?? null) === $handle)) {
                $queue[] = (string) $edge['target'];
            }
        }
        $seen = [];
        while ($queue !== []) {
            $next = array_shift($queue);
            if (isset($seen[$next])) {
                continue;
            }
            $seen[$next] = true;
            foreach ($flow['edges'] ?? [] as $edge) {
                if (($edge['source'] ?? null) === $next) {
                    $queue[] = (string) $edge['target'];
                }
            }
        }
        return array_keys($seen);
    }

    /** @since 4.14.0 */
    private function downstream(array $flow, string $id): string
    {
        $reachable = $this->reachable($flow, $id);
        sort($reachable);
        $nodes = array_column((array) ($flow['nodes'] ?? []), null, 'id');
        $details = [];
        foreach ($reachable as $target) {
            $details[$target] = $nodes[$target]['data']['settings'] ?? [];
        }
        $edges = [];
        foreach ($flow['edges'] ?? [] as $edge) {
            if (($edge['source'] ?? null) === $id || in_array($edge['source'] ?? null, $reachable, true)) {
                $edges[] = [$edge['source'] ?? '', $edge['sourceHandle'] ?? '', $edge['target'] ?? '', $edge['targetHandle'] ?? ''];
            }
        }
        sort($edges);
        return $this->normalize([$details, $edges]);
    }

    /** @return list<string> @since 4.14.0 */
    private function sharedDescendants(array $flow, string $id, string $secondary): array
    {
        return array_values(array_intersect($this->reachable($flow, $id, 'output'), $this->reachable($flow, $id, $secondary)));
    }

    /** @since 4.14.0 */
    private function riskNote(array $node, array $risks): array
    {
        $risk = $risks[$node['data']['name'] ?? ''] ?? null;
        return is_string($risk) && $risk !== '' ? ['risk' => $risk] : [];
    }

    /**
     * The workflow's own title and description, as proposed, for the review card.
     *
     * @param array{title?: string, description?: string} $before
     * @param array{title?: string, description?: string} $after
     * @return list<array<string, mixed>> One "workflow" entry when either changed.
     * @since 4.13.0
     */
    public function describeDetails(array $before, array $after): array
    {
        $fields = [];
        foreach (['title', 'description'] as $name) {
            $old = trim((string) ($before[$name] ?? ''));
            $new = trim((string) ($after[$name] ?? ''));
            if ($old !== $new) {
                $fields[] = ['name' => $name, 'before' => $this->clip($old), 'after' => $this->clip($new)];
            }
        }
        return $fields === [] ? [] : [['op' => 'workflow', 'fields' => $fields]];
    }

    /**
     * Existing steps that now run after different steps or branches. Steps added or removed in between are
     * looked through, so inserting a step before another one is shown as the new step only.
     *
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     * @param array<string, array<string, mixed>> $old
     * @param array<string, array<string, mixed>> $new
     * @param array<string, string> $labels
     * @return list<array<string, mixed>>
     * @since 4.13.0
     */
    private function rewiring(array $before, array $after, array $old, array $new, array $labels): array
    {
        $oldIncoming = $this->incoming($before, $new);
        $newIncoming = $this->incoming($after, $old);
        $changes = [];
        foreach ($new as $id => $node) {
            if (! isset($old[$id])) {
                continue;
            }
            $previous = $oldIncoming[$id] ?? [];
            $current = $newIncoming[$id] ?? [];
            if ($previous === $current) {
                continue;
            }
            $changes[] = $this->entry('connect', $node, $labels) + ['fields' => [['name' => 'follows',
                'before' => $this->sources($previous, $old, $labels),
                'after' => $this->sources($current, $new, $labels)]]];
        }
        return $changes;
    }

    /**
     * What each step runs after: source step, its output handle, and the input handle it arrives at. A source
     * that is not in the other graph is replaced by what it runs after.
     *
     * @param array<string, mixed> $flow
     * @param array<string, array<string, mixed>> $other Nodes of the other graph, by id.
     * @return array<string, list<string>> Sorted "source|output|input" keys by target id.
     * @since 4.13.0
     */
    private function incoming(array $flow, array $other): array
    {
        $edges = [];
        foreach (array_filter((array) ($flow['edges'] ?? []), 'is_array') as $edge) {
            $edges[(string) ($edge['target'] ?? '')][] = [(string) ($edge['source'] ?? ''),
                (string) ($edge['sourceHandle'] ?? ''), (string) ($edge['targetHandle'] ?? '')];
        }
        $resolve = static function (string $source, string $handle, array $seen) use (&$resolve, $edges, $other): array {
            if (isset($other[$source]) || isset($seen[$source])) {
                return [$source . '|' . $handle];
            }
            $seen[$source] = true;
            $found = [];
            foreach ($edges[$source] ?? [] as [$from, $output]) {
                array_push($found, ...$resolve($from, $output, $seen));
            }
            return $found;
        };
        $incoming = [];
        foreach ($edges as $target => $list) {
            $keys = [];
            foreach ($list as [$source, $output, $input]) {
                foreach ($resolve($source, $output, []) as $key) {
                    $keys[] = $key . '|' . $input;
                }
            }
            $keys = array_values(array_unique($keys));
            sort($keys);
            $incoming[$target] = $keys;
        }
        return $incoming;
    }

    /**
     * Plain text for what a step runs after, such as "Condition (conditionalSplit1): true".
     *
     * @param list<string> $keys
     * @param array<string, array<string, mixed>> $nodes
     * @param array<string, string> $labels
     * @since 4.13.0
     */
    private function sources(array $keys, array $nodes, array $labels): string
    {
        $parts = [];
        foreach ($keys as $key) {
            [$source, $output, $input] = explode('|', $key) + ['', '', ''];
            $node = $nodes[$source] ?? ['data' => ['name' => $source]];
            $step = $this->entry('connect', $node, $labels);
            $text = $step['slug'] !== '' ? $step['name'] . ' (' . $step['slug'] . ')' : $step['name'];
            if ($output !== '' && $output !== 'output') {
                $text .= ': ' . $output;
            }
            if ($input !== '' && $input !== 'input') {
                $text .= ' → ' . $input;
            }
            $parts[] = $text;
        }
        return $this->clip(implode('; ', $parts));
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
     * Flag a changed recipient, and list addresses the workflow did not email before.
     *
     * @param array<mixed>|null $previous Settings before the change; null for a new step.
     * @param array<mixed> $settings
     * @param array<string, true> $known Addresses the current workflow already emails.
     * @param list<string> $siteDomains
     * @return array<string, mixed>
     * @since 4.13.0
     */
    private function recipientNotes(?array $previous, array $settings, array $known, array $siteDomains): array
    {
        $changed = [];
        foreach (['recipient', 'responders', 'emailTo'] as $field) {
            if (
                array_key_exists($field, $settings)
                && ($previous === null || $this->normalize($previous[$field] ?? null) !== $this->normalize($settings[$field]))
            ) {
                $changed[] = $settings[$field];
            }
        }
        if ($changed === []) {
            return [];
        }
        $notes = ['recipientChanged' => true, 'newRecipients' => []];
        $addresses = [];
        foreach ($changed as $value) {
            $addresses = array_merge($addresses, $this->addresses($value));
        }
        foreach (array_unique($addresses) as $address) {
            if (isset($known[$address])) {
                continue;
            }
            $domain = substr($address, (int) strrpos($address, '@') + 1);
            $internal = false;
            foreach ($siteDomains as $siteDomain) {
                $siteDomain = strtolower(trim($siteDomain));
                if ($siteDomain !== '' && ($domain === $siteDomain || str_ends_with($domain, '.' . $siteDomain))) {
                    $internal = true;
                }
            }
            $notes['newRecipients'][] = ['address' => $address, 'external' => $siteDomains !== [] && ! $internal];
        }
        return $notes;
    }

    /**
     * @param array<string, mixed> $nodes
     * @return array<string, true>
     * @since 4.13.0
     */
    private function recipients(array $nodes): array
    {
        $known = [];
        foreach ($nodes as $node) {
            foreach (['recipient', 'responders', 'emailTo'] as $field) {
                foreach ($this->addresses($node['data']['settings'][$field] ?? null) as $address) {
                    $known[$address] = true;
                }
            }
        }
        return $known;
    }

    /**
     * Literal email addresses in a recipient setting.
     *
     * @return list<string>
     * @since 4.13.0
     */
    private function addresses(mixed $value): array
    {
        $text = is_array($value) ? ($value['expression'] ?? '') : $value;
        if (! is_string($text) || preg_match_all('/[^\s,;<>"\'{}]+@[^\s,;<>"\'{}]+/', $text, $matches) < 1) {
            return [];
        }
        return array_values(array_unique(array_map('strtolower', $matches[0])));
    }

    /**
     * Plain text for one native setting, as the review card shows it.
     *
     * @since 4.13.0
     */
    private function display(mixed $value): string
    {
        if (is_array($value)) {
            foreach (['expression', 'status', 'variable', 'natural', 'dateOffset'] as $key) {
                if (is_scalar($value[$key] ?? null)) {
                    return $this->clip(ltrim((string) $value[$key], $key === 'dateOffset' ? '+' : ''));
                }
            }
            $parts = [];
            foreach ($value as $key => $item) {
                if ($this->normalize($item) === 'null') {
                    continue;
                }
                $text = is_array($item) && array_is_list($item) && array_filter($item, 'is_scalar') === $item
                    ? implode(', ', array_map('strval', $item))
                    : (is_scalar($item) ? (string) $item : $this->normalize($item));
                $parts[] = is_int($key) ? $text : $key . ': ' . $text;
            }
            return $this->clip(implode('; ', $parts));
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        return $this->clip(is_scalar($value) ? (string) $value : '');
    }

    /** @since 4.13.0 */
    private function clip(string $text): string
    {
        $text = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? '');
        if (strlen($text) <= self::MAX_VALUE_LENGTH) {
            return $text;
        }
        $cut = function_exists('mb_strcut') ? mb_strcut($text, 0, self::MAX_VALUE_LENGTH, 'UTF-8')
            : substr($text, 0, self::MAX_VALUE_LENGTH);
        return rtrim($cut) . '…';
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
                return $item === '' ? null : $item;
            }
            $item = array_map($clean, $item);
            $item = array_filter($item, static fn($entry): bool => $entry !== null && $entry !== '' && $entry !== []);
            if (! array_is_list($item)) {
                ksort($item);
            }
            return $item === [] ? null : $item;
        };
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Pure comparison key.
        return (string) json_encode($clean($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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
                . ($edge['target'] ?? '') . '|' . ($edge['targetHandle'] ?? ''),
            array_filter((array) ($flow['edges'] ?? []), 'is_array')
        );
        sort($edges);
        return $edges;
    }
}
