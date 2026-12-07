import { createPortal, createRoot, useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import {
    humanizeAiDraftFetchError,
    postWorkflowAiDraft,
} from '../../utils/workflow-ai-draft-api';
import { storeAiDraftHydrate } from '../../utils/workflow-ai-draft-hydrate';

const config = window.ppFutureWorkflowAiDraft || {};

const text = (key, fallback) => {
    const value = config.i18n && config.i18n[key];

    if (typeof value === 'string' && value !== '') {
        return value;
    }

    return fallback;
};

const isConfigured = () => config.configured === true || config.configured === 1 || config.configured === '1';

const isDebugEnabled = () => config.debugEnabled === true || config.debugEnabled === 1 || config.debugEnabled === '1';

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

const Dialog = ({ onClose, configured, onBusyChange }) => {
    const textareaRef = useRef(null);
    const [draft, setDraft] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const [includeDebug, setIncludeDebug] = useState(false);
    const [debugPayload, setDebugPayload] = useState(null);
    const [pendingEditUrl, setPendingEditUrl] = useState('');
    const [lastSuccessResult, setLastSuccessResult] = useState(null);
    const showDebugOption = isDebugEnabled();
    const title = text('title', __('Create with AI', 'post-expirator'));
    const intro = text('intro', __('Describe the workflow you would like to create.', 'post-expirator'));
    const failed = text('failed', __('The workflow draft could not be created.', 'post-expirator'));

    useEffect(() => {
        if (textareaRef.current) {
            textareaRef.current.focus();
        }
    }, []);

    useEffect(() => {
        if (typeof onBusyChange === 'function') {
            onBusyChange(busy);
        }
    }, [busy, onBusyChange]);

    useEffect(() => {
        const onKeyDown = (event) => {
            if (event.key !== 'Escape') {
                return;
            }

            event.preventDefault();
            onClose();
        };

        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [onClose]);

    const onCreate = () => {
        if (!configured || busy) {
            return;
        }

        setBusy(true);
        setError('');
        setDebugPayload(null);
        setPendingEditUrl('');
        setLastSuccessResult(null);

        const data = {
            description: draft,
        };

        if (showDebugOption && includeDebug) {
            data.debug = true;
        }

        postWorkflowAiDraft({
            url: config.restUrl,
            nonce: config.nonce,
            data,
        }).then((result) => {
            const editUrl = editorUrl(result && result.editUrl);
            const aiDebug = readAiDebug(result, null);

            setLastSuccessResult(result);

            if (aiDebug) {
                setDebugPayload(aiDebug);
                setPendingEditUrl(editUrl);
                setBusy(false);

                if (editUrl === '') {
                    setError(failed);
                }

                return;
            }

            if (editUrl !== '') {
                storeAiDraftHydrate(result);
                window.location.assign(editUrl);
                return;
            }

            setError(failed);
            setBusy(false);
        }).catch((err) => {
            const aiDebug = readAiDebug(null, err);
            const message = humanizeAiDraftFetchError(err, failed);

            if (aiDebug) {
                setDebugPayload(aiDebug);
            }

            setError(message);
            setBusy(false);
        });
    };

    const onCopyDebug = () => {
        if (!debugPayload) {
            return;
        }

        const textValue = JSON.stringify(debugPayload, null, 2);

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(textValue);
        }
    };

    const onOpenEditor = () => {
        if (pendingEditUrl === '') {
            return;
        }

        if (lastSuccessResult) {
            storeAiDraftHydrate(lastSuccessResult);
        }

        window.location.href = pendingEditUrl;
    };

    return createPortal(
        <div className="pp-future-ai-dialog-backdrop">
            <div
                className="pp-future-ai-dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="pp-future-create-with-ai-title"
                aria-busy={busy}
            >
                <h2 id="pp-future-create-with-ai-title">{title}</h2>
                <p>{intro}</p>
                {!configured && (
                    <p className="pp-future-ai-dialog-notice">
                        {text(
                            'notConfigured',
                            __('Configure an AI connector in PublishPress Connectors before creating workflows with AI.', 'post-expirator')
                        )}
                        {' '}
                        <a href={config.connectorsAdminUrl}>
                            {text('settingsLink', __('Open Connectors', 'post-expirator'))}
                        </a>
                    </p>
                )}
                <textarea
                    ref={textareaRef}
                    value={draft}
                    rows={5}
                    maxLength={2000}
                    aria-label={intro}
                    placeholder={text(
                        'placeholder',
                        __('Example: When a post is published, wait 7 days, move it to draft, and email the site admin.', 'post-expirator')
                    )}
                    disabled={busy}
                    onChange={(event) => setDraft(event.target.value)}
                />
                {showDebugOption && (
                    <p className="pp-future-ai-dialog-debug-option">
                        <label>
                            <input
                                type="checkbox"
                                checked={includeDebug}
                                onChange={(event) => setIncludeDebug(event.target.checked)}
                            />
                            {' '}
                            {text(
                                'debugCheckbox',
                                __('Include AI debug (prompt and step catalog)', 'post-expirator')
                            )}
                        </label>
                    </p>
                )}
                {error !== '' && (
                    <p className="pp-future-ai-dialog-error" role="alert">{error}</p>
                )}
                {debugPayload && (
                    <div className="pp-future-ai-debug-panel">
                        <p>
                            <strong>
                                {text('debugTitle', __('AI debug payload', 'post-expirator'))}
                            </strong>
                        </p>
                        <textarea
                            className="pp-future-ai-debug-panel__textarea"
                            readOnly
                            rows={12}
                            value={JSON.stringify(debugPayload, null, 2)}
                        />
                        <div className="pp-future-ai-dialog-actions">
                            <button type="button" className="button" onClick={onCopyDebug}>
                                {text('debugCopy', __('Copy JSON', 'post-expirator'))}
                            </button>
                            {pendingEditUrl !== '' && (
                                <button type="button" className="button button-primary" onClick={onOpenEditor}>
                                    {text('debugOpenEditor', __('Open workflow editor', 'post-expirator'))}
                                </button>
                            )}
                        </div>
                    </div>
                )}
                <div className="pp-future-ai-dialog-actions">
                    <button type="button" className="button" onClick={onClose} disabled={busy}>
                        {text('cancel', __('Cancel', 'post-expirator'))}
                    </button>
                    <button
                        type="button"
                        className={`button button-primary${busy ? ' is-busy' : ''}`}
                        disabled={busy || !configured || draft.trim() === ''}
                        onClick={onCreate}
                        aria-busy={busy}
                    >
                        {busy && (
                            <span
                                className="spinner is-active"
                                style={{ float: 'none', margin: '0 6px 0 0', verticalAlign: 'sub' }}
                            />
                        )}
                        {busy
                            ? text('creating', __('Generating workflow…', 'post-expirator'))
                            : text('create', __('Create', 'post-expirator'))}
                    </button>
                </div>
            </div>
        </div>,
        document.body
    );
};

const CreateWithAi = () => {
    const [open, setOpen] = useState(false);
    const [dialogBusy, setDialogBusy] = useState(false);
    const configured = isConfigured();
    const close = () => {
        if (dialogBusy) {
            return;
        }

        setOpen(false);
    };

    const headerButtonLabel = text('button', __('Create with AI', 'post-expirator'));

    return (
        <>
            <button
                type="button"
                className="button"
                onClick={() => setOpen(true)}
                disabled={dialogBusy}
            >
                {headerButtonLabel}
            </button>
            {open && (
                <Dialog
                    onClose={close}
                    configured={configured}
                    onBusyChange={setDialogBusy}
                />
            )}
        </>
    );
};

const mount = () => {
    const addNew = document.querySelector('a.page-title-action');

    if (!addNew || document.getElementById('pp-future-create-with-ai-root')) {
        return;
    }

    const host = document.createElement('span');
    host.id = 'pp-future-create-with-ai-root';
    host.className = 'pp-future-ai-create-host';
    addNew.insertAdjacentElement('afterend', host);
    createRoot(host).render(<CreateWithAi />);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount);
} else {
    mount();
}