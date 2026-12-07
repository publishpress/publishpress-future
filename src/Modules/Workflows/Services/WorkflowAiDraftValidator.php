<?php

namespace PublishPress\Future\Modules\Workflows\Services;

use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;
use WP_Error;

\defined('ABSPATH') || exit;

class WorkflowAiDraftValidator
{
    public const ERROR_INVALID_DRAFT = 'publishpressfuture_workflow_ai_invalid_draft';

    private WorkflowAiSettingNormalizer $settingNormalizer;

    private WorkflowAiHandleResolver $handleResolver;

    public function __construct(
        ?WorkflowAiSettingNormalizer $settingNormalizer = null,
        ?WorkflowAiHandleResolver $handleResolver = null
    ) {
        $this->settingNormalizer = $settingNormalizer ?? new WorkflowAiSettingNormalizer();
        $this->handleResolver = $handleResolver ?? new WorkflowAiHandleResolver();
    }

    /**
     * @param array<string, mixed> $draft
     * @param array<string, array<string, mixed>> $catalogByName
     *
     * @return array{title: string, nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>}|\WP_Error
     */
    public function validateAndNormalize(array $draft, array $catalogByName)
    {
        $title = $this->normalizeTitle(isset($draft['title']) ? (string) $draft['title'] : '');

        $rawNodes = $draft['nodes'] ?? null;
        $rawEdges = $draft['edges'] ?? null;

        if (! is_array($rawNodes) || ! is_array($rawEdges)) {
            return new WP_Error(
                self::ERROR_INVALID_DRAFT,
                __('The AI response did not include a valid workflow structure.', 'post-expirator'),
                ['status' => 422]
            );
        }

        $normalizedNodes = [];
        $nodeIds = [];
        $hasTrigger = false;
        $hasAction = false;

        foreach ($rawNodes as $rawNode) {
            if (! is_array($rawNode)) {
                continue;
            }

            $normalized = $this->normalizeNode($rawNode, $catalogByName);

            if ($normalized === null) {
                continue;
            }

            $nodeId = $normalized['id'];

            if (isset($nodeIds[$nodeId])) {
                return new WP_Error(
                    self::ERROR_INVALID_DRAFT,
                    __('The AI draft contains duplicate step IDs.', 'post-expirator'),
                    ['status' => 422]
                );
            }

            $normalizedNodes[] = $normalized;
            $nodeIds[$nodeId] = true;

            $elementaryType = $normalized['data']['elementaryType'] ?? '';

            if ($elementaryType === StepTypesModel::STEP_TYPE_TRIGGER) {
                $hasTrigger = true;
            }

            if ($elementaryType === StepTypesModel::STEP_TYPE_ACTION) {
                $hasAction = true;
            }
        }

        if (empty($normalizedNodes)) {
            return new WP_Error(
                self::ERROR_INVALID_DRAFT,
                __('The AI draft did not include any valid workflow steps.', 'post-expirator'),
                ['status' => 422]
            );
        }

        if (! $hasTrigger || ! $hasAction) {
            return new WP_Error(
                self::ERROR_INVALID_DRAFT,
                __('The AI draft must include at least one trigger and one action.', 'post-expirator'),
                ['status' => 422]
            );
        }

        $normalizedEdges = [];

        foreach ($rawEdges as $rawEdge) {
            if (! is_array($rawEdge)) {
                continue;
            }

            $normalizedEdge = $this->normalizeEdge($rawEdge, $catalogByName, $nodeIds, $normalizedNodes);

            if ($normalizedEdge !== null) {
                $normalizedEdges[] = $normalizedEdge;
            }
        }

        return [
            'title' => $title,
            'nodes' => $normalizedNodes,
            'edges' => $normalizedEdges,
        ];
    }

    /**
     * Sanitize AI workflow title for post_title (max 80 chars; empty allowed).
     */
    private function normalizeTitle(string $rawTitle): string
    {
        $title = \sanitize_text_field($rawTitle);
        $title = \wp_strip_all_tags($title);
        $title = trim($title);

        if ($title !== '') {
            $title = (string) preg_replace('/\s+/u', ' ', $title);
        }

        if ($title === '') {
            return '';
        }

        if (function_exists('mb_substr')) {
            return mb_substr($title, 0, 80);
        }

        return substr($title, 0, 80);
    }

    /**
     * @param array<string, mixed> $rawNode
     * @param array<string, array<string, mixed>> $catalogByName
     *
     * @return array<string, mixed>|null
     */
    private function normalizeNode(array $rawNode, array $catalogByName): ?array
    {
        $name = isset($rawNode['name']) ? (string) $rawNode['name'] : '';

        if ($name === '' || ! isset($catalogByName[$name])) {
            return null;
        }

        $catalogEntry = $catalogByName[$name];
        $id = isset($rawNode['id']) ? \sanitize_key((string) $rawNode['id']) : '';

        if ($id === '') {
            return null;
        }

        $slug = isset($rawNode['slug']) ? \sanitize_text_field((string) $rawNode['slug']) : '';

        if ($slug === '') {
            $slug = ($catalogEntry['baseSlug'] ?? 'node') . '1';
        }

        $position = $this->normalizePosition($rawNode['position'] ?? null);
        $settings = $this->filterSettings(
            $this->parseRawSettings($rawNode['settings'] ?? null),
            $catalogEntry
        );

        return [
            'id' => $id,
            'type' => (string) ($catalogEntry['type'] ?? 'generic'),
            'position' => $position,
            'data' => [
                'name' => $name,
                'elementaryType' => (string) ($catalogEntry['elementaryType'] ?? ''),
                'version' => (int) ($catalogEntry['version'] ?? 1),
                'slug' => $slug,
                'settings' => $settings,
            ],
        ];
    }

    /**
     * @param mixed $rawSettings Object from legacy prompts or JSON string from structured output.
     *
     * @return array<string, mixed>
     */
    private function parseRawSettings($rawSettings): array
    {
        if (is_array($rawSettings)) {
            return $rawSettings;
        }

        if (! is_string($rawSettings) || $rawSettings === '') {
            return [];
        }

        $decoded = json_decode($rawSettings, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array{x: float, y: float}
     */
    private function normalizePosition($position): array
    {
        if (! is_array($position)) {
            return ['x' => 0, 'y' => 0];
        }

        return [
            'x' => isset($position['x']) ? (float) $position['x'] : 0.0,
            'y' => isset($position['y']) ? (float) $position['y'] : 0.0,
        ];
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, mixed> $catalogEntry
     *
     * @return array<string, mixed>
     */
    private function filterSettings(array $settings, array $catalogEntry): array
    {
        $settingFields = $catalogEntry['settingFields'] ?? [];

        if (! is_array($settingFields)) {
            return [];
        }

        $filtered = [];

        foreach ($settingFields as $field) {
            if (! is_array($field) || empty($field['name']) || ! is_string($field['name'])) {
                continue;
            }

            $fieldName = $field['name'];
            $hasValue = array_key_exists($fieldName, $settings);
            $rawValue = $hasValue ? $settings[$fieldName] : null;
            $normalized = $this->settingNormalizer->normalize($field, $rawValue);

            if ($normalized !== null) {
                if (is_array($normalized) && isset($field['default']) && is_array($field['default'])) {
                    $normalized = $this->settingNormalizer->mergeWithFieldDefault(
                        $field['default'],
                        $normalized
                    );
                }

                $filtered[$fieldName] = $normalized;
            }
        }

        return $filtered;
    }

    /**
     * @param array<string, mixed> $rawEdge
     * @param array<string, array<string, mixed>> $catalogByName
     * @param array<string, bool> $nodeIds
     * @param list<array<string, mixed>> $normalizedNodes
     *
     * @return array<string, mixed>|null
     */
    private function normalizeEdge(
        array $rawEdge,
        array $catalogByName,
        array $nodeIds,
        array $normalizedNodes
    ): ?array {
        $source = isset($rawEdge['source']) ? \sanitize_key((string) $rawEdge['source']) : '';
        $target = isset($rawEdge['target']) ? \sanitize_key((string) $rawEdge['target']) : '';

        if ($source === '' || $target === '' || ! isset($nodeIds[$source]) || ! isset($nodeIds[$target])) {
            return null;
        }

        $sourceNode = $this->findNodeById($normalizedNodes, $source);
        $targetNode = $this->findNodeById($normalizedNodes, $target);

        if ($sourceNode === null || $targetNode === null) {
            return null;
        }

        $sourceName = $sourceNode['data']['name'] ?? '';
        $targetName = $targetNode['data']['name'] ?? '';

        $sourceCatalog = is_string($sourceName) && isset($catalogByName[$sourceName])
            ? $catalogByName[$sourceName]
            : null;
        $targetCatalog = is_string($targetName) && isset($catalogByName[$targetName])
            ? $catalogByName[$targetName]
            : null;

        if ($sourceCatalog === null || $targetCatalog === null) {
            return null;
        }

        $sourceHandleSchema = $sourceCatalog['handleSchema']['source'] ?? [];
        $targetHandleSchema = $targetCatalog['handleSchema']['target'] ?? [];

        if (! is_array($sourceHandleSchema)) {
            $sourceHandleSchema = [];
        }

        if (! is_array($targetHandleSchema)) {
            $targetHandleSchema = [];
        }

        $sourceHandles = $this->handleResolver->resolveHandleIds($sourceHandleSchema, $sourceNode);
        $targetHandles = $this->handleResolver->resolveHandleIds($targetHandleSchema, $targetNode);

        $sourceHandle = isset($rawEdge['sourceHandle'])
            ? \sanitize_key((string) $rawEdge['sourceHandle'])
            : $this->defaultHandle($sourceHandles, 'output');
        $targetHandle = isset($rawEdge['targetHandle'])
            ? \sanitize_key((string) $rawEdge['targetHandle'])
            : $this->defaultHandle($targetHandles, 'input');

        if (! $this->isValidHandle($sourceHandle, $sourceHandles)) {
            return null;
        }

        if (! $this->isValidHandle($targetHandle, $targetHandles)) {
            return null;
        }

        $edgeId = isset($rawEdge['id']) ? \sanitize_key((string) $rawEdge['id']) : '';

        if ($edgeId === '') {
            $edgeId = \sanitize_key($source . '-' . $sourceHandle . '-' . $target . '-' . $targetHandle);
        }

        $edge = [
            'id' => $edgeId,
            'source' => $source,
            'target' => $target,
            'type' => 'genericEdge',
            'markerEnd' => [
                'type' => 'arrowclosed',
            ],
        ];

        if ($sourceHandle !== '') {
            $edge['sourceHandle'] = $sourceHandle;
        }

        if ($targetHandle !== '') {
            $edge['targetHandle'] = $targetHandle;
        }

        return $edge;
    }

    /**
     * @param list<array<string, mixed>> $nodes
     *
     * @return array<string, mixed>|null
     */
    private function findNodeById(array $nodes, string $id): ?array
    {
        foreach ($nodes as $node) {
            if (($node['id'] ?? '') === $id) {
                return $node;
            }
        }

        return null;
    }

    /**
     * @param list<string> $handles
     */
    private function defaultHandle(array $handles, string $fallback): string
    {
        if ($handles === []) {
            return '';
        }

        if (in_array($fallback, $handles, true)) {
            return $fallback;
        }

        return $handles[0];
    }

    /**
     * @param list<string> $handles
     */
    private function isValidHandle(string $handle, array $handles): bool
    {
        if ($handle === '' && $handles === []) {
            return true;
        }

        return in_array($handle, $handles, true);
    }
}