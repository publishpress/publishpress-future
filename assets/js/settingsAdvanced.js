/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ "./assets/jsx/workflow-editor-settings/ai-allowed-models.jsx"
/*!*******************************************************************!*\
  !*** ./assets/jsx/workflow-editor-settings/ai-allowed-models.jsx ***!
  \*******************************************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   AiAllowedModels: () => (/* binding */ AiAllowedModels)
/* harmony export */ });
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! @wordpress/api-fetch */ "@wordpress/api-fetch");
/* harmony import */ var _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2___default = /*#__PURE__*/__webpack_require__.n(_wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2__);
function _toConsumableArray(r) { var a = _iterableToArray(r); return a === r ? _arrayLikeToArray(r) : a || _unsupportedIterableToArray(r) || _nonIterableSpread(); }
function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _iterableToArray(r) { var e = "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { for (var t, o = [], a = e.call(r); !(t = a.next()).done;) o.push(t.value); return o; } }
function _slicedToArray(r, e) { return _iterableToArrayLimit(r, e) || _unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, t) { var e = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { var l, n, i, a, u = [], o = !0, f = !1; try { if (i = (e = e.call(r)).next, 0 === t) { if (Object(e) !== e) return; o = !1; } else for (; !(o = (l = i.call(e)).done) && (u.push(l.value), u.length !== t); o = !0); } catch (r) { f = !0, n = r; } finally { try { if (!o && null != e.return && (a = e.return(), Object(a) !== a)) return; } finally { if (f) throw n; } } return u; } }
;



/**
 * Checklist of the models editors may choose in the workflow chat, besides the default model.
 * The loaded marker is only rendered after the catalog arrives, so a failed load cannot erase the saved list.
 * The listed and failed providers are sent too, so the saved models of a provider that could not be loaded are kept.
 */
function AiAllowedModels(_ref) {
  var url = _ref.url,
    nonce = _ref.nonce,
    allowed = _ref.allowed;
  var _useState = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)([]),
    _useState2 = _slicedToArray(_useState, 2),
    providers = _useState2[0],
    setProviders = _useState2[1];
  var _useState3 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)([]),
    _useState4 = _slicedToArray(_useState3, 2),
    failed = _useState4[0],
    setFailed = _useState4[1];
  var _useState5 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(function () {
      try {
        return JSON.parse(allowed || '[]');
      } catch (error) {
        return [];
      }
    }),
    _useState6 = _slicedToArray(_useState5, 2),
    selected = _useState6[0],
    setSelected = _useState6[1];
  var _useState7 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)('loading'),
    _useState8 = _slicedToArray(_useState7, 2),
    state = _useState8[0],
    setState = _useState8[1];
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(function () {
    var active = true;
    _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2___default()({
      url: url,
      headers: {
        'X-WP-Nonce': nonce
      }
    }).then(function (result) {
      if (!active) {
        return;
      }
      if (!Array.isArray(result === null || result === void 0 ? void 0 : result.providers)) {
        throw new Error('Invalid model catalog');
      }
      setProviders(result.providers);
      setFailed(Array.isArray(result.failedProviders) ? result.failedProviders.filter(function (id) {
        return typeof id === 'string';
      }) : []);
      setState('ready');
    }).catch(function () {
      return active && setState('failed');
    });
    return function () {
      active = false;
    };
  }, [url, nonce]);
  var toggle = function toggle(value) {
    return setSelected(function (current) {
      return current.includes(value) ? current.filter(function (item) {
        return item !== value;
      }) : [].concat(_toConsumableArray(current), [value]);
    });
  };
  if (state === 'loading') {
    return /*#__PURE__*/React.createElement("p", {
      className: "description"
    }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Loading models…', 'post-expirator'));
  }
  if (state === 'failed' || !providers.length) {
    return /*#__PURE__*/React.createElement("p", {
      className: "description"
    }, state === 'failed' ? (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('The model list could not be loaded, so the available models were left unchanged.', 'post-expirator') : (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Connect an AI provider in WordPress Connections to choose models.', 'post-expirator'));
  }
  return /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: "future-ai-workflow-allowed-models-loaded",
    value: "1"
  }), providers.map(function (group) {
    return /*#__PURE__*/React.createElement("input", {
      key: group.id,
      type: "hidden",
      name: "future-ai-workflow-allowed-models-providers[]",
      value: group.id
    });
  }), failed.map(function (id) {
    return /*#__PURE__*/React.createElement("input", {
      key: id,
      type: "hidden",
      name: "future-ai-workflow-allowed-models-failed[]",
      value: id
    });
  }), failed.length > 0 && /*#__PURE__*/React.createElement("p", {
    className: "description"
  }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.sprintf)(/* translators: %s: comma-separated provider IDs. */
  (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Models from %s could not be loaded, so their saved choices are kept unchanged.', 'post-expirator'), failed.join(', '))), providers.map(function (group) {
    return /*#__PURE__*/React.createElement("fieldset", {
      key: group.id,
      className: "pp-a11y-fieldset"
    }, /*#__PURE__*/React.createElement("legend", null, group.label), /*#__PURE__*/React.createElement("div", {
      style: {
        display: 'grid',
        gridTemplateColumns: 'repeat(auto-fill, minmax(260px, 1fr))',
        gap: '2px 16px'
      }
    }, group.models.map(function (item) {
      return /*#__PURE__*/React.createElement("label", {
        key: item.value,
        style: {
          display: 'flex',
          alignItems: 'flex-start',
          gap: '6px',
          overflowWrap: 'anywhere'
        }
      }, /*#__PURE__*/React.createElement("input", {
        type: "checkbox",
        name: "future-ai-workflow-allowed-models[]",
        value: item.value,
        checked: selected.includes(item.value),
        onChange: function onChange() {
          return toggle(item.value);
        }
      }), /*#__PURE__*/React.createElement("span", null, item.label));
    })));
  }));
}

/***/ },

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
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! @wordpress/api-fetch */ "@wordpress/api-fetch");
/* harmony import */ var _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2___default = /*#__PURE__*/__webpack_require__.n(_wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2__);
function _slicedToArray(r, e) { return _iterableToArrayLimit(r, e) || _unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, t) { var e = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { var l, n, i, a, u = [], o = !0, f = !1; try { if (i = (e = e.call(r)).next, 0 === t) { if (Object(e) !== e) return; o = !1; } else for (; !(o = (l = i.call(e)).done) && (u.push(l.value), u.length !== t); o = !0); } catch (r) { f = !0, n = r; } finally { try { if (!o && null != e.return && (a = e.return(), Object(a) !== a)) return; } finally { if (f) throw n; } } return u; } }
;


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
function _slicedToArray(r, e) { return _iterableToArrayLimit(r, e) || _unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, t) { var e = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (Array.isArray(r) && (null == e || e === ("undefined" != typeof Symbol && [][Symbol.iterator]) || e === []["@@iterator"])) return r; if (null != e) { var l, n, i, a, u = [], o = !0, f = !1; try { if (i = (e = e.call(r)).next, 0 === t) { if (Object(e) !== e) return; o = !1; } else for (; !(o = (l = i.call(e)).done) && (u.push(l.value), u.length !== t); o = !0); } catch (r) { f = !0, n = r; } finally { try { if (!o && null != e.return && (a = e.return(), Object(a) !== a)) return; } finally { if (f) throw n; } } return u; } }
;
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
/******/ 	const __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		const cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		const module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		if (!(moduleId in __webpack_modules__)) {
/******/ 			delete __webpack_module_cache__[moduleId];
/******/ 			const e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
/******/ 	/* webpack/runtime/compat get default export */
/******/ 	// getDefaultExport function for compatibility with non-harmony modules
/******/ 	__webpack_require__.n = (module) => {
/******/ 		const getter = module && module.__esModule ?
/******/ 			() => (module['default']) :
/******/ 			() => (module);
/******/ 		__webpack_require__.d(getter, { a: getter });
/******/ 		return getter;
/******/ 	};
/******/ 	
/******/ 	/* webpack/runtime/define property getters */
/******/ 	// define getter/value functions for harmony exports
/******/ 	__webpack_require__.d = (exports, definition) => {
/******/ 		for(var key in definition) {
/******/ 			if(__webpack_require__.o(definition, key) && !__webpack_require__.o(exports, key)) {
/******/ 				Object.defineProperty(exports, key, { enumerable: true, get: definition[key] });
/******/ 			}
/******/ 		}
/******/ 	};
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	__webpack_require__.o = (obj, prop) => (Object.prototype.hasOwnProperty.call(obj, prop));
/******/ 	
/******/ 	/* webpack/runtime/make namespace object */
/******/ 	// define __esModule on exports
/******/ 	__webpack_require__.r = (exports) => {
/******/ 		Object.defineProperties(exports, { [Symbol.toStringTag]: { value: 'Module' }, __esModule: { value: true } });
/******/ 	};
/******/ 	
/************************************************************************/
let __webpack_exports__ = {};
// This entry needs to be wrapped in an IIFE because it needs to be isolated against other modules in the chunk.
(() => {
/*!******************************************!*\
  !*** ./assets/jsx/settings-advanced.jsx ***!
  \******************************************/
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _workflow_editor_settings_scheduled_steps_cleanup__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! ./workflow-editor-settings/scheduled-steps-cleanup */ "./assets/jsx/workflow-editor-settings/scheduled-steps-cleanup.jsx");
/* harmony import */ var _workflow_editor_settings_ai_model_picker__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! ./workflow-editor-settings/ai-model-picker */ "./assets/jsx/workflow-editor-settings/ai-model-picker.jsx");
/* harmony import */ var _workflow_editor_settings_ai_allowed_models__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__(/*! ./workflow-editor-settings/ai-allowed-models */ "./assets/jsx/workflow-editor-settings/ai-allowed-models.jsx");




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
  var allowedModels = document.getElementById('future-ai-workflow-allowed-models');
  if (allowedModels) {
    (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createRoot)(allowedModels).render(/*#__PURE__*/React.createElement(_workflow_editor_settings_ai_allowed_models__WEBPACK_IMPORTED_MODULE_3__.AiAllowedModels, allowedModels.dataset));
  }
}
})();

/******/ })()
;
//# sourceMappingURL=settingsAdvanced.js.map