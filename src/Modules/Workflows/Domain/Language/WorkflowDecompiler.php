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
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowLanguageExportInterface;
use Symfony\Component\Yaml\Yaml;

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

    /**
     * Reject unsupported nodes, settings and topology instead of silently changing behavior.
     * Recompilation also checks reference types and branch scopes.
     *
     * @param array<string, mixed> $workflow
     * @param array<string, array<string, mixed>> $catalog
     * @since 4.13.0
     */
    public function decompile(array $workflow, array $catalog, CompilationContext $context): string
    {
        $this->nodes = $this->next = $this->entries = $this->visited = $this->ids = [];
        $flow = $workflow['flow'] ?? [];
        if (! is_array($flow['nodes'] ?? null) || ! array_is_list($flow['nodes'])
            || count($flow['nodes']) < 2 || count($flow['nodes']) > 32
            || ! is_array($flow['edges'] ?? null) || ! array_is_list($flow['edges'])) {
            throw new InvalidArgumentException('workflow: expected 2–32 nodes and a list of connections');
        }
        $definitions = [];
        foreach ($catalog as $name => $entry) {
            $definitions[$entry['step']::getNodeTypeName()] = $entry + ['name' => $name];
        }
        $references = ['global.site.admin_email' => 'site.admin_email'];
        $slugs = $triggers = [];
        foreach ($flow['nodes'] as $index => $node) {
            $id = $node['id'] ?? null;
            $slug = $node['data']['slug'] ?? null;
            $entry = $definitions[$node['data']['name'] ?? ''] ?? null;
            if (! is_string($id) || $id === '' || isset($this->nodes[$id]) || ! is_string($slug)
                || $slug === '' || isset($slugs[$slug]) || $entry === null
                || ! $entry['step'] instanceof WorkflowLanguageExportInterface
                || ! is_array($node['data']['settings'] ?? null)) {
                throw new InvalidArgumentException('workflow.nodes[' . $index . ']: unsupported node or duplicate identity');
            }
            $slugs[$slug] = true;
            $this->nodes[$id] = $node;
            $this->entries[$id] = $entry;
            $this->ids[$id] = 'node_' . ($index + 1);
            if ($entry['step']->getElementaryType() === 'trigger') {
                $triggers[] = $id;
                foreach ($entry['contract']['references'] ?? [] as $name => $reference) {
                    $references[$slug . '.' . $reference['path']] = $name;
                }
            }
            foreach ($entry['step']->getOutputSchema() as $output) {
                $references[$slug . '.' . $output['name']] ??= 'steps.' . $this->ids[$id] . '.' . $output['name'];
            }
        }
        if (count($triggers) !== 1) {
            throw new InvalidArgumentException('workflow: blueprint conversion requires exactly one trigger');
        }
        foreach ($flow['edges'] as $edge) {
            $source = $edge['source'] ?? '';
            $target = $edge['target'] ?? '';
            $handle = $edge['sourceHandle'] ?? '';
            if (! isset($this->nodes[$source], $this->nodes[$target]) || ! is_string($handle)
                || isset($this->next[$source][$handle])) {
                throw new InvalidArgumentException('workflow: dangling or multiple connections from one handle');
            }
            $step = $this->entries[$source]['step'];
            $targetStep = $this->entries[$target]['step'];
            if (! in_array($handle, array_column($step->getHandleSchema()['source'] ?? [], 'id'), true)
                || ! in_array($edge['targetHandle'] ?? '', array_column($targetStep->getHandleSchema()['target'] ?? [], 'id'), true)) {
                throw new InvalidArgumentException('workflow: undeclared connection handle');
            }
            $this->next[$source][$handle] = $target;
        }
        $export = new DecompilationContext($references);
        $trigger = $triggers[0];
        $this->visited[] = $trigger;
        $blueprint = ['version' => 1, 'title' => $workflow['title'] ?? '',
            'trigger' => $this->node($trigger, $export),
            'steps' => $this->sequence($this->successor($trigger), null, $export, 0)];
        if (($workflow['description'] ?? '') !== '') {
            $blueprint['description'] = $workflow['description'];
        }
        if (count($this->visited) !== count($this->nodes)) {
            throw new InvalidArgumentException('workflow: disconnected nodes cannot be represented in a blueprint');
        }
        $compiled = (new WorkflowCompiler())->compile($blueprint, $catalog, $context);
        // Native IDs and layout may differ. Compare behavior using traversal order and remapped slugs.
        $variables = [];
        foreach ($this->visited as $index => $id) {
            $variables[$this->nodes[$id]['data']['slug'] . '.'] = $compiled['flow']['nodes'][$index]['data']['slug'] . '.';
        }
        foreach ($this->visited as $index => $id) {
            $settings = $this->remap($this->nodes[$id]['data']['settings'], $variables);
            $this->assertSettings($settings, $compiled['flow']['nodes'][$index]['data']['settings'], 'workflow.' . $id);
        }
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
        $yaml = Yaml::dump($blueprint, 12, 2); // phpcs:ignore -- Symfony YAML serializer, not a debug dump.
        (new BlueprintParser())->parse($yaml);
        return $yaml;
    }

    /** @return array<string, mixed> @since 4.13.0 */
    private function node(string $id, DecompilationContext $context): array
    {
        return ['id' => $this->ids[$id], 'type' => $this->entries[$id]['name'],
            'with' => $this->entries[$id]['step']->decompileLanguageSettings($this->nodes[$id]['data']['settings'], $context)];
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

    /** @return list<array<string, mixed>> @since 4.13.0 */
    private function sequence(?string $id, ?string $stop, DecompilationContext $context, int $depth): array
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
            $node = $this->node($id, $context);
            if ($node['type'] !== 'if') {
                $steps[] = $node;
                $id = $this->successor($id);
                continue;
            }
            $then = $this->next[$id]['true'] ?? null;
            $else = $this->next[$id]['false'] ?? null;
            $common = array_intersect($this->reachable($then), $this->reachable($else));
            $join = $common === [] ? $stop : reset($common);
            $steps[] = ['if' => $node['with']['condition'],
                'then' => $this->sequence($then, $join, $context, $depth + 1),
                'else' => $this->sequence($else, $join, $context, $depth + 1)];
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
