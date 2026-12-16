<?php

/**
 * Describe every step type in the editor, so the model knows what exists even where it cannot build it yet.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Ai;

use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;

\defined('ABSPATH') || exit;

class StepInventory
{
    private const KINDS = ['trigger' => 'Triggers', 'action' => 'Actions', 'advanced' => 'Flow control and advanced'];

    /**
     * @param array<mixed> $steps All registered step types.
     * @param list<array<string, mixed>> $categories Category name and label, as the inserter shows them.
     * @param array<string, array<string, mixed>> $catalog Steps the language can build, by language name.
     * @since 4.13.0
     */
    public function describe(array $steps, array $categories, array $catalog): string
    {
        $languageNames = [];
        foreach ($catalog as $name => $entry) {
            $languageNames[$entry['step']::getNodeTypeName()] = $name;
        }
        $categoryLabels = [];
        foreach ($categories as $category) {
            $categoryLabels[(string) ($category['name'] ?? '')] = (string) ($category['label'] ?? $category['name'] ?? '');
        }
        $groups = [];
        foreach ($steps as $step) {
            if (! $step instanceof StepTypeInterface) {
                continue;
            }
            $kind = $step->getElementaryType();
            if (! isset(self::KINDS[$kind])) {
                continue;
            }
            $language = $languageNames[$step::getNodeTypeName()] ?? null;
            if ($language !== null) {
                continue;
            }
            $flags = array_filter([$language === null ? 'manual only' : null, $step->isProFeature() ? 'Pro' : null]);
            $entry = $step->getLabel() . ($language !== null ? ' [' . $language . ']' : '')
                . ($flags !== [] ? ' (' . implode(', ', $flags) . ')' : '');
            $category = $categoryLabels[$step->getCategory()] ?? $step->getCategory();
            $groups[$kind][$category][] = $entry;
        }
        $lines = [];
        foreach (self::KINDS as $kind => $heading) {
            if (empty($groups[$kind])) {
                continue;
            }
            $lines[] = $heading . ':';
            foreach ($groups[$kind] as $category => $entries) {
                $lines[] = '- ' . $category . ': ' . implode('; ', $entries);
            }
        }
        return implode("\n", $lines);
    }
}
