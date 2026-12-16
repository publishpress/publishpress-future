import { createRoot } from '@wordpress/element';
import { ScheduledStepsCleanupSettings } from './workflow-editor-settings/scheduled-steps-cleanup';
import { AiModelPicker } from './workflow-editor-settings/ai-model-picker';
import { AiAllowedModels } from './workflow-editor-settings/ai-allowed-models';

const {
    settingsTab
} = publishpressFutureSettingsAdvanced;

if ('advanced' === settingsTab) {
    const scheduledStepsCleanupContainer = document.getElementById('scheduled-steps-cleanup-settings');

    if (scheduledStepsCleanupContainer) {
        const root = createRoot(scheduledStepsCleanupContainer);
        root.render(<ScheduledStepsCleanupSettings />);
    }
    const modelPicker = document.getElementById('future-ai-workflow-model-picker');
    if (modelPicker) {
        createRoot(modelPicker).render(<AiModelPicker {...modelPicker.dataset} />);
    }
    const allowedModels = document.getElementById('future-ai-workflow-allowed-models');
    if (allowedModels) {
        createRoot(allowedModels).render(<AiAllowedModels {...allowedModels.dataset} />);
    }
}
