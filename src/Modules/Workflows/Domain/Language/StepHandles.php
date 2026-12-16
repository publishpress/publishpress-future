<?php

/**
 * Resolve the handles available for a step's native settings.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use PublishPress\Future\Modules\Workflows\Domain\Engine\JsonLogicEngine;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;

\defined('ABSPATH') || exit;

class StepHandles
{
    /**
     * @param array<string, mixed> $settings
     * @return array<string, list<array<string, mixed>>>
     * @since 4.14.0
     */
    public static function resolve(StepTypeInterface $step, array $settings): array
    {
        $schema = $step->getHandleSchema();
        $result = ['source' => [], 'target' => []];
        foreach ($result as $side => $_) {
            foreach ($schema[$side] ?? [] as $handle) {
                if (isset($handle['conditions']) && ! (new JsonLogicEngine())->apply($handle['conditions'], $settings)) {
                    continue;
                }
                $type = $handle['type'] ?? '';
                if (is_string($type) && str_starts_with($type, '__dynamic__:')) {
                    foreach ($settings[substr($type, 12)] ?? [] as $option) {
                        if (is_array($option) && is_string($option['name'] ?? null)) {
                            $result[$side][] = ['id' => $option['name'], 'label' => $option['label'] ?? $option['name']];
                        }
                    }
                } else {
                    $result[$side][] = $handle;
                }
            }
        }
        return $result;
    }
}
