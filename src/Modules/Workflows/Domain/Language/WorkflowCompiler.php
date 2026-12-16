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

    /** @var array<string, array<string, string>> */
    private array $identities = [];

    /** @var array<string, true> Native IDs and slugs that new steps must not take. */
    private array $reserved = [];

    /** @var array<string, true> */
    private array $reused = [];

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
     * @param array<string, array<string, string>> $identities Native id, slug and step name by blueprint id, so
     *        unchanged steps keep the identity that scheduled actions and references already use.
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
    ): array
    {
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
        $context = $context->at($context->path);
        $this->keys($blueprint, ['version', 'title', 'description', 'trigger', 'steps'], $context);
        if (($blueprint['version'] ?? null) !== 1) {
            $context->fail('version', 'expected version 1');
        }
        $title = $this->text($blueprint['title'] ?? null, 120, $context, 'title');
        $description = array_key_exists('description', $blueprint)
            ? $this->text($blueprint['description'], 300, $context, 'description') : '';
        $trigger = $this->mapping($blueprint['trigger'] ?? null, $context->at('trigger'));
        $triggerId = $this->node($trigger, $catalog, $context->at('trigger'), true, 0);
        $triggerNode = $this->nodes[0];
        $contract = $catalog[$trigger['type']]['contract'];
        foreach ($contract['references'] ?? [] as $name => $reference) {
            $context->register($name, $reference['type'], $triggerNode['data']['slug'] . '.' . $reference['path']);
        }
        $this->exports($trigger, $catalog[$trigger['type']], $triggerNode, $context, $context->at('trigger'));
        $steps = $blueprint['steps'] ?? null;
        if (! is_array($steps) || ! array_is_list($steps) || $steps === []) {
            $context->fail('steps', 'expected a nonempty sequence');
        }
        $this->sequence(
            $steps,
            [[$triggerId, $this->handle($triggerId, 'source', 'output')]],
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
                $id = $this->keep($value['keep'], $context, $lane);
                $this->connect($incoming, $id);
                $sources = array_column($this->handles[$id]['source'], 'id');
                if ($sources === []) {
                    if (array_key_exists('branches', $value)) {
                        $context->fail('branches', 'this existing step has no branches');
                    }
                    $incoming = [];
                    continue;
                }
                if (count($sources) === 1) {
                    if (array_key_exists('branches', $value)) {
                        $context->fail('branches', 'this existing step has no branches');
                    }
                    $incoming = [[$id, $sources[0]]];
                    continue;
                }
                $branches = ! array_key_exists('branches', $value) || $value['branches'] === [] ? [] : $this->mapping($value['branches'], $context->at($nodePath . '.branches'));
                $this->keys($branches, $sources, $context->at($nodePath . '.branches'));
                $tails = [];
                foreach ($sources as $position => $handle) {
                    $branchSteps = $branches[$handle] ?? [];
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
            $incoming = [[$id, $this->handle($id, 'source', 'output')]];
        }
        return $incoming;
    }

    /**
     * Reuse an existing native step that blueprints cannot describe, unchanged.
     *
     * @since 4.13.0
     */
    private function keep(mixed $label, CompilationContext $context, int $lane): string
    {
        if (! is_string($label) || ! isset($this->preserved[$label])) {
            $context->fail('keep', 'unknown existing step');
        }
        if (isset($this->kept[$label])) {
            $context->fail('keep', 'an existing step can be used only once');
        }
        if (count($this->nodes) >= 32) {
            $context->fail('', 'maximum workflow size is 32 nodes');
        }
        $native = $this->preserved[$label]['node'];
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
        $this->keys($value, ['type', 'with', 'id'], $context);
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
        $settings = $step->compileLanguageSettings($parameters, $settingsContext ?? $context->at($context->path . '.with'));
        $number = count($this->nodes) + 1;
        $position = ['x' => $lane * 240, 'y' => ($number - 1) * 140];
        $label = is_string($value['id'] ?? null) ? $value['id'] : null;
        $native = $label !== null ? ($this->identities[$label] ?? null) : null;
        if ($native !== null && ! isset($this->reused[$label]) && $native['name'] === $step::getNodeTypeName()) {
            $this->reused[$label] = true;
            [$id, $slug] = [$native['id'], $native['slug']];
        } else {
            $taken = array_column(array_column($this->nodes, 'data'), 'slug');
            do {
                $slug = $step->getBaseSlug() . $number;
                $id = $step->getBaseSlug() . '_' . $number;
                $number++;
            } while (isset($this->reserved[$slug]) || isset($this->reserved[$id]) || in_array($slug, $taken, true));
        }
        $this->handles[$id] = $step->getHandleSchema();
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
        foreach ($entry['step']->getOutputSchema() as $output) {
            if (in_array($output['type'], ['string', 'integer', 'boolean', 'email', 'datetime', 'post'], true)) {
                $scope->register(
                    'steps.' . $id . '.' . $output['name'],
                    $output['type'],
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
        $text = trim(strip_tags($value));
        if ($text === '') {
            $context->fail($field, 'expected plain text');
        }
        return $text;
    }
}
