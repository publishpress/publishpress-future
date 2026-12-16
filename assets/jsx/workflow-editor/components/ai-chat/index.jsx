import { useEffect, useRef, useState } from '@wordpress/element';
import { Button, Dropdown, Notice, RadioControl, Spinner } from '@wordpress/components';
import { check, close, cog, copy, trash } from '@wordpress/icons';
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

function CopyButton({ text, label, disabled = false, className = 'future-ai-message__copy' }) {
    const [copied, setCopied] = useState(false);
    const timer = useRef(null);
    useEffect(() => () => clearTimeout(timer.current), []);
    const getText = () => (typeof text === 'function' ? text() : text);
    const onCopy = async () => {
        let done = false;
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(getText());
                done = true;
            } else {
                const area = document.createElement('textarea');
                area.value = getText();
                document.body.appendChild(area);
                try {
                    area.select();
                    done = document.execCommand('copy');
                } finally {
                    area.remove();
                }
            }
        } catch (failure) {
            done = false;
        }
        setCopied(done);
        clearTimeout(timer.current);
        if (done) {
            timer.current = setTimeout(() => setCopied(false), 2000);
        }
    };
    return <Button className={className} size="small" icon={copied ? check : copy} disabled={disabled}
        label={copied ? __('Copied', 'post-expirator') : (label || __('Copy message', 'post-expirator'))}
        showTooltip onClick={onCopy} />;
}

const stepName = ({ name, slug }) => (slug ? `${name} (${slug})` : name);

// Readable names for native settings; other settings show their key.
const FIELD_LABELS = {
    recipient: () => __('Recipient', 'post-expirator'),
    subject: () => __('Subject', 'post-expirator'),
    message: () => __('Message', 'post-expirator'),
    newStatus: () => __('New status', 'post-expirator'),
    post: () => __('Post', 'post-expirator'),
    postQuery: () => __('Posts', 'post-expirator'),
    schedule: () => __('Wait', 'post-expirator'),
    conditions: () => __('Condition', 'post-expirator'),
    follows: () => __('Runs after', 'post-expirator'),
    title: () => __('Title', 'post-expirator'),
    description: () => __('Description', 'post-expirator'),
};
const fieldLabel = (name) => (FIELD_LABELS[name] ? FIELD_LABELS[name]() : name);
const text = (value) => (typeof value === 'string' ? value : '');
const fieldsOf = (change) => (Array.isArray(change.fields) ? change.fields : [])
    .filter((field) => field && typeof field.name === 'string');
const newRecipients = (change) => (Array.isArray(change.newRecipients) ? change.newRecipients : [])
    .filter((recipient) => recipient && typeof recipient.address === 'string');

// Before and after values come from the compiled workflows on the server, not from the model's summary.
function describeField(field) {
    const empty = __('(empty)', 'post-expirator');
    if (field.before === undefined) {
        /* translators: 1: setting name, 2: new value. */
        return sprintf(__('%1$s: %2$s', 'post-expirator'), fieldLabel(field.name), text(field.after) || empty);
    }
    /* translators: 1: setting name, 2: current value, 3: proposed value. */
    return sprintf(__('%1$s: %2$s → %3$s', 'post-expirator'), fieldLabel(field.name),
        text(field.before) || empty, text(field.after) || empty);
}

function describeRecipient(recipient) {
    return recipient.external
        /* translators: %s: email address. */
        ? sprintf(__('New recipient outside this site: %s', 'post-expirator'), recipient.address)
        /* translators: %s: email address. */
        : sprintf(__('New recipient: %s', 'post-expirator'), recipient.address);
}

function describeChange(change) {
    switch (change.op) {
        case 'add':
            /* translators: %s: step name and editor name, such as "Send email (sendEmail2)". */
            return sprintf(__('Add %s', 'post-expirator'), stepName(change));
        case 'update':
            /* translators: 1: step name and editor name, 2: list of changed settings. */
            return sprintf(__('Edit %1$s: %2$s', 'post-expirator'), stepName(change), change.params.join(', '));
        case 'remove':
            /* translators: %s: step name and editor name. */
            return sprintf(__('Remove %s', 'post-expirator'), stepName(change));
        case 'connect':
            /* translators: %s: step name and editor name. */
            return sprintf(__('Reconnect %s', 'post-expirator'), stepName(change));
        case 'workflow':
            return __('Change the workflow title or description', 'post-expirator');
        default:
            return __('Change how the steps are connected', 'post-expirator');
    }
}

// Plain-text transcript of the whole chat, including what each proposal would change.
function transcript(messages) {
    return messages.filter((message) => !message.local).map((message) => {
        const speaker = message.role === 'user' ? __('You', 'post-expirator') : __('AI assistant', 'post-expirator');
        const changes = message.proposal?.workflow?.changes;
        const lines = [message.summary || message.content];
        if (Array.isArray(changes)) {
            changes.forEach((change) => {
                lines.push(`- ${describeChange(change)}`);
                if (change.risk) lines.push(`  ! ${change.risk}`);
                fieldsOf(change).forEach((field) => lines.push(`  ${describeField(field)}`));
                newRecipients(change).forEach((recipient) => lines.push(`  ! ${describeRecipient(recipient)}`));
            });
        }
        if (message.proposal) {
            lines.push(`(${message.proposal.status})`);
        }
        return `${speaker}:\n${lines.join('\n')}`;
    }).join('\n\n');
}

function Proposal({ message, chat }) {
    const { proposal } = message;
    const nodes = proposal.workflow.flow.nodes;
    const changes = Array.isArray(proposal.workflow.changes) ? proposal.workflow.changes : null;
    const stale = proposal.status === 'pending' && content(chat.workflow) !== proposal.base;
    const labels = {
        applied: __('Applied', 'post-expirator'), discarded: __('Discarded', 'post-expirator'),
        reverted: __('Reverted', 'post-expirator'), superseded: __('Replaced by a newer request', 'post-expirator'),
    };
    return <div className={`future-ai-proposal is-${proposal.status}`}>
        <strong>{proposal.workflow.title}</strong>
        {changes
            ? (changes.length
                ? <ul>{changes.map((change, index) => <li key={index}>
                    {describeChange(change)}
                    {change.risk && <Notice status="warning" isDismissible={false}>{change.risk}</Notice>}
                    {fieldsOf(change).length > 0 && <ul className="future-ai-proposal__fields">
                        {fieldsOf(change).map((field) => <li key={field.name}>{describeField(field)}</li>)}
                    </ul>}
                    {newRecipients(change).map((recipient) => <Notice key={recipient.address}
                        status={recipient.external ? 'warning' : 'info'} isDismissible={false}>
                        {describeRecipient(recipient)}
                    </Notice>)}
                </li>)}</ul>
                : <p>{__('This proposal does not change the workflow.', 'post-expirator')}</p>)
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

const modelLabel = (option) => (option.isDefault
    /* translators: %s: model name. */
    ? sprintf(__('%s (default)', 'post-expirator'), option.label) : option.label);

// Chat settings popup, opened from the header. Models are grouped by provider when there are several.
function ChatSettings({ chat }) {
    const providers = [...new Set(chat.models.map((option) => option.providerLabel || ''))];
    return <Dropdown
        popoverProps={{ placement: 'bottom-end' }}
        renderToggle={({ isOpen, onToggle }) => <Button icon={cog} size="small" isPressed={isOpen}
            aria-expanded={isOpen} label={__('Chat settings', 'post-expirator')} onClick={onToggle} />}
        renderContent={() => <div className="future-ai-settings">
            <strong>{__('Model', 'post-expirator')}</strong>
            {providers.map((provider) => <RadioControl key={provider} label={providers.length > 1 ? provider : ''}
                hideLabelFromVision={providers.length < 2} selected={chat.model} disabled={chat.busy}
                options={chat.models.filter((option) => (option.providerLabel || '') === provider)
                    .map((option) => ({ label: modelLabel(option), value: option.value }))}
                onChange={chat.setModel} />)}
        </div>}
    />;
}

export function AiAssistantSidebar() {
    const chat = useAiChat();
    // The draft lives in the chat provider, so closing and reopening the sidebar keeps it.
    const { draft: prompt, setDraft: setPrompt } = chat;
    const log = useRef(null);
    const input = useRef(null);
    const { disableFeature } = useDispatch(editorStore);
    const isEmpty = chat.workflow.flow.nodes.every((node) => node.data?.elementaryType === 'placeholder');

    useEffect(() => { input.current?.focus(); }, []);
    useEffect(() => {
        if (log.current) log.current.scrollTop = log.current.scrollHeight;
    }, [chat.messages, chat.busy, chat.error]);

    // Only a sent draft is cleared; a failed or cancelled request keeps it, and suggestions leave it alone.
    const submit = async (text, fromComposer = true) => {
        if (await chat.send(text) && fromComposer) setPrompt('');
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
                {chat.models.length > 1 && <ChatSettings chat={chat} />}
                <CopyButton className="future-ai-sidebar__copy-all" disabled={!chat.messages.length} text={() => transcript(chat.messages)}
                    label={__('Copy conversation', 'post-expirator')} />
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
                    onClick={() => submit(text, false)}>{text}</Button>)}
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
