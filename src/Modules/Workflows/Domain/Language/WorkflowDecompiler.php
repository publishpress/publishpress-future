<?php

/**
 * Convert native editor graphs to the workflow blueprint language without losing behavior.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;

\defined('ABSPATH') || exit;

class WorkflowDecompiler
{
    /** @var array<string, array<string, mixed>> */
    private array $nodes = [];
    /** @var array<string, array<string, string>> */
    private array $next = [];
    /** @var array<string, array<string, mixed>> */
    private array $entries = [];
    /** @var list<string> */
    private array $visited = [];
    /** @var array<string, string> */
    private array $ids = [];
    /** @var array<string, array<string, array<string, true>>> */
    private array $edgeHandles = [];
    /** @var array<string, array<string, mixed>> */
    private array $preserved = [];
    /** @var array<string, array<string, mixed>|null> Language entry of each node whose type is known, kept or not. */
    private array $typed = [];
    /** @var array<string, array{string, int}> Enclosing sequence and index of each blueprint step. */
    private array $positions = [];
    /** @var array<string, string> Why a supported step is kept unchanged, by native id. */
    private array $degraded = [];
    /** Native id of the node that caused the last conversion error, when one node is to blame. */
    private ?string $culprit = null;

    /** @var array<string, array<string, mixed>> Compiled baseline settings, indexed by native node id. */
    private array $baselineSettings = [];

    /**
     * Native id, slug and step name of each blueprint id, and where the step was: its enclosing sequence and index.
     *
     * @return array<string, array<string, mixed>>
     * @since 4.13.0
     */
    public function getIdentities(): array
    {
        $identities = [];
        foreach ($this->ids as $id => $label) {
            $identities[$label] = ['id' => (string) $id, 'slug' => (string) $this->nodes[$id]['data']['slug'],
                'name' => (string) ($this->nodes[$id]['data']['name'] ?? '')];
            if (isset($this->baselineSettings[$id])) {
                $identities[$label]['settings'] = $this->nodes[$id]['data']['settings'];
                $identities[$label]['baseline'] = $this->baselineSettings[$id];
            }
            if (isset($this->positions[$label])) {
                // A step keeps its identity only where it was, so scheduled actions never resume somewhere else.
                [$identities[$label]['parent'], $identities[$label]['index']] = $this->positions[$label];
            }
        }
        return $identities;
    }

    /**
     * The visible editor name (slug) of each blueprint id.
     *
     * @return array<string, string>
     * @since 4.13.0
     */
    public function getLabels(): array
    {
        $labels = [];
        foreach ($this->ids as $id => $label) {
            $labels[$label] = (string) ($this->nodes[$id]['data']['slug'] ?? $label);
        }
        return $labels;
    }

    /**
     * Native steps without blueprint support, by the label used in `keep` entries.
     *
     * @return array<string, array<string, mixed>>
     * @since 4.13.0
     */
    public function getPreserved(): array
    {
        return $this->preserved;
    }

    /**
     * Supported steps whose current settings the language cannot express, by `keep` label, with the reason.
     *
     * @return array<string, string>
     * @since 4.13.0
     */
    public function getDegraded(): array
    {
        $degraded = [];
        foreach ($this->degraded as $id => $reason) {
            if (isset($this->ids[$id])) {
                $degraded[$this->ids[$id]] = $reason;
            }
        }
        return $degraded;
    }

    /**
     * Never silently change behavior. A step whose settings the language cannot express is carried through
     * unchanged as a `keep` entry, like a step type without language support; unsupported topology is rejected.
     * Recompilation also checks reference types and branch scopes.
     *
     * @param array<string, mixed> $workflow
     * @param array<string, array<string, mixed>> $catalog
     * @since 4.13.0
     */
    public function decompile(array $workflow, array $catalog, CompilationContext $context): string
    {
        $degraded = [];
        while (true) {
            $this->culprit = null;
            try {
                return $this->convert($workflow, $catalog, $context, $degraded);
            } catch (InvalidArgumentException $exception) {
                $culprit = $this->culprit;
                // Each pass keeps one more node, so this ends after at most one pass per node.
                if ($culprit === null || isset($degraded[$culprit])) {
                    throw $exception;
                }
                $degraded[$culprit] = $exception->getMessage();
            }
        }
    }

    /**
     * @param array<string, mixed> $workflow
     * @param array<string, array<string, mixed>> $catalog
     * @param array<string, string> $degraded Native ids of supported nodes to keep unchanged.
     * @since 4.13.0
     */
    private function convert(array $workflow, array $catalog, CompilationContext $context, array $degraded): string
    {
        $this->nodes = $this->next = $this->entries = $this->visited = $this->ids = [];
        $this->edgeHandles = $this->preserved = $this->typed = $this->positions = [];
        $this->degraded = $degraded;
        $this->baselineSettings = [];
        $flow = $workflow['flow'] ?? [];
        if (
            ! is_array($flow['nodes'] ?? null) || ! array_is_list($flow['nodes'])
            || count($flow['nodes']) < 1 || count($flow['nodes']) > 32
            || ! is_array($flow['edges'] ?? null) || ! array_is_list($flow['edges'])
        ) {
            throw new InvalidArgumentException('workflow: expected 1–32 nodes and a list of connections');
        }
        $definitions = [];
        foreach ($catalog as $name => $entry) {
            $definitions[$entry['step']::getNodeTypeName()] = $entry + ['name' => $name];
        }
        $references = ['global.site.admin_email' => 'site.admin_email', 'global.workflow' => 'workflow.current'];
        $emailReferences = ['site.admin_email'];
        $slugs = $triggers = [];
        foreach ($flow['nodes'] as $index => $node) {
            $id = $node['id'] ?? null;
            $slug = $node['data']['slug'] ?? null;
            $entry = $definitions[$node['data']['name'] ?? ''] ?? null;
            if (
                ! is_string($id) || $id === '' || isset($this->nodes[$id]) || ! is_string($slug)
                || $slug === '' || isset($slugs[$slug])
                || ! is_array($node['data']['settings'] ?? null)
            ) {
                throw new InvalidArgumentException('workflow.nodes[' . $index . ']: unsupported node or duplicate identity');
            }
            $slugs[$slug] = true;
            $this->nodes[$id] = $node;
            $this->typed[$id] = $entry;
            // Steps without blueprint support, or with settings it cannot express, are carried through unchanged.
            $this->entries[$id] = isset($degraded[$id]) ? null : $entry;
            $this->ids[$id] = 'node_' . ($index + 1);
            $isTrigger = $entry !== null
                ? $entry['step']->getElementaryType() === 'trigger'
                : ($node['data']['elementaryType'] ?? '') === 'trigger';
            if ($isTrigger) {
                $triggers[] = $id;
            }
            if ($entry === null) {
                continue;
            }
            // A kept step of a known type still provides its references; its native slug does not change.
            if ($isTrigger) {
                foreach ($entry['contract']['references'] ?? [] as $name => $reference) {
                    $references[$slug . '.' . $reference['path']] = $name;
                    if ($reference['type'] === 'email') {
                        $emailReferences[] = $name;
                    }
                }
                if (isset($entry['contract']['references']['event.post'], $entry['contract']['references']['event.post.id'])) {
                    $references[$slug . '.' . $entry['contract']['references']['event.post']['path'] . '.id'] = 'event.post.id';
                }
            }
            if (in_array($node['data']['name'] ?? '', ['trigger/core.custom-action', 'advanced/do.action'], true)) {
                foreach ($node['data']['settings']['args'] ?? [] as $arg) {
                    if (! empty($arg['name']) && is_string($arg['name'])) {
                        $referenceName = $isTrigger ? 'event.' . $arg['name'] : 'steps.' . $this->ids[$id] . '.' . $arg['name'];
                        $references[$slug . '.' . $arg['name']] = $referenceName;
                    }
                }
            }
            foreach ($entry['step']->getOutputSchema() as $output) {
                $references[$slug . '.' . $output['name']] ??= 'steps.' . $this->ids[$id] . '.' . $output['name'];
                if (($output['type'] ?? '') === 'email') {
                    $emailReferences[] = 'steps.' . $this->ids[$id] . '.' . $output['name'];
                }
            }
        }
        if (count($triggers) !== 1) {
            throw new InvalidArgumentException('workflow: blueprint conversion requires exactly one trigger');
        }
        foreach ($flow['edges'] as $edge) {
            $source = $edge['source'] ?? '';
            $target = $edge['target'] ?? '';
            $handle = $edge['sourceHandle'] ?? '';
            if (
                ! isset($this->nodes[$source], $this->nodes[$target]) || ! is_string($handle)
                || isset($this->next[$source][$handle])
            ) {
                throw new InvalidArgumentException('workflow: dangling or multiple connections from one handle');
            }
            $targetHandle = $edge['targetHandle'] ?? '';
            $step = $this->entries[$source]['step'] ?? null;
            $targetStep = $this->entries[$target]['step'] ?? null;
            if ($step !== null && ! in_array($handle, array_column(StepHandles::resolve($step, $this->nodes[$source]['data']['settings'])['source'], 'id'), true)) {
                $this->culprit = $source;
                throw new InvalidArgumentException('workflow: undeclared connection handle');
            }
            if ($targetStep !== null && ! in_array($targetHandle, array_column(StepHandles::resolve($targetStep, $this->nodes[$target]['data']['settings'])['target'], 'id'), true)) {
                $this->culprit = $target;
                throw new InvalidArgumentException('workflow: undeclared connection handle');
            }
            if (! is_string($targetHandle)) {
                throw new InvalidArgumentException('workflow: undeclared connection handle');
            }
            if ($step === null) {
                $this->edgeHandles[$source]['source'][$handle] = true;
            }
            if ($targetStep === null) {
                $this->edgeHandles[$target]['target'][$targetHandle] = true;
            }
            $this->next[$source][$handle] = $target;
        }
        foreach ($this->entries as $id => $entry) {
            if ($entry !== null) {
                continue;
            }
            $sources = array_keys($this->edgeHandles[$id]['source'] ?? []);
            $targets = array_keys($this->edgeHandles[$id]['target'] ?? []);
            if (count($targets) > 1) {
                throw new InvalidArgumentException('workflow: unsupported step ' . ($this->nodes[$id]['data']['name'] ?? '?') . ' has several inputs and cannot be kept');
            }
            $this->preserved[$this->ids[$id]] = ['node' => $this->nodes[$id],
                'sources' => $sources, 'target' => $targets[0] ?? 'input']
                + ($this->typed[$id] !== null ? ['type' => $this->typed[$id]['name']] : []);
        }
        $export = new DecompilationContext($references, $emailReferences);
        $trigger = $triggers[0];
        $this->visited[] = $trigger;
        $this->positions[$this->ids[$trigger]] = ['trigger', 0];
        $triggerBlueprint = $this->node($trigger, $export);
        $triggerHandles = array_keys($this->next[$trigger] ?? []);
        $next = $this->next[$trigger]['output'] ?? null;
        if (count($triggerHandles) > 1 || (count($triggerHandles) === 1 && $triggerHandles[0] !== 'output')) {
            $common = null;
            foreach ($triggerHandles as $handle) {
                $reach = $this->reachable($this->next[$trigger][$handle]);
                $common = $common === null ? $reach : array_intersect($common, $reach);
            }
            $next = count($triggerHandles) === 1 || empty($common) ? null : reset($common);
            foreach ($triggerHandles as $handle) {
                $triggerBlueprint['branches'][$handle] = $this->sequence(
                    $this->next[$trigger][$handle],
                    $next,
                    $export,
                    1,
                    ($triggerBlueprint['keep'] ?? $triggerBlueprint['id']) . '.' . $handle
                );
            }
        }
        $blueprint = ['version' => 1, 'title' => $this->limit((string) ($workflow['title'] ?? ''), 120, 'Untitled workflow'),
            'trigger' => $triggerBlueprint,
            'steps' => $this->sequence($next, null, $export, 0, 'steps')];
        if (($workflow['description'] ?? '') !== '') {
            $blueprint['description'] = $this->limit((string) $workflow['description'], 300, '');
        }
        if (count($this->visited) !== count($this->nodes)) {
            throw new InvalidArgumentException('workflow: disconnected nodes cannot be represented in a blueprint');
        }
        if (count($this->nodes) === 1) {
            if ($this->entries[$trigger] !== null) {
                try {
                    $fieldContext = $context->at('trigger.with');
                    foreach ($this->entries[$trigger]['contract']['references'] ?? [] as $name => $reference) {
                        $fieldContext->register($name, $reference['type'], $this->nodes[$trigger]['data']['slug'] . '.' . $reference['path']);
                    }
                    $this->baselineSettings[$trigger] = $this->entries[$trigger]['step']->convertBlueprintToSettings(
                        $blueprint['trigger']['with'],
                        $fieldContext
                    );
                } catch (InvalidArgumentException $exception) {
                    $this->culprit = $trigger;
                    throw $exception;
                }
            }
            return $this->serialize($blueprint);
        }
        $compiler = new WorkflowCompiler();
        try {
            // Reusing identities keeps native slugs, so kept steps' references still match.
            $compiled = $compiler->compile($blueprint, $catalog, $context, true, $this->preserved, $this->getIdentities());
        } catch (InvalidArgumentException $exception) {
            $this->culprit = $this->failedNode($compiler->getTrace(), $exception->getMessage());
            throw $exception;
        }
        // Native IDs and layout may differ. Compare behavior using traversal order and remapped slugs.
        $variables = [];
        foreach ($this->visited as $index => $id) {
            $variables[$this->nodes[$id]['data']['slug'] . '.'] = $compiled['flow']['nodes'][$index]['data']['slug'] . '.';
        }
        foreach ($this->visited as $index => $id) {
            if ($this->entries[$id] === null) {
                // Kept steps are copied verbatim.
                continue;
            }
            $settings = $this->remap($this->nodes[$id]['data']['settings'], $variables);
            $convertedSettings = $compiled['flow']['nodes'][$index]['data']['settings'];
            foreach ($this->entries[$id]['step']->getSettingsSchema() as $group) {
                foreach ($group['fields'] ?? [] as $field) {
                    $name = $field['name'] ?? '';
                    if (($field['type'] ?? '') !== 'postFilter' || ! isset($settings[$name]['json'])) {
                        continue;
                    }
                    // The runtime ignores legacy lists whenever a JSON filter exists. Natural text is presentation.
                    $aliases = [];
                    $refs = $this->entries[$id]['contract']['references'] ?? [];
                    if (isset($refs['event.post'], $refs['event.post.id'])) {
                        $slug = $compiled['flow']['nodes'][$index]['data']['slug'];
                        $aliases[$slug . '.' . $refs['event.post']['path'] . '.id'] = $slug . '.' . $refs['event.post.id']['path'];
                    }
                    $settings[$name] = ['json' => $this->normalizeRuleVariables($settings[$name]['json'], $aliases)];
                    $convertedSettings[$name] = ['json' => $this->normalizeRuleVariables($convertedSettings[$name]['json'] ?? [], $aliases)];
                }
            }
            if (($this->nodes[$id]['data']['name'] ?? '') === 'action/core.post-update' && isset($settings['postData'])) {
                foreach ($settings['postData'] as $field => $value) {
                    if (! is_array($value) || ($value['update'] ?? false) !== true) {
                        unset($settings['postData'][$field]);
                    }
                }
            }
            $this->culprit = $id;
            $this->assertSettings($settings, $convertedSettings, 'workflow.' . $id);
        }
        $this->culprit = null;
        $oldEdges = [];
        foreach ($flow['edges'] as $edge) {
            $oldEdges[] = [array_search($edge['source'], $this->visited, true), $edge['sourceHandle'],
                array_search($edge['target'], $this->visited, true), $edge['targetHandle']];
        }
        $newIds = array_column($compiled['flow']['nodes'], 'id');
        $newEdges = [];
        foreach ($compiled['flow']['edges'] as $edge) {
            $newEdges[] = [array_search($edge['source'], $newIds, true), $edge['sourceHandle'],
                array_search($edge['target'], $newIds, true), $edge['targetHandle']];
        }
        sort($oldEdges);
        sort($newEdges);
        if ($oldEdges !== $newEdges) {
            throw new InvalidArgumentException('workflow: connections cannot be represented by structured branches');
        }
        foreach ($this->visited as $index => $id) {
            if ($this->entries[$id] !== null) {
                $this->baselineSettings[$id] = $compiled['flow']['nodes'][$index]['data']['settings'];
            }
        }
        return $this->serialize($blueprint);
    }

    /**
     * The node a failed verification compile is about: the step being compiled, or the node a graph error names.
     *
     * @param list<array<string, mixed>> $trace
     * @since 4.13.0
     */
    private function failedNode(array $trace, string $message): ?string
    {
        $last = $trace === [] ? null : $trace[array_key_last($trace)];
        if ($last !== null && ($last['status'] ?? '') === 'compiling') {
            // The compiler visits steps in the same order as the blueprint, skipping kept ones.
            $compiled = array_values(array_filter($this->visited, fn(string $id): bool => $this->entries[$id] !== null));
            return $compiled[count($trace) - 1] ?? null;
        }
        foreach (array_keys($this->nodes) as $id) {
            if (str_starts_with($message, 'flow.' . $id . '.') || str_starts_with($message, 'flow.' . $id . ':')) {
                return $this->entries[$id] !== null ? (string) $id : null;
            }
        }
        return null;
    }

    /**
     * @param array<string, mixed> $blueprint
     * @since 4.13.0
     */
    private function serialize(array $blueprint): string
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Pure serializer.
        $json = json_encode($blueprint, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            throw new InvalidArgumentException('workflow: blueprint cannot be serialized');
        }
        (new BlueprintParser())->parse($json, BlueprintParser::FORMAT_JSON);
        return $json;
    }

    /**
     * Blueprint text limits apply to the model's view only; the editor keeps the original text.
     *
     * @since 4.13.0
     */
    private function limit(string $text, int $bytes, string $fallback): string
    {
        $text = trim($text);
        if ($text === '') {
            return $fallback;
        }
        return strlen($text) > $bytes ? rtrim(function_exists('mb_strcut') ? mb_strcut($text, 0, $bytes, 'UTF-8') : substr($text, 0, $bytes)) : $text;
    }

    /** @since 4.14.0 */
    private function normalizeRuleVariables(mixed $value, array $aliases = []): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (array_keys($value) === ['var'] && is_string($value['var'])) {
            $name = preg_match('/^\{\{\s*([^{}\s]+)\s*\}\}$/D', $value['var'], $match) === 1
                ? $match[1] : $value['var'];
            return ['var' => $aliases[$name] ?? $name];
        }
        foreach ($value as $key => $item) {
            $value[$key] = $this->normalizeRuleVariables($item, $aliases);
        }
        return $value;
    }

    /** @return array<string, mixed> @since 4.13.0 */
    private function node(string $id, DecompilationContext $context): array
    {
        if ($this->entries[$id] === null) {
            return ['keep' => $this->ids[$id]];
        }
        try {
            $with = $this->entries[$id]['step']->convertSettingsToBlueprint($this->nodes[$id]['data']['settings'], $context);
        } catch (InvalidArgumentException $exception) {
            $this->culprit = $id;
            throw $exception;
        }
        return ['id' => $this->ids[$id], 'type' => $this->entries[$id]['name'], 'with' => $with];
    }

    /** @since 4.13.0 */
    private function successor(string $id): ?string
    {
        $next = array_values($this->next[$id] ?? []);
        if (count($next) > 1) {
            throw new InvalidArgumentException('workflow: only conditions may branch');
        }
        return $next[0] ?? null;
    }

    /**
     * @param string $parent Enclosing sequence: "steps", or a branching step's label and branch name.
     * @return list<array<string, mixed>>
     * @since 4.13.0
     */
    private function sequence(?string $id, ?string $stop, DecompilationContext $context, int $depth, string $parent): array
    {
        if ($depth > 8) {
            throw new InvalidArgumentException('workflow: too many nested branches');
        }
        $steps = [];
        while ($id !== null && $id !== $stop) {
            if (in_array($id, $this->visited, true)) {
                throw new InvalidArgumentException('workflow: cyclic or overlapping branches');
            }
            $this->visited[] = $id;
            $this->positions[$this->ids[$id]] = [$parent, count($steps)];
            $node = $this->node($id, $context);
            $handles = array_keys($this->next[$id] ?? []);
            if (
                ($node['type'] ?? '') !== 'if'
                && (count($handles) > 1 || (count($handles) === 1 && $handles[0] !== 'output'))
            ) {
                // Only connected outputs become branches; unlisted outputs remain unconnected.
                $common = null;
                foreach ($handles as $handle) {
                    $reach = $this->reachable($this->next[$id][$handle] ?? null);
                    $common = $common === null ? $reach : array_intersect($common, $reach);
                }
                $join = count($handles) === 1 || $common === [] || $common === null ? $stop : reset($common);
                $branches = [];
                foreach ($handles as $handle) {
                    $branches[$handle] = $this->sequence(
                        $this->next[$id][$handle] ?? null,
                        $join,
                        $context,
                        $depth + 1,
                        ($node['keep'] ?? $node['id']) . '.' . $handle
                    );
                }
                $steps[] = $node + ['branches' => $branches];
                $id = $join;
                continue;
            }
            if (($node['type'] ?? '') !== 'if') {
                $steps[] = $node;
                $id = $this->successor($id);
                continue;
            }
            $then = $this->next[$id]['true'] ?? null;
            $else = $this->next[$id]['false'] ?? null;
            $common = array_intersect($this->reachable($then), $this->reachable($else));
            $join = $common === [] ? $stop : reset($common);
            $steps[] = ['id' => $node['id'], 'if' => $node['with']['condition'],
                'then' => $this->sequence($then, $join, $context, $depth + 1, $node['id'] . '.then'),
                'else' => $this->sequence($else, $join, $context, $depth + 1, $node['id'] . '.else')];
            $id = $join;
        }
        return $steps;
    }

    /** @return list<string> @since 4.13.0 */
    private function reachable(?string $id): array
    {
        $seen = [];
        $queue = $id === null ? [] : [$id];
        while ($queue !== []) {
            $next = array_shift($queue);
            if (in_array($next, $seen, true)) {
                continue;
            }
            $seen[] = $next;
            array_push($queue, ...array_values($this->next[$next] ?? []));
        }
        return $seen;
    }

    /** @param array<string, string> $variables @since 4.13.0 */
    private function remap(mixed $value, array $variables): mixed
    {
        if (is_array($value)) {
            return array_map(fn($item) => $this->remap($item, $variables), $value);
        }
        return is_string($value) ? strtr($value, $variables) : $value;
    }

    /** @param array<mixed> $source @param array<mixed> $compiled @since 4.13.0 */
    private function assertSettings(array $source, array $compiled, string $path): void
    {
        foreach ($source as $key => $value) {
            if ($key === 'natural' && isset($compiled['json'])) {
                continue;
            }
            if (! array_key_exists($key, $compiled) && ($value === [] || $value === '' || $value === null)) {
                continue;
            }
            if (is_array($value) && is_array($compiled[$key] ?? null)) {
                $this->assertSettings($value, $compiled[$key], $path . '.' . $key);
            } elseif (! array_key_exists($key, $compiled) || $value !== $compiled[$key]) {
                throw new InvalidArgumentException($path . '.' . $key . ': setting cannot be represented in a blueprint');
            }
        }
    }
}
