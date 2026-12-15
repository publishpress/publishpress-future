import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

export function AiModelPicker({ url, nonce, model, provider }) {
    const [providers, setProviders] = useState([]);
    const [selection, setSelection] = useState('');
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState(false);
    const [partial, setPartial] = useState(false);
    const [attempt, setAttempt] = useState(0);
    const savedValue = provider && model ? JSON.stringify({ provider, model }) : '';

    useEffect(() => {
        let active = true;
        setLoading(true);
        setFailed(false);
        apiFetch({ url, headers: { 'X-WP-Nonce': nonce } }).then((result) => {
            if (!active) {
                return;
            }
            if (!Array.isArray(result?.providers) || !Array.isArray(result?.failedProviders)
                || !result.providers.every((group) => Array.isArray(group.models))) {
                throw new Error('Invalid model catalog');
            }
            const available = result.providers.flatMap((group) => group.models);
            const legacyMatches = available.filter((item) => item.id === model);
            const exact = result.providers.find((group) => group.id === provider)?.models.find((item) => item.id === model);
            setProviders(result.providers);
            setPartial(result.failedProviders.length > 0);
            setSelection((current) => current || exact?.value || savedValue
                || (legacyMatches.length === 1 ? legacyMatches[0].value : ''));
            setLoading(false);
        }).catch(() => {
            if (active) {
                setFailed(true);
                setLoading(false);
            }
        });
        return () => { active = false; };
    }, [url, nonce, model, provider, savedValue, attempt]);

    const available = providers.flatMap((group) => group.models);
    const unavailable = selection !== '' && !available.some((item) => item.value === selection);
    const noModels = available.length === 0;

    return (
        <>
            <select
                id="future-ai-workflow-model"
                name="future-ai-workflow-model"
                value={selection}
                disabled={loading || failed || noModels}
                aria-busy={loading}
                aria-describedby="future-ai-workflow-model-status"
                onChange={(event) => setSelection(event.target.value)}
            >
                <option value="">
                    {loading
                        ? __('Loading models…', 'post-expirator')
                        : noModels
                            ? __('No text-generation models available', 'post-expirator')
                            : __('Choose a model', 'post-expirator')}
                </option>
                {unavailable && (
                    <option value={selection} disabled>
                        {sprintf(__('Saved model unavailable: %s', 'post-expirator'), model)}
                    </option>
                )}
                {providers.map((group) => (
                    <optgroup key={group.id} label={group.label}>
                        {group.models.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                    </optgroup>
                ))}
            </select>
            <p id="future-ai-workflow-model-status" className="description" role="status">
                {failed || partial
                    ? __('Some models could not be loaded. Check WordPress Connections or try again.', 'post-expirator')
                    : !loading && noModels
                        ? __('Connect an AI provider in WordPress Connections to choose a model.', 'post-expirator')
                        : unavailable
                            ? __('The saved model is unavailable. Choose an available model to replace it.', 'post-expirator')
                            : ''}
            </p>
            {(failed || partial) && (
                <button type="button" className="button" disabled={loading} onClick={() => setAttempt(attempt + 1)}>
                    {__('Retry loading models', 'post-expirator')}
                </button>
            )}
        </>
    );
}
