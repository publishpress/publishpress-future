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
                unset($contract['parameters'][$name]['key']);
                unset($contract['parameters'][$name]['allow_empty']);
                unset($contract['parameters'][$name]['allow_select_all']);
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

    /**
     * Compact prompt descriptions, generated from the same contracts as compilation.
     *
     * @param array<string, array<string, mixed>> $catalog
     * @since 4.14.0
     */
    public function signatures(array $catalog): string
    {
        $lines = [];
        $sets = [];
        foreach ($catalog as $name => $entry) {
            $contract = $entry['contract'];
            $parameters = [];
            foreach ($contract['parameters'] ?? [] as $parameter => $field) {
                $parameters[] = $parameter . (($field['required'] ?? false) ? '' : '?') . ': ' . $field['type']
                    . (isset($field['choices']) ? '[' . implode('|', $field['choices']) . ']' : '')
                    . (isset($field['min'], $field['max']) ? '[' . $field['min'] . '..' . $field['max'] . ']' : '');
            }
            $line = $name . '(' . implode(', ', $parameters) . ') — ' . $entry['step']->getLabel();
            if ($entry['step']->isProFeature()) {
                $line .= ' [Pro]';
            }
            $references = [];
            foreach ($contract['references'] ?? [] as $reference => $definition) {
                $references[] = $reference . ':' . $definition['type'];
            }
            if ($references !== []) {
                $key = implode(', ', $references);
                if (! isset($sets[$key])) {
                    $base = explode('.', $references[0], 3)[1] ?? 'event';
                    $label = '@' . preg_replace('/[^a-z0-9_]/', '', strtolower($base));
                    $candidate = $label;
                    $number = 2;
                    while (in_array($candidate, $sets, true)) {
                        $candidate = $label . $number++;
                    }
                    $sets[$key] = $candidate;
                }
                $line .= ' refs ' . $sets[$key];
            }
            $outputs = [];
            foreach ($entry['step']->getOutputSchema() as $output) {
                if (($output['type'] ?? '') !== 'input') {
                    $outputs[] = $output['name'] . ':' . $output['type'];
                }
            }
            if ($outputs !== []) {
                $line .= ' -> ' . implode(', ', $outputs);
            }
            if (isset($contract['note'])) {
                $line .= ' — ' . $contract['note'];
            }
            $lines[] = $line;
        }
        $legend = [
            '? means optional; refs names event references; -> names step outputs.',
            'post: post reference; post_types and post_statuses: registered slugs; post_ids and post_authors: positive IDs; post_terms: {taxonomy,term} pairs; status: registered status slug.',
            'expression: text, {ref: name}, or text containing {{name}}; email: comma-separated addresses or email references.',
            'duration: positive number and unit (minutes, hours, days, weeks, months); condition: comparison or all/any group.',
            'user: user reference; role: registered role slug; roles: list of role slugs; user_ids: list of positive user IDs.',
            'choice: one listed value; options: 1-5 unique {name,label,hint?} objects.',
            'terms: {taxonomy, terms: [term IDs or slugs], selectAll?: boolean}; selectAll is only for removal.',
            'debug_data: {input: true} for all input, or text or a declared reference.',
            'workflow: workflow reference, including workflow.current; args: [{name,type,expression?}] where type is integer, string, boolean, object, array, post or user.',
            'post_data: object of updated fields title, content, excerpt, name, author (user ID list), discussion (commentStatus and pingStatus), or date; passwords are private.',
            'confirmation: {enabled: boolean, message: text}; date_range: {start: text, end: text}; customer_filter: {mode: any|guest|user|role, userIds?: [IDs], roles?: [role slugs]}.',
            'choice_list: list of listed values; schedule: editor schedule object with whenToRun, dateSource, recurrence, repeatUntil and related timing fields.',
            'For post.query where, use query.id, query.author, query.type, query.status, query.title, query.content, query.name, query.parent or query.date as left-side references.',
        ];
        foreach ($sets as $references => $label) {
            $legend[] = $label . ' = ' . $references;
        }
        return implode("\n", array_merge($legend, $lines));
    }
}
