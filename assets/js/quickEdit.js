/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ 540
(module) {



/* istanbul ignore next  */
function insertStyleElement(options) {
  var element = document.createElement("style");
  options.setAttributes(element, options.attributes);
  options.insert(element, options.options);
  return element;
}
module.exports = insertStyleElement;

/***/ },

/***/ 1113
(module) {



/* istanbul ignore next  */
function styleTagTransform(css, styleElement) {
  if (styleElement.styleSheet) {
    styleElement.styleSheet.cssText = css;
  } else {
    while (styleElement.firstChild) {
      styleElement.removeChild(styleElement.firstChild);
    }
    styleElement.appendChild(document.createTextNode(css));
  }
}
module.exports = styleTagTransform;

/***/ },

/***/ 1354
(module) {



module.exports = function (item) {
  var content = item[1];
  var cssMapping = item[3];
  if (!cssMapping) {
    return content;
  }
  if (typeof btoa === "function") {
    var base64 = btoa(unescape(encodeURIComponent(JSON.stringify(cssMapping))));
    var data = "sourceMappingURL=data:application/json;charset=utf-8;base64,".concat(base64);
    var sourceMapping = "/*# ".concat(data, " */");
    return [content].concat([sourceMapping]).join("\n");
  }
  return [content].join("\n");
};

/***/ },

/***/ 1461
(module, __webpack_exports__, __webpack_require__) {

/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   A: () => (__WEBPACK_DEFAULT_EXPORT__)
/* harmony export */ });
/* harmony import */ var _node_modules_css_loader_dist_runtime_sourceMaps_js__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(1354);
/* harmony import */ var _node_modules_css_loader_dist_runtime_sourceMaps_js__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_node_modules_css_loader_dist_runtime_sourceMaps_js__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _node_modules_css_loader_dist_runtime_api_js__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(6314);
/* harmony import */ var _node_modules_css_loader_dist_runtime_api_js__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_node_modules_css_loader_dist_runtime_api_js__WEBPACK_IMPORTED_MODULE_1__);
// Imports


var ___CSS_LOADER_EXPORT___ = _node_modules_css_loader_dist_runtime_api_js__WEBPACK_IMPORTED_MODULE_1___default()((_node_modules_css_loader_dist_runtime_sourceMaps_js__WEBPACK_IMPORTED_MODULE_0___default()));
// Module
___CSS_LOADER_EXPORT___.push([module.id, `.publishpress-future-date-preview .publishpress-future-date-preview-value {
    font-family: monospace;
    background-color: #e7e7e7;
    padding: 4px 6px;
    display: inline-block;
    min-width: 140px;
    min-height: 20px;
}

.publishpress-future-date-preview.compact .publishpress-future-date-preview-label {
    display: block;
}

.publishpress-future-date-preview.compact {
    margin-bottom: 8px;
}

.publishpress-future-date-preview.compact h4 {
    font-size: 11px;
    font-weight: 500;
    line-height: 1.4;
    text-transform: uppercase;
    display: inline-block;
    margin-bottom: calc(8px);
    padding: 0px;
    flex-shrink: 0;
    margin-right: 12px;
    max-width: 75%;
    margin-top: 0;
}

.publishpress-future-notice.publishpress-future-notice-error {
    color: #dc3232;
}
`, "",{"version":3,"sources":["webpack://./assets/jsx/components/css/dateOffsetPreview.css"],"names":[],"mappings":"AAAA;IACI,sBAAsB;IACtB,yBAAyB;IACzB,gBAAgB;IAChB,qBAAqB;IACrB,gBAAgB;IAChB,gBAAgB;AACpB;;AAEA;IACI,cAAc;AAClB;;AAEA;IACI,kBAAkB;AACtB;;AAEA;IACI,eAAe;IACf,gBAAgB;IAChB,gBAAgB;IAChB,yBAAyB;IACzB,qBAAqB;IACrB,wBAAwB;IACxB,YAAY;IACZ,cAAc;IACd,kBAAkB;IAClB,cAAc;IACd,aAAa;AACjB;;AAEA;IACI,cAAc;AAClB","sourcesContent":[".publishpress-future-date-preview .publishpress-future-date-preview-value {\n    font-family: monospace;\n    background-color: #e7e7e7;\n    padding: 4px 6px;\n    display: inline-block;\n    min-width: 140px;\n    min-height: 20px;\n}\n\n.publishpress-future-date-preview.compact .publishpress-future-date-preview-label {\n    display: block;\n}\n\n.publishpress-future-date-preview.compact {\n    margin-bottom: 8px;\n}\n\n.publishpress-future-date-preview.compact h4 {\n    font-size: 11px;\n    font-weight: 500;\n    line-height: 1.4;\n    text-transform: uppercase;\n    display: inline-block;\n    margin-bottom: calc(8px);\n    padding: 0px;\n    flex-shrink: 0;\n    margin-right: 12px;\n    max-width: 75%;\n    margin-top: 0;\n}\n\n.publishpress-future-notice.publishpress-future-notice-error {\n    color: #dc3232;\n}\n"],"sourceRoot":""}]);
// Exports
/* harmony default export */ const __WEBPACK_DEFAULT_EXPORT__ = (___CSS_LOADER_EXPORT___);


/***/ },

/***/ 5056
(module, __unused_webpack_exports, __webpack_require__) {



/* istanbul ignore next  */
function setAttributesWithoutAttributes(styleElement) {
  var nonce =  true ? __webpack_require__.nc : 0;
  if (nonce) {
    styleElement.setAttribute("nonce", nonce);
  }
}
module.exports = setAttributesWithoutAttributes;

/***/ },

/***/ 5072
(module) {



var stylesInDOM = [];
function getIndexByIdentifier(identifier) {
  var result = -1;
  for (var i = 0; i < stylesInDOM.length; i++) {
    if (stylesInDOM[i].identifier === identifier) {
      result = i;
      break;
    }
  }
  return result;
}
function modulesToDom(list, options) {
  var idCountMap = {};
  var identifiers = [];
  for (var i = 0; i < list.length; i++) {
    var item = list[i];
    var id = options.base ? item[0] + options.base : item[0];
    var count = idCountMap[id] || 0;
    var identifier = "".concat(id, " ").concat(count);
    idCountMap[id] = count + 1;
    var indexByIdentifier = getIndexByIdentifier(identifier);
    var obj = {
      css: item[1],
      media: item[2],
      sourceMap: item[3],
      supports: item[4],
      layer: item[5]
    };
    if (indexByIdentifier !== -1) {
      stylesInDOM[indexByIdentifier].references++;
      stylesInDOM[indexByIdentifier].updater(obj);
    } else {
      var updater = addElementStyle(obj, options);
      options.byIndex = i;
      stylesInDOM.splice(i, 0, {
        identifier: identifier,
        updater: updater,
        references: 1
      });
    }
    identifiers.push(identifier);
  }
  return identifiers;
}
function addElementStyle(obj, options) {
  var api = options.domAPI(options);
  api.update(obj);
  var updater = function updater(newObj) {
    if (newObj) {
      if (newObj.css === obj.css && newObj.media === obj.media && newObj.sourceMap === obj.sourceMap && newObj.supports === obj.supports && newObj.layer === obj.layer) {
        return;
      }
      api.update(obj = newObj);
    } else {
      api.remove();
    }
  };
  return updater;
}
module.exports = function (list, options) {
  options = options || {};
  list = list || [];
  var lastIdentifiers = modulesToDom(list, options);
  return function update(newList) {
    newList = newList || [];
    for (var i = 0; i < lastIdentifiers.length; i++) {
      var identifier = lastIdentifiers[i];
      var index = getIndexByIdentifier(identifier);
      stylesInDOM[index].references--;
    }
    var newLastIdentifiers = modulesToDom(newList, options);
    for (var _i = 0; _i < lastIdentifiers.length; _i++) {
      var _identifier = lastIdentifiers[_i];
      var _index = getIndexByIdentifier(_identifier);
      if (stylesInDOM[_index].references === 0) {
        stylesInDOM[_index].updater();
        stylesInDOM.splice(_index, 1);
      }
    }
    lastIdentifiers = newLastIdentifiers;
  };
};

/***/ },

/***/ 6314
(module) {



/*
  MIT License http://www.opensource.org/licenses/mit-license.php
  Author Tobias Koppers @sokra
*/
module.exports = function (cssWithMappingToString) {
  var list = [];

  // return the list of modules as css string
  list.toString = function toString() {
    return this.map(function (item) {
      var content = "";
      var needLayer = typeof item[5] !== "undefined";
      if (item[4]) {
        content += "@supports (".concat(item[4], ") {");
      }
      if (item[2]) {
        content += "@media ".concat(item[2], " {");
      }
      if (needLayer) {
        content += "@layer".concat(item[5].length > 0 ? " ".concat(item[5]) : "", " {");
      }
      content += cssWithMappingToString(item);
      if (needLayer) {
        content += "}";
      }
      if (item[2]) {
        content += "}";
      }
      if (item[4]) {
        content += "}";
      }
      return content;
    }).join("");
  };

  // import a list of modules into the list
  list.i = function i(modules, media, dedupe, supports, layer) {
    if (typeof modules === "string") {
      modules = [[null, modules, undefined]];
    }
    var alreadyImportedModules = {};
    if (dedupe) {
      for (var k = 0; k < this.length; k++) {
        var id = this[k][0];
        if (id != null) {
          alreadyImportedModules[id] = true;
        }
      }
    }
    for (var _k = 0; _k < modules.length; _k++) {
      var item = [].concat(modules[_k]);
      if (dedupe && alreadyImportedModules[item[0]]) {
        continue;
      }
      if (typeof layer !== "undefined") {
        if (typeof item[5] === "undefined") {
          item[5] = layer;
        } else {
          item[1] = "@layer".concat(item[5].length > 0 ? " ".concat(item[5]) : "", " {").concat(item[1], "}");
          item[5] = layer;
        }
      }
      if (media) {
        if (!item[2]) {
          item[2] = media;
        } else {
          item[1] = "@media ".concat(item[2], " {").concat(item[1], "}");
          item[2] = media;
        }
      }
      if (supports) {
        if (!item[4]) {
          item[4] = "".concat(supports);
        } else {
          item[1] = "@supports (".concat(item[4], ") {").concat(item[1], "}");
          item[4] = supports;
        }
      }
      list.push(item);
    }
  };
  return list;
};

/***/ },

/***/ 7659
(module) {



var memo = {};

/* istanbul ignore next  */
function getTarget(target) {
  if (typeof memo[target] === "undefined") {
    var styleTarget = document.querySelector(target);

    // Special case to return head of iframe instead of iframe itself
    if (window.HTMLIFrameElement && styleTarget instanceof window.HTMLIFrameElement) {
      try {
        // This will throw an exception if access to iframe is blocked
        // due to cross-origin restrictions
        styleTarget = styleTarget.contentDocument.head;
      } catch (e) {
        // istanbul ignore next
        styleTarget = null;
      }
    }
    memo[target] = styleTarget;
  }
  return memo[target];
}

/* istanbul ignore next  */
function insertBySelector(insert, style) {
  var target = getTarget(insert);
  if (!target) {
    throw new Error("Couldn't find a style target. This probably means that the value for the 'insert' parameter is invalid.");
  }
  target.appendChild(style);
}
module.exports = insertBySelector;

/***/ },

/***/ 7825
(module) {



/* istanbul ignore next  */
function apply(styleElement, options, obj) {
  var css = "";
  if (obj.supports) {
    css += "@supports (".concat(obj.supports, ") {");
  }
  if (obj.media) {
    css += "@media ".concat(obj.media, " {");
  }
  var needLayer = typeof obj.layer !== "undefined";
  if (needLayer) {
    css += "@layer".concat(obj.layer.length > 0 ? " ".concat(obj.layer) : "", " {");
  }
  css += obj.css;
  if (needLayer) {
    css += "}";
  }
  if (obj.media) {
    css += "}";
  }
  if (obj.supports) {
    css += "}";
  }
  var sourceMap = obj.sourceMap;
  if (sourceMap && typeof btoa !== "undefined") {
    css += "\n/*# sourceMappingURL=data:application/json;base64,".concat(btoa(unescape(encodeURIComponent(JSON.stringify(sourceMap)))), " */");
  }

  // For old IE
  /* istanbul ignore if  */
  options.styleTagTransform(css, styleElement, options.options);
}
function removeStyleElement(styleElement) {
  // istanbul ignore if
  if (styleElement.parentNode === null) {
    return false;
  }
  styleElement.parentNode.removeChild(styleElement);
}

/* istanbul ignore next  */
function domAPI(options) {
  if (typeof document === "undefined") {
    return {
      update: function update() {},
      remove: function remove() {}
    };
  }
  var styleElement = options.insertStyleElement(options);
  return {
    update: function update(obj) {
      apply(styleElement, options, obj);
    },
    remove: function remove() {
      removeStyleElement(styleElement);
    }
  };
}
module.exports = domAPI;

/***/ },

/***/ 9511
(module, __webpack_exports__, __webpack_require__) {

/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   A: () => (__WEBPACK_DEFAULT_EXPORT__)
/* harmony export */ });
/* harmony import */ var _node_modules_css_loader_dist_runtime_sourceMaps_js__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(1354);
/* harmony import */ var _node_modules_css_loader_dist_runtime_sourceMaps_js__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_node_modules_css_loader_dist_runtime_sourceMaps_js__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _node_modules_css_loader_dist_runtime_api_js__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(6314);
/* harmony import */ var _node_modules_css_loader_dist_runtime_api_js__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_node_modules_css_loader_dist_runtime_api_js__WEBPACK_IMPORTED_MODULE_1__);
// Imports


var ___CSS_LOADER_EXPORT___ = _node_modules_css_loader_dist_runtime_api_js__WEBPACK_IMPORTED_MODULE_1___default()((_node_modules_css_loader_dist_runtime_sourceMaps_js__WEBPACK_IMPORTED_MODULE_0___default()));
// Module
___CSS_LOADER_EXPORT___.push([module.id, `.future-action-enable-checkbox {
    width: 100% !important;
}
`, "",{"version":3,"sources":["webpack://./assets/jsx/components/css/block-editor.css"],"names":[],"mappings":"AAAA;IACI,sBAAsB;AAC1B","sourcesContent":[".future-action-enable-checkbox {\n    width: 100% !important;\n}\n"],"sourceRoot":""}]);
// Exports
/* harmony default export */ const __WEBPACK_DEFAULT_EXPORT__ = (___CSS_LOADER_EXPORT___);


/***/ },

/***/ 9922
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   "default": () => (__WEBPACK_DEFAULT_EXPORT__)
/* harmony export */ });
/* harmony import */ var _node_modules_style_loader_dist_runtime_injectStylesIntoStyleTag_js__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(5072);
/* harmony import */ var _node_modules_style_loader_dist_runtime_injectStylesIntoStyleTag_js__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_node_modules_style_loader_dist_runtime_injectStylesIntoStyleTag_js__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _node_modules_style_loader_dist_runtime_styleDomAPI_js__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(7825);
/* harmony import */ var _node_modules_style_loader_dist_runtime_styleDomAPI_js__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_node_modules_style_loader_dist_runtime_styleDomAPI_js__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _node_modules_style_loader_dist_runtime_insertBySelector_js__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(7659);
/* harmony import */ var _node_modules_style_loader_dist_runtime_insertBySelector_js__WEBPACK_IMPORTED_MODULE_2___default = /*#__PURE__*/__webpack_require__.n(_node_modules_style_loader_dist_runtime_insertBySelector_js__WEBPACK_IMPORTED_MODULE_2__);
/* harmony import */ var _node_modules_style_loader_dist_runtime_setAttributesWithoutAttributes_js__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__(5056);
/* harmony import */ var _node_modules_style_loader_dist_runtime_setAttributesWithoutAttributes_js__WEBPACK_IMPORTED_MODULE_3___default = /*#__PURE__*/__webpack_require__.n(_node_modules_style_loader_dist_runtime_setAttributesWithoutAttributes_js__WEBPACK_IMPORTED_MODULE_3__);
/* harmony import */ var _node_modules_style_loader_dist_runtime_insertStyleElement_js__WEBPACK_IMPORTED_MODULE_4__ = __webpack_require__(540);
/* harmony import */ var _node_modules_style_loader_dist_runtime_insertStyleElement_js__WEBPACK_IMPORTED_MODULE_4___default = /*#__PURE__*/__webpack_require__.n(_node_modules_style_loader_dist_runtime_insertStyleElement_js__WEBPACK_IMPORTED_MODULE_4__);
/* harmony import */ var _node_modules_style_loader_dist_runtime_styleTagTransform_js__WEBPACK_IMPORTED_MODULE_5__ = __webpack_require__(1113);
/* harmony import */ var _node_modules_style_loader_dist_runtime_styleTagTransform_js__WEBPACK_IMPORTED_MODULE_5___default = /*#__PURE__*/__webpack_require__.n(_node_modules_style_loader_dist_runtime_styleTagTransform_js__WEBPACK_IMPORTED_MODULE_5__);
/* harmony import */ var _node_modules_css_loader_dist_cjs_js_node_modules_postcss_loader_dist_cjs_js_dateOffsetPreview_css__WEBPACK_IMPORTED_MODULE_6__ = __webpack_require__(1461);

      
      
      
      
      
      
      
      
      

var options = {};

options.styleTagTransform = (_node_modules_style_loader_dist_runtime_styleTagTransform_js__WEBPACK_IMPORTED_MODULE_5___default());
options.setAttributes = (_node_modules_style_loader_dist_runtime_setAttributesWithoutAttributes_js__WEBPACK_IMPORTED_MODULE_3___default());
options.insert = _node_modules_style_loader_dist_runtime_insertBySelector_js__WEBPACK_IMPORTED_MODULE_2___default().bind(null, "head");
options.domAPI = (_node_modules_style_loader_dist_runtime_styleDomAPI_js__WEBPACK_IMPORTED_MODULE_1___default());
options.insertStyleElement = (_node_modules_style_loader_dist_runtime_insertStyleElement_js__WEBPACK_IMPORTED_MODULE_4___default());

var update = _node_modules_style_loader_dist_runtime_injectStylesIntoStyleTag_js__WEBPACK_IMPORTED_MODULE_0___default()(_node_modules_css_loader_dist_cjs_js_node_modules_postcss_loader_dist_cjs_js_dateOffsetPreview_css__WEBPACK_IMPORTED_MODULE_6__/* ["default"] */ .A, options);




       /* harmony default export */ const __WEBPACK_DEFAULT_EXPORT__ = (_node_modules_css_loader_dist_cjs_js_node_modules_postcss_loader_dist_cjs_js_dateOffsetPreview_css__WEBPACK_IMPORTED_MODULE_6__/* ["default"] */ .A && _node_modules_css_loader_dist_cjs_js_node_modules_postcss_loader_dist_cjs_js_dateOffsetPreview_css__WEBPACK_IMPORTED_MODULE_6__/* ["default"] */ .A.locals ? _node_modules_css_loader_dist_cjs_js_node_modules_postcss_loader_dist_cjs_js_dateOffsetPreview_css__WEBPACK_IMPORTED_MODULE_6__/* ["default"] */ .A.locals : undefined);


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
/******/ 		// Create a new module (and put it into the cache)
/******/ 		var module = __webpack_module_cache__[moduleId] = {
/******/ 			id: moduleId,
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
/******/ 	/* webpack/runtime/nonce */
/******/ 	(() => {
/******/ 		__webpack_require__.nc = undefined;
/******/ 	})();
/******/ 	
/************************************************************************/
var __webpack_exports__ = {};

;// ./assets/jsx/utils.jsx
function _toConsumableArray(r) { return _arrayWithoutHoles(r) || _iterableToArray(r) || _unsupportedIterableToArray(r) || _nonIterableSpread(); }
function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _iterableToArray(r) { if ("undefined" != typeof Symbol && null != r[Symbol.iterator] || null != r["@@iterator"]) return Array.from(r); }
function _arrayWithoutHoles(r) { if (Array.isArray(r)) return _arrayLikeToArray(r); }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
var compact = function compact(array) {
  if (!array) {
    return [];
  }
  if (!Array.isArray(array) && _typeof(array) === 'object') {
    array = Object.values(array);
  }
  return array.filter(function (item) {
    return item !== null && item !== undefined && item !== '';
  });
};
var debugLogFactory = function debugLogFactory(config) {
  return function (description) {
    if (console && config.isDebugEnabled) {
      var _console;
      for (var _len = arguments.length, message = new Array(_len > 1 ? _len - 1 : 0), _key = 1; _key < _len; _key++) {
        message[_key - 1] = arguments[_key];
      }
      (_console = console).debug.apply(_console, ['[Future]', description].concat(message));
    }
  };
};
var isGutenbergEnabled = function isGutenbergEnabled() {
  return document.body.classList.contains('block-editor-page');
};
var utils_getElementByName = function getElementByName(name) {
  return document.getElementsByName(name)[0];
};
var getFieldByName = function getFieldByName(name, postId) {
  return document.querySelector("#the-list tr#post-".concat(postId, " .column-expirationdate input#future_action_").concat(name, "-").concat(postId));
};
var getFieldValueByName = function getFieldValueByName(name, postId) {
  var field = getFieldByName(name, postId);
  if (!field) {
    return null;
  }
  return field.value;
};
var getFieldValueByNameAsArrayOfInt = function getFieldValueByNameAsArrayOfInt(name, postId) {
  var field = getFieldByName(name, postId);
  if (!field || !field.value) {
    return [];
  }
  if (typeof field.value === 'number') {
    field.value = field.value.toString();
  }
  return field.value.split(',').map(function (term) {
    return parseInt(term);
  });
};
var getFieldValueByNameAsBool = function getFieldValueByNameAsBool(name, postId) {
  var field = getFieldByName(name, postId);
  if (!field) {
    return false;
  }
  return field.value === '1' || field.value === 'true';
};
var getActionSettingsFromColumnData = function getActionSettingsFromColumnData(postId) {
  var columnData = document.querySelector("#post-expire-column-".concat(postId));
  if (!columnData) {
    return {};
  }
  return {
    enabled: columnData.dataset.actionEnabled === '1',
    action: columnData.dataset.actionType,
    date: columnData.dataset.actionDate,
    dateUnix: columnData.dataset.actionDateUnix,
    taxonomy: columnData.dataset.actionTaxonomy,
    terms: columnData.dataset.actionTerms,
    newStatus: columnData.dataset.actionNewStatus
  };
};

/**
 * This function is used to determine if a value is a number, including strings.
 *
 * @param {*} value
 * @returns
 */
var isNumber = function isNumber(value) {
  return !isNaN(value);
};
function utils_stripTags(string) {
  if (typeof string !== 'string') {
    return '';
  }
  var div = document.createElement('div');
  div.textContent = string;
  return div.innerHTML;
}
var normalizeTerms = function normalizeTerms(terms) {
  if (!Array.isArray(terms)) {
    return [];
  }
  return _toConsumableArray(terms).map(function (term) {
    return Number(term);
  }).sort(function (a, b) {
    return a - b;
  });
};
var normalizeFutureActionExtraData = function normalizeFutureActionExtraData(extraData) {
  if (extraData === null || extraData === undefined || Array.isArray(extraData) && extraData.length === 0) {
    return {};
  }
  if (_typeof(extraData) === 'object' && !Array.isArray(extraData) && Object.keys(extraData).length === 0) {
    return {};
  }
  return extraData;
};
var normalizeFutureActionAttribute = function normalizeFutureActionAttribute(attribute) {
  if (!attribute || _typeof(attribute) !== 'object') {
    return {
      enabled: false,
      action: '',
      newStatus: '',
      date: '',
      terms: [],
      taxonomy: '',
      extraData: {}
    };
  }
  return {
    enabled: Boolean(attribute.enabled),
    action: attribute.action || '',
    newStatus: attribute.newStatus || '',
    date: attribute.date || '',
    terms: normalizeTerms(attribute.terms),
    taxonomy: attribute.taxonomy || '',
    extraData: normalizeFutureActionExtraData(attribute.extraData)
  };
};
var utils_futureActionAttributesEqual = function futureActionAttributesEqual(proposed, current) {
  var normalizedProposed = normalizeFutureActionAttribute(proposed);
  var normalizedCurrent = normalizeFutureActionAttribute(current);
  return JSON.stringify(normalizedProposed) === JSON.stringify(normalizedCurrent);
};
;// external "wp.components"
const external_wp_components_namespaceObject = wp.components;
;// ./assets/jsx/components/ToggleArrowButton.jsx

var ToggleArrowButton = function ToggleArrowButton(props) {
  var onClick = function onClick() {
    if (props.onClick) {
      props.onClick();
    }
  };
  var iconExpanded = props.iconExpanded ? props.iconExpanded : 'arrow-up-alt2';
  var iconCollapsed = props.iconCollapsed ? props.iconCollapsed : 'arrow-down-alt2';
  var icon = props.isExpanded ? iconExpanded : iconCollapsed;
  var title = props.isExpanded ? props.titleExpanded : props.titleCollapsed;
  return /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Button, {
    isSmall: true,
    label: title,
    showTooltip: true,
    "aria-expanded": !!props.isExpanded,
    icon: icon,
    onClick: onClick,
    className: props.className
  });
};
;// ./assets/jsx/time.jsx
var getCurrentTimeInSeconds = function getCurrentTimeInSeconds() {
  return normalizeUnixTimeToSeconds(new Date().getTime());
};
var getCurrentTimeAsTimestamp = function getCurrentTimeAsTimestamp() {
  return formatUnixTimeToTimestamp(getCurrentTimeInSeconds());
};
var formatUnixTimeToTimestamp = function formatUnixTimeToTimestamp(unixTimestamp) {
  var date = new Date(normalizeUnixTimeToSeconds(unixTimestamp));
  var year = date.getFullYear();
  var month = ("0" + (date.getMonth() + 1)).slice(-2); // Months are zero-based
  var day = ("0" + date.getDate()).slice(-2);
  var hours = ("0" + date.getHours()).slice(-2);
  var minutes = ("0" + date.getMinutes()).slice(-2);
  var seconds = ("0" + date.getSeconds()).slice(-2);
  return "".concat(year, "-").concat(month, "-").concat(day, " ").concat(hours, ":").concat(minutes, ":").concat(seconds);
};
var formatTimestampToUnixTime = function formatTimestampToUnixTime(time) {
  var date = new Date(time);
  return normalizeUnixTimeToSeconds(date.getTime());
};
var timeIsInSeconds = function timeIsInSeconds(time) {
  return parseInt(time).toString().length <= 10;
};
var normalizeUnixTimeToSeconds = function normalizeUnixTimeToSeconds(time) {
  time = parseInt(time);
  return timeIsInSeconds() ? time : time / 1000;
};
var normalizeUnixTimeToMilliseconds = function normalizeUnixTimeToMilliseconds(time) {
  time = parseInt(time);
  return timeIsInSeconds() ? time * 1000 : time;
};
;// ./assets/jsx/components/DateTimePicker.jsx


var DateTimePicker = function DateTimePicker(_ref) {
  var currentDate = _ref.currentDate,
    onChange = _ref.onChange,
    is12Hour = _ref.is12Hour,
    startOfWeek = _ref.startOfWeek;
  if (typeof currentDate === 'number') {
    currentDate = normalizeUnixTimeToMilliseconds(currentDate);
  }
  return /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.DateTimePicker, {
    currentDate: currentDate,
    onChange: onChange,
    __nextRemoveHelpButton: true,
    is12Hour: is12Hour,
    startOfWeek: startOfWeek
  });
};
;// external "wp.element"
const external_wp_element_namespaceObject = wp.element;
;// ./assets/jsx/components/ToggleCalendarDatePicker.jsx



var ToggleCalendarDatePicker = function ToggleCalendarDatePicker(_ref) {
  var isExpanded = _ref.isExpanded,
    strings = _ref.strings,
    onToggleCalendar = _ref.onToggleCalendar,
    currentDate = _ref.currentDate,
    onChangeDate = _ref.onChangeDate,
    is12Hour = _ref.is12Hour,
    startOfWeek = _ref.startOfWeek;
  (0,external_wp_element_namespaceObject.useEffect)(function () {
    // Move the element of the toggle button to between the time and date elements.
    var toggleButtonElement = document.querySelector('.future-action-calendar-toggle');
    if (!toggleButtonElement) {
      return;
    }
    var dateTimeElement = toggleButtonElement.nextElementSibling;
    if (!dateTimeElement) {
      return;
    }
    var timeElement = dateTimeElement.querySelector('.components-datetime__time');
    if (!timeElement) {
      return;
    }
    var dateElement = timeElement.nextSibling;
    if (!dateElement) {
      return;
    }
    dateTimeElement.insertBefore(toggleButtonElement, dateElement);
  });
  return /*#__PURE__*/React.createElement(external_wp_element_namespaceObject.Fragment, null, /*#__PURE__*/React.createElement(ToggleArrowButton, {
    className: "future-action-calendar-toggle",
    isExpanded: isExpanded,
    iconExpanded: "arrow-up-alt2",
    iconCollapsed: "calendar",
    titleExpanded: strings.hideCalendar,
    titleCollapsed: strings.showCalendar,
    onClick: onToggleCalendar
  }), /*#__PURE__*/React.createElement(DateTimePicker, {
    currentDate: currentDate,
    onChange: onChangeDate,
    __nextRemoveHelpButton: true,
    is12Hour: is12Hour,
    startOfWeek: startOfWeek
  }));
};
;// external "wp.plugins"
const external_wp_plugins_namespaceObject = wp.plugins;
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
;// ./assets/jsx/components/FutureActionPanelTop.jsx
function FutureActionPanelTop_extends() { return FutureActionPanelTop_extends = Object.assign ? Object.assign.bind() : function (n) { for (var e = 1; e < arguments.length; e++) { var t = arguments[e]; for (var r in t) ({}).hasOwnProperty.call(t, r) && (n[r] = t[r]); } return n; }, FutureActionPanelTop_extends.apply(null, arguments); }

var FutureActionPanelTop = function FutureActionPanelTop(_ref) {
  var children = _ref.children;
  return /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Fill, {
    name: "FutureActionPanelTop"
  }, children);
};
var FutureActionPanelTopSlot = function FutureActionPanelTopSlot(props) {
  return /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Slot, FutureActionPanelTop_extends({
    name: "FutureActionPanelTop"
  }, props));
};
FutureActionPanelTop.Slot = FutureActionPanelTopSlot;
/* harmony default export */ const components_FutureActionPanelTop = ((/* unused pure expression or super */ null && (FutureActionPanelTop)));
;// external "wp.i18n"
const external_wp_i18n_namespaceObject = wp.i18n;
;// ./node_modules/@wordpress/dom-ready/build-module/index.js
/**
 * @typedef {() => void} Callback
 *
 * TODO: Remove this typedef and inline `() => void` type.
 *
 * This typedef is used so that a descriptive type is provided in our
 * automatically generated documentation.
 *
 * An in-line type `() => void` would be preferable, but the generated
 * documentation is `null` in that case.
 *
 * @see https://github.com/WordPress/gutenberg/issues/18045
 */

/**
 * Specify a function to execute when the DOM is fully loaded.
 *
 * @param {Callback} callback A function to execute after the DOM is ready.
 *
 * @example
 * ```js
 * import domReady from '@wordpress/dom-ready';
 *
 * domReady( function() {
 * 	//do something after DOM loads.
 * } );
 * ```
 *
 * @return {void}
 */
function domReady(callback) {
  if (typeof document === 'undefined') {
    return;
  }
  if (document.readyState === 'complete' ||
  // DOMContentLoaded + Images/Styles/etc loaded, so we call directly.
  document.readyState === 'interactive' // DOMContentLoaded fires at this point, so we call directly.
  ) {
    return void callback();
  }

  // DOMContentLoaded has not fired yet, delay callback until then.
  document.addEventListener('DOMContentLoaded', callback);
}
//# sourceMappingURL=index.js.map
;// ./node_modules/@wordpress/a11y/build-module/add-intro-text.js
/**
 * WordPress dependencies
 */


/**
 * Build the explanatory text to be placed before the aria live regions.
 *
 * This text is initially hidden from assistive technologies by using a `hidden`
 * HTML attribute which is then removed once a message fills the aria-live regions.
 *
 * @return {HTMLParagraphElement} The explanatory text HTML element.
 */
function addIntroText() {
  const introText = document.createElement('p');
  introText.id = 'a11y-speak-intro-text';
  introText.className = 'a11y-speak-intro-text';
  introText.textContent = (0,external_wp_i18n_namespaceObject.__)('Notifications');
  introText.setAttribute('style', 'position: absolute;' + 'margin: -1px;' + 'padding: 0;' + 'height: 1px;' + 'width: 1px;' + 'overflow: hidden;' + 'clip: rect(1px, 1px, 1px, 1px);' + '-webkit-clip-path: inset(50%);' + 'clip-path: inset(50%);' + 'border: 0;' + 'word-wrap: normal !important;');
  introText.setAttribute('hidden', 'hidden');
  const {
    body
  } = document;
  if (body) {
    body.appendChild(introText);
  }
  return introText;
}
//# sourceMappingURL=add-intro-text.js.map
;// ./node_modules/@wordpress/a11y/build-module/add-container.js
/**
 * Build the live regions markup.
 *
 * @param {string} [ariaLive] Value for the 'aria-live' attribute; default: 'polite'.
 *
 * @return {HTMLDivElement} The ARIA live region HTML element.
 */
function addContainer(ariaLive = 'polite') {
  const container = document.createElement('div');
  container.id = `a11y-speak-${ariaLive}`;
  container.className = 'a11y-speak-region';
  container.setAttribute('style', 'position: absolute;' + 'margin: -1px;' + 'padding: 0;' + 'height: 1px;' + 'width: 1px;' + 'overflow: hidden;' + 'clip: rect(1px, 1px, 1px, 1px);' + '-webkit-clip-path: inset(50%);' + 'clip-path: inset(50%);' + 'border: 0;' + 'word-wrap: normal !important;');
  container.setAttribute('aria-live', ariaLive);
  container.setAttribute('aria-relevant', 'additions text');
  container.setAttribute('aria-atomic', 'true');
  const {
    body
  } = document;
  if (body) {
    body.appendChild(container);
  }
  return container;
}
//# sourceMappingURL=add-container.js.map
;// ./node_modules/@wordpress/a11y/build-module/clear.js
/**
 * Clears the a11y-speak-region elements and hides the explanatory text.
 */
function clear() {
  const regions = document.getElementsByClassName('a11y-speak-region');
  const introText = document.getElementById('a11y-speak-intro-text');
  for (let i = 0; i < regions.length; i++) {
    regions[i].textContent = '';
  }

  // Make sure the explanatory text is hidden from assistive technologies.
  if (introText) {
    introText.setAttribute('hidden', 'hidden');
  }
}
//# sourceMappingURL=clear.js.map
;// ./node_modules/@wordpress/a11y/build-module/filter-message.js
let previousMessage = '';

/**
 * Filter the message to be announced to the screenreader.
 *
 * @param {string} message The message to be announced.
 *
 * @return {string} The filtered message.
 */
function filterMessage(message) {
  /*
   * Strip HTML tags (if any) from the message string. Ideally, messages should
   * be simple strings, carefully crafted for specific use with A11ySpeak.
   * When re-using already existing strings this will ensure simple HTML to be
   * stripped out and replaced with a space. Browsers will collapse multiple
   * spaces natively.
   */
  message = message.replace(/<[^<>]+>/g, ' ');

  /*
   * Safari + VoiceOver don't announce repeated, identical strings. We use
   * a `no-break space` to force them to think identical strings are different.
   */
  if (previousMessage === message) {
    message += '\u00A0';
  }
  previousMessage = message;
  return message;
}
//# sourceMappingURL=filter-message.js.map
;// ./node_modules/@wordpress/a11y/build-module/index.js
/**
 * WordPress dependencies
 */


/**
 * Internal dependencies
 */





/**
 * Create the live regions.
 */
function setup() {
  const introText = document.getElementById('a11y-speak-intro-text');
  const containerAssertive = document.getElementById('a11y-speak-assertive');
  const containerPolite = document.getElementById('a11y-speak-polite');
  if (introText === null) {
    addIntroText();
  }
  if (containerAssertive === null) {
    addContainer('assertive');
  }
  if (containerPolite === null) {
    addContainer('polite');
  }
}

/**
 * Run setup on domReady.
 */
domReady(setup);

/**
 * Allows you to easily announce dynamic interface updates to screen readers using ARIA live regions.
 * This module is inspired by the `speak` function in `wp-a11y.js`.
 *
 * @param {string} message    The message to be announced by assistive technologies.
 * @param {string} [ariaLive] The politeness level for aria-live; default: 'polite'.
 *
 * @example
 * ```js
 * import { speak } from '@wordpress/a11y';
 *
 * // For polite messages that shouldn't interrupt what screen readers are currently announcing.
 * speak( 'The message you want to send to the ARIA live region' );
 *
 * // For assertive messages that should interrupt what screen readers are currently announcing.
 * speak( 'The message you want to send to the ARIA live region', 'assertive' );
 * ```
 */
function build_module_speak(message, ariaLive) {
  /*
   * Clear previous messages to allow repeated strings being read out and hide
   * the explanatory text from assistive technologies.
   */
  clear();
  message = filterMessage(message);
  const introText = document.getElementById('a11y-speak-intro-text');
  const containerAssertive = document.getElementById('a11y-speak-assertive');
  const containerPolite = document.getElementById('a11y-speak-polite');
  if (containerAssertive && ariaLive === 'assertive') {
    containerAssertive.textContent = message;
  } else if (containerPolite) {
    containerPolite.textContent = message;
  }

  /*
   * Make the explanatory text available to assistive technologies by removing
   * the 'hidden' HTML attribute.
   */
  if (introText) {
    introText.removeAttribute('hidden');
  }
}
//# sourceMappingURL=index.js.map
;// ./assets/jsx/components/FutureActionPanel.jsx
function _createForOfIteratorHelper(r, e) { var t = "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (!t) { if (Array.isArray(r) || (t = FutureActionPanel_unsupportedIterableToArray(r)) || e && r && "number" == typeof r.length) { t && (r = t); var _n = 0, F = function F() {}; return { s: F, n: function n() { return _n >= r.length ? { done: !0 } : { done: !1, value: r[_n++] }; }, e: function e(r) { throw r; }, f: F }; } throw new TypeError("Invalid attempt to iterate non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); } var o, a = !0, u = !1; return { s: function s() { t = t.call(r); }, n: function n() { var r = t.next(); return a = r.done, r; }, e: function e(r) { u = !0, o = r; }, f: function f() { try { a || null == t.return || t.return(); } finally { if (u) throw o; } } }; }
function FutureActionPanel_toConsumableArray(r) { return FutureActionPanel_arrayWithoutHoles(r) || FutureActionPanel_iterableToArray(r) || FutureActionPanel_unsupportedIterableToArray(r) || FutureActionPanel_nonIterableSpread(); }
function FutureActionPanel_nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function FutureActionPanel_iterableToArray(r) { if ("undefined" != typeof Symbol && null != r[Symbol.iterator] || null != r["@@iterator"]) return Array.from(r); }
function FutureActionPanel_arrayWithoutHoles(r) { if (Array.isArray(r)) return FutureActionPanel_arrayLikeToArray(r); }
function FutureActionPanel_typeof(o) { "@babel/helpers - typeof"; return FutureActionPanel_typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, FutureActionPanel_typeof(o); }
function _slicedToArray(r, e) { return _arrayWithHoles(r) || _iterableToArrayLimit(r, e) || FutureActionPanel_unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function FutureActionPanel_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return FutureActionPanel_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? FutureActionPanel_arrayLikeToArray(r, a) : void 0; } }
function FutureActionPanel_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function _arrayWithHoles(r) { if (Array.isArray(r)) return r; }








var _wp$components = wp.components,
  PanelRow = _wp$components.PanelRow,
  FutureActionPanel_CheckboxControl = _wp$components.CheckboxControl,
  FutureActionPanel_SelectControl = _wp$components.SelectControl,
  FutureActionPanel_FormTokenField = _wp$components.FormTokenField,
  FutureActionPanel_Spinner = _wp$components.Spinner,
  BaseControl = _wp$components.BaseControl;
var _wp$element = wp.element,
  FutureActionPanel_Fragment = _wp$element.Fragment,
  FutureActionPanel_useEffect = _wp$element.useEffect,
  FutureActionPanel_useState = _wp$element.useState,
  FutureActionPanel_useRef = _wp$element.useRef;
var decodeEntities = wp.htmlEntities.decodeEntities;
var FutureActionPanel_addQueryArgs = wp.url.addQueryArgs;
var _wp$data = wp.data,
  useSelect = _wp$data.useSelect,
  useDispatch = _wp$data.useDispatch;
var _wp = wp,
  apiFetch = _wp.apiFetch;
var futureActionPanelInstanceCounter = 0;

/**
 * Admin URL used for links to core settings screens. Prefer a localized value
 * when the PHP side provides one, else derive it from ajaxurl, which WordPress
 * prints on every admin screen.
 */
var getAdminUrl = function getAdminUrl(props) {
  if (props.adminUrl) {
    return props.adminUrl;
  }
  if (typeof window.ajaxurl === 'string' && window.ajaxurl.indexOf('admin-ajax.php') !== -1) {
    return window.ajaxurl.replace(/admin-ajax\.php.*$/, '');
  }
  return '/wp-admin/';
};
var FutureActionPanel_FutureActionPanel = function FutureActionPanel(props) {
  var _useState = FutureActionPanel_useState(function () {
      return ++futureActionPanelInstanceCounter;
    }),
    _useState2 = _slicedToArray(_useState, 1),
    instanceId = _useState2[0];
  var panelRef = FutureActionPanel_useRef(null);
  var isBlockEditorStoreHydratedRef = FutureActionPanel_useRef(false);
  var errorId = 'future-action-validation-error-' + instanceId;
  var _useSelect = useSelect(function (select) {
      return {
        action: select(props.storeName).getAction(),
        date: select(props.storeName).getDate(),
        enabled: select(props.storeName).getEnabled(),
        terms: select(props.storeName).getTerms(),
        taxonomy: select(props.storeName).getTaxonomy(),
        taxonomyName: select(props.storeName).getTaxonomyName(),
        termsListByName: select(props.storeName).getTermsListByName(),
        termsListById: select(props.storeName).getTermsListById(),
        isFetchingTerms: select(props.storeName).getIsFetchingTerms(),
        calendarIsVisible: select(props.storeName).getCalendarIsVisible(),
        hasValidData: select(props.storeName).getHasValidData(),
        newStatus: select(props.storeName).getNewStatus()
      };
    }),
    action = _useSelect.action,
    date = _useSelect.date,
    enabled = _useSelect.enabled,
    terms = _useSelect.terms,
    taxonomy = _useSelect.taxonomy,
    taxonomyName = _useSelect.taxonomyName,
    termsListByName = _useSelect.termsListByName,
    termsListById = _useSelect.termsListById,
    isFetchingTerms = _useSelect.isFetchingTerms,
    calendarIsVisible = _useSelect.calendarIsVisible,
    hasValidData = _useSelect.hasValidData,
    newStatus = _useSelect.newStatus;
  var extraData = useSelect(function (select) {
    return select(props.storeName).getExtraData();
  }, [props.storeName]);
  var hiddenFields = props.hiddenFields || {};
  var _useState3 = FutureActionPanel_useState(''),
    _useState4 = _slicedToArray(_useState3, 2),
    validationError = _useState4[0],
    setValidationError = _useState4[1];
  var _useDispatch = useDispatch(props.storeName),
    setAction = _useDispatch.setAction,
    setDate = _useDispatch.setDate,
    setEnabled = _useDispatch.setEnabled,
    setTerms = _useDispatch.setTerms,
    setTaxonomy = _useDispatch.setTaxonomy,
    setTermsListByName = _useDispatch.setTermsListByName,
    setTermsListById = _useDispatch.setTermsListById,
    setTaxonomyName = _useDispatch.setTaxonomyName,
    setIsFetchingTerms = _useDispatch.setIsFetchingTerms,
    setCalendarIsVisible = _useDispatch.setCalendarIsVisible,
    setHasValidData = _useDispatch.setHasValidData,
    setNewStatus = _useDispatch.setNewStatus;
  var mapTermsListById = function mapTermsListById(terms) {
    if (FutureActionPanel_typeof(terms) !== 'object' || terms === null) {
      return {};
    }
    return terms.map(function (term) {
      return termsListById[term];
    });
  };
  var insertTerm = function insertTerm(term) {
    termsListByName[term] = {
      id: term,
      count: 0,
      description: "",
      link: "",
      name: term,
      slug: term,
      taxonomy: taxonomy
    };
    termsListById[term] = term;
    setTermsListByName(termsListByName);
    setTermsListById(termsListById);
    setTerms([].concat(FutureActionPanel_toConsumableArray(terms), [term]));
  };
  var mapTermsListByName = function mapTermsListByName(terms) {
    if (FutureActionPanel_typeof(terms) !== 'object' || terms === null) {
      return {};
    }
    return terms.map(function (term) {
      if (termsListByName[term]) {
        return termsListByName[term].id;
      }
      insertTerm(term);
      return term;
    });
  };
  var callOnChangeData = function callOnChangeData(attribute, value) {
    if (typeof props.onChangeData === 'function') {
      props.onChangeData(attribute, value);
    }
  };
  var handleEnabledChange = function handleEnabledChange(isChecked) {
    setEnabled(isChecked);
    if (isChecked) {
      setAction(props.action);
      setDate(props.date);
      setNewStatus(props.newStatus);
      setTerms(props.terms);
      setTaxonomy(props.taxonomy);
      fetchTerms();
    }
    callOnChangeData('enabled', isChecked);
  };
  var handleActionChange = function handleActionChange(value) {
    setAction(value);
    callOnChangeData('action', value);
  };
  var handleNewStatusChange = function handleNewStatusChange(value) {
    setNewStatus(value);
    callOnChangeData('newStatus', value);
  };
  var handleDateChange = function handleDateChange(value) {
    setDate(value);
    callOnChangeData('date', value);
  };
  var handleTermsChange = function handleTermsChange(value) {
    value = mapTermsListByName(value);
    setTerms(value);
    callOnChangeData('terms', value);
  };
  var fetchTerms = function fetchTerms() {
    var termsListByName = {};
    var termsListById = {};
    if (!taxonomy) {
      return;
    }
    setIsFetchingTerms(true);
    apiFetch({
      path: FutureActionPanel_addQueryArgs("publishpress-future/v1/terms/".concat(taxonomy))
    }).then(function (result) {
      if (result.terms && Array.isArray(result.terms)) {
        result.terms.forEach(function (term) {
          termsListByName[decodeEntities(term.name)] = term;
          termsListById[term.id] = decodeEntities(term.name);
        });
      }
      setTermsListByName(termsListByName);
      setTermsListById(termsListById);
      setTaxonomyName(decodeEntities(result.taxonomyName));
      setIsFetchingTerms(false);
    });
  };
  var storeCalendarIsVisibleOnStorage = function storeCalendarIsVisibleOnStorage(value) {
    localStorage.setItem('FUTURE_ACTION_CALENDAR_IS_VISIBLE_' + props.context, value ? '1' : '0');
  };
  var getCalendarIsVisibleFromStorage = function getCalendarIsVisibleFromStorage() {
    return localStorage.getItem('FUTURE_ACTION_CALENDAR_IS_VISIBLE_' + props.context);
  };
  FutureActionPanel_useEffect(function () {
    if (props.autoEnableAndHideCheckbox) {
      setEnabled(true);
    } else {
      setEnabled(props.enabled);
    }
    setAction(props.action);
    setNewStatus(props.newStatus);
    setDate(props.date);
    setTerms(props.terms);
    setTaxonomy(props.taxonomy);
    if (getCalendarIsVisibleFromStorage() === null) {
      setCalendarIsVisible(props.calendarIsVisible);
    } else {
      setCalendarIsVisible(getCalendarIsVisibleFromStorage() === '1' && !props.hideCalendarByDefault);
    }

    // We need to get the value directly from the props because the value from the store is not updated yet
    if (props.enabled) {
      if (props.isCleanNewPost) {
        // Force populate the default values
        handleEnabledChange(true);
      }
      fetchTerms();
    }
    if (props.context === 'block-editor') {
      isBlockEditorStoreHydratedRef.current = true;
    }
  }, []);
  FutureActionPanel_useEffect(function () {
    if (props.context === 'block-editor' && props.onChangeData && isBlockEditorStoreHydratedRef.current) {
      props.onChangeData('extraData', extraData);
    }
  }, [extraData, props.context, props.onChangeData]);
  FutureActionPanel_useEffect(function () {
    storeCalendarIsVisibleOnStorage(calendarIsVisible);
  }, [calendarIsVisible]);
  FutureActionPanel_useEffect(function () {
    if (hasValidData && props.onDataIsValid) {
      props.onDataIsValid();
    }
    if (!hasValidData && props.onDataIsInvalid) {
      props.onDataIsInvalid();
    }
  }, [hasValidData]);
  var selectedTerms = [];
  if (terms && terms.length > 0 && termsListById) {
    selectedTerms = compact(mapTermsListById(terms));
    if (typeof selectedTerms === 'string') {
      selectedTerms = [];
    }
  }
  var termsListByNameKeys = [];
  if (FutureActionPanel_typeof(termsListByName) === 'object' && termsListByName !== null) {
    termsListByNameKeys = Object.keys(termsListByName);
  }
  var panelClass = calendarIsVisible ? 'future-action-panel' : 'future-action-panel hidden-calendar';
  var contentPanelClass = calendarIsVisible ? 'future-action-panel-content' : 'future-action-panel-content hidden-calendar';
  var datePanelClass = calendarIsVisible ? 'future-action-date-panel' : 'future-action-date-panel hidden-calendar';
  var is24hour;
  if (props.timeFormat === 'inherited') {
    is24hour = !props.is12Hour;
  } else {
    is24hour = props.timeFormat === '24h';
  }
  var replaceCurlyBracketsWithLink = function replaceCurlyBracketsWithLink(string, href, target) {
    var parts = string.split('{');
    var result = [];
    result.push(parts.shift());
    var _iterator = _createForOfIteratorHelper(parts),
      _step;
    try {
      for (_iterator.s(); !(_step = _iterator.n()).done;) {
        var part = _step.value;
        var _part$split = part.split('}'),
          _part$split2 = _slicedToArray(_part$split, 2),
          before = _part$split2[0],
          after = _part$split2[1];
        result.push(/*#__PURE__*/React.createElement("a", {
          href: href,
          target: target,
          key: href,
          rel: target === '_blank' ? 'noopener noreferrer' : undefined
        }, before, target === '_blank' && /*#__PURE__*/React.createElement("span", {
          className: "screen-reader-text"
        }, " ", (0,external_wp_i18n_namespaceObject.__)('(opens in a new tab)', 'post-expirator'))));
        result.push(after);
      }
    } catch (err) {
      _iterator.e(err);
    } finally {
      _iterator.f();
    }
    return result;
  };

  // Remove items from actions list if related to taxonomies and there is no taxonmoy for the post type
  var actionsSelectOptions = props.actionsSelectOptions;
  if (!props.taxonomy) {
    actionsSelectOptions = props.actionsSelectOptions.filter(function (item) {
      return ['category', 'category-add', 'category-remove', 'category-remove-all'].indexOf(item.value) === -1;
    });
  }
  var timezoneSettingsUrl = props.strings.timezoneSettingsUrl || getAdminUrl(props) + 'options-general.php#timezone_string';
  var HelpText = replaceCurlyBracketsWithLink(props.strings.timezoneSettingsHelp, timezoneSettingsUrl, '_blank');
  var displayTaxonomyField = String(action).includes('category') && action !== 'category-remove-all';
  var termsFieldLabel = taxonomyName;
  switch (action) {
    case 'category':
      termsFieldLabel = props.strings.newTerms.replace('%s', taxonomyName);
      break;
    case 'category-remove':
      termsFieldLabel = props.strings.removeTerms.replace('%s', taxonomyName);
      break;
    case 'category-add':
      termsFieldLabel = props.strings.addTerms.replace('%s', taxonomyName);
      break;
  }
  var validateData = function validateData() {
    var valid = true;
    if (!enabled) {
      setValidationError('');
      return true;
    }
    if (!action) {
      setValidationError(props.strings.errorActionRequired);
      valid = false;
    }
    if (!date) {
      setValidationError(props.strings.errorDateRequired);
      valid = false;
    }
    if (date) {
      var wpTimezone = props.wpTimezone || "UTC";
      var selectedDate = new Date(date);
      var now = new Date();
      var nowInWpTimezone;
      if (wpTimezone.match(/^[+-]\d{2}:\d{2}$/)) {
        var _wpTimezone$match = wpTimezone.match(/^([+-])(\d{2}):(\d{2})$/),
          _wpTimezone$match2 = _slicedToArray(_wpTimezone$match, 4),
          sign = _wpTimezone$match2[1],
          hours = _wpTimezone$match2[2],
          minutes = _wpTimezone$match2[3];
        var offsetMinutes = (parseInt(hours) * 60 + parseInt(minutes)) * (sign === '+' ? 1 : -1);

        // Convert browser time to WordPress timezone
        // Browser offset from UTC
        var browserOffsetMinutes = now.getTimezoneOffset();

        // Adjust from browser timezone to WordPress timezone
        var totalOffsetMinutes = offsetMinutes + browserOffsetMinutes;
        nowInWpTimezone = new Date(now.getTime() + totalOffsetMinutes * 60000);
      } else {
        try {
          nowInWpTimezone = new Date(now.toLocaleString("en-US", {
            timeZone: wpTimezone
          }));
        } catch (error) {
          nowInWpTimezone = new Date(now.toLocaleString("en-US", {
            timeZone: "UTC"
          }));
        }
      }
      if (selectedDate < nowInWpTimezone) {
        setValidationError(props.strings.errorDateInPast);
        valid = false;
      }
    }
    var isTermRequired = ['category', 'category-add', 'category-remove'].includes(action);
    var noTermIsSelected = terms.length === 0 || terms.length === 1 && (terms[0] === '' || terms[0] === '0');
    if (isTermRequired && noTermIsSelected) {
      setValidationError(props.strings.errorTermsRequired);
      valid = false;
    }
    if (valid) {
      setValidationError('');
    }
    return valid;
  };
  FutureActionPanel_useEffect(function () {
    if (!enabled) {
      setHasValidData(true);
      setValidationError('');
      return;
    }
    setHasValidData(validateData());
  }, [action, date, enabled, terms, taxonomy]);

  // Link the validation error to the field it is about and flag that field as invalid.
  var showValidationError = enabled && !hasValidData && !!validationError;
  FutureActionPanel_useEffect(function () {
    var panel = panelRef.current;
    if (!panel) {
      return;
    }

    // Clear the previous link.
    panel.querySelectorAll('[data-pe-error-linked]').forEach(function (element) {
      var ids = (element.getAttribute('aria-describedby') || '').split(' ').filter(function (id) {
        return id && id !== errorId;
      });
      if (ids.length) {
        element.setAttribute('aria-describedby', ids.join(' '));
      } else {
        element.removeAttribute('aria-describedby');
      }
      element.removeAttribute('aria-invalid');
      element.removeAttribute('data-pe-error-linked');
    });
    if (!showValidationError) {
      return;
    }
    var selector = null;
    if (validationError === props.strings.errorActionRequired) {
      selector = '.future-action-select-action select';
    } else if (validationError === props.strings.errorDateRequired || validationError === props.strings.errorDateInPast) {
      selector = '.future-action-date-panel input, .future-action-date-panel select';
    } else if (validationError === props.strings.errorTermsRequired) {
      selector = '.future-action-terms input';
    }
    if (!selector) {
      return;
    }
    panel.querySelectorAll(selector).forEach(function (element) {
      var ids = (element.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
      ids.push(errorId);
      element.setAttribute('aria-describedby', ids.join(' '));
      element.setAttribute('aria-invalid', 'true');
      element.setAttribute('data-pe-error-linked', '1');
    });
  }, [showValidationError, validationError, action, calendarIsVisible]);
  var savingDisabledMessage = (0,external_wp_i18n_namespaceObject.__)('Saving is disabled until this is fixed.', 'post-expirator');

  // Announce the error when it appears or changes. The visible notice is not a live
  // region, so this is the only announcement and it is not repeated on re-render.
  FutureActionPanel_useEffect(function () {
    if (showValidationError) {
      build_module_speak(validationError + ' ' + savingDisabledMessage, 'assertive');
    }
  }, [showValidationError, validationError]);

  // This adds a 'cancel' class to the input when the user clicks on the
  // field to prevent the form from being submitted. This is a workaround
  // for the issue on the quick-edit form where the form is submitted when
  // the user presses the 'Enter' key trying to add a term to the field.
  var forceIgnoreAutoSubmitOnEnter = function forceIgnoreAutoSubmitOnEnter(e) {
    jQuery(e.target).addClass('cancel');
  };
  return /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.SlotFillProvider, null, /*#__PURE__*/React.createElement("div", {
    className: panelClass,
    ref: panelRef
  }, props.autoEnableAndHideCheckbox && /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_enabled',
    value: 1
  }), props.showTitle && /*#__PURE__*/React.createElement("h3", {
    className: "future-action-panel-title",
    style: {
      fontWeight: 'bold',
      marginTop: 0,
      marginBottom: '10px',
      fontSize: 'inherit',
      lineHeight: 'inherit',
      padding: 0
    }
  }, props.strings.panelTitle), /*#__PURE__*/React.createElement(FutureActionPanelTop.Slot, {
    fillProps: {
      storeName: props.storeName
    }
  }), !props.autoEnableAndHideCheckbox && /*#__PURE__*/React.createElement(PanelRow, null, /*#__PURE__*/React.createElement(FutureActionPanel_CheckboxControl, {
    label: props.strings.enablePostExpiration,
    checked: enabled || false,
    onChange: handleEnabledChange,
    className: "future-action-enable-checkbox"
  })), enabled && /*#__PURE__*/React.createElement(FutureActionPanel_Fragment, null, !hiddenFields['_expiration-date-type'] && /*#__PURE__*/React.createElement(PanelRow, {
    className: contentPanelClass + ' future-action-full-width'
  }, /*#__PURE__*/React.createElement(FutureActionPanel_SelectControl, {
    label: props.strings.action,
    value: action,
    options: actionsSelectOptions,
    onChange: handleActionChange,
    className: "future-action-select-action"
  })), /*#__PURE__*/React.createElement(FutureActionPanelAfterActionField.Slot, {
    fillProps: {
      storeName: props.storeName
    }
  }), !hiddenFields['_expiration-date-post-status'] && action === 'change-status' && /*#__PURE__*/React.createElement(PanelRow, {
    className: "new-status"
  }, /*#__PURE__*/React.createElement(FutureActionPanel_SelectControl, {
    label: props.strings.newStatus,
    options: props.statusesSelectOptions,
    value: newStatus,
    onChange: handleNewStatusChange,
    className: "future-action-select-new-status"
  })), !hiddenFields['_expiration-date-taxonomy'] && displayTaxonomyField && (isFetchingTerms && /*#__PURE__*/React.createElement(PanelRow, null, /*#__PURE__*/React.createElement(BaseControl, {
    label: taxonomyName
  }, "".concat(props.strings.loading, " (").concat(taxonomyName, ")"), /*#__PURE__*/React.createElement(FutureActionPanel_Spinner, null))) || !taxonomy && /*#__PURE__*/React.createElement(PanelRow, null, /*#__PURE__*/React.createElement(BaseControl, {
    label: taxonomyName,
    className: "future-action-warning"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("i", {
    className: "dashicons dashicons-warning",
    "aria-hidden": "true"
  }), " ", props.strings.noTaxonomyFound))) || termsListByNameKeys.length === 0 && /*#__PURE__*/React.createElement(PanelRow, null, /*#__PURE__*/React.createElement(BaseControl, {
    label: taxonomyName,
    className: "future-action-warning"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("i", {
    className: "dashicons dashicons-warning",
    "aria-hidden": "true"
  }), " ", props.strings.noTermsFound))) || /*#__PURE__*/React.createElement(PanelRow, {
    className: "future-action-full-width"
  }, /*#__PURE__*/React.createElement(BaseControl, null, /*#__PURE__*/React.createElement(FutureActionPanel_FormTokenField, {
    label: termsFieldLabel,
    value: selectedTerms,
    suggestions: termsListByNameKeys,
    onChange: handleTermsChange,
    placeholder: props.strings.addTermsPlaceholder,
    className: "future-action-terms",
    maxSuggestions: 1000,
    onFocus: forceIgnoreAutoSubmitOnEnter,
    __experimentalExpandOnFocus: true,
    __experimentalAutoSelectFirstMatch: true
  })))), !hiddenFields['_expiration-date'] && /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement(PanelRow, {
    className: datePanelClass
  }, /*#__PURE__*/React.createElement(ToggleCalendarDatePicker, {
    currentDate: date,
    onChangeDate: handleDateChange,
    onToggleCalendar: function onToggleCalendar() {
      return setCalendarIsVisible(!calendarIsVisible);
    },
    is12Hour: !is24hour,
    startOfWeek: props.startOfWeek,
    isExpanded: calendarIsVisible,
    strings: props.strings
  })), /*#__PURE__*/React.createElement(PanelRow, null, /*#__PURE__*/React.createElement("div", {
    className: "future-action-help-text"
  }, /*#__PURE__*/React.createElement("hr", null), /*#__PURE__*/React.createElement("span", {
    className: "dashicons dashicons-info",
    "aria-hidden": "true"
  }), " ", HelpText))), !hasValidData && /*#__PURE__*/React.createElement(PanelRow, null, /*#__PURE__*/React.createElement(BaseControl, {
    className: "notice notice-error"
  }, /*#__PURE__*/React.createElement("div", {
    id: errorId
  }, validationError, validationError && /*#__PURE__*/React.createElement("span", {
    className: "future-action-saving-disabled"
  }, " ", savingDisabledMessage)))))), /*#__PURE__*/React.createElement(external_wp_plugins_namespaceObject.PluginArea, {
    scope: "publishpress-future"
  }));
};
// EXTERNAL MODULE: ./node_modules/style-loader/dist/runtime/injectStylesIntoStyleTag.js
var injectStylesIntoStyleTag = __webpack_require__(5072);
var injectStylesIntoStyleTag_default = /*#__PURE__*/__webpack_require__.n(injectStylesIntoStyleTag);
// EXTERNAL MODULE: ./node_modules/style-loader/dist/runtime/styleDomAPI.js
var styleDomAPI = __webpack_require__(7825);
var styleDomAPI_default = /*#__PURE__*/__webpack_require__.n(styleDomAPI);
// EXTERNAL MODULE: ./node_modules/style-loader/dist/runtime/insertBySelector.js
var insertBySelector = __webpack_require__(7659);
var insertBySelector_default = /*#__PURE__*/__webpack_require__.n(insertBySelector);
// EXTERNAL MODULE: ./node_modules/style-loader/dist/runtime/setAttributesWithoutAttributes.js
var setAttributesWithoutAttributes = __webpack_require__(5056);
var setAttributesWithoutAttributes_default = /*#__PURE__*/__webpack_require__.n(setAttributesWithoutAttributes);
// EXTERNAL MODULE: ./node_modules/style-loader/dist/runtime/insertStyleElement.js
var insertStyleElement = __webpack_require__(540);
var insertStyleElement_default = /*#__PURE__*/__webpack_require__.n(insertStyleElement);
// EXTERNAL MODULE: ./node_modules/style-loader/dist/runtime/styleTagTransform.js
var styleTagTransform = __webpack_require__(1113);
var styleTagTransform_default = /*#__PURE__*/__webpack_require__.n(styleTagTransform);
// EXTERNAL MODULE: ./node_modules/css-loader/dist/cjs.js!./node_modules/postcss-loader/dist/cjs.js!./assets/jsx/components/css/block-editor.css
var block_editor = __webpack_require__(9511);
;// ./assets/jsx/components/css/block-editor.css

      
      
      
      
      
      
      
      
      

var options = {};

options.styleTagTransform = (styleTagTransform_default());
options.setAttributes = (setAttributesWithoutAttributes_default());
options.insert = insertBySelector_default().bind(null, "head");
options.domAPI = (styleDomAPI_default());
options.insertStyleElement = (insertStyleElement_default());

var update = injectStylesIntoStyleTag_default()(block_editor/* default */.A, options);




       /* harmony default export */ const css_block_editor = (block_editor/* default */.A && block_editor/* default */.A.locals ? block_editor/* default */.A.locals : undefined);

;// ./assets/jsx/components/FutureActionPanelBlockEditor.jsx
function FutureActionPanelBlockEditor_typeof(o) { "@babel/helpers - typeof"; return FutureActionPanelBlockEditor_typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, FutureActionPanelBlockEditor_typeof(o); }
function ownKeys(e, r) { var t = Object.keys(e); if (Object.getOwnPropertySymbols) { var o = Object.getOwnPropertySymbols(e); r && (o = o.filter(function (r) { return Object.getOwnPropertyDescriptor(e, r).enumerable; })), t.push.apply(t, o); } return t; }
function _objectSpread(e) { for (var r = 1; r < arguments.length; r++) { var t = null != arguments[r] ? arguments[r] : {}; r % 2 ? ownKeys(Object(t), !0).forEach(function (r) { _defineProperty(e, r, t[r]); }) : Object.getOwnPropertyDescriptors ? Object.defineProperties(e, Object.getOwnPropertyDescriptors(t)) : ownKeys(Object(t)).forEach(function (r) { Object.defineProperty(e, r, Object.getOwnPropertyDescriptor(t, r)); }); } return e; }
function _defineProperty(e, r, t) { return (r = _toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function _toPropertyKey(t) { var i = _toPrimitive(t, "string"); return "symbol" == FutureActionPanelBlockEditor_typeof(i) ? i : i + ""; }
function _toPrimitive(t, e) { if ("object" != FutureActionPanelBlockEditor_typeof(t) || !t) return t; var r; if ("undefined" != typeof Symbol && void 0 !== (r = t[Symbol.toPrimitive])) { var i = r.call(t, e || "default"); if ("object" != FutureActionPanelBlockEditor_typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === e ? String : Number)(t); }




var FutureActionPanelBlockEditor = function FutureActionPanelBlockEditor(props) {
  var PluginDocumentSettingPanel = wp.editPost.PluginDocumentSettingPanel;
  var _wp$data = wp.data,
    useDispatch = _wp$data.useDispatch,
    select = _wp$data.select;
  var _useDispatch = useDispatch('core/editor'),
    editPost = _useDispatch.editPost;
  var editPostAttribute = useCallback(function (newAttribute) {
    var currentAttribute = select('core/editor').getCurrentPostAttribute('publishpress_future_action');
    if (futureActionAttributesEqual(newAttribute, currentAttribute)) {
      return;
    }
    editPost({
      publishpress_future_action: _objectSpread({}, newAttribute)
    });
  }, [editPost]);
  var onChangeData = useCallback(function () {
    var store = select(props.storeName);
    var newAttribute = {
      enabled: store.getEnabled(),
      action: store.getAction(),
      newStatus: store.getNewStatus(),
      date: store.getDate(),
      terms: store.getTerms(),
      taxonomy: store.getTaxonomy(),
      extraData: store.getExtraData()
    };
    editPostAttribute(newAttribute);
  }, [props.storeName, editPostAttribute]);
  var rawData = select('core/editor').getEditedPostAttribute('publishpress_future_action');
  var data = rawData || {
    enabled: false,
    action: '',
    newStatus: '',
    date: '',
    terms: [],
    taxonomy: '',
    extraData: {}
  };
  var _useDispatch2 = useDispatch('core/editor'),
    lockPostSaving = _useDispatch2.lockPostSaving,
    unlockPostSaving = _useDispatch2.unlockPostSaving;
  var onDataIsValid = function onDataIsValid() {
    unlockPostSaving('future-action');
  };
  var onDataIsInvalid = function onDataIsInvalid() {
    lockPostSaving('future-action');
  };
  return /*#__PURE__*/React.createElement(PluginDocumentSettingPanel, {
    name: 'publishpress-future-action-panel',
    title: props.strings.panelTitle,
    initialOpen: props.postTypeDefaultConfig.autoEnable,
    className: 'post-expirator-panel'
  }, /*#__PURE__*/React.createElement("div", {
    id: "publishpress-future-block-editor"
  }, /*#__PURE__*/React.createElement(FutureActionPanel, {
    context: 'block-editor',
    postType: props.postType,
    isCleanNewPost: props.isCleanNewPost,
    actionsSelectOptions: props.actionsSelectOptions,
    statusesSelectOptions: props.statusesSelectOptions,
    enabled: data.enabled,
    calendarIsVisible: true,
    action: data.action,
    newStatus: data.newStatus,
    date: data.date,
    terms: data.terms,
    taxonomy: data.taxonomy,
    taxonomyName: props.taxonomyName,
    onChangeData: onChangeData,
    is12Hour: props.is12Hour,
    timeFormat: props.timeFormat,
    startOfWeek: props.startOfWeek,
    storeName: props.storeName,
    strings: props.strings,
    onDataIsValid: onDataIsValid,
    hideCalendarByDefault: props.hideCalendarByDefault,
    hiddenFields: props.hiddenFields,
    wpTimezone: props.wpTimezone,
    showTitle: false,
    onDataIsInvalid: onDataIsInvalid
  })));
};
;// external "wp.data"
const external_wp_data_namespaceObject = wp.data;
;// ./assets/jsx/components/FutureActionPanelClassicEditor.jsx



var FutureActionPanelClassicEditor = function FutureActionPanelClassicEditor(props) {
  var browserTimezoneOffset = new Date().getTimezoneOffset();
  var getElementByName = function getElementByName(name) {
    return document.getElementsByName(name)[0];
  };
  var onChangeData = function onChangeData(attribute, value) {
    var store = select(props.storeName);
    getElementByName('future_action_enabled').value = store.getEnabled() ? 1 : 0;
    getElementByName('future_action_action').value = store.getAction();
    getElementByName('future_action_new_status').value = store.getNewStatus();
    getElementByName('future_action_date').value = store.getDate();
    getElementByName('future_action_terms').value = store.getTerms().join(',');
    getElementByName('future_action_taxonomy').value = store.getTaxonomy();
  };
  var getTermsFromElementByName = function getTermsFromElementByName(name) {
    var element = getElementByName(name);
    if (!element) {
      return [];
    }
    var terms = element.value.split(',');
    if (terms.length === 1 && terms[0] === '') {
      terms = [];
    }
    return terms.map(function (term) {
      return parseInt(term);
    });
  };
  var getElementValueByName = function getElementValueByName(name) {
    var element = getElementByName(name);
    if (!element) {
      return '';
    }
    return element.value;
  };
  var data = {
    enabled: getElementValueByName('future_action_enabled') === '1',
    action: getElementValueByName('future_action_action'),
    newStatus: getElementValueByName('future_action_new_status'),
    date: getElementValueByName('future_action_date'),
    terms: getTermsFromElementByName('future_action_terms'),
    taxonomy: getElementValueByName('future_action_taxonomy')
  };
  var onDataIsValid = function onDataIsValid() {
    jQuery('#publish').prop('disabled', false);
  };
  var onDataIsInvalid = function onDataIsInvalid() {
    jQuery('#publish').prop('disabled', true);
  };
  return /*#__PURE__*/React.createElement("div", {
    className: 'post-expirator-panel'
  }, /*#__PURE__*/React.createElement(FutureActionPanel, {
    context: 'classic-editor',
    postType: props.postType,
    isCleanNewPost: props.isNewPost,
    actionsSelectOptions: props.actionsSelectOptions,
    statusesSelectOptions: props.statusesSelectOptions,
    enabled: data.enabled,
    calendarIsVisible: true,
    action: data.action,
    newStatus: data.newStatus,
    date: data.date,
    terms: data.terms,
    taxonomy: data.taxonomy,
    taxonomyName: props.taxonomyName,
    onChangeData: onChangeData,
    is12Hour: props.is12Hour,
    timeFormat: props.timeFormat,
    startOfWeek: props.startOfWeek,
    storeName: props.storeName,
    strings: props.strings,
    onDataIsValid: onDataIsValid,
    hideCalendarByDefault: props.hideCalendarByDefault,
    hiddenFields: props.hiddenFields,
    wpTimezone: props.wpTimezone,
    showTitle: false,
    onDataIsInvalid: onDataIsInvalid
  }));
};
;// ./assets/jsx/components/FutureActionPanelQuickEdit.jsx
function FutureActionPanelQuickEdit_typeof(o) { "@babel/helpers - typeof"; return FutureActionPanelQuickEdit_typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, FutureActionPanelQuickEdit_typeof(o); }



var FutureActionPanelQuickEdit = function FutureActionPanelQuickEdit(props) {
  var onChangeData = function onChangeData(attribute, value) {};
  var date = (0,external_wp_data_namespaceObject.useSelect)(function (select) {
    return select(props.storeName).getDate();
  }, []);
  var enabled = (0,external_wp_data_namespaceObject.useSelect)(function (select) {
    return select(props.storeName).getEnabled();
  }, []);
  var action = (0,external_wp_data_namespaceObject.useSelect)(function (select) {
    return select(props.storeName).getAction();
  }, []);
  var terms = (0,external_wp_data_namespaceObject.useSelect)(function (select) {
    return select(props.storeName).getTerms();
  }, []);
  var taxonomy = (0,external_wp_data_namespaceObject.useSelect)(function (select) {
    return select(props.storeName).getTaxonomy();
  }, []);
  var hasValidData = (0,external_wp_data_namespaceObject.useSelect)(function (select) {
    return select(props.storeName).getHasValidData();
  }, []);
  var newStatus = (0,external_wp_data_namespaceObject.useSelect)(function (select) {
    return select(props.storeName).getNewStatus();
  }, []);
  var termsString = terms;
  if (FutureActionPanelQuickEdit_typeof(terms) === 'object') {
    termsString = terms.join(',');
  }
  var onDataIsValid = function onDataIsValid() {
    jQuery('.button-primary.save').prop('disabled', false);
  };
  var onDataIsInvalid = function onDataIsInvalid() {
    jQuery('.button-primary.save').prop('disabled', true);
  };
  return /*#__PURE__*/React.createElement("div", {
    className: 'post-expirator-panel'
  }, /*#__PURE__*/React.createElement(FutureActionPanel_FutureActionPanel, {
    context: 'quick-edit',
    postType: props.postType,
    isCleanNewPost: props.isNewPost,
    actionsSelectOptions: props.actionsSelectOptions,
    statusesSelectOptions: props.statusesSelectOptions,
    enabled: enabled,
    calendarIsVisible: false,
    action: action,
    newStatus: newStatus,
    date: date,
    terms: terms,
    taxonomy: taxonomy,
    taxonomyName: props.taxonomyName,
    onChangeData: onChangeData,
    is12Hour: props.is12Hour,
    timeFormat: props.timeFormat,
    startOfWeek: props.startOfWeek,
    storeName: props.storeName,
    strings: props.strings,
    onDataIsValid: onDataIsValid,
    hideCalendarByDefault: props.hideCalendarByDefault,
    hiddenFields: props.hiddenFields,
    wpTimezone: props.wpTimezone,
    showTitle: true,
    onDataIsInvalid: onDataIsInvalid
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_enabled',
    value: enabled ? 1 : 0
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_action',
    value: action ? action : ''
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_new_status',
    value: newStatus ? newStatus : ''
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_date',
    value: date ? date : ''
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_terms',
    value: termsString ? termsString : ''
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_taxonomy',
    value: taxonomy ? taxonomy : ''
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_view',
    value: "quick-edit"
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: '_future_action_nonce',
    value: props.nonce
  }));
};
;// ./assets/jsx/components/FutureActionPanelBulkEdit.jsx
function FutureActionPanelBulkEdit_typeof(o) { "@babel/helpers - typeof"; return FutureActionPanelBulkEdit_typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, FutureActionPanelBulkEdit_typeof(o); }


var FutureActionPanelBulkEdit = function FutureActionPanelBulkEdit(props) {
  var _wp$data = wp.data,
    useSelect = _wp$data.useSelect,
    useDispatch = _wp$data.useDispatch,
    select = _wp$data.select;
  var useEffect = wp.element.useEffect;
  var onChangeData = function onChangeData(attribute, value) {
    getElementByName('future_action_bulk_enabled').value = select(props.storeName).getEnabled() ? 1 : 0;
    getElementByName('future_action_bulk_action').value = select(props.storeName).getAction();
    getElementByName('future_action_bulk_new_status').value = select(props.storeName).getNewStatus();
    getElementByName('future_action_bulk_date').value = select(props.storeName).getDate();
    getElementByName('future_action_bulk_terms').value = select(props.storeName).getTerms().join(',');
    getElementByName('future_action_bulk_taxonomy').value = select(props.storeName).getTaxonomy();
  };
  var date = useSelect(function (select) {
    return select(props.storeName).getDate();
  }, []);
  var enabled = useSelect(function (select) {
    return select(props.storeName).getEnabled();
  }, []);
  var action = useSelect(function (select) {
    return select(props.storeName).getAction();
  }, []);
  var newStatus = useSelect(function (select) {
    return select(props.storeName).getNewStatus();
  }, []);
  var terms = useSelect(function (select) {
    return select(props.storeName).getTerms();
  }, []);
  var taxonomy = useSelect(function (select) {
    return select(props.storeName).getTaxonomy();
  }, []);
  var changeAction = useSelect(function (select) {
    return select(props.storeName).getChangeAction();
  }, []);
  var hasValidData = useSelect(function (select) {
    return select(props.storeName).getHasValidData();
  }, []);
  var _useDispatch = useDispatch(props.storeName),
    setChangeAction = _useDispatch.setChangeAction;
  var termsString = terms;
  if (FutureActionPanelBulkEdit_typeof(terms) === 'object') {
    termsString = terms.join(',');
  }
  var handleStrategyChange = function handleStrategyChange(value) {
    setChangeAction(value);
  };
  var options = [{
    value: 'no-change',
    label: props.strings.noChange
  }, {
    value: 'change-add',
    label: props.strings.changeAdd
  }, {
    value: 'add-only',
    label: props.strings.addOnly
  }, {
    value: 'change-only',
    label: props.strings.changeOnly
  }, {
    value: 'remove-only',
    label: props.strings.removeOnly
  }];
  var optionsToDisplayPanel = ['change-add', 'add-only', 'change-only'];
  useEffect(function () {
    // We are not using onDataIsValid and onDataIsInvalid because we need to enable/disable the button
    // also based on the changeAction value.
    if (hasValidData || changeAction === 'no-change') {
      jQuery('#bulk_edit').prop('disabled', false);
    } else {
      jQuery('#bulk_edit').prop('disabled', true);
    }
  }, [hasValidData, changeAction]);
  return /*#__PURE__*/React.createElement("div", {
    className: 'post-expirator-panel'
  }, /*#__PURE__*/React.createElement(SelectControl, {
    label: props.strings.futureActionUpdate,
    name: 'future_action_bulk_change_action',
    value: changeAction,
    options: options,
    onChange: handleStrategyChange
  }), optionsToDisplayPanel.includes(changeAction) && /*#__PURE__*/React.createElement(FutureActionPanel, {
    context: 'bulk-edit',
    autoEnableAndHideCheckbox: true,
    postType: props.postType,
    isCleanNewPost: props.isNewPost,
    actionsSelectOptions: props.actionsSelectOptions,
    statusesSelectOptions: props.statusesSelectOptions,
    enabled: true,
    calendarIsVisible: false,
    action: action,
    newStatus: newStatus,
    date: date,
    terms: terms,
    taxonomy: taxonomy,
    taxonomyName: props.taxonomyName,
    onChangeData: onChangeData,
    is12Hour: props.is12Hour,
    timeFormat: props.timeFormat,
    startOfWeek: props.startOfWeek,
    storeName: props.storeName,
    hideCalendarByDefault: props.hideCalendarByDefault,
    hiddenFields: props.hiddenFields,
    wpTimezone: props.wpTimezone,
    showTitle: false,
    strings: props.strings
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_bulk_enabled',
    value: enabled ? 1 : 0
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_bulk_action',
    value: action
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_bulk_new_status',
    value: newStatus
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_bulk_date',
    value: date
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_bulk_terms',
    value: termsString
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_bulk_taxonomy',
    value: taxonomy
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: 'future_action_bulk_view',
    value: "bulk-edit"
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: '_future_action_nonce',
    value: props.nonce
  }));
};
;// external "wp.url"
const external_wp_url_namespaceObject = wp.url;
;// external "wp.hooks"
const external_wp_hooks_namespaceObject = wp.hooks;
;// ./assets/jsx/components/a11yUtils.jsx
/*
 * Copyright (c) 2025, Ramble Ventures
 */



/**
 * Set aria-describedby / aria-invalid on a control rendered by a WP component
 * that overrides those attributes (SelectControl, TextControl only set
 * aria-describedby for their own `help` prop).
 *
 * @param {string}           controlId     DOM id of the control.
 * @param {string|string[]}  describedByIds Ids of the describing elements. Falsy entries are ignored.
 * @param {boolean}          isInvalid     Whether the control has a validation error.
 */
var a11yUtils_useControlA11yAttributes = function useControlA11yAttributes(controlId, describedByIds) {
  var isInvalid = arguments.length > 2 && arguments[2] !== undefined ? arguments[2] : false;
  var ids = (Array.isArray(describedByIds) ? describedByIds : [describedByIds]).filter(Boolean).join(' ');
  useEffect(function () {
    if (!controlId) {
      return;
    }
    var element = document.getElementById(controlId);
    if (!element) {
      return;
    }

    // Keep any aria-describedby the control already had (from PHP or the WP component).
    if (!element.hasAttribute('data-pe-base-describedby')) {
      element.setAttribute('data-pe-base-describedby', element.getAttribute('aria-describedby') || '');
    }
    var baseIds = element.getAttribute('data-pe-base-describedby');
    var allIds = [baseIds, ids].filter(Boolean).join(' ');
    if (allIds) {
      element.setAttribute('aria-describedby', allIds);
    } else {
      element.removeAttribute('aria-describedby');
    }
    if (isInvalid) {
      element.setAttribute('aria-invalid', 'true');
    } else {
      element.removeAttribute('aria-invalid');
    }
  });
};

/**
 * Announce a message through the wp.a11y live region when it changes.
 *
 * @param {string}  message   Message to announce. Nothing is announced when empty.
 * @param {string}  politeness 'polite' or 'assertive'.
 * @param {number}  delay     Debounce delay in milliseconds.
 */
var a11yUtils_useSpeakOnChange = function useSpeakOnChange(message) {
  var politeness = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : 'polite';
  var delay = arguments.length > 2 && arguments[2] !== undefined ? arguments[2] : 0;
  var lastSpoken = useRef('');
  useEffect(function () {
    if (!message) {
      lastSpoken.current = '';
      return;
    }
    if (message === lastSpoken.current) {
      return;
    }
    var timer = setTimeout(function () {
      lastSpoken.current = message;
      speak(message, politeness);
    }, delay);
    return function () {
      return clearTimeout(timer);
    };
  }, [message, politeness, delay]);
};
;// ./assets/jsx/components/DateOffsetPreview.jsx
function DateOffsetPreview_slicedToArray(r, e) { return DateOffsetPreview_arrayWithHoles(r) || DateOffsetPreview_iterableToArrayLimit(r, e) || DateOffsetPreview_unsupportedIterableToArray(r, e) || DateOffsetPreview_nonIterableRest(); }
function DateOffsetPreview_nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function DateOffsetPreview_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return DateOffsetPreview_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? DateOffsetPreview_arrayLikeToArray(r, a) : void 0; } }
function DateOffsetPreview_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function DateOffsetPreview_iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function DateOffsetPreview_arrayWithHoles(r) { if (Array.isArray(r)) return r; }



var DateOffsetPreview_wp = wp,
  DateOffsetPreview_apiFetch = DateOffsetPreview_wp.apiFetch;
__webpack_require__(9922);
var DateOffsetPreview_DateOffsetPreview = function DateOffsetPreview(_ref) {
  var offset = _ref.offset,
    label = _ref.label,
    labelDatePreview = _ref.labelDatePreview,
    labelOffsetPreview = _ref.labelOffsetPreview,
    setValidationErrorCallback = _ref.setValidationErrorCallback,
    setHasPendingValidationCallback = _ref.setHasPendingValidationCallback,
    setHasValidDataCallback = _ref.setHasValidDataCallback,
    _ref$compactView = _ref.compactView,
    compactView = _ref$compactView === void 0 ? false : _ref$compactView,
    headingLevel = _ref.headingLevel;
  var _useState = useState(''),
    _useState2 = DateOffsetPreview_slicedToArray(_useState, 2),
    offsetPreview = _useState2[0],
    setOffsetPreview = _useState2[1];
  var _useState3 = useState(),
    _useState4 = DateOffsetPreview_slicedToArray(_useState3, 2),
    currentTime = _useState4[0],
    setCurrentTime = _useState4[1];
  var apiRequestControllerRef = useRef(new AbortController());
  var validateDateOffset = function validateDateOffset() {
    if (offset) {
      var controller = apiRequestControllerRef.current;
      if (controller) {
        controller.abort();
      }
      apiRequestControllerRef.current = new AbortController();
      var signal = apiRequestControllerRef.current.signal;
      setHasPendingValidationCallback(true);
      DateOffsetPreview_apiFetch({
        path: addQueryArgs("publishpress-future/v1/settings/validate-expire-offset"),
        method: 'POST',
        data: {
          offset: offset
        },
        signal: signal
      }).then(function (result) {
        setHasPendingValidationCallback(false);
        setHasValidDataCallback(result.isValid);
        setValidationErrorCallback(result.message);
        if (result.isValid) {
          setOffsetPreview(result.calculatedTime);
          setCurrentTime(result.currentTime);
        } else {
          setOffsetPreview('');
        }
      }).catch(function (error) {
        if (error.name === 'AbortError') {
          return;
        }
        setHasPendingValidationCallback(false);
        setHasValidDataCallback(false);
        setValidationErrorCallback(error.message);
        setOffsetPreview('');
      });
    }
  };
  useEffect(function () {
    validateDateOffset();
  }, [offset]);
  var compactClass = compactView ? ' compact' : '';

  // The compact view keeps h4 because its CSS targets `.compact h4`.
  var level = headingLevel || (compactView ? 4 : 3);
  var HeadingTag = 'h' + Math.min(Math.max(parseInt(level, 10) || 3, 2), 6);
  // Keep the original h4 look when another level is used.
  var headingStyle = HeadingTag !== 'h4' ? {
    fontSize: '1em',
    margin: '1.33em 0'
  } : undefined;

  // Announce the computed date (politely, debounced) so screen reader users hear the result of the offset they typed.
  useSpeakOnChange(offset && offsetPreview ? "".concat(labelOffsetPreview, ": ").concat(offsetPreview) : '', 'polite', 1000);
  return /*#__PURE__*/React.createElement(Fragment, null, offset && /*#__PURE__*/React.createElement("div", {
    className: 'publishpress-future-date-preview' + compactClass
  }, /*#__PURE__*/React.createElement(HeadingTag, {
    style: headingStyle
  }, label), /*#__PURE__*/React.createElement("div", {
    className: "publishpress-future-date-preview-body"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    className: "publishpress-future-date-preview-label"
  }, labelDatePreview, ": "), /*#__PURE__*/React.createElement("span", {
    className: "publishpress-future-date-preview-value"
  }, currentTime)), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    className: "publishpress-future-date-preview-label"
  }, labelOffsetPreview, ": "), /*#__PURE__*/React.createElement("span", {
    className: "publishpress-future-date-preview-value"
  }, offsetPreview)))));
};
/* harmony default export */ const components_DateOffsetPreview = ((/* unused pure expression or super */ null && (DateOffsetPreview_DateOffsetPreview)));
;// ./assets/jsx/components/PostTypeSettingsPanel.jsx
function PostTypeSettingsPanel_slicedToArray(r, e) { return PostTypeSettingsPanel_arrayWithHoles(r) || PostTypeSettingsPanel_iterableToArrayLimit(r, e) || PostTypeSettingsPanel_unsupportedIterableToArray(r, e) || PostTypeSettingsPanel_nonIterableRest(); }
function PostTypeSettingsPanel_nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function PostTypeSettingsPanel_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return PostTypeSettingsPanel_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? PostTypeSettingsPanel_arrayLikeToArray(r, a) : void 0; } }
function PostTypeSettingsPanel_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function PostTypeSettingsPanel_iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function PostTypeSettingsPanel_arrayWithHoles(r) { if (Array.isArray(r)) return r; }
/*
 * Copyright (c) 2025, Ramble Ventures
 */








var PRO_UPGRADE_URL = 'https://publishpress.com/links/future-sidebar';
function ProFeatureLock(_ref) {
  var label = _ref.label;
  return /*#__PURE__*/React.createElement(Tooltip, {
    text: label
  }, /*#__PURE__*/React.createElement("a", {
    className: "pp-pro-feature-lock",
    href: PRO_UPGRADE_URL,
    target: "_blank",
    rel: "noopener noreferrer",
    "aria-label": label
  }, /*#__PURE__*/React.createElement("span", {
    className: "dashicons dashicons-lock pp-pro-loc-icon",
    "aria-hidden": "true"
  })));
}
var PostTypeSettingsPanel_wp = wp,
  PostTypeSettingsPanel_apiFetch = PostTypeSettingsPanel_wp.apiFetch;
var PostTypeSettingsPanel_PanelRow = wp.components.PanelRow;
var PostTypeSettingsPanel_PostTypeSettingsPanel = function PostTypeSettingsPanel(props) {
  var originalExpireTypeList = props.expireTypeList[props.postType];
  var _useState = useState(props.settings.taxonomy),
    _useState2 = PostTypeSettingsPanel_slicedToArray(_useState, 2),
    postTypeTaxonomy = _useState2[0],
    setPostTypeTaxonomy = _useState2[1];
  var _useState3 = useState([]),
    _useState4 = PostTypeSettingsPanel_slicedToArray(_useState3, 2),
    termOptions = _useState4[0],
    setTermOptions = _useState4[1];
  var _useState5 = useState(false),
    _useState6 = PostTypeSettingsPanel_slicedToArray(_useState5, 2),
    termsSelectIsLoading = _useState6[0],
    setTermsSelectIsLoading = _useState6[1];
  var _useState7 = useState([]),
    _useState8 = PostTypeSettingsPanel_slicedToArray(_useState7, 2),
    selectedTerms = _useState8[0],
    setSelectedTerms = _useState8[1];
  var _useState9 = useState(props.settings.howToExpire),
    _useState0 = PostTypeSettingsPanel_slicedToArray(_useState9, 2),
    settingHowToExpire = _useState0[0],
    setSettingHowToExpire = _useState0[1];
  var _useState1 = useState(props.settings.active),
    _useState10 = PostTypeSettingsPanel_slicedToArray(_useState1, 2),
    isActive = _useState10[0],
    setIsActive = _useState10[1];
  var _useState11 = useState(props.settings.defaultExpireOffset),
    _useState12 = PostTypeSettingsPanel_slicedToArray(_useState11, 2),
    expireOffset = _useState12[0],
    setExpireOffset = _useState12[1];
  var _useState13 = useState(props.settings.emailNotification),
    _useState14 = PostTypeSettingsPanel_slicedToArray(_useState13, 2),
    emailNotification = _useState14[0],
    setEmailNotification = _useState14[1];
  var _useState15 = useState(props.settings.autoEnabled),
    _useState16 = PostTypeSettingsPanel_slicedToArray(_useState15, 2),
    isAutoEnabled = _useState16[0],
    setIsAutoEnabled = _useState16[1];
  var _useState17 = useState(true),
    _useState18 = PostTypeSettingsPanel_slicedToArray(_useState17, 2),
    hasValidData = _useState18[0],
    setHasValidData = _useState18[1];
  var _useState19 = useState(''),
    _useState20 = PostTypeSettingsPanel_slicedToArray(_useState19, 2),
    validationError = _useState20[0],
    setValidationError = _useState20[1];
  var _useState21 = useState(''),
    _useState22 = PostTypeSettingsPanel_slicedToArray(_useState21, 2),
    taxonomyLabel = _useState22[0],
    setTaxonomyLabel = _useState22[1];
  var _useState23 = useState(originalExpireTypeList),
    _useState24 = PostTypeSettingsPanel_slicedToArray(_useState23, 2),
    howToExpireList = _useState24[0],
    setHowToExpireList = _useState24[1];
  var _useState25 = useState(props.settings.newStatus),
    _useState26 = PostTypeSettingsPanel_slicedToArray(_useState25, 2),
    newStatus = _useState26[0],
    setNewStatus = _useState26[1];
  var _useState27 = useState(false),
    _useState28 = PostTypeSettingsPanel_slicedToArray(_useState27, 2),
    hasPendingValidation = _useState28[0],
    setHasPendingValidation = _useState28[1];
  var offset = expireOffset ? expireOffset : props.settings.globalDefaultExpireOffset;
  var isPro = props.isPro != "" && props.isPro === "1";
  var HelpText = function HelpText(props) {
    return /*#__PURE__*/React.createElement("p", {
      className: "description"
    }, props.children);
  };
  var FieldRow = function FieldRow(props) {
    var className = 'publishpress-settings-field-row';
    if (props.className) {
      className += ' ' + props.className;
    }
    return /*#__PURE__*/React.createElement("div", {
      className: className
    }, props.children);
  };
  var taxonomyRelatedActions = ['category', 'category-add', 'category-remove', 'category-remove-all'];
  var onChangeTaxonomy = function onChangeTaxonomy(value) {
    setPostTypeTaxonomy(value);
  };
  var onChangeTerms = function onChangeTerms(value) {
    setSelectedTerms(value);
  };
  var onChangeHowToExpire = function onChangeHowToExpire(value) {
    setSettingHowToExpire(value);
  };
  var onChangeActive = function onChangeActive(value) {
    setIsActive(value);
  };
  var onChangeExpireOffset = function onChangeExpireOffset(value) {
    setExpireOffset(value);
  };
  var onChangeEmailNotification = function onChangeEmailNotification(value) {
    setEmailNotification(value);
  };
  var onChangeAutoEnabled = function onChangeAutoEnabled(value) {
    setIsAutoEnabled(value);
  };
  useEffect(function () {
    // Remove items from expireTypeList if related to taxonomies and there is no taxonmoy for the post type
    if (props.taxonomiesList.length === 0) {
      var newExpireTypeList = [];
      newExpireTypeList = howToExpireList.filter(function (item) {
        return taxonomyRelatedActions.indexOf(item.value) === -1;
      });
      setHowToExpireList(newExpireTypeList);
    }
  }, []);
  useEffect(function () {
    if (!postTypeTaxonomy || !props.taxonomiesList) {
      return;
    }
    setTermsSelectIsLoading(true);
    PostTypeSettingsPanel_apiFetch({
      path: addQueryArgs("publishpress-future/v1/terms/".concat(postTypeTaxonomy))
    }).then(function (result) {
      var options = [];
      var settingsTermsOptions = null;
      var option;
      if (result.terms && Array.isArray(result.terms)) {
        result.terms.forEach(function (term) {
          option = {
            value: term.id,
            label: term.name
          };
          options.push(option);
          if (postTypeTaxonomy === props.settings.taxonomy && props.settings.terms.includes(term.id)) {
            if (settingsTermsOptions === null) {
              settingsTermsOptions = [];
            }
            settingsTermsOptions.push(option.label);
          }
        });
      }
      setTermOptions(options);
      setSelectedTerms(settingsTermsOptions);
      setTermsSelectIsLoading(false);
    });
    props.taxonomiesList.forEach(function (taxonomy) {
      if (taxonomy.value === postTypeTaxonomy) {
        setTaxonomyLabel(taxonomy.label);
      }
    });
  }, [postTypeTaxonomy]);
  useEffect(function () {
    if (!taxonomyLabel) {
      return;
    }

    // Update the list of actions replacing the taxonomy name.
    var newExpireTypeList = [];
    originalExpireTypeList.forEach(function (expireType) {
      var label = expireType.label;
      if (taxonomyRelatedActions.indexOf(expireType.value) !== -1) {
        label = label.replace('%s', taxonomyLabel.toLowerCase());
      }
      newExpireTypeList.push({
        value: expireType.value,
        label: label
      });
    });
    setHowToExpireList(newExpireTypeList);
  }, [taxonomyLabel]);
  useEffect(function () {
    if (hasValidData && props.onDataIsValid) {
      props.onDataIsValid(props.postType);
    }
    if (!hasValidData && props.onDataIsInvalid) {
      props.onDataIsInvalid(props.postType);
    }
  }, [hasValidData]);
  useEffect(function () {
    if (hasPendingValidation && props.onValidationStarted) {
      props.onValidationStarted(props.postType);
    }
    if (!hasPendingValidation && props.onValidationFinished) {
      props.onValidationFinished(props.postType);
    }
  }, [hasPendingValidation]);
  var termOptionsLabels = termOptions.map(function (term) {
    return term.label;
  });
  var offsetErrorId = 'pe-offset-error-' + props.postType;
  var hasOffsetError = !hasValidData;
  var settingsRows = [/*#__PURE__*/React.createElement(SettingRow, {
    label: props.text.fieldActive,
    key: 'expirationdate_activemeta-' + props.postType
  }, /*#__PURE__*/React.createElement(CheckboxControl, {
    name: 'expirationdate_activemeta-' + props.postType,
    checked: isActive || false,
    label: props.text.fieldActiveLabel,
    onChange: onChangeActive
  }))];
  if (isActive) {
    settingsRows.push(/*#__PURE__*/React.createElement(SettingRow, {
      label: props.text.fieldAutoEnable,
      key: 'expirationdate_autoenable-' + props.postType
    }, /*#__PURE__*/React.createElement(CheckboxControl, {
      name: 'expirationdate_autoenable-' + props.postType,
      checked: isAutoEnabled || false,
      label: props.text.fieldAutoEnableLabel,
      onChange: onChangeAutoEnabled
    })));
    if (isAutoEnabled) {
      settingsRows.push(/*#__PURE__*/React.createElement(SettingRow, {
        label: props.text.fieldTaxonomy,
        id: 'expirationdate_taxonomy-' + props.postType,
        key: 'expirationdate_taxonomy-' + props.postType
      }, /*#__PURE__*/React.createElement(SelectControl, {
        name: 'expirationdate_taxonomy-' + props.postType,
        options: props.taxonomiesList,
        selected: postTypeTaxonomy,
        noItemFoundMessage: props.text.noItemsfound,
        description: props.text.fieldTaxonomyDescription,
        data: props.postType,
        onChange: onChangeTaxonomy
      })));
      settingsRows.push(/*#__PURE__*/React.createElement(SettingRow, {
        label: props.text.fieldHowToExpire,
        id: 'expirationdate_expiretype-' + props.postType,
        key: 'expirationdate_expiretype-' + props.postType
      }, /*#__PURE__*/React.createElement(SelectControl, {
        name: 'expirationdate_expiretype-' + props.postType,
        className: 'pe-howtoexpire',
        options: howToExpireList,
        description: props.text.fieldHowToExpireDescription,
        selected: settingHowToExpire,
        onChange: onChangeHowToExpire
      }), settingHowToExpire === 'change-status' && /*#__PURE__*/React.createElement(SelectControl, {
        name: 'expirationdate_newstatus-' + props.postType,
        label: __('New status', 'post-expirator'),
        hideLabelFromVision: true,
        options: props.statusesList,
        selected: newStatus,
        onChange: setNewStatus
      }), props.taxonomiesList.length > 0 && ['category', 'category-add', 'category-remove'].indexOf(settingHowToExpire) > -1 && /*#__PURE__*/React.createElement(TokensControl, {
        label: props.text.fieldTerm,
        name: 'expirationdate_terms-' + props.postType,
        options: termOptionsLabels,
        value: selectedTerms,
        isLoading: termsSelectIsLoading,
        onChange: onChangeTerms,
        description: props.text.fieldTermDescription,
        maxSuggestions: 1000,
        expandOnFocus: true,
        autoSelectFirstMatch: true
      })));
      settingsRows.push(/*#__PURE__*/React.createElement(SettingRow, {
        label: props.text.fieldDefaultDateTimeOffset,
        id: 'expired-custom-date-' + props.postType,
        key: 'expired-custom-date-' + props.postType
      }, /*#__PURE__*/React.createElement(TextControl, {
        name: 'expired-custom-date-' + props.postType,
        value: expireOffset,
        loading: hasPendingValidation,
        placeholder: props.settings.globalDefaultExpireOffset,
        description: props.text.fieldDefaultDateTimeOffsetDescription,
        unescapedDescription: true,
        ariaDescribedBy: hasOffsetError ? offsetErrorId : '',
        isInvalid: hasOffsetError,
        onChange: onChangeExpireOffset
      }), /*#__PURE__*/React.createElement(DateOffsetPreview, {
        offset: offset,
        label: props.text.datePreview,
        labelDatePreview: props.text.datePreviewCurrent,
        labelOffsetPreview: props.text.datePreviewComputed,
        setValidationErrorCallback: setValidationError,
        setHasPendingValidationCallback: setHasPendingValidation,
        setHasValidDataCallback: setHasValidData
      })));
      settingsRows.push(/*#__PURE__*/React.createElement(SettingRow, {
        label: props.text.fieldWhoToNotify,
        id: 'expirationdate_emailnotification-' + props.postType,
        key: 'expirationdate_emailnotification-' + props.postType
      }, /*#__PURE__*/React.createElement(TextControl, {
        name: 'expirationdate_emailnotification-' + props.postType,
        className: "large-text",
        value: emailNotification,
        description: props.text.fieldWhoToNotifyDescription,
        onChange: onChangeEmailNotification
      })));
    }

    // Add promotional fields for non-pro users
    if (!isPro) {
      // Custom statuses promotional field
      settingsRows.push(/*#__PURE__*/React.createElement(SettingRow, {
        label: props.text.fieldCustomStatuses,
        key: 'custom-statuses_promo'
      }, /*#__PURE__*/React.createElement(FieldRow, null, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("label", null, /*#__PURE__*/React.createElement("input", {
        type: "checkbox",
        disabled: true
      }), props.text.fieldCustomStatusesLabel, /*#__PURE__*/React.createElement("span", {
        className: "screen-reader-text"
      }, " ", __('(Pro feature)', 'post-expirator'))), /*#__PURE__*/React.createElement(ProFeatureLock, {
        label: props.text.proFeatureTooltip
      }), /*#__PURE__*/React.createElement(HelpText, null, props.text.fieldCustomStatusesDescription)))));

      // Metadata scheduling promotional field
      settingsRows.push(/*#__PURE__*/React.createElement(SettingRow, {
        label: props.text.fieldMetadataScheduling,
        key: 'metadata_mapping_promo'
      }, /*#__PURE__*/React.createElement(FieldRow, null, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("label", null, /*#__PURE__*/React.createElement("input", {
        type: "checkbox",
        disabled: true
      }), props.text.fieldMetadataSchedulingLabel, /*#__PURE__*/React.createElement("span", {
        className: "screen-reader-text"
      }, " ", __('(Pro feature)', 'post-expirator'))), /*#__PURE__*/React.createElement(ProFeatureLock, {
        label: props.text.proFeatureTooltip
      })), /*#__PURE__*/React.createElement(HelpText, null, props.text.fieldMetadataSchedulingDescription))));
    }
  }
  settingsRows = applyFilters('expirationdate_settings_posttype', settingsRows, props, isActive, useState);
  var fieldSetClassNames = props.isVisible ? 'pe-settings-fieldset' : 'pe-settings-fieldset hidden';
  return /*#__PURE__*/React.createElement("div", {
    className: fieldSetClassNames
  }, /*#__PURE__*/React.createElement("h2", null, props.postTypeLabel), /*#__PURE__*/React.createElement(SettingsTable, {
    bodyChildren: settingsRows
  }), !hasValidData && /*#__PURE__*/React.createElement(PostTypeSettingsPanel_PanelRow, null, /*#__PURE__*/React.createElement("div", {
    className: "publishpress-future-notice publishpress-future-notice-error",
    id: offsetErrorId,
    role: "alert"
  }, /*#__PURE__*/React.createElement("strong", null, props.text.error, ":"), " ", validationError, ' ', __('Saving is disabled until this is fixed.', 'post-expirator'))));
};
;// ./assets/jsx/components/PostTypesSettingsPanels.jsx
function PostTypesSettingsPanels_slicedToArray(r, e) { return PostTypesSettingsPanels_arrayWithHoles(r) || PostTypesSettingsPanels_iterableToArrayLimit(r, e) || PostTypesSettingsPanels_unsupportedIterableToArray(r, e) || PostTypesSettingsPanels_nonIterableRest(); }
function PostTypesSettingsPanels_nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function PostTypesSettingsPanels_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return PostTypesSettingsPanels_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? PostTypesSettingsPanels_arrayLikeToArray(r, a) : void 0; } }
function PostTypesSettingsPanels_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function PostTypesSettingsPanels_iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function PostTypesSettingsPanels_arrayWithHoles(r) { if (Array.isArray(r)) return r; }
/*
 * Copyright (c) 2025, Ramble Ventures
 */





var PostTypesSettingsPanels = function PostTypesSettingsPanels(props) {
  var _useState = useState(Object.keys(props.settings)[0]),
    _useState2 = PostTypesSettingsPanels_slicedToArray(_useState, 2),
    currentTab = _useState2[0],
    setCurrentTab = _useState2[1];
  var _useState3 = useState(null),
    _useState4 = PostTypesSettingsPanels_slicedToArray(_useState3, 2),
    selectedPostType = _useState4[0],
    setSelectedPostType = _useState4[1];
  var isPro = props.isPro;
  useEffect(function () {
    // Get post type from URL on component mount
    var urlParams = new URLSearchParams(window.location.search);
    var postTypeParam = urlParams.get('post_type');
    if (postTypeParam && props.settings[postTypeParam]) {
      setSelectedPostType(postTypeParam);
      setCurrentTab(postTypeParam);
    }
  }, []);
  var panels = [];
  for (var _i = 0, _Object$entries = Object.entries(props.settings); _i < _Object$entries.length; _i++) {
    var _Object$entries$_i = PostTypesSettingsPanels_slicedToArray(_Object$entries[_i], 2),
      postType = _Object$entries$_i[0],
      postTypeSettings = _Object$entries$_i[1];
    panels.push(/*#__PURE__*/React.createElement(PostTypeSettingsPanel, {
      legend: postTypeSettings.label,
      text: props.text,
      isPro: isPro,
      postType: postType,
      postTypeLabel: postTypeSettings.label,
      settings: postTypeSettings,
      expireTypeList: props.expireTypeList,
      taxonomiesList: props.taxonomiesList[postType],
      statusesList: props.statusesList[postType],
      key: "".concat(postType, "-panel"),
      onDataIsValid: props.onDataIsValid,
      onDataIsInvalid: props.onDataIsInvalid,
      onValidationStarted: props.onValidationStarted,
      onValidationFinished: props.onValidationFinished,
      isVisible: currentTab === postType
    }));
  }
  var onSelectPostType = function onSelectPostType(postType) {
    setSelectedPostType(postType);
    setCurrentTab(postType);

    // Update URL with the selected post type
    var newUrl = new URL(window.location);
    newUrl.searchParams.set('post_type', postType);
    window.history.pushState({}, '', newUrl);
  };
  var postTypeOptions = Object.keys(props.settings).map(function (postType) {
    return {
      label: props.settings[postType].label,
      value: postType
    };
  });
  return /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("div", {
    className: "pe-post-type-select"
  }, /*#__PURE__*/React.createElement(HStack, {
    style: {
      justifyContent: 'flex-start',
      alignItems: 'stretch',
      background: '#fff',
      padding: '10px',
      border: '1px solid #ccc',
      marginBottom: '10px'
    }
  }, /*#__PURE__*/React.createElement("label", {
    htmlFor: "pe-post-type-selector",
    style: {
      lineHeight: '33px'
    }
  }, __('Select a post type to edit:', 'post-expirator')), /*#__PURE__*/React.createElement(SelectControl, {
    id: "pe-post-type-selector",
    value: selectedPostType,
    options: postTypeOptions,
    onChange: onSelectPostType
  }))), panels);
};
;// ./assets/jsx/components/SettingRow.jsx
function SettingRow_extends() { return SettingRow_extends = Object.assign ? Object.assign.bind() : function (n) { for (var e = 1; e < arguments.length; e++) { var t = arguments[e]; for (var r in t) ({}).hasOwnProperty.call(t, r) && (n[r] = t[r]); } return n; }, SettingRow_extends.apply(null, arguments); }
/*
 * Copyright (c) 2025, Ramble Ventures
 */


/**
 * A settings table row.
 *
 * Pass `id` with the id of the row's control so the row label is
 * programmatically associated with it. When the row holds a group of
 * controls (checkbox list, radio group), pass `labelId` instead and use it as
 * `aria-labelledby` on the group.
 */
var SettingRow_SettingRow = function SettingRow(props) {
  var labelProps = {};
  if (props.id) {
    labelProps.htmlFor = props.id;
  }
  if (props.labelId) {
    labelProps.id = props.labelId;
  }
  return /*#__PURE__*/React.createElement("tr", {
    valign: "top"
  }, /*#__PURE__*/React.createElement("th", {
    scope: "row"
  }, props.id ? /*#__PURE__*/React.createElement("label", labelProps, props.label) : /*#__PURE__*/React.createElement("span", SettingRow_extends({
    className: "pe-setting-row-label"
  }, labelProps), props.label)), /*#__PURE__*/React.createElement("td", null, props.children));
};
;// ./assets/jsx/components/SettingsSection.jsx
/*
 * Copyright (c) 2025, Ramble Ventures
 */

var SettingsSection = function SettingsSection(props) {
  return /*#__PURE__*/React.createElement(Fragment, null, /*#__PURE__*/React.createElement("h2", null, props.title), /*#__PURE__*/React.createElement("p", null, props.description), props.children);
};
;// ./assets/jsx/components/CheckboxControl.jsx
function CheckboxControl_slicedToArray(r, e) { return CheckboxControl_arrayWithHoles(r) || CheckboxControl_iterableToArrayLimit(r, e) || CheckboxControl_unsupportedIterableToArray(r, e) || CheckboxControl_nonIterableRest(); }
function CheckboxControl_nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function CheckboxControl_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return CheckboxControl_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? CheckboxControl_arrayLikeToArray(r, a) : void 0; } }
function CheckboxControl_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function CheckboxControl_iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function CheckboxControl_arrayWithHoles(r) { if (Array.isArray(r)) return r; }
/*
 * Copyright (c) 2025, Ramble Ventures
 */



var CheckboxControl_CheckboxControl = function CheckboxControl(props) {
  var _useState = useState(props.checked || false),
    _useState2 = CheckboxControl_slicedToArray(_useState, 2),
    checked = _useState2[0],
    setChecked = _useState2[1];
  var description;
  if (props.unescapedDescription) {
    // If using this option, the HTML has to be escaped before injected into the JS interface.
    description = /*#__PURE__*/React.createElement("p", {
      className: "description",
      dangerouslySetInnerHTML: {
        __html: stripTags(props.description)
      }
    });
  } else {
    description = /*#__PURE__*/React.createElement("p", {
      className: "description"
    }, props.description);
  }
  var onChange = function onChange(value) {
    setChecked(value);
    if (props.onChange) {
      props.onChange(value);
    }
  };
  return /*#__PURE__*/React.createElement(Fragment, null, /*#__PURE__*/React.createElement(WPCheckboxControl, {
    label: props.label,
    name: props.name,
    id: props.name,
    className: props.className,
    checked: checked || false,
    onChange: onChange
  }), description);
};
;// ./assets/jsx/components/SelectControl.jsx
/*
 * Copyright (c) 2025, Ramble Ventures
 */



var SelectControl_SelectControl = function SelectControl(props) {
  var onChange = function onChange(value) {
    props.onChange(value);
  };
  var descriptionId = props.description ? props.name + '-description' : undefined;
  useControlA11yAttributes(props.name, [descriptionId, props.ariaDescribedBy], props.isInvalid);
  return /*#__PURE__*/React.createElement(Fragment, null, props.options.length === 0 && /*#__PURE__*/React.createElement("div", null, props.noItemFoundMessage), props.options.length > 0 && /*#__PURE__*/React.createElement(WPSelectControl, {
    label: props.label,
    hideLabelFromVision: props.hideLabelFromVision,
    name: props.name,
    id: props.name,
    className: props.className,
    value: props.selected,
    onChange: onChange,
    "data-data": props.data,
    options: props.options
  }), props.children, /*#__PURE__*/React.createElement("p", {
    className: "description",
    id: descriptionId
  }, props.description));
};
;// ./assets/jsx/components/TextControl.jsx
/*
 * Copyright (c) 2025, Ramble Ventures
 */





var TextControl_TextControl = function TextControl(props) {
  var description;
  var descriptionId = props.description ? props.name + '-description' : undefined;
  if (props.unescapedDescription) {
    // If using this option, the HTML has to be escaped before injected into the JS interface.
    description = /*#__PURE__*/React.createElement("p", {
      className: "description",
      id: descriptionId,
      dangerouslySetInnerHTML: {
        __html: stripTags(props.description)
      }
    });
  } else {
    description = /*#__PURE__*/React.createElement("p", {
      className: "description",
      id: descriptionId
    }, props.description);
  }
  useControlA11yAttributes(props.name, [descriptionId, props.ariaDescribedBy], props.isInvalid);
  var onChange = function onChange(value) {
    if (props.onChange) {
      props.onChange(value);
    }
  };
  var className = props.className ? props.className : '';
  if (props.loading) {
    className += ' publishpress-future-loading publishpress-future-loading-input';
  }
  return /*#__PURE__*/React.createElement(Fragment, null, /*#__PURE__*/React.createElement("div", {
    className: className
  }, /*#__PURE__*/React.createElement(WPTextControl, {
    type: "text",
    label: props.label,
    hideLabelFromVision: props.hideLabelFromVision,
    name: props.name,
    id: props.name,
    className: props.className,
    value: props.value,
    placeholder: props.placeholder,
    onChange: onChange
  }), props.loading && /*#__PURE__*/React.createElement(Spinner, null), description));
};
;// ./assets/jsx/components/TokensControl.jsx
function TokensControl_typeof(o) { "@babel/helpers - typeof"; return TokensControl_typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, TokensControl_typeof(o); }
function TokensControl_slicedToArray(r, e) { return TokensControl_arrayWithHoles(r) || TokensControl_iterableToArrayLimit(r, e) || TokensControl_unsupportedIterableToArray(r, e) || TokensControl_nonIterableRest(); }
function TokensControl_nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function TokensControl_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return TokensControl_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? TokensControl_arrayLikeToArray(r, a) : void 0; } }
function TokensControl_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function TokensControl_iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function TokensControl_arrayWithHoles(r) { if (Array.isArray(r)) return r; }
/*
 * Copyright (c) 2025, Ramble Ventures
 */



var TokensControl_TokensControl = function TokensControl(props) {
  var _useState = useState(''),
    _useState2 = TokensControl_slicedToArray(_useState, 2),
    stringValue = _useState2[0],
    setStringValue = _useState2[1];
  useEffect(function () {
    if (props.value) {
      setStringValue(props.value.join(','));
    }
  }, [props.value]);
  var description;
  if (props.description) {
    if (props.unescapedDescription) {
      // If using this option, the HTML has to be escaped before injected into the JS interface.
      description = /*#__PURE__*/React.createElement("p", {
        className: "description",
        dangerouslySetInnerHTML: {
          __html: stripTags(props.description)
        }
      });
    } else {
      description = /*#__PURE__*/React.createElement("p", {
        className: "description"
      }, props.description);
    }
  }
  var onChange = function onChange(value) {
    if (props.onChange) {
      props.onChange(value);
    }
    if (TokensControl_typeof(value) === 'object') {
      setStringValue(value.join(','));
    } else {
      setStringValue('');
    }
  };
  var value = props.value ? props.value : [];
  return /*#__PURE__*/React.createElement(Fragment, null, /*#__PURE__*/React.createElement(FormTokenField, {
    label: props.label,
    value: value,
    suggestions: props.options,
    onChange: onChange,
    maxSuggestions: props.maxSuggestions,
    className: "publishpres-future-token-field",
    __experimentalExpandOnFocus: props.expandOnFocus,
    __experimentalAutoSelectFirstMatch: props.autoSelectFirstMatch
  }), /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: props.name,
    value: stringValue
  }), description);
};
;// ./assets/jsx/components/NonceControl.jsx
/*
 * Copyright (c) 2025, Ramble Ventures
 */

var NonceControl = function NonceControl(props) {
  if (!props.name) {
    props.name = '_wpnonce';
  }
  if (!props.referrer) {
    props.referrer = true;
  }
  return /*#__PURE__*/React.createElement(Fragment, null, /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: props.name,
    id: props.name,
    value: props.nonce
  }), props.referrer && /*#__PURE__*/React.createElement("input", {
    type: "hidden",
    name: "_wp_http_referer",
    value: props.referrer
  }));
};
;// ./assets/jsx/components/Spinner.jsx
/*
 * Copyright (c) 2025, Ramble Ventures
 */

var Spinner_Spinner = function Spinner(props) {
  var label = props.label || __('Loading…', 'post-expirator');
  return /*#__PURE__*/React.createElement("span", {
    className: "publishpress-future-spinner",
    role: "status"
  }, /*#__PURE__*/React.createElement("div", {
    "aria-hidden": "true"
  }), /*#__PURE__*/React.createElement("div", {
    "aria-hidden": "true"
  }), /*#__PURE__*/React.createElement("div", {
    "aria-hidden": "true"
  }), /*#__PURE__*/React.createElement("div", {
    "aria-hidden": "true"
  }), /*#__PURE__*/React.createElement("span", {
    className: "screen-reader-text"
  }, label));
};
;// ./assets/jsx/components/index.jsx






















;// ./assets/jsx/data.jsx
function data_typeof(o) { "@babel/helpers - typeof"; return data_typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, data_typeof(o); }
function data_ownKeys(e, r) { var t = Object.keys(e); if (Object.getOwnPropertySymbols) { var o = Object.getOwnPropertySymbols(e); r && (o = o.filter(function (r) { return Object.getOwnPropertyDescriptor(e, r).enumerable; })), t.push.apply(t, o); } return t; }
function data_objectSpread(e) { for (var r = 1; r < arguments.length; r++) { var t = null != arguments[r] ? arguments[r] : {}; r % 2 ? data_ownKeys(Object(t), !0).forEach(function (r) { data_defineProperty(e, r, t[r]); }) : Object.getOwnPropertyDescriptors ? Object.defineProperties(e, Object.getOwnPropertyDescriptors(t)) : data_ownKeys(Object(t)).forEach(function (r) { Object.defineProperty(e, r, Object.getOwnPropertyDescriptor(t, r)); }); } return e; }
function data_defineProperty(e, r, t) { return (r = data_toPropertyKey(r)) in e ? Object.defineProperty(e, r, { value: t, enumerable: !0, configurable: !0, writable: !0 }) : e[r] = t, e; }
function data_toPropertyKey(t) { var i = data_toPrimitive(t, "string"); return "symbol" == data_typeof(i) ? i : i + ""; }
function data_toPrimitive(t, e) { if ("object" != data_typeof(t) || !t) return t; var r; if ("undefined" != typeof Symbol && void 0 !== (r = t[Symbol.toPrimitive])) { var i = r.call(t, e || "default"); if ("object" != data_typeof(i)) return i; throw new TypeError("@@toPrimitive must return a primitive value."); } return ("string" === e ? String : Number)(t); }



var createStore = function createStore(props) {
  if (props.defaultState.terms && typeof props.defaultState.terms === 'string') {
    props.defaultState.terms = props.defaultState.terms.split(',').map(function (term) {
      return parseInt(term);
    });
  }
  var defaultState = {
    postId: props.defaultState.postId ? props.defaultState.postId : 0,
    action: props.defaultState.action,
    date: props.defaultState.date ? props.defaultState.date : getCurrentTimeAsTimestamp(),
    enabled: props.defaultState.autoEnable,
    terms: props.defaultState.terms ? props.defaultState.terms : [],
    taxonomy: props.defaultState.taxonomy ? props.defaultState.taxonomy : null,
    newStatus: props.defaultState.newStatus ? props.defaultState.newStatus : 'draft',
    termsListByName: null,
    termsListById: null,
    taxonomyName: null,
    isFetchingTerms: false,
    changeAction: 'no-change',
    calendarIsVisible: true,
    hasValidData: true,
    extraData: props.defaultState.extraData ? props.defaultState.extraData : {}
  };
  var store = (0,external_wp_data_namespaceObject.createReduxStore)(props.name, {
    reducer: function reducer() {
      var state = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : defaultState;
      var action = arguments.length > 1 ? arguments[1] : undefined;
      switch (action.type) {
        case 'SET_POST_ID':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            postId: action.postId
          });
        case 'SET_ACTION':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            action: action.action
          });
        case 'SET_NEW_STATUS':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            newStatus: action.newStatus
          });
        case 'SET_DATE':
          // Make sure the date is a number, if it is a string with only numbers
          if (typeof action.date !== 'number' && isNumber(action.date)) {
            action.date = parseInt(action.date);
          }

          // If string, convert to unix time
          if (typeof action.date === 'string') {
            action.date = new Date(action.date).getTime();
          }

          // Make sure the time is always in seconds
          action.date = normalizeUnixTimeToSeconds(action.date);

          // Convert to formated string format, considering it is in the site's timezone
          action.date = formatUnixTimeToTimestamp(action.date);
          return data_objectSpread(data_objectSpread({}, state), {}, {
            date: action.date
          });
        case 'SET_ENABLED':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            enabled: action.enabled
          });
        case 'SET_TERMS':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            terms: action.terms
          });
        case 'SET_TAXONOMY':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            taxonomy: action.taxonomy
          });
        case 'SET_TERMS_LIST_BY_NAME':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            termsListByName: action.termsListByName
          });
        case 'SET_TERMS_LIST_BY_ID':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            termsListById: action.termsListById
          });
        case 'SET_TAXONOMY_NAME':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            taxonomyName: action.taxonomyName
          });
        case 'SET_CHANGE_ACTION':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            changeAction: action.changeAction
          });
        case 'SET_CALENDAR_IS_VISIBLE':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            calendarIsVisible: action.calendarIsVisible
          });
        case 'SET_HAS_VALID_DATA':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            hasValidData: action.hasValidData
          });
        case 'SET_EXTRA_DATA':
          return data_objectSpread(data_objectSpread({}, state), {}, {
            extraData: data_objectSpread({}, action.extraData)
          });
        case 'SET_EXTRA_DATA_BY_NAME':
          var extraData = data_objectSpread(data_objectSpread({}, state.extraData), {}, data_defineProperty({}, action.name, action.value));
          return data_objectSpread(data_objectSpread({}, state), {}, {
            extraData: data_objectSpread({}, extraData)
          });
      }
      return state;
    },
    actions: {
      setPostId: function setPostId(postId) {
        return {
          type: 'SET_POST_ID',
          postId: postId
        };
      },
      setAction: function setAction(action) {
        return {
          type: 'SET_ACTION',
          action: action
        };
      },
      setNewStatus: function setNewStatus(newStatus) {
        return {
          type: 'SET_NEW_STATUS',
          newStatus: newStatus
        };
      },
      setDate: function setDate(date) {
        return {
          type: 'SET_DATE',
          date: date
        };
      },
      setEnabled: function setEnabled(enabled) {
        return {
          type: 'SET_ENABLED',
          enabled: enabled
        };
      },
      setTerms: function setTerms(terms) {
        return {
          type: 'SET_TERMS',
          terms: terms
        };
      },
      setTaxonomy: function setTaxonomy(taxonomy) {
        return {
          type: 'SET_TAXONOMY',
          taxonomy: taxonomy
        };
      },
      setTermsListByName: function setTermsListByName(termsListByName) {
        return {
          type: 'SET_TERMS_LIST_BY_NAME',
          termsListByName: termsListByName
        };
      },
      setTermsListById: function setTermsListById(termsListById) {
        return {
          type: 'SET_TERMS_LIST_BY_ID',
          termsListById: termsListById
        };
      },
      setTaxonomyName: function setTaxonomyName(taxonomyName) {
        return {
          type: 'SET_TAXONOMY_NAME',
          taxonomyName: taxonomyName
        };
      },
      setIsFetchingTerms: function setIsFetchingTerms(isFetchingTerms) {
        return {
          type: 'SET_IS_FETCHING_TERMS',
          isFetchingTerms: isFetchingTerms
        };
      },
      setChangeAction: function setChangeAction(changeAction) {
        return {
          type: 'SET_CHANGE_ACTION',
          changeAction: changeAction
        };
      },
      setCalendarIsVisible: function setCalendarIsVisible(calendarIsVisible) {
        return {
          type: 'SET_CALENDAR_IS_VISIBLE',
          calendarIsVisible: calendarIsVisible
        };
      },
      setHasValidData: function setHasValidData(hasValidData) {
        return {
          type: 'SET_HAS_VALID_DATA',
          hasValidData: hasValidData
        };
      },
      setExtraData: function setExtraData(extraData) {
        return {
          type: 'SET_EXTRA_DATA',
          extraData: extraData
        };
      },
      setExtraDataByName: function setExtraDataByName(name, value) {
        return {
          type: 'SET_EXTRA_DATA_BY_NAME',
          name: name,
          value: value
        };
      }
    },
    selectors: {
      getPostId: function getPostId(state) {
        return state.postId;
      },
      getAction: function getAction(state) {
        return state.action;
      },
      getNewStatus: function getNewStatus(state) {
        return state.newStatus;
      },
      getDate: function getDate(state) {
        return state.date;
      },
      getEnabled: function getEnabled(state) {
        return state.enabled;
      },
      getTerms: function getTerms(state) {
        return state.terms;
      },
      getTaxonomy: function getTaxonomy(state) {
        return state.taxonomy;
      },
      getTermsListByName: function getTermsListByName(state) {
        return state.termsListByName;
      },
      getTermsListById: function getTermsListById(state) {
        return state.termsListById;
      },
      getTaxonomyName: function getTaxonomyName(state) {
        return state.taxonomyName;
      },
      getIsFetchingTerms: function getIsFetchingTerms(state) {
        return state.isFetchingTerms;
      },
      getChangeAction: function getChangeAction(state) {
        return state.changeAction;
      },
      getCalendarIsVisible: function getCalendarIsVisible(state) {
        return state.calendarIsVisible;
      },
      getHasValidData: function getHasValidData(state) {
        return state.hasValidData;
      },
      getExtraData: function getExtraData(state) {
        return state.extraData;
      },
      getExtraDataByName: function getExtraDataByName(state, name) {
        return state.extraData[name] || null;
      }
    }
  });
  (0,external_wp_data_namespaceObject.register)(store);
  return store;
};
;// ./assets/jsx/quick-edit.jsx





var _window = window,
  inlineEditPost = _window.inlineEditPost;
var _window$publishpressF = window.publishpressFutureQuickEditConfig,
  postType = _window$publishpressF.postType,
  isNewPost = _window$publishpressF.isNewPost,
  actionsSelectOptions = _window$publishpressF.actionsSelectOptions,
  is12Hour = _window$publishpressF.is12Hour,
  timeFormat = _window$publishpressF.timeFormat,
  startOfWeek = _window$publishpressF.startOfWeek,
  strings = _window$publishpressF.strings,
  taxonomyName = _window$publishpressF.taxonomyName,
  nonce = _window$publishpressF.nonce,
  statusesSelectOptions = _window$publishpressF.statusesSelectOptions,
  hideCalendarByDefault = _window$publishpressF.hideCalendarByDefault,
  hiddenFields = _window$publishpressF.hiddenFields,
  wpTimezone = _window$publishpressF.wpTimezone;
var storeName = 'publishpress-future/future-action-quick-edit';
var delayToUnmountAfterSaving = 1000;

// We create a copy of the WP inline edit post function
var wpInlineEdit = inlineEditPost.edit;
var wpInlineEditRevert = inlineEditPost.revert;
var getPostIdFromButton = function getPostIdFromButton(id) {
  // If id is a string or a number, return it directly
  if (typeof id === 'string' || typeof id === 'number') {
    return id;
  }

  // Otherwise, assume it's an HTML element and extract the post ID
  var trElement = id.closest('tr');
  var trId = trElement.id;
  var postId = trId.split('-')[1];
  return postId;
};

/**
 * We override the function with our own code so we can detect when
 * the inline edit row is displayed to recreate the React component.
 */
inlineEditPost.edit = function (button, id) {
  // Call the original WP edit function.
  wpInlineEdit.apply(this, arguments);
  var postId = getPostIdFromButton(button);
  var data = getActionSettingsFromColumnData(postId);
  if (!data) {
    return;
  }
  var enabled = data.enabled;
  var action = data.action;
  var date = data.date;
  var taxonomy = data.taxonomy;
  var newStatus = data.newStatus;
  var terms = data.terms;
  if (typeof terms === 'string') {
    terms = terms.split(',');
  }

  // if store exists, update the state. Otherwise, create it.
  if ((0,external_wp_data_namespaceObject.select)(storeName)) {
    (0,external_wp_data_namespaceObject.dispatch)(storeName).setPostId(postId);
    (0,external_wp_data_namespaceObject.dispatch)(storeName).setEnabled(enabled);
    (0,external_wp_data_namespaceObject.dispatch)(storeName).setAction(action);
    (0,external_wp_data_namespaceObject.dispatch)(storeName).setDate(date);
    (0,external_wp_data_namespaceObject.dispatch)(storeName).setTaxonomy(taxonomy);
    (0,external_wp_data_namespaceObject.dispatch)(storeName).setTerms(terms);
    (0,external_wp_data_namespaceObject.dispatch)(storeName).setNewStatus(newStatus);
  } else {
    createStore({
      name: storeName,
      defaultState: {
        postId: postId,
        autoEnable: enabled,
        action: action,
        date: date,
        taxonomy: taxonomy,
        terms: terms,
        newStatus: newStatus
      }
    });
  }
  var container = document.getElementById("publishpress-future-quick-edit");
  if (!container) {
    return;
  }
  var root = (0,external_wp_element_namespaceObject.createRoot)(container);
  var saveButton = document.querySelector('.inline-edit-save .save');
  if (saveButton) {
    saveButton.onclick = function () {
      setTimeout(function () {
        root.unmount();
      }, delayToUnmountAfterSaving);
    };
  }
  var component = /*#__PURE__*/React.createElement(FutureActionPanelQuickEdit, {
    storeName: storeName,
    postType: postType,
    isNewPost: isNewPost,
    actionsSelectOptions: actionsSelectOptions,
    statusesSelectOptions: statusesSelectOptions,
    is12Hour: is12Hour,
    timeFormat: timeFormat,
    startOfWeek: startOfWeek,
    strings: strings,
    taxonomyName: taxonomyName,
    nonce: nonce,
    hideCalendarByDefault: hideCalendarByDefault,
    hiddenFields: hiddenFields,
    wpTimezone: wpTimezone
  });
  root.render(component);
  inlineEditPost.revert = function () {
    root.unmount();

    // Call the original WP revert function.
    wpInlineEditRevert.apply(this, arguments);
  };
};
/******/ })()
;
//# sourceMappingURL=quickEdit.js.map