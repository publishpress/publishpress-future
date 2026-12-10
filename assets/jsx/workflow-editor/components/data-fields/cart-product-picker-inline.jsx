import { useMemo, useState, useEffect, useRef } from "@wordpress/element";
import { __, _n, sprintf } from "@wordpress/i18n";
import { __experimentalVStack as VStack } from "@wordpress/components";
import apiFetch from "@wordpress/api-fetch";
import { addQueryArgs } from "@wordpress/url";
import InlineSetting from "./inline-setting";
import CartProductPicker from "./cart-product-picker";

const { apiUrl, nonce, workflowNonce } = window.futureWorkflowEditor;

const requestHeaders = {
    "X-WP-Nonce": nonce,
    "X-PP-Workflow-Nonce": workflowNonce,
};

const normalizeIds = (value) => {
    if (!Array.isArray(value)) return [];
    return value.filter((id) => parseInt(id, 10) > 0);
};

export function CartProductPickerInline({ name, label, defaultValue, onChange, description, helpUrl }) {
    const selectedIds = normalizeIds(defaultValue);
    const selectedIdsKey = selectedIds.join(",");
    const [labelMap, setLabelMap] = useState({});
    const seqRef = useRef(0);

    // Hydrate labels for selected IDs independently of the popup being open.
    useEffect(() => {
        if (selectedIds.length === 0) {
            setLabelMap({});
            return;
        }

        const seq = ++seqRef.current;

        apiFetch({
            path: addQueryArgs(`${apiUrl}/cart-products`, { ids: selectedIdsKey }),
            headers: requestHeaders,
        }).then((results) => {
            if (seq !== seqRef.current) return;
            const rows = Array.isArray(results) ? results : [];
            const map = {};
            rows.forEach((row) => { map[row.id] = row.label; });
            setLabelMap(map);
        });
    }, [selectedIdsKey]);

    const resolvedLabels = useMemo(() => {
        return selectedIds.map((id) =>
            labelMap[id] || sprintf(__("Product #%d", "post-expirator"), id)
        );
    }, [selectedIds, labelMap]);

    const valuePreview = useMemo(() => {
        if (selectedIds.length === 0) {
            return __("Any product", "post-expirator");
        }
        return sprintf(
            /* translators: %d is the number of selected products. */
            _n("%d product", "%d products", selectedIds.length, "post-expirator"),
            selectedIds.length
        );
    }, [selectedIds.length]);

    return (
        <VStack>
            <InlineSetting
                name={name}
                label={label}
                valuePreview={valuePreview}
            >
                <CartProductPicker
                    name={name}
                    label={label}
                    defaultValue={defaultValue}
                    onChange={onChange}
                    description={description}
                    helpUrl={helpUrl}
                />
            </InlineSetting>

            {resolvedLabels.length > 0 && (
                <div className="workflow-editor-panel__row-indented">
                    <ul className="workflow-editor-panel__selected-items">
                        {resolvedLabels.map((productLabel, index) => (
                            <li key={index} title={productLabel}>{productLabel}</li>
                        ))}
                    </ul>
                </div>
            )}
        </VStack>
    );
}

export default CartProductPickerInline;
