<?php

/**
 * Verify model catalog access is limited to authenticated settings administrators.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Rest;

use lucatume\WPBrowser\TestCase\WPTestCase;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiModelCatalog;
use PublishPress\Future\Modules\Workflows\Rest\AiWorkflowModelsRest;
use WP_REST_Request;

class AiWorkflowModelsRestTest extends WPTestCase
{
    public function testShouldRequireAnAdministratorAndValidRestNonce(): void
    {
        $rest = new AiWorkflowModelsRest($this->createMock(WordPressAiModelCatalog::class));
        $request = new WP_REST_Request('GET');
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        $this->assertFalse($rest->permission($request));
        $request->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        $this->assertTrue($rest->permission($request));
        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));
        $request->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        $this->assertFalse($rest->permission($request));
    }

    public function testShouldReturnGroupedMetadataWithoutGeneratingText(): void
    {
        $catalog = $this->createMock(WordPressAiModelCatalog::class);
        $data = ['providers' => [['id' => 'example', 'label' => 'Example', 'models' => []]], 'failedProviders' => []];
        $catalog->expects($this->once())->method('getModels')->willReturn($data);
        $this->assertSame($data, (new AiWorkflowModelsRest($catalog))->listModels()->get_data());
    }
}
