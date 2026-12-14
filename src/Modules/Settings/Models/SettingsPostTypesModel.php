<?php

/**
 * Copyright (c) 2025, Ramble Ventures
 */

namespace PublishPress\Future\Modules\Settings\Models;

use PublishPress\Future\Core\DI\Container;
use PublishPress\Future\Core\DI\ServicesAbstract;
use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Modules\Expirator\ExpirationActionsAbstract;
use PublishPress\Future\Modules\Expirator\Models\PostTypesModel;
use PublishPress\Future\Modules\Settings\HooksAbstract;
use PublishPress\Future\Modules\Settings\SettingsFacade;

\defined('ABSPATH') || exit;

class SettingsPostTypesModel
{
    private const TERM_ACTIONS = [
        ExpirationActionsAbstract::POST_CATEGORY_SET,
        ExpirationActionsAbstract::POST_CATEGORY_ADD,
        ExpirationActionsAbstract::POST_CATEGORY_REMOVE,
    ];

    /**
     * @var HookableInterface
     */
    private $hooks;

    /**
     * @var SettingsFacade
     */
    private $settings;

    public function __construct()
    {
        $container = Container::getInstance();

        $this->hooks = $container->get(ServicesAbstract::HOOKS);
        $this->settings = $container->get(ServicesAbstract::SETTINGS);
    }

    public function getPostTypes()
    {
        $container = Container::getInstance();
        $postTypesModel = new PostTypesModel($container);

        return $postTypesModel->getPostTypes();
    }

    public function getPostTypesSettings()
    {
        $postTypes = $this->getPostTypes();

        $settings = [];

        foreach ($postTypes as $postType) {
            $postTypeObject = get_post_type_object($postType);

            $defaults = $this->settings->getPostTypeDefaults($postType);

            $terms = $defaults['terms'] ?? [];
            if (is_string($terms)) {
                $terms = explode(',', $terms);
            }
            $terms = array_map('intval', $terms);
            $terms = array_filter($terms, function ($value) {
                return (int) $value > 0;
            });
            $termsName = array_map(function ($termId) {
                $term = get_term($termId);

                if (! $term instanceof \WP_Term) {
                    return '';
                }

                return $term->name;
            }, $terms);

            $settings[$postType] = [
                'label' => esc_html($postTypeObject->label),
                'active' => (! isset($defaults['activeMetaBox']) && in_array($postType, ['post', 'page'], true))
                    || (isset($defaults['activeMetaBox']) && (! in_array((string) $defaults['activeMetaBox'], ['inactive', '0']))),
                'howToExpire' => $defaults['expireType'] ?? '',
                'autoEnabled' => isset($defaults['autoEnable']) && $defaults['autoEnable'] == 1,
                'taxonomy' => $defaults['taxonomy'] ?? false,
                'terms' => $terms,
                'termsName' => $termsName,
                'emailNotification' => $defaults['emailnotification'] ?? '',
                'defaultExpireType' => $defaults['default-expire-type'] ?? '',
                'defaultExpireOffset' => $defaults['default-custom-date'] ?? '',
                'globalDefaultExpireOffset' => $this->settings->getGeneralDateTimeOffset(),
                'newStatus' => $defaults['newStatus'] ?? 'draft',
            ];

            $settings = $this->hooks->applyFilters(
                HooksAbstract::FILTER_SETTINGS_POST_TYPE,
                $settings,
                $postType
            );
        }

        return $settings;
    }

    public function updatePostTypesSettings($postType, $settings)
    {
        \update_option('expirationdateDefaults' . ucfirst($postType), $settings);
    }

    /** @since 4.13.1 */
    public function getAssignableTaxonomies(string $postType): array
    {
        return array_filter(
            get_object_taxonomies($postType, 'object'),
            static fn ($taxonomy) => current_user_can($taxonomy->cap->assign_terms)
        );
    }

    /** @since 4.13.1 */
    public function filterActionChoices(array $actions, array $taxonomies): array
    {
        if ($taxonomies) {
            return $actions;
        }

        return array_diff_key($actions, array_flip(array_merge(self::TERM_ACTIONS, [
            ExpirationActionsAbstract::POST_CATEGORY_REMOVE_ALL,
        ])));
    }

    /** @since 4.13.1 */
    public function getEditableFields(array $settings, array $taxonomies): array
    {
        $fields = ['activeMetaBox'];
        if (in_array((string) ($settings['activeMetaBox'] ?? ''), ['', '0', 'inactive'], true)) {
            return $fields;
        }

        $fields[] = 'autoEnable';
        if (empty($settings['autoEnable'])) {
            return $fields;
        }

        array_push($fields, 'expireType', 'default-custom-date', 'emailnotification');
        $action = $settings['expireType'] ?? '';
        if ($action === ExpirationActionsAbstract::CHANGE_POST_STATUS) {
            $fields[] = 'newStatus';
        }
        if ($taxonomies) {
            $fields[] = 'taxonomy';
            if (in_array($action, self::TERM_ACTIONS, true)) {
                $fields[] = 'terms';
            }
        }

        return $fields;
    }

    /** @since 4.13.1 */
    public function filterSettingsForSave(array $settings, string $postType): array
    {
        return $this->hooks->applyFilters(HooksAbstract::FILTER_SAVE_DEFAULTS_SETTINGS, $settings, $postType);
    }
}
