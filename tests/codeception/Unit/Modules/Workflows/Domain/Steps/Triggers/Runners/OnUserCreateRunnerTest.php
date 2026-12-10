<?php

/**
 * Unit tests for the new-user workflow trigger runner.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace {
    if (! class_exists('WP_User')) {
        /**
         * Minimal user object for unit tests that have no WordPress.
         */
        class WP_User
        {
            /**
             * @var int
             */
            public $ID;

            /**
             * @var array<int, string>
             */
            public $roles;
        }
    }

    if (! function_exists('get_userdata')) {
        /**
         * @param int|string $userId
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
}

namespace unit\Modules\Workflows\Domain\Steps\Triggers\Runners {

    use Codeception\Test\Unit;
    use PublishPress\Future\Core\HookableInterface;
    use PublishPress\Future\Framework\Logger\LoggerInterface;
    use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Runners\OnUserCreateRunner;
    use PublishPress\Future\Modules\Workflows\HooksAbstract;
    use PublishPress\Future\Modules\Workflows\Interfaces\ExecutionContextInterface;
    use PublishPress\Future\Modules\Workflows\Interfaces\StepProcessorInterface;
    use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowExecutionSafeguardInterface;

    /**
     * Records action callbacks so a test can fire them.
     */
    class RecordingHooks implements HookableInterface
    {
        /**
         * @var array<int, array{name: string, callback: callable, priority: int, acceptedArgs: int}>
         */
        public $actions = [];

        /**
         * @param string $actionName
         * @param callable $callback
         * @param int $priority
         * @param int $acceptedArgs
         * @return bool
         */
        public function addAction($actionName, $callback, $priority = 10, $acceptedArgs = 1)
        {
            $this->actions[] = [
                'name' => $actionName,
                'callback' => $callback,
                'priority' => $priority,
                'acceptedArgs' => $acceptedArgs,
            ];

            return true;
        }

        /**
         * @param string $actionName
         * @param array<int, mixed> $args
         */
        public function invoke(string $actionName, array $args = []): void
        {
            foreach ($this->actions as $action) {
                if ($action['name'] !== $actionName) {
                    continue;
                }

                ($action['callback'])(...$args);
            }
        }

        public function countAction(string $actionName): int
        {
            $count = 0;

            foreach ($this->actions as $action) {
                if ($action['name'] === $actionName) {
                    $count++;
                }
            }

            return $count;
        }

        /**
         * @param string $filterName
         * @param callable $callback
         * @param int $priority
         * @param int $acceptedArgs
         * @return bool
         */
        public function addFilter($filterName, $callback, $priority = 10, $acceptedArgs = 1)
        {
            unset($filterName, $callback, $priority, $acceptedArgs);

            return true;
        }

        /**
         * @param string $filterName
         * @param mixed $valueToBeFiltered
         * @param mixed ...$args
         * @return mixed
         */
        public function applyFilters($filterName, $valueToBeFiltered, ...$args)
        {
            unset($filterName, $args);

            return $valueToBeFiltered;
        }

        /**
         * @param string $actionName
         * @param mixed ...$args
         * @return mixed
         */
        public function doAction($actionName, ...$args)
        {
            unset($actionName, $args);

            return null;
        }

        /**
         * @param string $pluginFile
         * @param callable $callback
         */
        public static function registerActivationHook($pluginFile, $callback)
        {
            unset($pluginFile, $callback);
        }

        /**
         * @param string $pluginFile
         * @param callable $callback
         */
        public static function registerDeactivationHook($pluginFile, $callback)
        {
            unset($pluginFile, $callback);
        }

        public function ksesRemoveFilters()
        {
        }

        /**
         * @param string $filterName
         * @param callable $callback
         * @param int $priority
         */
        public function removeFilter($filterName, $callback, $priority = 10)
        {
            unset($filterName, $callback, $priority);
        }

        /**
         * @param string $actionName
         * @param callable $callback
         * @param int $priority
         */
        public function removeAction($actionName, $callback, $priority = 10)
        {
            unset($actionName, $callback, $priority);
        }
    }

    /**
     * @since 4.12.0
     */
    class OnUserCreateRunnerTest extends Unit
    {
        /**
         * @var array<int, \WP_User>
         */
        public static $users = [];

        /**
         * @var array
         */
        private $step = [
            'node' => [
                'id' => 'onUserCreate1',
                'data' => [
                    'slug' => 'onUserCreate1',
                ],
            ],
        ];

        protected function _before()
        {
            self::$users = [];
        }

        public function test_should_register_user_hooks_and_not_shutdown_on_setup()
        {
            $hooks = new RecordingHooks();
            $runner = $this->createRunner($hooks, []);

            $runner->setup(15, $this->step);

            $this->assertSame(1, $hooks->countAction(HooksAbstract::ACTION_USER_REGISTER));
            $this->assertSame(1, $hooks->countAction(HooksAbstract::ACTION_REST_AFTER_INSERT_USER));
            $this->assertSame(0, $hooks->countAction(HooksAbstract::ACTION_SHUTDOWN));
            $this->assertSame(20, $hooks->actions[0]['priority']);
            $this->assertSame(1, $hooks->actions[0]['acceptedArgs']);
            $this->assertSame(10, $hooks->actions[1]['priority']);
            $this->assertSame(3, $hooks->actions[1]['acceptedArgs']);
        }

        public function test_should_register_shutdown_once_for_non_rest_registrations()
        {
            $hooks = new RecordingHooks();
            $runner = $this->createRunner($hooks, []);
            $runner->setup(15, $this->step);

            $hooks->invoke(HooksAbstract::ACTION_USER_REGISTER, [10]);
            $hooks->invoke(HooksAbstract::ACTION_USER_REGISTER, [11]);

            $this->assertSame(1, $hooks->countAction(HooksAbstract::ACTION_SHUTDOWN));
            $shutdown = $hooks->actions[2];
            $this->assertSame(20, $shutdown['priority']);
            $this->assertSame(0, $shutdown['acceptedArgs']);
        }

        public function test_should_register_shutdown_and_run_once_for_user_register_without_rest_after_insert()
        {
            $hooks = new RecordingHooks();
            $stepProcessor = $this->createStepProcessor(
                [
                    'userQuery' => [
                        'userRole' => ['customer'],
                    ],
                ],
                $this->once()
            );
            $runner = $this->createRunner($hooks, [], $stepProcessor);
            $runner->setup(15, $this->step);

            $this->storeUser(10, ['customer']);
            $hooks->invoke(HooksAbstract::ACTION_USER_REGISTER, [10]);

            $this->assertSame(1, $hooks->countAction(HooksAbstract::ACTION_SHUTDOWN));

            $hooks->invoke(HooksAbstract::ACTION_SHUTDOWN);
        }

        public function test_should_register_shutdown_only_when_rest_insert_creates_a_user()
        {
            $hooks = new RecordingHooks();
            $runner = $this->createRunner($hooks, []);
            $runner->setup(15, $this->step);

            $user = $this->storeUser(21, []);

            $hooks->invoke(HooksAbstract::ACTION_REST_AFTER_INSERT_USER, [$user, null, false]);
            $this->assertSame(0, $hooks->countAction(HooksAbstract::ACTION_SHUTDOWN));

            $hooks->invoke(HooksAbstract::ACTION_REST_AFTER_INSERT_USER, [$user, null, true]);
            $this->assertSame(1, $hooks->countAction(HooksAbstract::ACTION_SHUTDOWN));
        }

        public function test_should_run_when_roles_are_assigned_after_user_register()
        {
            $hooks = new RecordingHooks();
            $stepProcessor = $this->createStepProcessor(
                [
                    'userQuery' => [
                        'userRole' => ['editor'],
                    ],
                ],
                $this->once()
            );
            $runner = $this->createRunner($hooks, [], $stepProcessor);
            $runner->setup(15, $this->step);

            $user = $this->storeUser(31, []);
            $hooks->invoke(HooksAbstract::ACTION_USER_REGISTER, [31]);

            $user->roles = ['editor'];
            $hooks->invoke(HooksAbstract::ACTION_SHUTDOWN);
        }

        public function test_should_not_run_when_user_roles_do_not_match_the_filter()
        {
            $hooks = new RecordingHooks();
            $stepProcessor = $this->createStepProcessor(
                [
                    'userQuery' => [
                        'userRole' => ['editor'],
                    ],
                ],
                $this->never()
            );
            $runner = $this->createRunner($hooks, [], $stepProcessor);
            $runner->setup(15, $this->step);

            $this->storeUser(32, ['subscriber']);
            $hooks->invoke(HooksAbstract::ACTION_USER_REGISTER, [32]);
            $hooks->invoke(HooksAbstract::ACTION_SHUTDOWN);
        }

        public function test_should_run_for_any_role_when_selected_roles_are_empty()
        {
            $hooks = new RecordingHooks();
            $stepProcessor = $this->createStepProcessor(
                [
                    'userQuery' => [
                        'userRole' => [],
                    ],
                ],
                $this->once()
            );
            $runner = $this->createRunner($hooks, [], $stepProcessor);
            $runner->setup(15, $this->step);

            $this->storeUser(33, ['subscriber']);
            $hooks->invoke(HooksAbstract::ACTION_USER_REGISTER, [33]);
            $hooks->invoke(HooksAbstract::ACTION_SHUTDOWN);
        }

        public function test_should_run_once_when_the_same_user_id_is_queued_twice()
        {
            $hooks = new RecordingHooks();
            $stepProcessor = $this->createStepProcessor(
                [
                    'userQuery' => [
                        'userRole' => [],
                    ],
                ],
                $this->once()
            );
            $runner = $this->createRunner($hooks, [], $stepProcessor);
            $runner->setup(15, $this->step);

            $this->storeUser(34, ['subscriber']);
            $hooks->invoke(HooksAbstract::ACTION_USER_REGISTER, [34]);
            $hooks->invoke(HooksAbstract::ACTION_USER_REGISTER, [34]);
            $hooks->invoke(HooksAbstract::ACTION_SHUTDOWN);
        }

        public function test_should_run_once_when_user_register_and_rest_insert_queue_the_same_user()
        {
            $hooks = new RecordingHooks();
            $stepProcessor = $this->createStepProcessor(
                [
                    'userQuery' => [
                        'userRole' => ['customer'],
                    ],
                ],
                $this->once()
            );
            $runner = $this->createRunner($hooks, [], $stepProcessor);
            $runner->setup(15, $this->step);

            $user = $this->storeUser(40, ['customer']);
            $hooks->invoke(HooksAbstract::ACTION_USER_REGISTER, [40]);
            $hooks->invoke(HooksAbstract::ACTION_REST_AFTER_INSERT_USER, [$user, null, true]);

            $this->assertSame(1, $hooks->countAction(HooksAbstract::ACTION_SHUTDOWN));
            $hooks->invoke(HooksAbstract::ACTION_SHUTDOWN);
        }

        /**
         * @param array<int, string> $roles
         */
        private function storeUser(int $userId, array $roles): \WP_User
        {
            $user = new \WP_User();
            $user->ID = $userId;
            $user->roles = $roles;
            self::$users[$userId] = $user;

            return $user;
        }

        /**
         * @param array<string, mixed> $settings
         */
        private function createRunner(
            RecordingHooks $hooks,
            array $settings,
            ?StepProcessorInterface $stepProcessor = null
        ): OnUserCreateRunner {
            if ($stepProcessor === null) {
                $stepProcessor = $this->createStepProcessor($settings, $this->any());
            }

            $logger = $this->createMock(LoggerInterface::class);
            $executionContext = $this->createMock(ExecutionContextInterface::class);
            $executionSafeguard = $this->createMock(WorkflowExecutionSafeguardInterface::class);
            $executionSafeguard->method('preventDuplicateExecution')->willReturn(false);
            $executionSafeguard->method('generateUniqueExecutionIdentifier')->willReturn('execution-id');

            return new OnUserCreateRunner(
                $hooks,
                $stepProcessor,
                $logger,
                $executionContext,
                $executionSafeguard
            );
        }

        /**
         * @param array<string, mixed> $settings
         * @param \PHPUnit\Framework\MockObject\Rule\InvocationOrder $executeExpectation
         */
        private function createStepProcessor(
            array $settings,
            $executeExpectation
        ): StepProcessorInterface {
            $stepProcessor = $this->createMock(StepProcessorInterface::class);
            $stepProcessor->method('getSlugFromStep')->willReturn('onUserCreate1');
            $stepProcessor->method('getNodeSettings')->willReturn($settings);
            $stepProcessor->expects($executeExpectation)->method('executeSafelyWithErrorHandling');

            return $stepProcessor;
        }
    }
}
