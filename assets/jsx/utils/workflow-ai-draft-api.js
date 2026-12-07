import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

export const AI_DRAFT_REQUEST_TIMEOUT_MS = 300000;

/**
 * @param {unknown} error
 * @param {string} fallback
 * @return {string}
 */
export function humanizeAiDraftFetchError(error, fallback) {
    if (!error) {
        return fallback;
    }

    if (error.name === 'AbortError') {
        return __(
            'The AI request timed out after several minutes. Try again or shorten your message.',
            'post-expirator'
        );
    }

    const message = typeof error.message === 'string' ? error.message : '';

    if (message.includes('valid response')) {
        return __(
            'The server did not return JSON. This often means a PHP error or the request timed out while the AI was generating. Check the site log and try again.',
            'post-expirator'
        );
    }

    if (message !== '') {
        return message;
    }

    return fallback;
}

/**
 * @param {{ path?: string, url?: string, nonce: string, data: Record<string, unknown> }} options
 */
export async function postWorkflowAiDraft({ path, url, nonce, data }) {
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    const timer = controller
        ? window.setTimeout(() => controller.abort(), AI_DRAFT_REQUEST_TIMEOUT_MS)
        : null;

    const fetchOptions = {
        method: 'POST',
        headers: {
            'X-WP-Nonce': nonce,
        },
        data,
    };

    if (path) {
        fetchOptions.path = path;
    } else if (url) {
        fetchOptions.url = url;
    }

    if (controller) {
        fetchOptions.signal = controller.signal;
    }

    try {
        return await apiFetch(fetchOptions);
    } finally {
        if (timer) {
            window.clearTimeout(timer);
        }
    }
}