<?php

use PublishPress\Future\Core\DI\Container as DIContainer;
use PublishPress\Future\Core\DI\ServicesAbstract;
use PublishPress\Future\Modules\Settings\HooksAbstract;
use PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiSetup;
use PublishPress\Future\Modules\Workflows\Rest\AiWorkflowModelsRest;
use PublishPress\Future\Modules\Workflows\Rest\RestApiV1;

defined('ABSPATH') || exit;

// phpcs:disable Generic.Files.LineLength.TooLong

// Get Option

$container = DIContainer::getInstance();
$hooks = $container->get(ServicesAbstract::HOOKS);
$settingsFacade = $container->get(ServicesAbstract::SETTINGS);

$preserveData = $settingsFacade->getSettingPreserveData();
$aiWorkflowModel = $settingsFacade->getAiWorkflowModel();
$aiWorkflowSetup = (new WordPressAiSetup())->getAction();

?>
<div class="pp-columns-wrapper<?php echo $showSideBar ? ' pp-enable-sidebar' : ''; ?>">
    <div class="pp-column-left">
        <form method="post" id="expirationdate_save_options">
            <?php
            wp_nonce_field('postexpirator_menu_advanced', '_postExpiratorMenuAdvanced_nonce'); ?>

            <h3><?php esc_html_e('Advanced Options', 'post-expirator'); ?></h3>
            <table class="form-table">

                <?php $hooks->doAction(HooksAbstract::ACTION_SETTINGS_TAB_ADVANCED_BEFORE); ?>

                <!-- Configure the Scheduled Workflow's Cron Cleanup Rules -->
                <tr id="scheduled-steps-cleanup-settings">
                    <!-- React component -->
                </tr>

                <!-- Enable experimental features -->
                <?php if (PUBLISHPRESS_FUTURE_WORKFLOW_EXPERIMENTAL) : ?>
                    <tr valign="top">
                        <th scope="row">
                            <?php esc_html_e('Experimental Features', 'post-expirator'); ?>
                        </th>
                        <td>
                            <div class="pp-settings-field-row">
                                <input type="checkbox" name="future-experimental-features"
                                        id="future-experimental-features"
                                        value="1"
                                        <?php echo $settingsFacade->getExperimentalFeaturesStatus() ? 'checked' : ''; ?> />
                                <label for="future-experimental-features"><?php
                                    esc_html_e('Enable experimental features', 'post-expirator'); ?></label>
                                <p class="description offset">
                                    <?php esc_html_e(
                                        'Enable experimental features that are still in development and may not be fully functional.',
                                        'post-expirator'
                                    ); ?>
                                </p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr valign="top">
                    <th scope="row">
                        <?php esc_html_e('Create workflows with AI', 'post-expirator'); ?>
                    </th>
                    <td>
                        <div class="pp-settings-field-row">
                            <a class="button" href="<?php echo esc_url($aiWorkflowSetup['url']); ?>">
                                <?php echo esc_html($aiWorkflowSetup['label']); ?>
                            </a>
                        </div>
                        <div class="pp-settings-field-row">
                            <label for="future-ai-workflow-model">
                                <?php esc_html_e('Model', 'post-expirator'); ?>
                            </label>
                            <br />
                            <div id="future-ai-workflow-model-picker"
                                data-model="<?php echo esc_attr($aiWorkflowModel); ?>"
                                data-provider="<?php echo esc_attr($settingsFacade->getAiWorkflowProvider()); ?>"
                                data-url="<?php echo esc_url(rest_url(RestApiV1::BASE_PATH . AiWorkflowModelsRest::ROUTE)); ?>"
                                data-nonce="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>">
                                <select id="future-ai-workflow-model" disabled>
                                    <option><?php esc_html_e('Loading models…', 'post-expirator'); ?></option>
                                </select>
                            </div>
                        </div>
                        <p class="description">
                            <?php esc_html_e(
                                'Choose a text-generation model from a connected WordPress provider. Future uses that exact provider and model by default.',
                                'post-expirator'
                            ); ?>
                        </p>
                        <div class="pp-settings-field-row">
                            <strong><?php esc_html_e('Models available in the workflow chat', 'post-expirator'); ?></strong>
                            <div id="future-ai-workflow-allowed-models"
                                data-allowed="<?php echo esc_attr(wp_json_encode(array_map(
                                    static fn(array $item): string => \PublishPress\Future\Modules\Workflows\Infrastructure\Ai\WordPressAiModelCatalog::selectionValue($item['provider'], $item['model']),
                                    $settingsFacade->getAiWorkflowAllowedModels()
                                ))); ?>"
                                data-url="<?php echo esc_url(rest_url(RestApiV1::BASE_PATH . AiWorkflowModelsRest::ROUTE)); ?>"
                                data-nonce="<?php echo esc_attr(wp_create_nonce('wp_rest')); ?>"></div>
                        </div>
                        <p class="description">
                            <?php esc_html_e(
                                'Editors can switch to any checked model, besides the default, in the workflow editor chat. With none checked, the chat always uses the default model.',
                                'post-expirator'
                            ); ?>
                        </p>
                        <p class="description">
                            <?php esc_html_e(
                                'Requests are limited to 2,048 output tokens. Provider charges still apply. New workflows are saved as inactive drafts.',
                                'post-expirator'
                            ); ?>
                        </p>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">
                        <label for="future-ai-workflow-max-prompt-kb"><?php esc_html_e('Maximum AI prompt size (KB)', 'post-expirator'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="future-ai-workflow-max-prompt-kb" name="future-ai-workflow-max-prompt-kb"
                            min="32" max="512" step="1" value="<?php echo esc_attr((string) $settingsFacade->getAiWorkflowMaxPromptKb()); ?>" />
                        <p class="description"><?php esc_html_e('A larger value lets AI work with bigger workflows and remember more of the chat, but each request can cost more, and the chosen model must support it.', 'post-expirator'); ?></p>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">
                        <?php
                        esc_html_e('Preserve Data After Deactivating the Plugin', 'post-expirator'); ?>
                    </th>
                    <td>
                        <fieldset class="pp-a11y-fieldset">
                        <legend class="screen-reader-text"><?php esc_html_e('Preserve Data After Deactivating the Plugin', 'post-expirator'); ?></legend>
                        <div class="pp-settings-field-row">
                            <input type="radio" name="expired-preserve-data-deactivating"
                                id="expired-preserve-data-deactivating-true"
                                value="1" <?php
                                    echo $preserveData ? ' checked="checked"' : ''; ?>/>
                            <label for="expired-preserve-data-deactivating-true">
                                <?php
                                    esc_html_e('Preserve data', 'post-expirator'); ?>
                            </label>
                        </div>
                        <div class="pp-settings-field-row">
                            <input type="radio" name="expired-preserve-data-deactivating"
                                id="expired-preserve-data-deactivating-false"
                                value="0" <?php
                                    echo ! $preserveData ? ' checked="checked"' : ''; ?>/>
                            <label for="expired-preserve-data-deactivating-false">
                                <?php
                                    esc_html_e('Delete data', 'post-expirator'); ?>
                            </label>
                        </div>
                        <p class="description">
                            <?php
                            esc_html_e(
                                'Toggle between preserving or deleting data after the plugin is deactivated.',
                                'post-expirator'
                            ); ?>
                        </p>
                        </fieldset>
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" name="expirationdateSave" class="button-primary"
                       value="<?php esc_attr_e('Save Changes', 'post-expirator'); ?>"/>
            </p>
        </form>
    </div>

    <?php
    if ($showSideBar) {
        include __DIR__ . '/ad-banner-right-sidebar.php';
    }
    ?>
</div>
<?php
// phpcs:enable
