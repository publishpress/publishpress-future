import { useState, useCallback } from '@wordpress/element';
import { useSelect, dispatch } from '@wordpress/data';
import {
    Button,
    Modal,
    TextareaControl,
    ToolbarItem,
    Notice,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { symbol } from '@wordpress/icons';
import { store as workflowStore } from '../workflow-store';
import { NODE_TYPE_PLACEHOLDER } from '../../constants';

const {
    apiUrl,
    nonce,
    connectorsAdminUrl,
    isAiTextGenerationAvailable,
    workflowId,
} = window.futureWorkflowEditor;

const editorUrl = (value) => {
    if (typeof value !== 'string' || value === '') {
        return '';
    }

    let url;

    try {
        url = new URL(value, window.location.origin);
    } catch (error) {
        return '';
    }

    if (url.origin !== window.location.origin) {
        return '';
    }

    if (url.searchParams.get('page') !== 'future_workflow_editor') {
        return '';
    }

    if (!/^[1-9][0-9]*$/.test(url.searchParams.get('workflow') || '')) {
        return '';
    }

    return url.href;
};

export function WorkflowAiDraftToolbarButton({ showIconLabels, isLoadingWorkflow, preventDefault }) {
    const [isPromptOpen, setIsPromptOpen] = useState(false);
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);
    const [description, setDescription] = useState('');
    const [isGenerating, setIsGenerating] = useState(false);
    const [pendingDescription, setPendingDescription] = useState('');

    const nodes = useSelect((select) => select(workflowStore).getNodes(), []);

    const hasCanvasSteps = nodes.some(
        (node) => node?.data?.elementaryType !== NODE_TYPE_PLACEHOLDER
    );

    const runCreate = useCallback(async (promptText) => {
        setIsGenerating(true);

        const requestData = {
            description: promptText,
        };

        if (workflowId > 0) {
            requestData.workflow_id = workflowId;
        }

        try {
            const result = await apiFetch({
                path: `${apiUrl}/workflows/ai-draft`,
                method: 'POST',
                headers: {
                    'X-WP-Nonce': nonce,
                },
                data: requestData,
            });

            const validatedEditUrl = editorUrl(result?.editUrl);

            if (validatedEditUrl === '') {
                throw new Error(
                    __('The workflow draft could not be created.', 'post-expirator')
                );
            }

            window.location.assign(validatedEditUrl);
        } catch (error) {
            const message = error?.message
                || __('Unable to generate a workflow draft. Please try again.', 'post-expirator');

            dispatch('core/notices').createErrorNotice(message, {
                isDismissible: true,
            });

            setIsGenerating(false);
            setIsConfirmOpen(false);
            setPendingDescription('');
        }
    }, []);

    const startGeneration = useCallback((promptText) => {
        const trimmed = promptText.trim();

        if (trimmed === '') {
            return;
        }

        if (hasCanvasSteps) {
            setPendingDescription(trimmed);
            setIsPromptOpen(false);
            setIsConfirmOpen(true);

            return;
        }

        runCreate(trimmed);
    }, [hasCanvasSteps, runCreate]);

    const onOpenPrompt = useCallback((event) => {
        preventDefault(event);
        setIsPromptOpen(true);
    }, [preventDefault]);

    const aiConfigured = Boolean(isAiTextGenerationAvailable);

    return (
        <>
            <ToolbarItem
                as={Button}
                className="edit-post-header-toolbar__ai-draft"
                onMouseDown={preventDefault}
                onClick={onOpenPrompt}
                icon={symbol}
                label={__('Create with AI', 'post-expirator')}
                showTooltip={!showIconLabels}
                disabled={isLoadingWorkflow || isGenerating}
            >
                {showIconLabels && __('Create with AI', 'post-expirator')}
            </ToolbarItem>

            {isPromptOpen && (
                <Modal
                    title={__('Create with AI', 'post-expirator')}
                    onRequestClose={() => {
                        if (!isGenerating) {
                            setIsPromptOpen(false);
                        }
                    }}
                    className="future-workflow-ai-draft-modal"
                >
                    {!aiConfigured && (
                        <Notice status="warning" isDismissible={false}>
                            {__(
                                'Configure an AI text generation connector in PublishPress Connectors before creating workflows with AI.',
                                'post-expirator'
                            )}
                            {' '}
                            <a href={connectorsAdminUrl}>
                                {__('Open Connectors', 'post-expirator')}
                            </a>
                        </Notice>
                    )}
                    <TextareaControl
                        label={__('Describe the workflow you want', 'post-expirator')}
                        help={__(
                            'Example: When a post is published, wait one day, then move it to draft.',
                            'post-expirator'
                        )}
                        value={description}
                        onChange={setDescription}
                        rows={5}
                        disabled={isGenerating}
                    />
                    <div className="future-workflow-ai-draft-modal__actions">
                        <Button
                            variant="secondary"
                            onClick={() => setIsPromptOpen(false)}
                            disabled={isGenerating}
                        >
                            {__('Cancel', 'post-expirator')}
                        </Button>
                        <Button
                            variant="primary"
                            onClick={() => startGeneration(description)}
                            isBusy={isGenerating}
                            disabled={isGenerating || description.trim() === '' || !aiConfigured}
                        >
                            {__('Create', 'post-expirator')}
                        </Button>
                    </div>
                </Modal>
            )}

            {isConfirmOpen && (
                <Modal
                    title={__('Replace current workflow?', 'post-expirator')}
                    onRequestClose={() => {
                        if (!isGenerating) {
                            setIsConfirmOpen(false);
                            setPendingDescription('');
                            setIsPromptOpen(true);
                        }
                    }}
                >
                    <p>
                        {__(
                            'This will replace the steps on the canvas with a new AI-generated draft saved as a disabled workflow.',
                            'post-expirator'
                        )}
                    </p>
                    <div className="future-workflow-ai-draft-modal__actions">
                        <Button
                            variant="secondary"
                            onClick={() => {
                                setIsConfirmOpen(false);
                                setPendingDescription('');
                                setIsPromptOpen(true);
                            }}
                            disabled={isGenerating}
                        >
                            {__('Cancel', 'post-expirator')}
                        </Button>
                        <Button
                            variant="primary"
                            isDestructive
                            onClick={() => runCreate(pendingDescription)}
                            isBusy={isGenerating}
                            disabled={isGenerating}
                        >
                            {__('Replace workflow', 'post-expirator')}
                        </Button>
                    </div>
                </Modal>
            )}
        </>
    );
}