<?php

/**
 * Optional reverse translation for workflow language steps.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Interfaces;

use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;

\defined('ABSPATH') || exit;

interface WorkflowLanguageExportInterface
{
    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public function decompileLanguageSettings(array $settings, DecompilationContext $context): array;
}
