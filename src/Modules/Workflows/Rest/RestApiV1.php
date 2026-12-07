<?php

namespace PublishPress\Future\Modules\Workflows\Rest;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use WP_Error;
use WP_REST_Server;
use PublishPress\Future\Modules\Workflows\Interfaces\RestApiManagerInterface;
use PublishPress\Future\Modules\Workflows\Models\PostAuthorsModel;
use PublishPress\Future\Modules\Workflows\Models\PostModel;
use PublishPress\Future\Modules\Workflows\Models\WorkflowModel;
use PublishPress\Future\Modules\Workflows\Models\WorkflowsModel;
use PublishPress\Future\Modules\Workflows\CapabilitiesAbstract;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\UserActionGuard;
use PublishPress\Future\Framework\WordPress\Utils\WorkflowSanitizationUtil;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypesModelInterface;
use PublishPress\Future\Modules\Workflows\Services\WorkflowAiAvailability;
use PublishPress\Future\Modules\Workflows\Services\WorkflowAiDraftDebug;
use PublishPress\Future\Modules\Workflows\Services\WorkflowAiDraftGenerator;
use PublishPress\Future\Modules\Workflows\Services\WorkflowAiDraftRateLimiter;
use PublishPress\Future\Modules\Workflows\Services\WorkflowAiStepCatalog;

\defined('ABSPATH') || exit;

// TODO: Move this to a controller on the workflows module.
class RestApiV1 implements RestApiManagerInterface
{
    public const ERROR_WORKFLOW_NOT_FOUND = 'publishpressfuture_workflow_not_found';

    public const ERROR_AI_NOT_CONFIGURED = 'publishpressfuture_ai_not_configured';

    public const ERROR_AI_DRAFT_RATE_LIMITED = 'publishpressfuture_ai_draft_rate_limited';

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

    private StepTypesModelInterface $stepTypesModel;

    public function __construct(
        HookableInterface $hooks,
        WorkflowSanitizationUtil $workflowSanitization,
        StepTypesModelInterface $stepTypesModel
    ) {
        $this->hooks = $hooks;
        $this->workflowSanitization = $workflowSanitization;
        $this->stepTypesModel = $stepTypesModel;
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

        register_rest_route(
            self::BASE_PATH,
            '/workflows/ai-draft',
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [$this, 'createWorkflowAiDraft'],
                'permission_callback' => function ($request) {
                    return $this->hasValidRestNonce($request)
                        && current_user_can(self::PERMISSION_CREATE);
                },
                'args' => [
                    'description' => [
                        'description' => __('Natural language description of the workflow to generate', 'post-expirator'),
                        'type' => 'string',
                        'required' => true,
                    ],
                    'workflow_id' => [
                        'description' => __('Existing workflow ID to update instead of creating a new workflow', 'post-expirator'),
                        'type' => 'integer',
                        'required' => false,
                    ],
                    'debug' => [
                        'description' => __('Return prompt and model context (requires Future debug mode and administrator)', 'post-expirator'),
                        'type' => 'boolean',
                        'required' => false,
                    ],
                    'apply_in_editor' => [
                        'description' => __('Reserved for the workflow editor chat (response always includes flow)', 'post-expirator'),
                        'type' => 'boolean',
                        'required' => false,
                    ],
                ],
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

    public function createWorkflowAiDraft($request)
    {
        if (\function_exists('set_time_limit')) {
            @\set_time_limit(300);
        }

        if (! WorkflowAiAvailability::isTextGenerationAvailable()) {
            return new WP_Error(
                self::ERROR_AI_NOT_CONFIGURED,
                __('Configure an AI connector in PublishPress Connectors before creating workflows with AI.', 'post-expirator'),
                ['status' => 400]
            );
        }

        $rateLimiter = new WorkflowAiDraftRateLimiter($this->hooks);

        if ($rateLimiter->isLimited()) {
            return new WP_Error(
                self::ERROR_AI_DRAFT_RATE_LIMITED,
                __('Too many AI workflow requests. Try again in a few minutes.', 'post-expirator'),
                ['status' => 429]
            );
        }

        $description = isset($request['description'])
            ? \sanitize_textarea_field((string) $request['description'])
            : '';

        if ($description === '') {
            return new WP_Error(
                'rest_invalid_param',
                __('A workflow description is required.', 'post-expirator'),
                ['status' => 400]
            );
        }

        if (strlen($description) > 2000) {
            return new WP_Error(
                'rest_invalid_param',
                __('The workflow description is too long.', 'post-expirator'),
                ['status' => 400]
            );
        }

        $workflowId = isset($request['workflow_id']) ? (int) $request['workflow_id'] : 0;
        $existingFlow = null;

        if ($workflowId > 0) {
            $existingModel = new WorkflowModel();

            if ($existingModel->load($workflowId)) {
                $existingFlow = $existingModel->getFlow();
            }
        }

        $catalogBuilder = new WorkflowAiStepCatalog($this->hooks);
        $catalog = $catalogBuilder->build($this->stepTypesModel);
        $generator = new WorkflowAiDraftGenerator();
        $collectDebug = WorkflowAiDraftDebug::shouldCollect($this->hooks, $request);
        $aiDebug = [];

        if ($collectDebug) {
            $flow = $generator->generate($description, $catalog, $existingFlow, $aiDebug);
        } else {
            $flow = $generator->generate($description, $catalog, $existingFlow);
        }

        if ($collectDebug && is_array($aiDebug)) {
            WorkflowAiDraftDebug::logSummary($this->hooks, $aiDebug);
        }

        if (is_wp_error($flow)) {
            if ($collectDebug && is_array($aiDebug)) {
                $errorData = $flow->get_error_data();

                if (! is_array($errorData)) {
                    $errorData = [];
                }

                $errorData['aiDebug'] = $aiDebug;

                return new WP_Error(
                    $flow->get_error_code(),
                    $flow->get_error_message(),
                    $errorData
                );
            }

            return $flow;
        }

        $sanitizedFlow = $this->sanitizeWorkflowData([
            'nodes' => $flow['nodes'],
            'edges' => $flow['edges'],
        ]);

        $workflowModel = new WorkflowModel();

        if ($workflowId > 0) {
            if (! $workflowModel->load($workflowId)) {
                return new WP_Error(
                    self::ERROR_WORKFLOW_NOT_FOUND,
                    __('Workflow not found', 'post-expirator'),
                    ['status' => 404]
                );
            }
        } else {
            $workflowModel->createNew(false);
        }

        $aiTitle = isset($flow['title']) && is_string($flow['title']) ? $flow['title'] : '';

        if ($aiTitle !== '') {
            $title = $aiTitle;
        } else {
            $title = wp_trim_words($description, 10, '...');

            if ($title === '') {
                $title = __('AI workflow draft', 'post-expirator');
            }
        }

        $workflowModel->setTitle($title);
        $workflowModel->setDescription($description);
        $workflowModel->setFlow($sanitizedFlow);
        $workflowModel->setStatus(WorkflowModel::STATUS_DISABLED);
        $workflowModel->save();

        $savedId = $workflowModel->getId();

        $response = [
            'id' => $savedId,
            'title' => $title,
            'description' => $description,
            'status' => $workflowModel->getStatus(),
            'editUrl' => admin_url('admin.php?page=future_workflow_editor&workflow=' . $savedId),
            'flow' => $sanitizedFlow,
        ];

        if ($collectDebug && is_array($aiDebug)) {
            $response['aiDebug'] = $aiDebug;
        }

        return rest_ensure_response($response);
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
        if (! $this->hasValidRestNonce($request)) {
            return false;
        }

        $workflowNonce = $request->get_header('X-PP-Workflow-Nonce');
        if (! $workflowNonce || ! wp_verify_nonce($workflowNonce, 'pp_workflow_action')) {
            return false;
        }

        return true;
    }

    private function hasValidRestNonce($request): bool
    {
        $nonce = $request->get_header('X-WP-Nonce');

        return (bool) ($nonce && wp_verify_nonce($nonce, 'wp_rest'));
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
