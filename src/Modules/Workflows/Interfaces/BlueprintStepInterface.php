<?php

/**
 * Bidirectional conversion between workflow blueprints and native settings.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Interfaces;

use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;

\defined('ABSPATH') || exit;

interface BlueprintStepInterface
{
    /**
     * Describe the blueprint parameters and their native settings.
     * For example, blueprint {"post":{"ref":"event.post"},"status":"draft"}
     * corresponds to settings {"post":{"variable":"onPostPublish1.postAfter"},"newStatus":{"status":"draft"}}.
     *
     * @return array<string, mixed>
     * @since 4.14.0
     */
    public function getBlueprintDefinition(): array;

    /**
     * Convert blueprint parameters such as {"status":"draft"} to native settings
     * such as {"newStatus":{"status":"draft"}}.
     *
     * @param array<string, mixed> $blueprintParameters
     * @return array<string, mixed>
     * @since 4.14.0
     */
    public function convertBlueprintToSettings(array $blueprintParameters, CompilationContext $context): array;

    /**
     * Convert native settings such as {"newStatus":{"status":"draft"}} to
     * blueprint parameters such as {"status":"draft"}.
     *
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     * @since 4.14.0
     */
    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array;
}
