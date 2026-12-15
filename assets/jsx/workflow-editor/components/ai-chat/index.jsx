import { useEffect, useRef, useState } from '@wordpress/element';
import { Button, Notice, Spinner } from '@wordpress/components';
import { check, close, copy, trash } from '@wordpress/icons';
import { __, sprintf } from '@wordpress/i18n';
import { useDispatch } from '@wordpress/data';
import { store as editorStore } from '../editor-store';
import { FEATURE_AI_ASSISTANT } from '../../constants';
import { content, useAiChat } from './context';
import AiIcon from './icon';
import './style.css';

export { AiChatProvider } from './context';

const SUGGESTIONS = [
    () => __('Email the admin when a post is published', 'post-expirator'),
    () => __('Move posts to draft 30 days after publishing', 'post-expirator'),
];
const EDIT_SUGGESTIONS = [
    () => __('Explain what this workflow does', 'post-expirator'),
    () => __('Find and fix problems in this workflow', 'post-expirator'),
];

function CopyButton({ text }) {
    const [copied, setCopied] = useState(false);
    const timer = useRef(null);
    useEffect(() => () => clearTimeout(timer.current), []);
    const onCopy = async () => {
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(text);
            } else {
                const area = document.createElement('textarea');
                area.value = text;
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                area.remove();
            }
            setCopied(true);
            clearTimeout(timer.current);
            timer.current = setTimeout(() => setCopied(false), 2000);
        } catch (failure) {
            setCopied(false);
        }
    };
    return <Button className="future-ai-message__copy" size="small" icon={copied ? check : copy}
        label={copied ? __('Copied', 'post-expirator') : __('Copy message', 'post-expirator')}
        showTooltip onClick={onCopy} />;
}

const kindName = (kind) => ({
    condition: __('condition', 'post-expirator'), trigger: __('trigger', 'post-expirator'),
    existing: __('existing step', 'post-expirator'),
}[kind] || kind);
const targetName = ({ kind, label }) => `${kindName(kind)} "${label}"`;

function describeChange(change) {
    const target = targetName(change.target);
    switch (change.op) {
        case 'add':
            return change.where === 'after'
                /* translators: 1: step type, 2: existing step. */
                ? sprintf(__('Add %1$s after %2$s', 'post-expirator'), kindName(change.step), target)
                /* translators: 1: step type, 2: branch name, 3: existing step. */
                : sprintf(__('Add %1$s to the "%2$s" branch of %3$s', 'post-expirator'),
                    kindName(change.step), change.branch, target);
        case 'update':
            /* translators: 1: existing step, 2: list of parameter names. */
            return sprintf(__('Update %1$s: %2$s', 'post-expirator'), target, change.params.join(', '));
        case 'replace':
            /* translators: 1: existing step, 2: new step type. */
            return sprintf(__('Replace %1$s with %2$s', 'post-expirator'), target, kindName(change.step));
        default:
            /* translators: %s: existing step. */
            return sprintf(__('Remove %s', 'post-expirator'), target);
    }
}

function Proposal({ message, chat }) {
    const { proposal } = message;
    const nodes = proposal.workflow.flow.nodes;
    const changes = Array.isArray(proposal.workflow.changes) ? proposal.workflow.changes : [];
    const stale = proposal.status === 'pending' && content(chat.workflow) !== proposal.base;
    const labels = {
        applied: __('Applied', 'post-expirator'), discarded: __('Discarded', 'post-expirator'),
        reverted: __('Reverted', 'post-expirator'), superseded: __('Replaced by a newer request', 'post-expirator'),
    };
    return <div className={`future-ai-proposal is-${proposal.status}`}>
        <strong>{proposal.workflow.title}</strong>
        {changes.length
            ? <ul>{changes.map((change, index) => <li key={index}>{describeChange(change)}</li>)}</ul>
            : <ol>{nodes.map((node) => <li key={node.id}>{node.data.label || node.data.name}</li>)}</ol>}
        <p className="future-ai-proposal__meta">{sprintf(
            /* translators: %d: number of workflow nodes. */
            __('%d steps after applying', 'post-expirator'), nodes.length)}</p>
        {proposal.status === 'pending' ? <>
            {stale && <Notice status="warning" isDismissible={false}>
                {__('The workflow changed since this request. Ask again to get an up-to-date proposal.', 'post-expirator')}
            </Notice>}
            <div className="future-ai-proposal__actions">
                <Button variant="primary" size="compact" disabled={stale} onClick={() => chat.apply(message.id)}>
                    {__('Apply to editor', 'post-expirator')}
                </Button>
                <Button variant="tertiary" size="compact" onClick={() => chat.discard(message.id)}>
                    {__('Discard', 'post-expirator')}
                </Button>
            </div>
        </> : <p className="future-ai-proposal__status">{labels[proposal.status]}
            {proposal.status === 'applied' && chat.canUndo && <>
                {' · '}<Button variant="link" onClick={chat.undo}>{__('Undo', 'post-expirator')}</Button>
            </>}
        </p>}
    </div>;
}

export function AiAssistantSidebar() {
    const chat = useAiChat();
    const [prompt, setPrompt] = useState('');
    const log = useRef(null);
    const input = useRef(null);
    const { disableFeature } = useDispatch(editorStore);
    const isEmpty = chat.workflow.flow.nodes.every((node) => node.data?.elementaryType === 'placeholder');

    useEffect(() => { input.current?.focus(); }, []);
    useEffect(() => {
        if (log.current) log.current.scrollTop = log.current.scrollHeight;
    }, [chat.messages, chat.busy, chat.error]);

    const submit = async (text) => {
        if (await chat.send(text)) setPrompt('');
    };
    const onKeyDown = (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.nativeEvent.isComposing) {
            event.preventDefault();
            submit(prompt);
        }
    };
    const suggestions = (isEmpty ? SUGGESTIONS : EDIT_SUGGESTIONS).map((item) => item());

    return <div className="future-ai-sidebar editor-inserter-sidebar">
        <div className="future-ai-sidebar__header">
            <h2><AiIcon size={20} />{__('AI assistant', 'post-expirator')}</h2>
            <div>
                <Button icon={trash} size="small" label={__('Start a new chat', 'post-expirator')}
                    disabled={!chat.messages.length && !chat.busy} onClick={chat.reset} />
                <Button icon={close} size="small" label={__('Close AI assistant', 'post-expirator')}
                    onClick={() => disableFeature(FEATURE_AI_ASSISTANT)} />
            </div>
        </div>
        <div className="future-ai-sidebar__log" role="log" aria-live="polite"
            aria-label={__('Conversation', 'post-expirator')} ref={log}>
            {!chat.messages.length && <div className="future-ai-sidebar__intro">
                <p>{isEmpty
                    ? __('Describe the workflow you want and I will build it on the canvas.', 'post-expirator')
                    : __('Ask me to change, explain or fix this workflow.', 'post-expirator')}</p>
                {suggestions.map((text) => <Button key={text} variant="secondary" disabled={chat.busy}
                    onClick={() => submit(text)}>{text}</Button>)}
            </div>}
            {chat.messages.map((message) => <div key={message.id} className={`future-ai-message is-${message.role}`}>
                <div className="future-ai-message__bubble">{message.proposal
                    ? (message.summary || __('Here is a proposal. Review it, then apply it to the editor.', 'post-expirator'))
                    : message.content}</div>
                <CopyButton text={message.summary || message.content} />
                {message.proposal && <Proposal message={message} chat={chat} />}
            </div>)}
            {chat.busy && <div className="future-ai-message is-assistant">
                <div className="future-ai-message__bubble"><Spinner />{__('Working on it…', 'post-expirator')}</div>
            </div>}
            {chat.error && <Notice status="error" onRemove={chat.dismissError}>{chat.error}</Notice>}
        </div>
        <form className="future-ai-sidebar__composer" onSubmit={(event) => { event.preventDefault(); submit(prompt); }}>
            <textarea ref={input} value={prompt} rows={3} maxLength={2000} disabled={chat.busy}
                aria-label={__('Message the AI assistant', 'post-expirator')}
                placeholder={__('Describe what you want… (Enter to send, Shift+Enter for a new line)', 'post-expirator')}
                onChange={(event) => setPrompt(event.target.value)} onKeyDown={onKeyDown} />
            <div className="future-ai-sidebar__composer-footer">
                <small>{__('The current workflow is sent to your AI provider. Changes stay unsaved until you save.', 'post-expirator')}</small>
                {chat.busy
                    ? <Button variant="secondary" onClick={chat.cancel}>{__('Stop', 'post-expirator')}</Button>
                    : <Button type="submit" variant="primary" disabled={!prompt.trim()}>{__('Send', 'post-expirator')}</Button>}
            </div>
        </form>
    </div>;
}
