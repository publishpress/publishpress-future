<?php

/**
 * Verify AI blueprint drafts with mocked model responses and the existing workflow engine.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace Tests\Modules\Workflows\Rest;

use lucatume\WPBrowser\TestCase\WPTestCase;
use PublishPress\Future\Core\DI\Container;
use PublishPress\Future\Core\DI\ServicesAbstract;
use PublishPress\Future\Modules\Settings\SettingsFacade;
use PublishPress\Future\Modules\Workflows\Domain\Ai\LanguageModelLimitException;
use PublishPress\Future\Modules\Workflows\Domain\Ai\LanguageModelQuotaException;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftAssembler;
use PublishPress\Future\Modules\Workflows\Domain\Ai\WorkflowDraftPrompt;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\PostResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\StringResolver;
use PublishPress\Future\Modules\Workflows\Domain\Language\BlueprintParser;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\StepCatalog;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\Conditional;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ScheduleDelay;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostPublish;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnCartOrderCreated;
use PublishPress\Future\Modules\Workflows\Interfaces\LanguageModelClientInterface;
use PublishPress\Future\Modules\Workflows\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Models\WorkflowModel;
use PublishPress\Future\Modules\Workflows\Module;
use PublishPress\Future\Modules\Workflows\Rest\AiWorkflowDraftRest;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

class AiWorkflowDraftRestTest extends WPTestCase
{
    private int $userId;

    public function setUp(): void
    {
        parent::setUp();
        $this->userId = self::factory()->user->create(['role' => 'administrator']);
        wp_set_current_user($this->userId);
        delete_transient('ppfuture_ai_draft_' . $this->userId);
    }

    private function draft(
        string|LanguageModelQuotaException|LanguageModelLimitException $response,
        bool $available = true,
        bool $debug = false
    ): WP_REST_Response|WP_Error
    {
        $settings = $this->createMock(SettingsFacade::class);
        $settings->method('getAiWorkflowModel')->willReturn('mock-model');
        $client = $this->createMock(LanguageModelClientInterface::class);
        $client->method('isAvailable')->willReturn($available);
        $completion = $client->expects($available ? $this->once() : $this->never())->method('complete');
        if ($response instanceof LanguageModelQuotaException || $response instanceof LanguageModelLimitException) {
            $completion->willThrowException($response);
        } else {
            $completion->willReturn($response);
        }
        $rest = new AiWorkflowDraftRest(
            Container::getInstance()->get(ServicesAbstract::STEP_TYPES_MODEL), $settings, $client,
            new WorkflowDraftAssembler(), new WorkflowDraftPrompt()
        );
        $request = new WP_REST_Request('POST');
        $request->set_param('description', 'Review published posts.');
        $request->set_param('debug', $debug);
        return $rest->createDraft($request);
    }

    private function yaml(): string
    {
        return <<<'YAML'
version: 1
title: Review published posts
trigger: {type: post.published, with: {post_types: [post]}}
steps:
  - type: post.set_status
    with: {post: {ref: event.post}, status: draft}
  - type: email.send
    with: {to: {ref: site.admin_email}, subject: Content reviewed, message: Review finished.}
YAML;
    }

    public function testShouldReturnBlueprintAndNodeDebugDataOnlyWhenRequested(): void
    {
        $normal = $this->draft($this->yaml());
        $this->assertArrayNotHasKey('debug', $normal->get_data());
        $response = $this->draft($this->yaml(), true, true);
        $this->assertInstanceOf(WP_REST_Response::class, $response);
        $debug = $response->get_data()['debug'];
        $this->assertSame($this->yaml(), $debug['blueprint']);
        $this->assertCount(3, $debug['nodes']);
        $this->assertSame('compiled', $debug['nodes'][2]['status']);
        $error = $this->draft(str_replace('status: draft', 'status: unknown', $this->yaml()), true, true);
        $this->assertInstanceOf(WP_Error::class, $error);
        $this->assertSame(422, $error->get_error_data()['status']);
        $this->assertSame('failed', $error->get_error_data()['debug']['nodes'][1]['status']);
    }

    public function testShouldSaveOnlyInactiveDraftsAndOpenWithoutNodeRepairs(): void
    {
        $response = $this->draft($this->yaml());
        $this->assertInstanceOf(WP_REST_Response::class, $response);
        $id = $response->get_data()['id'];
        $this->assertSame(WorkflowModel::STATUS_DISABLED, get_post_status($id));
        $model = new WorkflowModel();
        $this->assertTrue($model->load($id));
        $flow = $model->getFlow();
        $reloaded = new WorkflowModel();
        $reloaded->load($id);
        $this->assertSame($flow, $reloaded->getFlow(true));
        $this->assertSame(['variable' => 'onPostPublish1.postAfter'], $flow['nodes'][1]['data']['settings']['post']);
    }

    private function chatRest(?string $response, ?array &$sent = null): AiWorkflowDraftRest
    {
        $settings = $this->createMock(SettingsFacade::class);
        $settings->method('getAiWorkflowModel')->willReturn('mock-model');
        $client = $this->createMock(LanguageModelClientInterface::class);
        $client->method('isAvailable')->willReturn(true);
        $client->expects($response === null ? $this->never() : $this->once())->method('complete')->willReturnCallback(
            function (array $messages) use ($response, &$sent): string {
                $sent = $messages;
                return (string) $response;
            }
        );
        return new AiWorkflowDraftRest(
            Container::getInstance()->get(ServicesAbstract::STEP_TYPES_MODEL), $settings, $client,
            new WorkflowDraftAssembler(), new WorkflowDraftPrompt()
        );
    }

    public function testShouldReturnChatProposalsWithCurrentWorkflowYamlWithoutSaving(): void
    {
        $id = $this->draft($this->yaml())->get_data()['id'];
        $model = new WorkflowModel();
        $model->load($id);
        $before = $model->getFlow();
        $workflow = ['id' => $id, 'title' => 'Review published posts', 'description' => '',
            'flow' => $before];

        $revised = json_encode(['type' => 'change', 'summary' => 'Updated the subject.',
            'blueprint' => (new BlueprintParser())->parse(str_replace('Content reviewed', 'Reviewed again', $this->yaml()))]);
        $sent = null;
        $rest = $this->chatRest($revised, $sent);
        $request = new WP_REST_Request('POST');
        $request->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        $request->set_param('description', 'Change the email subject.');
        $request->set_param('workflow', $workflow);
        $request->set_param('messages', [['role' => 'user', 'content' => 'Hi'],
            ['role' => 'assistant', 'content' => 'Hello']]);
        $this->assertTrue($rest->chatPermission($request));
        $response = $rest->chat($request);

        $this->assertInstanceOf(WP_REST_Response::class, $response);
        $this->assertSame('Review published posts', $response->get_data()['title']);
        $this->assertStringContainsString('Content reviewed', $sent[0]['content']);
        $this->assertStringContainsString('Current workflow JSON', $sent[0]['content']);
        $this->assertSame('Change the email subject.', end($sent)['content']);
        $reloaded = new WorkflowModel();
        $reloaded->load($id);
        $this->assertSame($before, $reloaded->getFlow(true));
    }

    public function testShouldRejectAChatModelThatIsNotAllowed(): void
    {
        $rest = $this->chatRest(null);
        $request = new WP_REST_Request('POST');
        $request->set_param('description', 'Hi');
        $request->set_param('workflow', ['id' => 1, 'flow' => ['nodes' => [], 'edges' => []]]);
        $request->set_param('model', '{"provider":"other","model":"not-allowed"}');
        $response = $rest->chat($request);
        $this->assertInstanceOf(WP_Error::class, $response);
        $this->assertSame('publishpressfuture_ai_model_not_allowed', $response->get_error_code());
    }

    public function testShouldRejectChatForUsersWhoCannotEditTheWorkflow(): void
    {
        $id = $this->draft($this->yaml())->get_data()['id'];
        wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));
        $rest = $this->chatRest(null);
        $request = new WP_REST_Request('POST');
        $request->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        $request->set_param('workflow', ['id' => $id]);
        $this->assertFalse($rest->chatPermission($request));
    }

    public function testShouldRequireAWordPressConnectionBeforeCallingTheModel(): void
    {
        $result = $this->draft('unused', false);
        $this->assertInstanceOf(WP_Error::class, $result);
        $this->assertSame('publishpressfuture_ai_not_configured', $result->get_error_code());
        $this->assertStringContainsString('WordPress Connections', $result->get_error_message());
    }

    public function testShouldRejectBadBlueprintsBeforeCreatingAnyWorkflow(): void
    {
        $before = wp_count_posts(Module::POST_TYPE_WORKFLOW);
        $result = $this->draft(str_replace('status: draft', 'status: invented', $this->yaml()));
        $this->assertInstanceOf(WP_Error::class, $result);
        $this->assertSame(422, $result->get_error_data()['status']);
        $this->assertStringContainsString('steps[0].with.status: unknown post status', $result->get_error_message());
        $this->assertEquals($before, wp_count_posts(Module::POST_TYPE_WORKFLOW));
    }

    public function testShouldExplainExhaustedApiCreditWithoutCreatingAWorkflow(): void
    {
        $before = wp_count_posts(Module::POST_TYPE_WORKFLOW);
        $result = $this->draft(new LanguageModelQuotaException());
        $this->assertInstanceOf(WP_Error::class, $result);
        $this->assertSame('publishpressfuture_ai_quota_exhausted', $result->get_error_code());
        $this->assertSame(402, $result->get_error_data()['status']);
        $this->assertStringContainsString('Add credits or check billing', $result->get_error_message());
        $this->assertEquals($before, wp_count_posts(Module::POST_TYPE_WORKFLOW));
    }

    public function testShouldExplainRequestLimitsWithoutSavingPartialWorkflows(): void
    {
        $before = wp_count_posts(Module::POST_TYPE_WORKFLOW);
        foreach ([false, true] as $outputLimitReached) {
            $result = $this->draft(new LanguageModelLimitException($outputLimitReached));
            $this->assertInstanceOf(WP_Error::class, $result);
            $this->assertSame('publishpressfuture_ai_request_limit', $result->get_error_code());
            $this->assertSame(422, $result->get_error_data()['status']);
            $this->assertStringContainsString(
                $outputLimitReached ? 'simpler workflow' : 'Shorten the description',
                $result->get_error_message()
            );
        }
        $this->assertEquals($before, wp_count_posts(Module::POST_TYPE_WORKFLOW));
    }

    public function testShouldRejectProConditionsOnFreeBeforeSaving(): void
    {
        $yaml = "version: 1\ntitle: Conditional\ntrigger: {type: post.published, with: {post_types: [post]}}\n"
            . "steps:\n  - if: {left: {ref: event.post.type}, op: eq, right: post}\n    then: []\n"
            . "  - {type: email.send, with: {to: {ref: site.admin_email}, subject: Test, message: Test}}\n";
        $before = wp_count_posts(Module::POST_TYPE_WORKFLOW);
        $this->assertInstanceOf(WP_Error::class, $this->draft($yaml));
        $this->assertEquals($before, wp_count_posts(Module::POST_TYPE_WORKFLOW));
    }

    public function testShouldExecuteCompiledPostAndEmailSettingsWithTheExistingEngine(): void
    {
        $response = $this->draft(str_replace(
            'subject: Content reviewed',
            'subject: {ref: event.post.title}',
            $this->yaml()
        ));
        $this->assertInstanceOf(WP_REST_Response::class, $response);
        $workflowId = $response->get_data()['id'];
        $postId = self::factory()->post->create(['post_status' => 'publish', 'post_title' => 'Reviewed post title']);
        $container = Container::getInstance();
        $executionId = 'blueprint_' . wp_generate_uuid4();
        $context = $container->get(ServicesAbstract::EXECUTION_CONTEXT_REGISTRY)->getExecutionContext($executionId);
        $context->setVariable('global', ['workflow' => ['id' => $workflowId, 'execution_id' => $executionId],
            'site' => ['admin_email' => 'reviewer@example.com']]);
        $context->setVariable('onPostPublish1', ['postAfter' => new PostResolver(
            get_post($postId), $container->get(ServicesAbstract::HOOKS)
        ), 'postId' => $postId]);
        $model = new WorkflowModel(); $model->load($workflowId);
        $tree = $model->getRoutineTree($container->get(ServicesAbstract::STEP_TYPES_MODEL)->getAllStepTypesByType());
        $emails = [];
        $capture = static function ($return, $mail) use (&$emails) { $emails[] = $mail; return true; };
        add_filter('pre_wp_mail', $capture, 10, 2);
        try {
            $container->get(ServicesAbstract::WORKFLOW_ENGINE)->executeStepRoutine(
                array_values($tree)[0]['next']['output'][0], $executionId
            );
        } finally {
            remove_filter('pre_wp_mail', $capture, 10);
            $container->get(ServicesAbstract::EXECUTION_CONTEXT_REGISTRY)->removeExecutionContext($executionId);
        }
        $this->assertSame('draft', get_post_status($postId));
        $this->assertCount(1, $emails);
        $this->assertSame('Reviewed post title', $emails[0]['subject']);
        $this->assertSame('reviewer@example.com', $emails[0]['to']);
    }

    public function testShouldUseNativeBranchRoutingAndReachTheContinuationExactlyOnce(): void
    {
        $container = Container::getInstance();
        $stepsModel = $container->get(ServicesAbstract::STEP_TYPES_MODEL);
        $catalog = (new StepCatalog())->build([new OnPostPublish(), new Conditional(), new SendEmail()], true);
        $result = (new WorkflowDraftAssembler())->assemble(<<<'YAML'
version: 1
title: Route branches
trigger: {type: post.published, with: {post_types: [post, page]}}
steps:
  - if: {left: {ref: event.post.type}, op: eq, right: post}
    then:
      - {type: email.send, with: {to: {ref: site.admin_email}, subject: True branch, message: Test}}
    else: []
  - {type: email.send, with: {to: {ref: site.admin_email}, subject: Continuation, message: Test}}
YAML, $catalog, new CompilationContext(['post', 'page'], ['draft', 'publish']));
        $this->assertTrue($result['ok'], $result['error']);
        $model = new WorkflowModel(); $workflowId = $model->createNew(false);
        $model->setFlow($result['flow']); $model->save();
        $tree = $model->getRoutineTree($stepsModel->getAllStepTypesByType());
        $conditional = array_values($tree)[0]['next']['output'][0];
        foreach (['post' => ['True branch', 'Continuation'], 'page' => ['Continuation']] as $postType => $subjects) {
            $executionId = 'blueprint_branch_' . wp_generate_uuid4();
            $context = $container->get(ServicesAbstract::EXECUTION_CONTEXT_REGISTRY)->getExecutionContext($executionId);
            $context->setVariable('global', ['workflow' => ['id' => $workflowId, 'execution_id' => $executionId],
                'site' => ['admin_email' => 'reviewer@example.com']]);
            $context->setVariable('onPostPublish1', ['postAfter' => ['type' => $postType]]);
            $logic = $context->resolveExpressionsInJsonLogic($conditional['node']['data']['settings']['conditions']['json']);
            $branch = \JWadhams\JsonLogic::apply($logic, []) ? 'true' : 'false';
            $emails = [];
            $capture = static function ($return, $mail) use (&$emails) { $emails[] = $mail; return true; };
            add_filter('pre_wp_mail', $capture, 10, 2);
            try {
                $processor = $container->get(ServicesAbstract::GENERAL_STEP_PROCESSOR_FACTORY)($executionId);
                $processor->runNextSteps($conditional, $branch);
            } finally {
                remove_filter('pre_wp_mail', $capture, 10);
                $container->get(ServicesAbstract::EXECUTION_CONTEXT_REGISTRY)->removeExecutionContext($executionId);
            }
            $this->assertSame($subjects, array_column($emails, 'subject'));
        }
    }

    public function testShouldEmailTheAdminOnlyForCartOrdersOverOneHundred(): void
    {
        $container = Container::getInstance();
        $trigger = new OnCartOrderCreated();
        $catalog = (new StepCatalog())->build([$trigger, new Conditional(), new SendEmail()], true);
        $messages = (new WorkflowDraftPrompt())->messages(
            'when a publishpress cart order is created, send an email to the admin if the order amount is over 100',
            $catalog
        );
        $this->assertStringContainsString('event.order.amount', $messages[0]['content']);
        $this->assertStringContainsString('decimal strings must be quoted', $messages[0]['content']);
        $yaml = <<<'YAML'
version: 1
title: Large Cart orders
trigger: {type: cart.order_created, with: {}}
steps:
  - if: {left: {ref: event.order.amount}, op: gt, right: "100"}
    then:
      - {type: email.send, with: {to: {ref: site.admin_email}, subject: Large order, message: A Cart order over 100 was created.}}
    else: []
YAML;
        $result = (new WorkflowDraftAssembler())->assemble($yaml, $catalog, new CompilationContext([], []));
        $this->assertTrue($result['ok'], $result['error']);
        $this->assertSame($trigger::getNodeTypeName(), $result['flow']['nodes'][0]['data']['name']);
        $this->assertSame(['>' => [['var' => 'onCartOrderCreated1.orderAmount'], '100']],
            $result['flow']['nodes'][1]['data']['settings']['conditions']['json']);
        $freeCatalog = (new StepCatalog())->build([$trigger, new Conditional(), new SendEmail()], false);
        $this->assertFalse((new WorkflowDraftAssembler())->assemble($yaml, $freeCatalog, new CompilationContext([], []))['ok']);

        $model = new WorkflowModel();
        $workflowId = $model->createNew(false);
        $model->setFlow($result['flow']);
        $model->save();
        $types = $container->get(ServicesAbstract::STEP_TYPES_MODEL)->getAllStepTypesByType();
        $types['trigger'][$trigger::getNodeTypeName()] = $trigger;
        $tree = $model->getRoutineTree($types);
        $conditional = array_values($tree)[0]['next']['output'][0];
        foreach (['9.99' => false, '99.99' => false, '100.00' => false, '100.01' => true, '1000.00' => true] as $amount => $expected) {
            $executionId = 'blueprint_cart_' . wp_generate_uuid4();
            $context = $container->get(ServicesAbstract::EXECUTION_CONTEXT_REGISTRY)->getExecutionContext($executionId);
            $context->setVariable('global', ['workflow' => ['id' => $workflowId, 'execution_id' => $executionId],
                'site' => ['admin_email' => 'admin@example.com']]);
            $context->setVariable('onCartOrderCreated1', ['orderAmount' => new StringResolver($amount)]);
            $logic = $context->resolveExpressionsInJsonLogic($conditional['node']['data']['settings']['conditions']['json']);
            $branch = \JWadhams\JsonLogic::apply($logic, []) ? 'true' : 'false';
            $this->assertSame($expected, $branch === 'true', $amount);
            $emails = [];
            $capture = static function ($return, $mail) use (&$emails) { $emails[] = $mail; return true; };
            add_filter('pre_wp_mail', $capture, 10, 2);
            try {
                $processor = $container->get(ServicesAbstract::GENERAL_STEP_PROCESSOR_FACTORY)($executionId);
                $processor->runNextSteps($conditional, $branch);
            } finally {
                remove_filter('pre_wp_mail', $capture, 10);
                $container->get(ServicesAbstract::EXECUTION_CONTEXT_REGISTRY)->removeExecutionContext($executionId);
            }
            $this->assertCount($expected ? 1 : 0, $emails, $amount);
            if ($expected) {
                $this->assertSame('admin@example.com', $emails[0]['to']);
            }
        }
    }

    public function testShouldResumeABranchDelayAndExecuteTheSharedContinuationOnce(): void
    {
        $container = Container::getInstance();
        $catalog = (new StepCatalog())->build([
            new OnPostPublish(), new Conditional(), new ScheduleDelay(), new SendEmail(),
        ], true);
        $result = (new WorkflowDraftAssembler())->assemble(<<<'YAML'
version: 1
title: Delayed branch
trigger: {type: post.published, with: {post_types: [post]}}
steps:
  - if: {left: {ref: event.post.type}, op: eq, right: post}
    then:
      - {type: wait, with: {for: "1 hour"}}
      - {type: email.send, with: {to: {ref: site.admin_email}, subject: Delayed branch, message: Test}}
    else: []
  - {type: email.send, with: {to: {ref: site.admin_email}, subject: Continuation, message: Test}}
YAML, $catalog, new CompilationContext(['post'], ['draft', 'publish']));
        $this->assertTrue($result['ok'], $result['error']);
        $model = new WorkflowModel();
        $workflowId = $model->createNew(false);
        $model->setFlow($result['flow']);
        $model->setStatus(WorkflowModel::STATUS_ENABLED);
        $model->save();
        $executionId = 'blueprint_delay_' . wp_generate_uuid4();
        $engine = $container->get(ServicesAbstract::WORKFLOW_ENGINE);
        $engine->prepareExecutionContextForWorkflow($executionId, $model);
        $engine->prepareExecutionContextForTrigger($executionId, $result['flow']['nodes'][0]);
        $tree = $model->getRoutineTree($container->get(ServicesAbstract::STEP_TYPES_MODEL)->getAllStepTypesByType());
        $conditional = array_values($tree)[0]['next']['output'][0];
        $emails = [];
        $capture = static function ($return, $mail) use (&$emails) {
            $emails[] = $mail;
            return true;
        };
        add_filter('pre_wp_mail', $capture, 10, 2);
        try {
            $processor = $container->get(ServicesAbstract::GENERAL_STEP_PROCESSOR_FACTORY)($executionId);
            $processor->runNextSteps($conditional, 'true');
            $this->assertSame([], $emails);
            $scheduled = array_filter(as_get_scheduled_actions([
                'hook' => HooksAbstract::ACTION_SCHEDULED_STEP_EXECUTE,
                'status' => 'pending',
                'per_page' => 100,
            ]), static fn($action) => ($action->get_args()[0]['workflowId'] ?? null) === $workflowId);
            $this->assertCount(1, $scheduled);
            $actionId = array_key_first($scheduled);
            $action = $scheduled[$actionId];
            $this->assertGreaterThanOrEqual(time() + 3595, $action->get_schedule()->get_date()->getTimestamp());
            $engine->setCurrentAsyncActionId($actionId);
            $engine->executeScheduledStepRoutine($action->get_args()[0]);
            $this->assertSame(['Delayed branch', 'Continuation'], array_column($emails, 'subject'));
        } finally {
            remove_filter('pre_wp_mail', $capture, 10);
            $container->get(ServicesAbstract::EXECUTION_CONTEXT_REGISTRY)->removeExecutionContext($executionId);
            $model->setStatus(WorkflowModel::STATUS_DISABLED);
            $model->save();
        }
    }
}
