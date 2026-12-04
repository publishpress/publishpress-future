<?php

/**
 * REST route that creates one disabled workflow draft from a short description.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Rest;

use PublishPress\Future\Modules\Settings\SettingsFacade;
use PublishPress\Future\Modules\Workflows\CapabilitiesAbstract;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftAssembler;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftPrompt;
use PublishPress\Future\Modules\Workflows\Interfaces\LanguageModelClientInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypesModelInterface;
use PublishPress\Future\Modules\Workflows\Models\WorkflowModel;
use RuntimeException;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

\defined('ABSPATH') || exit;

/**
 * POST publishpress-future/v1/workflows/ai-draft
 *
 * @since 4.13.0
 */
class AiWorkflowDraftRest
{
    public const ROUTE = '/workflows/ai-draft';

    /**
     * @since 4.13.0
     */
    public function __construct(
        private readonly StepTypesModelInterface $stepTypesModel,
        private readonly SettingsFacade $settings,
        private readonly LanguageModelClientInterface $client,
        private readonly WorkflowDraftAssembler $assembler,
        private readonly WorkflowDraftPrompt $prompt
    ) {
    }

    /**
     * @since 4.13.0
     */
    public function register(): void
    {
        register_rest_route(
            RestApiV1::BASE_PATH,
            self::ROUTE,
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [$this, 'createDraft'],
                'permission_callback' => [$this, 'permission'],
                'args' => [
                    'description' => [
                        'description' => __('A short description of the workflow to create.', 'post-expirator'),
                        'type' => 'string',
                        'required' => true,
                        'minLength' => 10,
                        'maxLength' => 2000,
                        'sanitize_callback' => 'sanitize_textarea_field',
                    ],
                ],
                'show_in_index' => false,
            ]
        );
    }

    /**
     * The list screen has the REST nonce only, not the workflow action nonce.
     *
     * @since 4.13.0
     */
    public function permission(WP_REST_Request $request): bool
    {
        $nonce = $request->get_header('X-WP-Nonce');

        if (! is_string($nonce) || wp_verify_nonce($nonce, 'wp_rest') === false) {
            return false;
        }

        return current_user_can(CapabilitiesAbstract::EDIT_WORKFLOWS);
    }

    /**
     * @since 4.13.0
     */
    public function createDraft(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $apiKey = $this->settings->getAiWorkflowApiKey();

        if ($apiKey === '') {
            return new WP_Error(
                'publishpressfuture_ai_not_configured',
                __('Add an API key in Future settings before creating a workflow with AI.', 'post-expirator'),
                ['status' => 400]
            );
        }

        if ($this->isRateLimited()) {
            return new WP_Error(
                'publishpressfuture_ai_rate_limited',
                __('Wait a few minutes before creating another workflow with AI.', 'post-expirator'),
                ['status' => 429]
            );
        }

        $catalog = $this->stepCatalog();

        try {
            $content = $this->client->complete(
                $this->settings->getAiWorkflowBaseUrl(),
                $apiKey,
                $this->settings->getAiWorkflowModel(),
                $this->prompt->messages((string) $request->get_param('description'), $catalog)
            );
        } catch (RuntimeException) {
            return new WP_Error(
                'publishpressfuture_ai_request_failed',
                __('The language model request failed. Try again in a moment.', 'post-expirator'),
                ['status' => 502]
            );
        }

        $proposal = $this->decodeProposal($content);

        if ($proposal === null) {
            return new WP_Error(
                'publishpressfuture_ai_draft_invalid',
                __('The model did not return a workflow.', 'post-expirator'),
                ['status' => 422]
            );
        }

        $assembled = $this->assembler->assemble($proposal, $catalog);

        if ($assembled['ok'] !== true) {
            return new WP_Error(
                'publishpressfuture_ai_draft_invalid',
                $assembled['error'] !== ''
                    ? $assembled['error']
                    : __('The model did not return a workflow.', 'post-expirator'),
                ['status' => 422]
            );
        }

        $workflow = new WorkflowModel();
        $id = $workflow->createNew(false);

        if ($id < 1) {
            return new WP_Error(
                'publishpressfuture_ai_draft_save_failed',
                __('The workflow draft could not be created.', 'post-expirator'),
                ['status' => 500]
            );
        }

        $workflow->setTitle($assembled['title']);
        $workflow->setDescription($assembled['description']);
        $workflow->setFlow($assembled['flow']);
        $workflow->setStatus(WorkflowModel::STATUS_DISABLED);
        $workflow->save();

        return rest_ensure_response([
            'id' => $id,
            'editUrl' => admin_url('admin.php?page=future_workflow_editor&workflow=' . $id),
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function stepCatalog(): array
    {
        $catalog = [];

        foreach ($this->stepTypesModel->getAllStepTypes() as $step) {
            if (! $step instanceof StepTypeInterface) {
                continue;
            }

            $name = $step::getNodeTypeName();
            $catalog[$name] = [
                'label' => wp_strip_all_tags($step->getLabel()),
                'elementaryType' => $step->getElementaryType(),
                'reactFlowType' => $step->getReactFlowNodeType(),
                'baseSlug' => $step->getBaseSlug(),
                'version' => $step->getVersion(),
                'fields' => $this->stepFields($step),
            ];
        }

        return $catalog;
    }

    /**
     * @return array<string, array{type: string, default: mixed}>
     */
    private function stepFields(StepTypeInterface $step): array
    {
        $fields = [];

        foreach ($step->getSettingsSchema() as $group) {
            if (! is_array($group) || ! isset($group['fields']) || ! is_array($group['fields'])) {
                continue;
            }

            foreach ($group['fields'] as $field) {
                if (! is_array($field) || ! isset($field['name'], $field['type'])) {
                    continue;
                }

                $fieldName = (string) $field['name'];

                if ($fieldName === '') {
                    continue;
                }

                $fields[$fieldName] = [
                    'type' => (string) $field['type'],
                    'default' => $field['default'] ?? null,
                ];
            }
        }

        return $fields;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeProposal(string $content): ?array
    {
        $decoded = json_decode($content, true);

        if (is_array($decoded) && ! array_is_list($decoded)) {
            return $decoded;
        }

        $start = strpos($content, '{');
        $end = strrpos($content, '}');

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $extracted = json_decode(substr($content, $start, $end - $start + 1), true);

        if (is_array($extracted) && ! array_is_list($extracted)) {
            return $extracted;
        }

        return null;
    }

    /**
     * Caps draft requests so one editor cannot spend the site key without a pause.
     *
     * @since 4.13.0
     */
    private function isRateLimited(): bool
    {
        $userId = get_current_user_id();

        if ($userId < 1) {
            return true;
        }

        $key = 'ppfuture_ai_draft_' . $userId;
        $count = (int) get_transient($key);

        if ($count >= 8) {
            return true;
        }

        set_transient($key, $count + 1, 10 * MINUTE_IN_SECONDS);

        return false;
    }
}
