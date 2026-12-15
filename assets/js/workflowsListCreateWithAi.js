/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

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
/*!************************************************************!*\
  !*** ./assets/jsx/workflows-list/create-with-ai/index.jsx ***!
  \************************************************************/
__webpack_require__.r(__webpack_exports__);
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



var config = window.ppFutureWorkflowAiDraft || {};
var text = function text(key, fallback) {
  var value = config.i18n && config.i18n[key];
  if (typeof value === 'string' && value !== '') {
    return value;
  }
  return fallback;
};
var isConfigured = function isConfigured() {
  return config.configured === true || config.configured === 1 || config.configured === '1';
};
var errorText = function errorText(error, fallback) {
  if (!error || typeof error.message !== 'string' || error.message.trim() === '') {
    return fallback;
  }
  var document = new DOMParser().parseFromString(error.message, 'text/html');
  document.querySelectorAll('script, style').forEach(function (element) {
    return element.remove();
  });
  return document.body.textContent.trim() || fallback;
};
var Dialog = function Dialog(_ref) {
  var onClose = _ref.onClose,
    configured = _ref.configured;
  var textareaRef = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useRef)(null);
  var _useState = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(''),
    _useState2 = _slicedToArray(_useState, 2),
    draft = _useState2[0],
    setDraft = _useState2[1];
  var _useState3 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(''),
    _useState4 = _slicedToArray(_useState3, 2),
    error = _useState4[0],
    setError = _useState4[1];
  var _useState5 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(false),
    _useState6 = _slicedToArray(_useState5, 2),
    busy = _useState6[0],
    setBusy = _useState6[1];
  var _useState7 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(false),
    _useState8 = _slicedToArray(_useState7, 2),
    debug = _useState8[0],
    setDebug = _useState8[1];
  var _useState9 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(null),
    _useState0 = _slicedToArray(_useState9, 2),
    report = _useState0[0],
    setReport = _useState0[1];
  var _useState1 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(''),
    _useState10 = _slicedToArray(_useState1, 2),
    createdUrl = _useState10[0],
    setCreatedUrl = _useState10[1];
  var title = text('title', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Create with AI', 'post-expirator'));
  var intro = text('intro', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Describe the workflow you would like to create.', 'post-expirator'));
  var failed = text('failed', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('The workflow draft could not be created.', 'post-expirator'));
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(function () {
    if (textareaRef.current) {
      textareaRef.current.focus();
    }
  }, []);
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(function () {
    var onKeyDown = function onKeyDown(event) {
      if (event.key !== 'Escape') {
        return;
      }
      event.preventDefault();
      if (!busy) {
        onClose();
      }
    };
    document.addEventListener('keydown', onKeyDown);
    return function () {
      document.removeEventListener('keydown', onKeyDown);
    };
  }, [onClose, busy]);
  var onCreate = function onCreate() {
    if (!configured || busy) {
      return;
    }
    setBusy(true);
    setError('');
    setReport(null);
    setCreatedUrl('');
    _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_2___default()({
      url: config.restUrl,
      method: 'POST',
      headers: {
        'X-WP-Nonce': config.nonce
      },
      data: {
        description: draft,
        debug: debug
      }
    }).then(function (result) {
      var editUrl = editorUrl(result && result.editUrl);
      if (editUrl !== '') {
        if (debug && result.debug) {
          setReport(result.debug);
          setCreatedUrl(editUrl);
          setBusy(false);
          return;
        }
        window.location.assign(editUrl);
        return;
      }
      setError(failed);
      setBusy(false);
    }).catch(function (err) {
      var _err$data;
      setError(errorText(err, failed));
      if (debug && err !== null && err !== void 0 && (_err$data = err.data) !== null && _err$data !== void 0 && _err$data.debug) {
        setReport(err.data.debug);
      }
      setBusy(false);
    });
  };
  return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createPortal)(/*#__PURE__*/React.createElement("div", {
    className: "pp-future-ai-dialog-backdrop"
  }, /*#__PURE__*/React.createElement("div", {
    className: "pp-future-ai-dialog",
    role: "dialog",
    "aria-modal": "true",
    "aria-labelledby": "pp-future-create-with-ai-title"
  }, /*#__PURE__*/React.createElement("h2", {
    id: "pp-future-create-with-ai-title"
  }, title), /*#__PURE__*/React.createElement("p", null, intro), !configured && /*#__PURE__*/React.createElement("p", {
    className: "pp-future-ai-dialog-notice"
  }, text('notConfigured', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Connect an AI provider in WordPress before creating a workflow with AI.', 'post-expirator')), ' ', /*#__PURE__*/React.createElement("a", {
    href: config.settingsUrl
  }, text('settingsLink', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Open WordPress Connections', 'post-expirator')))), /*#__PURE__*/React.createElement("textarea", {
    ref: textareaRef,
    value: draft,
    rows: 5,
    maxLength: 2000,
    disabled: busy,
    "aria-label": intro,
    placeholder: text('placeholder', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Example: When a post is published, wait 7 days, move it to draft, and email the site admin.', 'post-expirator')),
    onChange: function onChange(event) {
      setDraft(event.target.value);
      setCreatedUrl('');
      setReport(null);
    }
  }), /*#__PURE__*/React.createElement("p", null, /*#__PURE__*/React.createElement("label", null, /*#__PURE__*/React.createElement("input", {
    type: "checkbox",
    checked: debug,
    disabled: busy || createdUrl !== '',
    onChange: function onChange(event) {
      return setDebug(event.target.checked);
    }
  }), (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Debug Workflow Blueprint', 'post-expirator'))), error !== '' && /*#__PURE__*/React.createElement("p", {
    className: "pp-future-ai-dialog-error",
    role: "alert"
  }, error), busy && /*#__PURE__*/React.createElement("p", {
    className: "pp-future-ai-dialog-progress",
    role: "status",
    "aria-live": "polite"
  }, /*#__PURE__*/React.createElement("span", {
    className: "spinner is-active",
    "aria-hidden": "true"
  }), text('processing', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Creating your workflow. This may take a moment.', 'post-expirator'))), report && /*#__PURE__*/React.createElement("section", {
    className: "pp-future-ai-debug",
    "aria-label": (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Workflow Blueprint debug report', 'post-expirator')
  }, /*#__PURE__*/React.createElement("details", {
    open: true
  }, /*#__PURE__*/React.createElement("summary", null, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Generated Workflow Blueprint (YAML)', 'post-expirator')), /*#__PURE__*/React.createElement("pre", null, report.blueprint)), (report.nodes || []).map(function (entry, index) {
    return /*#__PURE__*/React.createElement("details", {
      key: index
    }, /*#__PURE__*/React.createElement("summary", null, entry.path, " \u2014 ", entry.type, " (", entry.status, ")"), /*#__PURE__*/React.createElement("pre", null, JSON.stringify(entry, null, 2)));
  }), /*#__PURE__*/React.createElement("details", null, /*#__PURE__*/React.createElement("summary", null, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Compiled workflow graph (JSON)', 'post-expirator')), /*#__PURE__*/React.createElement("pre", null, JSON.stringify(report.flow, null, 2)))), /*#__PURE__*/React.createElement("div", {
    className: "pp-future-ai-dialog-actions"
  }, createdUrl !== '' && /*#__PURE__*/React.createElement("a", {
    className: "button button-primary",
    href: createdUrl
  }, (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Open workflow draft', 'post-expirator')), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "button",
    disabled: busy,
    onClick: onClose
  }, text('cancel', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Cancel', 'post-expirator'))), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "button",
    disabled: busy || !configured || createdUrl !== '',
    "aria-busy": busy,
    onClick: onCreate
  }, busy ? text('creating', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Creating…', 'post-expirator')) : text('create', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Create', 'post-expirator')))))), document.body);
};
var editorUrl = function editorUrl(value) {
  if (typeof value !== 'string' || value === '') {
    return '';
  }
  var url;
  try {
    url = new URL(value, window.location.origin);
  } catch (error) {
    return '';
  }
  if (url.origin !== window.location.origin) {
    return '';
  }
  if (url.searchParams.get('page') !== 'future_workflow_editor') {
    return '';
  }
  if (!/^[1-9][0-9]*$/.test(url.searchParams.get('workflow') || '')) {
    return '';
  }
  return url.href;
};
var CreateWithAi = function CreateWithAi() {
  var _useState11 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(false),
    _useState12 = _slicedToArray(_useState11, 2),
    open = _useState12[0],
    setOpen = _useState12[1];
  var configured = isConfigured();
  var close = function close() {
    return setOpen(false);
  };
  return /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "button",
    onClick: function onClick() {
      return setOpen(true);
    }
  }, text('button', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Create with AI', 'post-expirator'))), open && /*#__PURE__*/React.createElement(Dialog, {
    onClose: close,
    configured: configured
  }));
};
var mount = function mount() {
  var addNew = document.querySelector('a.page-title-action');
  if (!addNew || document.getElementById('pp-future-create-with-ai-root')) {
    return;
  }
  var host = document.createElement('span');
  host.id = 'pp-future-create-with-ai-root';
  host.className = 'pp-future-ai-create-host';
  addNew.insertAdjacentElement('afterend', host);
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createRoot)(host).render(/*#__PURE__*/React.createElement(CreateWithAi, null));
};
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mount);
} else {
  mount();
}
})();

/******/ })()
;
//# sourceMappingURL=workflowsListCreateWithAi.js.map