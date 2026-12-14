import { FormTokenField, __experimentalVStack as VStack } from "@wordpress/components";
import { DescriptionText } from "./description-text";

const toPositiveIntegers = (values) => {
    if (!Array.isArray(values)) {
        return [];
    }

    const unique = [];

    values.forEach((value) => {
        const text = String(value).trim();

        if (!/^\d+$/.test(text)) {
            return;
        }

        const number = parseInt(text, 10);

        if (number > 0 && !unique.includes(number)) {
            unique.push(number);
        }
    });

    return unique;
};

/**
 * Free-entry list of positive integers (for example product IDs). Stored as number[].
 */
export function IntegerList({ name, label, defaultValue, onChange, description, helpUrl }) {
    const values = toPositiveIntegers(defaultValue);

    return (
        <VStack>
            <FormTokenField
                label={label}
                value={values.map(String)}
                onChange={(tokens) => onChange(name, toPositiveIntegers(tokens))}
                __experimentalValidateInput={(token) => /^\s*\d+\s*$/.test(token) && parseInt(token, 10) > 0}
            />

            {description && (
                <DescriptionText text={description} helpUrl={helpUrl} />
            )}
        </VStack>
    );
}

export default IntegerList;
