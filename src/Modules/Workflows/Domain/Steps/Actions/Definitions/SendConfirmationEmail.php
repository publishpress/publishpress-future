<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsBlueprintFields;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class SendConfirmationEmail implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsBlueprintFields;

    public const MAX_OPTIONS = 5;

    public static function getNodeTypeName(): string
    {
        return 'advanced/core.send-choice-email';
    }

    public static function getDefaultSubject(): string
    {
        return __('Choose: {{global.workflow.title}}', 'post-expirator');
    }

    public static function getDefaultMessage(): string
    {
        return __(
            'Please choose one option to continue the workflow: {{global.workflow.title}}.',
            'post-expirator'
        );
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function getDefaultOptions(): array
    {
        return [
            [
                'name' => 'yes',
                'label' => __('Yes', 'post-expirator'),
                'hint' => __('Accept and continue', 'post-expirator'),
            ],
            [
                'name' => 'no',
                'label' => __('No', 'post-expirator'),
                'hint' => __('Decline and continue', 'post-expirator'),
            ],
        ];
    }

    /**
     * @param mixed $options
     * @return array<int, array<string, string>>
     */
    public static function normalizeOptions($options): array
    {
        if (! is_array($options) || $options === []) {
            return self::getDefaultOptions();
        }

        $normalized = [];
        $seen = [];

        foreach ($options as $option) {
            if (! is_array($option)) {
                continue;
            }

            $name = isset($option['name']) ? (string) $option['name'] : '';
            if (preg_match('/^[A-Za-z0-9_]{1,100}$/', $name) !== 1) {
                continue;
            }

            if (isset($seen[$name])) {
                continue;
            }

            $label = isset($option['label']) ? sanitize_text_field((string) $option['label']) : '';
            if ($label === '') {
                $label = $name;
            }

            $seen[$name] = true;
            $normalized[] = [
                'name' => $name,
                'label' => $label,
            ];

            if (count($normalized) >= self::MAX_OPTIONS) {
                break;
            }
        }

        if ($normalized === []) {
            return self::getDefaultOptions();
        }

        return $normalized;
    }

    public function getElementaryType(): string
    {
        return StepTypesModel::STEP_TYPE_ADVANCED;
    }

    public function getReactFlowNodeType(): string
    {
        return 'generic';
    }

    public function getBaseSlug(): string
    {
        return 'sendChoiceEmail';
    }

    public function getLabel(): string
    {
        return __('Send choice email', 'post-expirator');
    }

    public function getDescription(): string
    {
        return __(
            'This step sends one email with a link for each option, then waits. The workflow continues only on the option the recipient chooses. The default requires a logged-in user whose email matches a recipient.',
            'post-expirator'
        );
    }

    public function getIcon(): string
    {
        return 'email';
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
        return 'messages';
    }

    public function getSettingsSchema(): array
    {
        return [
            [
                'label' => __('Email Message', 'post-expirator'),
                'description' => __(
                    'The recipient opens one link per option and chooses it. The workflow then continues on that option only.',
                    'post-expirator'
                ),
                'fields' => [
                    [
                        'name' => 'recipient',
                        'type' => 'expression',
                        'label' => __('Recipient', 'post-expirator'),
                        'description' => __(
                            'A comma-separated list of email addresses. For a Cart order, use {{onCartOrderCreated1.customerEmail}}. The default requires a logged-in user whose email matches a recipient.',
                            'post-expirator'
                        ),
                        'default' => [
                            'expression' => '{{global.site.admin_email}}',
                        ],
                    ],
                    [
                        'name' => 'requireLoggedIn',
                        'type' => 'toggle',
                        'label' => __('Require a logged-in user', 'post-expirator'),
                        'description' => __(
                            'The WordPress account email must match a recipient. Turn this off to let any person with the link confirm the choice.',
                            'post-expirator'
                        ),
                        'default' => true,
                    ],
                    [
                        'name' => 'subject',
                        'type' => 'expression',
                        'label' => __('Subject', 'post-expirator'),
                        'default' => [
                            'expression' => self::getDefaultSubject(),
                        ],
                    ],
                    [
                        'name' => 'message',
                        'type' => 'expression',
                        'label' => __('Message', 'post-expirator'),
                        'description' => __(
                            'The choice links are added at the end of the message.',
                            'post-expirator'
                        ),
                        'default' => [
                            'expression' => self::getDefaultMessage(),
                        ],
                    ],
                    [
                        'name' => 'expiresInMinutes',
                        'type' => 'duration',
                        'label' => __('Link expires in', 'post-expirator'),
                        'description' => __(
                            'The links stop working after this time. The shortest time is 1 minute. The longest time is 365 days.',
                            'post-expirator'
                        ),
                        'default' => 10080,
                    ],
                ],
            ],
            [
                'label' => __('Options', 'post-expirator'),
                'description' => __(
                    'Yes and No are the default options. Each option has its own output.',
                    'post-expirator'
                ),
                'fields' => [
                    [
                        'name' => 'options',
                        'type' => 'interactiveCustomOptions',
                        'default' => self::getDefaultOptions(),
                    ],
                ],
            ],
        ];
    }

    public function getValidationSchema(): array
    {
        return [
            'connections' => [
                'rules' => [
                    [
                        'rule' => 'hasIncomingConnection',
                    ],
                ],
            ],
            'settings' => [
                'rules' => [
                    [
                        'rule' => 'required',
                        'field' => 'recipient.expression',
                        'label' => __('Recipient', 'post-expirator'),
                    ],
                    [
                        'rule' => 'dataType',
                        'field' => 'recipient.expression',
                        'label' => __('Recipient', 'post-expirator'),
                        'type' => 'emailList',
                    ],
                    [
                        'rule' => 'validExpression',
                        'field' => 'recipient.expression',
                        'label' => __('Recipient', 'post-expirator'),
                        'fieldLabel' => __('Email Message > Recipient', 'post-expirator'),
                    ],
                    [
                        'rule' => 'required',
                        'field' => 'subject.expression',
                        'label' => __('Subject', 'post-expirator'),
                    ],
                    [
                        'rule' => 'validExpression',
                        'field' => 'subject.expression',
                        'label' => __('Subject', 'post-expirator'),
                        'fieldLabel' => __('Email Message > Subject', 'post-expirator'),
                    ],
                    [
                        'rule' => 'required',
                        'field' => 'message.expression',
                        'label' => __('Message', 'post-expirator'),
                    ],
                    [
                        'rule' => 'validExpression',
                        'field' => 'message.expression',
                        'label' => __('Message', 'post-expirator'),
                        'fieldLabel' => __('Email Message > Message', 'post-expirator'),
                    ],
                    [
                        'rule' => 'validOptions',
                        'field' => 'options',
                        'label' => __('Options', 'post-expirator'),
                        'fieldLabel' => __('Options > Options', 'post-expirator'),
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
                'name' => 'input',
                'type' => 'input',
                'label' => __('Step input', 'post-expirator'),
                'description' => __('The input data for this step.', 'post-expirator'),
            ],
            [
                'name' => 'optionName',
                'type' => 'string',
                'label' => __('Option name', 'post-expirator'),
                'description' => __('The name of the option the recipient chose.', 'post-expirator'),
            ],
            [
                'name' => 'recipient',
                'type' => 'email',
                'label' => __('Recipient', 'post-expirator'),
                'description' => __('The email addresses the choice email was sent to.', 'post-expirator'),
            ],
        ];
    }

    public function getCSSClass(): string
    {
        return 'react-flow__node-genericAdvanced';
    }

    public function getHandleSchema(): array
    {
        return [
            'target' => [
                [
                    'id' => 'input',
                ],
            ],
            'source' => [
                [
                    'id' => 'output',
                    'type' => '__dynamic__:options',
                    'label' => __('After the choice', 'post-expirator'),
                ],
            ],
        ];
    }

    public function isProFeature(): bool
    {
        return true;
    }

    /** @since 4.14.0 */
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'email.ask',
            'note' => 'Each option is a separate output. Expiry is in minutes.',
            'parameters' => [
                'to' => ['type' => 'email', 'required' => true, 'setting' => 'recipient'],
                'subject' => ['type' => 'expression', 'required' => true, 'setting' => 'subject'],
                'message' => ['type' => 'expression', 'required' => true, 'setting' => 'message'],
                'options' => ['type' => 'options', 'required' => true, 'setting' => 'options'],
                'require_login' => ['type' => 'boolean', 'setting' => 'requireLoggedIn'],
                'expires_minutes' => ['type' => 'integer', 'setting' => 'expiresInMinutes', 'min' => 1, 'max' => 525600],
            ],
            'examples' => [[
                'to' => ['ref' => 'site.admin_email'], 'subject' => 'Approval', 'message' => 'Please choose.',
                'options' => [['name' => 'yes', 'label' => 'Yes'], ['name' => 'no', 'label' => 'No']],
            ]],
        ];
    }
}
