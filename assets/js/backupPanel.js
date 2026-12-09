/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ 64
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
___CSS_LOADER_EXPORT___.push([module.id, `.pe-settings-tab__import-tabs {
    display: flex;
    flex-direction: column;
    align-items: baseline;
}

.pe-settings-tab__import-tabs .components-tab-panel__tabs {
    width: 100%;
}

.pe-settings-tab__import-tabs .components-tab-panel__tab-content {
    padding-left: 10px;
}

.pe-settings-tab__import-preview-tab {
    width: 100%;
    padding: 10px;
}

.pe-settings-tab__import-preview-tab-content {
    flex: 1;

}

.pe-settings-tab__import-preview-tab-json {
    flex: 1;

}

.pe-settings-tab__import-file-upload-actions {
    width: 100%;
    justify-content: flex-start !important;
    margin-top: 20px;
}

.pe-settings-tab__import-file-upload-info-label {
    font-weight: bold;
}

.components-tab-panel__tab-content {
    width: 100%;
    padding-right: 20px;
    box-sizing: border-box;
}

.pe-settings-tab__import-file-upload-preview {
    background-color: #fff;
    padding: 10px;
    width: 100%;
}
`, "",{"version":3,"sources":["webpack://./assets/jsx/backup-panel/components/tabs-content/style.css"],"names":[],"mappings":"AAAA;IACI,aAAa;IACb,sBAAsB;IACtB,qBAAqB;AACzB;;AAEA;IACI,WAAW;AACf;;AAEA;IACI,kBAAkB;AACtB;;AAEA;IACI,WAAW;IACX,aAAa;AACjB;;AAEA;IACI,OAAO;;AAEX;;AAEA;IACI,OAAO;;AAEX;;AAEA;IACI,WAAW;IACX,sCAAsC;IACtC,gBAAgB;AACpB;;AAEA;IACI,iBAAiB;AACrB;;AAEA;IACI,WAAW;IACX,mBAAmB;IACnB,sBAAsB;AAC1B;;AAEA;IACI,sBAAsB;IACtB,aAAa;IACb,WAAW;AACf","sourcesContent":[".pe-settings-tab__import-tabs {\n    display: flex;\n    flex-direction: column;\n    align-items: baseline;\n}\n\n.pe-settings-tab__import-tabs .components-tab-panel__tabs {\n    width: 100%;\n}\n\n.pe-settings-tab__import-tabs .components-tab-panel__tab-content {\n    padding-left: 10px;\n}\n\n.pe-settings-tab__import-preview-tab {\n    width: 100%;\n    padding: 10px;\n}\n\n.pe-settings-tab__import-preview-tab-content {\n    flex: 1;\n\n}\n\n.pe-settings-tab__import-preview-tab-json {\n    flex: 1;\n\n}\n\n.pe-settings-tab__import-file-upload-actions {\n    width: 100%;\n    justify-content: flex-start !important;\n    margin-top: 20px;\n}\n\n.pe-settings-tab__import-file-upload-info-label {\n    font-weight: bold;\n}\n\n.components-tab-panel__tab-content {\n    width: 100%;\n    padding-right: 20px;\n    box-sizing: border-box;\n}\n\n.pe-settings-tab__import-file-upload-preview {\n    background-color: #fff;\n    padding: 10px;\n    width: 100%;\n}\n"],"sourceRoot":""}]);
// Exports
/* harmony default export */ const __WEBPACK_DEFAULT_EXPORT__ = (___CSS_LOADER_EXPORT___);


/***/ },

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

/***/ 1594
(module) {

module.exports = React;

/***/ },

/***/ 4337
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
___CSS_LOADER_EXPORT___.push([module.id, `.pe-settings-tab__export {
    margin-bottom: 20px;
}

.pe-settings-tab__export ul {
    margin-top: 10px;
    border: 1px solid #e0e0e0e5;
    padding: 10px;
    background-color: #fff;
}

.pe-settings-tab__export span {
    display: inline-block;
}

.pe-settings-tab__backup-status {
    margin-left: 5px;
}

.pe-settings-tab__backup-actions button {
    margin-left: 5px !important;
}

.pe-settings-tab__backup-container {
    margin-left: 30px;
}

.pe-settings-tab__export-cancel-button {
    margin-left: 10px !important;
}

.components-snackbar-list {
    position: fixed !important;
    bottom: 20px;
    left: 182px;
    transform: none;
    z-index: 100000;
}

.components-snackbar {
    margin-bottom: 10px;
}

.wp-admin.folded .components-snackbar-list {
    left: 58px;
}

.pe-settings-tab__import-file-upload {
    margin-bottom: 20px;
}

.pe-settings-tab__import-file-upload-info {
    margin-top: 10px;
    font-size: 14px;
}

.pe-dropzone {
    border: 3px dashed #ccc;
    padding: 20px;
    text-align: center;
}

.pe-dropzone--active {
    border-color: #0073aa;
}

.pe-dropzone p {
    margin: 0;
}

.components-form-file-upload {
    margin-top: 10px;
}
`, "",{"version":3,"sources":["webpack://./assets/jsx/backup-panel/css/general.css"],"names":[],"mappings":"AAAA;IACI,mBAAmB;AACvB;;AAEA;IACI,gBAAgB;IAChB,2BAA2B;IAC3B,aAAa;IACb,sBAAsB;AAC1B;;AAEA;IACI,qBAAqB;AACzB;;AAEA;IACI,gBAAgB;AACpB;;AAEA;IACI,2BAA2B;AAC/B;;AAEA;IACI,iBAAiB;AACrB;;AAEA;IACI,4BAA4B;AAChC;;AAEA;IACI,0BAA0B;IAC1B,YAAY;IACZ,WAAW;IACX,eAAe;IACf,eAAe;AACnB;;AAEA;IACI,mBAAmB;AACvB;;AAEA;IACI,UAAU;AACd;;AAEA;IACI,mBAAmB;AACvB;;AAEA;IACI,gBAAgB;IAChB,eAAe;AACnB;;AAEA;IACI,uBAAuB;IACvB,aAAa;IACb,kBAAkB;AACtB;;AAEA;IACI,qBAAqB;AACzB;;AAEA;IACI,SAAS;AACb;;AAEA;IACI,gBAAgB;AACpB","sourcesContent":[".pe-settings-tab__export {\n    margin-bottom: 20px;\n}\n\n.pe-settings-tab__export ul {\n    margin-top: 10px;\n    border: 1px solid #e0e0e0e5;\n    padding: 10px;\n    background-color: #fff;\n}\n\n.pe-settings-tab__export span {\n    display: inline-block;\n}\n\n.pe-settings-tab__backup-status {\n    margin-left: 5px;\n}\n\n.pe-settings-tab__backup-actions button {\n    margin-left: 5px !important;\n}\n\n.pe-settings-tab__backup-container {\n    margin-left: 30px;\n}\n\n.pe-settings-tab__export-cancel-button {\n    margin-left: 10px !important;\n}\n\n.components-snackbar-list {\n    position: fixed !important;\n    bottom: 20px;\n    left: 182px;\n    transform: none;\n    z-index: 100000;\n}\n\n.components-snackbar {\n    margin-bottom: 10px;\n}\n\n.wp-admin.folded .components-snackbar-list {\n    left: 58px;\n}\n\n.pe-settings-tab__import-file-upload {\n    margin-bottom: 20px;\n}\n\n.pe-settings-tab__import-file-upload-info {\n    margin-top: 10px;\n    font-size: 14px;\n}\n\n.pe-dropzone {\n    border: 3px dashed #ccc;\n    padding: 20px;\n    text-align: center;\n}\n\n.pe-dropzone--active {\n    border-color: #0073aa;\n}\n\n.pe-dropzone p {\n    margin: 0;\n}\n\n.components-form-file-upload {\n    margin-top: 10px;\n}\n"],"sourceRoot":""}]);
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
/******/ 		__webpack_modules__[moduleId].call(module.exports, module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/******/ 	// expose the modules object (__webpack_modules__)
/******/ 	__webpack_require__.m = __webpack_modules__;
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
/******/ 	/* webpack/runtime/create fake namespace object */
/******/ 	(() => {
/******/ 		var getProto = Object.getPrototypeOf ? (obj) => (Object.getPrototypeOf(obj)) : (obj) => (obj.__proto__);
/******/ 		var leafPrototypes;
/******/ 		// create a fake namespace object
/******/ 		// mode & 1: value is a module id, require it
/******/ 		// mode & 2: merge all properties of value into the ns
/******/ 		// mode & 4: return value when already ns object
/******/ 		// mode & 16: return value when it's Promise-like
/******/ 		// mode & 8|1: behave like require
/******/ 		__webpack_require__.t = function(value, mode) {
/******/ 			if(mode & 1) value = this(value);
/******/ 			if(mode & 8) return value;
/******/ 			if(typeof value === 'object' && value) {
/******/ 				if((mode & 4) && value.__esModule) return value;
/******/ 				if((mode & 16) && typeof value.then === 'function') return value;
/******/ 			}
/******/ 			var ns = Object.create(null);
/******/ 			__webpack_require__.r(ns);
/******/ 			var def = {};
/******/ 			leafPrototypes = leafPrototypes || [null, getProto({}), getProto([]), getProto(getProto)];
/******/ 			for(var current = mode & 2 && value; (typeof current == 'object' || typeof current == 'function') && !~leafPrototypes.indexOf(current); current = getProto(current)) {
/******/ 				Object.getOwnPropertyNames(current).forEach((key) => (def[key] = () => (value[key])));
/******/ 			}
/******/ 			def['default'] = () => (value);
/******/ 			__webpack_require__.d(ns, def);
/******/ 			return ns;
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
/******/ 	/* webpack/runtime/ensure chunk */
/******/ 	(() => {
/******/ 		__webpack_require__.f = {};
/******/ 		// This file contains only the entry chunk.
/******/ 		// The chunk loading function for additional chunks
/******/ 		__webpack_require__.e = (chunkId) => {
/******/ 			return Promise.all(Object.keys(__webpack_require__.f).reduce((promises, key) => {
/******/ 				__webpack_require__.f[key](chunkId, promises);
/******/ 				return promises;
/******/ 			}, []));
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/get javascript chunk filename */
/******/ 	(() => {
/******/ 		// This function allow to reference async chunks
/******/ 		__webpack_require__.u = (chunkId) => {
/******/ 			// return url for filenames based on template
/******/ 			return "" + chunkId + ".js";
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/global */
/******/ 	(() => {
/******/ 		__webpack_require__.g = (function() {
/******/ 			if (typeof globalThis === 'object') return globalThis;
/******/ 			try {
/******/ 				return this || new Function('return this')();
/******/ 			} catch (e) {
/******/ 				if (typeof window === 'object') return window;
/******/ 			}
/******/ 		})();
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	(() => {
/******/ 		__webpack_require__.o = (obj, prop) => (Object.prototype.hasOwnProperty.call(obj, prop))
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/load script */
/******/ 	(() => {
/******/ 		var inProgress = {};
/******/ 		var dataWebpackPrefix = "post-expirator:";
/******/ 		// loadScript function to load a script via script tag
/******/ 		__webpack_require__.l = (url, done, key, chunkId) => {
/******/ 			if(inProgress[url]) { inProgress[url].push(done); return; }
/******/ 			var script, needAttach;
/******/ 			if(key !== undefined) {
/******/ 				var scripts = document.getElementsByTagName("script");
/******/ 				for(var i = 0; i < scripts.length; i++) {
/******/ 					var s = scripts[i];
/******/ 					if(s.getAttribute("src") == url || s.getAttribute("data-webpack") == dataWebpackPrefix + key) { script = s; break; }
/******/ 				}
/******/ 			}
/******/ 			if(!script) {
/******/ 				needAttach = true;
/******/ 				script = document.createElement('script');
/******/ 		
/******/ 				script.charset = 'utf-8';
/******/ 				if (__webpack_require__.nc) {
/******/ 					script.setAttribute("nonce", __webpack_require__.nc);
/******/ 				}
/******/ 				script.setAttribute("data-webpack", dataWebpackPrefix + key);
/******/ 		
/******/ 				script.src = url;
/******/ 			}
/******/ 			inProgress[url] = [done];
/******/ 			var onScriptComplete = (prev, event) => {
/******/ 				// avoid mem leaks in IE.
/******/ 				script.onerror = script.onload = null;
/******/ 				clearTimeout(timeout);
/******/ 				var doneFns = inProgress[url];
/******/ 				delete inProgress[url];
/******/ 				script.parentNode && script.parentNode.removeChild(script);
/******/ 				doneFns && doneFns.forEach((fn) => (fn(event)));
/******/ 				if(prev) return prev(event);
/******/ 			}
/******/ 			var timeout = setTimeout(onScriptComplete.bind(null, undefined, { type: 'timeout', target: script }), 120000);
/******/ 			script.onerror = onScriptComplete.bind(null, script.onerror);
/******/ 			script.onload = onScriptComplete.bind(null, script.onload);
/******/ 			needAttach && document.head.appendChild(script);
/******/ 		};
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
/******/ 	/* webpack/runtime/publicPath */
/******/ 	(() => {
/******/ 		var scriptUrl;
/******/ 		if (__webpack_require__.g.importScripts) scriptUrl = __webpack_require__.g.location + "";
/******/ 		var document = __webpack_require__.g.document;
/******/ 		if (!scriptUrl && document) {
/******/ 			if (document.currentScript && document.currentScript.tagName.toUpperCase() === 'SCRIPT')
/******/ 				scriptUrl = document.currentScript.src;
/******/ 			if (!scriptUrl) {
/******/ 				var scripts = document.getElementsByTagName("script");
/******/ 				if(scripts.length) {
/******/ 					var i = scripts.length - 1;
/******/ 					while (i > -1 && (!scriptUrl || !/^http(s?):/.test(scriptUrl))) scriptUrl = scripts[i--].src;
/******/ 				}
/******/ 			}
/******/ 		}
/******/ 		// When supporting browsers where an automatic publicPath is not supported you must specify an output.publicPath manually via configuration
/******/ 		// or pass an empty string ("") and set the __webpack_public_path__ variable from your code to use your own logic.
/******/ 		if (!scriptUrl) throw new Error("Automatic publicPath is not supported in this browser");
/******/ 		scriptUrl = scriptUrl.replace(/^blob:/, "").replace(/#.*$/, "").replace(/\?.*$/, "").replace(/\/[^\/]+$/, "/");
/******/ 		__webpack_require__.p = scriptUrl;
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/jsonp chunk loading */
/******/ 	(() => {
/******/ 		// no baseURI
/******/ 		
/******/ 		// object to store loaded and loading chunks
/******/ 		// undefined = chunk not loaded, null = chunk preloaded/prefetched
/******/ 		// [resolve, reject, Promise] = chunk loading, 0 = chunk loaded
/******/ 		var installedChunks = {
/******/ 			613: 0
/******/ 		};
/******/ 		
/******/ 		__webpack_require__.f.j = (chunkId, promises) => {
/******/ 				// JSONP chunk loading for javascript
/******/ 				var installedChunkData = __webpack_require__.o(installedChunks, chunkId) ? installedChunks[chunkId] : undefined;
/******/ 				if(installedChunkData !== 0) { // 0 means "already installed".
/******/ 		
/******/ 					// a Promise means "currently loading".
/******/ 					if(installedChunkData) {
/******/ 						promises.push(installedChunkData[2]);
/******/ 					} else {
/******/ 						if(true) { // all chunks have JS
/******/ 							// setup Promise in chunk cache
/******/ 							var promise = new Promise((resolve, reject) => (installedChunkData = installedChunks[chunkId] = [resolve, reject]));
/******/ 							promises.push(installedChunkData[2] = promise);
/******/ 		
/******/ 							// start chunk loading
/******/ 							var url = __webpack_require__.p + __webpack_require__.u(chunkId);
/******/ 							// create error before stack unwound to get useful stacktrace later
/******/ 							var error = new Error();
/******/ 							var loadingEnded = (event) => {
/******/ 								if(__webpack_require__.o(installedChunks, chunkId)) {
/******/ 									installedChunkData = installedChunks[chunkId];
/******/ 									if(installedChunkData !== 0) installedChunks[chunkId] = undefined;
/******/ 									if(installedChunkData) {
/******/ 										var errorType = event && (event.type === 'load' ? 'missing' : event.type);
/******/ 										var realSrc = event && event.target && event.target.src;
/******/ 										error.message = 'Loading chunk ' + chunkId + ' failed.\n(' + errorType + ': ' + realSrc + ')';
/******/ 										error.name = 'ChunkLoadError';
/******/ 										error.type = errorType;
/******/ 										error.request = realSrc;
/******/ 										installedChunkData[1](error);
/******/ 									}
/******/ 								}
/******/ 							};
/******/ 							__webpack_require__.l(url, loadingEnded, "chunk-" + chunkId, chunkId);
/******/ 						}
/******/ 					}
/******/ 				}
/******/ 		};
/******/ 		
/******/ 		// no prefetching
/******/ 		
/******/ 		// no preloaded
/******/ 		
/******/ 		// no HMR
/******/ 		
/******/ 		// no HMR manifest
/******/ 		
/******/ 		// no on chunks loaded
/******/ 		
/******/ 		// install a JSONP callback for chunk loading
/******/ 		var webpackJsonpCallback = (parentChunkLoadingFunction, data) => {
/******/ 			var [chunkIds, moreModules, runtime] = data;
/******/ 			// add "moreModules" to the modules object,
/******/ 			// then flag all "chunkIds" as loaded and fire callback
/******/ 			var moduleId, chunkId, i = 0;
/******/ 			if(chunkIds.some((id) => (installedChunks[id] !== 0))) {
/******/ 				for(moduleId in moreModules) {
/******/ 					if(__webpack_require__.o(moreModules, moduleId)) {
/******/ 						__webpack_require__.m[moduleId] = moreModules[moduleId];
/******/ 					}
/******/ 				}
/******/ 				if(runtime) var result = runtime(__webpack_require__);
/******/ 			}
/******/ 			if(parentChunkLoadingFunction) parentChunkLoadingFunction(data);
/******/ 			for(;i < chunkIds.length; i++) {
/******/ 				chunkId = chunkIds[i];
/******/ 				if(__webpack_require__.o(installedChunks, chunkId) && installedChunks[chunkId]) {
/******/ 					installedChunks[chunkId][0]();
/******/ 				}
/******/ 				installedChunks[chunkId] = 0;
/******/ 			}
/******/ 		
/******/ 		}
/******/ 		
/******/ 		var chunkLoadingGlobal = self["webpackChunkpost_expirator"] = self["webpackChunkpost_expirator"] || [];
/******/ 		chunkLoadingGlobal.forEach(webpackJsonpCallback.bind(null, 0));
/******/ 		chunkLoadingGlobal.push = webpackJsonpCallback.bind(null, chunkLoadingGlobal.push.bind(chunkLoadingGlobal));
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/nonce */
/******/ 	(() => {
/******/ 		__webpack_require__.nc = undefined;
/******/ 	})();
/******/ 	
/************************************************************************/
var __webpack_exports__ = {};

;// external "wp.element"
const external_wp_element_namespaceObject = wp.element;
;// external "wp.i18n"
const external_wp_i18n_namespaceObject = wp.i18n;
;// external "wp.components"
const external_wp_components_namespaceObject = wp.components;
;// ./assets/jsx/backup-panel/components/settings-tab/index.jsx
var SettingsTab = function SettingsTab(_ref) {
  var title = _ref.title,
    description = _ref.description,
    children = _ref.children;
  return /*#__PURE__*/React.createElement("div", {
    className: "pe-settings-tab"
  }, /*#__PURE__*/React.createElement("h2", null, title), /*#__PURE__*/React.createElement("p", null, description), children);
};
/* harmony default export */ const settings_tab = ((/* unused pure expression or super */ null && (SettingsTab)));
;// ./assets/jsx/backup-panel/components/file-dropzone/index.jsx


var FileDropzone = function FileDropzone(_ref) {
  var isDragging = _ref.isDragging,
    onDrop = _ref.onDrop,
    onDragOver = _ref.onDragOver,
    onDragEnter = _ref.onDragEnter,
    onDragLeave = _ref.onDragLeave,
    onFileSelect = _ref.onFileSelect,
    file = _ref.file,
    formatFileSize = _ref.formatFileSize,
    describedBy = _ref.describedBy;
  return /*#__PURE__*/React.createElement("div", {
    className: "pe-dropzone ".concat(isDragging ? 'pe-dropzone--active' : ''),
    onDrop: onDrop,
    onDragOver: onDragOver,
    onDragEnter: onDragEnter,
    onDragLeave: onDragLeave
  }, /*#__PURE__*/React.createElement("p", null, (0,external_wp_i18n_namespaceObject.__)('Drop a .json file here', 'post-expirator')), /*#__PURE__*/React.createElement("p", null, (0,external_wp_i18n_namespaceObject.__)('or', 'post-expirator')), /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.FormFileUpload, {
    accept: ".json,application/json,text/json,text/plain",
    onChange: onFileSelect,
    className: "is-primary",
    "aria-describedby": describedBy
  }, (0,external_wp_i18n_namespaceObject.__)('Select a .json file', 'post-expirator')), file && /*#__PURE__*/React.createElement("div", {
    className: "pe-settings-tab__import-file-upload-info"
  }, /*#__PURE__*/React.createElement("p", null, (0,external_wp_i18n_namespaceObject.__)('Selected file', 'post-expirator'), ": ", file.name), /*#__PURE__*/React.createElement("p", null, (0,external_wp_i18n_namespaceObject.__)('File size', 'post-expirator'), ": ", formatFileSize(file.size))));
};
;// ./assets/jsx/backup-panel/utils/file.jsx
var formatFileSize = function formatFileSize(bytes) {
  if (bytes === 0) return '0 Bytes';
  var k = 1024;
  var sizes = ['Bytes', 'KB', 'MB', 'GB'];
  var i = Math.floor(Math.log(bytes) / Math.log(k));
  return "".concat(parseFloat((bytes / Math.pow(k, i)).toFixed(2)), " ").concat(sizes[i]);
};
var readJsonFile = function readJsonFile(file) {
  return new Promise(function (resolve, reject) {
    var reader = new FileReader();
    reader.onload = function (e) {
      try {
        var content = JSON.parse(e.target.result);
        resolve(content);
      } catch (error) {
        reject(new Error('Invalid JSON file content.'));
      }
    };
    reader.onerror = function () {
      reject(new Error('Error reading file.'));
    };
    reader.readAsText(file);
  });
};
;// ./assets/jsx/backup-panel/components/selectable-list/index.jsx
function _toConsumableArray(r) { return _arrayWithoutHoles(r) || _iterableToArray(r) || _unsupportedIterableToArray(r) || _nonIterableSpread(); }
function _nonIterableSpread() { throw new TypeError("Invalid attempt to spread non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function _unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return _arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? _arrayLikeToArray(r, a) : void 0; } }
function _iterableToArray(r) { if ("undefined" != typeof Symbol && null != r[Symbol.iterator] || null != r["@@iterator"]) return Array.from(r); }
function _arrayWithoutHoles(r) { if (Array.isArray(r)) return _arrayLikeToArray(r); }
function _arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }



var SelectableList = function SelectableList(_ref) {
  var items = _ref.items,
    selectedItems = _ref.selectedItems,
    onSelect = _ref.onSelect;
  var handleSelectAll = function handleSelectAll() {
    onSelect(items.map(function (item) {
      return item.id;
    }));
  };
  var handleUnselectAll = function handleUnselectAll() {
    onSelect([]);
  };
  (0,external_wp_element_namespaceObject.useEffect)(function () {
    handleSelectAll();
  }, []);
  return /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    className: "pe-settings-tab__backup-actions"
  }, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Button, {
    isLink: true,
    onClick: handleSelectAll
  }, (0,external_wp_i18n_namespaceObject.__)('Select all', 'post-expirator')), " |", /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Button, {
    isLink: true,
    onClick: handleUnselectAll
  }, (0,external_wp_i18n_namespaceObject.__)('Unselect all', 'post-expirator')))), /*#__PURE__*/React.createElement("ul", null, items.map(function (item) {
    return /*#__PURE__*/React.createElement("li", {
      key: item.id
    }, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.CheckboxControl, {
      label: /*#__PURE__*/React.createElement(React.Fragment, null, item.title, item.status && /*#__PURE__*/React.createElement("span", {
        className: "pe-settings-tab__backup-status"
      }, "[", item.status, "]")),
      checked: selectedItems.includes(item.id),
      onChange: function onChange(value) {
        if (value) {
          onSelect([].concat(_toConsumableArray(selectedItems), [item.id]));
        } else {
          onSelect(selectedItems.filter(function (id) {
            return id !== item.id;
          }));
        }
      }
    }));
  })));
};
/* harmony default export */ const selectable_list = ((/* unused pure expression or super */ null && (SelectableList)));
;// ./assets/jsx/backup-panel/components/tabs-content/components/settings-list.jsx



var SettingsList = function SettingsList(_ref) {
  var items = _ref.items,
    label = _ref.label,
    isLoading = _ref.isLoading,
    onCheckboxChange = _ref.onCheckboxChange,
    checked = _ref.checked,
    selectedItems = _ref.selectedItems,
    onSelectItems = _ref.onSelectItems,
    className = _ref.className;
  return /*#__PURE__*/React.createElement("div", {
    className: className
  }, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.CheckboxControl, {
    label: label,
    checked: checked && items.length > 0,
    onChange: onCheckboxChange,
    disabled: items.length === 0
  }), items.length === 0 && !isLoading && /*#__PURE__*/React.createElement("p", {
    className: "pe-settings-tab__export-no-items"
  }, (0,external_wp_i18n_namespaceObject.__)('No items found.', 'post-expirator')), isLoading && /*#__PURE__*/React.createElement("p", {
    className: "pe-settings-tab__export-loading"
  }, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Spinner, null), (0,external_wp_i18n_namespaceObject.__)('Loading items, please wait...', 'post-expirator')), checked && items.length > 0 && /*#__PURE__*/React.createElement("div", {
    className: "pe-settings-tab__backup-container"
  }, /*#__PURE__*/React.createElement(SelectableList, {
    items: items,
    selectedItems: selectedItems,
    onSelect: onSelectItems
  })));
};
/* harmony default export */ const settings_list = ((/* unused pure expression or super */ null && (SettingsList)));
;// ./assets/jsx/backup-panel/components/tabs-content/components/tabs/tab-import.jsx
function _slicedToArray(r, e) { return _arrayWithHoles(r) || _iterableToArrayLimit(r, e) || tab_import_unsupportedIterableToArray(r, e) || _nonIterableRest(); }
function _nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function tab_import_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return tab_import_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? tab_import_arrayLikeToArray(r, a) : void 0; } }
function tab_import_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function _iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function _arrayWithHoles(r) { if (Array.isArray(r)) return r; }




var TabImport = function TabImport(_ref) {
  var isImporting = _ref.isImporting,
    handleImport = _ref.handleImport,
    onCancel = _ref.onCancel,
    fileContent = _ref.fileContent,
    onSelectWorkflows = _ref.onSelectWorkflows,
    onSelectSettings = _ref.onSelectSettings,
    settingsOptions = _ref.settingsOptions;
  var _useState = (0,external_wp_element_namespaceObject.useState)([]),
    _useState2 = _slicedToArray(_useState, 2),
    selectedWorkflows = _useState2[0],
    setSelectedWorkflows = _useState2[1];
  var _useState3 = (0,external_wp_element_namespaceObject.useState)([]),
    _useState4 = _slicedToArray(_useState3, 2),
    selectedSettings = _useState4[0],
    setSelectedSettings = _useState4[1];
  var _useState5 = (0,external_wp_element_namespaceObject.useState)([]),
    _useState6 = _slicedToArray(_useState5, 2),
    workflows = _useState6[0],
    setWorkflows = _useState6[1];
  var _useState7 = (0,external_wp_element_namespaceObject.useState)([]),
    _useState8 = _slicedToArray(_useState7, 2),
    settings = _useState8[0],
    setSettings = _useState8[1];
  var _useState9 = (0,external_wp_element_namespaceObject.useState)(true),
    _useState0 = _slicedToArray(_useState9, 2),
    importActionWorkflows = _useState0[0],
    setImportActionWorkflows = _useState0[1];
  var _useState1 = (0,external_wp_element_namespaceObject.useState)(true),
    _useState10 = _slicedToArray(_useState1, 2),
    importActionSettings = _useState10[0],
    setImportActionSettings = _useState10[1];
  (0,external_wp_element_namespaceObject.useEffect)(function () {
    if (!fileContent) {
      return;
    }
    if (fileContent.workflows && fileContent.workflows.length > 0) {
      setWorkflows(fileContent.workflows);
    }
    if (fileContent.settings && Object.keys(fileContent.settings).length > 0) {
      var filteredSettings = [];
      Object.keys(fileContent.settings).forEach(function (setting) {
        var settingData = settingsOptions.find(function (option) {
          return option.id === setting;
        });
        if (settingData) {
          filteredSettings.push(settingData);
        }
      });
      setSettings(filteredSettings);
    }
  }, [fileContent]);
  (0,external_wp_element_namespaceObject.useEffect)(function () {
    if (!importActionWorkflows) {
      setSelectedWorkflows([]);
    }
    if (!importActionSettings) {
      setSelectedSettings([]);
    }
  }, [importActionWorkflows, importActionSettings]);
  return /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement("p", null, (0,external_wp_i18n_namespaceObject.__)('Select the content you want to import.', 'post-expirator')), /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.__experimentalVStack, {
    className: "pe-settings-tab__export"
  }, workflows.length > 0 && /*#__PURE__*/React.createElement(SettingsList, {
    items: workflows,
    label: (0,external_wp_i18n_namespaceObject.__)('Action Workflows', 'post-expirator'),
    checked: importActionWorkflows,
    onCheckboxChange: function onCheckboxChange(value) {
      return setImportActionWorkflows(value);
    },
    selectedItems: selectedWorkflows,
    onSelectItems: function onSelectItems(items) {
      setSelectedWorkflows(items);
      onSelectWorkflows(items);
    },
    className: "pe-settings-tab__export-workflows"
  }), settings.length > 0 && /*#__PURE__*/React.createElement(SettingsList, {
    items: settings,
    label: (0,external_wp_i18n_namespaceObject.__)('Action Settings', 'post-expirator'),
    checked: importActionSettings,
    onCheckboxChange: function onCheckboxChange(value) {
      return setImportActionSettings(value);
    },
    selectedItems: selectedSettings,
    onSelectItems: function onSelectItems(items) {
      setSelectedSettings(items);
      onSelectSettings(items);
    },
    className: "pe-settings-tab__export-settings"
  }), workflows.length === 0 && settings.length === 0 && /*#__PURE__*/React.createElement("p", null, (0,external_wp_i18n_namespaceObject.__)('No workflows or settings found in the file.', 'post-expirator'))), /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.__experimentalHStack, {
    className: "pe-settings-tab__import-file-upload-actions"
  }, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Button, {
    isPrimary: true,
    isBusy: isImporting,
    onClick: handleImport,
    disabled: selectedWorkflows.length === 0 && selectedSettings.length === 0
  }, (0,external_wp_i18n_namespaceObject.__)('Import', 'post-expirator')), /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Button, {
    variant: "secondary",
    onClick: onCancel
  }, (0,external_wp_i18n_namespaceObject.__)('Cancel and select a different file', 'post-expirator'))));
};
/* harmony default export */ const tab_import = ((/* unused pure expression or super */ null && (TabImport)));
;// ./assets/jsx/backup-panel/components/json-preview.jsx
function _extends() { return _extends = Object.assign ? Object.assign.bind() : function (n) { for (var e = 1; e < arguments.length; e++) { var t = arguments[e]; for (var r in t) ({}).hasOwnProperty.call(t, r) && (n[r] = t[r]); } return n; }, _extends.apply(null, arguments); }


var ReactJson = (0,external_wp_element_namespaceObject.lazy)(function () {
  return __webpack_require__.e(/* import() */ 360).then(__webpack_require__.t.bind(__webpack_require__, 1360, 23));
});
var JsonPreview = function JsonPreview(_ref) {
  var content = _ref.content;
  var reactJSONParams = {
    collapsed: 1,
    collapseStringsAfterLength: 50,
    displayDataTypes: false,
    displayObjectSize: false,
    enableClipboard: false
  };
  var lazyLoadLoading = /*#__PURE__*/React.createElement("div", null, (0,external_wp_i18n_namespaceObject.__)('Loading...', 'post-expirator'));
  var formattedJson = '';
  try {
    formattedJson = JSON.stringify(content, null, 2);
  } catch (error) {
    formattedJson = String(content);
  }

  // The tree viewer's expand/collapse toggles can't be reached by keyboard,
  // so the full formatted JSON is also available in a native <details>.
  return /*#__PURE__*/React.createElement("div", {
    className: "pe-settings-tab__import-file-upload-preview"
  }, /*#__PURE__*/React.createElement(external_wp_element_namespaceObject.Suspense, {
    fallback: lazyLoadLoading
  }, /*#__PURE__*/React.createElement(ReactJson, _extends({
    src: content
  }, reactJSONParams))), /*#__PURE__*/React.createElement("details", {
    className: "pe-settings-tab__import-file-upload-preview-text",
    style: {
      marginTop: '12px'
    }
  }, /*#__PURE__*/React.createElement("summary", null, (0,external_wp_i18n_namespaceObject.__)('Show the full data as text', 'post-expirator')), /*#__PURE__*/React.createElement("pre", {
    tabIndex: 0,
    role: "region",
    "aria-label": (0,external_wp_i18n_namespaceObject.__)('Full data as JSON', 'post-expirator'),
    style: {
      maxHeight: '400px',
      overflow: 'auto',
      whiteSpace: 'pre',
      margin: '8px 0 0'
    }
  }, formattedJson)));
};
;// ./assets/jsx/backup-panel/components/tabs-content/components/tabs/tab-preview.jsx



var TabPreview = function TabPreview(_ref) {
  var content = _ref.content,
    onCancel = _ref.onCancel;
  return /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement(JsonPreview, {
    content: content
  }), /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.__experimentalHStack, {
    className: "pe-settings-tab__import-file-upload-actions"
  }, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Button, {
    variant: "secondary",
    onClick: onCancel
  }, (0,external_wp_i18n_namespaceObject.__)('Cancel and select a different file', 'post-expirator'))));
};
/* harmony default export */ const tab_preview = ((/* unused pure expression or super */ null && (TabPreview)));
;// external "wp.data"
const external_wp_data_namespaceObject = wp.data;
;// ./assets/jsx/backup-panel/components/tabs-content/hooks/settings-import.jsx
function _typeof(o) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, _typeof(o); }
function _regeneratorRuntime() { "use strict"; var r = _regenerator(), e = r.m(_regeneratorRuntime), t = (Object.getPrototypeOf ? Object.getPrototypeOf(e) : e.__proto__).constructor; function n(r) { var e = "function" == typeof r && r.constructor; return !!e && (e === t || "GeneratorFunction" === (e.displayName || e.name)); } var o = { throw: 1, return: 2, break: 3, continue: 3 }; function a(r) { var e, t; return function (n) { e || (e = { stop: function stop() { return t(n.a, 2); }, catch: function _catch() { return n.v; }, abrupt: function abrupt(r, e) { return t(n.a, o[r], e); }, delegateYield: function delegateYield(r, o, a) { return e.resultName = o, t(n.d, _regeneratorValues(r), a); }, finish: function finish(r) { return t(n.f, r); } }, t = function t(r, _t, o) { n.p = e.prev, n.n = e.next; try { return r(_t, o); } finally { e.next = n.n; } }), e.resultName && (e[e.resultName] = n.v, e.resultName = void 0), e.sent = n.v, e.next = n.n; try { return r.call(this, e); } finally { n.p = e.prev, n.n = e.next; } }; } return (_regeneratorRuntime = function _regeneratorRuntime() { return { wrap: function wrap(e, t, n, o) { return r.w(a(e), t, n, o && o.reverse()); }, isGeneratorFunction: n, mark: r.m, awrap: function awrap(r, e) { return new _OverloadYield(r, e); }, AsyncIterator: _regeneratorAsyncIterator, async: function async(r, e, t, o, u) { return (n(e) ? _regeneratorAsyncGen : _regeneratorAsync)(a(r), e, t, o, u); }, keys: _regeneratorKeys, values: _regeneratorValues }; })(); }
function _regeneratorValues(e) { if (null != e) { var t = e["function" == typeof Symbol && Symbol.iterator || "@@iterator"], r = 0; if (t) return t.call(e); if ("function" == typeof e.next) return e; if (!isNaN(e.length)) return { next: function next() { return e && r >= e.length && (e = void 0), { value: e && e[r++], done: !e }; } }; } throw new TypeError(_typeof(e) + " is not iterable"); }
function _regeneratorKeys(e) { var n = Object(e), r = []; for (var t in n) r.unshift(t); return function e() { for (; r.length;) if ((t = r.pop()) in n) return e.value = t, e.done = !1, e; return e.done = !0, e; }; }
function _regeneratorAsync(n, e, r, t, o) { var a = _regeneratorAsyncGen(n, e, r, t, o); return a.next().then(function (n) { return n.done ? n.value : a.next(); }); }
function _regeneratorAsyncGen(r, e, t, o, n) { return new _regeneratorAsyncIterator(_regenerator().w(r, e, t, o), n || Promise); }
function _regeneratorAsyncIterator(t, e) { function n(r, o, i, f) { try { var c = t[r](o), u = c.value; return u instanceof _OverloadYield ? e.resolve(u.v).then(function (t) { n("next", t, i, f); }, function (t) { n("throw", t, i, f); }) : e.resolve(u).then(function (t) { c.value = t, i(c); }, function (t) { return n("throw", t, i, f); }); } catch (t) { f(t); } } var r; this.next || (_regeneratorDefine2(_regeneratorAsyncIterator.prototype), _regeneratorDefine2(_regeneratorAsyncIterator.prototype, "function" == typeof Symbol && Symbol.asyncIterator || "@asyncIterator", function () { return this; })), _regeneratorDefine2(this, "_invoke", function (t, o, i) { function f() { return new e(function (e, r) { n(t, i, e, r); }); } return r = r ? r.then(f, f) : f(); }, !0); }
function _regenerator() { /*! regenerator-runtime -- Copyright (c) 2014-present, Facebook, Inc. -- license (MIT): https://github.com/babel/babel/blob/main/packages/babel-helpers/LICENSE */ var e, t, r = "function" == typeof Symbol ? Symbol : {}, n = r.iterator || "@@iterator", o = r.toStringTag || "@@toStringTag"; function i(r, n, o, i) { var c = n && n.prototype instanceof Generator ? n : Generator, u = Object.create(c.prototype); return _regeneratorDefine2(u, "_invoke", function (r, n, o) { var i, c, u, f = 0, p = o || [], y = !1, G = { p: 0, n: 0, v: e, a: d, f: d.bind(e, 4), d: function d(t, r) { return i = t, c = 0, u = e, G.n = r, a; } }; function d(r, n) { for (c = r, u = n, t = 0; !y && f && !o && t < p.length; t++) { var o, i = p[t], d = G.p, l = i[2]; r > 3 ? (o = l === n) && (u = i[(c = i[4]) ? 5 : (c = 3, 3)], i[4] = i[5] = e) : i[0] <= d && ((o = r < 2 && d < i[1]) ? (c = 0, G.v = n, G.n = i[1]) : d < l && (o = r < 3 || i[0] > n || n > l) && (i[4] = r, i[5] = n, G.n = l, c = 0)); } if (o || r > 1) return a; throw y = !0, n; } return function (o, p, l) { if (f > 1) throw TypeError("Generator is already running"); for (y && 1 === p && d(p, l), c = p, u = l; (t = c < 2 ? e : u) || !y;) { i || (c ? (c > 1 && (G.n = c < 3 ? -1 : u), d(c, u)) : G.v = u); try { if (f = 2, i) { if (c || (o = "next"), t = i[o]) { if (!(t = t.call(i, u))) throw TypeError("iterator result is not an object"); if (!t.done) return t; u = t.value, c < 2 && (c = 0); } else 1 === c && (t = i.return) && t.call(i), c < 2 && (u = TypeError("The iterator does not provide a '" + o + "' method"), c = 1); i = e; } else if ((t = (y = G.n < 0) ? u : r.call(n, G)) !== a) break; } catch (t) { i = e, c = 1, u = t; } finally { f = 1; } } return { value: t, done: y }; }; }(r, o, i), !0), u; } var a = {}; function Generator() {} function GeneratorFunction() {} function GeneratorFunctionPrototype() {} t = Object.getPrototypeOf; var c = [][n] ? t(t([][n]())) : (_regeneratorDefine2(t = {}, n, function () { return this; }), t), u = GeneratorFunctionPrototype.prototype = Generator.prototype = Object.create(c); function f(e) { return Object.setPrototypeOf ? Object.setPrototypeOf(e, GeneratorFunctionPrototype) : (e.__proto__ = GeneratorFunctionPrototype, _regeneratorDefine2(e, o, "GeneratorFunction")), e.prototype = Object.create(u), e; } return GeneratorFunction.prototype = GeneratorFunctionPrototype, _regeneratorDefine2(u, "constructor", GeneratorFunctionPrototype), _regeneratorDefine2(GeneratorFunctionPrototype, "constructor", GeneratorFunction), GeneratorFunction.displayName = "GeneratorFunction", _regeneratorDefine2(GeneratorFunctionPrototype, o, "GeneratorFunction"), _regeneratorDefine2(u), _regeneratorDefine2(u, o, "Generator"), _regeneratorDefine2(u, n, function () { return this; }), _regeneratorDefine2(u, "toString", function () { return "[object Generator]"; }), (_regenerator = function _regenerator() { return { w: i, m: f }; })(); }
function _regeneratorDefine2(e, r, n, t) { var i = Object.defineProperty; try { i({}, "", {}); } catch (e) { i = 0; } _regeneratorDefine2 = function _regeneratorDefine(e, r, n, t) { function o(r, n) { _regeneratorDefine2(e, r, function (e) { return this._invoke(r, n, e); }); } r ? i ? i(e, r, { value: n, enumerable: !t, configurable: !t, writable: !t }) : e[r] = n : (o("next", 0), o("throw", 1), o("return", 2)); }, _regeneratorDefine2(e, r, n, t); }
function _OverloadYield(e, d) { this.v = e, this.k = d; }
function asyncGeneratorStep(n, t, e, r, o, a, c) { try { var i = n[a](c), u = i.value; } catch (n) { return void e(n); } i.done ? t(u) : Promise.resolve(u).then(r, o); }
function _asyncToGenerator(n) { return function () { var t = this, e = arguments; return new Promise(function (r, o) { var a = n.apply(t, e); function _next(n) { asyncGeneratorStep(a, r, o, _next, _throw, "next", n); } function _throw(n) { asyncGeneratorStep(a, r, o, _next, _throw, "throw", n); } _next(void 0); }); }; }



var useSettingsImport = function useSettingsImport() {
  var _useDispatch = (0,external_wp_data_namespaceObject.useDispatch)('core/notices'),
    createSuccessNotice = _useDispatch.createSuccessNotice,
    createErrorNotice = _useDispatch.createErrorNotice;
  var importSettings = /*#__PURE__*/function () {
    var _ref2 = _asyncToGenerator(/*#__PURE__*/_regeneratorRuntime().mark(function _callee(_ref) {
      var workflowsToImport, settingsToImport, formData, wpNonce, response, data;
      return _regeneratorRuntime().wrap(function _callee$(_context) {
        while (1) switch (_context.prev = _context.next) {
          case 0:
            workflowsToImport = _ref.workflowsToImport, settingsToImport = _ref.settingsToImport;
            formData = new FormData();
            formData.append('data', JSON.stringify({
              workflows: workflowsToImport,
              settings: settingsToImport
            }));
            wpNonce = wp.apiFetch.nonceMiddleware ? wp.apiFetch.nonceMiddleware.nonce : '';
            _context.prev = 4;
            _context.next = 7;
            return fetch("".concat(futureBackupPanelData.apiRoot, "publishpress-future/v1/backup/import"), {
              method: 'POST',
              headers: {
                'X-WP-Nonce': wpNonce
              },
              body: formData,
              credentials: 'same-origin'
            });
          case 7:
            response = _context.sent;
            _context.next = 10;
            return response.json();
          case 10:
            data = _context.sent;
            if (!data.ok) {
              _context.next = 14;
              break;
            }
            createSuccessNotice(data.message || (0,external_wp_i18n_namespaceObject.__)('Settings imported successfully.', 'post-expirator'), {
              type: 'snackbar',
              isDismissible: true,
              actions: [],
              autoDismiss: true,
              explicitDismiss: true,
              icon: /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Dashicon, {
                icon: "yes"
              })
            });
            return _context.abrupt("return", true);
          case 14:
            throw new Error(data.message);
          case 17:
            _context.prev = 17;
            _context.t0 = _context["catch"](4);
            createErrorNotice(_context.t0.message || (0,external_wp_i18n_namespaceObject.__)('Failed to import settings.', 'post-expirator'), {
              type: 'snackbar',
              isDismissible: true,
              actions: [],
              autoDismiss: true,
              explicitDismiss: true,
              icon: /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Dashicon, {
                icon: "warning"
              })
            });
            return _context.abrupt("return", false);
          case 21:
          case "end":
            return _context.stop();
        }
      }, _callee, null, [[4, 17]]);
    }));
    return function importSettings(_x) {
      return _ref2.apply(this, arguments);
    };
  }();
  return {
    importSettings: importSettings
  };
};
/* harmony default export */ const settings_import = ((/* unused pure expression or super */ null && (useSettingsImport)));
;// ./assets/jsx/backup-panel/components/tabs-content/hooks/file-validation.jsx
function file_validation_typeof(o) { "@babel/helpers - typeof"; return file_validation_typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, file_validation_typeof(o); }
function file_validation_regeneratorRuntime() { "use strict"; var r = file_validation_regenerator(), e = r.m(file_validation_regeneratorRuntime), t = (Object.getPrototypeOf ? Object.getPrototypeOf(e) : e.__proto__).constructor; function n(r) { var e = "function" == typeof r && r.constructor; return !!e && (e === t || "GeneratorFunction" === (e.displayName || e.name)); } var o = { throw: 1, return: 2, break: 3, continue: 3 }; function a(r) { var e, t; return function (n) { e || (e = { stop: function stop() { return t(n.a, 2); }, catch: function _catch() { return n.v; }, abrupt: function abrupt(r, e) { return t(n.a, o[r], e); }, delegateYield: function delegateYield(r, o, a) { return e.resultName = o, t(n.d, file_validation_regeneratorValues(r), a); }, finish: function finish(r) { return t(n.f, r); } }, t = function t(r, _t, o) { n.p = e.prev, n.n = e.next; try { return r(_t, o); } finally { e.next = n.n; } }), e.resultName && (e[e.resultName] = n.v, e.resultName = void 0), e.sent = n.v, e.next = n.n; try { return r.call(this, e); } finally { n.p = e.prev, n.n = e.next; } }; } return (file_validation_regeneratorRuntime = function _regeneratorRuntime() { return { wrap: function wrap(e, t, n, o) { return r.w(a(e), t, n, o && o.reverse()); }, isGeneratorFunction: n, mark: r.m, awrap: function awrap(r, e) { return new file_validation_OverloadYield(r, e); }, AsyncIterator: file_validation_regeneratorAsyncIterator, async: function async(r, e, t, o, u) { return (n(e) ? file_validation_regeneratorAsyncGen : file_validation_regeneratorAsync)(a(r), e, t, o, u); }, keys: file_validation_regeneratorKeys, values: file_validation_regeneratorValues }; })(); }
function file_validation_regeneratorValues(e) { if (null != e) { var t = e["function" == typeof Symbol && Symbol.iterator || "@@iterator"], r = 0; if (t) return t.call(e); if ("function" == typeof e.next) return e; if (!isNaN(e.length)) return { next: function next() { return e && r >= e.length && (e = void 0), { value: e && e[r++], done: !e }; } }; } throw new TypeError(file_validation_typeof(e) + " is not iterable"); }
function file_validation_regeneratorKeys(e) { var n = Object(e), r = []; for (var t in n) r.unshift(t); return function e() { for (; r.length;) if ((t = r.pop()) in n) return e.value = t, e.done = !1, e; return e.done = !0, e; }; }
function file_validation_regeneratorAsync(n, e, r, t, o) { var a = file_validation_regeneratorAsyncGen(n, e, r, t, o); return a.next().then(function (n) { return n.done ? n.value : a.next(); }); }
function file_validation_regeneratorAsyncGen(r, e, t, o, n) { return new file_validation_regeneratorAsyncIterator(file_validation_regenerator().w(r, e, t, o), n || Promise); }
function file_validation_regeneratorAsyncIterator(t, e) { function n(r, o, i, f) { try { var c = t[r](o), u = c.value; return u instanceof file_validation_OverloadYield ? e.resolve(u.v).then(function (t) { n("next", t, i, f); }, function (t) { n("throw", t, i, f); }) : e.resolve(u).then(function (t) { c.value = t, i(c); }, function (t) { return n("throw", t, i, f); }); } catch (t) { f(t); } } var r; this.next || (file_validation_regeneratorDefine2(file_validation_regeneratorAsyncIterator.prototype), file_validation_regeneratorDefine2(file_validation_regeneratorAsyncIterator.prototype, "function" == typeof Symbol && Symbol.asyncIterator || "@asyncIterator", function () { return this; })), file_validation_regeneratorDefine2(this, "_invoke", function (t, o, i) { function f() { return new e(function (e, r) { n(t, i, e, r); }); } return r = r ? r.then(f, f) : f(); }, !0); }
function file_validation_regenerator() { /*! regenerator-runtime -- Copyright (c) 2014-present, Facebook, Inc. -- license (MIT): https://github.com/babel/babel/blob/main/packages/babel-helpers/LICENSE */ var e, t, r = "function" == typeof Symbol ? Symbol : {}, n = r.iterator || "@@iterator", o = r.toStringTag || "@@toStringTag"; function i(r, n, o, i) { var c = n && n.prototype instanceof Generator ? n : Generator, u = Object.create(c.prototype); return file_validation_regeneratorDefine2(u, "_invoke", function (r, n, o) { var i, c, u, f = 0, p = o || [], y = !1, G = { p: 0, n: 0, v: e, a: d, f: d.bind(e, 4), d: function d(t, r) { return i = t, c = 0, u = e, G.n = r, a; } }; function d(r, n) { for (c = r, u = n, t = 0; !y && f && !o && t < p.length; t++) { var o, i = p[t], d = G.p, l = i[2]; r > 3 ? (o = l === n) && (u = i[(c = i[4]) ? 5 : (c = 3, 3)], i[4] = i[5] = e) : i[0] <= d && ((o = r < 2 && d < i[1]) ? (c = 0, G.v = n, G.n = i[1]) : d < l && (o = r < 3 || i[0] > n || n > l) && (i[4] = r, i[5] = n, G.n = l, c = 0)); } if (o || r > 1) return a; throw y = !0, n; } return function (o, p, l) { if (f > 1) throw TypeError("Generator is already running"); for (y && 1 === p && d(p, l), c = p, u = l; (t = c < 2 ? e : u) || !y;) { i || (c ? (c > 1 && (G.n = c < 3 ? -1 : u), d(c, u)) : G.v = u); try { if (f = 2, i) { if (c || (o = "next"), t = i[o]) { if (!(t = t.call(i, u))) throw TypeError("iterator result is not an object"); if (!t.done) return t; u = t.value, c < 2 && (c = 0); } else 1 === c && (t = i.return) && t.call(i), c < 2 && (u = TypeError("The iterator does not provide a '" + o + "' method"), c = 1); i = e; } else if ((t = (y = G.n < 0) ? u : r.call(n, G)) !== a) break; } catch (t) { i = e, c = 1, u = t; } finally { f = 1; } } return { value: t, done: y }; }; }(r, o, i), !0), u; } var a = {}; function Generator() {} function GeneratorFunction() {} function GeneratorFunctionPrototype() {} t = Object.getPrototypeOf; var c = [][n] ? t(t([][n]())) : (file_validation_regeneratorDefine2(t = {}, n, function () { return this; }), t), u = GeneratorFunctionPrototype.prototype = Generator.prototype = Object.create(c); function f(e) { return Object.setPrototypeOf ? Object.setPrototypeOf(e, GeneratorFunctionPrototype) : (e.__proto__ = GeneratorFunctionPrototype, file_validation_regeneratorDefine2(e, o, "GeneratorFunction")), e.prototype = Object.create(u), e; } return GeneratorFunction.prototype = GeneratorFunctionPrototype, file_validation_regeneratorDefine2(u, "constructor", GeneratorFunctionPrototype), file_validation_regeneratorDefine2(GeneratorFunctionPrototype, "constructor", GeneratorFunction), GeneratorFunction.displayName = "GeneratorFunction", file_validation_regeneratorDefine2(GeneratorFunctionPrototype, o, "GeneratorFunction"), file_validation_regeneratorDefine2(u), file_validation_regeneratorDefine2(u, o, "Generator"), file_validation_regeneratorDefine2(u, n, function () { return this; }), file_validation_regeneratorDefine2(u, "toString", function () { return "[object Generator]"; }), (file_validation_regenerator = function _regenerator() { return { w: i, m: f }; })(); }
function file_validation_regeneratorDefine2(e, r, n, t) { var i = Object.defineProperty; try { i({}, "", {}); } catch (e) { i = 0; } file_validation_regeneratorDefine2 = function _regeneratorDefine(e, r, n, t) { function o(r, n) { file_validation_regeneratorDefine2(e, r, function (e) { return this._invoke(r, n, e); }); } r ? i ? i(e, r, { value: n, enumerable: !t, configurable: !t, writable: !t }) : e[r] = n : (o("next", 0), o("throw", 1), o("return", 2)); }, file_validation_regeneratorDefine2(e, r, n, t); }
function file_validation_OverloadYield(e, d) { this.v = e, this.k = d; }
function file_validation_asyncGeneratorStep(n, t, e, r, o, a, c) { try { var i = n[a](c), u = i.value; } catch (n) { return void e(n); } i.done ? t(u) : Promise.resolve(u).then(r, o); }
function file_validation_asyncToGenerator(n) { return function () { var t = this, e = arguments; return new Promise(function (r, o) { var a = n.apply(t, e); function _next(n) { file_validation_asyncGeneratorStep(a, r, o, _next, _throw, "next", n); } function _throw(n) { file_validation_asyncGeneratorStep(a, r, o, _next, _throw, "throw", n); } _next(void 0); }); }; }

var useFileValidation = function useFileValidation() {
  var validateFile = /*#__PURE__*/function () {
    var _ref2 = file_validation_asyncToGenerator(/*#__PURE__*/file_validation_regeneratorRuntime().mark(function _callee(_ref) {
      var file, onError, onSuccess, fileExtension;
      return file_validation_regeneratorRuntime().wrap(function _callee$(_context) {
        while (1) switch (_context.prev = _context.next) {
          case 0:
            file = _ref.file, onError = _ref.onError, onSuccess = _ref.onSuccess;
            fileExtension = file.name.split('.').pop();
            if (!(fileExtension !== 'json')) {
              _context.next = 5;
              break;
            }
            onError((0,external_wp_i18n_namespaceObject.__)('Invalid file type. Please upload a .json file.', 'post-expirator'));
            return _context.abrupt("return");
          case 5:
            try {
              onSuccess();
            } catch (error) {
              onError(error.message);
            }
          case 6:
          case "end":
            return _context.stop();
        }
      }, _callee);
    }));
    return function validateFile(_x) {
      return _ref2.apply(this, arguments);
    };
  }();
  return {
    validateFile: validateFile
  };
};
/* harmony default export */ const file_validation = ((/* unused pure expression or super */ null && (useFileValidation)));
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
// EXTERNAL MODULE: ./node_modules/css-loader/dist/cjs.js!./node_modules/postcss-loader/dist/cjs.js!./assets/jsx/backup-panel/components/tabs-content/style.css
var style = __webpack_require__(64);
;// ./assets/jsx/backup-panel/components/tabs-content/style.css

      
      
      
      
      
      
      
      
      

var options = {};

options.styleTagTransform = (styleTagTransform_default());
options.setAttributes = (setAttributesWithoutAttributes_default());
options.insert = insertBySelector_default().bind(null, "head");
options.domAPI = (styleDomAPI_default());
options.insertStyleElement = (insertStyleElement_default());

var update = injectStylesIntoStyleTag_default()(style/* default */.A, options);




       /* harmony default export */ const tabs_content_style = (style/* default */.A && style/* default */.A.locals ? style/* default */.A.locals : undefined);

;// ./assets/jsx/backup-panel/components/tabs-content/import.jsx
function import_typeof(o) { "@babel/helpers - typeof"; return import_typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, import_typeof(o); }
function import_regeneratorRuntime() { "use strict"; var r = import_regenerator(), e = r.m(import_regeneratorRuntime), t = (Object.getPrototypeOf ? Object.getPrototypeOf(e) : e.__proto__).constructor; function n(r) { var e = "function" == typeof r && r.constructor; return !!e && (e === t || "GeneratorFunction" === (e.displayName || e.name)); } var o = { throw: 1, return: 2, break: 3, continue: 3 }; function a(r) { var e, t; return function (n) { e || (e = { stop: function stop() { return t(n.a, 2); }, catch: function _catch() { return n.v; }, abrupt: function abrupt(r, e) { return t(n.a, o[r], e); }, delegateYield: function delegateYield(r, o, a) { return e.resultName = o, t(n.d, import_regeneratorValues(r), a); }, finish: function finish(r) { return t(n.f, r); } }, t = function t(r, _t, o) { n.p = e.prev, n.n = e.next; try { return r(_t, o); } finally { e.next = n.n; } }), e.resultName && (e[e.resultName] = n.v, e.resultName = void 0), e.sent = n.v, e.next = n.n; try { return r.call(this, e); } finally { n.p = e.prev, n.n = e.next; } }; } return (import_regeneratorRuntime = function _regeneratorRuntime() { return { wrap: function wrap(e, t, n, o) { return r.w(a(e), t, n, o && o.reverse()); }, isGeneratorFunction: n, mark: r.m, awrap: function awrap(r, e) { return new import_OverloadYield(r, e); }, AsyncIterator: import_regeneratorAsyncIterator, async: function async(r, e, t, o, u) { return (n(e) ? import_regeneratorAsyncGen : import_regeneratorAsync)(a(r), e, t, o, u); }, keys: import_regeneratorKeys, values: import_regeneratorValues }; })(); }
function import_regeneratorValues(e) { if (null != e) { var t = e["function" == typeof Symbol && Symbol.iterator || "@@iterator"], r = 0; if (t) return t.call(e); if ("function" == typeof e.next) return e; if (!isNaN(e.length)) return { next: function next() { return e && r >= e.length && (e = void 0), { value: e && e[r++], done: !e }; } }; } throw new TypeError(import_typeof(e) + " is not iterable"); }
function import_regeneratorKeys(e) { var n = Object(e), r = []; for (var t in n) r.unshift(t); return function e() { for (; r.length;) if ((t = r.pop()) in n) return e.value = t, e.done = !1, e; return e.done = !0, e; }; }
function import_regeneratorAsync(n, e, r, t, o) { var a = import_regeneratorAsyncGen(n, e, r, t, o); return a.next().then(function (n) { return n.done ? n.value : a.next(); }); }
function import_regeneratorAsyncGen(r, e, t, o, n) { return new import_regeneratorAsyncIterator(import_regenerator().w(r, e, t, o), n || Promise); }
function import_regeneratorAsyncIterator(t, e) { function n(r, o, i, f) { try { var c = t[r](o), u = c.value; return u instanceof import_OverloadYield ? e.resolve(u.v).then(function (t) { n("next", t, i, f); }, function (t) { n("throw", t, i, f); }) : e.resolve(u).then(function (t) { c.value = t, i(c); }, function (t) { return n("throw", t, i, f); }); } catch (t) { f(t); } } var r; this.next || (import_regeneratorDefine2(import_regeneratorAsyncIterator.prototype), import_regeneratorDefine2(import_regeneratorAsyncIterator.prototype, "function" == typeof Symbol && Symbol.asyncIterator || "@asyncIterator", function () { return this; })), import_regeneratorDefine2(this, "_invoke", function (t, o, i) { function f() { return new e(function (e, r) { n(t, i, e, r); }); } return r = r ? r.then(f, f) : f(); }, !0); }
function import_regenerator() { /*! regenerator-runtime -- Copyright (c) 2014-present, Facebook, Inc. -- license (MIT): https://github.com/babel/babel/blob/main/packages/babel-helpers/LICENSE */ var e, t, r = "function" == typeof Symbol ? Symbol : {}, n = r.iterator || "@@iterator", o = r.toStringTag || "@@toStringTag"; function i(r, n, o, i) { var c = n && n.prototype instanceof Generator ? n : Generator, u = Object.create(c.prototype); return import_regeneratorDefine2(u, "_invoke", function (r, n, o) { var i, c, u, f = 0, p = o || [], y = !1, G = { p: 0, n: 0, v: e, a: d, f: d.bind(e, 4), d: function d(t, r) { return i = t, c = 0, u = e, G.n = r, a; } }; function d(r, n) { for (c = r, u = n, t = 0; !y && f && !o && t < p.length; t++) { var o, i = p[t], d = G.p, l = i[2]; r > 3 ? (o = l === n) && (u = i[(c = i[4]) ? 5 : (c = 3, 3)], i[4] = i[5] = e) : i[0] <= d && ((o = r < 2 && d < i[1]) ? (c = 0, G.v = n, G.n = i[1]) : d < l && (o = r < 3 || i[0] > n || n > l) && (i[4] = r, i[5] = n, G.n = l, c = 0)); } if (o || r > 1) return a; throw y = !0, n; } return function (o, p, l) { if (f > 1) throw TypeError("Generator is already running"); for (y && 1 === p && d(p, l), c = p, u = l; (t = c < 2 ? e : u) || !y;) { i || (c ? (c > 1 && (G.n = c < 3 ? -1 : u), d(c, u)) : G.v = u); try { if (f = 2, i) { if (c || (o = "next"), t = i[o]) { if (!(t = t.call(i, u))) throw TypeError("iterator result is not an object"); if (!t.done) return t; u = t.value, c < 2 && (c = 0); } else 1 === c && (t = i.return) && t.call(i), c < 2 && (u = TypeError("The iterator does not provide a '" + o + "' method"), c = 1); i = e; } else if ((t = (y = G.n < 0) ? u : r.call(n, G)) !== a) break; } catch (t) { i = e, c = 1, u = t; } finally { f = 1; } } return { value: t, done: y }; }; }(r, o, i), !0), u; } var a = {}; function Generator() {} function GeneratorFunction() {} function GeneratorFunctionPrototype() {} t = Object.getPrototypeOf; var c = [][n] ? t(t([][n]())) : (import_regeneratorDefine2(t = {}, n, function () { return this; }), t), u = GeneratorFunctionPrototype.prototype = Generator.prototype = Object.create(c); function f(e) { return Object.setPrototypeOf ? Object.setPrototypeOf(e, GeneratorFunctionPrototype) : (e.__proto__ = GeneratorFunctionPrototype, import_regeneratorDefine2(e, o, "GeneratorFunction")), e.prototype = Object.create(u), e; } return GeneratorFunction.prototype = GeneratorFunctionPrototype, import_regeneratorDefine2(u, "constructor", GeneratorFunctionPrototype), import_regeneratorDefine2(GeneratorFunctionPrototype, "constructor", GeneratorFunction), GeneratorFunction.displayName = "GeneratorFunction", import_regeneratorDefine2(GeneratorFunctionPrototype, o, "GeneratorFunction"), import_regeneratorDefine2(u), import_regeneratorDefine2(u, o, "Generator"), import_regeneratorDefine2(u, n, function () { return this; }), import_regeneratorDefine2(u, "toString", function () { return "[object Generator]"; }), (import_regenerator = function _regenerator() { return { w: i, m: f }; })(); }
function import_regeneratorDefine2(e, r, n, t) { var i = Object.defineProperty; try { i({}, "", {}); } catch (e) { i = 0; } import_regeneratorDefine2 = function _regeneratorDefine(e, r, n, t) { function o(r, n) { import_regeneratorDefine2(e, r, function (e) { return this._invoke(r, n, e); }); } r ? i ? i(e, r, { value: n, enumerable: !t, configurable: !t, writable: !t }) : e[r] = n : (o("next", 0), o("throw", 1), o("return", 2)); }, import_regeneratorDefine2(e, r, n, t); }
function import_OverloadYield(e, d) { this.v = e, this.k = d; }
function import_asyncGeneratorStep(n, t, e, r, o, a, c) { try { var i = n[a](c), u = i.value; } catch (n) { return void e(n); } i.done ? t(u) : Promise.resolve(u).then(r, o); }
function import_asyncToGenerator(n) { return function () { var t = this, e = arguments; return new Promise(function (r, o) { var a = n.apply(t, e); function _next(n) { import_asyncGeneratorStep(a, r, o, _next, _throw, "next", n); } function _throw(n) { import_asyncGeneratorStep(a, r, o, _next, _throw, "throw", n); } _next(void 0); }); }; }
function import_slicedToArray(r, e) { return import_arrayWithHoles(r) || import_iterableToArrayLimit(r, e) || import_unsupportedIterableToArray(r, e) || import_nonIterableRest(); }
function import_nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function import_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return import_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? import_arrayLikeToArray(r, a) : void 0; } }
function import_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function import_iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function import_arrayWithHoles(r) { if (Array.isArray(r)) return r; }











var ImportTab = function ImportTab() {
  var _useState = (0,external_wp_element_namespaceObject.useState)(false),
    _useState2 = import_slicedToArray(_useState, 2),
    isImporting = _useState2[0],
    setIsImporting = _useState2[1];
  var _useState3 = (0,external_wp_element_namespaceObject.useState)(null),
    _useState4 = import_slicedToArray(_useState3, 2),
    file = _useState4[0],
    setFile = _useState4[1];
  var _useState5 = (0,external_wp_element_namespaceObject.useState)(null),
    _useState6 = import_slicedToArray(_useState5, 2),
    fileContent = _useState6[0],
    setFileContent = _useState6[1];
  var _useState7 = (0,external_wp_element_namespaceObject.useState)(false),
    _useState8 = import_slicedToArray(_useState7, 2),
    validFile = _useState8[0],
    setValidFile = _useState8[1];
  var _useState9 = (0,external_wp_element_namespaceObject.useState)(null),
    _useState0 = import_slicedToArray(_useState9, 2),
    validationError = _useState0[0],
    setValidationError = _useState0[1];
  var _useState1 = (0,external_wp_element_namespaceObject.useState)(false),
    _useState10 = import_slicedToArray(_useState1, 2),
    isDragging = _useState10[0],
    setIsDragging = _useState10[1];
  var _useState11 = (0,external_wp_element_namespaceObject.useState)([]),
    _useState12 = import_slicedToArray(_useState11, 2),
    selectedWorkflowsData = _useState12[0],
    setSelectedWorkflowsData = _useState12[1];
  var _useState13 = (0,external_wp_element_namespaceObject.useState)([]),
    _useState14 = import_slicedToArray(_useState13, 2),
    selectedSettingsData = _useState14[0],
    setSelectedSettingsData = _useState14[1];
  var _useSettingsImport = useSettingsImport(),
    importSettings = _useSettingsImport.importSettings;
  var _useFileValidation = useFileValidation(),
    validateFile = _useFileValidation.validateFile;
  var handleImport = /*#__PURE__*/function () {
    var _ref = import_asyncToGenerator(/*#__PURE__*/import_regeneratorRuntime().mark(function _callee() {
      var result;
      return import_regeneratorRuntime().wrap(function _callee$(_context) {
        while (1) switch (_context.prev = _context.next) {
          case 0:
            setIsImporting(true);
            _context.next = 3;
            return importSettings({
              workflowsToImport: selectedWorkflowsData,
              settingsToImport: selectedSettingsData
            });
          case 3:
            result = _context.sent;
            setIsImporting(false);
            if (result) {
              setIsImporting(false);
              setFile(null);
              setFileContent(null);
              setValidFile(false);
              setValidationError(null);
              setSelectedWorkflowsData([]);
              setSelectedSettingsData({});
            }
          case 6:
          case "end":
            return _context.stop();
        }
      }, _callee);
    }));
    return function handleImport() {
      return _ref.apply(this, arguments);
    };
  }();
  var handleFileSelect = /*#__PURE__*/function () {
    var _ref2 = import_asyncToGenerator(/*#__PURE__*/import_regeneratorRuntime().mark(function _callee2(file) {
      return import_regeneratorRuntime().wrap(function _callee2$(_context2) {
        while (1) switch (_context2.prev = _context2.next) {
          case 0:
            setFile(file);
            validateFile({
              file: file,
              onError: handleValidationError,
              onSuccess: handleValidationSuccess
            });
            _context2.t0 = setFileContent;
            _context2.next = 5;
            return readJsonFile(file);
          case 5:
            _context2.t1 = _context2.sent;
            (0, _context2.t0)(_context2.t1);
          case 7:
          case "end":
            return _context2.stop();
        }
      }, _callee2);
    }));
    return function handleFileSelect(_x) {
      return _ref2.apply(this, arguments);
    };
  }();
  var handleCancel = function handleCancel() {
    setFile(null);
    setFileContent(null);
    setValidFile(false);
    setValidationError(null);
    setSelectedWorkflowsData([]);
    setSelectedSettingsData({});
  };
  var handleValidationError = function handleValidationError(message) {
    setValidFile(false);
    setValidationError(message);
  };
  var handleValidationSuccess = function handleValidationSuccess() {
    setValidFile(true);
    setValidationError(null);
  };
  var onSelectWorkflows = function onSelectWorkflows(items) {
    var workflowsData = [];
    items.forEach(function (workflowId) {
      var data = fileContent === null || fileContent === void 0 ? void 0 : fileContent.workflows.find(function (workflow) {
        return workflow.id === workflowId;
      });
      if (data) {
        workflowsData.push(data);
      }
    });
    setSelectedWorkflowsData(workflowsData);
  };
  var onSelectSettings = function onSelectSettings(items) {
    var settingsData = {};
    items.forEach(function (settingName) {
      var data = fileContent === null || fileContent === void 0 ? void 0 : fileContent.settings[settingName];
      if (data) {
        settingsData[settingName] = data;
      }
    });
    setSelectedSettingsData(settingsData);
  };
  var settingsOptions = [{
    title: (0,external_wp_i18n_namespaceObject.__)('Post Types', 'post-expirator'),
    id: 'postTypesDefaults'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('General', 'post-expirator'),
    id: 'general'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('Notifications', 'post-expirator'),
    id: 'notifications'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('Display', 'post-expirator'),
    id: 'display'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('Admin', 'post-expirator'),
    id: 'admin'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('Advanced', 'post-expirator'),
    id: 'advanced'
  }];
  return /*#__PURE__*/React.createElement(SettingsTab, {
    title: (0,external_wp_i18n_namespaceObject.__)('Import', 'post-expirator'),
    description: (0,external_wp_i18n_namespaceObject.__)('Import the plugin settings or workflows from a .json file.', 'post-expirator')
  }, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.__experimentalVStack, {
    className: "pe-settings-tab__import-file-upload"
  }, !validFile && /*#__PURE__*/React.createElement(FileDropzone, {
    isDragging: isDragging,
    onDrop: function onDrop(e) {
      e.preventDefault();
      handleFileSelect(e.dataTransfer.files[0]);
    },
    onDragOver: function onDragOver(e) {
      return e.preventDefault();
    },
    onDragEnter: function onDragEnter(e) {
      e.preventDefault();
      setIsDragging(true);
    },
    onDragLeave: function onDragLeave(e) {
      e.preventDefault();
      if (e.currentTarget === e.target) {
        setIsDragging(false);
      }
    },
    onFileSelect: function onFileSelect(event) {
      handleFileSelect(event.currentTarget.files[0]);
    },
    file: file,
    formatFileSize: formatFileSize,
    describedBy: validationError ? 'pe-import-validation-error' : undefined
  }), validFile && /*#__PURE__*/React.createElement(React.Fragment, null, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.__experimentalVStack, {
    className: "pe-settings-tab__import-file-upload-info"
  }, /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    className: "pe-settings-tab__import-file-upload-info-label"
  }, (0,external_wp_i18n_namespaceObject.__)('Selected file', 'post-expirator'), ":"), " ", file.name), /*#__PURE__*/React.createElement("div", null, /*#__PURE__*/React.createElement("span", {
    className: "pe-settings-tab__import-file-upload-info-label"
  }, (0,external_wp_i18n_namespaceObject.__)('File size', 'post-expirator'), ":"), " ", formatFileSize(file.size))), /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.TabPanel, {
    className: "pe-settings-tab__import-tabs",
    tabs: [{
      name: 'content',
      title: (0,external_wp_i18n_namespaceObject.__)('Select Content to Import', 'post-expirator'),
      className: 'pe-settings-tab__import-preview-tab pe-settings-tab__import-preview-tab-content'
    }, {
      name: 'json',
      title: (0,external_wp_i18n_namespaceObject.__)('Raw Data Preview', 'post-expirator'),
      className: 'pe-settings-tab__import-preview-tab pe-settings-tab__import-preview-tab-json'
    }]
  }, function (tab) {
    if (tab.name === 'content') {
      return /*#__PURE__*/React.createElement(TabImport, {
        isImporting: isImporting,
        handleImport: handleImport,
        onCancel: handleCancel,
        fileContent: fileContent,
        onSelectWorkflows: onSelectWorkflows,
        onSelectSettings: onSelectSettings,
        settingsOptions: settingsOptions
      });
    }
    if (tab.name === 'json') {
      return /*#__PURE__*/React.createElement(TabPreview, {
        content: fileContent,
        onCancel: handleCancel
      });
    }
    return null;
  })), validationError && /*#__PURE__*/React.createElement("p", {
    className: "error",
    id: "pe-import-validation-error",
    role: "alert"
  }, validationError)));
};
/* harmony default export */ const tabs_content_import = (ImportTab);
;// external "wp.url"
const external_wp_url_namespaceObject = wp.url;
;// ./assets/jsx/backup-panel/components/tabs-content/hooks/export.jsx
function export_typeof(o) { "@babel/helpers - typeof"; return export_typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (o) { return typeof o; } : function (o) { return o && "function" == typeof Symbol && o.constructor === Symbol && o !== Symbol.prototype ? "symbol" : typeof o; }, export_typeof(o); }
function export_regeneratorRuntime() { "use strict"; var r = export_regenerator(), e = r.m(export_regeneratorRuntime), t = (Object.getPrototypeOf ? Object.getPrototypeOf(e) : e.__proto__).constructor; function n(r) { var e = "function" == typeof r && r.constructor; return !!e && (e === t || "GeneratorFunction" === (e.displayName || e.name)); } var o = { throw: 1, return: 2, break: 3, continue: 3 }; function a(r) { var e, t; return function (n) { e || (e = { stop: function stop() { return t(n.a, 2); }, catch: function _catch() { return n.v; }, abrupt: function abrupt(r, e) { return t(n.a, o[r], e); }, delegateYield: function delegateYield(r, o, a) { return e.resultName = o, t(n.d, export_regeneratorValues(r), a); }, finish: function finish(r) { return t(n.f, r); } }, t = function t(r, _t, o) { n.p = e.prev, n.n = e.next; try { return r(_t, o); } finally { e.next = n.n; } }), e.resultName && (e[e.resultName] = n.v, e.resultName = void 0), e.sent = n.v, e.next = n.n; try { return r.call(this, e); } finally { n.p = e.prev, n.n = e.next; } }; } return (export_regeneratorRuntime = function _regeneratorRuntime() { return { wrap: function wrap(e, t, n, o) { return r.w(a(e), t, n, o && o.reverse()); }, isGeneratorFunction: n, mark: r.m, awrap: function awrap(r, e) { return new export_OverloadYield(r, e); }, AsyncIterator: export_regeneratorAsyncIterator, async: function async(r, e, t, o, u) { return (n(e) ? export_regeneratorAsyncGen : export_regeneratorAsync)(a(r), e, t, o, u); }, keys: export_regeneratorKeys, values: export_regeneratorValues }; })(); }
function export_regeneratorValues(e) { if (null != e) { var t = e["function" == typeof Symbol && Symbol.iterator || "@@iterator"], r = 0; if (t) return t.call(e); if ("function" == typeof e.next) return e; if (!isNaN(e.length)) return { next: function next() { return e && r >= e.length && (e = void 0), { value: e && e[r++], done: !e }; } }; } throw new TypeError(export_typeof(e) + " is not iterable"); }
function export_regeneratorKeys(e) { var n = Object(e), r = []; for (var t in n) r.unshift(t); return function e() { for (; r.length;) if ((t = r.pop()) in n) return e.value = t, e.done = !1, e; return e.done = !0, e; }; }
function export_regeneratorAsync(n, e, r, t, o) { var a = export_regeneratorAsyncGen(n, e, r, t, o); return a.next().then(function (n) { return n.done ? n.value : a.next(); }); }
function export_regeneratorAsyncGen(r, e, t, o, n) { return new export_regeneratorAsyncIterator(export_regenerator().w(r, e, t, o), n || Promise); }
function export_regeneratorAsyncIterator(t, e) { function n(r, o, i, f) { try { var c = t[r](o), u = c.value; return u instanceof export_OverloadYield ? e.resolve(u.v).then(function (t) { n("next", t, i, f); }, function (t) { n("throw", t, i, f); }) : e.resolve(u).then(function (t) { c.value = t, i(c); }, function (t) { return n("throw", t, i, f); }); } catch (t) { f(t); } } var r; this.next || (export_regeneratorDefine2(export_regeneratorAsyncIterator.prototype), export_regeneratorDefine2(export_regeneratorAsyncIterator.prototype, "function" == typeof Symbol && Symbol.asyncIterator || "@asyncIterator", function () { return this; })), export_regeneratorDefine2(this, "_invoke", function (t, o, i) { function f() { return new e(function (e, r) { n(t, i, e, r); }); } return r = r ? r.then(f, f) : f(); }, !0); }
function export_regenerator() { /*! regenerator-runtime -- Copyright (c) 2014-present, Facebook, Inc. -- license (MIT): https://github.com/babel/babel/blob/main/packages/babel-helpers/LICENSE */ var e, t, r = "function" == typeof Symbol ? Symbol : {}, n = r.iterator || "@@iterator", o = r.toStringTag || "@@toStringTag"; function i(r, n, o, i) { var c = n && n.prototype instanceof Generator ? n : Generator, u = Object.create(c.prototype); return export_regeneratorDefine2(u, "_invoke", function (r, n, o) { var i, c, u, f = 0, p = o || [], y = !1, G = { p: 0, n: 0, v: e, a: d, f: d.bind(e, 4), d: function d(t, r) { return i = t, c = 0, u = e, G.n = r, a; } }; function d(r, n) { for (c = r, u = n, t = 0; !y && f && !o && t < p.length; t++) { var o, i = p[t], d = G.p, l = i[2]; r > 3 ? (o = l === n) && (u = i[(c = i[4]) ? 5 : (c = 3, 3)], i[4] = i[5] = e) : i[0] <= d && ((o = r < 2 && d < i[1]) ? (c = 0, G.v = n, G.n = i[1]) : d < l && (o = r < 3 || i[0] > n || n > l) && (i[4] = r, i[5] = n, G.n = l, c = 0)); } if (o || r > 1) return a; throw y = !0, n; } return function (o, p, l) { if (f > 1) throw TypeError("Generator is already running"); for (y && 1 === p && d(p, l), c = p, u = l; (t = c < 2 ? e : u) || !y;) { i || (c ? (c > 1 && (G.n = c < 3 ? -1 : u), d(c, u)) : G.v = u); try { if (f = 2, i) { if (c || (o = "next"), t = i[o]) { if (!(t = t.call(i, u))) throw TypeError("iterator result is not an object"); if (!t.done) return t; u = t.value, c < 2 && (c = 0); } else 1 === c && (t = i.return) && t.call(i), c < 2 && (u = TypeError("The iterator does not provide a '" + o + "' method"), c = 1); i = e; } else if ((t = (y = G.n < 0) ? u : r.call(n, G)) !== a) break; } catch (t) { i = e, c = 1, u = t; } finally { f = 1; } } return { value: t, done: y }; }; }(r, o, i), !0), u; } var a = {}; function Generator() {} function GeneratorFunction() {} function GeneratorFunctionPrototype() {} t = Object.getPrototypeOf; var c = [][n] ? t(t([][n]())) : (export_regeneratorDefine2(t = {}, n, function () { return this; }), t), u = GeneratorFunctionPrototype.prototype = Generator.prototype = Object.create(c); function f(e) { return Object.setPrototypeOf ? Object.setPrototypeOf(e, GeneratorFunctionPrototype) : (e.__proto__ = GeneratorFunctionPrototype, export_regeneratorDefine2(e, o, "GeneratorFunction")), e.prototype = Object.create(u), e; } return GeneratorFunction.prototype = GeneratorFunctionPrototype, export_regeneratorDefine2(u, "constructor", GeneratorFunctionPrototype), export_regeneratorDefine2(GeneratorFunctionPrototype, "constructor", GeneratorFunction), GeneratorFunction.displayName = "GeneratorFunction", export_regeneratorDefine2(GeneratorFunctionPrototype, o, "GeneratorFunction"), export_regeneratorDefine2(u), export_regeneratorDefine2(u, o, "Generator"), export_regeneratorDefine2(u, n, function () { return this; }), export_regeneratorDefine2(u, "toString", function () { return "[object Generator]"; }), (export_regenerator = function _regenerator() { return { w: i, m: f }; })(); }
function export_regeneratorDefine2(e, r, n, t) { var i = Object.defineProperty; try { i({}, "", {}); } catch (e) { i = 0; } export_regeneratorDefine2 = function _regeneratorDefine(e, r, n, t) { function o(r, n) { export_regeneratorDefine2(e, r, function (e) { return this._invoke(r, n, e); }); } r ? i ? i(e, r, { value: n, enumerable: !t, configurable: !t, writable: !t }) : e[r] = n : (o("next", 0), o("throw", 1), o("return", 2)); }, export_regeneratorDefine2(e, r, n, t); }
function export_OverloadYield(e, d) { this.v = e, this.k = d; }
function export_asyncGeneratorStep(n, t, e, r, o, a, c) { try { var i = n[a](c), u = i.value; } catch (n) { return void e(n); } i.done ? t(u) : Promise.resolve(u).then(r, o); }
function export_asyncToGenerator(n) { return function () { var t = this, e = arguments; return new Promise(function (r, o) { var a = n.apply(t, e); function _next(n) { export_asyncGeneratorStep(a, r, o, _next, _throw, "next", n); } function _throw(n) { export_asyncGeneratorStep(a, r, o, _next, _throw, "throw", n); } _next(void 0); }); }; }
function export_slicedToArray(r, e) { return export_arrayWithHoles(r) || export_iterableToArrayLimit(r, e) || export_unsupportedIterableToArray(r, e) || export_nonIterableRest(); }
function export_nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function export_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return export_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? export_arrayLikeToArray(r, a) : void 0; } }
function export_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function export_iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function export_arrayWithHoles(r) { if (Array.isArray(r)) return r; }





var useExport = function useExport(_ref) {
  var apiUrl = _ref.apiUrl,
    exportActionWorkflows = _ref.exportActionWorkflows,
    exportActionSettings = _ref.exportActionSettings,
    workflows = _ref.workflows,
    settings = _ref.settings,
    successNotice = _ref.successNotice,
    errorNotice = _ref.errorNotice;
  var _useState = (0,external_wp_element_namespaceObject.useState)(false),
    _useState2 = export_slicedToArray(_useState, 2),
    isExporting = _useState2[0],
    setIsExporting = _useState2[1];
  var apiRequestControllerRef = (0,external_wp_element_namespaceObject.useRef)(new AbortController());
  var _wp = wp,
    apiFetch = _wp.apiFetch;
  var handleJsonDataDownload = function handleJsonDataDownload(resultData) {
    // Create a blob with the JSON data
    var jsonData = JSON.stringify(resultData, null, 2);
    var blob = new Blob([jsonData], {
      type: 'application/json'
    });

    // Create download link and trigger click
    var downloadUrl = URL.createObjectURL(blob);
    var date = new Date().toISOString().replace(':', '-').split('.')[0];
    var link = document.createElement('a');
    link.href = downloadUrl;
    link.download = "publishpress-future-backup-".concat(date, ".json");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    // Clean up the URL object
    URL.revokeObjectURL(downloadUrl);
  };
  var handleExport = /*#__PURE__*/function () {
    var _ref2 = export_asyncToGenerator(/*#__PURE__*/export_regeneratorRuntime().mark(function _callee() {
      var controller, signal, _dispatch, createSuccessNotice, createErrorNotice;
      return export_regeneratorRuntime().wrap(function _callee$(_context) {
        while (1) switch (_context.prev = _context.next) {
          case 0:
            setIsExporting(true);
            controller = apiRequestControllerRef.current;
            if (controller) {
              controller.abort();
            }
            apiRequestControllerRef.current = new AbortController();
            signal = apiRequestControllerRef.current.signal;
            _dispatch = (0,external_wp_data_namespaceObject.dispatch)('core/notices'), createSuccessNotice = _dispatch.createSuccessNotice, createErrorNotice = _dispatch.createErrorNotice;
            apiFetch({
              path: (0,external_wp_url_namespaceObject.addQueryArgs)(apiUrl),
              method: 'POST',
              data: {
                exportActionWorkflows: exportActionWorkflows,
                exportActionSettings: exportActionSettings,
                workflows: workflows,
                settings: settings
              },
              signal: signal
            }).then(function (result) {
              setIsExporting(false);
              handleJsonDataDownload(result.data);
              createSuccessNotice(successNotice, {
                type: 'snackbar',
                isDismissible: true,
                actions: [{
                  label: (0,external_wp_i18n_namespaceObject.__)('Download', 'post-expirator'),
                  onClick: function onClick() {
                    handleJsonDataDownload(result.data);
                  }
                }],
                icon: /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Dashicon, {
                  icon: "yes"
                }),
                autoDismiss: true,
                explicitDismiss: true
              });
            }).catch(function (error) {
              if (error.name === 'AbortError') {
                return;
              }
              createErrorNotice(errorNotice, {
                type: 'snackbar',
                isDismissible: true,
                actions: [],
                icon: /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Dashicon, {
                  icon: "no"
                }),
                autoDismiss: true,
                explicitDismiss: true
              });
              setIsExporting(false);
            });
          case 7:
          case "end":
            return _context.stop();
        }
      }, _callee);
    }));
    return function handleExport() {
      return _ref2.apply(this, arguments);
    };
  }();
  var handleExportCancel = function handleExportCancel() {
    var controller = apiRequestControllerRef.current;
    if (controller) {
      controller.abort();
    }
  };
  return {
    handleExport: handleExport,
    handleExportCancel: handleExportCancel,
    isExporting: isExporting
  };
};
/* harmony default export */ const hooks_export = ((/* unused pure expression or super */ null && (useExport)));
;// ./assets/jsx/backup-panel/components/tabs-content/export.jsx
function tabs_content_export_slicedToArray(r, e) { return tabs_content_export_arrayWithHoles(r) || tabs_content_export_iterableToArrayLimit(r, e) || tabs_content_export_unsupportedIterableToArray(r, e) || tabs_content_export_nonIterableRest(); }
function tabs_content_export_nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function tabs_content_export_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return tabs_content_export_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? tabs_content_export_arrayLikeToArray(r, a) : void 0; } }
function tabs_content_export_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function tabs_content_export_iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function tabs_content_export_arrayWithHoles(r) { if (Array.isArray(r)) return r; }




var _wp = wp,
  apiFetch = _wp.apiFetch;



var ExportTab = function ExportTab() {
  var _useState = (0,external_wp_element_namespaceObject.useState)(true),
    _useState2 = tabs_content_export_slicedToArray(_useState, 2),
    exportActionWorkflows = _useState2[0],
    setExportActionWorkflows = _useState2[1];
  var _useState3 = (0,external_wp_element_namespaceObject.useState)(true),
    _useState4 = tabs_content_export_slicedToArray(_useState3, 2),
    exportActionSettings = _useState4[0],
    setExportActionSettings = _useState4[1];
  var _useState5 = (0,external_wp_element_namespaceObject.useState)(false),
    _useState6 = tabs_content_export_slicedToArray(_useState5, 2),
    isLoadingWorkflows = _useState6[0],
    setIsLoadingWorkflows = _useState6[1];
  var _useState7 = (0,external_wp_element_namespaceObject.useState)([]),
    _useState8 = tabs_content_export_slicedToArray(_useState7, 2),
    workflows = _useState8[0],
    setWorkflows = _useState8[1];
  var _useState9 = (0,external_wp_element_namespaceObject.useState)([]),
    _useState0 = tabs_content_export_slicedToArray(_useState9, 2),
    selectedWorkflows = _useState0[0],
    setSelectedWorkflows = _useState0[1];
  var _useState1 = (0,external_wp_element_namespaceObject.useState)(['postTypesDefaults', 'general', 'notifications', 'display', 'admin', 'advanced']),
    _useState10 = tabs_content_export_slicedToArray(_useState1, 2),
    selectedSettings = _useState10[0],
    setSelectedSettings = _useState10[1];
  var settingsOptions = [{
    title: (0,external_wp_i18n_namespaceObject.__)('Post Types', 'post-expirator'),
    id: 'postTypesDefaults'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('General', 'post-expirator'),
    id: 'general'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('Notifications', 'post-expirator'),
    id: 'notifications'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('Display', 'post-expirator'),
    id: 'display'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('Admin', 'post-expirator'),
    id: 'admin'
  }, {
    title: (0,external_wp_i18n_namespaceObject.__)('Advanced', 'post-expirator'),
    id: 'advanced'
  }];
  var _useExport = useExport({
      apiUrl: (0,external_wp_url_namespaceObject.addQueryArgs)("publishpress-future/v1/backup/export"),
      exportActionWorkflows: exportActionWorkflows,
      exportActionSettings: exportActionSettings,
      workflows: selectedWorkflows,
      settings: selectedSettings,
      successNotice: (0,external_wp_i18n_namespaceObject.__)('Settings exported successfully.', 'post-expirator'),
      errorNotice: (0,external_wp_i18n_namespaceObject.__)('Failed to export settings.', 'post-expirator')
    }),
    handleExport = _useExport.handleExport,
    handleExportCancel = _useExport.handleExportCancel,
    isExporting = _useExport.isExporting;
  (0,external_wp_element_namespaceObject.useEffect)(function () {
    setIsLoadingWorkflows(true);
    apiFetch({
      path: (0,external_wp_url_namespaceObject.addQueryArgs)("publishpress-future/v1/backup/workflows")
    }).then(function (result) {
      setWorkflows(result.workflows);
      setSelectedWorkflows(result.workflows.map(function (workflow) {
        return workflow.id;
      }));
      setIsLoadingWorkflows(false);
    });
  }, []);
  return /*#__PURE__*/React.createElement(SettingsTab, {
    title: (0,external_wp_i18n_namespaceObject.__)('Export', 'post-expirator'),
    description: (0,external_wp_i18n_namespaceObject.__)('Export the plugin settings and workflows to a .json file. This file can be imported later to restore the data or migrate to another site.', 'post-expirator')
  }, /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.__experimentalVStack, {
    className: "pe-settings-tab__export"
  }, /*#__PURE__*/React.createElement(SettingsList, {
    items: workflows,
    label: (0,external_wp_i18n_namespaceObject.__)('Action Workflows', 'post-expirator'),
    isLoading: isLoadingWorkflows,
    checked: exportActionWorkflows,
    onCheckboxChange: function onCheckboxChange(value) {
      return setExportActionWorkflows(value);
    },
    selectedItems: selectedWorkflows,
    onSelectItems: setSelectedWorkflows,
    className: "pe-settings-tab__export-workflows"
  }), /*#__PURE__*/React.createElement(SettingsList, {
    items: settingsOptions,
    label: (0,external_wp_i18n_namespaceObject.__)('Action Settings', 'post-expirator'),
    checked: exportActionSettings,
    onCheckboxChange: function onCheckboxChange(value) {
      return setExportActionSettings(value);
    },
    selectedItems: selectedSettings,
    onSelectItems: setSelectedSettings,
    className: "pe-settings-tab__export-settings"
  })), (exportActionWorkflows || exportActionSettings) && /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Button, {
    isPrimary: true,
    onClick: handleExport,
    isBusy: isExporting,
    disabled: isExporting
  }, isExporting ? (0,external_wp_i18n_namespaceObject.__)('Exporting...', 'post-expirator') : (0,external_wp_i18n_namespaceObject.__)('Export', 'post-expirator')), isExporting && /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.Button, {
    isLink: true,
    onClick: handleExportCancel,
    className: "pe-settings-tab__export-cancel-button"
  }, (0,external_wp_i18n_namespaceObject.__)('Cancel', 'post-expirator')));
};
/* harmony default export */ const tabs_content_export = (ExportTab);
;// ./assets/jsx/backup-panel/components/backup-panel.jsx
function backup_panel_slicedToArray(r, e) { return backup_panel_arrayWithHoles(r) || backup_panel_iterableToArrayLimit(r, e) || backup_panel_unsupportedIterableToArray(r, e) || backup_panel_nonIterableRest(); }
function backup_panel_nonIterableRest() { throw new TypeError("Invalid attempt to destructure non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); }
function backup_panel_unsupportedIterableToArray(r, a) { if (r) { if ("string" == typeof r) return backup_panel_arrayLikeToArray(r, a); var t = {}.toString.call(r).slice(8, -1); return "Object" === t && r.constructor && (t = r.constructor.name), "Map" === t || "Set" === t ? Array.from(r) : "Arguments" === t || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(t) ? backup_panel_arrayLikeToArray(r, a) : void 0; } }
function backup_panel_arrayLikeToArray(r, a) { (null == a || a > r.length) && (a = r.length); for (var e = 0, n = Array(a); e < a; e++) n[e] = r[e]; return n; }
function backup_panel_iterableToArrayLimit(r, l) { var t = null == r ? null : "undefined" != typeof Symbol && r[Symbol.iterator] || r["@@iterator"]; if (null != t) { var e, n, i, u, a = [], f = !0, o = !1; try { if (i = (t = t.call(r)).next, 0 === l) { if (Object(t) !== t) return; f = !1; } else for (; !(f = (e = i.call(t)).done) && (a.push(e.value), a.length !== l); f = !0); } catch (r) { o = !0, n = r; } finally { try { if (!f && null != t.return && (u = t.return(), Object(u) !== u)) return; } finally { if (o) throw n; } } return a; } }
function backup_panel_arrayWithHoles(r) { if (Array.isArray(r)) return r; }






var tabs = [{
  label: (0,external_wp_i18n_namespaceObject.__)('Export', 'post-expirator'),
  value: 'export'
}, {
  label: (0,external_wp_i18n_namespaceObject.__)('Import', 'post-expirator'),
  value: 'import'
}];

/**
 * Renders the export/import notices from the core/notices store. Snackbar
 * announces each notice through wp.a11y when it appears.
 */
var BackupNotices = function BackupNotices() {
  var notices = (0,external_wp_data_namespaceObject.useSelect)(function (select) {
    return select('core/notices').getNotices();
  }, []);
  var _useDispatch = (0,external_wp_data_namespaceObject.useDispatch)('core/notices'),
    removeNotice = _useDispatch.removeNotice;
  var snackbarNotices = (notices || []).filter(function (notice) {
    return notice.type === 'snackbar';
  });
  return /*#__PURE__*/React.createElement(external_wp_components_namespaceObject.SnackbarList, {
    notices: snackbarNotices,
    className: "pe-settings-tab__snackbar-list",
    onRemove: function onRemove(noticeId) {
      return removeNotice(noticeId);
    }
  });
};
var BackupPanel = function BackupPanel() {
  var _useState = (0,external_wp_element_namespaceObject.useState)(),
    _useState2 = backup_panel_slicedToArray(_useState, 2),
    activeTab = _useState2[0],
    setActiveTab = _useState2[1];
  var getTabFromUrl = function getTabFromUrl() {
    var url = new URL(window.location.href);
    var tab = url.searchParams.get('tab');
    if (tab && tabs.some(function (t) {
      return t.value === tab;
    })) {
      return tab;
    }
    return tabs[0].value;
  };
  (0,external_wp_element_namespaceObject.useEffect)(function () {
    var tab = getTabFromUrl();
    setActiveTab(tab);
  }, []);
  if (!activeTab) {
    return null;
  }
  var content = null;
  if (activeTab === 'import') {
    content = /*#__PURE__*/React.createElement(tabs_content_import, null);
  }
  if (activeTab === 'export') {
    content = /*#__PURE__*/React.createElement(tabs_content_export, null);
  }
  return /*#__PURE__*/React.createElement(React.Fragment, null, content, /*#__PURE__*/React.createElement(BackupNotices, null));
};
/* harmony default export */ const backup_panel = (BackupPanel);
// EXTERNAL MODULE: ./node_modules/css-loader/dist/cjs.js!./node_modules/postcss-loader/dist/cjs.js!./assets/jsx/backup-panel/css/general.css
var general = __webpack_require__(4337);
;// ./assets/jsx/backup-panel/css/general.css

      
      
      
      
      
      
      
      
      

var general_options = {};

general_options.styleTagTransform = (styleTagTransform_default());
general_options.setAttributes = (setAttributesWithoutAttributes_default());
general_options.insert = insertBySelector_default().bind(null, "head");
general_options.domAPI = (styleDomAPI_default());
general_options.insertStyleElement = (insertStyleElement_default());

var general_update = injectStylesIntoStyleTag_default()(general/* default */.A, general_options);




       /* harmony default export */ const css_general = (general/* default */.A && general/* default */.A.locals ? general/* default */.A.locals : undefined);

;// ./assets/jsx/backup-panel/index.jsx



var container = document.getElementById("backup-panel");
if (container) {
  var component = /*#__PURE__*/React.createElement(backup_panel, null);
  (0,external_wp_element_namespaceObject.createRoot)(container).render(component);
}
/******/ })()
;
//# sourceMappingURL=backupPanel.js.map