import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { useDispatch, useSelect, select } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { useReactFlow } from 'reactflow';
import { store as workflowStore } from '../workflow-store';
import { useAutoLayout } from '../flow-editor/auto-layout/hooks';
import { AUTO_LAYOUT_DIRECTION_DOWN } from '../flow-editor/auto-layout/constants';

// Ignore viewport and selection changes when checking whether a proposal is stale.
export const content = ({ title, description, flow }) => JSON.stringify({
    title, description,
    nodes: flow.nodes.map(({ id, type, data }) => ({ id, type, data: {
        name: data.name, version: data.version, slug: data.slug, settings: data.settings,
    } })),
    edges: flow.edges.map(({ source, target, sourceHandle, targetHandle }) => ({
        source, target, sourceHandle, targetHandle,
    })),
});
const snapshot = ({ title, description, flow }) => JSON.parse(JSON.stringify({ title, description, flow }));
const limit = (text) => text.slice(0, 2000);

const MODEL_STORAGE_KEY = 'futureAiChatModel';
const modelOptions = () => (Array.isArray(window.futureWorkflowEditor?.aiModels) ? window.futureWorkflowEditor.aiModels : []);
const initialModel = () => {
    const options = modelOptions();
    let stored = '';
    try {
        stored = window.localStorage.getItem(MODEL_STORAGE_KEY) || '';
    } catch (error) {
        stored = '';
    }
    return (options.find((option) => option.value === stored) || options.find((option) => option.isDefault)
        || options[0])?.value || '';
};

const AiChatContext = createContext(null);
export const useAiChat = () => useContext(AiChatContext);

/**
 * Holds the conversation so it survives closing and reopening the sidebar.
 * Proposals are never saved by the server; applying one only edits the unsaved editor state.
 */
export function AiChatProvider({ children }) {
    const [messages, setMessages] = useState([]);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [revert, setRevert] = useState(null);
    const [model, setModelState] = useState(initialModel);
    // The unsent message, kept here for this page only (never stored), so it survives closing the sidebar.
    const [draft, setDraft] = useState('');
    const controller = useRef(null);
    const nextId = useRef(1);
    const generation = useRef(0);
    const layoutTimer = useRef(null);
    const { applyAiWorkflow } = useDispatch(workflowStore);
    const { fitView } = useReactFlow();
    const applyAutoLayout = useAutoLayout();
    const workflow = useSelect((selectStore) => selectStore(workflowStore).getWorkflow(), []);
    const current = () => select(workflowStore).getWorkflow();

    useEffect(() => () => {
        controller.current?.abort();
        clearTimeout(layoutTimer.current);
    }, []);

    const add = useCallback((message) => {
        const entry = { id: nextId.current++, ...message };
        setMessages((previous) => [...previous, entry]);
        return entry.id;
    }, []);
    const update = (id, changes) => setMessages((previous) => previous.map(
        (message) => message.id === id ? { ...message, ...changes } : message
    ));

    const send = async (text) => {
        const description = limit(text.trim());
        if (busy || !description) return false;
        const base = current();
        // Earlier proposals are stale once a new request is made.
        setMessages((previous) => previous.map((message) => message.proposal?.status === 'pending'
            ? { ...message, proposal: { ...message.proposal, status: 'superseded' } } : message));
        // A proposal is sent as what it changed and what became of it, so the model can build on it.
        const history = messages.filter((message) => !message.local).slice(-10)
            .map(({ role, content: body, summary, proposal }) => ({
                role,
                content: limit(proposal ? `${summary || body} [${proposal.status}]` : body),
            }));
        const requestGeneration = generation.current;
        controller.current = new AbortController();
        setBusy(true);
        setError('');
        add({ role: 'user', content: description });
        try {
            const { apiUrl, nonce } = window.futureWorkflowEditor;
            const response = await apiFetch({
                path: `${apiUrl}/workflows/ai-chat`, method: 'POST',
                headers: { 'X-WP-Nonce': nonce },
                data: { description, workflow: base, messages: history, ...(model ? { model } : {}) },
                signal: controller.current.signal,
            });
            if (typeof response.reply === 'string') {
                add({ role: 'assistant', content: response.reply });
                return true;
            }
            add({
                role: 'assistant',
                content: limit(sprintf(
                    /* translators: 1: workflow title, 2: workflow description. */
                    __('Proposed workflow "%1$s": %2$s', 'post-expirator'), response.title, response.description || ''
                )),
                summary: typeof response.summary === 'string' ? response.summary : '',
                proposal: { workflow: response, base: content(base), status: 'pending' },
            });
            return true;
        } catch (failure) {
            if (requestGeneration !== generation.current) {
                // The conversation was reset while this request was running.
            } else if (failure.name === 'AbortError') {
                add({ role: 'assistant', local: true, content: __('Request cancelled.', 'post-expirator') });
            } else {
                setError(failure.message || __('AI request failed. Please try again.', 'post-expirator'));
            }
        } finally {
            setBusy(false);
        }
        // The request failed or was cancelled, so the caller keeps the user's text.
        return false;
    };

    const apply = (id) => {
        const message = messages.find((item) => item.id === id);
        if (!message?.proposal || message.proposal.status !== 'pending'
            || content(current()) !== message.proposal.base) return;
        const before = snapshot(current());
        applyAiWorkflow(message.proposal.workflow);
        setRevert({ before, applied: content(current()), id });
        update(id, { proposal: { ...message.proposal, status: 'applied' } });
        add({ role: 'assistant', local: true,
            content: __('Applied to the editor. Save the workflow when you are ready.', 'post-expirator') });
        // Layout needs the new nodes rendered and measured first.
        clearTimeout(layoutTimer.current);
        layoutTimer.current = setTimeout(() => applyAutoLayout({ direction: AUTO_LAYOUT_DIRECTION_DOWN }), 300);
    };

    const discard = (id) => {
        const message = messages.find((item) => item.id === id);
        if (message?.proposal?.status === 'pending') {
            update(id, { proposal: { ...message.proposal, status: 'discarded' } });
        }
    };

    const undo = () => {
        if (!revert || content(current()) !== revert.applied) return;
        applyAiWorkflow(revert.before);
        const message = messages.find((item) => item.id === revert.id);
        if (message) update(revert.id, { proposal: { ...message.proposal, status: 'reverted' } });
        setRevert(null);
        add({ role: 'assistant', local: true, content: __('Reverted the AI changes.', 'post-expirator') });
        requestAnimationFrame(() => fitView({ padding: 0.2 }));
    };

    const setModel = (value) => {
        setModelState(value);
        try {
            window.localStorage.setItem(MODEL_STORAGE_KEY, value);
        } catch (error) {
            // The choice then only lasts for this page.
        }
    };

    const reset = () => {
        generation.current += 1;
        controller.current?.abort();
        setMessages([]);
        setError('');
        setRevert(null);
    };

    const value = useMemo(() => ({
        messages, busy, error, workflow, model, setModel, draft, setDraft,
        models: modelOptions(), canUndo: !!revert && content(workflow) === revert.applied,
        send, apply, discard, undo, reset, cancel: () => controller.current?.abort(),
        dismissError: () => setError(''),
    }), [messages, busy, error, workflow, revert, model, draft]);

    return <AiChatContext.Provider value={value}>{children}</AiChatContext.Provider>;
}
