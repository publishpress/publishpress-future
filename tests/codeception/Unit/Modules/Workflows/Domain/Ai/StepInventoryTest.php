<?php

/**
 * Verify the model is told about every step type, and which ones it can build.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace unit\Modules\Workflows\Domain\Ai;

use Codeception\Test\Unit;
use PublishPress\Future\Modules\Workflows\Domain\Ai\StepInventory;
use PublishPress\Future\Modules\Workflows\Domain\Language\StepCatalog;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\ScheduleDelay;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions\SendEmail;
use PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions\OnPostPublish;

class StepInventoryTest extends Unit
{
    public function test_should_list_all_steps_and_mark_the_ones_the_language_cannot_build(): void
    {
        $catalog = (new StepCatalog())->build([new OnPostPublish(), new SendEmail()], true);
        $text = (new StepInventory())->describe(
            [new OnPostPublish(), new SendEmail(), new ScheduleDelay()],
            [['name' => 'post', 'label' => 'Post']],
            $catalog
        );
        $this->assertStringContainsString('Triggers:', $text);
        $this->assertStringContainsString('[post.published]', $text);
        $this->assertStringContainsString('[email.send]', $text);
        $this->assertStringContainsString('manual only', $text);
        $this->assertStringNotContainsString('[wait]', $text);
    }
}
