<?php

/**
 * Compile workflow blueprints into deterministic native workflow graphs.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;

\defined('ABSPATH') || exit;

class WorkflowCompiler
{
    /** @var list<array<string, mixed>> */
    private array $nodes = [];

    /** @var list<array<string, mixed>> */
    private array $edges = [];

    /** @var array<string, true> */
    private array $ids = [];

    /** @var array<string, array<string, list<array<string, mixed>>>> */
    private array $handles = [];

    /** @var list<array<string, mixed>> */
    private array $trace = [];

    private bool $debug = false;

    /** @var array<string, array<string, mixed>> */
    private array $preserved = [];

    /** @var array<string, string> */
    private array $kept = [];

    /** @var array<string, array<string, mixed>> */
    private array $identities = [];

    /** @var array<string, true> Native IDs and slugs that new steps must not take. */
    private array $reserved = [];

    /** @var array<string, true> */
    private array $reused = [];

    /** @var array<string, true> Blueprint ids of existing steps that moved, so they must not keep their identity. */
    private array $moved = [];

    /**
     * Steps that pause a run. A pending run resumes at the paused step's native id and continues with whatever
     * follows it in the current graph, so a wait keeps its id only when no existing step crossed it.
     */
    private const WAIT_STEPS = [
        'advanced/core.schedule',
        'advanced/user-interaction',
        'advanced/core.send-choice-email',
        'action/core.send-in-site-notification',
    ];

    /**
     * @return list<array<string, mixed>>
     * @since 4.13.0
     */
    public function getTrace(): array
    {
        return $this->trace;
    }

    /** @since 4.13.0 */
    public function __construct(private readonly NativeGraphValidator $validator = new NativeGraphValidator())
    {
    }

    /**
     * Compilation has no persistence, model requests, or runtime side effects.
     *
     * @param array<string, mixed> $blueprint
     * @param array<string, array<string, mixed>> $catalog
     * @param array<string, array<string, mixed>> $preserved Existing native steps a `keep` entry may reuse.
     * @param array<string, array<string, mixed>> $identities Native id, slug and step name by blueprint id,
     *        and optionally the original parent sequence and index, so unchanged steps keep the identity that
     *        scheduled actions and references already use. Moved steps, and waits that existing steps crossed,
     *        get a new identity: see movedSteps().
     * @return array{title: string, description: string, flow: array<string, mixed>}
     *
     * @since 4.13.0
     */
    public function compile(
        array $blueprint,
        array $catalog,
        CompilationContext $context,
        bool $debug = false,
        array $preserved = [],
        array $identities = []
    ): array {
        $this->trace = [];
        $this->debug = $debug;
        $this->nodes = $this->edges = $this->ids = [];
        $this->handles = $this->kept = [];
        $this->preserved = $preserved;
        $this->identities = $identities;
        $this->reused = $this->reserved = [];
        foreach ($identities as $identity) {
            $this->reserved[$identity['id']] = $this->reserved[$identity['slug']] = true;
        }
        $this->moved = $this->movedSteps($blueprint);
        $context = $context->at($context->path);
        $this->keys($blueprint, ['version', 'title', 'description', 'trigger', 'steps'], $context);
        if (($blueprint['version'] ?? null) !== 1) {
            $context->fail('version', 'expected version 1');
        }
        $title = $this->text($blueprint['title'] ?? null, 120, $context, 'title');
        $description = array_key_exists('description', $blueprint)
            ? $this->text($blueprint['description'], 300, $context, 'description') : '';
        $trigger = $this->mapping($blueprint['trigger'] ?? null, $context->at('trigger'));
        if (array_key_exists('keep', $trigger)) {
            // An existing trigger whose settings the language cannot express is reused unchanged.
            $this->keys($trigger, ['keep', 'branches'], $context->at('trigger'));
            $triggerId = $this->keep($trigger['keep'], $context->at('trigger'), 0, true);
            $entry = $this->keptEntry($trigger['keep'], $catalog);
        } else {
            $triggerId = $this->node($trigger, $catalog, $context->at('trigger'), true, 0);
            $entry = $catalog[$trigger['type']];
        }
        $triggerNode = $this->nodes[0];
        foreach ($entry['contract']['references'] ?? [] as $name => $reference) {
            $context->register($name, $reference['type'], $triggerNode['data']['slug'] . '.' . $reference['path']);
        }
        if (($triggerNode['data']['name'] ?? '') === 'trigger/core.custom-action') {
            foreach ($triggerNode['data']['settings']['args'] ?? [] as $arg) {
                if (in_array($arg['type'] ?? '', ['string', 'integer', 'boolean', 'post', 'user'], true)) {
                    $context->register('event.' . $arg['name'], $arg['type'], $triggerNode['data']['slug'] . '.' . $arg['name']);
                }
            }
        }
        if ($entry !== null) {
            $exported = array_key_exists('keep', $trigger) ? ['id' => $trigger['keep']] : $trigger;
            $this->exports($exported, $entry, $triggerNode, $context, $context->at('trigger'));
        }
        $steps = $blueprint['steps'] ?? null;
        if (! is_array($steps) || ! array_is_list($steps) || ($steps === [] && ! isset($trigger['branches']))) {
            $context->fail('steps', 'expected a nonempty sequence');
        }
        $incoming = [];
        if (isset($trigger['branches'])) {
            $branches = $this->mapping($trigger['branches'], $context->at('trigger.branches'));
            $sources = array_column($this->handles[$triggerId]['source'], 'id');
            $this->keys($branches, $sources, $context->at('trigger.branches'));
            $incoming = [];
            foreach ($branches as $handle => $branchSteps) {
                if (! is_array($branchSteps)) {
                    $context->fail('trigger.branches.' . $handle, 'expected a sequence');
                }
                $incoming = array_merge($incoming, $this->sequence(
                    $branchSteps,
                    [[$triggerId, $handle]],
                    $catalog,
                    $context->at('trigger.branches.' . $handle),
                    'trigger.branches.' . $handle,
                    1,
                    (int) array_search($handle, $sources, true)
                ));
            }
        } else {
            $incoming = [[$triggerId, $this->handle($triggerId, 'source', 'output')]];
        }
        $this->sequence(
            $steps,
            $incoming,
            $catalog,
            $context,
            'steps',
            0,
            0
        );
        $flow = ['nodes' => $this->nodes, 'edges' => $this->edges,
            'viewport' => ['x' => 360, 'y' => 80, 'zoom' => 1]];
        $this->validator->validate($flow, $catalog, array_values($this->kept));
        return ['title' => $title, 'description' => $description, 'flow' => $flow];
    }

    /**
     * @param array<mixed> $steps
     * @param list<array{string, string}> $incoming
     * @param array<string, array<string, mixed>> $catalog
     * @return list<array{string, string}>
     * @since 4.13.0
     */
    private function sequence(
        array $steps,
        array $incoming,
        array $catalog,
        CompilationContext $scope,
        string $path,
        int $depth,
        int $lane
    ): array {
        if ($depth > 8 || ! array_is_list($steps)) {
            $scope->at($path)->fail('', 'expected a sequence with at most 8 nested branches');
        }
        foreach ($steps as $index => $value) {
            $nodePath = $path . '[' . $index . ']';
            $context = $scope->at($nodePath);
            if ($incoming === []) {
                $context->fail('', 'a step cannot follow an existing step whose output is unknown');
            }
            $value = $this->mapping($value, $context);
            if (array_key_exists('keep', $value)) {
                $this->keys($value, ['keep', 'branches'], $context);
                $id = $this->keep($value['keep'], $context, $lane, false, $catalog);
                $this->connect($incoming, $id);
                $entry = $this->keptEntry($value['keep'], $catalog);
                if ($entry !== null) {
                    // A kept step of a known type still exposes its outputs under its label.
                    $this->exports(['id' => $value['keep']], $entry, $this->nodes[count($this->nodes) - 1], $scope, $context);
                }
                $sources = array_column($this->handles[$id]['source'], 'id');
                if ($sources === []) {
                    if (array_key_exists('branches', $value)) {
                        $context->fail('branches', 'this existing step has no branches');
                    }
                    $incoming = [];
                    continue;
                }
                if (count($sources) === 1 && ! array_key_exists('branches', $value)) {
                    $incoming = [[$id, $sources[0]]];
                    continue;
                }
                $branches = ! array_key_exists('branches', $value) || $value['branches'] === [] ? [] : $this->mapping($value['branches'], $context->at($nodePath . '.branches'));
                $this->keys($branches, $sources, $context->at($nodePath . '.branches'));
                $tails = [];
                foreach ($branches as $handle => $branchSteps) {
                    $position = array_search($handle, $sources, true);
                    if (! is_array($branchSteps)) {
                        $context->fail('branches.' . $handle, 'expected a sequence');
                    }
                    $tails = array_merge($tails, $this->sequence(
                        $branchSteps,
                        [[$id, $handle]],
                        $catalog,
                        $scope->at($nodePath . '.branches.' . $handle),
                        $nodePath . '.branches.' . $handle,
                        $depth + 1,
                        $lane + $position
                    ));
                }
                $incoming = $tails;
                continue;
            }
            if (array_key_exists('if', $value)) {
                $this->keys($value, ['id', 'if', 'then', 'else'], $context);
                $condition = $this->mapping($value['if'], $context->at($nodePath . '.if'));
                $id = $this->node(
                    ['type' => 'if', 'with' => ['condition' => $condition]]
                        + (is_string($value['id'] ?? null) ? ['id' => $value['id']] : []),
                    $catalog,
                    $context,
                    false,
                    $lane,
                    $context->at($nodePath . '.if')
                );
                $this->connect($incoming, $id);
                $tails = [];
                foreach (['then' => 'true', 'else' => 'false'] as $branch => $handle) {
                    $branchSteps = array_key_exists($branch, $value) ? $value[$branch] : [];
                    if (! is_array($branchSteps)) {
                        $context->fail($branch, 'expected a sequence');
                    }
                    $tails = array_merge($tails, $this->sequence(
                        $branchSteps,
                        [[$id, $handle]],
                        $catalog,
                        $scope->at($nodePath . '.' . $branch),
                        $nodePath . '.' . $branch,
                        $depth + 1,
                        $lane + ($branch === 'then' ? -1 : 1)
                    ));
                }
                // Branch exports never escape to sibling branches or the shared continuation.
                $incoming = $tails;
                continue;
            }
            if (($value['type'] ?? null) === 'if') {
                $context->fail('type', 'use if/then/else syntax');
            }
            $id = $this->node($value, $catalog, $context, false, $lane);
            $this->connect($incoming, $id);
            $node = $this->nodes[count($this->nodes) - 1];
            $this->exports($value, $catalog[$value['type']], $node, $scope, $context);
            if (array_key_exists('branches', $value)) {
                $branches = $this->mapping($value['branches'], $context->at($nodePath . '.branches'));
                $sources = array_column($this->handles[$id]['source'], 'id');
                $this->keys($branches, $sources, $context->at($nodePath . '.branches'));
                $incoming = [];
                foreach ($branches as $handle => $branchSteps) {
                    if (! is_array($branchSteps)) {
                        $context->fail('branches.' . $handle, 'expected a sequence');
                    }
                    $branchScope = $scope->at($nodePath . '.branches.' . $handle);
                    if (
                        $handle === 'read' && $node['data']['name'] === 'action/core.send-in-site-notification'
                        && is_string($value['id'] ?? null)
                    ) {
                        foreach (['readBy' => 'user', 'readingTime' => 'datetime'] as $output => $outputType) {
                            $branchScope->register(
                                'steps.' . $value['id'] . '.' . $output,
                                $outputType,
                                $node['data']['slug'] . '.' . $output
                            );
                        }
                    }
                    $incoming = array_merge($incoming, $this->sequence(
                        $branchSteps,
                        [[$id, $handle]],
                        $catalog,
                        $branchScope,
                        $nodePath . '.branches.' . $handle,
                        $depth + 1,
                        $lane + (int) array_search($handle, $sources, true)
                    ));
                }
            } else {
                $incoming = [[$id, $this->handle($id, 'source', 'output')]];
            }
        }
        return $incoming;
    }

    /**
     * Reuse an existing native step that blueprints cannot describe, unchanged.
     *
     * @param array<string, array<string, mixed>> $catalog
     * @since 4.13.0
     */
    private function keep(
        mixed $label,
        CompilationContext $context,
        int $lane,
        bool $trigger = false,
        array $catalog = []
    ): string {
        if (! is_string($label) || ! isset($this->preserved[$label])) {
            $context->fail('keep', 'unknown existing step');
        }
        if ((($this->preserved[$label]['node']['data']['elementaryType'] ?? '') === 'trigger') !== $trigger) {
            $context->fail('keep', $trigger ? 'expected the existing trigger' : 'an existing trigger cannot be a step');
        }
        if (isset($this->kept[$label])) {
            $context->fail('keep', 'an existing step can be used only once');
        }
        if (count($this->nodes) >= 32) {
            $context->fail('', 'maximum workflow size is 32 nodes');
        }
        $native = $this->preserved[$label]['node'];
        if (isset($this->moved[$label]) && in_array($native['data']['name'] ?? '', self::WAIT_STEPS, true)) {
            // A moved wait whose settings are copied unchanged still gets a new identity, so runs paused at the
            // old place never resume here.
            $entry = $this->keptEntry($label, $catalog);
            $base = $entry !== null ? $entry['step']->getBaseSlug()
                : (preg_replace('/\d+$/', '', (string) ($native['data']['slug'] ?? '')) ?: 'step');
            [$native['id'], $native['data']['slug']] = $this->freshIdentity($base);
        }
        $id = $native['id'];
        if (in_array($id, array_column($this->nodes, 'id'), true)) {
            $context->fail('keep', 'existing step identity conflicts with a new step');
        }
        $position = ['x' => $lane * 240, 'y' => count($this->nodes) * 140];
        $native['position'] = $native['positionAbsolute'] = $position;
        $this->nodes[] = $native;
        $this->kept[$label] = $id;
        $this->handles[$id] = ['source' => array_map(
            static fn(string $handle): array => ['id' => $handle],
            $this->preserved[$label]['sources']
        ),
            'target' => [['id' => $this->preserved[$label]['target']]]];
        return $id;
    }

    /**
     * Language entry of a kept step whose type is known and available.
     *
     * @param array<string, array<string, mixed>> $catalog
     * @return array<string, mixed>|null
     * @since 4.13.0
     */
    private function keptEntry(string $label, array $catalog): ?array
    {
        $type = $this->preserved[$label]['type'] ?? null;
        $entry = is_string($type) ? ($catalog[$type] ?? null) : null;
        if ($entry === null || $entry['step']::getNodeTypeName() !== ($this->preserved[$label]['node']['data']['name'] ?? null)) {
            return null;
        }
        return $entry;
    }

    /**
     * Existing steps that moved, by blueprint id. A step that left its enclosing sequence moved. Within a
     * sequence, the longest run of other steps still in their old relative order stays put, so inserting or
     * removing a neighbour moves nothing. A wait moved when any existing step changed sides of it: one that ran
     * before it now runs after it, or the reverse. Runs paused there would repeat or skip that step.
     *
     * @return array<string, true>
     * @since 4.13.0
     */
    private function movedSteps(array $blueprint): array
    {
        $old = [];
        foreach ($this->identities as $label => $identity) {
            if (isset($identity['parent'], $identity['index']) && $identity['parent'] !== 'trigger') {
                $old[(string) $label] = [(string) $identity['parent'], (int) $identity['index']];
            }
        }
        if ($old === []) {
            return [];
        }
        $new = $newBefore = [];
        $trigger = $blueprint['trigger'] ?? [];
        $triggerId = $trigger['id'] ?? $trigger['keep'] ?? 'trigger';
        $before = [];
        foreach (is_array($trigger['branches'] ?? null) ? $trigger['branches'] : [] as $handle => $branch) {
            $before = array_merge($before, $this->walk(
                $branch,
                $triggerId . '.' . $handle,
                'trigger.branches.' . $handle,
                [],
                $new,
                $newBefore
            ));
        }
        $this->walk($blueprint['steps'] ?? null, 'steps', 'steps', array_unique($before), $new, $newBefore);
        $common = array_keys(array_intersect_key($old, $new));
        $isWait = fn(string $label): bool => in_array($this->identities[$label]['name'] ?? '', self::WAIT_STEPS, true);
        $moved = [];
        $sequences = [];
        foreach ($common as $label) {
            if ($old[$label][0] !== $new[$label][0]) {
                $moved[$label] = true;
            } elseif (! $isWait($label)) {
                $sequences[$old[$label][0]][] = $label;
            }
        }
        foreach ($sequences as $labels) {
            $byOld = $byNew = $labels;
            usort($byOld, static fn(string $a, string $b): int => $old[$a][1] <=> $old[$b][1]);
            usort($byNew, static fn(string $a, string $b): int => $new[$a][1] <=> $new[$b][1]);
            foreach (array_diff($labels, $this->longestCommonOrder($byOld, $byNew)) as $label) {
                $moved[$label] = true;
            }
        }
        $oldBefore = [];
        foreach (array_keys($old) as $label) {
            $oldBefore[$label] = $this->ancestors($label, $old);
        }
        foreach ($common as $wait) {
            if (isset($moved[$wait]) || ! $isWait($wait)) {
                continue;
            }
            foreach ($common as $other) {
                if (
                    $other !== $wait && (
                        in_array($other, $oldBefore[$wait], true) !== in_array($other, $newBefore[$wait], true)
                        || in_array($wait, $oldBefore[$other], true) !== in_array($wait, $newBefore[$other], true)
                    )
                ) {
                    $moved[$wait] = true;
                    break;
                }
            }
        }
        return $moved;
    }

    /**
     * Record where each labelled step of a blueprint sequence is, and every labelled step that may run before it,
     * using the same enclosing sequence names as sequence(). Malformed input is skipped: compilation rejects it.
     *
     * @param list<string> $before
     * @param array<string, array{string, int}> $positions
     * @param array<string, list<string>> $ancestors
     * @return list<string> Steps that may have run once the sequence ends.
     * @since 4.13.0
     */
    private function walk(
        mixed $steps,
        string $parent,
        string $path,
        array $before,
        array &$positions,
        array &$ancestors
    ): array {
        if (! is_array($steps) || ! array_is_list($steps)) {
            return $before;
        }
        foreach ($steps as $index => $value) {
            if (! is_array($value)) {
                continue;
            }
            $nodePath = $path . '[' . $index . ']';
            $keep = is_string($value['keep'] ?? null) ? $value['keep'] : null;
            $label = $keep ?? (is_string($value['id'] ?? null) ? $value['id'] : null);
            if ($label !== null && ! isset($positions[$label])) {
                $positions[$label] = [$parent, $index];
                $ancestors[$label] = $before;
            }
            $inner = $label === null ? $before : array_merge($before, [$label]);
            $branches = [];
            if (is_array($value['branches'] ?? null)) {
                $owner = $label ?? $nodePath;
                foreach ($value['branches'] as $handle => $branch) {
                    $branches[] = [$branch, $owner . '.' . $handle, $nodePath . '.branches.' . $handle];
                }
            } elseif (array_key_exists('if', $value)) {
                $owner = is_string($value['id'] ?? null) ? $value['id'] : $nodePath;
                foreach (['then', 'else'] as $branch) {
                    $branches[] = [$value[$branch] ?? [], $owner . '.' . $branch, $nodePath . '.' . $branch];
                }
            }
            $after = $inner;
            foreach ($branches as [$branch, $branchParent, $branchPath]) {
                $after = array_merge($after, $this->walk($branch, $branchParent, $branchPath, $inner, $positions, $ancestors));
            }
            $before = array_values(array_unique($after));
        }
        return $before;
    }

    /**
     * Steps that may run before a step of the original blueprint: earlier steps of its sequence with everything
     * inside their branches, then the step that owns the sequence and what runs before that.
     *
     * @param array<string, array{string, int}> $positions
     * @return list<string>
     * @since 4.13.0
     */
    private function ancestors(string $label, array $positions): array
    {
        [$parent, $index] = $positions[$label];
        $earlier = [];
        foreach ($positions as $other => [$otherParent, $otherIndex]) {
            if ($otherParent === $parent && $otherIndex < $index) {
                $earlier[] = (string) $other;
            }
        }
        $result = $earlier;
        foreach (array_keys($positions) as $other) {
            $owner = $positions[$other][0];
            $seen = 0;
            while ($owner !== 'steps' && $seen++ < 32) {
                $owner = strstr($owner, '.', true);
                if ($owner === false || ! isset($positions[$owner])) {
                    break;
                }
                if (in_array($owner, $earlier, true)) {
                    $result[] = (string) $other;
                    break;
                }
                $owner = $positions[$owner][0];
            }
        }
        $owner = $parent === 'steps' ? false : strstr($parent, '.', true);
        if ($owner !== false && isset($positions[$owner])) {
            $result = array_merge($result, [$owner], $this->ancestors($owner, $positions));
        }
        return array_values(array_unique($result));
    }

    /**
     * Longest subsequence of steps in the same order in both lists.
     *
     * @param list<string> $old
     * @param list<string> $new
     * @return list<string>
     * @since 4.13.0
     */
    private function longestCommonOrder(array $old, array $new): array
    {
        $rows = count($old);
        $columns = count($new);
        $length = array_fill(0, $rows + 1, array_fill(0, $columns + 1, 0));
        for ($row = $rows - 1; $row >= 0; $row--) {
            for ($column = $columns - 1; $column >= 0; $column--) {
                $length[$row][$column] = $old[$row] === $new[$column]
                    ? $length[$row + 1][$column + 1] + 1
                    : max($length[$row + 1][$column], $length[$row][$column + 1]);
            }
        }
        $result = [];
        for ($row = 0, $column = 0; $row < $rows && $column < $columns;) {
            if ($old[$row] === $new[$column]) {
                $result[] = $old[$row];
                $row++;
                $column++;
            } elseif ($length[$row + 1][$column] >= $length[$row][$column + 1]) {
                $row++;
            } else {
                $column++;
            }
        }
        return $result;
    }

    /**
     * A native id and slug no step of the current or the original workflow uses.
     *
     * @return array{string, string}
     * @since 4.13.0
     */
    private function freshIdentity(string $base): array
    {
        $slugs = array_column(array_column($this->nodes, 'data'), 'slug');
        $ids = array_column($this->nodes, 'id');
        $number = count($this->nodes) + 1;
        do {
            $slug = $base . $number;
            $id = $base . '_' . $number;
            $number++;
        } while (
            isset($this->reserved[$slug]) || isset($this->reserved[$id])
            || in_array($slug, $slugs, true) || in_array($id, $ids, true)
        );
        return [$id, $slug];
    }

    /**
     * @param array<string, mixed> $value
     * @param array<string, array<string, mixed>> $catalog
     * @since 4.13.0
     */
    private function node(
        array $value,
        array $catalog,
        CompilationContext $context,
        bool $trigger,
        int $lane,
        ?CompilationContext $settingsContext = null
    ): string {
        $this->keys($value, ['type', 'with', 'id', 'branches'], $context);
        $type = $value['type'] ?? null;
        if (! is_string($type) || ! isset($catalog[$type])) {
            $context->fail('type', 'unknown or unavailable step type');
        }
        if ($type === 'if' && ! isset($value['with']['condition'])) {
            $context->fail('type', 'use if/then/else syntax');
        }
        $step = $catalog[$type]['step'];
        if (($step->getElementaryType() === 'trigger') !== $trigger) {
            $context->fail('type', ($trigger ? 'expected one trigger' : 'expected an action or advanced step; a workflow has exactly one trigger, set in the trigger key, and it cannot be a step'));
        }
        if (count($this->nodes) >= 32) {
            $context->fail('', 'maximum workflow size is 32 nodes');
        }
        $parameters = array_key_exists('with', $value) ? $value['with'] : [];
        if (! is_array($parameters) || ($parameters !== [] && array_is_list($parameters))) {
            $context->fail('with', 'expected parameter mapping');
        }
        if ($this->debug) {
            $this->trace[] = ['path' => $context->path, 'type' => $type, 'parameters' => $parameters, 'status' => 'compiling'];
        }
        $number = count($this->nodes) + 1;
        $position = ['x' => $lane * 240, 'y' => ($number - 1) * 140];
        $label = is_string($value['id'] ?? null) ? $value['id'] : null;
        $native = $label !== null ? ($this->identities[$label] ?? null) : null;
        if (
            $native !== null && ! isset($this->reused[$label]) && $native['name'] === $step::getNodeTypeName()
            && ! isset($this->moved[$label])
        ) {
            $this->reused[$label] = true;
            [$id, $slug] = [$native['id'], $native['slug']];
        } else {
            [$id, $slug] = $this->freshIdentity($step->getBaseSlug());
        }
        $fieldContext = $settingsContext ?? $context->at($context->path . '.with');
        if ($trigger) {
            foreach ($catalog[$type]['contract']['references'] ?? [] as $name => $reference) {
                $fieldContext->register($name, $reference['type'], $slug . '.' . $reference['path']);
            }
        }
        $settings = $step->convertBlueprintToSettings($parameters, $fieldContext);
        if (
            $native !== null && $native['name'] === $step::getNodeTypeName()
            && isset($native['settings'], $native['baseline'])
            && is_array($native['settings']) && is_array($native['baseline'])
        ) {
            $settings = $this->mergeSettings($native['settings'], $native['baseline'], $settings);
        }
        $this->handles[$id] = StepHandles::resolve($step, $settings);
        $this->nodes[] = ['id' => $id, 'type' => $step->getReactFlowNodeType(),
            'position' => $position, 'positionAbsolute' => $position, 'width' => 160, 'height' => 68,
            'data' => ['name' => $step::getNodeTypeName(), 'elementaryType' => $step->getElementaryType(),
                'version' => $step->getVersion(), 'slug' => $slug, 'settings' => $settings]];
        if ($this->debug) {
            $this->trace[array_key_last($this->trace)]['status'] = 'compiled';
            $this->trace[array_key_last($this->trace)]['node'] = $this->nodes[array_key_last($this->nodes)];
        }
        return $id;
    }

    /**
     * Apply only converted changes to the original native settings. Comparing compiled baselines also detects
     * changed native references when an earlier step has acquired a new slug.
     *
     * @param array<string, mixed> $original
     * @param array<string, mixed> $baseline
     * @param array<string, mixed> $updated
     * @return array<string, mixed>
     * @since 4.14.0
     */
    private function mergeSettings(array $original, array $baseline, array $updated): array
    {
        foreach (array_unique(array_merge(array_keys($baseline), array_keys($updated))) as $key) {
            $had = array_key_exists($key, $baseline);
            $has = array_key_exists($key, $updated);
            if ($had && $has && $baseline[$key] === $updated[$key]) {
                continue;
            }
            if (! $has) {
                unset($original[$key]);
            } elseif (
                $had && isset($original[$key]) && is_array($original[$key])
                && is_array($baseline[$key]) && is_array($updated[$key])
                && ($key === 'postData' || (! array_is_list($original[$key]) && ! array_is_list($baseline[$key])
                && ! array_is_list($updated[$key])))
            ) {
                $original[$key] = $this->mergeSettings($original[$key], $baseline[$key], $updated[$key]);
            } else {
                $original[$key] = $updated[$key];
            }
        }
        return $original;
    }

    /**
     * @param array<string, mixed> $value
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $node
     * @since 4.13.0
     */
    private function exports(
        array $value,
        array $entry,
        array $node,
        CompilationContext $scope,
        CompilationContext $context
    ): void {
        if (! array_key_exists('id', $value)) {
            return;
        }
        $id = $value['id'];
        if (! is_string($id) || preg_match('/^[a-z][a-z0-9_]{0,31}$/D', $id) !== 1 || isset($this->ids[$id])) {
            $context->fail('id', 'expected a unique identifier (lowercase letters, digits, underscores)');
        }
        $this->ids[$id] = true;
        if ($node['data']['name'] === 'advanced/do.action') {
            foreach ($node['data']['settings']['args'] ?? [] as $arg) {
                if (in_array($arg['type'] ?? '', ['string', 'integer', 'boolean', 'post', 'user'], true)) {
                    $scope->register('steps.' . $id . '.' . $arg['name'], $arg['type'], $node['data']['slug'] . '.' . $arg['name']);
                }
            }
        }
        foreach ($entry['step']->getOutputSchema() as $output) {
            if (
                $node['data']['name'] === 'action/core.send-in-site-notification'
                && in_array($output['name'], ['readBy', 'readingTime'], true)
            ) {
                continue;
            }
            $type = $output['type'];
            if (
                $type === 'array' && ($output['itemsType'] ?? '') === 'integer'
                && in_array($entry['step']::getNodeTypeName(), ['advanced/core.query-post', 'action/core.duplicate-post'], true)
            ) {
                $type = 'posts';
            }
            if (in_array($type, ['string', 'integer', 'boolean', 'email', 'datetime', 'post', 'user', 'posts'], true)) {
                $scope->register(
                    'steps.' . $id . '.' . $output['name'],
                    $type,
                    $node['data']['slug'] . '.' . $output['name']
                );
            }
        }
    }

    /**
     * @param list<array{string, string}> $tails
     * @since 4.13.0
     */
    private function connect(array $tails, string $target): void
    {
        $targetHandle = $this->handle($target, 'target', 'input');
        foreach ($tails as [$source, $handle]) {
            $this->edges[] = ['id' => $source . '-' . $handle . '-' . $target . '-' . $targetHandle,
                'source' => $source, 'target' => $target, 'sourceHandle' => $handle,
                'targetHandle' => $targetHandle, 'type' => 'genericEdge', 'markerEnd' => ['type' => 'arrowclosed']];
        }
    }

    /** @since 4.13.0 */
    private function handle(string $id, string $direction, string $preferred): string
    {
        $handles = array_column($this->handles[$id][$direction] ?? [], 'id');
        if (in_array($preferred, $handles, true) || $handles === []) {
            return $preferred;
        }
        if (count($handles) !== 1) {
            throw new InvalidArgumentException('flow.' . $id . ': node requires explicit branch support');
        }
        return $handles[0];
    }

    /**
     * @return array<string, mixed>
     * @since 4.13.0
     */
    private function mapping(mixed $value, CompilationContext $context): array
    {
        if (! is_array($value) || array_is_list($value)) {
            $context->fail('', 'expected a mapping');
        }
        return $value;
    }

    /**
     * @param array<string, mixed> $value
     * @param list<string> $allowed
     * @since 4.13.0
     */
    private function keys(array $value, array $allowed, CompilationContext $context): void
    {
        foreach (array_diff(array_keys($value), $allowed) as $key) {
            $context->fail((string) $key, 'unknown field');
        }
    }

    /** @since 4.13.0 */
    private function text(mixed $value, int $limit, CompilationContext $context, string $field): string
    {
        if (! is_string($value) || trim($value) === '' || strlen($value) > $limit || str_contains($value, "\0")) {
            $context->fail($field, 'expected nonempty text, at most ' . $limit . ' bytes');
        }
        // phpcs:ignore WordPressVIPMinimum.Functions.StripTags.StripTagsOneParameter -- Pure compiler.
        $text = trim(wp_strip_all_tags($value));
        if ($text === '') {
            $context->fail($field, 'expected plain text');
        }
        return $text;
    }
}
