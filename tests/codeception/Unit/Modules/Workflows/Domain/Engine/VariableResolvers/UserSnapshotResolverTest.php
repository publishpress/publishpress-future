<?php

/**
 * Unit tests for the deleted-user snapshot resolver.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 * @since       4.13.0
 */

namespace unit\Modules\Workflows\Domain\Engine\VariableResolvers;

use Codeception\Test\Unit;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\ArrayResolver;
use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\UserSnapshotResolver;
use UnitTester;

/**
 * @since 4.13.0
 */
class UserSnapshotResolverTest extends Unit
{
    /**
     * @var UnitTester
     */
    protected $tester;

    /**
     * Email, login, display name, and roles survive compact and a new resolver.
     *
     * @since 4.13.0
     */
    public function test_should_keep_user_fields_after_compact(): void
    {
        $resolver = new UserSnapshotResolver([
            'id' => 7,
            'login' => 'ada',
            'email' => 'ada@example.com',
            'display_name' => 'Ada Lovelace',
            'roles' => ['editor', 'author'],
            'registered' => '2020-01-02 03:04:05',
        ]);

        $compact = $resolver->compact();
        $restored = new UserSnapshotResolver($compact['value']);

        $this->assertSame('user_snapshot', $compact['type']);
        $this->assertSame('ada@example.com', $restored->getValue('email'));
        $this->assertSame('ada', $restored->getValue('login'));
        $this->assertSame('Ada Lovelace', $restored->getValue('display_name'));
        $this->assertSame(['editor', 'author'], $restored->getValue('roles'));
    }

    /**
     * User meta is an empty array resolver and does not read the database.
     *
     * @since 4.13.0
     */
    public function test_should_return_empty_meta_without_the_database(): void
    {
        $resolver = new UserSnapshotResolver([
            'id' => 7,
            'login' => 'ada',
            'email' => 'ada@example.com',
            'display_name' => 'Ada Lovelace',
            'roles' => ['editor'],
            'registered' => '2020-01-02 03:04:05',
        ]);

        $meta = $resolver->getValue('meta');

        $this->assertInstanceOf(ArrayResolver::class, $meta);
        $this->assertSame([], $meta->getValue());
    }
}
