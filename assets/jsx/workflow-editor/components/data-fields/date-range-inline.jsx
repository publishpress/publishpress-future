import { useMemo } from "@wordpress/element";
import { __, sprintf } from "@wordpress/i18n";
import InlineSetting from "./inline-setting";
import DateRange from "./date-range";

const formatBound = (val) => {
    if (!val) {
        return __("open", "post-expirator");
    }
    try {
        const d = new Date(val);
        const hasTime = d.getHours() !== 0 || d.getMinutes() !== 0 || d.getSeconds() !== 0;
        const opts = hasTime
            ? { month: "short", day: "numeric", year: "numeric", hour: "2-digit", minute: "2-digit" }
            : { month: "short", day: "numeric", year: "numeric" };
        return d.toLocaleString(undefined, opts);
    } catch {
        return __("open", "post-expirator");
    }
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
