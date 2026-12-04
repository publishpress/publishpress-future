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

const Dialog = ({ onClose, configured }) => {
    const textareaRef = useRef(null);
    const [draft, setDraft] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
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

        apiFetch({
            url: config.restUrl,
            method: 'POST',
            headers: {
                'X-WP-Nonce': config.nonce,
            },
            data: {
                description: draft,
            },
        }).then((result) => {
            const editUrl = editorUrl(result && result.editUrl);

            if (editUrl !== '') {
                window.location.assign(editUrl);
                return;
            }

            setError(failed);
            setBusy(false);
        }).catch((err) => {
            const message = err && typeof err.message === 'string' && err.message !== ''
                ? err.message
                : failed;
            setError(message);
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
                    onChange={(event) => setDraft(event.target.value)}
                />
                {error !== '' && (
                    <p className="pp-future-ai-dialog-error" role="alert">{error}</p>
                )}
                <div className="pp-future-ai-dialog-actions">
                    <button type="button" className="button" onClick={onClose}>
                        {text('cancel', __('Cancel', 'post-expirator'))}
                    </button>
                    <button
                        type="button"
                        className="button button-primary"
                        disabled={busy || !configured || draft.trim() === ''}
                        onClick={onCreate}
                    >
                        {text('create', __('Create', 'post-expirator'))}
                    </button>
                </div>
            </div>
        </div>,
        document.body
    );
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