import { useState, useCallback } from "@wordpress/element";
import {
    __experimentalVStack as VStack,
    PanelRow,
    Button,
    DatePicker,
    TimePicker,
    SelectControl,
} from "@wordpress/components";
import { __ } from "@wordpress/i18n";
import { DescriptionText } from "./description-text";

const EMPTY_RANGE = { start: "", end: "" };

const MODE_ANY   = "any";
const MODE_EXACT = "exact";
const MODE_FROM  = "from";
const MODE_RANGE = "range";
const MODE_UNTIL = "until";

const MODE_OPTIONS = [
    { value: MODE_ANY,   label: __("Any date",                   "post-expirator") },
    { value: MODE_EXACT, label: __("At exact date",             "post-expirator") },
    { value: MODE_FROM,  label: __("From date (open end)",       "post-expirator") },
    { value: MODE_RANGE, label: __("From date to specific date", "post-expirator") },
    { value: MODE_UNTIL, label: __("Until specific date",        "post-expirator") },
];

function normalizeRange(value) {
    if (!value || typeof value !== "object") return { ...EMPTY_RANGE };
    return {
        start: typeof value.start === "string" ? value.start : "",
        end:   typeof value.end   === "string" ? value.end   : "",
    };
}

function deriveMode({ start, end }) {
    if (start && end) return start === end ? MODE_EXACT : MODE_RANGE;
    if (start)        return MODE_FROM;
    if (end)          return MODE_UNTIL;
    return MODE_ANY;
}

const pad = (n) => String(n).padStart(2, "0");

/**
 * A bound without a time is stored as "YYYY-MM-DD" and compared by calendar date
 * (in the site timezone). A bound with a time is stored as an ISO 8601 timestamp.
 */
export function isDateOnly(value) {
    return typeof value === "string" && /^\d{4}-\d{2}-\d{2}$/.test(value);
}

function hasTime(value) {
    return !!value && !isDateOnly(value);
}

function toDateOnly(date) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/**
 * Parses a stored bound into a local Date. "YYYY-MM-DD" is read as local midnight,
 * not UTC midnight, so the calendar shows the same day that was picked.
 */
export function parseBound(value) {
    if (!value) return null;
    if (isDateOnly(value)) {
        const [y, m, d] = value.split("-").map(Number);
        return new Date(y, m - 1, d);
    }
    const date = new Date(value);
    return isNaN(date.getTime()) ? null : date;
}

// Local "yyyy-MM-ddTHH:mm:ss", the format DatePicker and TimePicker expect.
function toPickerValue(date) {
    return `${toDateOnly(date)}T${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
}

function DateBoundPicker({ label, value, onChange }) {
    const [showTime, setShowTime] = useState(hasTime(value));
    const current = parseBound(value);

    const onChangeDate = (nextDate) => {
        if (!nextDate) { onChange(""); return; }
        const next = new Date(nextDate);
        if (isNaN(next.getTime())) return;

        if (showTime && current) {
            next.setHours(current.getHours(), current.getMinutes(), current.getSeconds(), 0);
            onChange(next.toISOString());
            return;
        }

        onChange(toDateOnly(next));
    };

    const onChangeTime = (timeString) => {
        // TimePicker fires a "yyyy-MM-dd'T'HH:mm:ss" string.
        // Graft its hours/minutes onto the selected date so we don't lose the calendar selection.
        const timeParts = new Date(timeString);
        if (isNaN(timeParts.getTime())) return;
        const base = current ? new Date(current) : new Date();
        base.setHours(timeParts.getHours(), timeParts.getMinutes(), 0, 0);
        onChange(base.toISOString());
    };

    const onClearTime = () => {
        setShowTime(false);
        if (current) {
            onChange(toDateOnly(current));
        }
    };

    const pickerValue = current ? toPickerValue(current) : undefined;

    return (
        <div className="pp-future-workflow-date-range__bound">
            {label && <label>{label}</label>}
            <DatePicker currentDate={pickerValue} onChange={onChangeDate} />
            {showTime ? (
                <>
                    <div className="pp-future-workflow-date-range__time-only">
                        <TimePicker currentTime={pickerValue} onChange={onChangeTime} is12Hour={false} />
                    </div>
                    <Button variant="link" isDestructive onClick={onClearTime}>
                        {__("Remove time", "post-expirator")}
                    </Button>
                </>
            ) : (
                <Button variant="secondary" onClick={() => setShowTime(true)}>
                    {__("Set time", "post-expirator")}
                </Button>
            )}
        </div>
    );
}

/**
 * Flexible date filter: exact date, open-ended range, closed range, or until date.
 * Mode is derived from which bounds are set; both bounds are always stored as ISO strings.
 */
export function DateRange({ name, label, defaultValue, onChange, description, hideLabel = false }) {
    const value = normalizeRange(defaultValue);
    const [mode, setMode] = useState(() => deriveMode(value));

    const emit = useCallback((next) => {
        if (onChange) onChange(name, next);
    }, [onChange, name]);

    const onChangeMode = (nextMode) => {
        setMode(nextMode);
        // Default to today without a time, matching the hidden time picker.
        const now = value.start || value.end || toDateOnly(new Date());
        switch (nextMode) {
            case MODE_ANY:
                emit({ ...EMPTY_RANGE });
                break;
            case MODE_EXACT:
                emit({ start: value.start || now, end: value.start || now });
                break;
            case MODE_FROM:
                emit({ start: value.start || now, end: "" });
                break;
            case MODE_RANGE:
                emit({ start: value.start || now, end: value.end || "" });
                break;
            case MODE_UNTIL:
                emit({ start: "", end: value.end || now });
                break;
        }
    };

    const onChangeStart = (nextStart) => {
        const next = { ...value, start: nextStart };
        if (mode === MODE_EXACT) next.end = nextStart;
        emit(next);
    };

    const onChangeEnd = (nextEnd) => emit({ ...value, end: nextEnd });

    return (
        <VStack>
            <PanelRow>
                <fieldset className="pp-future-workflow-date-range">
                    {!hideLabel && <legend>{label}</legend>}

                    <PanelRow>
                        <SelectControl
                            label={__("Type", "post-expirator")}
                            value={mode}
                            options={MODE_OPTIONS}
                            onChange={onChangeMode}
                            __nextHasNoMarginBottom
                        />
                    </PanelRow>

                    {(mode === MODE_EXACT || mode === MODE_FROM || mode === MODE_RANGE) && (
                        <PanelRow>
                            <DateBoundPicker
                                label={mode === MODE_EXACT
                                    ? ""
                                    : __("Start", "post-expirator")}
                                value={value.start}
                                onChange={onChangeStart}
                            />
                        </PanelRow>
                    )}

                    {(mode === MODE_RANGE || mode === MODE_UNTIL) && (
                        <PanelRow>
                            <DateBoundPicker
                                label={__("End", "post-expirator")}
                                value={value.end}
                                onChange={onChangeEnd}
                            />
                        </PanelRow>
                    )}
                </fieldset>
            </PanelRow>

            {description && <DescriptionText text={description} />}
        </VStack>
    );
}

export default DateRange;
