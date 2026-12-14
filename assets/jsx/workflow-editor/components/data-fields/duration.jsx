import { SelectControl, TextControl } from "@wordpress/components";
import { __experimentalVStack as VStack } from "@wordpress/components";
import { useEffect, useRef } from "@wordpress/element";
import { __ } from "@wordpress/i18n";
import { DescriptionText } from "./description-text";
import "./style.css";

const MINUTES_PER_HOUR = 60;
const MINUTES_PER_DAY = 1440;
const MIN_MINUTES = 1;
const MAX_MINUTES = 525600;

const UNIT_MINUTES = "minutes";
const UNIT_HOURS = "hours";
const UNIT_DAYS = "days";

const UNIT_FACTORS = {
    [UNIT_MINUTES]: 1,
    [UNIT_HOURS]: MINUTES_PER_HOUR,
    [UNIT_DAYS]: MINUTES_PER_DAY,
};

/**
 * @param {unknown} value
 * @returns {number|null}
 */
function readFiniteNumber(value) {
    if (typeof value === "number" && Number.isFinite(value)) {
        return value;
    }

    return null;
}

/**
 * @param {unknown} value
 * @returns {number}
 */
function clampAmount(value) {
    const amount = Number.parseInt(value, 10);

    if (! Number.isFinite(amount) || amount < 1) {
        return 1;
    }

    return amount;
}

/**
 * @param {unknown} value
 * @returns {number}
 */
function clampMinutes(value) {
    const minutes = Math.trunc(Number(value));

    if (! Number.isFinite(minutes) || minutes < MIN_MINUTES) {
        return MIN_MINUTES;
    }

    if (minutes > MAX_MINUTES) {
        return MAX_MINUTES;
    }

    return minutes;
}

/**
 * @param {number} minutes
 * @returns {string}
 */
function deriveUnit(minutes) {
    if (minutes % MINUTES_PER_DAY === 0 && minutes >= MINUTES_PER_DAY) {
        return UNIT_DAYS;
    }

    if (minutes % MINUTES_PER_HOUR === 0 && minutes >= MINUTES_PER_HOUR) {
        return UNIT_HOURS;
    }

    return UNIT_MINUTES;
}

/**
 * @param {object|undefined} node
 * @param {unknown} defaultValue
 * @returns {number}
 */
function resolveMinutes(node, defaultValue) {
    const settings = node?.data?.settings ?? {};
    const storedMinutes = readFiniteNumber(settings.expiresInMinutes);

    if (storedMinutes !== null) {
        return clampMinutes(storedMinutes);
    }

    const storedDays = readFiniteNumber(settings.expiresInDays);

    if (storedDays !== null) {
        return clampMinutes(storedDays * MINUTES_PER_DAY);
    }

    return clampMinutes(defaultValue);
}

export function Duration({
    name,
    label,
    defaultValue,
    onChange,
    description,
    helpUrl,
    node,
}) {
    const didMigrateLegacy = useRef(false);
    const minutes = resolveMinutes(node, defaultValue);
    const unit = deriveUnit(minutes);
    const amount = minutes / UNIT_FACTORS[unit];

    useEffect(() => {
        if (didMigrateLegacy.current || typeof onChange !== "function") {
            return;
        }

        const settings = node?.data?.settings ?? {};

        if (readFiniteNumber(settings.expiresInMinutes) !== null) {
            didMigrateLegacy.current = true;
            return;
        }

        const storedDays = readFiniteNumber(settings.expiresInDays);

        if (storedDays === null) {
            return;
        }

        didMigrateLegacy.current = true;
        onChange(name, clampMinutes(storedDays * MINUTES_PER_DAY));
        onChange("expiresInDays", undefined);
    }, [name, node, onChange]);

    const writeMinutes = (nextAmount, nextUnit) => {
        const factor = UNIT_FACTORS[nextUnit] ?? 1;
        const storedMinutes = clampMinutes(clampAmount(nextAmount) * factor);

        if (typeof onChange === "function") {
            onChange(name, storedMinutes);
        }
    };

    return (
        <VStack>
            <div className="workflow-editor-duration">
                <TextControl
                    className="workflow-editor-duration__amount"
                    label={label}
                    type="number"
                    min={1}
                    step={1}
                    value={amount}
                    onChange={(value) => writeMinutes(value, unit)}
                    __nextHasNoMarginBottom
                />
                <div className="workflow-editor-duration__unit">
                    <SelectControl
                        label={__("Unit", "post-expirator")}
                        hideLabelFromVision
                        value={unit}
                        options={[
                            { label: __("Minutes", "post-expirator"), value: UNIT_MINUTES },
                            { label: __("Hours", "post-expirator"), value: UNIT_HOURS },
                            { label: __("Days", "post-expirator"), value: UNIT_DAYS },
                        ]}
                        onChange={(nextUnit) => writeMinutes(amount, nextUnit)}
                        __nextHasNoMarginBottom
                    />
                </div>
            </div>

            {description && (
                <DescriptionText text={description} helpUrl={helpUrl} />
            )}
        </VStack>
    );
}

export default Duration;
