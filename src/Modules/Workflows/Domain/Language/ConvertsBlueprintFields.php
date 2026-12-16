<?php

/**
 * Convert declaratively mapped blueprint parameters and native step settings.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;

\defined('ABSPATH') || exit;

trait ConvertsBlueprintFields
{
    /** @since 4.14.0 */
    public function convertBlueprintToSettings(array $blueprintParameters, CompilationContext $context): array
    {
        $schema = $this->getBlueprintDefinition()['parameters'];
        FieldCompiler::validate($blueprintParameters, $schema, $context);
        $settings = [];
        foreach ($blueprintParameters as $name => $value) {
            $field = $schema[$name];
            $settings[$field['setting']] = match ($field['type']) {
                'args' => array_map(static function ($arg) use ($context, $name) {
                    $result = ['name' => $arg['name'], 'value' => $arg['type'], 'type' => $arg['type']];
                    if (array_key_exists('expression', $arg)) {
                        $result['expression'] = FieldCompiler::expression($arg['expression'], $context, $name, 'scalar', true);
                    }
                    return $result;
                }, $value),
                'post' => ['variable' => $context->resolve($value, 'post', $name)],
                'workflow' => ['variable' => $context->resolve($value, 'workflow', $name)],
                'user' => ['userSource' => 'input', 'userRole' => [], 'userId' => [],
                    'variable' => $context->resolve($value, 'user', $name)],
                'post_data' => PostDataFields::compile($value, $context),
                'role' => $context->role($value, $name),
                'status' => ['status' => $context->status($value)],
                'terms' => FieldCompiler::terms($value, $context, $name, $field['allow_select_all'] ?? false),
                'debug_data' => $value === ['input' => true]
                    ? ['expression' => '{{input}}'] : FieldCompiler::expression($value, $context, $name, 'scalar', true),
                'expression' => FieldCompiler::expression($value, $context, $name, 'scalar', $field['allow_empty'] ?? false),
                'email' => FieldCompiler::expression($value, $context, $name, 'email'),
                'text', 'integer', 'boolean', 'choice', 'options', 'schedule' => $value,
                default => throw new InvalidArgumentException('Unsupported blueprint field type'),
            };
        }
        return $settings;
    }

    /** @since 4.14.0 */
    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        $parameters = [];
        foreach ($this->getBlueprintDefinition()['parameters'] as $name => $field) {
            $key = $field['setting'];
            if (! array_key_exists($key, $settings)) {
                if ($field['required'] ?? false) {
                    throw new InvalidArgumentException('workflow: required native setting is missing');
                }
                continue;
            }
            $value = $settings[$key];
            $parameters[$name] = match ($field['type']) {
                'args' => array_map(static function ($arg) use ($context) {
                    if (! is_array($arg) || ($arg['value'] ?? $arg['type'] ?? null) !== ($arg['type'] ?? null)) {
                        throw new InvalidArgumentException('workflow: unsupported argument');
                    }
                    $result = ['name' => $arg['name'] ?? null, 'type' => $arg['type']];
                    if (isset($arg['expression'])) {
                        $result['expression'] = $context->expression($arg['expression']['expression'] ?? null);
                    }
                    return $result;
                }, $value),
                'post', 'workflow' => $context->reference($value['variable'] ?? null),
                'user' => $context->userQuery($value),
                'post_data' => PostDataFields::decompile($value, $context),
                'role' => $value,
                'status' => $value['status'] ?? null,
                'terms' => $context->terms($value),
                'debug_data' => ($value['expression'] ?? null) === '{{input}}'
                    ? ['input' => true] : $context->expression($value['expression'] ?? null),
                'expression' => $context->expression($value['expression'] ?? null),
                'email' => $context->recipients($value['expression'] ?? null),
                'text', 'integer', 'boolean', 'choice', 'options', 'schedule' => $value,
                default => throw new InvalidArgumentException('workflow: unsupported native field type'),
            };
        }
        return $parameters;
    }
}
