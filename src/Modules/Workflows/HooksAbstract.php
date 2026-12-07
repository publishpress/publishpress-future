<?php

namespace PublishPress\Future\Modules\Workflows;

use PublishPress\Future\Core\HooksAbstract as CoreHooksAbstract;

\defined('ABSPATH') || exit;

abstract class HooksAbstract
{
    public const FILTER_IS_PRO = 'publishpressfuture_is_pro';

    public const ACTION_WORKFLOW_ENGINE_LOAD = 'publishpressfuture_workflow_engine_load';

    public const ACTION_WORKFLOW_ENGINE_START = 'publishpressfuture_workflow_engine_start';

    public const ACTION_SAVE_POST = CoreHooksAbstract::ACTION_SAVE_POST;

    public const ACTION_PRE_POST_UPDATE = CoreHooksAbstract::ACTION_PRE_POST_UPDATE;

    public const ACTION_POST_UPDATED = CoreHooksAbstract::ACTION_POST_UPDATED;

    public const ACTION_ADMIN_FOOTER = CoreHooksAbstract::ACTION_ADMIN_FOOTER;

    public const FILTER_THE_CONTENT = CoreHooksAbstract::FILTER_THE_CONTENT;

    public const FILTER_THE_TITLE = CoreHooksAbstract::FILTER_THE_TITLE;

    public const FILTER_POST_ROW_ACTIONS = CoreHooksAbstract::FILTER_POST_ROW_ACTIONS;

    public const FILTER_POST_UPDATED_MESSAGES = CoreHooksAbstract::FILTER_POST_UPDATED_MESSAGES;

    public const FILTER_BULK_POST_UPDATED_MESSAGES = CoreHooksAbstract::FILTER_BULK_POST_UPDATED_MESSAGES;

    /**
     * @since 4.9.3
     */
    public const ACTION_AFTER_INSERT_POST = CoreHooksAbstract::ACTION_AFTER_INSERT_POST;

    /**
     * @since 4.6.0
     */
    public const ACTION_TRANSITION_POST_STATUS = CoreHooksAbstract::ACTION_TRANSITION_POST_STATUS;

    /**
     * @since 4.9.0
     */
    public const ACTION_SET_OBJECT_TERMS = CoreHooksAbstract::ACTION_SET_OBJECT_TERMS;

    public const ACTION_INIT = CoreHooksAbstract::ACTION_INIT;

    public const ACTION_ADMIN_INIT = CoreHooksAbstract::ACTION_ADMIN_INIT;

    public const ACTION_SHUTDOWN = CoreHooksAbstract::ACTION_SHUTDOWN;

    public const ACTION_USER_REGISTER = CoreHooksAbstract::ACTION_USER_REGISTER;

    public const ACTION_REST_AFTER_INSERT_USER = CoreHooksAbstract::ACTION_REST_AFTER_INSERT_USER;

    /**
     * Fires after a user is deleted. WordPress 6.7 passes the deleted user.
     *
     * @since 4.13.0
     */
    public const ACTION_DELETED_USER = CoreHooksAbstract::ACTION_DELETED_USER;

    /**
     * Fires when a user is removed from a site.
     *
     * @since 4.13.0
     */
    public const ACTION_REMOVE_USER_FROM_BLOG = CoreHooksAbstract::ACTION_REMOVE_USER_FROM_BLOG;

    /**
     * Fires when a user is deleted from the network.
     *
     * @since 4.13.0
     */
    public const ACTION_WPMU_DELETE_USER = CoreHooksAbstract::ACTION_WPMU_DELETE_USER;

    /**
     * @since 4.6.0
     */
    public const ACTION_WP_INSERT_POST_DATA = CoreHooksAbstract::ACTION_WP_INSERT_POST_DATA;

    public const ACTION_TRIGGER_FIRED = 'publishpressfuture_workflow_trigger_fired_';

    /**
     * Fired by PublishPress Cart after an order or subscription is created/saved.
     */
    public const ACTION_PPCART_AFTER_ORDER_CREATED = 'ppcart_after_order_created';

    /**
     * Fired by PublishPress Cart when a new order record is created.
     */
    public const ACTION_PPCART_ORDER_CREATED = 'ppcart_order_created';

    /**
     * Fired by PublishPress Cart when an existing order is updated.
     */
    public const ACTION_PPCART_ORDER_UPDATED = 'ppcart_order_updated';

    /**
     * Fired by PublishPress Cart when a subscription record is created.
     */
    public const ACTION_PPCART_SUBSCRIPTION_CREATED = 'ppcart_subscription_created';

    /**
     * Fired by PublishPress Cart when a subscription is updated.
     */
    public const ACTION_PPCART_SUBSCRIPTION_UPDATED = 'ppcart_subscription_updated';

    /**
     * Fired by PublishPress Cart when a checkout is completed.
     */
    public const ACTION_PPCART_CHECKOUT_COMPLETE = 'ppcart_checkout_complete';

    /**
     * Fired by PublishPress Cart after a plan coupon is applied to an order.
     */
    public const ACTION_PPCART_ORDER_AFTER_APPLY_PLAN_COUPON = 'ppcart_order_after_apply_plan_coupon';

    /**
     * Fired by PublishPress Cart after a cart coupon is applied to an order.
     */
    public const ACTION_PPCART_ORDER_AFTER_APPLY_CART_COUPON = 'ppcart_order_after_apply_cart_coupon';

    /**
     * Fired by WooCommerce when a product's CRUD props change (WC_Product::save()).
     */
    public const ACTION_WC_PRODUCT_UPDATED_PROPS = 'woocommerce_product_object_updated_props';

    /**
     * Fired by WooCommerce when an order's status changes.
     */
    public const ACTION_WC_ORDER_STATUS_CHANGED = 'woocommerce_order_status_changed';

    /**
     * Fired by WooCommerce when a coupon is applied to the cart.
     */
    public const ACTION_WC_APPLIED_COUPON = 'woocommerce_applied_coupon';

    /**
     * @deprecated 4.3.2 Use ACTION_EXECUTE_STEP instead.
     */
    public const ACTION_EXECUTE_NODE = 'publishpressfuture_workflow_execute_node';

    /**
     * @since 4.3.2
     */
    public const ACTION_EXECUTE_STEP = 'publishpressfuture_workflow_execute_node';

    /**
     * @deprecated 4.3.2 Use ACTION_SCHEDULED_STEP_EXECUTE instead.
     */
    public const ACTION_ASYNC_EXECUTE_NODE = 'publishpressfuture_workflow_async_execute_node';

    /**
     * We are just renaming the constant to be more intuitive. The value we are using is the same as the old one
     * to avoid breaking async actions scheduled by the old constant.
     *
     * @since 4.3.2
     * @deprecated 4.6.0 Use ACTION_SCHEDULED_STEP_EXECUTE instead.
     */
    public const ACTION_ASYNC_EXECUTE_STEP = 'publishpressfuture_workflow_async_execute_node';

    /**
     * Represents steps that are scheduled to run at a specific time.
     * Uses the same hook name as ACTION_ASYNC_EXECUTE_STEP for backward compatibility.
     *
     * @since 4.6.0
     */
    public const ACTION_SCHEDULED_STEP_EXECUTE = 'publishpressfuture_workflow_async_execute_node';

    /**
     * @deprecated 4.3.2 Use ACTION_UNSCHEDULE_RECURRING_STEP_ACTION instead.
     */
    public const ACTION_UNSCHEDULE_RECURRING_NODE_ACTION
        = 'publishpressfuture_workflow_unschedule_recurring_node_action';

    /**
     * @since 4.3.2
     */
    public const ACTION_UNSCHEDULE_RECURRING_STEP_ACTION
        = 'publishpressfuture_workflow_unschedule_recurring_step_action';

    public const ACTION_LEGACY_ACTION = 'publishpressfuture_legacy_action';

    public const ACTION_RENDER_WORKFLOW_EDITOR_PAGE = 'publishpressfuture_render_workflow_editor_page';

    public const ACTION_MANUALLY_TRIGGERED_WORKFLOW = 'publishpressfuture_manually_triggered_workflow';

    public const ACTION_UPDATE_WORKFLOW_STATUS = 'publishpressfuture_update_workflow_status';

    public const ACTION_MIGRATE_WORKFLOW_SCHEDULED_STEPS_SCHEMA
        = 'publishpressfuture_migrate_workflow_scheduled_steps_schema';

    public const ACTION_MIGRATE_V040500_ON_SCHEDULED_STEPS
        = 'publishpressfuture_migrate_post_id_on_scheduled_steps';

    public const ACTION_MIGRATE_REPETITION_NUMBER_ON_SCHEDULED_STEPS
        = 'publishpressfuture_migrate_repetition_number_on_scheduled_steps';

    public const ACTION_CLEANUP_ORPHAN_WORKFLOW_ARGS = 'publishpressfuture_cleanup_orphan_workflow_args';

    public const ACTION_CLEANUP_FINISHED_SCHEDULED_STEPS = 'publishpressfuture_cleanup_finished_scheduled_steps';

    public const ACTION_SCHEDULER_STORED_ACTION = 'action_scheduler_stored_action';

    public const ACTION_SCHEDULER_BEGIN_EXECUTE = 'action_scheduler_begin_execute';

    public const ACTION_WORKFLOW_SAVED = 'publishpressfuture_workflow_saved';

    public const ACTION_WORKFLOW_UPDATED = 'publishpressfuture_workflow_updated';

    public const ACTION_WORKFLOW_INSERTED = 'publishpressfuture_workflow_inserted';

    public const ACTION_WORKFLOW_UNPUBLISHED = 'publishpressfuture_workflow_unpublished';

    public const ACTION_WORKFLOW_PUBLISHED = 'publishpressfuture_workflow_published';

    public const ACTION_WORKFLOW_DELETED = 'publishpressfuture_workflow_deleted';

    public const ACTION_WORKFLOW_EDITOR_SCRIPTS = 'publishpressfuture_workflow_editor_scripts';

    /** @deprecated 4.3.1 Use FILTER_WORKFLOW_TRIGGER_STEPS instead. */
    public const FILTER_WORKFLOW_TRIGGER_NODES = 'publishpressfuture_workflow_trigger_nodes';

    /** @since 4.3.1 */
    public const FILTER_WORKFLOW_TRIGGER_STEPS = 'publishpressfuture_workflow_trigger_steps';

    /** @deprecated 4.3.1 Use FILTER_WORKFLOW_ACTION_STEPS instead. */
    public const FILTER_WORKFLOW_ACTION_NODES = 'publishpressfuture_workflow_action_nodes';

    /** @since 4.3.1 */
    public const FILTER_WORKFLOW_ACTION_STEPS = 'publishpressfuture_workflow_action_steps';

    /** @deprecated 4.3.1 Use FILTER_WORKFLOW_ADVANCED_STEPS instead. */
    public const FILTER_WORKFLOW_ADVANCED_NODES = 'publishpressfuture_workflow_advanced_nodes';

    /** @since 4.3.1 */
    public const FILTER_WORKFLOW_ADVANCED_STEPS = 'publishpressfuture_workflow_advanced_steps';

    /** @deprecated 4.3.1 Use FILTER_WORKFLOW_STEP_CATEGORIES instead. */
    public const FILTER_WORKFLOW_NODE_CATEGORIES = 'publishpressfuture_workflow_node_categories';

    /** @since 4.3.1 */
    public const FILTER_WORKFLOW_STEP_CATEGORIES = 'publishpressfuture_workflow_step_categories';

    public const FILTER_WORKFLOW_ENGINE_MAP_TRIGGER = 'publishpressfuture_workflow_engine_map_trigger';

    /** @deprecated 4.3.1 Use FILTER_WORKFLOW_ENGINE_MAP_STEP_RUNNER instead. */
    public const FILTER_WORKFLOW_ENGINE_MAP_NODE_RUNNER = 'publishpressfuture_workflow_engine_map_node_runner';

    /** @since 4.3.1 */
    public const FILTER_WORKFLOW_ENGINE_MAP_STEP_RUNNER = 'publishpressfuture_workflow_engine_map_step_runner';

    public const FILTER_ACTION_SCHEDULER_LIST_COLUMN_ARGS = 'action_scheduler_list_table_column_args';

    public const FILTER_ACTION_SCHEDULER_LIST_COLUMN_RECURRENCE = 'action_scheduler_list_table_column_recurrence';

    public const FILTER_IGNORE_SAVE_POST_EVENT = 'publishpressfuture_ignore_save_post_event';

    public const FILTER_ORPHAN_WORKFLOW_ARGS_CLEANUP_INTERVAL
        = 'publishpressfuture_orphan_workflow_args_cleanup_interval';

    public const FILTER_FINISHED_SCHEDULED_STEPS_CLEANUP_INTERVAL
        = 'publishpressfuture_finished_scheduled_steps_cleanup_interval';

    public const FILTER_CRON_SCHEDULE_RUNNER_TRANSIENT_TIMEOUT
        = 'publishpressfuture_cron_schedule_runner_transient_timeout';

    public const FILTER_CLEANUP_SCHEDULED_TRANSIENT_TIMEOUT
        = 'publishpressfuture_cleanup_scheduled_transient_timeout';

    public const FILTER_INTERVAL_IN_SECONDS = 'publishpressfuture_interval_in_seconds';

    public const ACTION_CHECK_EXPIRED_ACTIONS = 'publishpressfuture_check_expired_actions';

    public const ACTION_WARN_ABOUT_PAST_DUE_ACTIONS = 'publishpressfuture_warn_about_past_due_actions';

    public const FILTER_WORKFLOW_ROUTE_VARIABLE = 'publishpressfuture_workflow_route_variable';

    public const FILTER_DUPLICATE_PREVENTION_THRESHOLD = 'publishpressfuture_duplicate_prevention_threshold';

    public const FILTER_CRON_SCHEDULE_RUNNER_ACTION_ARGS = 'publishpressfuture_cron_schedule_runner_action_args';

    public const FILTER_SHOULD_SKIP_SCHEDULING = 'publishpressfuture_should_skip_scheduling';

    public const FILTER_SHOULD_USE_TIMESTAMP_ON_ACTION_UID = 'publishpressfuture_should_use_timestamp_on_action_uid';

    public const ACTION_REGISTER_REST_ROUTES = 'publishpressfuture_register_rest_routes';

    public const FILTER_REGISTER_REST_ROUTES = 'publishpressfuture_filter_rest_routes';

    public const ACTION_DELETE_EXPIRED_DONE_ACTIONS = 'publishpressfuture_delete_expired_done_actions';

    /**
     * @since 4.6.0
     */
    public const ACTION_WORKFLOW_TRIGGER_EXECUTED = 'publishpressfuture_workflow_trigger_executed';

    /**
     * @since 4.7.0
     */
    public const ACTION_WORKFLOW_ENGINE_INITIALIZE_WORKFLOW = 'publishpressfuture_workflow_engine_initialize_workflow';

    /**
     * @since 4.7.0
     */
    public const ACTION_WORKFLOW_ENGINE_SETUP_TRIGGER = 'publishpressfuture_workflow_engine_setup_trigger';

    /**
     * @since 4.7.0
     */
    public const ACTION_WORKFLOW_ENGINE_SETUP_STEP = 'publishpressfuture_workflow_engine_setup_step';

    /**
     * @since 4.7.0
     */
    public const ACTION_WORKFLOW_ENGINE_EXECUTE_SCHEDULED_STEP = 'publishpressfuture_workflow_engine_execute_scheduled_step';

    /**
     * @since 4.7.0
     */
    public const ACTION_WORKFLOW_ENGINE_EXECUTE_STEP = 'publishpressfuture_workflow_engine_execute_step';

    /**
     * @since 4.7.0
     */
    public const ACTION_WORKFLOW_ENGINE_WORKFLOWS_INITIALIZED = 'publishpressfuture_workflow_engine_workflows_initialized';

    /**
     * @since 4.7.0
     */
    public const ACTION_WORKFLOW_ENGINE_START_ENGINE = 'publishpressfuture_workflow_engine_start_engine';

    /**
     * @since 4.7.0
     */
    public const ACTION_WORKFLOW_ENGINE_RUN_WORKFLOWS = 'publishpressfuture_workflow_engine_run_workflows';

    /**
     * @since 4.9.3
     */
    public const ACTION_ADMIN_POST_CHANGE_WORKFLOW_STATUS = 'admin_post_publishpress_future_change_workflow_status';

    /**
     * @since 4.9.3
     */
    public const ACTION_ADMIN_POST_COPY_WORKFLOW = 'admin_post_publishpress_future_copy_workflow';

    /**
     * @since 4.9.3
     */
    public const ACTION_ADMIN_POST_CANCEL_SCHEDULED_ACTIONS = 'admin_post_publishpress_future_cancel_scheduled_actions';

    /**
     * @since 4.10.0
     */
    public const ACTION_ACF_SAVE_POST = 'acf/save_post';

    /**
     * @since 4.10.0
     */
    public const ACTION_ACFE_FORM_SUBMIT_FORM = 'acfe/form/submit_form';

    /**
     * @since 4.10.0
     */
    public const ACTION_ACFE_FORM_SUBMIT_POST = 'acfe/form/submit_post';

    /**
     * @since 4.10.0
     */
    public const ACTION_REST_AFTER_INSERT_POST_TYPE = 'rest_after_insert_%s';

    /**
     * Maximum users returned by a custom user-action role query.
     *
     * @since 4.12.0
     */
    public const FILTER_USER_ACTION_QUERY_LIMIT = 'publishpress_future_user_action_query_limit';

    /**
     * Post states printed after a title in list tables.
     *
     * @since 4.13.0
     */
    public const FILTER_DISPLAY_POST_STATES = 'display_post_states';

    /**
     * List-table view links. %s is the post type.
     *
     * @since 4.13.0
     */
    public const FILTER_VIEWS_EDIT_POST_TYPE = 'views_edit-%s';

    /**
     * AI draft rate limit: array with max_attempts (int) and window_seconds (int).
     *
     * @since 4.13.0
     */
    public const FILTER_WORKFLOW_AI_DRAFT_RATE_LIMIT = 'publishpressfuture_workflow_ai_draft_rate_limit';
}
