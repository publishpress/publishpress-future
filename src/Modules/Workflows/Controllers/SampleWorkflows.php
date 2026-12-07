<?php

namespace PublishPress\Future\Modules\Workflows\Controllers;

use PublishPress\Future\Framework\InitializableInterface;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\AddExtraCategoriesOneMonthAfterPublishing;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\ChangeStatusToDraftOneWeekAfterPublishing;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\DeletePostOneWeekAfterPublishing;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\NotifyWhenAPostIsUpdated;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\RemoveAllCategoriesOneWeekAfterPublishing;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\RemoveSelectedCategoriesOneWeekAfterPublishing;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\ReplaceAllCategoriesOneWeekAfterPublishing;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\StickPostOneWeekAfterPublishing;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\UnpublishAndChangeCategoryAfter15Days;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\UnpublishToDraftAfterAWeek;
use PublishPress\Future\Modules\Workflows\Controllers\Samples\UnstickPostOneWeekAfterPublishing;
use PublishPress\Future\Modules\Workflows\Models\WorkflowsModel;

\defined('ABSPATH') || exit;

class SampleWorkflows implements InitializableInterface
{
    public function __construct()
    {
    }

    public function initialize(): void
    {
        $this->checkSampleWorkflowsShouldBeCreated();
    }

    private function checkSampleWorkflowsShouldBeCreated(): void
    {
        $workflowsModel = new WorkflowsModel();

        if ($workflowsModel->hasCreatedSampleWorkflows()) {
            return;
        }

        $workflowsModel->createSampleWorkflows($this->getSamples());
    }

    /**
     * @return array<int, array{title: string, description: string, flow: string}>
     * @since 4.13.0
     */
    private function getSamples(): array
    {
        $samples = [];

        foreach ($this->sampleDefinitions() as $definition) {
            $samples[] = $definition->definition();
        }

        return $samples;
    }

    /**
     * @return array<int, \PublishPress\Future\Modules\Workflows\Interfaces\SampleDefinitionInterface>
     * @since 4.13.0
     */
    private function sampleDefinitions(): array
    {
        return [
            new NotifyWhenAPostIsUpdated(),
            new UnpublishToDraftAfterAWeek(),
            new UnpublishAndChangeCategoryAfter15Days(),
            new AddExtraCategoriesOneMonthAfterPublishing(),
            new ChangeStatusToDraftOneWeekAfterPublishing(),
            new DeletePostOneWeekAfterPublishing(),
            new RemoveAllCategoriesOneWeekAfterPublishing(),
            new RemoveSelectedCategoriesOneWeekAfterPublishing(),
            new ReplaceAllCategoriesOneWeekAfterPublishing(),
            new StickPostOneWeekAfterPublishing(),
            new UnstickPostOneWeekAfterPublishing(),
        ];
    }
}
