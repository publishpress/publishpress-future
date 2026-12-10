import { useMemo } from "@wordpress/element";
import { __, sprintf } from "@wordpress/i18n";
import InlineSetting from "./inline-setting";
import DateRange, { isDateOnly, parseBound } from "./date-range";

const formatBound = (val) => {
    const date = parseBound(val);
    if (!date) {
        return __("open", "post-expirator");
    }
    const opts = isDateOnly(val)
        ? { month: "short", day: "numeric", year: "numeric" }
        : { month: "short", day: "numeric", year: "numeric", hour: "2-digit", minute: "2-digit" };
    return date.toLocaleString(undefined, opts);
};

export function DateRangeInline({ name, label, defaultValue, onChange, description }) {
    const start = defaultValue?.start || "";
    const end = defaultValue?.end || "";

    const valuePreview = useMemo(() => {
        if (!start && !end) return __("Any date", "post-expirator");
        if (start && end && start === end) return formatBound(start);
        if (start && !end) return sprintf(/* translators: %s is a formatted date */ __("From %s", "post-expirator"), formatBound(start));
        if (!start && end) return sprintf(/* translators: %s is a formatted date */ __("Until %s", "post-expirator"), formatBound(end));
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
                hideLabel
            />
        </InlineSetting>
    );
}

export default DateRangeInline;
