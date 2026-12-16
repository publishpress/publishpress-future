<?php

/**
 * Hooks the Create with AI workflow draft route.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Controllers;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Core\HooksAbstract as CoreHooksAbstract;
use PublishPress\Future\Framework\InitializableInterface;
use PublishPress\Future\Modules\Settings\SettingsFacade;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftAssembler;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftPrompt;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiClient;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiModelCatalog;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypesModelInterface;
use PublishPress\Future\Modules\Workflows\Rest\AiWorkflowDraftRest;
use PublishPress\Future\Modules\Workflows\Rest\AiWorkflowModelsRest;

\defined('ABSPATH') || exit;

/**
 * Constructs the draft route on rest_api_init.
 *
 * @since 4.13.0
 */
class AiWorkflowDraft implements InitializableInterface
{
    /**
     * @since 4.13.0
     */
    public function __construct(
        private readonly HookableInterface $hooks,
        private readonly StepTypesModelInterface $stepTypesModel,
        private readonly SettingsFacade $settings
    ) {
    }

    /**
     * @since 4.13.0
     */
    public function initialize(): void
    {
        $rest = new AiWorkflowDraftRest(
            $this->stepTypesModel,
            $this->settings,
            new WordPressAiClient(null, null, $this->settings->getAiWorkflowMaxPromptKb() * 1024),
            new WorkflowDraftAssembler(),
            new WorkflowDraftPrompt()
        );

        $this->hooks->addAction(
            CoreHooksAbstract::ACTION_REST_API_INIT,
            static function () use ($rest): void {
                $rest->register();
                $rest->registerChat();
            }
        );
        $modelsRest = new AiWorkflowModelsRest(new WordPressAiModelCatalog());
        $this->hooks->addAction(CoreHooksAbstract::ACTION_REST_API_INIT, [$modelsRest, 'register']);
    }
}
