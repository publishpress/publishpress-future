<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners;

use PublishPress\Future\Framework\Database\Interfaces\DBTableSchemaInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Framework\WordPress\Facade\EmailFacade;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendConfirmationEmail;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepRunnerInterface;
use PublishPress\Future\Modules\Workflows\Models\EmailConfirmationModel;

\defined('ABSPATH') || exit;

class SendConfirmationEmailRunner implements StepRunnerInterface
{
    /**
     * @var StepProcessorInterface
     */
    private $stepProcessor;

    /**
     * @var EmailFacade
     */
    private $email;

    /**
     * @var ExecutionContextInterface
     */
    private $executionContext;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var DBTableSchemaInterface
     */
    private $schema;

    /**
     * @var string
     */
    private $stepSlug = '';

    public function __construct(
        StepProcessorInterface $stepProcessor,
        EmailFacade $email,
        ExecutionContextInterface $executionContext,
        LoggerInterface $logger,
        DBTableSchemaInterface $schema
    ) {
        $this->stepProcessor = $stepProcessor;
        $this->email = $email;
        $this->executionContext = $executionContext;
        $this->logger = $logger;
        $this->schema = $schema;
    }

    public static function getNodeTypeName(): string
    {
        return SendConfirmationEmail::getNodeTypeName();
    }

    public function setup(array $step): void
    {
        $this->stepSlug = $this->stepProcessor->getSlugFromStep($step);

        $this->stepProcessor->executeSafelyWithErrorHandling(
            $step,
            function (array $currentStep): void {
                $this->sendAndPause($currentStep);
            }
        );
    }

    /**
     * @param array<int, string> $recipients
     */
    public function actionCallback(array $step, string $optionName, array $recipients): void
    {
        $slug = $this->stepProcessor->getSlugFromStep($step);

        $this->executionContext->setVariable($slug, [
            'optionName' => $optionName,
            'recipient' => implode(', ', $recipients),
        ]);

        $this->stepProcessor->runNextSteps($step, $optionName);
    }

    /**
     * @param array<string, mixed> $step
     */
    private function sendAndPause(array $step): void
    {
        $node = $this->stepProcessor->getNodeFromStep($step);
        $nodeSettings = $this->stepProcessor->getNodeSettings($node);
        $recipients = $this->recipients($nodeSettings);

        if ($recipients === []) {
            $this->logger->debugWithArgs(
                'Confirmation email has no recipients | Slug: %1$s',
                $this->stepSlug
            );

            return;
        }

        $options = SendConfirmationEmail::normalizeOptions($nodeSettings['options'] ?? []);
        $workflowId = (int) $this->executionContext->getVariable('global.workflow.id');
        $stepId = isset($step['node']['id']) ? (string) $step['node']['id'] : '';
        $expiresAt = time() + ($this->expiresInDays($nodeSettings) * DAY_IN_SECONDS);

        $model = new EmailConfirmationModel($this->schema);
        $token = $model->create(
            $workflowId,
            $stepId,
            $options,
            $recipients,
            $this->executionContext->getCompactedRuntimeVariables(),
            $expiresAt
        );

        if ($token === null) {
            $this->logger->errorWithArgs(
                'Confirmation email could not be stored | Slug: %1$s',
                $this->stepSlug
            );

            return;
        }

        $subject = $this->subject($nodeSettings);
        $message = $this->message($nodeSettings, $options, $token, $expiresAt);

        foreach ($recipients as $recipient) {
            $sent = $this->email->send($recipient, $subject, $message);
            $this->logger->debugWithArgs(
                $sent
                    ? 'Confirmation email sent to %1$s | Slug: %2$s'
                    : 'Confirmation email not sent to %1$s | Slug: %2$s',
                $recipient,
                $this->stepSlug
            );
        }
    }

    /**
     * @param array<string, mixed> $nodeSettings
     * @return array<int, string>
     */
    private function recipients(array $nodeSettings): array
    {
        $recipient = '';

        if (isset($nodeSettings['recipient']['expression'])) {
            $recipient = (string) $nodeSettings['recipient']['expression'];
        }

        if ($recipient === '') {
            $recipient = '{{global.site.admin_email}}';
        }

        $recipient = $this->executionContext->resolveExpressionsInText($recipient);
        $addresses = array_map('trim', explode(',', $recipient));
        $valid = [];

        foreach ($addresses as $address) {
            $address = sanitize_email($address);
            if ($address !== '' && is_email($address)) {
                $valid[] = $address;
            }
        }

        return array_values(array_unique($valid));
    }

    /**
     * @param array<string, mixed> $nodeSettings
     */
    private function subject(array $nodeSettings): string
    {
        $subject = $nodeSettings['subject']['expression'] ?? '';
        if (! is_string($subject) || $subject === '') {
            $subject = SendConfirmationEmail::getDefaultSubject();
        }

        return sanitize_text_field($this->executionContext->resolveExpressionsInText($subject));
    }

    /**
     * @param array<string, mixed> $nodeSettings
     * @param array<int, array<string, string>> $options
     */
    private function message(array $nodeSettings, array $options, string $token, int $expiresAt): string
    {
        $message = $nodeSettings['message']['expression'] ?? '';
        if (! is_string($message) || $message === '') {
            $message = SendConfirmationEmail::getDefaultMessage();
        }

        $message = sanitize_textarea_field($this->executionContext->resolveExpressionsInText($message));
        $lines = [$message, ''];

        foreach ($options as $option) {
            $lines[] = $option['label'] . ': ' . EmailConfirmationModel::choiceUrl($token, $option['name']);
        }

        $lines[] = '';
        $lines[] = sprintf(
            /* translators: %s is the expiration date and time, in UTC. */
            __('These links expire at %s UTC.', 'post-expirator'),
            gmdate('Y-m-d H:i:s', $expiresAt)
        );

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $nodeSettings
     */
    private function expiresInDays(array $nodeSettings): int
    {
        $days = $nodeSettings['expiresInDays'] ?? 7;
        if (is_array($days)) {
            $days = $days['value'] ?? 7;
        }

        $days = (int) $days;
        if ($days < 1) {
            return 1;
        }

        if ($days > 365) {
            return 365;
        }

        return $days;
    }
}
