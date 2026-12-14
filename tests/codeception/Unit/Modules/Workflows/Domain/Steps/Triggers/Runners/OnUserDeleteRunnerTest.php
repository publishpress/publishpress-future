<?php

/**
 * WordPress stand-ins for the user-deleted trigger unit tests.
 *
 * These exist only when the unit bootstrap has not already defined them.
 */

namespace {
    if (! class_exists('WP_User')) {
        /**
         * Minimal user object for unit tests.
         */
        class WP_User
        {
            /**
             * @var int
             */
            public $ID = 0;

            /**
             * @var string
             */
            public $user_login = '';

            /**
             * @var string
             */
            public $user_email = '';

            /**
             * @var string
             */
            public $display_name = '';

            /**
             * @var array
             */
            public $roles = [];

            /**
             * @var string
             */
            public $user_registered = '';
        }
    }

    if (! function_exists('get_userdata')) {
        /**
         * @param int $userId
         * @return \WP_User|false
         */
        function get_userdata($userId)
        {
            $userId = (int) $userId;

            if (isset($GLOBALS['ppf_test_userdata'][$userId])) {
                return $GLOBALS['ppf_test_userdata'][$userId];
            }

            $class = 'unit\\Modules\\Workflows\\Domain\\Steps\\Triggers\\Runners\\OnUserCreateRunnerTest';
            if (class_exists($class, false) && isset($class::$users[$userId])) {
                return $class::$users[$userId];
            }

            return false;
        }
    }

    if (! function_exists('get_current_blog_id')) {
        /**
         * @return int
         */
        function get_current_blog_id()
        {
            return (int) ($GLOBALS['ppf_test_blog_id'] ?? 1);
        }
    }
}

namespace unit\Modules\Workflows\Domain\Steps\Triggers\Runners {

    use Codeception\Test\Feature\Stub;
    use Codeception\Test\Unit;
    use Exception;
    use PublishPress\Future\Core\HookableInterface;
    use PublishPress\Future\Framework\Logger\LoggerInterface;
    use PublishPress\Future\Modules\Workflows\Domain\Engine\VariableResolvers\UserSnapshotResolver;
    use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\OnUserDeleteRunner;
    use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
    use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
    use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowExecutionSafeguardInterface;
    use UnitTester;

    /**
     * @since 4.13.0
     */
    class OnUserDeleteRunnerTest extends Unit
    {
        use Stub;

        /**
         * @var UnitTester
         */
        protected $tester;

        /**
         * @var array<int, true>
         */
        private $nextStepRuns = [];

        /**
         * @var array<int, array{name: string, value: mixed}>
         */
        private $variableSets = [];

        /**
         * @var int
         */
        private $duplicateChecks = 0;

        /**
         * @var array<int, bool>
         */
        private $duplicateResults = [];

        /**
         * @since 4.13.0
         */
        protected function _before()
        {
            $GLOBALS['ppf_test_userdata'] = [];
            $GLOBALS['ppf_test_blog_id'] = 1;
            $this->nextStepRuns = [];
            $this->variableSets = [];
            $this->duplicateChecks = 0;
            $this->duplicateResults = [];
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_run_next_steps_when_filters_are_empty(): void
        {
            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);

            $runner->onDeletedUser(4, null, $this->makeUser(4, 'ada@example.com', 'ada', 'Ada', ['subscriber']));

            $this->assertCount(1, $this->nextStepRuns);
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_not_run_when_the_role_does_not_match(): void
        {
            $runner = $this->createRunner([
                'userRole' => ['editor'],
                'userId' => [],
            ]);

            $runner->onDeletedUser(4, null, $this->makeUser(4, 'ada@example.com', 'ada', 'Ada', ['subscriber']));

            $this->assertSame([], $this->nextStepRuns);
            $this->assertSame(0, $this->duplicateChecks);
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_run_only_for_the_filtered_user_id(): void
        {
            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => ['15', 'not-a-number'],
            ]);

            $runner->onDeletedUser(15, null, $this->makeUser(15, 'match@example.com', 'match', 'Match', ['author']));
            $runner->onDeletedUser(16, null, $this->makeUser(16, 'other@example.com', 'other', 'Other', ['author']));

            $this->assertCount(1, $this->nextStepRuns);
            $this->assertSame(1, $this->duplicateChecks);
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_require_both_role_and_user_id(): void
        {
            $runner = $this->createRunner([
                'userRole' => ['editor'],
                'userId' => ['5'],
            ]);

            $runner->onDeletedUser(5, null, $this->makeUser(5, 'editor@example.com', 'editor', 'Editor', ['editor']));
            $runner->onDeletedUser(6, null, $this->makeUser(6, 'other@example.com', 'other', 'Other', ['editor']));
            $runner->onDeletedUser(5, null, $this->makeUser(5, 'sub@example.com', 'sub', 'Sub', ['subscriber']));

            $this->assertCount(1, $this->nextStepRuns);
            $this->assertSame(1, $this->duplicateChecks);
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_keep_email_in_the_deleted_user_snapshot(): void
        {
            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);

            $runner->onDeletedUser(
                9,
                null,
                $this->makeUser(9, 'gone@example.com', 'gone', 'Gone User', ['author'])
            );

            $variables = $this->variableSets[0]['value'];
            $compact = $variables['user']->compact();
            $restored = new UserSnapshotResolver($compact['value']);

            $this->assertSame('onUserDelete1', $this->variableSets[0]['name']);
            $this->assertSame('user_snapshot', $compact['type']);
            $this->assertSame('gone@example.com', $restored->getValue('email'));
            $this->assertSame('gone', $restored->getValue('login'));
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_load_the_user_when_removed_from_the_workflow_blog(): void
        {
            $GLOBALS['ppf_test_blog_id'] = 1;
            $GLOBALS['ppf_test_userdata'][8] = $this->makeUser(
                8,
                'site@example.com',
                'siteuser',
                'Site User',
                ['editor']
            );

            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);

            $GLOBALS['ppf_test_blog_id'] = 99;

            $runner->onRemoveUserFromBlog(8, 1, null);

            $variables = $this->variableSets[0]['value'];

            $this->assertCount(1, $this->nextStepRuns);
            $this->assertSame('site@example.com', $variables['user']->getValue('email'));
            $this->assertSame(['editor'], $variables['user']->getValue('roles'));
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_run_deleted_user_once_for_a_network_delete(): void
        {
            $GLOBALS['ppf_test_blog_id'] = 1;
            $user = $this->makeUser(8, 'net@example.com', 'net', 'Net', ['editor']);
            $GLOBALS['ppf_test_userdata'][8] = $user;

            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);

            $runner->onWpmuDeleteUser(8, $user);
            $runner->onRemoveUserFromBlog(8, 1, null);
            $runner->onRemoveUserFromBlog(8, 4, null);
            $runner->onDeletedUser(8, null, $user);

            $this->assertCount(1, $this->nextStepRuns);
            $this->assertSame(1, $this->duplicateChecks);
            $this->assertSame('net@example.com', $this->variableSets[0]['value']['user']->getValue('email'));
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_remove_a_different_user_during_a_network_delete(): void
        {
            $GLOBALS['ppf_test_blog_id'] = 1;
            $GLOBALS['ppf_test_userdata'][9] = $this->makeUser(
                9,
                'other@example.com',
                'other',
                'Other',
                ['author']
            );

            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);

            $runner->onWpmuDeleteUser(8, $this->makeUser(8, 'net@example.com', 'net', 'Net', ['editor']));
            $runner->onRemoveUserFromBlog(9, 1, null);

            $this->assertCount(1, $this->nextStepRuns);
            $this->assertSame('other@example.com', $this->variableSets[0]['value']['user']->getValue('email'));
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_not_run_remove_for_a_different_blog(): void
        {
            $GLOBALS['ppf_test_blog_id'] = 1;
            $GLOBALS['ppf_test_userdata'][8] = $this->makeUser(
                8,
                'other-site@example.com',
                'other',
                'Other',
                ['editor']
            );

            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);

            $GLOBALS['ppf_test_blog_id'] = 2;

            $runner->onRemoveUserFromBlog(8, 2, null);

            $this->assertSame([], $this->nextStepRuns);
            $this->assertSame(0, $this->duplicateChecks);
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_not_set_the_global_trigger_user_id(): void
        {
            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);

            $runner->onDeletedUser(4, null, $this->makeUser(4, 'ada@example.com', 'ada', 'Ada', ['subscriber']));

            $names = array_column($this->variableSets, 'name');

            $this->assertNotContains('global.trigger.userId', $names);
            $this->assertSame(['onUserDelete1'], $names);
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_skip_a_duplicate_execution(): void
        {
            $this->duplicateResults = [false, true];

            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);
            $user = $this->makeUser(4, 'ada@example.com', 'ada', 'Ada', ['subscriber']);

            $runner->onDeletedUser(4, null, $user);
            $runner->onDeletedUser(4, null, $user);

            $this->assertCount(1, $this->nextStepRuns);
            $this->assertSame(1, $this->duplicateChecks);
            $this->assertCount(1, $this->variableSets);
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_run_once_when_site_removal_is_followed_by_deleted_user(): void
        {
            $GLOBALS['ppf_test_blog_id'] = 1;
            $user = $this->makeUser(8, 'site@example.com', 'siteuser', 'Site User', ['editor']);
            $GLOBALS['ppf_test_userdata'][8] = $user;

            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);

            $runner->onRemoveUserFromBlog(8, 1, null);
            $runner->onDeletedUser(8, null, $user);

            $this->assertCount(1, $this->nextStepRuns);
            $this->assertSame(1, $this->duplicateChecks);
        }

        /**
         * @throws Exception
         *
         * @since 4.13.0
         */
        public function test_should_not_run_deleted_user_for_a_different_blog(): void
        {
            $GLOBALS['ppf_test_blog_id'] = 1;

            $runner = $this->createRunner([
                'userRole' => [],
                'userId' => [],
            ]);

            $GLOBALS['ppf_test_blog_id'] = 2;

            $runner->onDeletedUser(8, null, $this->makeUser(8, 'other@example.com', 'other', 'Other', ['editor']));

            $this->assertSame([], $this->nextStepRuns);
            $this->assertSame(0, $this->duplicateChecks);
        }

        /**
         * @param array $userQuery
         * @return OnUserDeleteRunner
         *
         * @throws Exception
         *
         * @since 4.13.0
         */
        private function createRunner(array $userQuery): OnUserDeleteRunner
        {
            $hooks = $this->makeEmpty(HookableInterface::class);
            $stepProcessor = $this->makeEmpty(
                StepProcessorInterface::class,
                [
                    'getSlugFromStep' => 'onUserDelete1',
                    'getNodeFromStep' => [
                        'id' => 'node-1',
                        'data' => [
                            'slug' => 'onUserDelete1',
                        ],
                    ],
                    'getNodeSettings' => $userQuery,
                    'executeSafelyWithErrorHandling' => function ($step, $callback, ...$args) {
                        $callback($step, ...$args);
                    },
                    'runNextSteps' => function () {
                        $this->nextStepRuns[] = true;
                    },
                ]
            );
            $logger = $this->makeEmpty(LoggerInterface::class);
            $safeguard = $this->makeEmpty(
                WorkflowExecutionSafeguardInterface::class,
                [
                    'generateUniqueExecutionIdentifier' => function (array $elements) {
                        return implode(':', $elements);
                    },
                    'preventDuplicateExecution' => function () {
                        $this->duplicateChecks++;

                        if ($this->duplicateResults !== []) {
                            return (bool) array_shift($this->duplicateResults);
                        }

                        return false;
                    },
                ]
            );
            $executionContext = $this->makeEmpty(
                ExecutionContextInterface::class,
                [
                    'setVariable' => function (string $name, $value) {
                        $this->variableSets[] = [
                            'name' => $name,
                            'value' => $value,
                        ];
                    },
                ]
            );

            $runner = new OnUserDeleteRunner(
                $hooks,
                $stepProcessor,
                $logger,
                $safeguard,
                $executionContext
            );

            $runner->setup(
                42,
                [
                    'node' => [
                        'id' => 'node-1',
                        'data' => [
                            'slug' => 'onUserDelete1',
                        ],
                    ],
                ]
            );

            return $runner;
        }

        /**
         * @param int    $id
         * @param string $email
         * @param string $login
         * @param string $displayName
         * @param array  $roles
         * @return \WP_User
         *
         * @since 4.13.0
         */
        private function makeUser(int $id, string $email, string $login, string $displayName, array $roles): \WP_User
        {
            $user = new \WP_User();
            $user->ID = $id;
            $user->user_email = $email;
            $user->user_login = $login;
            $user->display_name = $displayName;
            $user->roles = $roles;
            $user->user_registered = '2024-01-01 00:00:00';

            return $user;
        }
    }
}
