import { createPortal, createRoot, useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

const config = window.ppFutureWorkflowAiDraft || {};

const text = (key, fallback) => {
    const value = config.i18n && config.i18n[key];

    if (typeof value === 'string' && value !== '') {
        return value;
    }

    return fallback;
};

const isConfigured = () => config.configured === true || config.configured === 1 || config.configured === '1';

const errorText = (error, fallback) => {
    if (!error || typeof error.message !== 'string' || error.message.trim() === '') {
        return fallback;
    }

    const document = new DOMParser().parseFromString(error.message, 'text/html');
    document.querySelectorAll('script, style').forEach((element) => element.remove());

    return document.body.textContent.trim() || fallback;
};

const Dialog = ({ onClose, configured }) => {
    const textareaRef = useRef(null);
    const [draft, setDraft] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const [debug, setDebug] = useState(false);
    const [report, setReport] = useState(null);
    const [createdUrl, setCreatedUrl] = useState('');
    const title = text('title', __('Create with AI', 'post-expirator'));
    const intro = text('intro', __('Describe the workflow you would like to create.', 'post-expirator'));
    const failed = text('failed', __('The workflow draft could not be created.', 'post-expirator'));

    useEffect(() => {
        if (textareaRef.current) {
            textareaRef.current.focus();
        }
    }, []);

    useEffect(() => {
        const onKeyDown = (event) => {
            if (event.key !== 'Escape') {
                return;
            }

            event.preventDefault();
            if (!busy) {
                onClose();
            }
        };

        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [onClose, busy]);

    const onCreate = () => {
        if (!configured || busy) {
            return;
        }

        setBusy(true);
        setError('');
        setReport(null);
        setCreatedUrl('');

        apiFetch({
            url: config.restUrl,
            method: 'POST',
            headers: {
                'X-WP-Nonce': config.nonce,
            },
            data: {
                description: draft,
                debug,
            },
        }).then((result) => {
            const editUrl = editorUrl(result && result.editUrl);

            if (editUrl !== '') {
                if (debug && result.debug) {
                    setReport(result.debug);
                    setCreatedUrl(editUrl);
                    setBusy(false);
                    return;
                }
                window.location.assign(editUrl);
                return;
            }

            setError(failed);
            setBusy(false);
        }).catch((err) => {
            setError(errorText(err, failed));
            if (debug && err?.data?.debug) {
                setReport(err.data.debug);
            }
            setBusy(false);
        });
    };

    return createPortal(
        <div className="pp-future-ai-dialog-backdrop">
            <div
                className="pp-future-ai-dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="pp-future-create-with-ai-title"
            >
                <h2 id="pp-future-create-with-ai-title">{title}</h2>
                <p>{intro}</p>
                {!configured && (
                    <p className="pp-future-ai-dialog-notice">
                        {text(
                            'notConfigured',
                            __('Connect an AI provider in WordPress before creating a workflow with AI.', 'post-expirator')
                        )}
                        {' '}
                        <a href={config.settingsUrl}>
                            {text('settingsLink', __('Open WordPress Connections', 'post-expirator'))}
                        </a>
                    </p>
                )}
                <textarea
                    ref={textareaRef}
                    value={draft}
                    rows={5}
                    maxLength={2000}
                    disabled={busy}
                    aria-label={intro}
                    placeholder={text(
                        'placeholder',
                        __('Example: When a post is published, wait 7 days, move it to draft, and email the site admin.', 'post-expirator')
                    )}
                    onChange={(event) => {
                        setDraft(event.target.value);
                        setCreatedUrl('');
                        setReport(null);
                    }}
                />
                <p>
                    <label>
                        <input type="checkbox" checked={debug} disabled={busy || createdUrl !== ''}
                            onChange={(event) => setDebug(event.target.checked)} />
                        {__('Debug Workflow Blueprint', 'post-expirator')}
                    </label>
                </p>
                {error !== '' && (
                    <p className="pp-future-ai-dialog-error" role="alert">{error}</p>
                )}
                {busy && (
                    <p className="pp-future-ai-dialog-progress" role="status" aria-live="polite">
                        <span className="spinner is-active" aria-hidden="true" />
                        {text('processing', __('Creating your workflow. This may take a moment.', 'post-expirator'))}
                    </p>
                )}
                {report && (
                    <section className="pp-future-ai-debug" aria-label={__('Workflow Blueprint debug report', 'post-expirator')}>
                        <details open>
                            <summary>{__('Generated Workflow Blueprint (YAML)', 'post-expirator')}</summary>
                            <pre>{report.blueprint}</pre>
                        </details>
                        {(report.nodes || []).map((entry, index) => (
                            <details key={index}>
                                <summary>{entry.path} — {entry.type} ({entry.status})</summary>
                                <pre>{JSON.stringify(entry, null, 2)}</pre>
                            </details>
                        ))}
                        <details>
                            <summary>{__('Compiled workflow graph (JSON)', 'post-expirator')}</summary>
                            <pre>{JSON.stringify(report.flow, null, 2)}</pre>
                        </details>
                    </section>
                )}
                <div className="pp-future-ai-dialog-actions">
                    {createdUrl !== '' && (
                        <a className="button button-primary" href={createdUrl}>
                            {__('Open workflow draft', 'post-expirator')}
                        </a>
                    )}
                    <button type="button" className="button" disabled={busy} onClick={onClose}>
                        {text('cancel', __('Cancel', 'post-expirator'))}
                    </button>
                    <button
                        type="button"
                        className="button"
                        disabled={busy || !configured || createdUrl !== ''}
                        aria-busy={busy}
                        onClick={onCreate}
                    >
                        {busy
                            ? text('creating', __('Creating…', 'post-expirator'))
                            : text('create', __('Create', 'post-expirator'))}
                    </button>
                </div>
            </div>
        </div>,
        document.body
    );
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

const CreateWithAi = () => {
    const [open, setOpen] = useState(false);
    const configured = isConfigured();
    const close = () => setOpen(false);

    return (
        <>
            <button type="button" className="button" onClick={() => setOpen(true)}>
                {text('button', __('Create with AI', 'post-expirator'))}
            </button>
            {open && <Dialog onClose={close} configured={configured} />}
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
