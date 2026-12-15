<?php

/**
 * SendEmail workflow step definition.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\FieldCompiler;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowLanguageStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowLanguageExportInterface;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class SendEmail implements StepTypeInterface, WorkflowLanguageStepInterface, WorkflowLanguageExportInterface
{
    public static function getNodeTypeName(): string
    {
        return "action/core.send-email";
    }

    public static function getDefaultSubject()
    {
        return __('PublishPress Workflow: {{global.workflow.title}}', 'post-expirator');
    }

    public static function getDefaultMessage()
    {
        return __(
            'This is a message sent by PublishPress Workflow: {{global.workflow.title}}.',
            'post-expirator'
        );
    }

    public function getElementaryType(): string
    {
        return StepTypesModel::STEP_TYPE_ACTION;
    }

    public function getReactFlowNodeType(): string
    {
        return "generic";
    }

    public function getBaseSlug(): string
    {
        return "sendEmail";
    }

    public function getLabel(): string
    {
        return __("Send email", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This step dispatches a message via email.", "post-expirator");
    }

    public function getIcon(): string
    {
        return "email";
    }

    public function getFrecency(): int
    {
        return 1;
    }

    public function getVersion(): int
    {
        return 1;
    }

    public function getCategory(): string
    {
        return "messages";
    }

    public function getSettingsSchema(): array
    {
        return [
            [
                "label" => __("Email Message", "post-expirator"),
                "description" => __("The email message configuration", "post-expirator"),
                "fields" => [
                    [
                        "name" => "recipient",
                        "type" => "expression",
                        "label" => __("Recipient", "post-expirator"),
                        "description" => __("A comma-separated list of email addresses to send the message to.", "post-expirator"),
                        "default" => [
                            "expression" => "{{global.site.admin_email}}",
                        ],
                    ],
                    [
                        "name" => "subject",
                        "type" => "expression",
                        "label" => __("Subject", "post-expirator"),
                        "default" => [
                            "expression" => self::getDefaultSubject(),
                        ],
                    ],
                    [
                        "name" => "message",
                        "type" => "expression",
                        "label" => __("Message", "post-expirator"),
                        "default" => [
                            "expression" => self::getDefaultMessage(),
                        ],
                    ],
                ],
            ],
        ];
    }

    public function getValidationSchema(): array
    {
        return [
            "connections" => [
                "rules" => [
                    [
                        "rule" => "hasIncomingConnection",
                    ],
                ],
            ],
            "settings" => [
                "rules" => [
                    [
                        "rule" => "required",
                        "field" => "recipient.expression",
                        "label" => __("Recipient", "post-expirator"),
                    ],
                    [
                        "rule" => "dataType",
                        "field" => "recipient.expression",
                        "label" => __("Recipient", "post-expirator"),
                        "type" => "emailList",
                    ],
                    [
                        "rule" => "validExpression",
                        "field" => "recipient.expression",
                        "label" => __("Recipient", "post-expirator"),
                        "fieldLabel" => __("Email Message > Recipient", "post-expirator"),
                    ],
                    [
                        "rule" => "validExpression",
                        "field" => "subject.expression",
                        "label" => __("Subject", "post-expirator"),
                        "fieldLabel" => __("Email Message > Subject", "post-expirator"),
                    ],
                    [
                        "rule" => "validExpression",
                        "field" => "message.expression",
                        "label" => __("Message", "post-expirator"),
                        "fieldLabel" => __("Email Message > Message", "post-expirator"),
                    ],
                ],
            ],
        ];
    }

    public function getStepScopedVariablesSchema(): array
    {
        return [];
    }

    public function getOutputSchema(): array
    {
        return [
            [
                "name" => "input",
                "type" => "input",
                "label" => __("Step input", "post-expirator"),
                "description" => __("The input data for this step.", "post-expirator"),
            ],
        ];
    }

    public function getCSSClass(): string
    {
        return "react-flow__node-genericAction";
    }

    public function getHandleSchema(): array
    {
        return [
            "target" => [
                [
                    "id" => "input",
                ],
            ],
            "source" => [
                [
                    "id" => "output",
                    "label" => __("Next", "post-expirator"),
                ],
            ],
        ];
    }

    public function isProFeature(): bool
    {
        return false;
    }

    /** @since 4.13.0 */
    public function getLanguageDefinition(): array
    {
        return [
            'name' => 'email.send',
            'parameters' => [
                'to' => ['type' => 'email', 'required' => true, 'description' => 'Email list or an email reference.'],
                'subject' => ['type' => 'expression', 'required' => true, 'description' => 'Text or a scalar reference.'],
                'message' => ['type' => 'expression', 'required' => true, 'description' => 'Text or a scalar reference.'],
            ],
            'examples' => [[
                'to' => ['ref' => 'site.admin_email'],
                'subject' => 'Review content',
                'message' => 'Please review the published content.',
            ]],
        ];
    }

    /** @since 4.13.0 */
    public function compileLanguageSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getLanguageDefinition()['parameters'], $context);
        return [
            'recipient' => FieldCompiler::expression($parameters['to'], $context, 'to', 'email'),
            'subject' => FieldCompiler::expression($parameters['subject'], $context, 'subject'),
            'message' => FieldCompiler::expression($parameters['message'], $context, 'message'),
        ];
    }
    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public function decompileLanguageSettings(array $settings, DecompilationContext $context): array
    {
        return ['to' => $context->expression($settings['recipient']['expression'] ?? null),
            'subject' => $context->expression($settings['subject']['expression'] ?? null),
            'message' => $context->expression($settings['message']['expression'] ?? null)];
    }
}
