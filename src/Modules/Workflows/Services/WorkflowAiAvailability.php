<?php

namespace PublishPress\Future\Modules\Workflows\Services;

\defined('ABSPATH') || exit;

class WorkflowAiAvailability
{
    public static function isTextGenerationAvailable(): bool
    {
        if (! function_exists('wp_supports_ai') || ! wp_supports_ai()) {
            return false;
        }

        if (! function_exists('wp_ai_client_prompt')) {
            return false;
        }

        return wp_ai_client_prompt()->is_supported_for_text_generation();
    }
}