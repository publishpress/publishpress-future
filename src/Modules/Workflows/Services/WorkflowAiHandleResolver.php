<?php

namespace PublishPress\Future\Modules\Workflows\Services;

\defined('ABSPATH') || exit;

class WorkflowAiHandleResolver
{
    /**
     * @param list<array<string, mixed>> $handles
     * @param array<string, mixed> $node Normalized workflow node (id, type, position, data)
     *
     * @return list<string>
     */
    public function resolveHandleIds(array $handles, array $node): array
    {
        $resolved = [];

        foreach ($this->resolveHandles($handles, $node) as $handle) {
            if (! empty($handle['id']) && is_string($handle['id'])) {
                $resolved[] = $handle['id'];
            }
        }

        return $resolved;
    }

    /**
     * @param list<array<string, mixed>> $handles
     * @param array<string, mixed> $node
     *
     * @return list<array<string, mixed>>
     */
    public function resolveHandles(array $handles, array $node): array
    {
        $settings = $node['data']['settings'] ?? [];

        if (! is_array($settings)) {
            $settings = [];
        }

        $resolved = [];

        foreach ($handles as $handle) {
            if (! is_array($handle)) {
                continue;
            }

            $handleType = $handle['type'] ?? '';

            if (! is_string($handleType) || ! str_starts_with($handleType, '__dynamic__:')) {
                $resolved[] = $handle;
                continue;
            }

            $settingName = substr($handleType, strlen('__dynamic__:'));
            $optionData = $settings[$settingName] ?? [];

            if (! is_array($optionData)) {
                continue;
            }

            foreach ($optionData as $option) {
                if (! is_array($option) || empty($option['name']) || ! is_string($option['name'])) {
                    continue;
                }

                $resolved[] = [
                    'id' => $option['name'],
                    'label' => $option['label'] ?? $option['name'],
                ];
            }
        }

        return $resolved;
    }
}