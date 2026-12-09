/******/ (() => { // webpackBootstrap
/******/ 	"use strict";

;// external "wp.element"
const external_wp_element_namespaceObject = wp.element;
;// ./assets/jsx/workflow-editor-settings/scheduled-steps-cleanup.jsx
function _slicedToArray(r, e) { return _arrayWithHoles(r) || _iterableToArrayLimit(r, e) || _unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function _arrayWithHoles(r) { if (Array.isArray(r)) return r; }

var _publishpressFutureSe = publishpressFutureSettingsAdvanced,
  settings = _publishpressFutureSe.settings,
  scheduled_steps_cleanup_text = _publishpressFutureSe.text;
var ScheduledStepsCleanupSettings = function ScheduledStepsCleanupSettings() {
  var _useState = (0,external_wp_element_namespaceObject.useState)(settings.scheduledStepsCleanupStatus),
    _useState2 = _slicedToArray(_useState, 2),
    cleanupStatus = _useState2[0],
    setCleanupStatus = _useState2[1];
  var _useState3 = (0,external_wp_element_namespaceObject.useState)(settings.scheduledStepsCleanupRetention),
    _useState4 = _slicedToArray(_useState3, 2),
    cleanupRetention = _useState4[0],
    setCleanupRetention = _useState4[1];
  return /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("th", {
    scope: "row"
  }, scheduled_steps_cleanup_text.scheduledStepsCleanup), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("fieldset", {
    className: "pp-a11y-fieldset",
    style: {
      border: 0,
      margin: 0,
      padding: 0,
      minWidth: 0
    }
  }, /*#__PURE__*/React.createElement("legend", {
    className: "screen-reader-text"
  }, scheduled_steps_cleanup_text.scheduledStepsCleanup), /*#__PURE__*/React.createElement("div", {
    className: "pp-settings-field-row"
  }, /*#__PURE__*/React.createElement("input", {
    type: "radio",
    checked: cleanupStatus,
    name: "future-step-schedule-cleanup",
    id: "future-step-schedule-cleanup-enabled",
    onChange: function onChange() {
      return setCleanupStatus(true);
    },
    value: "1"
  }), /*#__PURE__*/React.createElement("label", {
    htmlFor: "future-step-schedule-cleanup-enabled"
  }, scheduled_steps_cleanup_text.scheduledStepsCleanupEnable), /*#__PURE__*/React.createElement("p", {
    className: "description offset"
  }, scheduled_steps_cleanup_text.scheduledStepsCleanupEnableDesc), cleanupStatus && /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("div", {
    className: "pp-settings-field-row",
    style: {
      marginLeft: '24px',
      marginTop: '12px',
      marginBottom: '12px'
    }
  }, /*#__PURE__*/React.createElement("label", {
    htmlFor: "future-step-schedule-cleanup-retention",
    style: {
      marginRight: '4px'
    }
  }, scheduled_steps_cleanup_text.scheduledStepsCleanupRetention), /*#__PURE__*/React.createElement("input", {
    type: "number",
    id: "future-step-schedule-cleanup-retention",
    value: cleanupRetention,
    placeholder: "30",
    name: "future-step-schedule-cleanup-retention",
    style: {
      width: '60px'
    },
    onChange: function onChange(e) {
      return setCleanupRetention(e.target.value);
    }
  }), /*#__PURE__*/React.createElement("span", {
    style: {
      marginLeft: '4px'
    }
  }, scheduled_steps_cleanup_text.days), /*#__PURE__*/React.createElement("p", {
    className: "description"
  }, scheduled_steps_cleanup_text.scheduledStepsCleanupRetentionDesc)))), /*#__PURE__*/React.createElement("div", {
    className: "pp-settings-field-row"
  }, /*#__PURE__*/React.createElement("input", {
    type: "radio",
    checked: !cleanupStatus,
    name: "future-step-schedule-cleanup",
    id: "future-step-schedule-cleanup-disabled",
    onChange: function onChange() {
      return setCleanupStatus(false);
    },
    value: "0"
  }), /*#__PURE__*/React.createElement("label", {
    htmlFor: "future-step-schedule-cleanup-disabled"
  }, scheduled_steps_cleanup_text.scheduledStepsCleanupDisable), /*#__PURE__*/React.createElement("p", {
    className: "description offset"
  }, scheduled_steps_cleanup_text.scheduledStepsCleanupDisableDesc)))));
};
;// ./assets/jsx/settings-advanced.jsx


var settings_advanced_publishpressFutureSe = publishpressFutureSettingsAdvanced,
  settingsTab = settings_advanced_publishpressFutureSe.settingsTab;
if ('advanced' === settingsTab) {
  var scheduledStepsCleanupContainer = document.getElementById('scheduled-steps-cleanup-settings');
  if (scheduledStepsCleanupContainer) {
    var root = (0,external_wp_element_namespaceObject.createRoot)(scheduledStepsCleanupContainer);
    root.render(/*#__PURE__*/React.createElement(ScheduledStepsCleanupSettings, null));
  }
}
/******/ })()
;
//# sourceMappingURL=settingsAdvanced.js.map