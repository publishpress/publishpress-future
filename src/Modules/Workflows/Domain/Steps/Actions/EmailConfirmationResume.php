<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendConfirmationEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Runners\SendConfirmationEmailRunner;
use PublishPress\Future\Modules\Workflows\Interfaces\EmailConfirmationResumeInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextRegistryInterface;
use PublishPress\Future\Modules\Workflows\Models\WorkflowModel;

\defined('ABSPATH') || exit;

class EmailConfirmationResume implements EmailConfirmationResumeInterface
{
    /**
     * @var \Closure
     */
    private $stepRunnerFactory;

    /**
     * @var ExecutionContextRegistryInterface
     */
    private $executionContextRegistry;

    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(
        \Closure $stepRunnerFactory,
        ExecutionContextRegistryInterface $executionContextRegistry,
        LoggerInterface $logger
    ) {
        $this->stepRunnerFactory = $stepRunnerFactory;
        $this->executionContextRegistry = $executionContextRegistry;
        $this->logger = $logger;
    }

    public function canContinue(array $record): bool
    {
        $workflow = $this->loadActiveWorkflow((int) ($record['workflow_id'] ?? 0));

        return $workflow instanceof WorkflowModel;
    }

    public function continueFromChoice(array $record, string $optionName): bool
    {
        $workflow = $this->loadActiveWorkflow((int) ($record['workflow_id'] ?? 0));
        if (! $workflow instanceof WorkflowModel) {
            return false;
        }

        $payload = is_array($record['payload'] ?? null) ? $record['payload'] : [];
        $runtimeVariables = is_array($payload['runtimeVariables'] ?? null) ? $payload['runtimeVariables'] : [];
        $storedExecutionId = (string) ($runtimeVariables['global']['workflow']['execution_id'] ?? '');
        $executionId = $storedExecutionId !== ''
            ? $storedExecutionId
            : $workflow->getId() . '_' . bin2hex(random_bytes(8));

        $executionContext = $this->executionContextRegistry->getExecutionContext($executionId);
        $executionContext->setAllVariables(
            $executionContext->expandRuntimeVariables($runtimeVariables)
        );
        $executionContext->setWorkflowId($workflow->getId());

        if ((string) $executionContext->getVariable('global.workflow.execution_id') === '') {
            $executionContext->setVariable('global.workflow.execution_id', $executionId);
        }

        $step = $workflow->getPartialRoutineTreeFromNodeId((string) ($record['step_id'] ?? ''));
        if ($step === []) {
            $this->logger->errorWithArgs(
                'Confirmation email step was not found for workflow %1$d',
                $workflow->getId()
            );

            return false;
        }

        $runner = ($this->stepRunnerFactory)(SendConfirmationEmail::getNodeTypeName(), $executionId);
        if (! $runner instanceof SendConfirmationEmailRunner) {
            $this->logger->errorWithArgs(
                'Confirmation email runner was not found for workflow %1$d',
                $workflow->getId()
            );

            return false;
        }

        $recipients = $payload['recipients'] ?? [];
        if (! is_array($recipients)) {
            $recipients = [];
        }

        $runner->actionCallback($step, $optionName, $recipients);

        return true;
    }

    private function loadActiveWorkflow(int $workflowId): ?WorkflowModel
    {
        if ($workflowId <= 0) {
            return null;
        }

        $workflow = new WorkflowModel();
        if (! $workflow->load($workflowId) || ! $workflow->isActive()) {
            $this->logger->debugWithArgs(
                'Confirmation email workflow is not active (%1$d)',
                $workflowId
            );

            return null;
        }

        return $workflow;
    }
}
