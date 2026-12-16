<?php

/**
 * Copyright (c) 2025, Ramble Ventures
 */

namespace PublishPress\Future\Modules\Settings\Controllers;

use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiModelCatalog;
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
        LoggerInterface $logger,
        private readonly WordPressAiModelCatalog $aiModels = new WordPressAiModelCatalog()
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
     * Saves the model used with the native WordPress AI connection.
     *
     * @since 4.13.0
     */
    private function saveAiWorkflowSettings(): void
    {
        // The caller verifies the advanced settings nonce before saving.
        // phpcs:disable WordPress.Security.NonceVerification.Missing
        if (isset($_POST['future-ai-workflow-max-prompt-kb']) && is_scalar($_POST['future-ai-workflow-max-prompt-kb'])) {
            $this->settings->setAiWorkflowMaxPromptKb(sanitize_text_field(wp_unslash($_POST['future-ai-workflow-max-prompt-kb'])));
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        // Model discovery may query every connected provider, so one save looks the catalog up at most once.
        $models = null;
        $catalog = function () use (&$models): array {
            return $models ??= $this->aiModels->getModels();
        };
        $this->saveAiWorkflowModel($catalog);
        $this->saveAiWorkflowAllowedModels($catalog);
    }


    /**
     * @since 4.13.0
     */
    private function saveAiWorkflowModel(\Closure $catalog): void
    {
        // Nonce is checked in processFormSubmission(); findSelection() validates the exact catalog value.
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $selection = isset($_POST['future-ai-workflow-model']) && is_string($_POST['future-ai-workflow-model'])
            ? (string) wp_unslash($_POST['future-ai-workflow-model']) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if ($selection === '') {
            return;
        }
        $models = $catalog();
        $model = $this->aiModels->findSelection($selection, $models);
        if ($model === null) {
            return;
        }
        $this->settings->setAiWorkflowModel($model['model']);
        $this->settings->setAiWorkflowProvider($model['provider']);
        $details = $this->aiModels->findSelections([$selection], $models)[0] ?? null;
        if ($details !== null) {
            $this->settings->setAiWorkflowModelMeta($details);
        }
    }

    /**
     * Saves which models editors may choose in the workflow chat.
     *
     * @since 4.13.0
     */
    private function saveAiWorkflowAllowedModels(\Closure $catalog): void
    {
        // Nonce is checked in processFormSubmission(); every value is validated against the catalog.
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        // The marker is only sent once the model list loaded, so a failed load never wipes the saved list.
        if (! isset($_POST['future-ai-workflow-allowed-models-loaded'])) {
            return;
        }
        $list = static fn(string $field): array => isset($_POST[$field]) && is_array($_POST[$field])
            ? array_values(array_filter(wp_unslash($_POST[$field]), 'is_string')) : [];
        $values = $list('future-ai-workflow-allowed-models');
        // Providers the browser listed, and providers whose models it could not load and so did not show.
        $shown = isset($_POST['future-ai-workflow-allowed-models-providers'])
            ? $list('future-ai-workflow-allowed-models-providers') : null;
        $hidden = $list('future-ai-workflow-allowed-models-failed');
        // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $this->settings->setAiWorkflowAllowedModels(
            $this->mergeAllowedModels($catalog(), $values, $shown, $hidden)
        );
    }

    /**
     * New choices must exist in the catalog now. Saved choices of a provider that could not be checked, in the
     * browser or during this save, are kept: a model list that failed to load cannot express a removal. A saved
     * model of a provider the browser listed but this save cannot reach is kept only while it is still checked.
     *
     * @param array<string, mixed> $catalog A getModels() result.
     * @param list<string> $values Submitted selection values.
     * @param list<string>|null $shown Providers the browser listed; null for a form that does not say.
     * @param list<string> $hidden Providers the browser could not load.
     * @return list<array{provider: string, model: string, label: string, providerLabel: string}>
     * @since 4.13.0
     */
    private function mergeAllowedModels(array $catalog, array $values, ?array $shown, array $hidden): array
    {
        $unreachable = array_flip(array_filter((array) ($catalog['failedProviders'] ?? []), 'is_string'));
        $listed = $shown ?? array_column((array) ($catalog['providers'] ?? []), 'id');
        // Only models of providers the browser showed can have been chosen there.
        $allowed = array_values(array_filter(
            $values === [] ? [] : $this->aiModels->findSelections($values, $catalog),
            static fn(array $item): bool => in_array($item['provider'], $listed, true)
        ));
        $checked = array_flip($values);
        $hiddenStill = [];
        foreach ($this->settings->getAiWorkflowAllowedModels() as $item) {
            $provider = $item['provider'];
            $value = WordPressAiModelCatalog::selectionValue($provider, $item['model']);
            if (isset($unreachable[$provider])) {
                if (! in_array($provider, $listed, true) || isset($checked[$value])) {
                    $allowed[] = $item;
                }
            } elseif (in_array($provider, $hidden, true) && ! in_array($provider, $listed, true)) {
                $hiddenStill[] = $value;
            }
        }
        if ($hiddenStill !== []) {
            // The provider answers now, so its saved models are kept only if they still exist.
            array_push($allowed, ...$this->aiModels->findSelections($hiddenStill, $catalog));
        }
        $unique = [];
        foreach ($allowed as $item) {
            $unique[$item['provider'] . "\n" . $item['model']] ??= $item;
        }
        return array_values($unique);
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
