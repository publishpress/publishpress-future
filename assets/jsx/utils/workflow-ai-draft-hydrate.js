export const AI_DRAFT_HYDRATE_STORAGE_KEY = 'ppFutureAiDraftHydrate';

const RAY_DEFAULTS = {
    debugRayShowQueries: false,
    debugRayShowEmails: false,
    debugRayShowWordPressErrors: false,
    debugRayShowCurrentRunningStep: false,
};

/**
 * @param {Record<string, unknown>} result REST ai-draft success body.
 * @return {Record<string, unknown>|null}
 */
export function buildEditorPayloadFromAiDraftResult(result) {
    if (!result?.flow || !Array.isArray(result.flow.nodes)) {
        return null;
    }

    const id = parseInt(result.id, 10);

    if (id < 1) {
        return null;
    }

    return {
        id,
        title: typeof result.title === 'string' ? result.title : '',
        description: typeof result.description === 'string' ? result.description : '',
        status: typeof result.status === 'string' ? result.status : 'draft',
        flow: result.flow,
        ...RAY_DEFAULTS,
    };
}

/**
 * @param {Record<string, unknown>} result
 */
export function storeAiDraftHydrate(result) {
    const payload = buildEditorPayloadFromAiDraftResult(result);

    if (!payload || typeof sessionStorage === 'undefined') {
        return;
    }

    sessionStorage.setItem(AI_DRAFT_HYDRATE_STORAGE_KEY, JSON.stringify(payload));
}

/**
 * @param {number} workflowId
 * @return {Record<string, unknown>|null}
 */
export function consumeAiDraftHydrate(workflowId) {
    if (typeof sessionStorage === 'undefined') {
        return null;
    }

    const targetId = parseInt(workflowId, 10);

    if (targetId < 1) {
        return null;
    }

    const raw = sessionStorage.getItem(AI_DRAFT_HYDRATE_STORAGE_KEY);

    if (!raw) {
        return null;
    }

    try {
        const parsed = JSON.parse(raw);
        const storedId = parseInt(parsed?.id, 10);

        if (storedId !== targetId) {
            return null;
        }

        const payload = buildEditorPayloadFromAiDraftResult(parsed);

        if (!payload) {
            return null;
        }

        sessionStorage.removeItem(AI_DRAFT_HYDRATE_STORAGE_KEY);

        return payload;
    } catch (error) {
        sessionStorage.removeItem(AI_DRAFT_HYDRATE_STORAGE_KEY);

        return null;
    }
}