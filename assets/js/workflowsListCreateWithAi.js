/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ "./assets/jsx/utils/workflow-ai-draft-api.js"
/*!***************************************************!*\
  !*** ./assets/jsx/utils/workflow-ai-draft-api.js ***!
  \***************************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   AI_DRAFT_REQUEST_TIMEOUT_MS: () => (/* binding */ AI_DRAFT_REQUEST_TIMEOUT_MS),
/* harmony export */   humanizeAiDraftFetchError: () => (/* binding */ humanizeAiDraftFetchError),
/* harmony export */   postWorkflowAiDraft: () => (/* binding */ postWorkflowAiDraft)
/* harmony export */ });
/* harmony import */ var _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/api-fetch */ "@wordpress/api-fetch");
/* harmony import */ var _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__);



const AI_DRAFT_REQUEST_TIMEOUT_MS = 300000;

/**
 * @param {unknown} error
 * @param {string} fallback
 * @return {string}
 */
function humanizeAiDraftFetchError(error, fallback) {
    if (!error) {
        return fallback;
    }

    if (error.name === 'AbortError') {
        return (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)(
            'The AI request timed out after several minutes. Try again or shorten your message.',
            'post-expirator'
        );
    }

    const message = typeof error.message === 'string' ? error.message : '';

    if (message.includes('valid response')) {
        return (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)(
            'The server did not return JSON. This often means a PHP error or the request timed out while the AI was generating. Check the site log and try again.',
            'post-expirator'
        );
    }

    if (message !== '') {
        return message;
    }

    return fallback;
}

/**
 * @param {{ path?: string, url?: string, nonce: string, data: Record<string, unknown> }} options
 */
async function postWorkflowAiDraft({ path, url, nonce, data }) {
    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    const timer = controller
        ? window.setTimeout(() => controller.abort(), AI_DRAFT_REQUEST_TIMEOUT_MS)
        : null;

    const fetchOptions = {
        method: 'POST',
        headers: {
            'X-WP-Nonce': nonce,
        },
        data,
    };

    if (path) {
        fetchOptions.path = path;
    } else if (url) {
        fetchOptions.url = url;
    }

    if (controller) {
        fetchOptions.signal = controller.signal;
    }

    try {
        return await _wordpress_api_fetch__WEBPACK_IMPORTED_MODULE_0___default()(fetchOptions);
    } finally {
        if (timer) {
            window.clearTimeout(timer);
        }
    }
}

/***/ },

/***/ "./assets/jsx/utils/workflow-ai-draft-hydrate.js"
/*!*******************************************************!*\
  !*** ./assets/jsx/utils/workflow-ai-draft-hydrate.js ***!
  \*******************************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   AI_DRAFT_HYDRATE_STORAGE_KEY: () => (/* binding */ AI_DRAFT_HYDRATE_STORAGE_KEY),
/* harmony export */   buildEditorPayloadFromAiDraftResult: () => (/* binding */ buildEditorPayloadFromAiDraftResult),
/* harmony export */   consumeAiDraftHydrate: () => (/* binding */ consumeAiDraftHydrate),
/* harmony export */   storeAiDraftHydrate: () => (/* binding */ storeAiDraftHydrate)
/* harmony export */ });
const AI_DRAFT_HYDRATE_STORAGE_KEY = 'ppFutureAiDraftHydrate';

const RAY_DEFAULTS = {
    debugRayShowQueries: false,
    debugRayShowEmails: false,
    debugRayShowWordPressErrors: false,
    debugRayShowCurrentRunningStep: false,
};

/**
 * @param {Record<string, unknown>} result REST ai-draft success body.
 * @return {Record<string, unknown>|null}
 */
function buildEditorPayloadFromAiDraftResult(result) {
    if (!result?.flow || !Array.isArray(result.flow.nodes)) {
        return null;
    }

    const id = parseInt(result.id, 10);

    if (id < 1) {
        return null;
    }

    return {
        id,
        title: typeof result.title === 'string' ? result.title : '',
        description: typeof result.description === 'string' ? result.description : '',
        status: typeof result.status === 'string' ? result.status : 'draft',
        flow: result.flow,
        ...RAY_DEFAULTS,
    };
}

/**
 * @param {Record<string, unknown>} result
 */
function storeAiDraftHydrate(result) {
    const payload = buildEditorPayloadFromAiDraftResult(result);

    if (!payload || typeof sessionStorage === 'undefined') {
        return;
    }

    sessionStorage.setItem(AI_DRAFT_HYDRATE_STORAGE_KEY, JSON.stringify(payload));
}

/**
 * @param {number} workflowId
 * @return {Record<string, unknown>|null}
 */
function consumeAiDraftHydrate(workflowId) {
    if (typeof sessionStorage === 'undefined') {
        return null;
    }

    const targetId = parseInt(workflowId, 10);

    if (targetId < 1) {
        return null;
    }

    const raw = sessionStorage.getItem(AI_DRAFT_HYDRATE_STORAGE_KEY);

    if (!raw) {
        return null;
    }

    try {
        const parsed = JSON.parse(raw);
        const storedId = parseInt(parsed?.id, 10);

        if (storedId !== targetId) {
            return null;
        }

        const payload = buildEditorPayloadFromAiDraftResult(parsed);

        if (!payload) {
            return null;
        }

        sessionStorage.removeItem(AI_DRAFT_HYDRATE_STORAGE_KEY);

        return payload;
    } catch (error) {
        sessionStorage.removeItem(AI_DRAFT_HYDRATE_STORAGE_KEY);

        return null;
    }
}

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
/*!************************************************************!*\
  !*** ./assets/jsx/workflows-list/create-with-ai/index.jsx ***!
  \************************************************************/
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _utils_workflow_ai_draft_api__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! ../../utils/workflow-ai-draft-api */ "./assets/jsx/utils/workflow-ai-draft-api.js");
/* harmony import */ var _utils_workflow_ai_draft_hydrate__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__(/*! ../../utils/workflow-ai-draft-hydrate */ "./assets/jsx/utils/workflow-ai-draft-hydrate.js");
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
var isDebugEnabled = function isDebugEnabled() {
  return config.debugEnabled === true || config.debugEnabled === 1 || config.debugEnabled === '1';
};
var readAiDebug = function readAiDebug(result, err) {
  if (result && result.aiDebug) {
    return result.aiDebug;
  }
  if (err && err.data && err.data.aiDebug) {
    return err.data.aiDebug;
  }
  return null;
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
var Dialog = function Dialog(_ref) {
  var onClose = _ref.onClose,
    configured = _ref.configured,
    onBusyChange = _ref.onBusyChange;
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
    includeDebug = _useState8[0],
    setIncludeDebug = _useState8[1];
  var _useState9 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(null),
    _useState0 = _slicedToArray(_useState9, 2),
    debugPayload = _useState0[0],
    setDebugPayload = _useState0[1];
  var _useState1 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(''),
    _useState10 = _slicedToArray(_useState1, 2),
    pendingEditUrl = _useState10[0],
    setPendingEditUrl = _useState10[1];
  var _useState11 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(null),
    _useState12 = _slicedToArray(_useState11, 2),
    lastSuccessResult = _useState12[0],
    setLastSuccessResult = _useState12[1];
  var showDebugOption = isDebugEnabled();
  var title = text('title', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Create with AI', 'post-expirator'));
  var intro = text('intro', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Describe the workflow you would like to create.', 'post-expirator'));
  var failed = text('failed', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('The workflow draft could not be created.', 'post-expirator'));
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(function () {
    if (textareaRef.current) {
      textareaRef.current.focus();
    }
  }, []);
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(function () {
    if (typeof onBusyChange === 'function') {
      onBusyChange(busy);
    }
  }, [busy, onBusyChange]);
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(function () {
    var onKeyDown = function onKeyDown(event) {
      if (event.key !== 'Escape') {
        return;
      }
      event.preventDefault();
      onClose();
    };
    document.addEventListener('keydown', onKeyDown);
    return function () {
      document.removeEventListener('keydown', onKeyDown);
    };
  }, [onClose]);
  var onCreate = function onCreate() {
    if (!configured || busy) {
      return;
    }
    setBusy(true);
    setError('');
    setDebugPayload(null);
    setPendingEditUrl('');
    setLastSuccessResult(null);
    var data = {
      description: draft
    };
    if (showDebugOption && includeDebug) {
      data.debug = true;
    }
    (0,_utils_workflow_ai_draft_api__WEBPACK_IMPORTED_MODULE_2__.postWorkflowAiDraft)({
      url: config.restUrl,
      nonce: config.nonce,
      data: data
    }).then(function (result) {
      var editUrl = editorUrl(result && result.editUrl);
      var aiDebug = readAiDebug(result, null);
      setLastSuccessResult(result);
      if (aiDebug) {
        setDebugPayload(aiDebug);
        setPendingEditUrl(editUrl);
        setBusy(false);
        if (editUrl === '') {
          setError(failed);
        }
        return;
      }
      if (editUrl !== '') {
        (0,_utils_workflow_ai_draft_hydrate__WEBPACK_IMPORTED_MODULE_3__.storeAiDraftHydrate)(result);
        window.location.assign(editUrl);
        return;
      }
      setError(failed);
      setBusy(false);
    }).catch(function (err) {
      var aiDebug = readAiDebug(null, err);
      var message = (0,_utils_workflow_ai_draft_api__WEBPACK_IMPORTED_MODULE_2__.humanizeAiDraftFetchError)(err, failed);
      if (aiDebug) {
        setDebugPayload(aiDebug);
      }
      setError(message);
      setBusy(false);
    });
  };
  var onCopyDebug = function onCopyDebug() {
    if (!debugPayload) {
      return;
    }
    var textValue = JSON.stringify(debugPayload, null, 2);
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(textValue);
    }
  };
  var onOpenEditor = function onOpenEditor() {
    if (pendingEditUrl === '') {
      return;
    }
    if (lastSuccessResult) {
      (0,_utils_workflow_ai_draft_hydrate__WEBPACK_IMPORTED_MODULE_3__.storeAiDraftHydrate)(lastSuccessResult);
    }
    window.location.href = pendingEditUrl;
  };
  return (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.createPortal)(/*#__PURE__*/React.createElement("div", {
    className: "pp-future-ai-dialog-backdrop"
  }, /*#__PURE__*/React.createElement("div", {
    className: "pp-future-ai-dialog",
    role: "dialog",
    "aria-modal": "true",
    "aria-labelledby": "pp-future-create-with-ai-title",
    "aria-busy": busy
  }, /*#__PURE__*/React.createElement("h2", {
    id: "pp-future-create-with-ai-title"
  }, title), /*#__PURE__*/React.createElement("p", null, intro), !configured && /*#__PURE__*/React.createElement("p", {
    className: "pp-future-ai-dialog-notice"
  }, text('notConfigured', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Configure an AI connector in PublishPress Connectors before creating workflows with AI.', 'post-expirator')), ' ', /*#__PURE__*/React.createElement("a", {
    href: config.connectorsAdminUrl
  }, text('settingsLink', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Open Connectors', 'post-expirator')))), /*#__PURE__*/React.createElement("textarea", {
    ref: textareaRef,
    value: draft,
    rows: 5,
    maxLength: 2000,
    "aria-label": intro,
    placeholder: text('placeholder', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Example: When a post is published, wait 7 days, move it to draft, and email the site admin.', 'post-expirator')),
    disabled: busy,
    onChange: function onChange(event) {
      return setDraft(event.target.value);
    }
  }), showDebugOption && /*#__PURE__*/React.createElement("p", {
    className: "pp-future-ai-dialog-debug-option"
  }, /*#__PURE__*/React.createElement("label", null, /*#__PURE__*/React.createElement("input", {
    type: "checkbox",
    checked: includeDebug,
    onChange: function onChange(event) {
      return setIncludeDebug(event.target.checked);
    }
  }), ' ', text('debugCheckbox', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Include AI debug (prompt and step catalog)', 'post-expirator')))), error !== '' && /*#__PURE__*/React.createElement("p", {
    className: "pp-future-ai-dialog-error",
    role: "alert"
  }, error), debugPayload && /*#__PURE__*/React.createElement("div", {
    className: "pp-future-ai-debug-panel"
  }, /*#__PURE__*/React.createElement("p", null, /*#__PURE__*/React.createElement("strong", null, text('debugTitle', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('AI debug payload', 'post-expirator')))), /*#__PURE__*/React.createElement("textarea", {
    className: "pp-future-ai-debug-panel__textarea",
    readOnly: true,
    rows: 12,
    value: JSON.stringify(debugPayload, null, 2)
  }), /*#__PURE__*/React.createElement("div", {
    className: "pp-future-ai-dialog-actions"
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "button",
    onClick: onCopyDebug
  }, text('debugCopy', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Copy JSON', 'post-expirator'))), pendingEditUrl !== '' && /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "button button-primary",
    onClick: onOpenEditor
  }, text('debugOpenEditor', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Open workflow editor', 'post-expirator'))))), /*#__PURE__*/React.createElement("div", {
    className: "pp-future-ai-dialog-actions"
  }, /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "button",
    onClick: onClose,
    disabled: busy
  }, text('cancel', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Cancel', 'post-expirator'))), /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "button button-primary".concat(busy ? ' is-busy' : ''),
    disabled: busy || !configured || draft.trim() === '',
    onClick: onCreate,
    "aria-busy": busy
  }, busy && /*#__PURE__*/React.createElement("span", {
    className: "spinner is-active",
    style: {
      float: 'none',
      margin: '0 6px 0 0',
      verticalAlign: 'sub'
    }
  }), busy ? text('creating', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Generating workflow…', 'post-expirator')) : text('create', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Create', 'post-expirator')))))), document.body);
};
var CreateWithAi = function CreateWithAi() {
  var _useState13 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(false),
    _useState14 = _slicedToArray(_useState13, 2),
    open = _useState14[0],
    setOpen = _useState14[1];
  var _useState15 = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(false),
    _useState16 = _slicedToArray(_useState15, 2),
    dialogBusy = _useState16[0],
    setDialogBusy = _useState16[1];
  var configured = isConfigured();
  var close = function close() {
    if (dialogBusy) {
      return;
    }
    setOpen(false);
  };
  var headerButtonLabel = text('button', (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_1__.__)('Create with AI', 'post-expirator'));
  return /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("button", {
    type: "button",
    className: "button",
    onClick: function onClick() {
      return setOpen(true);
    },
    disabled: dialogBusy
  }, headerButtonLabel), open && /*#__PURE__*/React.createElement(Dialog, {
    onClose: close,
    configured: configured,
    onBusyChange: setDialogBusy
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