<?php

/**
 * Copyright (c) 2025, Ramble Ventures
 */

namespace PublishPress\Future\Modules\Settings\Controllers;

use PublishPress\Future\Core\HookableInterface;
use PublishPress\Future\Core\HooksAbstract as CoreAbstractHooks;
use PublishPress\Future\Core\Plugin;
use PublishPress\Future\Framework\InitializableInterface;
use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Settings\HooksAbstract as SettingsHooksAbstract;
use PublishPress\Future\Modules\Settings\SettingsFacade;
use Throwable;

\defined('ABSPATH') || exit;

class Controller implements InitializableInterface
{
    /**
     * @var HookableInterface
     */
    private $hooks;

    /**
     * @var SettingsFacade
     */
    private $settings;

    /**
     * @var array $defaultData
     */
    private $defaultData;

    /**
     * @var \Closure
     */
    private $settingsPostTypesModelFactory;

    /**
     * @var \Closure
     */
    private $taxonomiesModelFactory;

    /**
     * @var \PublishPress\Future\Modules\Expirator\Models\ExpirationActionsModel
     */
    private $actionsModel;

    /**
     * @var \Closure
     */
    private $migrationsFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param HookableInterface $hooks
     * @param SettingsFacade $settings
     * @param \Closure $settingsPostTypesModelFactory
     * @param \Closure $taxonomiesModelFactory
     * @param $actionsModel
     * @param \Closure $migrationsFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        HookableInterface $hooks,
        $settings,
        $settingsPostTypesModelFactory,
        $taxonomiesModelFactory,
        $actionsModel,
        $migrationsFactory,
        LoggerInterface $logger
    ) {
        $this->hooks = $hooks;
        $this->settings = $settings;
        $this->settingsPostTypesModelFactory = $settingsPostTypesModelFactory;
        $this->taxonomiesModelFactory = $taxonomiesModelFactory;
        $this->actionsModel = $actionsModel;
        $this->migrationsFactory = $migrationsFactory;
        $this->logger = $logger;
    }

    public function initialize()
    {
        $this->hooks->addFilter(
            SettingsHooksAbstract::FILTER_DEBUG_ENABLED,
            [$this, 'onFilterDebugEnabled']
        );
        $this->hooks->addAction(
            CoreAbstractHooks::ACTION_ADMIN_ENQUEUE_SCRIPTS,
            [$this, 'onAdminEnqueueScript'],
            15
        );
        $this->hooks->addAction(
            CoreAbstractHooks::ACTION_ADMIN_INIT,
            [$this, 'processFormSubmission']
        );
        $this->hooks->addAction(
            CoreAbstractHooks::ACTION_INIT,
            [$this, 'initMigrations'],
            20
        );
    }

    public function onActionActivatePlugin()
    {
        $this->settings->setDefaultSettings();
    }

    public function onActionDeactivatePlugin()
    {
        if ($this->settings->getSettingPreserveData()) {
            return;
        }

        $this->hooks->doAction(SettingsHooksAbstract::ACTION_DELETE_ALL_SETTINGS);

        $this->settings->deleteAllSettings();
    }

    public function onFilterDebugEnabled($enabled = false)
    {
        return $this->settings->getDebugIsEnabled($enabled);
    }

    public function onAdminEnqueueScript($screenId)
    {
        try {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only comparing admin page slug; no form action.
            if (! isset($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== 'publishpress-future-settings') {
                return;
            }

            wp_enqueue_style(
                'pe-footer',
                Plugin::getAssetUrl('css/footer.css'),
                false,
                PUBLISHPRESS_FUTURE_VERSION
            );
            wp_enqueue_style(
                'pe-settings',
                Plugin::getAssetUrl('css/settings.css'),
                ['pe-footer'],
                PUBLISHPRESS_FUTURE_VERSION
            );
            wp_enqueue_style(
                'pe-jquery-ui',
                Plugin::getAssetUrl('css/lib/jquery-ui/jquery-ui.min.css'),
                ['pe-settings'],
                PUBLISHPRESS_FUTURE_VERSION
            );
            wp_enqueue_style(
                'pp-wordpress-banners-style',
                Plugin::getAssetUrl('vendor/wordpress-banners/css/style.css'),
                false,
                PUBLISHPRESS_FUTURE_VERSION
            );

            $defaultTab = $this->settings->getSettingsDefaultTab();
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : '';

            if ($tab === 'viewdebug') {
                wp_enqueue_script(
                    'publishpress-future-settings-debug',
                    Plugin::getScriptUrl('settingsDebug'),
                    ['wp-element', 'wp-api-fetch'],
                    PUBLISHPRESS_FUTURE_VERSION,
                    true
                );

                wp_enqueue_script('wp-element');
                wp_enqueue_script('wp-api-fetch');

                $filterNonceAction = 'publishpress_future_debug_log_filter';
                $filterSubmitted = isset($_POST['_pp_future_debug_filter_nonce'])
                    && wp_verify_nonce(sanitize_key($_POST['_pp_future_debug_filter_nonce']), $filterNonceAction);

                $allowedLogCounts = [500, 700, 1000, 2500, 5000, 7500, 10000];
                if ($filterSubmitted) {
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    $postedLogCount = isset($_POST['log_count']) ? (int) $_POST['log_count'] : 500;
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    $postedGroupBy = isset($_POST['group_by_request']) ? (int) $_POST['group_by_request'] : 1;
                    $currentLogCount = in_array($postedLogCount, $allowedLogCounts, true) ? $postedLogCount : 500;
                    $groupByRequest = ($postedGroupBy === 0 || $postedGroupBy === 1) ? $postedGroupBy : 1;
                    // phpcs:ignore WordPress.Security.NonceVerification.Missing
                    $triggerActivatedOnly = isset($_POST['trigger_activated_only']) ? 1 : 0;
                } else {
                    $currentLogCount = 500;
                    $groupByRequest = 1;
                    $triggerActivatedOnly = 0;
                }

                wp_localize_script(
                    'publishpress-future-settings-debug',
                    'publishpressFutureSettingsDebug',
                    [
                        'nonce' => wp_create_nonce('wp_rest'),
                        'apiRoot' => rest_url('publishpress-future/v1/debug-log'),
                        'text' => [
                            'autoRefresh' => __('Auto-refresh', 'post-expirator'),
                            'refreshInterval' => __('Refresh interval:', 'post-expirator'),
                            'seconds' => __('seconds', 'post-expirator'),
                            'lastRefreshed' => __('Last refreshed:', 'post-expirator'),
                            'secondsAgo' => __('seconds ago', 'post-expirator'),
                            'refreshing' => __('Refreshing...', 'post-expirator'),
                            'refreshError' => __('Failed to refresh log data.', 'post-expirator'),
                            'emptyLog' => __('Debugging table is currently empty.', 'post-expirator'),
                            'noResults' => __('No results match the current filter.', 'post-expirator'),
                        ],
                        'initialState' => [
                            'log_count' => $currentLogCount,
                            'group_by_request' => $groupByRequest,
                            'trigger_activated_only' => $triggerActivatedOnly,
                        ],
                    ]
                );
            }

            if ((!$tab && $defaultTab === 'advanced') || ($tab === 'advanced')) {
                wp_enqueue_script(
                    'publishpress-future-settings-advanced-panel',
                    Plugin::getScriptUrl('settingsAdvanced'),
                    [
                        'wp-components',
                        'wp-url',
                        'wp-data',
                        'wp-element',
                        'wp-api-fetch',
                    ],
                    PUBLISHPRESS_FUTURE_VERSION,
                    true
                );

                wp_enqueue_script('wp-url');
                wp_enqueue_script('wp-element');
                wp_enqueue_script('wp-api-fetch');
                wp_enqueue_script('wp-data');

                wp_localize_script(
                    'publishpress-future-settings-advanced-panel',
                    'publishpressFutureSettingsAdvanced',
                    [
                        'text' => [
                            'scheduledStepsCleanup' => __('Scheduled Workflow Steps Cleanup', 'post-expirator'),
                            'scheduledStepsCleanupEnable' => __(
                                'Automatically remove scheduled workflow steps',
                                'post-expirator'
                            ),
                            'scheduledStepsCleanupEnableDesc' => __(
                                'Automatically remove scheduled workflow steps that have been marked as failed, completed, or cancelled.',
                                'post-expirator'
                            ),
                            'scheduledStepsCleanupDisable' => __(
                                'Retain all scheduled workflow steps',
                                'post-expirator'
                            ),
                            'scheduledStepsCleanupDisableDesc' => __(
                                'Retain all scheduled workflow steps indefinitely, including those marked as failed, completed, or cancelled. This may impact database performance over time.',
                                'post-expirator'
                            ),
                            'scheduledStepsCleanupRetention' => __('Retention', 'post-expirator'),
                            'scheduledStepsCleanupRetentionDesc' => __(
                                'The duration, in days, for which completed, failed, and canceled scheduled workflow steps will be preserved before automatic removal.',
                                'post-expirator'
                            ),
                            'days' => __('days', 'post-expirator'),
                        ],
                        'settings' => [
                            'scheduledStepsCleanupStatus' => $this->settings->getScheduledWorkflowStepsCleanupStatus(),
                            'scheduledStepsCleanupRetention' => $this->settings->getScheduledWorkflowStepsCleanupRetention(),
                        ],
                        'settingsTab' => $this->getCurrentTab(),
                    ]
                );
            }
        } catch (Throwable $th) {
            $this->logger->error('Error enqueuing scripts: ' . $th->getMessage());
        }
    }

    public function processFormSubmission()
    {
        if (isset($_POST['_postExpiratorMenuAdvanced_nonce']) && ! empty($_POST['_postExpiratorMenuAdvanced_nonce'])) {
            if (! current_user_can('manage_options')) {
                return;
            }

            if (
                ! wp_verify_nonce(
                    sanitize_key($_POST['_postExpiratorMenuAdvanced_nonce']),
                    'postexpirator_menu_advanced'
                )
            ) {
                wp_die(esc_html__('Form Validation Failure: Sorry, your nonce did not verify.', 'post-expirator'));
            }

            $experimentalFeaturesStatus = isset($_POST['future-experimental-features'])
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            ? (int) $_POST['future-experimental-features']
            : 0;
            $this->settings->setExperimentalFeaturesStatus($experimentalFeaturesStatus);

            $this->settings->setStepScheduleCompressedArgsStatus(false);

            $stepScheduleCleanupStatus = isset($_POST['future-step-schedule-cleanup'])
                ? (bool) $_POST['future-step-schedule-cleanup']
                : false;
            $this->settings->setScheduledWorkflowStepsCleanupStatus($stepScheduleCleanupStatus);

            $stepScheduleCleanupRetention = isset($_POST['future-step-schedule-cleanup-retention'])
                // phpcs:ignore WordPress.Security.NonceVerification.Missing
                ? (int) $_POST['future-step-schedule-cleanup-retention']
                : 30;

            if ($stepScheduleCleanupRetention < 1) {
                $stepScheduleCleanupRetention = 30;
            }

            $this->settings->setScheduledWorkflowStepsCleanupRetention($stepScheduleCleanupRetention);

            $preserveData = isset($_POST['expired-preserve-data-deactivating'])
                ? (int) $_POST['expired-preserve-data-deactivating']
                : 0;
            $this->settings->setPreserveData($preserveData);

            $this->saveAiWorkflowSettings();

            // Redirect to the same page with a success parameter
            $redirect_url = add_query_arg(
                'settings-updated',
                'true',
                admin_url('admin.php?page=publishpress-future-settings&tab=advanced')
            );
            wp_redirect($redirect_url);
            exit;
        }
    }

    /**
     * Saves the OpenAI-compatible workflow draft settings from the advanced form.
     *
     * @since 4.13.0
     */
    private function saveAiWorkflowSettings(): void
    {
        $this->saveAiWorkflowBaseUrl();
        $this->saveAiWorkflowModel();
        $this->saveAiWorkflowApiKey();
    }

    /**
     * @since 4.13.0
     */
    private function saveAiWorkflowBaseUrl(): void
    {
        // Nonce is checked in processFormSubmission(). esc_url_raw sanitizes the value below.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $raw = isset($_POST['future-ai-workflow-base-url']) ? (string) wp_unslash($_POST['future-ai-workflow-base-url']) : '';
        $url = rtrim(esc_url_raw(trim($raw)), '/');

        if ($url === '') {
            $this->settings->setAiWorkflowBaseUrl(SettingsFacade::DEFAULT_AI_WORKFLOW_BASE_URL);

            return;
        }

        if (! $this->isAllowedAiWorkflowBaseUrl($url)) {
            return;
        }

        $this->settings->setAiWorkflowBaseUrl($url);
    }

    /**
     * Accept only https URLs that have a host and no username or password.
     *
     * @since 4.13.0
     */
    private function isAllowedAiWorkflowBaseUrl(string $url): bool
    {
        $parts = wp_parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        if (($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        if (! isset($parts['host']) || $parts['host'] === '') {
            return false;
        }

        if (! empty($parts['user']) || ! empty($parts['pass'])) {
            return false;
        }

        return true;
    }

    /**
     * @since 4.13.0
     */
    private function saveAiWorkflowModel(): void
    {
        // Nonce is checked in processFormSubmission().
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $model = isset($_POST['future-ai-workflow-model']) ? sanitize_text_field(wp_unslash((string) $_POST['future-ai-workflow-model'])) : '';

        if ($model === '') {
            $model = SettingsFacade::DEFAULT_AI_WORKFLOW_MODEL;
        }

        if (strlen($model) > 100) {
            $model = substr($model, 0, 100);
        }

        $this->settings->setAiWorkflowModel($model);
    }

    /**
     * A blank key does not replace the saved key. The clear checkbox deletes it.
     *
     * @since 4.13.0
     */
    private function saveAiWorkflowApiKey(): void
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['future-ai-workflow-clear-key'])) {
            $this->settings->setAiWorkflowApiKey('');

            return;
        }

        // Nonce is checked in processFormSubmission(). Tags are stripped on the next line.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $key = isset($_POST['future-ai-workflow-api-key']) ? trim((string) wp_unslash($_POST['future-ai-workflow-api-key'])) : '';
        $key = trim(wp_strip_all_tags($key));

        if ($key === '') {
            return;
        }

        if (strlen($key) > 500) {
            $key = substr($key, 0, 500);
        }

        $this->settings->setAiWorkflowApiKey($key);
    }

    private function getCurrentTab()
    {
        $allowedTabs = [
            'diagnostics',
            'viewdebug',
            'advanced',
        ];

        $allowedTabs = $this->hooks->applyFilters(SettingsHooksAbstract::FILTER_ALLOWED_SETTINGS_TABS, $allowedTabs);
        $defaultTab = $this->settings->getSettingsDefaultTab();

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : $defaultTab;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = $this->settings::SETTINGS_DEFAULT_TAB;
        }

        return $tab;
    }

    public function initMigrations()
    {
        try {
            $factory = $this->migrationsFactory;
            $factory();
        } catch (Throwable $th) {
            $this->logger->error('Error initializing migrations: ' . $th->getMessage());
        }
    }
}
