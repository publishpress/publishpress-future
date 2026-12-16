<?php

/**
 * Validate compiled connections against native node metadata.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;

\defined('ABSPATH') || exit;

class NativeGraphValidator
{
    /**
     * Check native identity, declared handles, connectivity, and required connections.
     *
     * @param array<string, mixed> $flow
     * @param array<string, array<string, mixed>> $catalog
     * @param list<string> $preserved IDs of unchanged native steps without blueprint support.
     *
     * @since 4.13.0
     */
    public function validate(array $flow, array $catalog, array $preserved = []): void
    {
        $definitions = [];
        foreach ($catalog as $entry) {
            $definitions[$entry['step']::getNodeTypeName()] = $entry['step'];
        }
        $nodes = array_column($flow['nodes'], null, 'id');
        if (count($nodes) !== count($flow['nodes'])) {
            throw new InvalidArgumentException('flow: duplicate node ID');
        }
        $incoming = $outgoing = [];
        $successors = [];
        foreach ($flow['edges'] as $edge) {
            foreach (['source' => 'sourceHandle', 'target' => 'targetHandle'] as $end => $handle) {
                $node = $nodes[$edge[$end]] ?? null;
                if ($node === null) {
                    throw new InvalidArgumentException('flow: dangling connection');
                }
                if (in_array($node['id'], $preserved, true)) {
                    continue;
                }
                $definition = $definitions[$node['data']['name']];
                $handles = array_column(StepHandles::resolve($definition, $node['data']['settings'])[$end], 'id');
                if (! in_array($edge[$handle], $handles, true)) {
                    throw new InvalidArgumentException('flow: undeclared connection handle');
                }
            }
            $incoming[$edge['target']] = true;
            $outgoing[$edge['source']] = true;
            $successors[$edge['source']][] = $edge['target'];
        }
        foreach ($nodes as $id => $node) {
            if (in_array($id, $preserved, true)) {
                continue;
            }
            $definition = $definitions[$node['data']['name']];
            $settings = $node['data']['settings'];
            foreach ($definition->getSettingsSchema() as $group) {
                foreach ($group['fields'] ?? [] as $field) {
                    $value = $settings[$field['name']] ?? null;
                    if ($value === null) {
                        continue;
                    }
                    $valid = match ($field['type']) {
                        'postInput' => is_string($value['variable'] ?? null),
                        'postStatus' => is_string($value['status'] ?? null),
                        'expression' => is_string($value['expression'] ?? null),
                        'conditional' => is_array($value['json'] ?? null)
                            && is_string($value['natural'] ?? null),
                        'postFilter' => isset($value['json'])
                            ? is_array($value['json']) && $value['json'] !== []
                            : is_array($value['postType'] ?? null),
                        'schedule' => isset($value['whenToRun'], $value['dateSource'], $value['recurrence']),
                        default => true,
                    };
                    if (! $valid) {
                        throw new InvalidArgumentException('flow.' . $id . '.' . $field['name'] . ': invalid native field');
                    }
                }
            }
            foreach ($definition->getValidationSchema()['settings']['rules'] ?? [] as $rule) {
                if ($rule['rule'] !== 'required' || ! empty($rule['conditions'])) {
                    continue;
                }
                if (isset($rule['condition']['field'])) {
                    $conditionValue = $settings;
                    foreach (explode('.', $rule['condition']['field']) as $part) {
                        $conditionValue = is_array($conditionValue) ? ($conditionValue[$part] ?? null) : null;
                    }
                    if ($conditionValue !== ($rule['condition']['value'] ?? null)) {
                        continue;
                    }
                }
                $value = $settings;
                foreach (explode('.', $rule['field']) as $part) {
                    $value = is_array($value) ? ($value[$part] ?? null) : null;
                }
                if ($value === null || $value === '' || $value === []) {
                    throw new InvalidArgumentException('flow.' . $id . '.' . $rule['field'] . ': required native field');
                }
            }
            foreach ($definition->getValidationSchema()['connections']['rules'] ?? [] as $rule) {
                if (
                    ($rule['rule'] === 'hasIncomingConnection' && ! isset($incoming[$id]))
                    || ($rule['rule'] === 'hasOutgoingConnection' && ! isset($outgoing[$id]))
                ) {
                    throw new InvalidArgumentException('flow.' . $id . ': ' . $rule['rule'] . ' required');
                }
            }
        }
        // The existing engine expands DAGs into routine trees. Bound that expansion too.
        $sizes = [];
        foreach (array_reverse(array_keys($nodes)) as $id) {
            $sizes[$id] = 1;
            foreach ($successors[$id] ?? [] as $target) {
                if (! isset($sizes[$target])) {
                    throw new InvalidArgumentException('flow: connections must form a forward acyclic graph');
                }
                $sizes[$id] += $sizes[$target];
            }
            if ($sizes[$id] > 2048) {
                throw new InvalidArgumentException('flow: routine exceeds 2048 steps; simplify consecutive branches');
            }
        }
    }
}
