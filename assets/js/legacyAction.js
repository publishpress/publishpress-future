/******/ (() => { // webpackBootstrap
/******/ 	"use strict";

;// external "wp.components"
const external_wp_components_namespaceObject = wp.components;
;// external "wp.i18n"
const external_wp_i18n_namespaceObject = wp.i18n;
;// external "wp.data"
const external_wp_data_namespaceObject = wp.data;
;// external "wp.element"
const external_wp_element_namespaceObject = wp.element;
;// ./assets/jsx/components/FutureActionPanelAfterActionField.jsx
function _extends() { return _extends = Object.assign ? Object.assign.bind() : function (n) { for (var e = 1; e < arguments.length; e++) { var t = arguments[e]; for (var r in t) ({}).hasOwnProperty.call(t, r) && (n[r] = t[r]); } return n; }, _extends.apply(null, arguments); }

var FutureActionPanelAfterActionField = function FutureActionPanelAfterActionField(_ref) {
  var children = _ref.children;
  return /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Fill, {
    name: "FutureActionPanelAfterActionField"
  }, children);
};
var FutureActionPanelAfterActionFieldSlot = function FutureActionPanelAfterActionFieldSlot(props) {
  return /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Slot, _extends({
    name: "FutureActionPanelAfterActionField"
  }, props));
};
FutureActionPanelAfterActionField.Slot = FutureActionPanelAfterActionFieldSlot;
/* harmony default export */ const components_FutureActionPanelAfterActionField = ((/* unused pure expression or super */ null && (FutureActionPanelAfterActionField)));
;// ./assets/jsx/legacy-action/index.jsx





var _futureWorkflows = futureWorkflows,
  apiUrl = _futureWorkflows.apiUrl,
  nonce = _futureWorkflows.nonce,
  workflowNonce = _futureWorkflows.workflowNonce,
  workflows = _futureWorkflows.workflows;
var Fields = function Fields(_ref) {
  var storeName = _ref.storeName;
  var defaultWorkflow = workflows.length > 0 ? workflows[0].value : 0;
  var _useSelect = (0,external_wp_data_namespaceObject.useSelect)(function (select) {
      var classicEditor = select('publishpress-future/future-action');
      var blockEditor = select('core/edit-post');
      var quickEdit = select('publishpress-future/future-action-quick-edit');
      var postId = 0;
      if (classicEditor && classicEditor.getPostId) {
        postId = classicEditor.getPostId();
      } else if (blockEditor && blockEditor.getCurrentPostId) {
        postId = blockEditor.getCurrentPostId();
      } else if (quickEdit && quickEdit.getPostId) {
        postId = quickEdit.getPostId();
      }
      return {
        action: select(storeName).getAction(),
        workflowId: select(storeName).getExtraDataByName('workflowId') || defaultWorkflow,
        postId: postId,
        currentStoreWorkflowId: select(storeName).getExtraDataByName('workflowId')
      };
    }),
    action = _useSelect.action,
    workflowId = _useSelect.workflowId,
    postId = _useSelect.postId,
    currentStoreWorkflowId = _useSelect.currentStoreWorkflowId;
  var _dispatch = (0,external_wp_data_namespaceObject.dispatch)(storeName),
    setExtraDataByName = _dispatch.setExtraDataByName;
  var handleActionChange = function handleActionChange(value) {
    setExtraDataByName('workflowId', value);
  };
  (0,external_wp_element_namespaceObject.useEffect)(function () {
    if (postId) {
      try {
        wp.apiFetch({
          url: "".concat(apiUrl, "/post-expiration/").concat(postId),
          headers: {
            'X-WP-Nonce': nonce,
            'X-PP-Workflow-Nonce': workflowNonce
          }
        }).then(function (data) {
          setExtraDataByName('workflowId', data.extraData.workflowId);
        });
      } catch (error) {
        console.error(error);
      }
    }
  }, []);
  if (workflowId && workflowId !== currentStoreWorkflowId) {
    setExtraDataByName('workflowId', workflowId);
  }
  return /*#__PURE__*/React.createElement(React.Fragment, null, workflows.length > 0 && action === 'trigger-workflow' && /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.PanelRow, {
    className: "future-action-panel-content future-action-full-width"
  }, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.SelectControl, {
    label: (0,external_wp_i18n_namespaceObject.__)('Workflow to trigger', 'post-expirator'),
    value: workflowId,
    options: workflows,
    onChange: handleActionChange,
    className: "future-action-workflow"
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: "future_action_pro_workflow",
    value: workflowId
  })), workflows.length === 0 && action === 'trigger-workflow' && /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.PanelRow, {
    className: "future-action-panel-content future-action-full-width"
  }, /*#__PURE__*/React.createElement("p", null, (0,external_wp_i18n_namespaceObject.__)('No compatible workflows available.', 'post-expirator'))));
};
var LegacyActionFields = function LegacyActionFields() {
  return /*#__PURE__*/React.createElement(FutureActionPanelAfterActionField, null, function (_ref2) {
    var storeName = _ref2.storeName;
    return /*#__PURE__*/React.createElement(Fields, {
      storeName: storeName
    });
  });
};
wp.plugins.registerPlugin('legacy-action-plugin', {
  render: LegacyActionFields,
  scope: 'publishpress-future'
});
/******/ })()
;
//# sourceMappingURL=legacyAction.js.map