<?php

namespace PublishPress\Future\Modules\Workflows\Rest;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use WP_Error;
use WP_REST_Server;
use PublishPress\Future\Modules\Workflows\Interfaces\RestApiManagerInterface;
use PublishPress\Future\Modules\Workflows\Models\PostAuthorsModel;
use PublishPress\Future\Modules\Workflows\Models\CartProductsModel;
use PublishPress\Future\Modules\Workflows\Models\PostModel;
use PublishPress\Future\Modules\Workflows\Models\WorkflowModel;
use PublishPress\Future\Modules\Workflows\Models\WorkflowsModel;
use PublishPress\Future\Modules\Workflows\CapabilitiesAbstract;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\UserActionGuard;
use PublishPress\Future\Framework\WordPress\Utils\WorkflowSanitizationUtil;

\defined('ABSPATH') || exit;

// TODO: Move this to a controller on the workflows module.
class RestApiV1 implements RestApiManagerInterface
{
    public const ERROR_WORKFLOW_NOT_FOUND = 'publishpressfuture_workflow_not_found';

    public const BASE_PATH = RestApiManager::API_BASE . '/v1';

    public const PERMISSION_READ = CapabilitiesAbstract::EDIT_WORKFLOWS;

    public const PERMISSION_CREATE = CapabilitiesAbstract::EDIT_WORKFLOWS;

    public const PERMISSION_UPDATE = CapabilitiesAbstract::EDIT_WORKFLOWS;

    public const PERMISSION_DELETE = CapabilitiesAbstract::EDIT_WORKFLOWS;

    public const PERMISSION_PUBLISH = CapabilitiesAbstract::PUBLISH_WORKFLOWS;

    public const PERMISSION_UNPUBLISH = CapabilitiesAbstract::UNPUBLISH_WORKFLOWS;

    /**
     * @var HookableInterface
     */
    private HookableInterface $hooks;

    private WorkflowSanitizationUtil $workflowSanitization;

    public function __construct(
        HookableInterface $hooks,
        WorkflowSanitizationUtil $workflowSanitization
    ) {
        $this->hooks = $hooks;
        $this->workflowSanitization = $workflowSanitization;
    }

    public function register()
    {
        // Read a single workflow
        register_rest_route(
            self::BASE_PATH,
            '/workflows/(?P<id>\d+)',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getWorkflow'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_READ);
                },
                'args' => [
                    'id' => [
                        'description' => __('The ID of the workflow', 'post-expirator'),
                        'type' => 'integer',
                        'required' => true,
                    ],
                ],
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        // Get the workflows with manual trigger
        // @since 4.3.0
        register_rest_route(
            self::BASE_PATH,
            '/workflows/with-manual-trigger/(?P<postType>[a-zA-Z0-9_-]+)',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getWorkflowsWithManualTrigger'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_READ);
                },
                'args' => [
                    'postType' => [
                        'description' => __('The post type', 'post-expirator'),
                        'type' => 'string',
                        'required' => true,
                    ],
                ],
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        // Create a new workflow
        register_rest_route(
            self::BASE_PATH,
            '/workflows',
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [$this, 'createWorkflow'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_CREATE);
                },
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        // Update a workflow
        register_rest_route(
            self::BASE_PATH,
            '/workflows/(?P<id>\d+)',
            [
                'methods' => WP_REST_Server::EDITABLE,
                'callback' => [$this, 'updateWorkflow'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_UPDATE);
                },
                'args' => [
                    'id' => [
                        'description' => __('The ID of the workflow', 'post-expirator'),
                        'type' => 'integer',
                        'required' => true,
                    ],
                ],
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        // Delete a workflow
        register_rest_route(
            self::BASE_PATH,
            '/workflows/(?P<id>\d+)',
            [
                'methods' => WP_REST_Server::DELETABLE,
                'callback' => [$this, 'deleteWorkflow'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_DELETE);
                },
                'args' => [
                    'id' => [
                        'description' => __('The ID of the workflow', 'post-expirator'),
                        'type' => 'integer',
                        'required' => true,
                    ],
                ],
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        // Get all terms for a taxonomy
        register_rest_route(
            self::BASE_PATH,
            '/terms/(?P<taxonomy>[a-zA-Z0-9_-]+)',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getTaxonomyTerms'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_READ);
                },
                'args' => [
                    'taxonomy' => [
                        'description' => __('The taxonomy name', 'post-expirator'),
                        'type' => 'string',
                        'required' => true,
                    ],
                ],
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        // Get the post workflow settings
        register_rest_route(
            self::BASE_PATH,
            '/posts/workflow-settings/(?P<post>\d+)',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getPostWorkflowSettings'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_READ);
                },
                'args' => [
                    'post' => [
                        'description' => __('The post ID', 'post-expirator'),
                        'type' => 'integer',
                        'required' => true,
                    ],
                ],
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        // Get all authors
        register_rest_route(
            self::BASE_PATH,
            '/authors',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getAuthors'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_READ);
                },
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        register_rest_route(
            self::BASE_PATH,
            '/cart-products/search',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'searchCartProducts'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_READ);
                },
                'args' => [
                    'search' => [
                        'description' => __('Search term for Cart products', 'post-expirator'),
                        'type' => 'string',
                        'required' => false,
                        'default' => '',
                    ],
                    'limit' => [
                        'description' => __('Maximum number of products to return', 'post-expirator'),
                        'type' => 'integer',
                        'required' => false,
                        'default' => 20,
                        'minimum' => 1,
                        'maximum' => 100,
                    ],
                ],
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        register_rest_route(
            self::BASE_PATH,
            '/cart-products',
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'getCartProductsByIds'],
                'permission_callback' => function ($request) {
                    return $this->hasValidNonce($request)
                        && current_user_can(self::PERMISSION_READ);
                },
                'args' => [
                    'ids' => [
                        'description' => __('Comma-separated Cart product post IDs', 'post-expirator'),
                        'type' => 'string',
                        'required' => true,
                    ],
                ],
                'show_in_index' => false,
                'show_in_rest' => true,
            ]
        );

        $this->hooks->doAction(HooksAbstract::ACTION_REGISTER_REST_ROUTES);
    }


    private function getWorkflowForResponse(WorkflowModel $workflowModel)
    {
        return [
            'id' => $workflowModel->getId(),
            'title' => $workflowModel->getTitle(),
            'description' => $workflowModel->getDescription(),
            'flow' => $workflowModel->getFlow(),
            'status' => $workflowModel->getStatus(),
            'debugRayShowQueries' => $workflowModel->isDebugRayShowQueriesEnabled(),
            'debugRayShowEmails' => $workflowModel->isDebugRayShowEmailsEnabled(),
            'debugRayShowWordPressErrors' => $workflowModel->isDebugRayShowWordPressErrorsEnabled(),
            'debugRayShowCurrentRunningStep' => $workflowModel->isDebugRayShowCurrentRunningStepEnabled(),
        ];
    }

    public function getWorkflow($request)
    {
        $id = (int) $request['id'];

        $workflowModel = new WorkflowModel();
        $workflowExists = $workflowModel->load($id);

        if (! $workflowExists) {
            return new WP_Error(
                self::ERROR_WORKFLOW_NOT_FOUND,
                __('Workflow not found', 'post-expirator'),
                ['status' => 404]
            );
        }

        return rest_ensure_response($this->getWorkflowForResponse($workflowModel));
    }

    public function createWorkflow($request)
    {
        $workflowModel = new WorkflowModel();
        $workflowModel->createNew();

        return rest_ensure_response($this->getWorkflowForResponse($workflowModel));
    }

    public function updateWorkflow($request)
    {
        $id = (int) $request['id'];

        $workflowModel = new WorkflowModel();
        $workflowExists = $workflowModel->load($id);

        if (! $workflowExists) {
            return new WP_Error(
                self::ERROR_WORKFLOW_NOT_FOUND,
                __('Workflow not found', 'post-expirator'),
                ['status' => 404]
            );
        }

        if (isset($request['flow'])) {
            $validation = $this->validateWorkflowData($request['flow']);
            if (is_wp_error($validation)) {
                return $validation;
            }

            $request['flow'] = $this->sanitizeWorkflowData($request['flow']);
        }

        $currentStatus = $workflowModel->getStatus();
        $statusWasSent = isset($request['status']);
        $requestedStatus = $statusWasSent ? (string) $request['status'] : '';

        $isPublishing = $statusWasSent
            && $currentStatus !== 'publish'
            && $requestedStatus === 'publish';
        $isUnpublishing = $statusWasSent
            && $currentStatus === 'publish'
            && $requestedStatus !== 'publish';

        if (
            $statusWasSent
            && ($requestedStatus === 'publish' || $currentStatus === 'publish')
            && ! current_user_can(CapabilitiesAbstract::PUBLISH_WORKFLOWS)
        ) {
            return new WP_Error(
                'rest_forbidden',
                __('You cannot publish or change an enabled workflow.', 'post-expirator'),
                ['status' => 403]
            );
        }

        if ($isUnpublishing && ! current_user_can(CapabilitiesAbstract::UNPUBLISH_WORKFLOWS)) {
            return new WP_Error(
                'rest_forbidden',
                __('You cannot disable this workflow.', 'post-expirator'),
                ['status' => 403]
            );
        }

        $resultingStatus = $statusWasSent ? $requestedStatus : $currentStatus;
        if ($resultingStatus === 'publish') {
            $flowForGuard = isset($request['flow']) && is_array($request['flow'])
                ? $request['flow']
                : $workflowModel->getFlow();
            $nodes = is_array($flowForGuard['nodes'] ?? null) ? $flowForGuard['nodes'] : [];
            $userActionError = (new UserActionGuard())->publishedWorkflowError($nodes, get_current_user_id());

            if ($userActionError instanceof WP_Error) {
                return $userActionError;
            }
        }

        if (isset($request['title'])) {
            $workflowModel->setTitle($request['title']);
        }

        if (isset($request['description'])) {
            $workflowModel->setDescription($request['description']);
        }

        if (isset($request['flow'])) {
            $workflowModel->setFlow($request['flow']);
        }

        if (isset($request['status'])) {
            $workflowModel->setStatus($request['status']);
        }

        if (isset($request['debugRayShowQueries'])) {
            $workflowModel->setDebugRayShowQueries($request['debugRayShowQueries']);
        }

        if (isset($request['debugRayShowEmails'])) {
            $workflowModel->setDebugRayShowEmails($request['debugRayShowEmails']);
        }

        if (isset($request['debugRayShowWordPressErrors'])) {
            $workflowModel->setDebugRayShowWordPressErrors($request['debugRayShowWordPressErrors']);
        }

        if (isset($request['debugRayShowCurrentRunningStep'])) {
            $workflowModel->setDebugRayShowCurrentRunningStep($request['debugRayShowCurrentRunningStep']);
        }

        if ($isPublishing) {
            $workflowModel->publish();
        } elseif ($isUnpublishing) {
            $workflowModel->unpublish();
        } else {
            $workflowModel->save();
        }

        return rest_ensure_response($this->getWorkflowForResponse($workflowModel));
    }

    public function deleteWorkflow($request)
    {
        $id = (int) $request['id'];

        $workflowModel = new WorkflowModel();
        $workflowExists = $workflowModel->load($id);

        if (! $workflowExists) {
            return new WP_Error(
                self::ERROR_WORKFLOW_NOT_FOUND,
                __('Workflow not found', 'post-expirator'),
                ['status' => 404]
            );
        }

        if (! current_user_can(CapabilitiesAbstract::UNPUBLISH_WORKFLOWS)) {
            return new WP_Error(
                'rest_forbidden',
                __('You cannot delete this workflow.', 'post-expirator'),
                ['status' => 403]
            );
        }

        $workflowModel->delete();

        return rest_ensure_response(true);
    }

    public function getTaxonomyTerms($request)
    {
        $taxonomy = $request['taxonomy'];

        $terms = get_terms([
            'taxonomy' => $taxonomy,
            'hide_empty' => false,
        ]);

        if (is_array($terms) && ! empty($terms)) {
            $terms = array_map(function ($term) {
                return [
                    'id' => $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                ];
            }, $terms);
        } else {
            $terms = [];
        }

        return rest_ensure_response($terms);
    }

    public function getPostWorkflowSettings($request)
    {
        $postId = (int) $request['post'];

        if ($postId <= 0 || ! current_user_can('edit_post', $postId)) {
            return new WP_Error(
                'rest_forbidden',
                __('Sorry, you are not allowed to view workflow settings for this post.', 'post-expirator'),
                ['status' => 403]
            );
        }

        $postModel = new PostModel();
        $postModel->load($postId);

        $workflowsWithManualTrigger = $postModel->getValidWorkflowsWithManualTrigger($postId);
        $manuallyEnabledWorkflows = $postModel->getManuallyEnabledWorkflows();

        return rest_ensure_response([
            'workflowsWithManualTrigger' => $workflowsWithManualTrigger,
            'manuallyEnabledWorkflows' => $manuallyEnabledWorkflows,
        ]);
    }

    public function getWorkflowsWithManualTrigger($request)
    {
        $postType = sanitize_text_field($request['postType']);

        $workflowsModel = new WorkflowsModel();
        $workflows = $workflowsModel->getPublishedWorkflowsWithManualTrigger($postType);

        return rest_ensure_response([
            'workflowsWithManualTrigger' => $workflows,
        ]);
    }

    /**
     * Validate the nonce for the request
     *
     * @param WP_REST_Request $request The request object
     *
     * @return bool True if the nonce is valid, false otherwise
     */
    private function hasValidNonce($request)
    {
        $nonce = $request->get_header('X-WP-Nonce');
        if (!$nonce || !wp_verify_nonce($nonce, 'wp_rest')) {
            return false;
        }

        $workflowNonce = $request->get_header('X-PP-Workflow-Nonce');
        if (!$workflowNonce || !wp_verify_nonce($workflowNonce, 'pp_workflow_action')) {
            return false;
        }

        return true;
    }

    public function getAuthors($request)
    {
        $postAuthorsModel = new PostAuthorsModel();
        $authors = $postAuthorsModel->getAuthors();

        $authors = array_map(function ($user) {
            return [
                'id' => $user->ID,
                'userLogin' => $user->user_login,
                'name' => $user->display_name,
            ];
        }, $authors);

        return rest_ensure_response($authors);
    }

    public function searchCartProducts($request)
    {
        $search = sanitize_text_field((string) ($request['search'] ?? ''));
        $limit = (int) ($request['limit'] ?? 20);

        $model = new CartProductsModel();

        return rest_ensure_response($model->search($search, $limit));
    }

    public function getCartProductsByIds($request)
    {
        $idsParam = sanitize_text_field((string) ($request['ids'] ?? ''));
        $ids = array_filter(array_map('intval', explode(',', $idsParam)));

        $model = new CartProductsModel();

        return rest_ensure_response($model->getByIds($ids));
    }

    private function validateWorkflowData($flowData)
    {
        if (!is_array($flowData)) {
            return new WP_Error(
                'invalid_flow_data',
                __('Flow data must be an array.', 'post-expirator'),
                ['status' => 400]
            );
        }

        $nodes = $flowData['nodes'] ?? [];
        $edges = $flowData['edges'] ?? [];

        // Validate nodes structure
        foreach ($nodes as $node) {
            if (!isset($node['id']) || !isset($node['type'])) {
                return new WP_Error(
                    'invalid_node_structure',
                    __('Each node must have an id and type.', 'post-expirator'),
                    ['status' => 400]
                );
            }
        }

        // Validate edges structure
        foreach ($edges as $edge) {
            if (!isset($edge['id']) || !isset($edge['source']) || !isset($edge['target'])) {
                return new WP_Error(
                    'invalid_edge_structure',
                    __('Each edge must have an id, source, and target.', 'post-expirator'),
                    ['status' => 400]
                );
            }
        }

        return true;
    }

    private function sanitizeWorkflowData($data)
    {
        return $this->workflowSanitization->sanitizeWorkflowData($data);
    }
}
