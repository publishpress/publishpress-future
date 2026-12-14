<?php

/**
 * Authorizes user-action steps against the workflow author.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions;

use PublishPress\Future\Framework\Logger\LoggerInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
use WP_Error;
use WP_User;

\defined('ABSPATH') || exit;

class UserActionGuard
{
    /**
     * @since 4.12.0
     */
    public const ERROR_FORBIDDEN = 'rest_forbidden';

    /**
     * User who last saved the workflow while it was published.
     *
     * @since 4.12.0
     */
    public const META_KEY_APPROVER = '_pp_workflow_user_action_approver';

    /**
     * @since 4.12.0
     */
    private const ROLE_STEPS = [
        'action/core.user-change-role',
        'action/core.user-add-role',
        'action/core.user-remove-role',
    ];

    /**
     * @since 4.12.0
     */
    private const EDIT_USER_STEPS = [
        'action/core.user-meta-update',
        'action/core.user-meta-delete',
        'action/core.user-update',
    ];

    /**
     * @since 4.12.0
     */
    public function __construct(
        private readonly ?LoggerInterface $logger = null,
        private readonly ?ExecutionContextInterface $executionContext = null,
    ) {
    }

    /**
     * Role changes require promote_users and a role the author can assign.
     *
     * @since 4.12.0
     */
    public function allowsRoleAssignment(string $role, string $nodeSlug, int $userId): bool
    {
        $authorId = $this->workflowAuthorId();

        if ($authorId <= 0) {
            $this->log('Workflow author is missing, skipping role change | Slug: %1$s', $nodeSlug);

            return false;
        }

        if (! user_can($authorId, 'promote_users')) {
            $this->log('Workflow author cannot promote users, skipping | Slug: %1$s', $nodeSlug);

            return false;
        }

        if (! wp_roles()->is_role($role)) {
            $this->log('Role %1$s is unknown, skipping | Slug: %2$s', $role, $nodeSlug);

            return false;
        }

        if (! in_array($role, $this->editableRoleSlugs($authorId), true)) {
            $this->log(
                'Role %1$s is outside the workflow author editable roles, skipping | Slug: %2$s',
                $role,
                $nodeSlug
            );

            return false;
        }

        if (! user_can($authorId, 'promote_user', $userId)) {
            $this->log(
                'Workflow author cannot promote user %1$s, skipping | Slug: %2$s',
                $userId,
                $nodeSlug
            );

            return false;
        }

        return true;
    }

    /**
     * True when the role is the user's only role.
     *
     * @since 4.12.0
     */
    public function isUsersOnlyRole(WP_User $user, string $role): bool
    {
        $roles = array_values(array_filter(
            (array) $user->roles,
            static function ($item): bool {
                return is_string($item) && $item !== '';
            }
        ));

        return count($roles) === 1 && $roles[0] === $role;
    }

    /**
     * Meta writes require edit_users, an existing user, and an unprotected key.
     *
     * @since 4.12.0
     */
    public function allowsUserMetaChange(int $userId, string $metaKey, string $nodeSlug): bool
    {
        $authorId = $this->workflowAuthorId();

        if ($authorId <= 0) {
            $this->log('Workflow author is missing, skipping user meta change | Slug: %1$s', $nodeSlug);

            return false;
        }

        if (! user_can($authorId, 'edit_users')) {
            $this->log('Workflow author cannot edit users, skipping user meta change | Slug: %1$s', $nodeSlug);

            return false;
        }

        if ($this->isProtectedUserMetaKey($metaKey)) {
            $this->log('User meta key %1$s is protected, skipping | Slug: %2$s', $metaKey, $nodeSlug);

            return false;
        }

        if (! get_userdata($userId) instanceof WP_User) {
            $this->log('User %1$s not found, skipping user meta change | Slug: %2$s', $userId, $nodeSlug);

            return false;
        }

        if (! user_can($authorId, 'edit_user', $userId)) {
            $this->log(
                'Workflow author cannot edit user %1$s, skipping user meta change | Slug: %2$s',
                $userId,
                $nodeSlug
            );

            return false;
        }

        return true;
    }

    /**
     * Profile writes require edit_users and an existing user.
     *
     * @since 4.12.0
     */
    public function allowsProfileUpdate(int $userId, string $nodeSlug): bool
    {
        $authorId = $this->workflowAuthorId();

        if ($authorId <= 0) {
            $this->log('Workflow author is missing, skipping profile update | Slug: %1$s', $nodeSlug);

            return false;
        }

        if (! user_can($authorId, 'edit_users')) {
            $this->log('Workflow author cannot edit users, skipping profile update | Slug: %1$s', $nodeSlug);

            return false;
        }

        if (! get_userdata($userId) instanceof WP_User) {
            $this->log('User %1$s not found, skipping profile update | Slug: %2$s', $userId, $nodeSlug);

            return false;
        }

        if (! user_can($authorId, 'edit_user', $userId)) {
            $this->log(
                'Workflow author cannot edit user %1$s, skipping profile update | Slug: %2$s',
                $userId,
                $nodeSlug
            );

            return false;
        }

        return true;
    }

    /**
     * Refuse a published workflow the saving user cannot authorize.
     *
     * @param array<int, mixed> $nodes
     *
     * @since 4.12.0
     */
    public function publishedWorkflowError(array $nodes, int $userId): ?WP_Error
    {
        $needsPromote = false;
        $needsEdit = false;

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            $data = $node['data'] ?? null;
            $name = is_array($data) ? ($data['name'] ?? '') : '';

            if (! is_string($name) || $name === '') {
                continue;
            }

            if (in_array($name, self::ROLE_STEPS, true)) {
                $needsPromote = true;
            }

            if (in_array($name, self::EDIT_USER_STEPS, true)) {
                $needsEdit = true;
            }
        }

        if ($needsPromote && ! user_can($userId, 'promote_users')) {
            return new WP_Error(
                self::ERROR_FORBIDDEN,
                __('You cannot publish a workflow that changes user roles.', 'post-expirator'),
                ['status' => 403]
            );
        }

        if ($needsEdit && ! user_can($userId, 'edit_users')) {
            return new WP_Error(
                self::ERROR_FORBIDDEN,
                __('You cannot publish a workflow that edits users.', 'post-expirator'),
                ['status' => 403]
            );
        }

        return null;
    }

    /**
     * Store the user who approved the published workflow.
     *
     * @since 4.12.0
     */
    public function recordApprover(int $workflowId, int $userId): void
    {
        if ($workflowId <= 0 || $userId <= 0) {
            return;
        }

        update_post_meta($workflowId, self::META_KEY_APPROVER, $userId);
    }

    /**
     * @since 4.12.0
     */
    public function isProtectedUserMetaKey(string $metaKey): bool
    {
        // update_metadata() unslashes the key before the write. Compare that stored key.
        $metaKey = wp_unslash($metaKey);

        if (function_exists('mb_check_encoding') && ! mb_check_encoding($metaKey, 'UTF-8')) {
            return true;
        }

        $metaKey = strtolower($metaKey);

        if ($this->matchesProtectedMetaKey($metaKey)) {
            return true;
        }

        $folded = $this->foldMetaKey($metaKey);

        if ($folded !== $metaKey && $this->matchesProtectedMetaKey($folded)) {
            return true;
        }

        return $this->databaseKeyMatchesProtectedMeta($metaKey);
    }

    /**
     * Compare a key that is already unslashed and lowercase.
     *
     * @since 4.12.0
     */
    private function matchesProtectedMetaKey(string $metaKey): bool
    {
        if ($metaKey === 'session_tokens') {
            return true;
        }

        if (is_protected_meta($metaKey, 'user')) {
            return true;
        }

        if ($metaKey === 'wp_capabilities' || $metaKey === 'wp_user_level') {
            return true;
        }

        global $wpdb;
        $prefix = strtolower((string) $wpdb->get_blog_prefix());

        if ($prefix !== '' && ($metaKey === $prefix . 'capabilities' || $metaKey === $prefix . 'user_level')) {
            return true;
        }

        return str_ends_with($metaKey, '_capabilities') || str_ends_with($metaKey, '_user_level');
    }

    /**
     * Fold accents and width so the key matches an accent-insensitive collation.
     *
     * @since 4.12.0
     */
    private function foldMetaKey(string $metaKey): string
    {
        if (function_exists('remove_accents')) {
            $metaKey = remove_accents($metaKey);
        }

        if (function_exists('mb_convert_kana')) {
            $converted = mb_convert_kana($metaKey, 'as', 'UTF-8');
            if (is_string($converted)) {
                $metaKey = $converted;
            }
        }

        $stripped = preg_replace('/\p{M}+/u', '', $metaKey);

        if (! is_string($stripped)) {
            return strtolower($metaKey);
        }

        return strtolower($stripped);
    }

    /**
     * Ask the database whether this key matches a protected name under its collation.
     *
     * @since 4.12.0
     */
    private function databaseKeyMatchesProtectedMeta(string $metaKey): bool
    {
        global $wpdb;

        if (! isset($wpdb) || ! is_object($wpdb) || ! method_exists($wpdb, 'prepare')) {
            return false;
        }

        $prefix = strtolower((string) $wpdb->get_blog_prefix());
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare the key under the database collation. The result is not lookup data.
        $equal = $wpdb->get_var($wpdb->prepare(
            'SELECT (%s = %s) OR (%s = %s) OR (%s = %s) OR (%s = %s) OR (%s = %s)'
            . ' OR (%s LIKE %s) OR (%s LIKE %s) OR (%s LIKE %s)',
            $metaKey,
            'session_tokens',
            $metaKey,
            'wp_capabilities',
            $metaKey,
            'wp_user_level',
            $metaKey,
            $prefix . 'capabilities',
            $metaKey,
            $prefix . 'user_level',
            $metaKey,
            '%\_capabilities',
            $metaKey,
            '%\_user_level',
            $metaKey,
            '\_%'
        ));

        return (string) $equal === '1';
    }

    /**
     * @since 4.12.0
     */
    private function workflowAuthorId(): int
    {
        if ($this->executionContext === null) {
            return 0;
        }

        $workflowId = (int) $this->executionContext->getVariable('global.workflow.id');

        if ($workflowId <= 0) {
            return 0;
        }

        $approverId = (int) get_post_meta($workflowId, self::META_KEY_APPROVER, true);

        return $approverId > 0 ? $approverId : 0;
    }

    /**
     * Read editable roles as the workflow author, then restore the current user.
     *
     * @return string[]
     *
     * @since 4.12.0
     */
    private function editableRoleSlugs(int $authorId): array
    {
        if (! function_exists('get_editable_roles')) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
        }

        $previousUserId = get_current_user_id();
        wp_set_current_user($authorId);

        try {
            $roles = get_editable_roles();
        } finally {
            wp_set_current_user($previousUserId);
        }

        if (! is_array($roles)) {
            return [];
        }

        return array_keys($roles);
    }

    /**
     * @since 4.12.0
     */
    private function log(string $message, mixed ...$args): void
    {
        $this->logger?->debugWithArgs($message, ...$args);
    }
}
