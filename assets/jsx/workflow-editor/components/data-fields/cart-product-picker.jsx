import { useState, useEffect, useCallback, useMemo, useRef } from "@wordpress/element";
import { useDebounce } from "@wordpress/compose";
import { FormTokenField, __experimentalVStack as VStack } from "@wordpress/components";
import apiFetch from "@wordpress/api-fetch";
import { addQueryArgs } from "@wordpress/url";
import { __, sprintf } from "@wordpress/i18n";
import { DescriptionText } from "./description-text";

const { apiUrl, nonce, workflowNonce } = window.futureWorkflowEditor;

const requestHeaders = {
    "X-WP-Nonce": nonce,
    "X-PP-Workflow-Nonce": workflowNonce,
};

const normalizeIds = (value) => {
    if (!Array.isArray(value)) {
        return [];
    }

    const unique = [];

    value.forEach((item) => {
        const number = parseInt(item, 10);

        if (number > 0 && !unique.includes(number)) {
            unique.push(number);
        }
    });

    return unique;
};

const mergeProductRows = (existing, incoming) => {
    const byId = new Map();

    existing.forEach((row) => {
        byId.set(row.id, row);
    });

    incoming.forEach((row) => {
        byId.set(row.id, row);
    });

    return Array.from(byId.values());
};

export function CartProductPicker({ name, label, defaultValue, onChange, description, helpUrl }) {
    const selectedIds = normalizeIds(defaultValue);
    const selectedIdsKey = selectedIds.join(",");
    const [catalog, setCatalog] = useState([]);
    const [suggestionLabels, setSuggestionLabels] = useState([]);
    const [isHydrating, setIsHydrating] = useState(false);
    const searchSeqRef = useRef(0);
    const hydrateSeqRef = useRef(0);

    const labelById = useMemo(() => {
        const map = new Map();

        catalog.forEach((product) => {
            map.set(product.id, product.label);
        });

        return map;
    }, [catalog]);

    const selectedLabels = useMemo(() => {
        return selectedIds.map((id) => {
            if (labelById.has(id)) {
                return labelById.get(id);
            }

            return sprintf(
                /* translators: %d is the product post ID. */
                __("Product #%d", "post-expirator"),
                id
            );
        });
    }, [selectedIds, labelById]);

    const runSearch = useCallback((searchTerm) => {
        const seq = ++searchSeqRef.current;

        const path = addQueryArgs(`${apiUrl}/cart-products/search`, {
            search: searchTerm,
            limit: 20,
        });

        return apiFetch({
            path,
            headers: requestHeaders,
        }).then((results) => {
            if (seq !== searchSeqRef.current) {
                return;
            }

            const rows = Array.isArray(results) ? results : [];

            setCatalog((current) => mergeProductRows(current, rows));
            setSuggestionLabels(rows.map((row) => row.label));
        });
    }, []);

    const debouncedSearch = useDebounce(runSearch, 300);

    useEffect(() => {
        if (selectedIds.length === 0) {
            return;
        }

        const seq = ++hydrateSeqRef.current;

        setIsHydrating(true);

        const path = addQueryArgs(`${apiUrl}/cart-products`, {
            ids: selectedIds.join(","),
        });

        apiFetch({
            path,
            headers: requestHeaders,
        })
            .then((results) => {
                if (seq !== hydrateSeqRef.current) {
                    return;
                }

                const rows = Array.isArray(results) ? results : [];
                setCatalog((current) => mergeProductRows(current, rows));
            })
            .finally(() => {
                if (seq === hydrateSeqRef.current) {
                    setIsHydrating(false);
                }
            });
    }, [selectedIdsKey]);

    const onInputChange = (inputValue) => {
        debouncedSearch(inputValue);
    };

    const onTokensChange = (labels) => {
        const ids = labels
            .map((tokenLabel) => {
                const match = catalog.find((product) => product.label === tokenLabel);

                if (match) {
                    return match.id;
                }

                const idSuffix = tokenLabel.match(/#(\d+)$/);

                if (idSuffix) {
                    return parseInt(idSuffix[1], 10);
                }

                return null;
            })
            .filter((id) => id !== null);

        onChange(name, normalizeIds(ids));
    };

    return (
        <VStack>
            <FormTokenField
                label={label}
                value={selectedLabels}
                suggestions={suggestionLabels}
                disabled={isHydrating}
                onInputChange={onInputChange}
                onChange={onTokensChange}
                __experimentalExpandOnFocus={false}
            />

            {selectedLabels.length > 0 && (
                <ul className="pp-future-cart-product-picker__list">
                    {selectedLabels.map((productLabel, index) => (
                        <li key={index}>{productLabel}</li>
                    ))}
                </ul>
            )}

            {description && (
                <DescriptionText text={description} helpUrl={helpUrl} />
            )}
        </VStack>
    );
}

export default CartProductPicker;
