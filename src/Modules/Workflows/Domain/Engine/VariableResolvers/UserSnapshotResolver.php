<?php

/**
 * Snapshot of a user that stays readable after the user row is deleted.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 * @since       4.13.0
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers;

use PublishPress\Future\Modules\Workflows\Interfaces\VariableResolverInterface;

use function wp_json_encode;

\defined('ABSPATH') || exit;

class UserSnapshotResolver implements VariableResolverInterface
{
    /**
     * Scalar user fields captured before the user row is gone.
     *
     * @var array{id: int, login: string, email: string, display_name: string, roles: array, registered: string}
     */
    private $snapshot;

    /**
     * @param \WP_User|array $user A user object or the compact snapshot array.
     *
     * @since 4.13.0
     */
    public function __construct($user)
    {
        if (is_array($user)) {
            $roles = $user['roles'] ?? [];

            $this->snapshot = [
                'id' => (int) ($user['id'] ?? $user['ID'] ?? 0),
                'login' => (string) ($user['login'] ?? $user['user_login'] ?? ''),
                'email' => (string) ($user['email'] ?? $user['user_email'] ?? ''),
                'display_name' => (string) ($user['display_name'] ?? ''),
                'roles' => is_array($roles) ? array_values($roles) : [],
                'registered' => (string) ($user['registered'] ?? $user['user_registered'] ?? ''),
            ];

            return;
        }

        $roles = [];
        if (isset($user->roles) && is_array($user->roles)) {
            $roles = array_values($user->roles);
        }

        $this->snapshot = [
            'id' => (int) ($user->ID ?? $user->id ?? 0),
            'login' => (string) ($user->user_login ?? $user->login ?? ''),
            'email' => (string) ($user->user_email ?? $user->email ?? ''),
            'display_name' => (string) ($user->display_name ?? ''),
            'roles' => $roles,
            'registered' => (string) ($user->user_registered ?? $user->registered ?? ''),
        ];
    }

    /**
     * @since 4.13.0
     */
    public function getType(): string
    {
        return 'user_snapshot';
    }

    /**
     * @param string $property
     * @return mixed
     *
     * @since 4.13.0
     */
    public function getValue(string $property = '')
    {
        switch ($property) {
            case '':
            case 'id':
            case 'ID':
                return $this->snapshot['id'];

            case 'login':
            case 'user_login':
                return $this->snapshot['login'];

            case 'email':
            case 'user_email':
                return $this->snapshot['email'];

            case 'display_name':
                return $this->snapshot['display_name'];

            case 'roles':
                return $this->snapshot['roles'];

            case 'registered':
            case 'user_registered':
                return $this->snapshot['registered'];

            case 'caps':
                return [];

            case 'meta':
                return new ArrayResolver([]);
        }

        return '';
    }

    /**
     * @since 4.13.0
     */
    public function getValueAsString($property = ''): string
    {
        $value = $this->getValue($property);

        if (is_array($value)) {
            return implode(', ', $value);
        }

        return (string) $value;
    }

    /**
     * @since 4.13.0
     */
    public function compact(): array
    {
        return [
            'type' => $this->getType(),
            'value' => $this->snapshot,
        ];
    }

    /**
     * @return array
     *
     * @since 4.13.0
     */
    public function getVariable()
    {
        return $this->snapshot;
    }

    /**
     * @since 4.13.0
     */
    public function setValue(string $name, $value): void
    {
        if (! array_key_exists($name, $this->snapshot)) {
            return;
        }

        if ($name === 'id') {
            $this->snapshot['id'] = (int) $value;

            return;
        }

        if ($name === 'roles') {
            $this->snapshot['roles'] = is_array($value) ? array_values($value) : [];

            return;
        }

        $this->snapshot[$name] = (string) $value;
    }

    /**
     * @since 4.13.0
     */
    public function __isset($name): bool
    {
        return in_array(
            $name,
            [
                'id',
                'ID',
                'login',
                'user_login',
                'email',
                'user_email',
                'display_name',
                'roles',
                'registered',
                'user_registered',
                'caps',
                'meta',
            ],
            true
        );
    }

    /**
     * @param string $name
     * @return mixed
     *
     * @since 4.13.0
     */
    public function __get($name)
    {
        if (isset($this->$name)) {
            return $this->getValue($name);
        }

        return null;
    }

    /**
     * @since 4.13.0
     */
    public function __set($name, $value): void
    {
        unset($name, $value);
    }

    /**
     * @since 4.13.0
     */
    public function __unset($name): void
    {
        unset($name);
    }

    /**
     * @since 4.13.0
     */
    public function __toString(): string
    {
        return (string) wp_json_encode($this->snapshot);
    }
}
