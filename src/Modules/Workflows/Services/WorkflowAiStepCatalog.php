<?php

namespace PublishPress\Future\Modules\Workflows\Services;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypesModelInterface;

\defined('ABSPATH') || exit;

class WorkflowAiStepCatalog
{
    private HookableInterface $hooks;

    public function __construct(HookableInterface $hooks)
    {
        $this->hooks = $hooks;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function build(StepTypesModelInterface $stepTypesModel): array
    {
        $isPro = (bool) $this->hooks->applyFilters(HooksAbstract::FILTER_IS_PRO, false);
        $catalog = [];

        foreach ($stepTypesModel->getAllStepTypes() as $step) {
            if (! $isPro && $step->isProFeature()) {
                continue;
            }

            $catalog[] = $this->stepToCatalogEntry($step);
        }

        return $catalog;
    }

    /**
     * @param list<array<string, mixed>> $catalog
     *
     * @return array<string, array<string, mixed>>
     */
    public function indexByName(array $catalog): array
    {
        $indexed = [];

        foreach ($catalog as $entry) {
            $indexed[$entry['name']] = $entry;
        }

        return $indexed;
    }

    /**
     * @param list<array<string, mixed>> $catalog
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public static function groupByElementaryType(array $catalog): array
    {
        $grouped = [
            'trigger' => [],
            'action' => [],
            'advanced' => [],
        ];

        foreach ($catalog as $entry) {
            $type = isset($entry['elementaryType']) && is_string($entry['elementaryType'])
                ? $entry['elementaryType']
                : 'other';

            if (! isset($grouped[$type])) {
                $grouped[$type] = [];
            }

            $grouped[$type][] = $entry;
        }

        return $grouped;
    }

    /**
     * @return array<string, mixed>
     */
    private function stepToCatalogEntry(StepTypeInterface $step): array
    {
        $stepClass = get_class($step);
        $handleSchema = $step->getHandleSchema();
        $settingFields = $this->extractSettingFields($step->getSettingsSchema());

        return [
            'name' => $stepClass::getNodeTypeName(),
            'label' => $step->getLabel(),
            'description' => $step->getDescription(),
            'elementaryType' => $step->getElementaryType(),
            'type' => $step->getReactFlowNodeType(),
            'version' => $step->getVersion(),
            'baseSlug' => $step->getBaseSlug(),
            'handleSchema' => [
                'source' => $handleSchema['source'] ?? [],
                'target' => $handleSchema['target'] ?? [],
            ],
            'settingFields' => $settingFields,
        ];
    }

    /**
     * @param list<array<string, mixed>> $settingsSchema
     *
     * @return list<array<string, mixed>>
     */
    private function extractSettingFields(array $settingsSchema): array
    {
        $fields = [];

        foreach ($settingsSchema as $panel) {
            if (! is_array($panel)) {
                continue;
            }

            foreach ($panel['fields'] ?? [] as $field) {
                if (! is_array($field) || empty($field['name']) || ! is_string($field['name'])) {
                    continue;
                }

                $entry = [
                    'name' => $field['name'],
                    'type' => isset($field['type']) && is_string($field['type']) ? $field['type'] : 'unknown',
                ];

                if (array_key_exists('default', $field)) {
                    $entry['default'] = $field['default'];
                }

                if (! empty($field['label']) && is_string($field['label'])) {
                    $entry['label'] = $field['label'];
                }

                $fields[] = $entry;
            }
        }

        return $fields;
    }
}