import { SelectControl, __experimentalVStack as VStack } from "@wordpress/components";
import InlineMultiSelect from "../inline-multi-select";
import { DescriptionText } from "./description-text";

export function Select({ name, label, defaultValue, onChange, settings, description, helpUrl }) {
    let options = settings['options'];

    if (!options) {
        console.log('No options found for list', name);
        return null;
    }

    if (settings?.multiple) {
        const allowedValues = options.map((option) => option.value);
        const selectedValues = Array.isArray(defaultValue)
            ? defaultValue.filter((value) => allowedValues.includes(value))
            : [];

        return (
            <VStack>
                <InlineMultiSelect
                    label={label}
                    value={selectedValues}
                    suggestions={options}
                    expandOnFocus={true}
                    autoSelectFirstMatch={true}
                    onChange={(values) => onChange(
                        name,
                        values.filter((value) => allowedValues.includes(value))
                    )}
                />

                {description && (
                    <DescriptionText text={description} helpUrl={helpUrl} />
                )}
            </VStack>
        );
    }

    return (
        <SelectControl
            label={label}
            options={options}
            value={defaultValue}
            onChange={(value) => onChange(name, value)}
        />
    );
}

export default Select;
