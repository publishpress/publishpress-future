<?php

/** Convert selected post update fields without exposing dormant values or passwords.
 *
 * @package PublishPress\Future
 * @since 4.14.0
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

use InvalidArgumentException;

\defined('ABSPATH') || exit;

class PostDataFields
{
    public static function compile(array $data, CompilationContext $context): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (in_array($key, ['title', 'content', 'excerpt', 'name'], true)) {
                $result[$key] = ['update' => true] + FieldCompiler::expression($value, $context, 'data.' . $key, 'scalar', true);
            } elseif ($key === 'author') {
                if (! is_array($value) || ! array_is_list($value) || $value === []) {
                    $context->fail('data.author', 'expected a list of user IDs');
                }
                foreach ($value as $id) {
                    if (! is_int($id) || $id < 1) {
                        $context->fail('data.author', 'expected positive user IDs');
                    }
                }
                $result[$key] = ['update' => true, 'authors' => $value];
            } elseif ($key === 'discussion') {
                if (
                    ! is_array($value) || array_diff(array_keys($value), ['commentStatus', 'pingStatus']) ||
                    ! in_array($value['commentStatus'] ?? null, ['open', 'closed'], true) ||
                    ! in_array($value['pingStatus'] ?? null, ['open', 'closed'], true)
                ) {
                    $context->fail('data.discussion', 'expected commentStatus and pingStatus');
                }
                $result[$key] = ['update' => true] + $value;
            } elseif ($key === 'date') {
                $allowed = ['dateStrategy', 'dateSource', 'specificDate', 'dateOffset', 'customDateSource'];
                if (! is_array($value) || array_diff(array_keys($value), $allowed)) {
                    $context->fail('data.date', 'invalid date fields');
                }
                foreach ($value as $dateKey => $dateValue) {
                    if ($dateKey === 'customDateSource') {
                        $value[$dateKey] = FieldCompiler::expression($dateValue, $context, 'data.date.customDateSource');
                    } elseif (! is_string($dateValue)) {
                        $context->fail('data.date', 'expected text date fields');
                    }
                }
                $result[$key] = ['update' => true] + $value;
            } else {
                $context->fail('data', 'unknown or private post field');
            }
        }
        return $result;
    }

    public static function decompile(mixed $data, DecompilationContext $context): array
    {
        if (! is_array($data)) {
            throw new InvalidArgumentException('workflow: invalid post data');
        }
        $result = [];
        foreach ($data as $key => $field) {
            if (! is_array($field) || ($field['update'] ?? false) !== true) {
                continue;
            }
            if (in_array($key, ['title', 'content', 'excerpt', 'name'], true)) {
                $result[$key] = $context->expression($field['expression'] ?? null);
            } elseif ($key === 'author') {
                $result[$key] = $field['authors'] ?? null;
            } elseif ($key === 'discussion' || $key === 'date') {
                unset($field['update']);
                if ($key === 'date' && isset($field['customDateSource'])) {
                    $field['customDateSource'] = $context->expression($field['customDateSource']['expression'] ?? null);
                }
                $result[$key] = $field;
            } else {
                throw new InvalidArgumentException('workflow: private or unsupported post field');
            }
        }
        return $result;
    }
}
