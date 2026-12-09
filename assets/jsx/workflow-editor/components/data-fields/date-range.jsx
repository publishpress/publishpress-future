import { __experimentalVStack as VStack, PanelRow } from "@wordpress/components";
import { __ } from "@wordpress/i18n";
import { DateTimePicker } from "../../../components/DateTimePicker";
import { DescriptionText } from "./description-text";

const EMPTY_RANGE = {
    start: "",
    end: "",
};

function normalizeRange(value) {
    if (!value || typeof value !== "object") {
        return { ...EMPTY_RANGE };
    }

    return {
        start: typeof value.start === "string" ? value.start : "",
        end: typeof value.end === "string" ? value.end : "",
    };
}

/**
 * Optional inclusive start/end bounds for workflow trigger event dates.
 */
export function DateRange({ name, label, defaultValue, onChange, description }) {
    const value = normalizeRange(defaultValue);

    const onChangeBound = (bound, dateValue) => {
        if (onChange) {
            onChange(name, {
                ...value,
                [bound]: dateValue || "",
            });
        }
    };

    return (
        <VStack>
            <PanelRow>
                <fieldset className="pp-future-workflow-date-range">
                    <legend>{label}</legend>
                    <PanelRow>
                        <div className="pp-future-workflow-date-range__bound">
                            <label>{__("Start", "post-expirator")}</label>
                            <DateTimePicker
                                currentDate={value.start || undefined}
                                onChange={(nextValue) => onChangeBound("start", nextValue)}
                            />
                        </div>
                    </PanelRow>
                    <PanelRow>
                        <div className="pp-future-workflow-date-range__bound">
                            <label>{__("End", "post-expirator")}</label>
                            <DateTimePicker
                                currentDate={value.end || undefined}
                                onChange={(nextValue) => onChangeBound("end", nextValue)}
                            />
                        </div>
                    </PanelRow>
                </fieldset>
            </PanelRow>

            {description && (
                <DescriptionText text={description} />
            )}
        </VStack>
    );
}

export default DateRange;
