import { useMemo } from "@wordpress/element";
import { __, _n, sprintf } from "@wordpress/i18n";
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
    );
}

export default CartProductPickerInline;
