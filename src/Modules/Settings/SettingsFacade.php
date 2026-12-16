<?php

/**
 * Copyright (c) 2025, Ramble Ventures
 */

namespace PublishPress\Future\Modules\Settings;

use PostExpirator_Facade;
use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Core\HooksAbstract as CoreHooksAbstract;
use PublishPress\Future\Framework\WordPress\Facade\OptionsFacade;
use PublishPress\Future\Modules\Expirator\CapabilitiesAbstract;
use PublishPress\Future\Modules\Expirator\ExpirationActionsAbstract;
use PublishPress\Future\Modules\Settings\HooksAbstract as SettingsHooksAbstract;
use WP_Role;

\defined('ABSPATH') || exit;

/**
 *
 */
class SettingsFacade
{
    public const OPTION_STEP_SCHEDULE_COMPRESSED_ARGS = 'ppfuture_scheduled_step_args_compression_status';

    public const OPTION_SCHEDULED_STEP_CLEANUP_STATUS = 'ppfuture_scheduled_step_cleanup_status';

    public const OPTION_FINISHED_SCHEDULED_STEP_RETENTION = 'ppfuture_finished_scheduled_step_retention';

    public const OPTION_EXPERIMENTAL_ENABLED = 'ppfuture_experimental_status';

    public const OPTION_METABOX_TITLE = 'expirationdateMetaboxTitle';

    public const OPTION_METABOX_CHECKBOX_LABEL = 'expirationdateMetaboxCheckboxLabel';

    /**
     * Legacy workflow API key. No longer used for generation. Not autoloaded.
     * Never add this option to getAdvancedSettings(). MCP clients read that array.
     *
     * @since 4.13.0
     */
    public const OPTION_AI_WORKFLOW_API_KEY = 'ppfuture_ai_workflow_api_key';

    /**
     * @since 4.13.0
     */
    public const OPTION_AI_WORKFLOW_MODEL = 'ppfuture_ai_workflow_model';

    public const OPTION_AI_WORKFLOW_MAX_PROMPT_KB = 'ppfuture_ai_workflow_max_prompt_kb';

    /** @since 4.13.0 */
    public const OPTION_AI_WORKFLOW_PROVIDER = 'ppfuture_ai_workflow_provider';

    /** @since 4.13.0 */
    public const OPTION_AI_WORKFLOW_ALLOWED_MODELS = 'ppfuture_ai_workflow_allowed_models';

    /** @since 4.13.0 */
    public const OPTION_AI_WORKFLOW_MODEL_META = 'ppfuture_ai_workflow_model_meta';

    /**
     * @since 4.13.0
     */
    public const OPTION_AI_WORKFLOW_BASE_URL = 'ppfuture_ai_workflow_base_url';

    /**
     * @since 4.13.0
     */
    public const DEFAULT_AI_WORKFLOW_MODEL = 'gpt-4.1-mini';

    /**
     * @since 4.13.0
     */
    public const DEFAULT_AI_WORKFLOW_BASE_URL = 'https://api.openai.com/v1';

    /**
     * @var HookableInterface
     */
    private $hooks;

    /**
     * @var OptionsFacade
     */
    private $options;

    /**
     * @var array $defaultData
     */
    private $defaultData;

    /**
     * @var array
     */
    private $cache = [];

    /**
     * @deprecated version 3.2.0 Use self::DEFAULT_CUSTOM_DATE_OFFSET instead.
     */
    public const DEFAULT_CUSTOM_DATE = '+1 week';

    public const DEFAULT_CUSTOM_DATE_OFFSET = '+1 week';

    public const SETTINGS_DEFAULT_TAB = 'advanced';

    /**
     * @param HookableInterface $hooks
     * @param OptionsFacade $options
     * @param array $defaultData
     */
    public function __construct(HookableInterface $hooks, $options, $defaultData)
    {
        $this->hooks = $hooks;
        $this->options = $options;
        $this->defaultData = $defaultData;

        $this->hooks->addAction(CoreHooksAbstract::ACTION_PURGE_PLUGIN_CACHE, [$this, 'purgeCache']);
    }

    public function purgeCache()
    {
        $this->cache = [];
    }

    public function deleteAllSettings()
    {
        // Get all options with the prefix expirationdate
        $allOptions = $this->options->getOptionsWithPrefix('expirationdate');

        $allOptions = array_merge(
            $allOptions,
            $this->options->getOptionsWithPrefix('post-expirator')
        );

        $allOptions = array_merge(
            $allOptions,
            $this->options->getOptionsWithPrefix('postexpirator')
        );

        $allOptions = array_merge(
            $allOptions,
            [
                self::OPTION_STEP_SCHEDULE_COMPRESSED_ARGS => self::OPTION_STEP_SCHEDULE_COMPRESSED_ARGS,
                self::OPTION_SCHEDULED_STEP_CLEANUP_STATUS => self::OPTION_SCHEDULED_STEP_CLEANUP_STATUS,
                self::OPTION_FINISHED_SCHEDULED_STEP_RETENTION => self::OPTION_FINISHED_SCHEDULED_STEP_RETENTION,
                self::OPTION_AI_WORKFLOW_API_KEY => self::OPTION_AI_WORKFLOW_API_KEY,
                self::OPTION_AI_WORKFLOW_MODEL => self::OPTION_AI_WORKFLOW_MODEL,
                self::OPTION_AI_WORKFLOW_MAX_PROMPT_KB => self::OPTION_AI_WORKFLOW_MAX_PROMPT_KB,
                self::OPTION_AI_WORKFLOW_PROVIDER => self::OPTION_AI_WORKFLOW_PROVIDER,
                self::OPTION_AI_WORKFLOW_ALLOWED_MODELS => self::OPTION_AI_WORKFLOW_ALLOWED_MODELS,
                self::OPTION_AI_WORKFLOW_MODEL_META => self::OPTION_AI_WORKFLOW_MODEL_META,
                self::OPTION_AI_WORKFLOW_BASE_URL => self::OPTION_AI_WORKFLOW_BASE_URL,
            ]
        );

        $allOptions = array_keys($allOptions);

        foreach ($allOptions as $optionName) {
            $this->options->deleteOption($optionName);
        }

        $this->hooks->doAction(CoreHooksAbstract::ACTION_PURGE_PLUGIN_CACHE);
    }

    // We can't use services from the container here because it is called before they are available, on plugin activation.
    public static function setDefaultSettings()
    {
        $defaultValues = [
            'expirationdateDefaultDateFormat' => __('l F jS, Y', 'post-expirator'),
            'expirationdateDefaultTimeFormat' => __('g:ia', 'post-expirator'),
            'expirationdateFooterContents' => __(
                'Post expires at EXPIRATIONTIME on ACTIONDATE',
                'post-expirator'
            ),
            'expirationdateFooterStyle' => 'font-style: italic;',
            'expirationdateDisplayFooter' => '0',
            'expirationdateDebug' => '0',
            'expirationdateDefaultDate' => 'null',
            'expirationdateTimeFormatForDatePicker' => 'inherited',
        ];

        foreach ($defaultValues as $optionName => $defaultValue) {
            if (get_option($optionName) === false) {
                update_option($optionName, $defaultValue);
            }
        }
    }

    /**
     * @param bool $default
     *
     * @return bool
     */
    public function getSettingPreserveData($default = true)
    {
        return (bool) $this->options->getOption('expirationdatePreserveData', $default);
    }

    public function setSettingPreserveData(bool $value): void
    {
        $this->options->updateOption('expirationdatePreserveData', $value);
    }

    /**
     * @param bool $default
     * @return bool
     */
    public function getDebugIsEnabled($default = false)
    {
        if ($this->isDebugForced()) {
            return true;
        }

        if (! isset($this->cache['debugIsEnabled'])) {
            $this->cache['debugIsEnabled'] = (bool) $this->options->getOption('expirationdateDebug', $default);
        }

        return (bool) $this->cache['debugIsEnabled'];
    }

    /** @since 4.13.1 */
    public function isDebugForced(): bool
    {
        return defined('PUBLISHPRESS_FUTURE_FORCE_DEBUG') && (bool) constant('PUBLISHPRESS_FUTURE_FORCE_DEBUG');
    }

    public function getSendEmailNotification()
    {
        return (bool) $this->options->getOption('expirationdateEmailNotification', POSTEXPIRATOR_EMAILNOTIFICATION);
    }

    public function getSendEmailNotificationToAdmins()
    {
        return (bool) $this->options->getOption(
            'expirationdateEmailNotificationAdmins',
            POSTEXPIRATOR_EMAILNOTIFICATIONADMINS
        );
    }

    public function getEmailNotificationAddressesList()
    {
        $emailsList = $this->options->getOption(
            'expirationdateEmailNotificationList',
            ''
        );

        $emailsList = explode(',', $emailsList);

        foreach ($emailsList as &$emailAddress) {
            $emailAddress = filter_var(trim($emailAddress), FILTER_SANITIZE_EMAIL);
        }

        return (array) $emailsList;
    }

    public function getPostTypeDefaults($postType)
    {
        if (isset($this->cache['postTypeDefaults']) && isset($this->cache['postTypeDefaults'][$postType])) {
            return $this->cache['postTypeDefaults'][$postType];
        }

        $defaults = [
            'expireType' => null,
            'autoEnable' => null,
            'taxonomy' => null,
            'activeMetaBox' => null,
            'emailnotification' => null,
            'default-expire-type' => null,
            'default-custom-date' => null,
            'terms' => [],
            'newStatus' => null,
        ];

        $defaults = array_merge(
            $defaults,
            $this->getStoredPostTypeDefaults($postType)
        );

        if (empty($defaults['expireType'])) {
            $defaults['expireType'] = ExpirationActionsAbstract::CHANGE_POST_STATUS;
        }

        if ($defaults['expireType'] === ExpirationActionsAbstract::CHANGE_POST_STATUS) {
            if (empty($defaults['newStatus'])) {
                $defaults['newStatus'] = 'draft';
            }
        }

        if ($defaults['expireType'] === ExpirationActionsAbstract::POST_STATUS_TO_DRAFT) {
            $defaults['expireType'] = ExpirationActionsAbstract::CHANGE_POST_STATUS;
            $defaults['newStatus'] = 'draft';
        }

        if ($defaults['expireType'] === ExpirationActionsAbstract::POST_STATUS_TO_PRIVATE) {
            $defaults['expireType'] = ExpirationActionsAbstract::CHANGE_POST_STATUS;
            $defaults['newStatus'] = 'private';
        }

        if ($defaults['expireType'] === ExpirationActionsAbstract::POST_STATUS_TO_TRASH) {
            $defaults['expireType'] = ExpirationActionsAbstract::CHANGE_POST_STATUS;
            $defaults['newStatus'] = 'trash';
        }

        if ($defaults['default-expire-type'] === 'null' || empty($defaults['default-expire-type'])) {
            $defaults['default-expire-type'] = 'inherit';
        }

        if (empty($defaults['taxonomy'])) {
            // Get the first taxonomy of the post as the default value.
            $taxonomies = get_object_taxonomies($postType, 'object');

            if (! empty($taxonomies)) {
                $defaults['taxonomy'] = array_keys($taxonomies)[0];
            }
        }

        // Enable by default for post and page.
        if (is_null($defaults['activeMetaBox'])) {
            $defaults['activeMetaBox'] = in_array($postType, ['post', 'page'], true) ? '1' : '0';
        }

        if (! isset($this->cache['postTypeDefaults'])) {
            $this->cache['postTypeDefaults'] = [];
        }

        $defaults = $this->hooks->applyFilters(HooksAbstract::FILTER_SETTINGS_POST_TYPE_DEFAULTS, $defaults, $postType);

        $this->cache['postTypeDefaults'][$postType] = $defaults;

        return $this->cache['postTypeDefaults'][$postType];
    }

    /** @since 4.13.1 */
    public function getStoredPostTypeDefaults(string $postType): array
    {
        return (array) $this->options->getOption('expirationdateDefaults' . ucfirst($postType), []);
    }

    public function setPostTypeDefaults(string $postType, array $defaults): void
    {
        $this->options->updateOption('expirationdateDefaults' . ucfirst($postType), $defaults);

        $this->hooks->doAction(HooksAbstract::ACTION_SETTINGS_SET_POST_TYPE_DEFAULTS, $defaults, $postType);
    }

    /**
     * @return mixed
     * @deprecated Use getDefaultDateCustom() instead
     */
    public function getDefaultDate()
    {
        return 'custom';
    }

    /**
     * @return mixed
     * @deprecated Use getGeneralDateTimeOffset() instead
     */
    public function getDefaultDateCustom()
    {
        return $this->getGeneralDateTimeOffset();
    }

    public function getGeneralDateTimeOffset()
    {
        $defaultDateOffsetOption = $this->options->getOption('expirationdateDefaultDateCustom');

        $defaultDateOffsetOption = html_entity_decode($defaultDateOffsetOption, ENT_QUOTES);
        $defaultDateOffsetOption = preg_replace('/["\'`]/', '', $defaultDateOffsetOption);
        $defaultDateOffsetOption = trim($defaultDateOffsetOption);

        if (empty($defaultDateOffsetOption)) {
            $defaultDateOffsetOption = self::DEFAULT_CUSTOM_DATE_OFFSET;
        }

        return $defaultDateOffsetOption;
    }

    public function setGeneralDateTimeOffset(string $value): void
    {
        $value = sanitize_text_field($value);
        $value = html_entity_decode($value, ENT_QUOTES);
        $value = preg_replace('/["\'`]/', '', $value);

        $this->options->updateOption('expirationdateDefaultDate', 'custom');
        $this->options->updateOption('expirationdateDefaultDateCustom', $value);
    }

    public function getColumnStyle()
    {
        return $this->options->getOption('expirationdateColumnStyle', 'verbose');
    }

    public function setColumnStyle(string $value): void
    {
        $this->options->updateOption('expirationdateColumnStyle', $value);
    }

    public function getTimeFormatForDatePicker()
    {
        return $this->options->getOption('expirationdateTimeFormatForDatePicker', 'inherited');
    }

    public function setTimeFormatForDatePicker(string $value): void
    {
        $this->options->updateOption('expirationdateTimeFormatForDatePicker', $value);
    }

    public function getHideCalendarByDefault()
    {
        return (bool) $this->options->getOption('expirationdateHideCalendarByDefault', false);
    }

    public function setHideCalendarByDefault(bool $value): void
    {
        $this->options->updateOption('expirationdateHideCalendarByDefault', $value);
    }

    public function getStepScheduleCompressedArgsStatus(): bool
    {
        // We don't use this feature anymore. But we keep the option for backwards compatibility on existing data.
        return false;
    }

    public function getScheduledWorkflowStepsCleanupStatus(): bool
    {
        return (bool) $this->options->getOption(self::OPTION_SCHEDULED_STEP_CLEANUP_STATUS, true);
    }

    public function getScheduledWorkflowStepsCleanupRetention(): int
    {
        return (int) $this->options->getOption(self::OPTION_FINISHED_SCHEDULED_STEP_RETENTION, 30);
    }

    public function getExperimentalFeaturesStatus(): bool
    {
        $value = (bool) $this->options->getOption(self::OPTION_EXPERIMENTAL_ENABLED, false);
        return $value && PUBLISHPRESS_FUTURE_WORKFLOW_EXPERIMENTAL;
    }

    public function setExperimentalFeaturesStatus(bool $value): void
    {
        $value = $value && PUBLISHPRESS_FUTURE_WORKFLOW_EXPERIMENTAL;
        $this->options->updateOption(self::OPTION_EXPERIMENTAL_ENABLED, $value);
    }

    /**
     * @since 4.13.0
     */
    public function getAiWorkflowApiKey(): string
    {
        $value = $this->options->getOption(self::OPTION_AI_WORKFLOW_API_KEY, '');

        return is_string($value) ? $value : '';
    }

    /**
     * Empty string deletes the option so the secret is not left in the database.
     *
     * @since 4.13.0
     */
    public function setAiWorkflowApiKey(string $value): void
    {
        if ($value === '') {
            $this->options->deleteOption(self::OPTION_AI_WORKFLOW_API_KEY);

            return;
        }

        $this->options->updateOption(self::OPTION_AI_WORKFLOW_API_KEY, $value, false);
    }

    /**
     * @since 4.13.0
     */
    public function getAiWorkflowApiKeyConfigured(): bool
    {
        return $this->getAiWorkflowApiKey() !== '';
    }

    /** @since 4.14.0 */
    public function getAiWorkflowMaxPromptKb(): int
    {
        $value = $this->options->getOption(self::OPTION_AI_WORKFLOW_MAX_PROMPT_KB, 48);
        if (! is_numeric($value) || ! is_finite((float) $value)) {
            return 48;
        }
        return max(32, min(512, (int) $value));
    }

    /** @since 4.14.0 */
    public function setAiWorkflowMaxPromptKb(mixed $value): void
    {
        $value = is_numeric($value) && is_finite((float) $value) ? max(32, min(512, (int) $value)) : 48;
        $this->options->updateOption(self::OPTION_AI_WORKFLOW_MAX_PROMPT_KB, $value);
    }

    /** @since 4.13.0 */
    public function getAiWorkflowModel(): string
    {
        $value = $this->options->getOption(self::OPTION_AI_WORKFLOW_MODEL, self::DEFAULT_AI_WORKFLOW_MODEL);

        if (! is_string($value) || $value === '') {
            return self::DEFAULT_AI_WORKFLOW_MODEL;
        }

        return $value;
    }

    /**
     * @since 4.13.0
     */
    public function setAiWorkflowModel(string $value): void
    {
        $this->options->updateOption(self::OPTION_AI_WORKFLOW_MODEL, $value);
    }

    /** @since 4.13.0 */
    public function getAiWorkflowProvider(): string
    {
        $value = $this->options->getOption(self::OPTION_AI_WORKFLOW_PROVIDER, '');
        return is_string($value) ? $value : '';
    }

    /** @since 4.13.0 */
    public function setAiWorkflowProvider(string $value): void
    {
        $this->options->updateOption(self::OPTION_AI_WORKFLOW_PROVIDER, $value);
    }

    /**
     * Display names saved with the default model, used only while provider and model still match.
     *
     * @return array{label: string, providerLabel: string}
     * @since 4.13.0
     */
    public function getAiWorkflowModelMeta(): array
    {
        $value = $this->options->getOption(self::OPTION_AI_WORKFLOW_MODEL_META, []);
        if (
            is_array($value) && ($value['provider'] ?? null) === $this->getAiWorkflowProvider()
            && ($value['model'] ?? null) === $this->getAiWorkflowModel()
        ) {
            return ['label' => is_string($value['label'] ?? null) ? $value['label'] : '',
                'providerLabel' => is_string($value['providerLabel'] ?? null) ? $value['providerLabel'] : ''];
        }
        return ['label' => '', 'providerLabel' => ''];
    }

    /**
     * @param array{provider: string, model: string, label: string, providerLabel: string} $meta
     * @since 4.13.0
     */
    public function setAiWorkflowModelMeta(array $meta): void
    {
        $this->options->updateOption(self::OPTION_AI_WORKFLOW_MODEL_META, $meta);
    }

    /**
     * Models, besides the default, that editors may pick in the workflow chat.
     *
     * @return list<array{provider: string, model: string, label: string, providerLabel: string}>
     * @since 4.13.0
     */
    public function getAiWorkflowAllowedModels(): array
    {
        $value = $this->options->getOption(self::OPTION_AI_WORKFLOW_ALLOWED_MODELS, []);
        $models = [];
        foreach (is_array($value) ? $value : [] as $item) {
            if (
                is_array($item) && is_string($item['provider'] ?? null) && is_string($item['model'] ?? null)
                && $item['model'] !== ''
            ) {
                $models[] = ['provider' => $item['provider'], 'model' => $item['model'],
                    'label' => is_string($item['label'] ?? null) ? $item['label'] : $item['model'],
                    'providerLabel' => is_string($item['providerLabel'] ?? null) ? $item['providerLabel'] : ''];
            }
        }
        return $models;
    }

    /**
     * @param list<array{provider: string, model: string, label: string, providerLabel?: string}> $models
     * @since 4.13.0
     */
    public function setAiWorkflowAllowedModels(array $models): void
    {
        $this->options->updateOption(self::OPTION_AI_WORKFLOW_ALLOWED_MODELS, array_values($models));
    }

    /**
     * @since 4.13.0
     */
    public function getAiWorkflowBaseUrl(): string
    {
        $value = $this->options->getOption(self::OPTION_AI_WORKFLOW_BASE_URL, self::DEFAULT_AI_WORKFLOW_BASE_URL);

        if (! is_string($value) || $value === '') {
            return self::DEFAULT_AI_WORKFLOW_BASE_URL;
        }

        return $value;
    }

    /**
     * @since 4.13.0
     */
    public function setAiWorkflowBaseUrl(string $value): void
    {
        $this->options->updateOption(self::OPTION_AI_WORKFLOW_BASE_URL, $value);
    }

    public function setStepScheduleCompressedArgsStatus(bool $value): void
    {
        $this->options->updateOption(self::OPTION_STEP_SCHEDULE_COMPRESSED_ARGS, $value);
    }

    public function setScheduledWorkflowStepsCleanupStatus(bool $value): void
    {
        $this->options->updateOption(self::OPTION_SCHEDULED_STEP_CLEANUP_STATUS, (int) $value);
    }

    public function setScheduledWorkflowStepsCleanupRetention(int $value): void
    {
        $this->options->updateOption(self::OPTION_FINISHED_SCHEDULED_STEP_RETENTION, $value);
    }

    public function getMetaboxTitle(): ?string
    {
        $option = $this->options->getOption(self::OPTION_METABOX_TITLE, null);
        return empty($option) ? null : $option;
    }

    public function getMetaboxCheckboxLabel(): ?string
    {
        $option = $this->options->getOption(self::OPTION_METABOX_CHECKBOX_LABEL, null);
        return empty($option) ? null : $option;
    }

    public function setMetaboxTitle(string $value): void
    {
        $this->options->updateOption(self::OPTION_METABOX_TITLE, $value);
    }

    public function setMetaboxCheckboxLabel(string $value): void
    {
        $this->options->updateOption(self::OPTION_METABOX_CHECKBOX_LABEL, $value);
    }

    public function setSendEmailNotification(bool $value): void
    {
        $this->options->updateOption('expirationdateEmailNotification', $value);
    }

    public function setSendEmailNotificationToAdmins(bool $value): void
    {
        $this->options->updateOption('expirationdateEmailNotificationAdmins', $value);
    }

    public function setEmailNotificationAddressesList(array $value): void
    {
        $this->options->updateOption('expirationdateEmailNotificationList', implode(',', $value));
    }

    public function getDefaultDateFormat(): string
    {
        return $this->options->getOption('expirationdateDefaultDateFormat', POSTEXPIRATOR_DATEFORMAT);
    }

    public function setDefaultDateFormat(string $value): void
    {
        $this->options->updateOption('expirationdateDefaultDateFormat', $value);
    }

    public function getDefaultTimeFormat(): string
    {
        return $this->options->getOption('expirationdateDefaultTimeFormat', POSTEXPIRATOR_TIMEFORMAT);
    }

    public function setDefaultTimeFormat(string $value): void
    {
        $this->options->updateOption('expirationdateDefaultTimeFormat', $value);
    }

    public function getShowInPostFooter(): bool
    {
        return (bool) $this->options->getOption('expirationdateDisplayFooter', POSTEXPIRATOR_FOOTERDISPLAY);
    }

    public function setShowInPostFooter(bool $value): void
    {
        $this->options->updateOption('expirationdateDisplayFooter', $value);
    }

    public function getFooterContents(): string
    {
        return $this->options->getOption('expirationdateFooterContents', POSTEXPIRATOR_FOOTERCONTENTS);
    }

    public function setFooterContents(string $value): void
    {
        $this->options->updateOption('expirationdateFooterContents', $value);
    }

    public function getFooterStyle(): string
    {
        return $this->options->getOption('expirationdateFooterStyle', POSTEXPIRATOR_FOOTERSTYLE);
    }

    public function setFooterStyle(string $value): void
    {
        $this->options->updateOption('expirationdateFooterStyle', $value);
    }

    public function getAllowUserRoles(): array
    {
        $userRoles = wp_roles()->get_names();

        $allowedUserRoles = [];

        $pluginFacade = PostExpirator_Facade::getInstance();

        foreach ($userRoles as $userRoleName => $userRoleLabel) {
            if ($pluginFacade->user_role_can_expire_posts($userRoleName)) {
                $allowedUserRoles[] = $userRoleName;
            }
        }

        return $allowedUserRoles;
    }

    public function setAllowUserRoles(array $value): void
    {
        $userRoles = array_keys(wp_roles()->get_names());
        $capability = CapabilitiesAbstract::EXPIRE_POST;

        foreach ($userRoles as $roleName) {
            $role = get_role($roleName);

            if (! is_a($role, WP_Role::class)) {
                continue;
            }

            // TODO: only allow roles that can edit posts. Filter in the form as well, adding a description.
            if ($roleName === 'administrator' || in_array($roleName, $value, true)) {
                $role->add_cap($capability);
                continue;
            }

            $role->remove_cap($capability);
        }
    }

    public function getShortcodeWrapper(): string
    {
        return $this->options->getOption('shortcodeWrapper', '');
    }

    /**
     * Restrict shortcode wrapper to safe container elements.
     *
     * @since 4.10.6
     */
    public function sanitizeShortcodeWrapper(string $value): string
    {
        $value = strtolower(trim($value));

        if ($value === '') {
            return '';
        }

        if (in_array($value, ['p', 'div', 'span'], true)) {
            return $value;
        }

        return 'div';
    }

    public function setShortcodeWrapper(string $value): void
    {
        $this->options->updateOption(
            'shortcodeWrapper',
            $this->sanitizeShortcodeWrapper(sanitize_text_field($value))
        );
    }

    public function getShortcodeWrapperClass(): string
    {
        return $this->options->getOption('shortcodeWrapperClass', '');
    }

    public function setShortcodeWrapperClass(string $value): void
    {
        $this->options->updateOption('shortcodeWrapperClass', sanitize_text_field($value));
    }

    public function getGeneralSettings(): array
    {
        $settings = [
            'defaultDateTimeOffset' => $this->getGeneralDateTimeOffset(),
            'hideCalendarByDefault' => $this->getHideCalendarByDefault(),
            'allowUserRoles' => $this->getAllowUserRoles(),
        ];

        $settings = $this->hooks->applyFilters(HooksAbstract::FILTER_SETTINGS_GENERAL, $settings);

        return $settings;
    }

    public function setGeneralSettings(array $settings): void
    {
        $this->writeSettingsGroup('general', $settings, false);
    }

    public function getNotificationsSettings(): array
    {
        $settings = [
            'enableEmailNotification' => $this->getSendEmailNotification(),
            'enableEmailNotificationToAdmins' => $this->getSendEmailNotificationToAdmins(),
            'emailNotificationAddressesList' => $this->getEmailNotificationAddressesList(),
            'pastDueActionsNotification' => $this->getPastDueActionsNotificationStatus(),
            'pastDueActionsNotificationList' => $this->getPastDueActionsNotificationAddressesList(),
        ];

        $settings = $this->hooks->applyFilters(HooksAbstract::FILTER_SETTINGS_NOTIFICATIONS, $settings);

        return $settings;
    }

    public function setNotificationsSettings(array $settings): void
    {
        $this->writeSettingsGroup('notifications', $settings, false);
    }

    public function getDisplaySettings(): array
    {
        $settings = [
            'defaultDateFormat' => $this->getDefaultDateFormat(),
            'defaultTimeFormat' => $this->getDefaultTimeFormat(),
            'showInPostFooter' => $this->getShowInPostFooter(),
            'footerContents' => $this->getFooterContents(),
            'footerStyle' => $this->getFooterStyle(),
            'shortcodeWrapper' => $this->getShortcodeWrapper(),
            'shortcodeWrapperClass' => $this->getShortcodeWrapperClass(),
        ];

        $settings = $this->hooks->applyFilters(HooksAbstract::FILTER_SETTINGS_DISPLAY, $settings);

        return $settings;
    }

    public function getAdminSettings(): array
    {
        $settings = [
            'metaboxTitle' => $this->getMetaboxTitle(),
            'metaboxCheckboxLabel' => $this->getMetaboxCheckboxLabel(),
            'columnStyle' => $this->getColumnStyle(),
            'timeFormatForDatePicker' => $this->getTimeFormatForDatePicker(),
        ];

        $settings = $this->hooks->applyFilters(HooksAbstract::FILTER_SETTINGS_ADMIN, $settings);

        return $settings;
    }

    public function setDisplaySettings(array $settings): void
    {
        $this->writeSettingsGroup('display', $settings, false);
    }

    public function setAdminSettings(array $settings): void
    {
        $this->writeSettingsGroup('admin', $settings, false);
    }

    public function getAdvancedSettings(): array
    {
        // AI workflow URL, model, and API key are not included.
        // MCP SettingsService exposes this array to API clients.
        $settings = [
            'stepScheduleCompressedArgs' => $this->getStepScheduleCompressedArgsStatus(),
            'debugEnabled' => $this->getDebugIsEnabled(),
            'scheduledWorkflowStepsCleanup' => $this->getScheduledWorkflowStepsCleanupStatus(),
            'scheduledWorkflowStepsCleanupRetention' => $this->getScheduledWorkflowStepsCleanupRetention(),
            'experimentalFeatures' => $this->getExperimentalFeaturesStatus(),
            'preserveDataDeactivating' => $this->getSettingPreserveData(),
        ];

        $settings = $this->hooks->applyFilters(HooksAbstract::FILTER_SETTINGS_ADVANCED, $settings);

        return $settings;
    }

    public function setAdvancedSettings(array $settings): void
    {
        $this->writeSettingsGroup('advanced', $settings, false);
    }

    /** @since 4.13.1 */
    public function patchSettingsGroup(string $group, array $settings): void
    {
        $this->writeSettingsGroup($group, $settings, true);
    }

    /** @since 4.13.1 */
    private function writeSettingsGroup(string $group, array $settings, bool $partial): void
    {
        [$hook, $fields] = match ($group) {
            'general' => [HooksAbstract::ACTION_SETTINGS_SET_GENERAL, [
                'defaultDateTimeOffset' => ['setGeneralDateTimeOffset', ''],
                'hideCalendarByDefault' => ['setHideCalendarByDefault', false],
                'allowUserRoles' => ['setAllowUserRoles', []],
            ]],
            'notifications' => [HooksAbstract::ACTION_SETTINGS_SET_NOTIFICATIONS, [
                'enableEmailNotification' => ['setSendEmailNotification', false],
                'enableEmailNotificationToAdmins' => ['setSendEmailNotificationToAdmins', false],
                'emailNotificationAddressesList' => ['setEmailNotificationAddressesList', []],
            ]],
            'display' => [HooksAbstract::ACTION_SETTINGS_SET_DISPLAY, [
                'defaultDateFormat' => ['setDefaultDateFormat', ''],
                'defaultTimeFormat' => ['setDefaultTimeFormat', ''],
                'showInPostFooter' => ['setShowInPostFooter', false],
                'footerContents' => ['setFooterContents', ''],
                'footerStyle' => ['setFooterStyle', ''],
                'shortcodeWrapper' => ['setShortcodeWrapper', ''],
                'shortcodeWrapperClass' => ['setShortcodeWrapperClass', ''],
            ]],
            'admin' => [HooksAbstract::ACTION_SETTINGS_SET_ADMIN, [
                'metaboxTitle' => ['setMetaboxTitle', ''],
                'metaboxCheckboxLabel' => ['setMetaboxCheckboxLabel', ''],
                'columnStyle' => ['setColumnStyle', ''],
                'timeFormatForDatePicker' => ['setTimeFormatForDatePicker', ''],
            ]],
            'advanced' => [HooksAbstract::ACTION_SETTINGS_SET_ADVANCED, [
                'stepScheduleCompressedArgs' => ['setStepScheduleCompressedArgsStatus', false],
                'scheduledWorkflowStepsCleanup' => ['setScheduledWorkflowStepsCleanupStatus', true],
                'scheduledWorkflowStepsCleanupRetention' => ['setScheduledWorkflowStepsCleanupRetention', 30],
                'experimentalFeatures' => ['setExperimentalFeaturesStatus', false],
                'preserveDataDeactivating' => ['setPreserveData', false],
            ]],
            default => throw new \InvalidArgumentException('Unknown settings group.'),
        };

        foreach ($fields as $field => [$setter, $default]) {
            if (!$partial || isset($settings[$field])) {
                $this->{$setter}($settings[$field] ?? $default);
            }
        }
        $this->hooks->doAction($hook, $settings);
    }

    public function getPastDueActionsNotificationStatus(): bool
    {
        return (bool) $this->options->getOption('pastDueActionsNotification', true);
    }

    public function setPastDueActionsNotificationStatus(bool $value): void
    {
        $this->options->updateOption('pastDueActionsNotification', (int) $value);
    }

    public function setPastDueActionsNotificationAddressesList(array $value): void
    {
        $value = array_filter($value, 'is_email');

        $this->options->updateOption('pastDueActionsNotificationList', implode(',', $value));
    }

    public function getPastDueActionsNotificationAddressesList(): array
    {
        return explode(',', $this->options->getOption('pastDueActionsNotificationList', ''));
    }

    public function getSettingsDefaultTab()
    {

        $defaultTab = $this->hooks->applyFilters(SettingsHooksAbstract::FILTER_SETTINGS_DEFAULT_TAB, self::SETTINGS_DEFAULT_TAB);

        return $defaultTab;
    }

    /**
     * @since 4.7.0
     *
     * @return int
     */
    public function getPreserveData(): int
    {
        return (int) $this->options->getOption('expirationdatePreserveData', 0);
    }

    /**
     * @since 4.7.0
     *
     * @param int $value
     */
    public function setPreserveData(int $value): void
    {
        $this->options->updateOption('expirationdatePreserveData', $value);
    }
}
