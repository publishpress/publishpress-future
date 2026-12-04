<?php

/**
 * Bundled sample workflow: Notify when a post is updated.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Controllers\Samples;

\defined('ABSPATH') || exit;

class NotifyWhenAPostIsUpdated extends AbstractSampleDefinition
{
    /**
     * @return array{title: string, description: string, flow: string}
     * @since 4.13.0
     */
    public function definition(): array
    {
        return [
            'title' => __('Notify when a post is updated', 'post-expirator'),
            'description' => __('Notify the site admin when a post is updated.', 'post-expirator'),
            'flow' => $this->encodeFlow([
                'nodes' => [
                    [
                        'id' => 'n1717543440185',
                        'type' => 'trigger',
                        'position' => [
                            'x' => 0,
                            'y' => -140,
                        ],
                        'data' => [
                            'name' => 'trigger/core.post-updated',
                            'elementaryType' => 'trigger',
                            'version' => 1,
                            'slug' => 'onPostUpdated1',
                            'settings' => [
                                'postQuery' => [
                                    'postSource' => 'custom',
                                    'postType' => [],
                                    'postId' => [],
                                    'postStatus' => [],
                                    'json' => [
                                        'and' => [
                                            [
                                                '==' => [
                                                    [
                                                        'var' => '{{onPostUpdated1.postAfter.type}}',
                                                    ],
                                                    'post',
                                                ],
                                            ],
                                        ],
                                    ],
                                    'natural' => __("{{onPostUpdated1.postAfter.type}} is 'post'", 'post-expirator'),
                                ],
                            ],
                        ],
                        'width' => 140,
                        'height' => 68,
                        'selected' => true,
                        'positionAbsolute' => [
                            'x' => 0,
                            'y' => -140,
                        ],
                        'dragging' => false,
                    ],
                    [
                        'id' => 'n1717543448599',
                        'type' => 'generic',
                        'position' => [
                            'x' => 0,
                            'y' => -20,
                        ],
                        'data' => [
                            'name' => 'action/core.send-email',
                            'elementaryType' => 'action',
                            'version' => 1,
                            'slug' => 'sendEmail1',
                            'settings' => [
                                'recipient' => [
                                    'recipient' => 'global.site.admin_email',
                                    'custom' => '',
                                ],
                                'subject' => __('Post updated: {{onPostUpdated1.postBefore.title}}', 'post-expirator'),
                                'message' => __("The post \"{{onPostUpdated1.postBefore.title}} was updated.\n\nThe new title is \"{{onPostUpdated1.postAfter.title}}\".", 'post-expirator'),
                            ],
                        ],
                        'width' => 140,
                        'height' => 68,
                        'selected' => false,
                        'positionAbsolute' => [
                            'x' => 0,
                            'y' => -20,
                        ],
                        'dragging' => false,
                    ],
                ],
                'edges' => [
                    [
                        'source' => 'n1717543440185',
                        'sourceHandle' => 'output',
                        'target' => 'n1717543448599',
                        'targetHandle' => 'input',
                        'type' => 'genericEdge',
                        'id' => 'n1717543440185-output-n1717543448599-input',
                        'markerEnd' => [
                            'type' => 'arrowclosed',
                        ],
                    ],
                ],
                'viewport' => [
                    'x' => 360,
                    'y' => 1079.5,
                    'zoom' => 2,
                ],
                'editorVersion' => '4.5.0',
            ]),
        ];
    }
}
