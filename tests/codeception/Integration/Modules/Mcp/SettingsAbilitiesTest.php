<?php

/**
 * Native settings and permission regression tests for Future abilities.
 *
 * @package PublishPress\Future
 * @author PublishPress
 * @copyright Copyright (c) 2026, PublishPress
 * @license GPLv2 or later
 */

namespace Tests\Modules\Mcp;

use PublishPress\Future\Core\DI\Container;
use PublishPress\Future\Core\DI\ServicesAbstract;
use PublishPress\Future\Modules\Settings\HooksAbstract;
use PublishPress\Future\Modules\Settings\SettingsFacade;

class SettingsAbilitiesTest extends \lucatume\WPBrowser\TestCase\WPTestCase
{
    /** @since 4.12.0 */
    public function setUp(): void
    {
        parent::setUp();
        if (!function_exists('wp_get_ability')) {
            $this->markTestSkipped('The WordPress Abilities API is unavailable.');
        }
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        Container::getInstance()->get(ServicesAbstract::SETTINGS)->purgeCache();
    }

    /** @since 4.12.0 */
    public function tearDown(): void
    {
        Container::getInstance()->get(ServicesAbstract::SETTINGS)->purgeCache();
        wp_set_current_user(0);
        parent::tearDown();
    }

    /** @since 4.12.0 */
    public function testSettingsPreviewPreservesNativeStorageAndSavePreservesOtherFields(): void
    {
        $reader = wp_get_ability('publishpress-future/get-plugin-settings');
        $writer = wp_get_ability('publishpress-future/update-plugin-settings');
        $before = $reader->execute(['group' => 'admin']);
        $this->assertNotWPError($before);
        $target = $before['settings']->columnStyle === 'simple' ? 'verbose' : 'simple';
        $input = ['group' => 'admin', 'expected_hash' => $before['hash'], 'settings' => ['columnStyle' => $target]];
        $preview = $writer->execute($input + ['dry_run' => true]);
        $this->assertNotWPError($preview);
        $this->assertSame($before['hash'], $reader->execute(['group' => 'admin'])['hash']);
        $saved = $writer->execute($input);
        $this->assertNotWPError($saved);
        $this->assertSame($target, Container::getInstance()->get(ServicesAbstract::SETTINGS)->getColumnStyle());
        $this->assertSame($before['settings']->metaboxTitle, $saved['settings']->metaboxTitle);
        $this->assertWPError($writer->execute($input));
    }

    /** @since 4.12.0 */
    public function testNativeEmailListsAcceptEmptyArraysAndRejectBooleanItems(): void
    {
        delete_option('pastDueActionsNotification');
        $reader = wp_get_ability('publishpress-future/get-plugin-settings');
        $writer = wp_get_ability('publishpress-future/update-plugin-settings');
        $before = $reader->execute(['group' => 'notifications']);
        $saved = $writer->execute(['group' => 'notifications', 'expected_hash' => $before['hash'],
            'settings' => ['emailNotificationAddressesList' => [], 'pastDueActionsNotification' => false]]);
        $this->assertNotWPError($saved);
        $this->assertSame([], $saved['settings']->emailNotificationAddressesList);
        $this->assertFalse($saved['settings']->pastDueActionsNotification);
        $this->assertWPError($writer->execute(['group' => 'notifications', 'expected_hash' => $saved['hash'],
            'settings' => ['emailNotificationAddressesList' => [true]]]));
        $this->assertSame($saved['hash'], $reader->execute(['group' => 'notifications'])['hash']);
    }

    /** @since 4.13.1 */
    public function testFilteredNotificationFieldIsOmittedAndItsStoredValueIsPreserved(): void
    {
        $key = 'pastDueActionsNotificationList';
        update_option($key, 'existing@example.org');
        $hide = static function (array $values): array {
            unset($values['pastDueActionsNotificationList']);
            return $values;
        };
        add_filter(HooksAbstract::FILTER_SETTINGS_NOTIFICATIONS, $hide);
        try {
            $reader = wp_get_ability('publishpress-future/get-plugin-settings');
            $writer = wp_get_ability('publishpress-future/update-plugin-settings');
            $before = $reader->execute(['group' => 'notifications']);
            $this->assertArrayNotHasKey($key, $before['schema']['properties']);
            $input = ['group' => 'notifications', 'expected_hash' => $before['hash']];
            $this->assertWPError($writer->execute($input + ['settings' => [$key => []]]));
            $this->assertNotWPError($writer->execute($input + [
                'settings' => ['enableEmailNotification' => !$before['settings']->enableEmailNotification],
            ]));
            $this->assertSame('existing@example.org', get_option($key));
        } finally {
            remove_filter(HooksAbstract::FILTER_SETTINGS_NOTIFICATIONS, $hide);
        }
    }

    /** @since 4.13.1 */
    public function testAdvancedSettingsUseTheResultingCleanupState(): void
    {
        delete_option(SettingsFacade::OPTION_SCHEDULED_STEP_CLEANUP_STATUS);
        update_option(SettingsFacade::OPTION_FINISHED_SCHEDULED_STEP_RETENTION, 30);
        $reader = wp_get_ability('publishpress-future/get-plugin-settings');
        $writer = wp_get_ability('publishpress-future/update-plugin-settings');
        $initial = $reader->execute(['group' => 'advanced']);
        $before = $writer->execute(['group' => 'advanced', 'expected_hash' => $initial['hash'],
            'settings' => ['scheduledWorkflowStepsCleanup' => false]]);
        $this->assertNotWPError($before);
        $this->assertArrayNotHasKey('stepScheduleCompressedArgs', $before['schema']['properties']);
        $this->assertArrayNotHasKey('scheduledWorkflowStepsCleanupRetention', $before['schema']['properties']);
        $input = ['group' => 'advanced', 'expected_hash' => $before['hash']];
        $this->assertWPError($writer->execute($input + ['settings' => ['scheduledWorkflowStepsCleanupRetention' => 45]]));
        $this->assertWPError($writer->execute($input + ['settings' => ['stepScheduleCompressedArgs' => true]]));
        $saved = $writer->execute($input + [
            'settings' => ['scheduledWorkflowStepsCleanup' => true, 'scheduledWorkflowStepsCleanupRetention' => 45],
        ]);
        $this->assertNotWPError($saved);
        $this->assertSame(45, $saved['settings']->scheduledWorkflowStepsCleanupRetention);
    }

    /** @since 4.13.1 */
    public function testPostTypeDefaultsUseFilteredNativeChoicesAndResultingFieldAvailability(): void
    {
        $type = 'future_mcp_fixture';
        $key = 'expirationdateDefaults' . ucfirst($type);
        register_post_type($type, ['public' => true]);
        update_option($key, ['activeMetaBox' => '0', 'extension_value' => 'keep']);
        try {
            $reader = wp_get_ability('publishpress-future/get-post-type-settings');
            $writer = wp_get_ability('publishpress-future/update-post-type-settings');
            $before = $reader->execute(['post_type' => $type]);
            $this->assertNotWPError($before);
            $this->assertSame(['activeMetaBox'], array_keys($before['schema']['properties']));
            $this->assertNotContains('category', array_column($before['choices']->actions, 'value'));
            $input = ['post_type' => $type, 'expected_hash' => $before['hash']];
            $this->assertWPError($writer->execute($input + [
                'settings' => ['emailnotification' => 'recipient@example.org'],
            ]));
            $enabled = ['activeMetaBox' => true, 'autoEnable' => true];
            $this->assertWPError($writer->execute($input + ['settings' => $enabled + ['expireType' => 'category']]));
            $this->assertWPError($writer->execute($input + [
                'settings' => $enabled + ['expireType' => 'delete', 'newStatus' => 'draft'],
            ]));

            $patch = $input + ['settings' => $enabled + [
                'expireType' => 'change-status', 'newStatus' => 'private', 'emailnotification' => 'recipient@example.org',
            ]];
            $preview = $writer->execute($patch + ['dry_run' => true]);
            $this->assertNotWPError($preview);
            $this->assertSame('0', get_option($key)['activeMetaBox']);
            $saved = $writer->execute($patch);
            $this->assertNotWPError($saved);
            $this->assertSame('private', $saved['settings']->newStatus);
            $this->assertSame('keep', get_option($key)['extension_value']);
        } finally {
            unregister_post_type($type);
        }
    }

    /** @since 4.13.1 */
    public function testPostTypeDefaultsRespectTheNativeSaveFilter(): void
    {
        update_option('expirationdateDefaultsPost', ['activeMetaBox' => '1', 'autoEnable' => '1']);
        $denyRecipients = static function (array $settings): array {
            unset($settings['emailnotification']);
            return $settings;
        };
        add_filter(HooksAbstract::FILTER_SAVE_DEFAULTS_SETTINGS, $denyRecipients);
        try {
            $reader = wp_get_ability('publishpress-future/get-post-type-settings');
            $writer = wp_get_ability('publishpress-future/update-post-type-settings');
            $before = $reader->execute(['post_type' => 'post']);
            $this->assertNotWPError($before);
            $input = ['post_type' => 'post', 'expected_hash' => $before['hash'],
                'settings' => ['emailnotification' => 'recipient@example.org']];
            $this->assertWPError($writer->execute($input + ['dry_run' => true]));
            $this->assertWPError($writer->execute($input));
            $this->assertSame($before['hash'], $reader->execute(['post_type' => 'post'])['hash']);
        } finally {
            remove_filter(HooksAbstract::FILTER_SAVE_DEFAULTS_SETTINGS, $denyRecipients);
        }
    }

    /** @since 4.12.0 */
    public function testAdministratorCannotBypassDeniedManageOptions(): void
    {
        $ability = wp_get_ability('publishpress-future/get-plugin-settings');
        $deny = static function ($caps) {
            $caps['manage_options'] = false;
            return $caps;
        };
        add_filter('user_has_cap', $deny, 100);
        try {
            $this->assertWPError($ability->execute(['group' => 'admin']));
        } finally {
            remove_filter('user_has_cap', $deny, 100);
        }
    }
}
