<?php

/**
 * Available workflow language contracts and native step metadata.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;

\defined('ABSPATH') || exit;

class StepCatalog
{
    /**
     * Callers supply only currently registered, available step instances.
     *
     * @param array<mixed> $steps
     * @return array<string, array<string, mixed>>
     *
     * @since 4.13.0
     */
    public function build(array $steps, bool $isPro): array
    {
        $catalog = [];
        foreach ($steps as $step) {
            if (! $step instanceof StepTypeInterface || ! $step instanceof BlueprintStepInterface) {
                continue;
            }
            if ($step->isProFeature() && ! $isPro) {
                continue;
            }
            $contract = $step->getBlueprintDefinition();
            $name = $contract['name'];
            if (isset($catalog[$name])) {
                throw new InvalidArgumentException('catalog: duplicate language step ' . $name);
            }
            $catalog[$name] = ['step' => $step, 'contract' => $contract];
        }
        return $catalog;
    }

    /**
     * This exact contract set is also used by the compiler.
     *
     * @param array<string, array<string, mixed>> $catalog
     * @return list<array<string, mixed>>
     *
     * @since 4.13.0
     */
    public function describe(array $catalog): array
    {
        $contracts = [];
        foreach ($catalog as $entry) {
            $contract = $entry['contract'];
            foreach (array_keys($contract['parameters'] ?? []) as $name) {
                unset($contract['parameters'][$name]['setting']);
            }
            // Structured steps describe their blueprint syntax, not the compiler's internal parameter wrapper.
            if (isset($contract['syntax'])) {
                unset($contract['parameters']);
            }
            $contract['elementaryType'] = $entry['step']->getElementaryType();
            $contract['outputs'] = array_map(
                static fn(array $output): array => ['name' => $output['name'], 'type' => $output['type']],
                $entry['step']->getOutputSchema()
            );
            $contracts[] = $contract;
        }
        return $contracts;
    }
}
