import { FullscreenMode } from "@wordpress/interface";
import { WorkflowEditorInterface } from "./interface";
import { useSelect } from "@wordpress/data";
import { useEffect } from "@wordpress/element";
import { PluginArea } from '@wordpress/plugins';
import { addBodyClasses, removeBodyClasses } from "../../utils";
import { store as editorStore } from "../editor-store";
import { store as workflowStore } from "../workflow-store";
import { ReactFlowProvider } from "reactflow";
import { KeyboardShortcuts } from "../keyboard-shortcuts";
import {
    FEATURE_FULLSCREEN_MODE,
    FEATURE_INSERTER,
    FEATURE_AI_ASSISTANT,
    FEATURE_WELCOME_GUIDE
} from "../../constants";
import { InserterSidebar } from "../secondary-sidebar/inserter-sidebar";
import { AiAssistantSidebar, AiChatProvider } from "../ai-chat";
import classnames from 'classnames';
import { SlotFillProvider } from "@wordpress/components";
import { SettingsSidebar } from "../settings-sidebar/settings-sidebar";
import WelcomeGuide from "../welcome-guide";
import LoadingMessage from "../loading-message";
import { useIsPro, ProFeaturesProvider } from "../../contexts/pro-context";

export function WorkflowEditorLayout() {
    const {
        isFullscreenActive,
        isInserterOpened,
        isAiAssistantOpened,
        isWelcomeGuideActive,
        isLoadingWorkflow,
        isCreatingWorkflow,
    } = useSelect((select) => {
        return {
            isFullscreenActive: select(editorStore).isFeatureActive(FEATURE_FULLSCREEN_MODE),
            isInserterOpened: select(editorStore).isFeatureActive(FEATURE_INSERTER),
            isAiAssistantOpened: select(editorStore).isFeatureActive(FEATURE_AI_ASSISTANT),
            isWelcomeGuideActive: select(editorStore).isFeatureActive(FEATURE_WELCOME_GUIDE),
            isLoadingWorkflow: select(workflowStore).isLoadingWorkflow(),
            isCreatingWorkflow: select(workflowStore).isCreatingWorkflow(),
        }
    });

    const className = classnames('edit-post-layout editor-editor-interface', {
        'is-inserter-opened': isInserterOpened || isAiAssistantOpened,
    });

    const isPro = useIsPro();

    useEffect(() => {
        const bodyClasses = ['workflow-editor'];

        bodyClasses.push(
            isPro ? 'is-pro' : 'is-free'
        );

        addBodyClasses(bodyClasses);

        return () => {
            removeBodyClasses(bodyClasses);
        }
    }, []);

    const secondarySidebar = () => {
        if (isAiAssistantOpened) {
            return <AiAssistantSidebar />;
        }

        if (isInserterOpened) {
            return <InserterSidebar />;
        }

        return null;
    };

    return (
        <SlotFillProvider>
            <ReactFlowProvider>
                <ProFeaturesProvider>
                  <AiChatProvider>
                    <FullscreenMode isActive={isFullscreenActive} />
                    <KeyboardShortcuts />
                    <SettingsSidebar />
                    {(isLoadingWorkflow || isCreatingWorkflow) && <LoadingMessage />}

                    <WorkflowEditorInterface
                        className={className}
                        secondarySidebar={secondarySidebar}
                    />
                    {isWelcomeGuideActive && (
                        <WelcomeGuide />
                    )}
                  </AiChatProvider>
                </ProFeaturesProvider>
            </ReactFlowProvider>

            <PluginArea scope="future-workflow-editor" />
        </SlotFillProvider>
    );
}
