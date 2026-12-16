<?php

/**
 * Map blueprint role and user ID lists to trigger user filters.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;

\defined('ABSPATH') || exit;

trait ConvertsUserFilter
{
    /** @since 4.14.0 */
    public function convertBlueprintToSettings(array $parameters, CompilationContext $context): array
    {
        $fields = $this->getBlueprintDefinition()['parameters'];
        FieldCompiler::validate($parameters, $fields, $context);
        $query = [];
        foreach ($parameters as $name => $values) {
            if (! array_is_list($values)) {
                $context->fail($name, 'expected a list');
            }
            foreach ($values as $value) {
                if ($fields[$name]['type'] === 'roles') {
                    $context->role($value, $name);
                } elseif (! is_int($value) || $value < 1) {
                    $context->fail($name, 'expected positive user IDs');
                }
            }
            $query[$fields[$name]['key']] = $values;
        }
        return $query === [] ? [] : ['userQuery' => $query];
    }

    /** @since 4.14.0 */
    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        if (! array_key_exists('userQuery', $settings)) {
            return [];
        }
        if (! is_array($settings['userQuery'])) {
            throw new InvalidArgumentException('workflow: invalid user filter');
        }
        $parameters = [];
        foreach ($this->getBlueprintDefinition()['parameters'] as $name => $field) {
            if (array_key_exists($field['key'], $settings['userQuery'])) {
                $value = $settings['userQuery'][$field['key']];
                if (! is_array($value) || ! array_is_list($value)) {
                    throw new InvalidArgumentException('workflow: invalid user filter list');
                }
                $parameters[$name] = $value;
            }
        }
        return $parameters;
    }
}
