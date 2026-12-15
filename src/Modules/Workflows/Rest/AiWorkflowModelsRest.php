<?php

/**
 * Expose connected text-generation models to the settings dropdown.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Rest;

use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiModelCatalog;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

\defined('ABSPATH') || exit;

class AiWorkflowModelsRest
{
    public const ROUTE = '/workflows/ai-models';

    /** @since 4.13.0 */
    public function __construct(private readonly WordPressAiModelCatalog $catalog)
    {
    }

    /** @since 4.13.0 */
    public function register(): void
    {
        register_rest_route(RestApiV1::BASE_PATH, self::ROUTE, [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [$this, 'listModels'],
            'permission_callback' => [$this, 'permission'],
            'show_in_index' => false,
        ]);
    }

    /** @since 4.13.0 */
    public function permission(WP_REST_Request $request): bool
    {
        $nonce = $request->get_header('X-WP-Nonce');
        return is_string($nonce) && wp_verify_nonce($nonce, 'wp_rest') !== false
            && current_user_can('manage_options');
    }

    /** @since 4.13.0 */
    public function listModels(): WP_REST_Response
    {
        return rest_ensure_response($this->catalog->getModels());
    }
}
