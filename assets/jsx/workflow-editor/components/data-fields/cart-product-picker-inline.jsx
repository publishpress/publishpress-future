import { useMemo, useState } from "@wordpress/element";
import { __, _n, sprintf } from "@wordpress/i18n";
import { __experimentalVStack as VStack } from "@wordpress/components";
import InlineSetting from "./inline-setting";
import CartProductPicker from "./cart-product-picker";

const normalizeIds = (value) => {
    if (!Array.isArray(value)) {
        return [];
    }
    return value.filter((id) => parseInt(id, 10) > 0);
};

export function CartProductPickerInline({ name, label, defaultValue, onChange, description, helpUrl }) {
    const selectedIds = normalizeIds(defaultValue);
    const [resolvedLabels, setResolvedLabels] = useState([]);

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
                    onLabelsChange={setResolvedLabels}
                />
            </InlineSetting>

            {resolvedLabels.length > 0 && (
                <div className="workflow-editor-panel__row-indented">
                    <ul className="pp-future-cart-product-picker__list">
                        {resolvedLabels.map((productLabel, index) => (
                            <li key={index}>{productLabel}</li>
                        ))}
                    </ul>
                </div>
            )}
        </VStack>
    );
}

export default CartProductPickerInline;
