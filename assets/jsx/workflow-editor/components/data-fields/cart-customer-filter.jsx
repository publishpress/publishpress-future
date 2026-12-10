import { FormTokenField, SelectControl, __experimentalVStack as VStack } from "@wordpress/components";
import { useEffect, useState } from "@wordpress/element";
import { useDebounce } from "@wordpress/compose";
import apiFetch from "@wordpress/api-fetch";
import { addQueryArgs } from "@wordpress/url";
import { __, _n, sprintf } from "@wordpress/i18n";
import { DescriptionText } from "./description-text";
import InlineSetting from "./inline-setting";
import Select from "./select";

const fetchUsers = (query, signal) => apiFetch({
    url: addQueryArgs(window.futureWorkflowEditor.usersApiUrl, {
        context: "edit",
        _fields: "id,name",
        ...query,
    }),
    headers: { "X-WP-Nonce": window.futureWorkflowEditor.nonce },
    signal,
});

const toUserOption = ({ id, name }) => ({
    value: id,
    label: sprintf(
        /* translators: %1$s is the user's display name, %2$d is their WordPress user ID. */
        __("%1$s (#%2$d)", "post-expirator"),
        name,
        id
    ),
});

function useCustomerUserOptions(selectedIds) {
    const [users, setUsers] = useState({});
    const idsToLoad = selectedIds.join(",");

    useEffect(() => {
        if (!idsToLoad) {
            return;
        }

        const controller = new AbortController();
        const ids = idsToLoad.split(",");
        const requests = [];

        for (let offset = 0; offset < ids.length; offset += 100) {
            const include = ids.slice(offset, offset + 100);
            requests.push(fetchUsers({ include, per_page: include.length }, controller.signal));
        }

        Promise.all(requests).then((results) => {
            const options = results.flat().map(toUserOption);
            setUsers((current) => ({
                ...current,
                ...Object.fromEntries(options.map((option) => [option.value, option])),
            }));
        }).catch(() => {
            // Keep the stored IDs visible when a user was deleted or the lookup is unavailable.
        });

        return () => controller.abort();
    }, [idsToLoad]);

    const options = selectedIds.map((id) => users[id] ?? {
        value: id,
        label: sprintf(
            /* translators: %d is the WordPress user ID. */
            __("User #%d", "post-expirator"),
            id
        ),
    });

    const rememberUsers = (options) => {
        setUsers((current) => ({
            ...current,
            ...Object.fromEntries(options.map((option) => [option.value, option])),
        }));
    };

    return [options, rememberUsers];
}

function CustomerUserPicker({ selected, onChange }) {
    const [search, setSearch] = useState("");
    const [suggestions, setSuggestions] = useState([]);
    const [searchFailed, setSearchFailed] = useState(false);
    const updateSearch = useDebounce(setSearch, 250);

    useEffect(() => {
        const controller = new AbortController();

        fetchUsers({ search, per_page: 20 }, controller.signal)
            .then((rows) => {
                setSuggestions(rows.map(toUserOption));
                setSearchFailed(false);
            })
            .catch(() => {
                if (!controller.signal.aborted) {
                    setSuggestions([]);
                    setSearchFailed(true);
                }
            });

        return () => controller.abort();
    }, [search]);

    const optionsByLabel = new Map([...selected, ...suggestions].map((option) => [option.label, option]));

    return (
        <>
            <FormTokenField
                label={__("Users", "post-expirator")}
                value={selected.map((option) => option.label)}
                suggestions={suggestions.map((option) => option.label)}
                onInputChange={updateSearch}
                onChange={(labels) => {
                    const options = labels.map((tokenLabel) => optionsByLabel.get(tokenLabel)).filter(Boolean);
                    onChange(options);
                    updateSearch("");
                }}
                __experimentalValidateInput={(tokenLabel) => optionsByLabel.has(tokenLabel)}
                __experimentalExpandOnFocus
                __experimentalAutoSelectFirstMatch
            />
            <DescriptionText text={searchFailed
                ? __("Could not load WordPress users.", "post-expirator")
                : __("Select at least one user.", "post-expirator")} />
        </>
    );
}

export default function CartCustomerFilter({ name, label, defaultValue, onChange, settings }) {
    const { mode = "any", userIds = [], roles = [] } = defaultValue ?? {};
    const selectedIds = Array.isArray(userIds)
        ? userIds.map(Number).filter((id) => Number.isInteger(id) && id > 0)
        : [];
    const roleOptions = window.futureWorkflowEditor.userRoles;
    const [selectedUsers, rememberUsers] = useCustomerUserOptions(mode === "user" ? selectedIds : []);
    const selectedRoles = mode === "role" && Array.isArray(roles)
        ? roles.map((role) => ({ value: role, label: roleOptions.find((option) => option.value === role)?.label ?? role }))
        : [];
    const selectedOptions = mode === "user" ? selectedUsers : selectedRoles;
    const count = selectedOptions.length;
    let valuePreview = settings.options.find((option) => option.value === mode)?.label;

    if (mode === "any") {
        valuePreview = __("Any customer", "post-expirator");
    } else if (count > 0 && mode === "user") {
        valuePreview = sprintf(
            /* translators: %d is the number of selected WordPress users. */
            _n("%d user", "%d users", count, "post-expirator"),
            count
        );
    } else if (count > 0 && mode === "role") {
        valuePreview = sprintf(
            /* translators: %d is the number of selected WordPress user roles. */
            _n("%d user role", "%d user roles", count, "post-expirator"),
            count
        );
    }

    return (
        <VStack>
            <InlineSetting name={name} label={label} valuePreview={valuePreview}>
                <VStack>
                    <SelectControl
                        label={label}
                        options={settings.options}
                        value={mode}
                        onChange={(value) => onChange(name, { mode: value, userIds, roles })}
                    />
                    {mode === "user" && (
                        <CustomerUserPicker
                            selected={selectedUsers}
                            onChange={(options) => {
                                rememberUsers(options);
                                onChange(name, { mode, userIds: options.map((option) => option.value), roles });
                            }}
                        />
                    )}
                    {mode === "role" && (
                        <Select
                            name={name}
                            label={__("User roles", "post-expirator")}
                            defaultValue={roles}
                            settings={{ multiple: true, options: roleOptions }}
                            description={__("Select at least one role.", "post-expirator")}
                            onChange={(_, value) => onChange(name, { mode, userIds, roles: value })}
                        />
                    )}
                </VStack>
            </InlineSetting>
            {count > 0 && (
                <div className="workflow-editor-panel__row-indented">
                    <ul className="workflow-editor-panel__selected-items">
                        {selectedOptions.map((option) => (
                            <li key={option.value} title={option.label}>{option.label}</li>
                        ))}
                    </ul>
                </div>
            )}
        </VStack>
    );
}
