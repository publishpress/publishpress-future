<?php

/**
 * Unit tests for workflow list status labels.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace {
    if (! function_exists('get_current_screen')) {
        /**
         * @return object|null
         */
        function get_current_screen()
        {
            return $GLOBALS['pp_future_unit_current_screen'] ?? null;
        }
    }
}

namespace unit\Modules\Workflows\Controllers {

    use Codeception\Test\Feature\Stub;
    use Codeception\Test\Unit;
    use PublishPress\Future\Core\HookableInterface;
    use PublishPress\Future\Framework\Logger\LoggerInterface;
    use PublishPress\Future\Modules\Settings\SettingsFacade;
    use PublishPress\Future\Modules\Workflows\Controllers\WorkflowsList;
    use PublishPress\Future\Modules\Workflows\Interfaces\StepTypesModelInterface;
    use PublishPress\Future\Modules\Workflows\Module;

    /**
     * @since 4.13.0
     */
    class WorkflowsListStatusLabelsTest extends Unit
    {
        use Stub;

        /**
         * @since 4.13.0
         */
        protected function tearDown(): void
        {
            unset($GLOBALS['pp_future_unit_current_screen']);
            parent::tearDown();
        }

        /**
         * @since 4.13.0
         */
        public function test_should_remove_draft_state_on_the_workflow_list(): void
        {
            $this->setScreen('edit-' . Module::POST_TYPE_WORKFLOW);

            $states = $this->listController()->hideDraftPostState(
                ['draft' => 'Draft'],
                $this->post(Module::POST_TYPE_WORKFLOW)
            );

            $this->assertArrayNotHasKey('draft', $states);
        }

        /**
         * @since 4.13.0
         */
        public function test_should_keep_draft_state_off_the_workflow_list(): void
        {
            $this->setScreen('edit-post');

            $states = $this->listController()->hideDraftPostState(
                ['draft' => 'Draft'],
                $this->post(Module::POST_TYPE_WORKFLOW)
            );

            $this->assertSame(['draft' => 'Draft'], $states);
        }

        /**
         * @since 4.13.0
         */
        public function test_should_keep_draft_state_for_other_post_types(): void
        {
            $this->setScreen('edit-' . Module::POST_TYPE_WORKFLOW);

            $states = $this->listController()->hideDraftPostState(
                ['draft' => 'Draft'],
                $this->post('post')
            );

            $this->assertSame(['draft' => 'Draft'], $states);
        }

        /**
         * @since 4.13.0
         */
        public function test_should_rename_draft_and_publish_views(): void
        {
            $views = [
                'all' => '<a href="edit.php?post_type=ppfuture_workflow">All <span class="count">(11)</span></a>',
                'draft' => '<a href="edit.php?post_status=draft" class="current" aria-current="page">Entwürfe <span class="count">(11)</span></a>',
                'publish' => '<a href="edit.php?post_status=publish">Published <span class="count">(1)</span></a>',
            ];

            $renamed = $this->listController()->renameStatusViews($views);

            $this->assertSame($views['all'], $renamed['all']);
            $this->assertStringContainsString('post_status=draft', $renamed['draft']);
            $this->assertStringContainsString('>Inactive <span class="count">', $renamed['draft']);
            $this->assertStringNotContainsString('Entwürfe', $renamed['draft']);
            $this->assertStringContainsString('post_status=publish', $renamed['publish']);
            $this->assertStringContainsString('>Active <span class="count">', $renamed['publish']);
        }

        /**
         * @since 4.13.0
         */
        public function test_should_leave_a_view_without_a_count_span_unchanged(): void
        {
            $views = [
                'draft' => '<a href="edit.php?post_status=draft">Drafts</a>',
            ];

            $renamed = $this->listController()->renameStatusViews($views);

            $this->assertSame($views['draft'], $renamed['draft']);
        }

        /**
         * @since 4.13.0
         */
        private function listController(): WorkflowsList
        {
            return new WorkflowsList(
                $this->makeEmpty(HookableInterface::class),
                $this->makeEmpty(StepTypesModelInterface::class),
                $this->makeEmpty(LoggerInterface::class),
                $this->makeEmpty(SettingsFacade::class)
            );
        }

        /**
         * @since 4.13.0
         */
        private function post(string $postType): \stdClass
        {
            $post = new \stdClass();
            $post->post_type = $postType;

            return $post;
        }

        /**
         * @since 4.13.0
         */
        private function setScreen(string $id): void
        {
            $screen = new \stdClass();
            $screen->id = $id;
            $GLOBALS['pp_future_unit_current_screen'] = $screen;
        }
    }
}
