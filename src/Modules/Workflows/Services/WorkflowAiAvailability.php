<?php

namespace PublishPress\Future\Modules\Workflows\Services;

\defined('ABSPATH') || exit;

class WorkflowAiAvailability
{
    /**
     * Feature detection must match the prompt we send (see WP 7.0 AI Client: Feature detection).
     *
     * @see https://make.wordpress.org/core/2026/03/24/introducing-the-ai-client-in-wordpress-7-0/
     */
    public static function isTextGenerationAvailable(): bool
    {
        if (! function_exists('wp_supports_ai') || ! wp_supports_ai()) {
            return false;
        }

        if (! function_exists('wp_ai_client_prompt')) {
            return false;
        }

        return wp_ai_client_prompt('publishpress-future-workflow-ai-draft')
            ->as_json_response(WorkflowAiDraftGenerator::getClientResponseSchema())
            ->is_supported_for_text_generation();
    }
}