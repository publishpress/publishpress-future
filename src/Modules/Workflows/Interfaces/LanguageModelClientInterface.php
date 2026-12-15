<?php

/**
 * Contract for workflow generation through WordPress AI connections.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Interfaces;

use RuntimeException;

\defined('ABSPATH') || exit;

/**
 * Sends a chat completion to a site-configured model.
 *
 * @since 4.13.0
 */
interface LanguageModelClientInterface
{
    /** @since 4.13.0 */
    public function isAvailable(): bool;

    /**
     * Returns the assistant message content.
     *
     * The exception message must not include the API key or the response body.
     *
     * @param array<int, array<string, mixed>> $messages
     *
     * @throws RuntimeException When the request fails or the content is empty.
     *
     * @since 4.13.0
     */
    public function complete(array $messages, string $model, string $provider = ''): string;
}
