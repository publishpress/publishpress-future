<?php

/**
 * Regression tests for expiration schedule UTC timestamp handling.
 *
 * @package PublishPress\Future
 * @author PublishPress
 * @copyright Copyright (c) 2026, PublishPress
 * @license GPLv2 or later
 */

namespace Tests\Modules\Expirator\Regression;

use ActionScheduler_Store;
use PublishPress\Future\Core\DI\Container;
use PublishPress\Future\Core\DI\ServicesAbstract;
use PublishPress\Future\Modules\Expirator\Adapters\CronToWooActionSchedulerAdapter;
use PublishPress\Future\Modules\Expirator\CapabilitiesAbstract;
use PublishPress\Future\Modules\Expirator\ExpirationActionsAbstract;
use PublishPress\Future\Modules\Expirator\HooksAbstract;
use PublishPress\Future\Modules\Expirator\Interfaces\SchedulerInterface;
use WP_REST_Request;
use WP_User;

/**
 * @group regression
 */
class ScheduleUtcTimestampTest extends \lucatume\WPBrowser\TestCase\WPTestCase
{
  /**
   * @var array{timezone_string: mixed, gmt_offset: mixed}|null
   */
  private ?array $savedTimezone = null;

  public function setUp(): void
  {
    parent::setUp();

    $this->savedTimezone = [
      'timezone_string' => get_option('timezone_string'),
      'gmt_offset' => get_option('gmt_offset'),
    ];

    update_option('timezone_string', 'America/New_York');
    update_option('gmt_offset', 0);

    $userId = (int) $this->factory()->user->create(
      [
        'role' => 'administrator',
      ]
    );
    $user = new WP_User($userId);
    $user->add_cap(CapabilitiesAbstract::EXPIRE_POST);
    wp_set_current_user($userId);
  }

  public function tearDown(): void
  {
    if (is_array($this->savedTimezone)) {
      update_option('timezone_string', $this->savedTimezone['timezone_string']);
      update_option('gmt_offset', $this->savedTimezone['gmt_offset']);
    }

    wp_set_current_user(0);

    parent::tearDown();
  }

  /**
   * @since 4.13.0
   */
  public function test_schedule_stores_utc_timestamp_without_site_offset_shift(): void
  {
    $utcTimestamp = strtotime('2026-12-15 00:29:06 UTC');
    $postId = (int) $this->factory()->post->create(
      [
        'post_status' => 'draft',
        'post_type' => 'post',
      ]
    );

    $scheduler = $this->scheduler();
    $scheduler->schedule(
      $postId,
      $utcTimestamp,
      [
        'expireType' => ExpirationActionsAbstract::POST_STATUS_TO_DRAFT,
        'newStatus' => 'draft',
      ]
    );

    $this->assertScheduledGmtEquals($postId, $utcTimestamp);
  }

  /**
   * @since 4.13.0
   */
  public function test_rest_local_date_string_converts_to_expected_utc_instant(): void
  {
    $postId = (int) $this->factory()->post->create(
      [
        'post_status' => 'draft',
        'post_type' => 'post',
        'post_author' => get_current_user_id(),
      ]
    );

    $localDate = '2026-12-15 00:29:50';
    $expectedUtc = strtotime('2026-12-15 05:29:50 UTC');

    $nonce = wp_create_nonce('wp_rest');
    $request = new WP_REST_Request('POST', '/wp/v2/posts/' . $postId);
    $request->set_header('X-WP-Nonce', $nonce);
    $_SERVER['HTTP_X_WP_NONCE'] = $nonce;
    $request->set_param(
      'publishpress_future_action',
      [
        'enabled' => true,
        'date' => $localDate,
        'action' => 'change-status',
        'newStatus' => 'draft',
        'terms' => [],
        'taxonomy' => 'category',
      ]
    );

    $response = rest_get_server()->dispatch($request);
    unset($_SERVER['HTTP_X_WP_NONCE']);

    $this->assertSame(200, $response->get_status());
      $this->assertScheduledGmtEquals($postId, $expectedUtc);
  }

  private function scheduler(): SchedulerInterface
  {
    $scheduler = Container::getInstance()->get(ServicesAbstract::EXPIRATION_SCHEDULER);

    if (! $scheduler instanceof SchedulerInterface) {
      $this->fail('Expiration scheduler service is not available.');
    }

    return $scheduler;
  }

  private function assertScheduledGmtEquals(int $postId, int $expectedUtcTimestamp): void
  {
    $actions = as_get_scheduled_actions(
      [
        'hook' => HooksAbstract::ACTION_RUN_WORKFLOW,
        'args' => [
          'postId' => $postId,
          'workflow' => 'expire',
        ],
        'group' => CronToWooActionSchedulerAdapter::SCHEDULED_ACTION_GROUP,
        'status' => ActionScheduler_Store::STATUS_PENDING,
        'per_page' => 1,
      ]
    );

    $this->assertCount(1, $actions);

    $action = array_values($actions)[0];
    $scheduledGmt = $action->get_schedule()->get_date()->format('Y-m-d H:i:s');
    $expectedGmt = gmdate('Y-m-d H:i:s', $expectedUtcTimestamp);

    $this->assertSame(
      $expectedGmt,
      $scheduledGmt,
      'Action Scheduler must store the UTC instant passed to schedule(), not a timezone-shifted value.'
    );

    $this->assertSame(
      $expectedUtcTimestamp,
      (int) as_next_scheduled_action(
        HooksAbstract::ACTION_RUN_WORKFLOW,
        [
          'postId' => $postId,
          'workflow' => 'expire',
        ],
        CronToWooActionSchedulerAdapter::SCHEDULED_ACTION_GROUP
      )
    );
  }
}
