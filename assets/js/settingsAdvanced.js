/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ "./assets/jsx/workflow-editor-settings/ai-model-picker.jsx"
/*!*****************************************************************!*\
  !*** ./assets/jsx/workflow-editor-settings/ai-model-picker.jsx ***!
  \*****************************************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   AiModelPicker: () => (/* binding */ AiModelPicker)
/* harmony export */ });
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! @wordpress/api-fetch */ "@wordpress/api-fetch");
/* harmony import */ var _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2___default = /*#__PURE__*/__webpack_require__.n(_wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2__);
function _slicedToArray(r, e) { return _arrayWithHoles(r) || _iterableToArrayLimit(r, e) || _unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function _arrayWithHoles(r) { if (Array.isArray(r)) return r; }



function AiModelPicker(_ref) {
  var url = _ref.url,
    nonce = _ref.nonce,
    model = _ref.model,
    provider = _ref.provider;
  var _useState = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)([]),
    _useState2 = _slicedToArray(_useState, 2),
    providers = _useState2[0],
    setProviders = _useState2[1];
  var _useState3 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(''),
    _useState4 = _slicedToArray(_useState3, 2),
    selection = _useState4[0],
    setSelection = _useState4[1];
  var _useState5 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(true),
    _useState6 = _slicedToArray(_useState5, 2),
    loading = _useState6[0],
    setLoading = _useState6[1];
  var _useState7 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(false),
    _useState8 = _slicedToArray(_useState7, 2),
    failed = _useState8[0],
    setFailed = _useState8[1];
  var _useState9 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(false),
    _useState0 = _slicedToArray(_useState9, 2),
    partial = _useState0[0],
    setPartial = _useState0[1];
  var _useState1 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(0),
    _useState10 = _slicedToArray(_useState1, 2),
    attempt = _useState10[0],
    setAttempt = _useState10[1];
  var savedValue = provider && model ? JSON.stringify({
    provider: provider,
    model: model
  }) : '';
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(function () {
    var active = true;
    setLoading(true);
    setFailed(false);
    _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2___default()({
      url: url,
      headers: {
        'X-WP-Nonce': nonce
      }
    }).then(function (result) {
      var _result$providers$fin;
      if (!active) {
        return;
      }
      if (!Array.isArray(result === null || result === void 0 ? void 0 : result.providers) || !Array.isArray(result === null || result === void 0 ? void 0 : result.failedProviders) || !result.providers.every(function (group) {
        return Array.isArray(group.models);
      })) {
        throw new Error('Invalid model catalog');
      }
      var available = result.providers.flatMap(function (group) {
        return group.models;
      });
      var legacyMatches = available.filter(function (item) {
        return item.id === model;
      });
      var exact = (_result$providers$fin = result.providers.find(function (group) {
        return group.id === provider;
      })) === null || _result$providers$fin === void 0 ? void 0 : _result$providers$fin.models.find(function (item) {
        return item.id === model;
      });
      setProviders(result.providers);
      setPartial(result.failedProviders.length > 0);
      setSelection(function (current) {
        return current || (exact === null || exact === void 0 ? void 0 : exact.value) || savedValue || (legacyMatches.length === 1 ? legacyMatches[0].value : '');
      });
      setLoading(false);
    }).catch(function () {
      if (active) {
        setFailed(true);
        setLoading(false);
      }
    });
    return function () {
      active = false;
    };
  }, [url, nonce, model, provider, savedValue, attempt]);
  var available = providers.flatMap(function (group) {
    return group.models;
  });
  var unavailable = selection !== '' && !available.some(function (item) {
    return item.value === selection;
  });
  var noModels = available.length === 0;
  return /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("select", {
    id: "future-ai-workflow-model",
    name: "future-ai-workflow-model",
    value: selection,
    disabled: loading || failed || noModels,
    "aria-busy": loading,
    "aria-describedby": "future-ai-workflow-model-status",
    onChange: function onChange(event) {
      return setSelection(event.target.value);
    }
  }, /*#__PURE__*/React.createElement("option", {
    value: ""
  }, loading ? (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Loading models…', 'post-expirator') : noModels ? (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('No text-generation models available', 'post-expirator') : (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Choose a model', 'post-expirator')), unavailable && /*#__PURE__*/React.createElement("option", {
    value: selection,
    disabled: true
  }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)((0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Saved model unavailable: %s', 'post-expirator'), model)), providers.map(function (group) {
    return /*#__PURE__*/React.createElement("optgroup", {
      key: group.id,
      label: group.label
    }, group.models.map(function (item) {
      return /*#__PURE__*/React.createElement("option", {
        key: item.value,
        value: item.value
      }, item.label);
    }));
  })), /*#__PURE__*/React.createElement("p", {
    id: "future-ai-workflow-model-status",
    className: "description",
    role: "status"
  }, failed || partial ? (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Some models could not be loaded. Check WordPress Connections or try again.', 'post-expirator') : !loading && noModels ? (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Connect an AI provider in WordPress Connections to choose a model.', 'post-expirator') : unavailable ? (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('The saved model is unavailable. Choose an available model to replace it.', 'post-expirator') : ''), (failed || partial) && /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "button",
    disabled: loading,
    onClick: function onClick() {
      return setAttempt(attempt + 1);
    }
  }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Retry loading models', 'post-expirator')));
}

/***/ },

/***/ "./assets/jsx/workflow-editor-settings/scheduled-steps-cleanup.jsx"
/*!*************************************************************************!*\
  !*** ./assets/jsx/workflow-editor-settings/scheduled-steps-cleanup.jsx ***!
  \*************************************************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   ScheduledStepsCleanupSettings: () => (/* binding */ ScheduledStepsCleanupSettings)
/* harmony export */ });
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__);
function _slicedToArray(r, e) { return _arrayWithHoles(r) || _iterableToArrayLimit(r, e) || _unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function _arrayWithHoles(r) { if (Array.isArray(r)) return r; }

var _publishpressFutureSe = publishpressFutureSettingsAdvanced,
  settings = _publishpressFutureSe.settings,
  text = _publishpressFutureSe.text;
var ScheduledStepsCleanupSettings = function ScheduledStepsCleanupSettings() {
  var _useState = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(settings.scheduledStepsCleanupStatus),
    _useState2 = _slicedToArray(_useState, 2),
    cleanupStatus = _useState2[0],
    setCleanupStatus = _useState2[1];
  var _useState3 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(settings.scheduledStepsCleanupRetention),
    _useState4 = _slicedToArray(_useState3, 2),
    cleanupRetention = _useState4[0],
    setCleanupRetention = _useState4[1];
  return /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("th", {
    scope: "row"
  }, text.scheduledStepsCleanup), /*#__PURE__*/React.createElement("td", null, /*#__PURE__*/React.createElement("fieldset", {
    className: "pp-a11y-fieldset",
    style: {
      border: 0,
      margin: 0,
      padding: 0,
      minWidth: 0
    }
  }, /*#__PURE__*/React.createElement("legend", {
    className: "screen-reader-text"
  }, text.scheduledStepsCleanup), /*#__PURE__*/React.createElement("div", {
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
  }, text.scheduledStepsCleanupEnable), /*#__PURE__*/React.createElement("p", {
    className: "description offset"
  }, text.scheduledStepsCleanupEnableDesc), cleanupStatus && /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("div", {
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
  }, text.scheduledStepsCleanupRetention), /*#__PURE__*/React.createElement("input", {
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
  }, text.days), /*#__PURE__*/React.createElement("p", {
    className: "description"
  }, text.scheduledStepsCleanupRetentionDesc)))), /*#__PURE__*/React.createElement("div", {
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
  }, text.scheduledStepsCleanupDisable), /*#__PURE__*/React.createElement("p", {
    className: "description offset"
  }, text.scheduledStepsCleanupDisableDesc)))));
};

/***/ },

/***/ "@wordpress/api-fetch"
/*!******************************!*\
  !*** external "wp.apiFetch" ***!
  \******************************/
(module) {

module.exports = wp.apiFetch;

/***/ },

/***/ "@wordpress/element"
/*!*****************************!*\
  !*** external "wp.element" ***!
  \*****************************/
(module) {

module.exports = wp.element;

/***/ },

/***/ "@wordpress/i18n"
/*!**************************!*\
  !*** external "wp.i18n" ***!
  \**************************/
(module) {

module.exports = wp.i18n;

/***/ }

/******/ 	});
/************************************************************************/
/******/ 	// The module cache
/******/ 	var __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		var cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Check if module exists (development only)
/******/ 		if (__webpack_modules__[moduleId] === undefined) {
/******/ 			var e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		var module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
/******/ 	/* webpack/runtime/compat get default export */
/******/ 	(() => {
/******/ 		// getDefaultExport function for compatibility with non-harmony modules
/******/ 		__webpack_require__.n = (module) => {
/******/ 			var getter = module && module.__esModule ?
/******/ 				() => (module['default']) :
/******/ 				() => (module);
/******/ 			__webpack_require__.d(getter, { a: getter });
/******/ 			return getter;
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/define property getters */
/******/ 	(() => {
/******/ 		// define getter functions for harmony exports
/******/ 		__webpack_require__.d = (exports, definition) => {
/******/ 			for(var key in definition) {
/******/ 				if(__webpack_require__.o(definition, key) && !__webpack_require__.o(exports, key)) {
/******/ 					Object.defineProperty(exports, key, { enumerable: true, get: definition[key] });
/******/ 				}
/******/ 			}
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	(() => {
/******/ 		__webpack_require__.o = (obj, prop) => (Object.prototype.hasOwnProperty.call(obj, prop))
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/make namespace object */
/******/ 	(() => {
/******/ 		// define __esModule on exports
/******/ 		__webpack_require__.r = (exports) => {
/******/ 			if(typeof Symbol !== 'undefined' && Symbol.toStringTag) {
/******/ 				Object.defineProperty(exports, Symbol.toStringTag, { value: 'Module' });
/******/ 			}
/******/ 			Object.defineProperty(exports, '__esModule', { value: true });
/******/ 		};
/******/ 	})();
/******/ 	
/************************************************************************/
var __webpack_exports__ = {};
// This entry needs to be wrapped in an IIFE because it needs to be isolated against other modules in the chunk.
(() => {
/*!******************************************!*\
  !*** ./assets/jsx/settings-advanced.jsx ***!
  \******************************************/
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _workflow_editor_settings_scheduled_steps_cleanup__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! ./workflow-editor-settings/scheduled-steps-cleanup */ "./assets/jsx/workflow-editor-settings/scheduled-steps-cleanup.jsx");
/* harmony import */ var _workflow_editor_settings_ai_model_picker__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! ./workflow-editor-settings/ai-model-picker */ "./assets/jsx/workflow-editor-settings/ai-model-picker.jsx");



var _publishpressFutureSe = publishpressFutureSettingsAdvanced,
  settingsTab = _publishpressFutureSe.settingsTab;
if ('advanced' === settingsTab) {
  var scheduledStepsCleanupContainer = document.getElementById('scheduled-steps-cleanup-settings');
  if (scheduledStepsCleanupContainer) {
    var root = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createRoot)(scheduledStepsCleanupContainer);
    root.render(/*#__PURE__*/React.createElement(_workflow_editor_settings_scheduled_steps_cleanup__WEBPACK_IMPORTED_MODULE_1__.ScheduledStepsCleanupSettings, null));
  }
  var modelPicker = document.getElementById('future-ai-workflow-model-picker');
  if (modelPicker) {
    (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createRoot)(modelPicker).render(/*#__PURE__*/React.createElement(_workflow_editor_settings_ai_model_picker__WEBPACK_IMPORTED_MODULE_2__.AiModelPicker, modelPicker.dataset));
  }
}
})();

/******/ })()
;
//# sourceMappingURL=settingsAdvanced.js.map