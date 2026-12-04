<?php

namespace Tests\Modules\Workflows;

use Codeception\Stub;
use PublishPress\Future\Framework\Database\DBTableSchemaHandler;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Framework\WordPress\Facade\EmailFacade;
use PublishPress\Future\Framework\WordPress\Facade\HooksFacade;
use PublishPress\Future\Modules\Workflows\Controllers\EmailChoiceResult;
use PublishPress\Future\Modules\Workflows\Controllers\EmailConfirmation;
use PublishPress\Future\Modules\Workflows\DBTableSchemas\WorkflowEmailConfirmationsSchema;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners\SendConfirmationEmailRunner;
use PublishPress\Future\Modules\Workflows\Interfaces\EmailConfirmationResumeInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Models\EmailConfirmationModel;
use Tests\NoTransactionWPTestCase;

class EmailConfirmationTest extends NoTransactionWPTestCase
{
    /**
     * @var WorkflowEmailConfirmationsSchema
     */
    private $schema;

    /**
     * @var EmailConfirmationModel
     */
    private $model;

    protected function setUp(): void
    {
        parent::setUp();

        global $wpdb;

        $this->schema = new WorkflowEmailConfirmationsSchema(
            new DBTableSchemaHandler($wpdb),
            Stub::makeEmpty(HooksFacade::class)
        );
        $this->schema->dropTable();
        $this->schema->createTable();
        $this->model = new EmailConfirmationModel($this->schema);
    }

    protected function tearDown(): void
    {
        $this->schema->dropTable();

        parent::tearDown();
    }

    public function testClaimRunsOnceAndRejectsASecondChoice(): void
    {
        $token = $this->model->create(8, 'node-1', $this->options(), ['buyer@example.com'], ['global' => []], time() + DAY_IN_SECONDS);

        $this->assertIsString($token);

        $record = $this->model->findByToken($token);
        $this->assertSame(EmailConfirmationModel::STATUS_PENDING, $record['status']);
        $this->assertTrue($this->model->claim((int) $record['id'], 'yes'));
        $this->assertFalse($this->model->claim((int) $record['id'], 'no'));

        $completed = $this->model->findByToken($token);
        $this->assertSame(EmailConfirmationModel::STATUS_COMPLETED, $completed['status']);
        $this->assertSame('yes', $completed['selected_option']);
    }

    public function testExpiredLinkCannotBeClaimed(): void
    {
        $token = $this->model->create(8, 'node-1', $this->options(), ['buyer@example.com'], [], time() - 60);
        $record = $this->model->findByToken($token);

        $this->assertTrue($this->model->isExpired($record));
        $this->assertFalse($this->model->claim((int) $record['id'], 'yes'));
    }

    public function testUnknownTokenIsRejected(): void
    {
        $this->assertNull($this->model->findByToken(str_repeat('a', 64)));
        $this->assertNull($this->model->findByToken('short'));
    }

    public function testOpeningTheLinkDoesNotContinueUntilTheChoiceIsConfirmed(): void
    {
        $token = $this->model->create(8, 'node-1', $this->options(), ['buyer@example.com'], [], time() + DAY_IN_SECONDS);
        $resume = new EmailConfirmationResumeFake();
        $controller = $this->controller($resume);

        $opened = $controller->decide($token, 'yes', false, false);
        $this->assertSame(EmailChoiceResult::FORM, $opened->code());
        $this->assertSame([], $resume->choices);
        $this->assertSame(EmailConfirmationModel::STATUS_PENDING, $this->model->findByToken($token)['status']);

        $unconfirmedPost = $controller->decide($token, 'yes', true, false);
        $this->assertSame(EmailChoiceResult::FORM, $unconfirmedPost->code());
        $this->assertSame([], $resume->choices);

        $confirmed = $controller->decide($token, 'no', true, true);
        $this->assertTrue($confirmed->shouldRedirect());
        $this->assertSame(['no'], $resume->choices);

        $again = $controller->decide($token, 'yes', true, true);
        $this->assertSame(EmailChoiceResult::USED, $again->code());
        $this->assertSame(['no'], $resume->choices);

        $sameChoice = $controller->decide($token, 'no', false, false);
        $this->assertSame(EmailChoiceResult::SAVED, $sameChoice->code());
    }

    public function testInactiveWorkflowDoesNotConsumeTheLink(): void
    {
        $token = $this->model->create(8, 'node-1', $this->options(), ['buyer@example.com'], [], time() + DAY_IN_SECONDS);
        $resume = new EmailConfirmationResumeFake();
        $resume->allowContinue = false;

        $result = $this->controller($resume)->decide($token, 'yes', true, true);

        $this->assertSame(EmailChoiceResult::INACTIVE, $result->code());
        $this->assertSame(EmailConfirmationModel::STATUS_PENDING, $this->model->findByToken($token)['status']);
        $this->assertSame([], $resume->choices);
    }

    public function testRunnerSendsOneLinkPerOptionAndDoesNotContinue(): void
    {
        $branches = [];
        $processor = Stub::makeEmpty(StepProcessorInterface::class, [
            'executeSafelyWithErrorHandling' => static function (array $step, callable $callback): void {
                $callback($step);
            },
            'getNodeFromStep' => static function (array $step) {
                return $step['node'];
            },
            'getSlugFromStep' => static function (array $step): string {
                return $step['node']['data']['slug'];
            },
            'getNodeSettings' => static function (array $node): array {
                return $node['data']['settings'] ?? [];
            },
            'runNextSteps' => static function (array $step, string $branch = 'output') use (&$branches): void {
                unset($step);
                $branches[] = $branch;
            },
        ]);
        $context = Stub::makeEmpty(ExecutionContextInterface::class, [
            'resolveExpressionsInText' => static function (string $text): string {
                return $text;
            },
            'getCompactedRuntimeVariables' => static function (): array {
                return [
                    'global' => [
                        'workflow' => [
                            'type' => 'workflow',
                            'value' => 8,
                            'execution_id' => '8_test',
                        ],
                    ],
                ];
            },
            'getVariable' => static function (string $name) {
                return $name === 'global.workflow.id' ? 8 : null;
            },
        ]);
        $email = new RecordingEmailFacade();
        $runner = new SendConfirmationEmailRunner(
            $processor,
            $email,
            $context,
            Stub::makeEmpty(LoggerInterface::class),
            $this->schema
        );

        $runner->setup($this->step());

        $this->assertSame([], $branches);
        $this->assertCount(1, $email->sent);
        $this->assertStringContainsString('buyer@example.com', $email->sent[0]['to']);
        $this->assertStringContainsString(EmailConfirmationModel::QUERY_TOKEN . '=', $email->sent[0]['message']);
        $this->assertStringContainsString(EmailConfirmationModel::QUERY_OPTION . '=yes', $email->sent[0]['message']);
        $this->assertStringContainsString(EmailConfirmationModel::QUERY_OPTION . '=no', $email->sent[0]['message']);
        $this->assertStringContainsString(EmailConfirmationModel::QUERY_OPTION . '=need_help', $email->sent[0]['message']);

        $runner->actionCallback($this->step(), 'yes', ['buyer@example.com']);
        $this->assertSame(['yes'], $branches);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function options(): array
    {
        return [
            ['name' => 'yes', 'label' => 'Yes'],
            ['name' => 'no', 'label' => 'No'],
            ['name' => 'need_help', 'label' => 'Need help'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function step(): array
    {
        return [
            'node' => [
                'id' => 'node-1',
                'data' => [
                    'slug' => 'sendConfirmationEmail1',
                    'settings' => [
                        'recipient' => ['expression' => 'buyer@example.com'],
                        'subject' => ['expression' => 'Confirm the order'],
                        'message' => ['expression' => 'Please choose.'],
                        'options' => $this->options(),
                        'expiresInDays' => 7,
                    ],
                ],
            ],
        ];
    }

    private function controller(EmailConfirmationResumeFake $resume): EmailConfirmation
    {
        return new EmailConfirmation(
            Stub::makeEmpty(HooksFacade::class),
            $this->model,
            $resume,
            Stub::makeEmpty(LoggerInterface::class)
        );
    }
}

class EmailConfirmationResumeFake implements EmailConfirmationResumeInterface
{
    /**
     * @var bool
     */
    public $allowContinue = true;

    /**
     * @var array<int, string>
     */
    public $choices = [];

    public function canContinue(array $record): bool
    {
        unset($record);

        return $this->allowContinue;
    }

    public function continueFromChoice(array $record, string $optionName): bool
    {
        unset($record);
        $this->choices[] = $optionName;

        return true;
    }
}

class RecordingEmailFacade extends EmailFacade
{
    /**
     * @var array<int, array<string, string>>
     */
    public $sent = [];

    public function send($to, $subject, $message, $headers = '', $attachments = [])
    {
        unset($headers, $attachments);
        $this->sent[] = [
            'to' => (string) $to,
            'subject' => (string) $subject,
            'message' => (string) $message,
        ];

        return true;
    }
}
