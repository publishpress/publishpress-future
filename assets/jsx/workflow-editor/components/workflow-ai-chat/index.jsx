import { useState, useCallback, useRef, useEffect, createPortal } from '@wordpress/element';
import { useSelect, useDispatch, dispatch } from '@wordpress/data';
import {
    Button,
    CheckboxControl,
    Modal,
    TextareaControl,
    ToolbarItem,
    Notice,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import {
    humanizeAiDraftFetchError,
    postWorkflowAiDraft,
} from '../../../utils/workflow-ai-draft-api';
import { storeAiDraftHydrate } from '../../../utils/workflow-ai-draft-hydrate';
import { symbol, closeSmall, chevronDown, chevronUp } from '@wordpress/icons';
import { store as workflowStore } from '../workflow-store';

const {
    apiUrl,
    nonce,
    connectorsAdminUrl,
    isAiTextGenerationAvailable,
    workflowId,
    aiDraftDebugEnabled,
} = window.futureWorkflowEditor;

const INITIAL_ASSISTANT = __(
    'Describe a new workflow, or ask me to change or fix the steps on the canvas.',
    'post-expirator'
);

const PANEL_MARGIN = 16;
const PANEL_DEFAULT_WIDTH = 400;
const PANEL_DEFAULT_HEIGHT = 480;
const PANEL_MIN_WIDTH = 280;
const PANEL_MIN_HEIGHT = 220;

const getAdminBarOffset = () => {
    const adminBar = document.getElementById('wpadminbar');

    return adminBar ? adminBar.offsetHeight : 0;
};

const clampPanelPosition = (left, top, width, height) => {
    const adminTop = getAdminBarOffset();
    const margin = 8;
    const maxLeft = window.innerWidth - width - margin;
    const maxTop = window.innerHeight - height - margin;

    return {
        left: Math.max(margin, Math.min(left, maxLeft)),
        top: Math.max(adminTop + margin, Math.min(top, maxTop)),
    };
};

const clampPanelSize = (width, height, left, top) => {
    const adminTop = getAdminBarOffset();
    const margin = 8;
    const maxWidth = window.innerWidth - left - margin;
    const maxHeight = window.innerHeight - top - margin;

    return {
        width: Math.max(PANEL_MIN_WIDTH, Math.min(width, maxWidth)),
        height: Math.max(PANEL_MIN_HEIGHT, Math.min(height, maxHeight)),
    };
};

const defaultPanelPosition = (width, height) => {
    return clampPanelPosition(
        window.innerWidth - width - PANEL_MARGIN,
        window.innerHeight - height - PANEL_MARGIN,
        width,
        height
    );
};

const isPluginDebugEnabled = () => (
    aiDraftDebugEnabled === true
    || aiDraftDebugEnabled === 1
    || aiDraftDebugEnabled === '1'
);

const readAiDebug = (result, err) => {
    if (result && result.aiDebug) {
        return result.aiDebug;
    }

    if (err && err.data && err.data.aiDebug) {
        return err.data.aiDebug;
    }

    return null;
};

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

const hasApplicableFlow = (result) => (
    result?.flow && Array.isArray(result.flow.nodes) && result.flow.nodes.length > 0
);

export function WorkflowAiDraftToolbarButton({ showIconLabels, isLoadingWorkflow, preventDefault }) {
    const [isChatOpen, setIsChatOpen] = useState(false);
    const [isMinimized, setIsMinimized] = useState(false);
    const [input, setInput] = useState('');
    const [messages, setMessages] = useState([
        { role: 'assistant', text: INITIAL_ASSISTANT },
    ]);
    const [isGenerating, setIsGenerating] = useState(false);
    const [includeAiDebug, setIncludeAiDebug] = useState(false);
    const [aiDebugPayload, setAiDebugPayload] = useState(null);
    const [panelPosition, setPanelPosition] = useState(null);
    const [panelSize, setPanelSize] = useState({
        width: PANEL_DEFAULT_WIDTH,
        height: PANEL_DEFAULT_HEIGHT,
    });
    const messagesEndRef = useRef(null);
    const chatPanelRef = useRef(null);
    const dragSessionRef = useRef(null);
    const resizeSessionRef = useRef(null);
    const showAiDebugOption = isPluginDebugEnabled();

    const storeWorkflowId = useSelect(
        (select) => parseInt(select(workflowStore).getWorkflow()?.id, 10) || 0,
        []
    );

    const { applyAiDraftToEditor } = useDispatch(workflowStore);

    const resolveWorkflowIdForRequest = useCallback(() => {
        const fromWindow = parseInt(workflowId, 10) || 0;

        if (fromWindow > 0) {
            return fromWindow;
        }

        return storeWorkflowId;
    }, [storeWorkflowId]);

    const aiConfigured = Boolean(isAiTextGenerationAvailable);

    const scrollMessages = useCallback(() => {
        messagesEndRef.current?.scrollIntoView?.({ behavior: 'smooth' });
    }, []);

    useEffect(() => {
        if (isChatOpen && !isMinimized) {
            scrollMessages();
        }
    }, [messages, isChatOpen, isMinimized, scrollMessages]);

    const appendMessage = useCallback((message) => {
        setMessages((prev) => [...prev, message]);
    }, []);

    const sendMessage = useCallback(async () => {
        const trimmed = input.trim();

        if (trimmed === '' || isGenerating || !aiConfigured) {
            return;
        }

        setInput('');
        appendMessage({ role: 'user', text: trimmed });
        setIsGenerating(true);
        setAiDebugPayload(null);

        const requestData = {
            description: trimmed,
            apply_in_editor: true,
        };

        const activeWorkflowId = resolveWorkflowIdForRequest();

        if (activeWorkflowId > 0) {
            requestData.workflow_id = activeWorkflowId;
        }

        if (showAiDebugOption && includeAiDebug) {
            requestData.debug = true;
        }

        try {
            const result = await postWorkflowAiDraft({
                path: `${apiUrl}/workflows/ai-draft`,
                nonce,
                data: requestData,
            });

            const aiDebug = readAiDebug(result, null);

            if (aiDebug) {
                setAiDebugPayload(aiDebug);

                if (hasApplicableFlow(result)) {
                    applyAiDraftToEditor(result);
                }

                appendMessage({
                    role: 'assistant',
                    text: __(
                        'Debug mode: review the payload below. The canvas was updated when this workflow is already open.',
                        'post-expirator'
                    ),
                });
                setIsGenerating(false);

                return;
            }

            if (!hasApplicableFlow(result)) {
                throw new Error(
                    __('The workflow draft could not be applied.', 'post-expirator')
                );
            }

            const savedId = result?.id ? parseInt(result.id, 10) : 0;
            const validatedEditUrl = editorUrl(result?.editUrl);
            const wasOnEditor = window.location.search.includes('page=future_workflow_editor');

            if (savedId > 0 && wasOnEditor) {
                applyAiDraftToEditor(result);
            } else if (validatedEditUrl !== '') {
                storeAiDraftHydrate(result);
                window.location.assign(validatedEditUrl);

                return;
            } else {
                applyAiDraftToEditor(result);
            }

            appendMessage({
                role: 'assistant',
                text: __(
                    'Workflow updated on the canvas and saved as a draft. Review the steps, then enable the workflow when ready.',
                    'post-expirator'
                ),
            });
        } catch (error) {
            const aiDebug = readAiDebug(null, error);

            if (aiDebug) {
                setAiDebugPayload(aiDebug);
            }

            const message = humanizeAiDraftFetchError(
                error,
                __('Unable to generate a workflow draft. Please try again.', 'post-expirator')
            );

            appendMessage({ role: 'error', text: message });

            dispatch('core/notices').createErrorNotice(message, {
                isDismissible: true,
            });
        } finally {
            setIsGenerating(false);
        }
    }, [
        aiConfigured,
        appendMessage,
        includeAiDebug,
        input,
        isGenerating,
        applyAiDraftToEditor,
        resolveWorkflowIdForRequest,
        showAiDebugOption,
    ]);

    const ensurePanelPosition = useCallback(() => {
        setPanelPosition((current) => {
            if (current !== null) {
                return current;
            }

            return defaultPanelPosition(panelSize.width, panelSize.height);
        });
    }, [panelSize.height, panelSize.width]);

    const onToggleChat = useCallback((event) => {
        preventDefault(event);
        setIsChatOpen((open) => {
            if (!open) {
                ensurePanelPosition();
            }

            return !open;
        });
        setIsMinimized(false);
    }, [ensurePanelPosition, preventDefault]);

    const onHeaderPointerDown = useCallback((event) => {
        if (event.button !== 0 || event.target.closest('button')) {
            return;
        }

        ensurePanelPosition();

        const position = panelPosition ?? defaultPanelPosition(panelSize.width, panelSize.height);

        dragSessionRef.current = {
            pointerId: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            originLeft: position.left,
            originTop: position.top,
        };

        event.currentTarget.setPointerCapture(event.pointerId);
        event.preventDefault();
    }, [ensurePanelPosition, panelPosition, panelSize.height, panelSize.width]);

    const onHeaderPointerMove = useCallback((event) => {
        const session = dragSessionRef.current;

        if (!session || session.pointerId !== event.pointerId) {
            return;
        }

        const left = session.originLeft + (event.clientX - session.startX);
        const top = session.originTop + (event.clientY - session.startY);
        const height = isMinimized ? (chatPanelRef.current?.offsetHeight ?? 48) : panelSize.height;

        setPanelPosition(clampPanelPosition(left, top, panelSize.width, height));
    }, [isMinimized, panelSize.height, panelSize.width]);

    const onHeaderPointerUp = useCallback((event) => {
        const session = dragSessionRef.current;

        if (!session || session.pointerId !== event.pointerId) {
            return;
        }

        dragSessionRef.current = null;

        if (event.currentTarget.hasPointerCapture(event.pointerId)) {
            event.currentTarget.releasePointerCapture(event.pointerId);
        }
    }, []);

    const onResizePointerDown = useCallback((event) => {
        if (event.button !== 0 || isMinimized) {
            return;
        }

        ensurePanelPosition();

        const position = panelPosition ?? defaultPanelPosition(panelSize.width, panelSize.height);

        resizeSessionRef.current = {
            pointerId: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            startWidth: panelSize.width,
            startHeight: panelSize.height,
            originLeft: position.left,
            originTop: position.top,
        };

        event.currentTarget.setPointerCapture(event.pointerId);
        event.stopPropagation();
        event.preventDefault();
    }, [
        ensurePanelPosition,
        isMinimized,
        panelPosition,
        panelSize.height,
        panelSize.width,
    ]);

    const onResizePointerMove = useCallback((event) => {
        const session = resizeSessionRef.current;

        if (!session || session.pointerId !== event.pointerId) {
            return;
        }

        const nextWidth = session.startWidth + (event.clientX - session.startX);
        const nextHeight = session.startHeight + (event.clientY - session.startY);
        const clamped = clampPanelSize(
            nextWidth,
            nextHeight,
            session.originLeft,
            session.originTop
        );

        setPanelSize(clamped);
        setPanelPosition(
            clampPanelPosition(
                session.originLeft,
                session.originTop,
                clamped.width,
                clamped.height
            )
        );
    }, []);

    const onResizePointerUp = useCallback((event) => {
        const session = resizeSessionRef.current;

        if (!session || session.pointerId !== event.pointerId) {
            return;
        }

        resizeSessionRef.current = null;

        if (event.currentTarget.hasPointerCapture(event.pointerId)) {
            event.currentTarget.releasePointerCapture(event.pointerId);
        }
    }, []);

    const onKeyDownComposer = useCallback((event) => {
        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            sendMessage();
        }
    }, [sendMessage]);

    const panelStyle = panelPosition
        ? {
            left: panelPosition.left,
            top: panelPosition.top,
            width: panelSize.width,
            height: isMinimized ? undefined : panelSize.height,
        }
        : {
            right: PANEL_MARGIN,
            bottom: PANEL_MARGIN,
            width: panelSize.width,
            height: isMinimized ? undefined : panelSize.height,
        };

    const chatPanel = isChatOpen ? (
        <div
            ref={chatPanelRef}
            className={
                `future-workflow-ai-chat${
                    isMinimized ? ' future-workflow-ai-chat--minimized' : ''
                }`
            }
            style={panelStyle}
            role="dialog"
            aria-label={__('Workflow Assistant', 'post-expirator')}
        >
            <div
                className="future-workflow-ai-chat__header"
                onPointerDown={onHeaderPointerDown}
                onPointerMove={onHeaderPointerMove}
                onPointerUp={onHeaderPointerUp}
                onPointerCancel={onHeaderPointerUp}
            >
                <p className="future-workflow-ai-chat__title">
                    {__('Workflow Assistant', 'post-expirator')}
                </p>
                <div className="future-workflow-ai-chat__header-actions">
                    <Button
                        icon={isMinimized ? chevronUp : chevronDown}
                        label={
                            isMinimized
                                ? __('Expand chat', 'post-expirator')
                                : __('Minimize chat', 'post-expirator')
                        }
                        onClick={() => setIsMinimized((value) => !value)}
                        size="small"
                    />
                    <Button
                        icon={closeSmall}
                        label={__('Close chat', 'post-expirator')}
                        onClick={() => setIsChatOpen(false)}
                        size="small"
                    />
                </div>
            </div>
            {!isMinimized && (
                <div className="future-workflow-ai-chat__body">
                    {!aiConfigured && (
                        <Notice status="warning" isDismissible={false}>
                            {__(
                                'Configure an AI text generation connector in PublishPress Connectors before using Workflow Assistant.',
                                'post-expirator'
                            )}
                            {' '}
                            <a href={connectorsAdminUrl}>
                                {__('Open Connectors', 'post-expirator')}
                            </a>
                        </Notice>
                    )}
                    {showAiDebugOption && (
                        <CheckboxControl
                            label={__(
                                'Include AI debug (prompt and step catalog)',
                                'post-expirator'
                            )}
                            checked={includeAiDebug}
                            onChange={setIncludeAiDebug}
                        />
                    )}
                    <div
                        className="future-workflow-ai-chat__messages"
                        aria-live="polite"
                    >
                        {messages.map((entry, index) => (
                            <p
                                key={`${entry.role}-${index}`}
                                className={
                                    `future-workflow-ai-chat__message future-workflow-ai-chat__message--${entry.role}`
                                }
                            >
                                <span className="future-workflow-ai-chat__message-label">
                                    {entry.role === 'user' && __('You', 'post-expirator')}
                                    {entry.role === 'assistant' && __('AI', 'post-expirator')}
                                    {entry.role === 'error' && __('Error', 'post-expirator')}
                                </span>
                                {entry.text}
                            </p>
                        ))}
                        <span ref={messagesEndRef} />
                    </div>
                    <div className="future-workflow-ai-chat__composer">
                        <TextareaControl
                            label={__('Message', 'post-expirator')}
                            hideLabelFromVision
                            help={__(
                                'Ctrl+Enter to send. Example: Fix the schedule so the delay uses the publish event.',
                                'post-expirator'
                            )}
                            value={input}
                            onChange={setInput}
                            onKeyDown={onKeyDownComposer}
                            rows={3}
                            disabled={isGenerating}
                        />
                    </div>
                    <div className="future-workflow-ai-chat__actions">
                        <Button
                            variant="primary"
                            onClick={sendMessage}
                            isBusy={isGenerating}
                            disabled={isGenerating || input.trim() === '' || !aiConfigured}
                            aria-busy={isGenerating}
                        >
                            {isGenerating
                                ? __('Generating…', 'post-expirator')
                                : __('Send', 'post-expirator')}
                        </Button>
                    </div>
                    <button
                        type="button"
                        className="future-workflow-ai-chat__resize-handle"
                        aria-label={__('Resize panel', 'post-expirator')}
                        onPointerDown={onResizePointerDown}
                        onPointerMove={onResizePointerMove}
                        onPointerUp={onResizePointerUp}
                        onPointerCancel={onResizePointerUp}
                    />
                </div>
            )}
        </div>
    ) : null;

    return (
        <>
            <ToolbarItem
                as={Button}
                className="edit-post-header-toolbar__ai-draft"
                onMouseDown={preventDefault}
                onClick={onToggleChat}
                icon={symbol}
                label={
                    isGenerating
                        ? __('Generating workflow…', 'post-expirator')
                        : __('Workflow Assistant', 'post-expirator')
                }
                showTooltip={!showIconLabels}
                disabled={isLoadingWorkflow || isGenerating}
                isBusy={isGenerating}
                aria-expanded={isChatOpen}
            >
                {showIconLabels
                    && (isGenerating
                        ? __('Generating workflow…', 'post-expirator')
                        : __('Workflow Assistant', 'post-expirator'))}
            </ToolbarItem>

            {typeof document !== 'undefined'
                && chatPanel
                && createPortal(chatPanel, document.body)}

            {aiDebugPayload && (
                <Modal
                    title={__('AI debug payload', 'post-expirator')}
                    onRequestClose={() => setAiDebugPayload(null)}
                    className="future-workflow-ai-draft-modal"
                >
                    <TextareaControl
                        label={__('JSON', 'post-expirator')}
                        value={JSON.stringify(aiDebugPayload, null, 2)}
                        onChange={() => {}}
                        rows={16}
                        help={__(
                            'Prompt, response schema, catalog summary, and model output.',
                            'post-expirator'
                        )}
                    />
                    <div className="future-workflow-ai-draft-modal__actions">
                        <Button
                            variant="secondary"
                            onClick={() => {
                                navigator.clipboard?.writeText(
                                    JSON.stringify(aiDebugPayload, null, 2)
                                );
                            }}
                        >
                            {__('Copy JSON', 'post-expirator')}
                        </Button>
                        <Button
                            variant="secondary"
                            onClick={() => setAiDebugPayload(null)}
                        >
                            {__('Close', 'post-expirator')}
                        </Button>
                    </div>
                </Modal>
            )}
        </>
    );
}