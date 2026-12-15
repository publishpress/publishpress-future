<?php

/**
 * Optional workflow language contract for step definitions.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Interfaces;

use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;

\defined('ABSPATH') || exit;

interface WorkflowLanguageStepInterface
{
    /**
     * Stable name, typed parameters, constraints, references, and examples.
     *
     * @return array<string, mixed>
     *
     * @since 4.13.0
     */
    public function getLanguageDefinition(): array;

    /**
     * Translate validated parameters without saving or executing a workflow.
     *
     * @param array<string, mixed> $parameters
     * @return array<string, mixed>
     *
     * @since 4.13.0
     */
    public function compileLanguageSettings(array $parameters, CompilationContext $context): array;
}
