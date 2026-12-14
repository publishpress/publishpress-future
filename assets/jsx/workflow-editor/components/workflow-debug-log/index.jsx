import { __, sprintf } from '@wordpress/i18n';
import { useSelect } from '@wordpress/data';
import { useState, useEffect, useRef, useCallback } from '@wordpress/element';
import {
    Button,
    CheckboxControl,
    Modal,
    SelectControl,
    ToolbarItem,
} from '@wordpress/components';
import { addQueryArgs } from '@wordpress/url';
import apiFetch from '@wordpress/api-fetch';
import { bug } from '@wordpress/icons';
import { store as workflowStore } from '../workflow-store';

const LOG_COUNT_OPTIONS = [500, 700, 1000, 2500, 5000, 7500, 10000];
const REFRESH_INTERVAL_OPTIONS = [1, 3, 5, 10, 30, 60];

const preventDefault = (event) => {
    event.preventDefault();
};

const getConfig = () => window.futureWorkflowEditor || {};

export const isWorkflowDebugLogAvailable = () => !! getConfig().isDebugEnabled;

function WorkflowDebugLogModal({ workflowId, onClose }) {
    const config = getConfig();

    const [logCount, setLogCount] = useState(500);
    const [groupByRequest, setGroupByRequest] = useState(true);
    const [triggerActivatedOnly, setTriggerActivatedOnly] = useState(false);
    const [autoRefresh, setAutoRefresh] = useState(false);
    const [refreshInterval, setRefreshInterval] = useState(10);
    const [isRefreshing, setIsRefreshing] = useState(false);
    const [error, setError] = useState('');
    const [logText, setLogText] = useState('');
    const [footerMessage, setFooterMessage] = useState('');
    const [lastRefreshedSeconds, setLastRefreshedSeconds] = useState(null);

    const textareaRef = useRef(null);
    const lastRefreshTimeRef = useRef(null);

    const fetchLogs = useCallback(async () => {
        setIsRefreshing(true);
        setError('');

        try {
            const data = await apiFetch({
                url: addQueryArgs(config.debugLogApiUrl, {
                    log_count: logCount,
                    group_by_request: groupByRequest ? 1 : 0,
                    trigger_activated_only: triggerActivatedOnly ? 1 : 0,
                    workflow_id: workflowId,
                }),
                headers: {
                    'X-WP-Nonce': config.nonce || '',
                },
            });

            if (data.log_text) {
                setLogText(data.log_text);
            } else if (data.total_logs_unfiltered === 0) {
                setLogText(__('Debugging table is currently empty.', 'post-expirator'));
            } else {
                setLogText(__('No log entries found for this workflow.', 'post-expirator'));
            }

            setFooterMessage(typeof data.footer_message === 'string' ? data.footer_message : '');

            lastRefreshTimeRef.current = Date.now();
            setLastRefreshedSeconds(0);
        } catch (e) {
            setError(__('Failed to refresh log data.', 'post-expirator'));
        } finally {
            setIsRefreshing(false);
        }
    }, [logCount, groupByRequest, triggerActivatedOnly, workflowId]);

    // Load on open and whenever the filters change.
    useEffect(() => {
        fetchLogs();
    }, [fetchLogs]);

    // Keep the newest entries in view.
    useEffect(() => {
        if (textareaRef.current) {
            textareaRef.current.scrollTop = textareaRef.current.scrollHeight;
        }
    }, [logText]);

    useEffect(() => {
        if (! autoRefresh) {
            setLastRefreshedSeconds(null);
            return;
        }

        const refreshTimer = window.setInterval(fetchLogs, refreshInterval * 1000);
        const tickTimer = window.setInterval(() => {
            if (lastRefreshTimeRef.current !== null) {
                setLastRefreshedSeconds(Math.floor((Date.now() - lastRefreshTimeRef.current) / 1000));
            }
        }, 1000);

        return () => {
            window.clearInterval(refreshTimer);
            window.clearInterval(tickTimer);
        };
    }, [autoRefresh, refreshInterval, fetchLogs]);

    return (
        <Modal
            title={sprintf(
                /* translators: %d: workflow ID */
                __('Workflow Debug Log (#%d)', 'post-expirator'),
                workflowId
            )}
            onRequestClose={onClose}
            className="workflow-debug-log-modal"
            isFullScreen={false}
        >
            <div className="workflow-debug-log__options">
                <SelectControl
                    label={__('Number of logs to display:', 'post-expirator')}
                    value={logCount}
                    options={LOG_COUNT_OPTIONS.map((count) => ({ label: String(count), value: count }))}
                    onChange={(value) => setLogCount(Number(value))}
                    __nextHasNoMarginBottom
                />

                <CheckboxControl
                    label={__('Group by request', 'post-expirator')}
                    checked={groupByRequest}
                    onChange={setGroupByRequest}
                    __nextHasNoMarginBottom
                />

                <CheckboxControl
                    label={__('Only requests that activated this workflow', 'post-expirator')}
                    checked={triggerActivatedOnly}
                    onChange={setTriggerActivatedOnly}
                    __nextHasNoMarginBottom
                />

                <CheckboxControl
                    label={__('Auto-refresh', 'post-expirator')}
                    checked={autoRefresh}
                    onChange={setAutoRefresh}
                    __nextHasNoMarginBottom
                />

                {autoRefresh && (
                    <SelectControl
                        label={__('Refresh interval:', 'post-expirator')}
                        value={refreshInterval}
                        options={REFRESH_INTERVAL_OPTIONS.map((seconds) => ({
                            label: `${seconds} ${__('seconds', 'post-expirator')}`,
                            value: seconds,
                        }))}
                        onChange={(value) => setRefreshInterval(Number(value))}
                        __nextHasNoMarginBottom
                    />
                )}

                <Button
                    variant="secondary"
                    onClick={fetchLogs}
                    isBusy={isRefreshing}
                    disabled={isRefreshing}
                >
                    {__('Refresh', 'post-expirator')}
                </Button>
            </div>

            <div className="workflow-debug-log__status">
                {isRefreshing && (
                    <span className="workflow-debug-log__refreshing">
                        {__('Refreshing...', 'post-expirator')}
                    </span>
                )}
                {! isRefreshing && autoRefresh && lastRefreshedSeconds !== null && (
                    <span>
                        {__('Last refreshed:', 'post-expirator')} {lastRefreshedSeconds} {__('seconds ago', 'post-expirator')}
                    </span>
                )}
                {error && (
                    <span className="workflow-debug-log__error">{error}</span>
                )}
            </div>

            <textarea
                ref={textareaRef}
                className="workflow-debug-log__textarea"
                readOnly
                value={logText}
            />

            <div className="workflow-debug-log__footer">
                <span>{footerMessage}</span>
                {config.debugLogSettingsUrl && (
                    <a href={config.debugLogSettingsUrl} target="_blank" rel="noopener noreferrer">
                        {__('Open full debug log', 'post-expirator')}
                    </a>
                )}
            </div>
        </Modal>
    );
}

export function WorkflowDebugLogButton({ showIconLabels }) {
    const [isOpen, setIsOpen] = useState(false);

    const { workflowId, isLoadingWorkflow } = useSelect((select) => ({
        workflowId: parseInt(
            select(workflowStore).getWorkflow()?.id || getConfig().workflowId || 0,
            10
        ),
        isLoadingWorkflow: select(workflowStore).isLoadingWorkflow(),
    }));

    if (! isWorkflowDebugLogAvailable()) {
        return null;
    }

    const label = __('Debug Log', 'post-expirator');

    return (
        <>
            <ToolbarItem
                as={Button}
                className="edit-post-header-toolbar__debug-log"
                onMouseDown={preventDefault}
                onClick={() => setIsOpen(true)}
                icon={bug}
                /* translators: button label text should, if possible, be under 16 characters. */
                label={workflowId > 0
                    ? label
                    : __('Save the workflow to view its debug log', 'post-expirator')}
                showTooltip={! showIconLabels}
                disabled={isLoadingWorkflow || workflowId <= 0}
                isPressed={isOpen}
            >
                {showIconLabels && label}
            </ToolbarItem>

            {isOpen && (
                <WorkflowDebugLogModal
                    workflowId={workflowId}
                    onClose={() => setIsOpen(false)}
                />
            )}
        </>
    );
}

export default WorkflowDebugLogButton;
