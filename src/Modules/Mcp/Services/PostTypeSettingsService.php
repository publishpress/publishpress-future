<?php

/**
 * Typed settings for the native Post Types screen.
 *
 * @package PublishPress\Future
 * @author PublishPress
 * @copyright Copyright (c) 2026, PublishPress
 * @license GPLv2 or later
 */

declare(strict_types=1);

namespace PublishPress\Future\Modules\Mcp\Services;

use PublishPress\Future\Framework\WordPress\Facade\McpFacade;
use PublishPress\Future\Modules\Expirator\Models\ExpirationActionsModel;
use PublishPress\Future\Modules\Mcp\Registry;
use PublishPress\Future\Modules\Settings\Models\SettingsPostTypesModel;
use PublishPress\Future\Modules\Settings\SettingsFacade;

\defined('ABSPATH') || exit;

class PostTypeSettingsService
{
    private McpFacade $wordpress;
    private SettingsFacade $settings;
    private SettingsPostTypesModel $types;
    private ExpirationActionsModel $actions;

    /** @since 4.12.0 */
    public function __construct(McpFacade $wordpress, SettingsFacade $settings, SettingsPostTypesModel $types, ExpirationActionsModel $actions)
    {
        $this->wordpress = $wordpress;
        $this->settings = $settings;
        $this->types = $types;
        $this->actions = $actions;
    }

    /** @since 4.12.0 */
    public function canManage(): bool
    {
        return $this->wordpress->can('manage_options');
    }

    /** @since 4.12.0 */
    public function register(Registry $registry): void
    {
        $target = ['type' => 'string', 'maxLength' => 100];
        $output = ['post_type' => ['type' => 'string'], 'settings' => ['type' => 'object'], 'schema' => ['type' => 'object'],
            'choices' => ['type' => 'object'], 'hash' => ['type' => 'string'], 'dry_run' => ['type' => 'boolean']];
        $registry->add(
            'list-post-types',
            __('Discover Future post types', 'post-expirator'),
            __('Read post types supported by the native Post Types settings screen, with names, labels and enabled state. Requires manage_options; does not expose content.', 'post-expirator'),
            Registry::object(),
            ['items' => ['type' => 'array', 'items' => ['type' => 'object']]],
            [$this, 'listing'],
            [$this, 'canManage']
        );
        $registry->add(
            'get-post-type-settings',
            __('Read Future post-type defaults', 'post-expirator'),
            __('Read Post Types settings, currently editable fields, native choices and latest hash. These are defaults, not the saved action of a particular post.', 'post-expirator'),
            Registry::object(['post_type' => $target], ['post_type']),
            $output,
            [$this, 'get'],
            [$this, 'canManage']
        );
        $registry->add(
            'update-post-type-settings',
            __('Update Future post-type defaults', 'post-expirator'),
            __('Patch Post Types defaults using the latest hash. A patch can enable the metabox and automatic actions together with their dependent settings. Status requires a change-status action, and terms require a term action. Omitted settings are preserved. dry_run validates only.', 'post-expirator'),
            Registry::object(['post_type' => $target, 'settings' => ['type' => 'object', 'minProperties' => 1, 'maxProperties' => 20],
                'expected_hash' => Registry::revision(), 'dry_run' => Registry::preview()], ['post_type', 'settings', 'expected_hash']),
            $output,
            [$this, 'update'],
            [$this, 'canManage'],
            true
        );
    }

    /**
     * @since 4.12.0
     *
     * @return array<array-key, mixed>
     */
    public function listing(): array
    {
        $items = [];
        foreach ($this->types->getPostTypesSettings() as $name => $settings) {
            $items[] = ['name' => $name, 'label' => $settings['label'], 'enabled' => (bool) $settings['active']];
        }
        return ['items' => $items];
    }

    /**
     * @since 4.12.0
     *
     * @param array<array-key, mixed> $input
     * @return mixed
     */
    public function get(array $input)
    {
        return $this->state($input['post_type']);
    }

    /** @since 4.13.1 */
    private function state(string $type, ?array $patch = null)
    {
        if (!in_array($type, $this->types->getPostTypes(), true) || !isset($this->types->getPostTypesSettings()[$type])) {
            return Registry::error(__('Choose a supported post type from discovery.', 'post-expirator'));
        }
        $taxonomies = $this->types->getAssignableTaxonomies($type);
        $actions = $this->types->filterActionChoices($this->actions->getActions($type), $taxonomies);
        $statuses = $this->actions->getStatusesForPostType($type);
        $fields = [
            'expireType' => ['type' => 'string', 'title' => __('Action', 'post-expirator'), 'enum' => array_keys($actions)],
            'newStatus' => ['type' => 'string', 'title' => __('New status', 'post-expirator'), 'enum' => array_keys($statuses)],
            'autoEnable' => ['type' => 'boolean', 'title' => __('Automatically enable', 'post-expirator')],
            'activeMetaBox' => ['type' => 'boolean', 'title' => __('Enable Future Actions', 'post-expirator')],
            'taxonomy' => ['type' => 'string', 'enum' => array_keys($taxonomies)],
            'terms' => ['type' => 'array', 'items' => Registry::id(), 'maxItems' => 100, 'uniqueItems' => true],
            'emailnotification' => ['type' => 'string', 'maxLength' => 10000, 'title' => __('Notification emails, comma separated', 'post-expirator')],
            'default-custom-date' => ['type' => 'string', 'maxLength' => 500, 'title' => __('Date offset', 'post-expirator')],
        ];
        if (!$actions) {
            unset($fields['expireType']);
        }
        if (!$statuses) {
            unset($fields['newStatus']);
        }
        $raw = $this->settings->getPostTypeDefaults($type);
        $stored = $this->settings->getStoredPostTypeDefaults($type);
        $values = array_intersect_key($raw, $fields);
        $values['activeMetaBox'] = !in_array((string) ($raw['activeMetaBox'] ?? ''), ['inactive', '0', ''], true);
        $values['autoEnable'] = (bool) ($raw['autoEnable'] ?? false);
        $terms = $raw['terms'] ?? [];
        $values['terms'] = array_values(array_filter(array_map('intval', is_array($terms) ? $terms : explode(',', $terms))));
        foreach ($fields as $key => $field) {
            if ($field['type'] === 'string' && array_key_exists($key, $values)) {
                $values[$key] = (string) $values[$key];
            }
        }
        $fields = array_intersect_key($fields, $raw);
        $prospective = $values;
        foreach (['activeMetaBox', 'autoEnable'] as $field) {
            if (is_bool($patch[$field] ?? null)) {
                $prospective[$field] = $patch[$field];
            }
        }
        if (is_string($patch['expireType'] ?? null)) {
            $prospective['expireType'] = $patch['expireType'];
        }
        $editable = $this->types->getEditableFields($prospective, $taxonomies);
        $schema = Registry::object(array_intersect_key($fields, array_flip($editable)));
        return ['post_type' => $type, 'settings' => (object) $values, 'schema' => $schema,
            'choices' => (object) ['actions' => Registry::options($actions), 'statuses' => Registry::options($statuses),
                'taxonomies' => array_values(array_map(static fn ($taxonomy) => [
                    'name' => $taxonomy->name, 'label' => $taxonomy->label,
                ], $taxonomies))],
            'hash' => $this->wordpress->hash([$type, $stored, $raw, $actions, $statuses, array_keys($taxonomies)]),
            'dry_run' => false];
    }

    /**
     * @since 4.12.0
     *
     * @param array<array-key, mixed> $input
     * @return mixed
     */
    public function update(array $input)
    {
        $type = $input['post_type'];
        $inputPatch = $input['settings'];
        $before = $this->state($type, $inputPatch);
        if ($before instanceof \WP_Error) {
            return $before;
        }
        if ($before['hash'] !== $input['expected_hash']) {
            return Registry::error(__('These defaults changed. Read them again before saving.', 'post-expirator'), 409);
        }
        $valid = $this->wordpress->validate($inputPatch, $before['schema']);
        if ($valid instanceof \WP_Error || !Registry::strict($inputPatch, $before['schema'])) {
            return $valid instanceof \WP_Error ? $valid : Registry::error(__('Use exact discovered setting types.', 'post-expirator'));
        }
        $next = array_replace((array) $before['settings'], $inputPatch);
        if (array_intersect_key($inputPatch, array_flip(['terms', 'taxonomy', 'expireType']))) {
            $terms = isset($before['schema']['properties']['terms']) ? $next['terms'] : [];
            $taxonomy = $next['taxonomy'] ?? '';
            if ($terms && !in_array($taxonomy, array_column($before['choices']->taxonomies, 'name'), true)) {
                return Registry::error(__('Choose an assignable taxonomy for this post type.', 'post-expirator'), 403);
            }
            foreach ($terms as $id) {
                $term = $this->wordpress->term($id, $taxonomy);
                if (!$term || $term instanceof \WP_Error) {
                    return Registry::error(__('Choose existing terms in the selected taxonomy.', 'post-expirator'));
                }
            }
        }
        $offset = $inputPatch['default-custom-date'] ?? '';
        if ($offset !== '' && strtotime($offset) === false) {
            return Registry::error(__('Use a valid native date offset.', 'post-expirator'));
        }
        foreach (array_filter(array_map('trim', explode(',', $inputPatch['emailnotification'] ?? ''))) as $email) {
            if ($this->wordpress->validate($email, ['type' => 'string', 'format' => 'email']) instanceof \WP_Error) {
                return Registry::error(__('Use valid comma-separated email addresses.', 'post-expirator'));
            }
        }
        $key = 'expirationdateDefaults' . ucfirst($type);
        $stored = $this->settings->getStoredPostTypeDefaults($type);
        $patch = $inputPatch;
        if (isset($patch['default-custom-date'])) {
            $patch['default-expire-type'] = $patch['default-custom-date'] === '' ? 'inherit' : 'custom';
        }
        foreach (['autoEnable', 'activeMetaBox'] as $field) {
            if (isset($patch[$field])) {
                $patch[$field] = $patch[$field] ? '1' : '0';
            }
        }
        $proposed = array_replace($stored, $patch);
        $candidate = array_replace($this->settings->getPostTypeDefaults($type), $proposed);
        $filtered = $this->types->filterSettingsForSave($candidate, $type);
        $restricted = array_intersect_key($candidate, array_flip(array_merge(
            array_keys($patch),
            ['activeMetaBox', 'autoEnable', 'expireType', 'taxonomy']
        )));
        foreach ($restricted as $field => $value) {
            if (!array_key_exists($field, $filtered) || $filtered[$field] !== $value) {
                return Registry::error(__('The post type settings are restricted by site configuration.', 'post-expirator'));
            }
        }
        if (!empty($input['dry_run'])) {
            return array_merge($before, ['settings' => (object) $next, 'dry_run' => true]);
        }
        $snapshot = $this->wordpress->snapshotOptions([$key]);
        try {
            $this->settings->setPostTypeDefaults($type, $proposed);
            $this->settings->purgeCache();
            $saved = $this->get($input);
            if ($saved instanceof \WP_Error) {
                throw new \RuntimeException('Verification failed');
            }
            foreach ($inputPatch as $field => $value) {
                if (($saved['settings']->{$field} ?? null) !== $value) {
                    throw new \RuntimeException('Verification failed');
                }
            }
            return $saved;
        } catch (\Throwable $error) {
            $restored = $this->wordpress->restoreOptions($snapshot);
            $this->settings->purgeCache();
            return Registry::error($restored ? __('Defaults save failed; original values were restored.', 'post-expirator')
                : __('Defaults save failed and recovery was incomplete. Read the settings before retrying.', 'post-expirator'), 500);
        }
    }
}
