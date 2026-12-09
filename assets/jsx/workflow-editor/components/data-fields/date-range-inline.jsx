import { useMemo } from "@wordpress/element";
import { __ } from "@wordpress/i18n";
import InlineSetting from "./inline-setting";
import DateRange from "./date-range";

const formatBound = (val) => {
    if (!val) {
        return __("open", "post-expirator");
    }
    try {
        return new Date(val).toLocaleDateString(undefined, {
            month: "short",
            day: "numeric",
            year: "numeric",
        });
    } catch {
        return __("open", "post-expirator");
    }
};

export function DateRangeInline({ name, label, defaultValue, onChange, description }) {
    const start = defaultValue?.start || "";
    const end = defaultValue?.end || "";

    const valuePreview = useMemo(() => {
        if (!start && !end) {
            return __("Any date", "post-expirator");
        }
        return `${formatBound(start)} – ${formatBound(end)}`;
    }, [start, end]);

    return (
        <InlineSetting
            name={name}
            label={label}
            valuePreview={valuePreview}
        >
            <DateRange
                name={name}
                label={label}
                defaultValue={defaultValue}
                onChange={onChange}
                description={description}
            />
        </InlineSetting>
    );
}

export default DateRangeInline;
