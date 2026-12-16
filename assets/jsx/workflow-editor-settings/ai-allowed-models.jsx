import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

/**
 * Checklist of the models editors may choose in the workflow chat, besides the default model.
 * The loaded marker is only rendered after the catalog arrives, so a failed load cannot erase the saved list.
 */
export function AiAllowedModels({ url, nonce, allowed }) {
    const [providers, setProviders] = useState([]);
    const [selected, setSelected] = useState(() => {
        try {
            return JSON.parse(allowed || '[]');
        } catch (error) {
            return [];
        }
    });
    const [state, setState] = useState('loading');

    useEffect(() => {
        let active = true;
        apiFetch({ url, headers: { 'X-WP-Nonce': nonce } }).then((result) => {
            if (!active) {
                return;
            }
            if (!Array.isArray(result?.providers)) {
                throw new Error('Invalid model catalog');
            }
            setProviders(result.providers);
            setState('ready');
        }).catch(() => active && setState('failed'));
        return () => { active = false; };
    }, [url, nonce]);

    const toggle = (value) => setSelected((current) => current.includes(value)
        ? current.filter((item) => item !== value) : [...current, value]);

    if (state === 'loading') {
        return <p className="description">{__('Loading models…', 'post-expirator')}</p>;
    }
    if (state === 'failed' || !providers.length) {
        return <p className="description">{state === 'failed'
            ? __('The model list could not be loaded, so the available models were left unchanged.', 'post-expirator')
            : __('Connect an AI provider in WordPress Connections to choose models.', 'post-expirator')}</p>;
    }

    return <>
        <input type="hidden" name="future-ai-workflow-allowed-models-loaded" value="1" />
        {providers.map((group) => <fieldset key={group.id} className="pp-a11y-fieldset">
            <legend>{group.label}</legend>
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(260px, 1fr))',
                gap: '2px 16px' }}>
                {group.models.map((item) => <label key={item.value} style={{ display: 'flex', alignItems: 'flex-start',
                    gap: '6px', overflowWrap: 'anywhere' }}>
                    <input type="checkbox" name="future-ai-workflow-allowed-models[]" value={item.value}
                        checked={selected.includes(item.value)} onChange={() => toggle(item.value)} />
                    <span>{item.label}</span>
                </label>)}
            </div>
        </fieldset>)}
    </>;
}
