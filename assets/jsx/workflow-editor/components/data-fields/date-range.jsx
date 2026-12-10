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

function hasTime(iso) {
    if (!iso) return false;
    const d = new Date(iso);
    return d.getHours() !== 0 || d.getMinutes() !== 0 || d.getSeconds() !== 0;
}

function DateBoundPicker({ label, value, onChange }) {
    const [showTime, setShowTime] = useState(hasTime(value));

    const onChangeDate = (nextDate) => {
        if (!nextDate) { onChange(""); return; }
        const next = new Date(nextDate);
        if (value && showTime) {
            const existing = new Date(value);
            next.setHours(existing.getHours(), existing.getMinutes(), existing.getSeconds());
        } else {
            next.setHours(0, 0, 0, 0);
        }
        onChange(next.toISOString());
    };

    const onChangeTime = (timeString) => {
        // TimePicker fires a "yyyy-MM-dd'T'HH:mm:ss" string.
        // Graft its hours/minutes onto the existing date so we don't lose the calendar selection.
        const timeParts = new Date(timeString);
        if (isNaN(timeParts.getTime())) return;
        const base = value ? new Date(value) : new Date();
        base.setHours(timeParts.getHours(), timeParts.getMinutes(), 0, 0);
        if (isNaN(base.getTime())) return;
        onChange(base.toISOString());
    };

    const onClearTime = () => {
        setShowTime(false);
        if (value) {
            const d = new Date(value);
            d.setHours(0, 0, 0, 0);
            onChange(d.toISOString());
        }
    };

    // TimePicker expects a "yyyy-MM-dd'T'HH:mm:ss" string for currentTime.
    const timeValue = value
        ? value.slice(0, 19).replace('Z', '')
        : undefined;

    return (
        <div className="pp-future-workflow-date-range__bound">
            {label && <label>{label}</label>}
            <DatePicker currentDate={value || undefined} onChange={onChangeDate} />
            {showTime ? (
                <>
                    <div className="pp-future-workflow-date-range__time-only">
                        <TimePicker currentTime={timeValue || undefined} onChange={onChangeTime} is12Hour={false} />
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
        const now = value.start || value.end || new Date().toISOString();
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
