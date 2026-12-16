<?php

/**
 * Convert post trigger filters between blueprints and native settings.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

\defined('ABSPATH') || exit;

trait ConvertsPostTriggerFilter
{
    /** @since 4.14.0 */
    public function convertBlueprintToSettings(array $parameters, CompilationContext $context): array
    {
        $schema = array_intersect_key($this->getBlueprintDefinition()['parameters'], array_flip(
            ['post_types', 'post_statuses', 'post_ids', 'post_authors', 'post_terms', 'where']
        ));
        FieldCompiler::validate($parameters, $schema, $context);
        if (isset($parameters['where'])) {
            if (array_intersect(['post_types', 'post_statuses', 'post_ids', 'post_authors', 'post_terms'], array_keys($parameters))) {
                $context->fail('where', 'use either filter lists or where');
            }
            return ['postQuery' => FieldCompiler::condition($parameters['where'], $context)];
        }
        if (! isset($parameters['post_types']) && $this->postFilterRequiresType()) {
            $context->fail('post_types', 'required when where is omitted');
        }
        $query = ['postSource' => 'custom'];
        if (isset($parameters['post_types'])) {
            $query['postType'] = $context->postTypes($parameters['post_types']);
        }
        foreach ($parameters['post_statuses'] ?? [] as $status) {
            $context->status($status);
        }
        foreach (['post_statuses' => 'postStatus', 'post_ids' => 'postId', 'post_authors' => 'postAuthor'] as $name => $key) {
            if (! array_key_exists($name, $parameters)) {
                continue;
            }
            if (! array_is_list($parameters[$name])) {
                $context->fail($name, 'expected a list');
            }
            if ($name !== 'post_statuses') {
                foreach ($parameters[$name] as $id) {
                    if (! is_int($id) || $id < 1) {
                        $context->fail($name, 'expected positive IDs');
                    }
                }
            }
            $query[$key] = $parameters[$name];
        }
        if (isset($parameters['post_terms'])) {
            if (! array_is_list($parameters['post_terms'])) {
                $context->fail('post_terms', 'expected a list of taxonomy and term pairs');
            }
            $query['postTerms'] = [];
            foreach ($parameters['post_terms'] as $term) {
                if (! is_array($term) || array_diff(array_keys($term), ['taxonomy', 'term']) || ! isset($term['term'])) {
                    $context->fail('post_terms', 'expected taxonomy and term');
                }
                $taxonomy = $context->taxonomy($term['taxonomy'] ?? null, 'post_terms');
                $query['postTerms'][] = $taxonomy . ':' . $context->term($term['term'], $taxonomy, 'post_terms');
            }
        }
        return ['postQuery' => $query];
    }

    /** @since 4.14.0 */
    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        $query = $settings['postQuery'] ?? [];
        if (isset($query['json'])) {
            return ['where' => $context->condition($query['json'])];
        }
        $parameters = [];
        if (array_key_exists('postType', $query)) {
            $parameters['post_types'] = $query['postType'];
        }
        foreach (['postStatus' => 'post_statuses', 'postId' => 'post_ids', 'postAuthor' => 'post_authors'] as $native => $name) {
            if (array_key_exists($native, $query)) {
                $parameters[$name] = $query[$native];
            }
        }
        if (array_key_exists('postTerms', $query)) {
            if (! is_array($query['postTerms']) || ! array_is_list($query['postTerms'])) {
                throw new \InvalidArgumentException('workflow: invalid post term filter');
            }
            $parameters['post_terms'] = [];
            foreach ($query['postTerms'] as $term) {
                if (! is_string($term) || preg_match('/^([^:]+):([1-9][0-9]*)$/D', $term, $match) !== 1) {
                    throw new \InvalidArgumentException('workflow: post term filter cannot be represented');
                }
                $parameters['post_terms'][] = ['taxonomy' => $match[1], 'term' => (int) $match[2]];
            }
        }
        return $parameters;
    }
    /** @since 4.14.0 */
    protected function postFilterRequiresType(): bool
    {
        return true;
    }
}
