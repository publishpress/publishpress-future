import { useState } from "@wordpress/element";
import { __experimentalVStack as VStack, PanelRow, Button, DatePicker, TimePicker } from "@wordpress/components";
import { __ } from "@wordpress/i18n";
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

function hasTime(isoString) {
    if (!isoString) return false;
    const d = new Date(isoString);
    return d.getHours() !== 0 || d.getMinutes() !== 0 || d.getSeconds() !== 0;
}

function DateBoundPicker({ label, value, onChange }) {
    const [showTime, setShowTime] = useState(hasTime(value));

    const onChangeDate = (nextDate) => {
        if (!nextDate) {
            onChange("");
            return;
        }
        // Preserve existing time when only date changes.
        if (value && showTime) {
            const existing = new Date(value);
            const next = new Date(nextDate);
            next.setHours(existing.getHours(), existing.getMinutes(), existing.getSeconds());
            onChange(next.toISOString());
        } else {
            const next = new Date(nextDate);
            next.setHours(0, 0, 0, 0);
            onChange(next.toISOString());
        }
    };

    const onChangeTime = ({ hours, minutes }) => {
        const base = value ? new Date(value) : new Date();
        base.setHours(hours, minutes, 0, 0);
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

    const timeValue = value ? (() => {
        const d = new Date(value);
        return { hours: d.getHours(), minutes: d.getMinutes() };
    })() : { hours: 0, minutes: 0 };

    return (
        <div className="pp-future-workflow-date-range__bound">
            <label>{label}</label>
            <DatePicker
                currentDate={value || undefined}
                onChange={onChangeDate}
            />
            {showTime ? (
                <>
                    <TimePicker
                        currentTime={timeValue}
                        onChange={onChangeTime}
                        is12Hour={false}
                    />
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
 * Optional inclusive start/end bounds for workflow trigger event dates.
 * The end date is hidden until the user clicks "Set end date".
 */
export function DateRange({ name, label, defaultValue, onChange, description }) {
    const value = normalizeRange(defaultValue);
    const [showEnd, setShowEnd] = useState(!!value.end);

    const onChangeBound = (bound, dateValue) => {
        if (onChange) {
            onChange(name, {
                ...value,
                [bound]: dateValue || "",
            });
        }
    };

    const onClearEnd = () => {
        setShowEnd(false);
        onChangeBound("end", "");
    };

    return (
        <VStack>
            <PanelRow>
                <fieldset className="pp-future-workflow-date-range">
                    <legend>{label}</legend>
                    <PanelRow>
                        <DateBoundPicker
                            label={__("Start", "post-expirator")}
                            value={value.start}
                            onChange={(nextValue) => onChangeBound("start", nextValue)}
                        />
                    </PanelRow>

                    {showEnd ? (
                        <PanelRow>
                            <div className="pp-future-workflow-date-range__bound">
                                <DateBoundPicker
                                    label={__("End", "post-expirator")}
                                    value={value.end}
                                    onChange={(nextValue) => onChangeBound("end", nextValue)}
                                />
                                <Button variant="link" isDestructive onClick={onClearEnd}>
                                    {__("Remove end date", "post-expirator")}
                                </Button>
                            </div>
                        </PanelRow>
                    ) : (
                        <PanelRow>
                            <Button variant="secondary" onClick={() => setShowEnd(true)}>
                                {__("Set end date", "post-expirator")}
                            </Button>
                        </PanelRow>
                    )}
                </fieldset>
            </PanelRow>

            {description && (
                <DescriptionText text={description} />
            )}
        </VStack>
    );
}

export default DateRange;
