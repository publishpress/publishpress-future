<?php

/**
 * Shared serializer for a bundled sample workflow.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Controllers\Samples;

use PublishPress\Future\Modules\Workflows\Interfaces\SampleDefinitionInterface;

\defined('ABSPATH') || exit;

abstract class AbstractSampleDefinition implements SampleDefinitionInterface
{
    /**
     * Serialize a sample graph. Strings are translated in the array passed here.
     *
     * @param array<string, mixed> $flow
     * @return string
     * @since 4.13.0
     */
    protected function encodeFlow(array $flow): string
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- This file loads in unit tests before WordPress.
        $encoded = json_encode($flow, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($encoded) ? $encoded : '';
    }
}
