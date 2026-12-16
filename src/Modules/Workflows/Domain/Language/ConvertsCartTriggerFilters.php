<?php

/** Convert Cart trigger filters to and from blueprint parameters.
 *
 * @package PublishPress\Future
 * @since 4.14.0
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Language;

\defined('ABSPATH') || exit;

trait ConvertsCartTriggerFilters
{
    use ConvertsPostTriggerFilter {
        convertBlueprintToSettings as private compilePostFilter;
        convertSettingsToBlueprint as private decompilePostFilter;
    }

    public function convertBlueprintToSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getBlueprintDefinition()['parameters'], $context);
        $settings = [];
        foreach (self::cartFilterMappings() as $name => $key) {
            if (! array_key_exists($name, $parameters)) {
                continue;
            }
            if ($name === 'product_ids') {
                if (! array_is_list($parameters[$name])) {
                    $context->fail($name, 'expected a list of product IDs');
                }
                foreach ($parameters[$name] as $id) {
                    if (! is_int($id) || $id < 1) {
                        $context->fail($name, 'expected positive product IDs');
                    }
                }
            }
            $settings[$key] = $parameters[$name];
        }
        $filter = array_intersect_key($parameters, array_flip(['post_types', 'post_statuses', 'post_ids', 'post_authors', 'post_terms', 'where']));
        if ($filter !== []) {
            $settings += $this->compilePostFilter($filter, $context);
        }
        return $settings;
    }

    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        $parameters = [];
        foreach (self::cartFilterMappings() as $name => $key) {
            if (array_key_exists($key, $settings)) {
                $parameters[$name] = $settings[$key];
            }
        }
        if (array_key_exists('postQuery', $settings)) {
            $parameters += $this->decompilePostFilter($settings, $context);
        }
        return $parameters;
    }

    private static function cartFilterMappings(): array
    {
        return ['product_ids' => 'productIds', 'customer' => 'customerFilter', 'date_range' => 'eventDateRange',
            'coupon_codes' => 'couponCodes', 'restrict_to_order' => 'restrictToOrder',
            'subscription_statuses' => 'subscriptionStatuses', 'new_statuses' => 'newStatuses', 'old_statuses' => 'oldStatuses'];
    }
}
