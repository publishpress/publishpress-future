<?php

namespace PublishPress\Future\Modules\Workflows\Services;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Modules\Debug\HooksAbstract as DebugHooksAbstract;
use PublishPress\Future\Modules\Settings\HooksAbstract as SettingsHooksAbstract;
use WP_REST_Request;

\defined('ABSPATH') || exit;

class WorkflowAiDraftDebug
{
    /**
     * Whether Workflow AI debug is enabled (Diagnostics → Workflow AI debug).
     */
    public static function isWorkflowAiDebugEnabled(HookableInterface $hooks): bool
    {
        return (bool) $hooks->applyFilters(SettingsHooksAbstract::FILTER_WORKFLOW_AI_DEBUG_ENABLED, false);
    }

    /**
     * @deprecated 4.13.0 Use isWorkflowAiDebugEnabled()
     */
    public static function isPluginDebugEnabled(HookableInterface $hooks): bool
    {
        return self::isWorkflowAiDebugEnabled($hooks);
    }

    /**
     * Workflow AI debug on, administrator, and request must ask for debug.
     */
    public static function shouldCollect(HookableInterface $hooks, WP_REST_Request $request): bool
    {
        if (! current_user_can('manage_options')) {
            return false;
        }

        if (! self::isWorkflowAiDebugEnabled($hooks)) {
            return false;
        }

        $flag = $request->get_param('debug');

        return $flag === true || $flag === 1 || $flag === '1' || $flag === 'true';
    }

    /**
     * @param list<array<string, mixed>> $catalog
     *
     * @return array<string, mixed>
     */
    public static function createReport(
        string $description,
        string $systemInstruction,
        string $userPrompt,
        array $catalog
    ): array {
        return [
            'generatedAt' => gmdate('c'),
            'description' => $description,
            'systemInstruction' => $systemInstruction,
            'userPrompt' => $userPrompt,
            'responseSchema' => WorkflowAiDraftGenerator::getClientResponseSchema(),
            'catalogSummary' => self::summarizeCatalog($catalog),
            // Full catalog is already embedded in userPrompt; omit grouped catalog here (large JSON freezes the admin UI).
            'catalogStepNames' => array_values(array_filter(array_map(
                static fn (array $entry): string => isset($entry['name']) && is_string($entry['name'])
                    ? $entry['name']
                    : '',
                $catalog
            ))),
        ];
    }

    /**
     * @param list<array<string, mixed>> $catalog
     *
     * @return array<string, mixed>
     */
    public static function summarizeCatalog(array $catalog): array
    {
        $countByElementaryType = [
            'trigger' => 0,
            'action' => 0,
            'advanced' => 0,
        ];

        foreach ($catalog as $entry) {
            $type = isset($entry['elementaryType']) && is_string($entry['elementaryType'])
                ? $entry['elementaryType']
                : 'unknown';

            if (! isset($countByElementaryType[$type])) {
                $countByElementaryType[$type] = 0;
            }

            ++$countByElementaryType[$type];
        }

        $encoded = wp_json_encode($catalog) ?: '';

        return [
            'totalSteps' => count($catalog),
            'countByElementaryType' => $countByElementaryType,
            'catalogJsonBytes' => strlen($encoded),
        ];
    }

    /**
     * @param array<string, mixed> $report
     */
    public static function logSummary(HookableInterface $hooks, array $report): void
    {
        if (! (bool) $hooks->applyFilters(SettingsHooksAbstract::FILTER_DEBUG_ENABLED, false)) {
            return;
        }

        $summary = $report['catalogSummary'] ?? [];
        $message = sprintf(
            'Workflow AI draft debug: catalog steps=%d (triggers=%d, actions=%d, advanced=%d), userPromptBytes=%d',
            (int) ($summary['totalSteps'] ?? 0),
            (int) ($summary['countByElementaryType']['trigger'] ?? 0),
            (int) ($summary['countByElementaryType']['action'] ?? 0),
            (int) ($summary['countByElementaryType']['advanced'] ?? 0),
            isset($report['userPrompt']) && is_string($report['userPrompt']) ? strlen($report['userPrompt']) : 0
        );

        $hooks->doAction(DebugHooksAbstract::ACTION_DEBUG_LOG, $message);
    }
}