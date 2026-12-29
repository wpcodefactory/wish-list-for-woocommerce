/******/ (() => { // webpackBootstrap
/******/ 	var __webpack_modules__ = ({

/***/ "./src/js/modules/request.js"
/*!***********************************!*\
  !*** ./src/js/modules/request.js ***!
  \***********************************/
() {

/**
 * Sends a request to the shop.
 *
 * A page from a cache can hold a security code that is too old. The shop then refuses the request, so new codes are
 * fetched and the request is sent once more.
 *
 * @version 4.0.0
 * @since   4.0.0
 */

var nonces = null;

/**
 * @param {Object} data Data of the request, with the security code of the page.
 * @param {string} type Which security code the request needs: main, note, qty or order.
 * @returns {Promise} jQuery promise. It fails when the shop cannot be reached or refuses twice.
 */
function request(data) {
  var type = arguments.length > 1 && arguments[1] !== undefined ? arguments[1] : 'main';
  var $ = jQuery;
  var url = alg_wc_wl.ajaxurl;
  var send = function send() {
    return $.post(url, Object.assign({}, data, nonces && nonces[type] ? {
      security: nonces[type]
    } : {}));
  };
  return send().then(null, function (xhr) {
    if (!xhr || 403 !== xhr.status || !alg_wc_wl_ajax.action_refresh_nonce) {
      return $.Deferred().reject(xhr);
    }
    return $.post(url, {
      action: alg_wc_wl_ajax.action_refresh_nonce
    }).then(function (response) {
      if (!response || !response.success) {
        return $.Deferred().reject(xhr);
      }
      nonces = response.data;
      return send();
    });
  });
}

/**
 * Shows the error text of the shop, so that a click never ends in silence.
 */
function showError(response) {
  if (!window.alg_wc_wish_list) {
    return;
  }
  var message = response && response.data && response.data.message ? response.data.message : alg_wc_wl.error_text;
  window.alg_wc_wish_list.show_notification({
    data: {
      message: message,
      action: 'error'
    }
  });
}
window.alg_wc_wl_request = function (data, type) {
  return request(data, type).done(function (response) {
    if (!response || !response.success) {
      showError(response);
    }
  }).fail(function () {
    showError();
  });
};

// Requests of the page itself. They handle their own answer.
window.alg_wc_wl_silent_request = request;

// Notes, quantities and the order of products. The shop answers some of these with an empty text.
window.alg_wc_wl_save_field = function (data, type) {
  return request(data, type).fail(function () {
    showError();
  });
};

/***/ },

/***/ "./src/js/modules lazy recursive ^\\.\\/.*$ referencedExports: init()"
/*!**********************************************************************************!*\
  !*** ./src/js/modules/ lazy ^\.\/.*$ referencedExports: init() namespace object ***!
  \**********************************************************************************/
(module, __unused_webpack_exports, __webpack_require__) {

const map = {
	"./alg-wc-wish-list": [
		"./src/js/modules/alg-wc-wish-list.js",
		[
			"src_js_modules_alg-wc-wish-list_js"
		]
	],
	"./alg-wc-wish-list.js": [
		"./src/js/modules/alg-wc-wish-list.js",
		[
			"src_js_modules_alg-wc-wish-list_js"
		]
	],
	"./iconpicker-manager": [
		"./src/js/modules/iconpicker-manager.js",
		[
			"src_js_modules_iconpicker-manager_js"
		]
	],
	"./iconpicker-manager.js": [
		"./src/js/modules/iconpicker-manager.js",
		[
			"src_js_modules_iconpicker-manager_js"
		]
	],
	"./multi-wishlist": [
		"./src/js/modules/multi-wishlist.js",
		[
			"src_js_modules_multi-wishlist_js"
		]
	],
	"./multi-wishlist.js": [
		"./src/js/modules/multi-wishlist.js",
		[
			"src_js_modules_multi-wishlist_js"
		]
	],
	"./request": [
		"./src/js/modules/request.js",
		[
			"src_js_modules_request_js"
		]
	],
	"./request.js": [
		"./src/js/modules/request.js",
		[
			"src_js_modules_request_js"
		]
	],
	"./social": [
		"./src/js/modules/social.js",
		[
			"src_js_modules_social_js"
		]
	],
	"./social.js": [
		"./src/js/modules/social.js",
		[
			"src_js_modules_social_js"
		]
	],
	"./thumb-btn-positioner": [
		"./src/js/modules/thumb-btn-positioner.js",
		[
			"src_js_modules_thumb-btn-positioner_js"
		]
	],
	"./thumb-btn-positioner.js": [
		"./src/js/modules/thumb-btn-positioner.js",
		[
			"src_js_modules_thumb-btn-positioner_js"
		]
	],
	"./wish-list-counter": [
		"./src/js/modules/wish-list-counter.js",
		[
			"src_js_modules_wish-list-counter_js"
		]
	],
	"./wish-list-counter.js": [
		"./src/js/modules/wish-list-counter.js",
		[
			"src_js_modules_wish-list-counter_js"
		]
	]
};
function webpackAsyncContext(req) {
	try {
		if(!__webpack_require__.o(map, req)) {
			return Promise.resolve().then(() => {
	const e = new Error("Cannot find module '" + req + "'");
	e.code = 'MODULE_NOT_FOUND';
	throw e;
});
		}
	} catch(err) {
		return Promise.reject(err);
	}

	const ids = map[req], id = ids[0];
	return __webpack_require__.e(ids[1][0]).then(() => (__webpack_require__.t(id, 7 | 16)));
}
webpackAsyncContext.keys = () => (Object.keys(map));
webpackAsyncContext.id = "./src/js/modules lazy recursive ^\\.\\/.*$ referencedExports: init()";
module.exports = webpackAsyncContext;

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
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		if (!(moduleId in __webpack_modules__)) {
/******/ 			delete __webpack_module_cache__[moduleId];
/******/ 			var e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/******/ 	// expose the modules object (__webpack_modules__)
/******/ 	__webpack_require__.m = __webpack_modules__;
/******/ 	
/************************************************************************/
/******/ 	/* webpack/runtime/create fake namespace object */
/******/ 	(() => {
/******/ 		var getProto = Object.getPrototypeOf;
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
/******/ 			var def = Object.create(null);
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
/******/ 	// define getter/value functions for harmony exports
/******/ 	__webpack_require__.d = (exports, definition) => {
/******/ 		for(var key in definition) {
/******/ 			if(__webpack_require__.o(definition, key) && !__webpack_require__.o(exports, key)) {
/******/ 				Object.defineProperty(exports, key, { enumerable: true, get: definition[key] });
/******/ 			}
/******/ 		}
/******/ 	};
/******/ 	
/******/ 	/* webpack/runtime/ensure chunk */
/******/ 	__webpack_require__.f = {};
/******/ 	// This file contains only the entry chunk.
/******/ 	// The chunk loading function for additional chunks
/******/ 	__webpack_require__.e = (chunkId) => {
/******/ 		return Promise.all(Object.keys(__webpack_require__.f).reduce((promises, key) => {
/******/ 			__webpack_require__.f[key](chunkId, promises);
/******/ 			return promises;
/******/ 		}, []));
/******/ 	};
/******/ 	
/******/ 	/* webpack/runtime/get javascript chunk filename */
/******/ 	// This function allow to reference async chunks
/******/ 	__webpack_require__.u = (chunkId) => ("js/modules/dev/" + chunkId + "." + {"src_js_modules_alg-wc-wish-list_js":"8c7dd221","src_js_modules_iconpicker-manager_js":"9b7ffc5d","src_js_modules_multi-wishlist_js":"604b3b07","src_js_modules_request_js":"ded24122","src_js_modules_social_js":"92b92015","src_js_modules_thumb-btn-positioner_js":"cc58ff6c","src_js_modules_wish-list-counter_js":"7295eff7"}[chunkId] + ".js");
/******/ 	
/******/ 	/* webpack/runtime/get mini-css chunk filename */
/******/ 	// This function allow to reference all chunks
/******/ 	__webpack_require__.miniCssF = (chunkId) => {
/******/ 		// return url for filenames not based on template
/******/ 		if (chunkId === "frontend") return "css/" + chunkId + ".css";
/******/ 		// return url for filenames based on template
/******/ 		return "css/" + chunkId + ".css";
/******/ 	};
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	__webpack_require__.o = (obj, prop) => (Object.prototype.hasOwnProperty.call(obj, prop));
/******/ 	
/******/ 	/* webpack/runtime/load script */
/******/ 	(() => {
/******/ 		var inProgress = {};
/******/ 		// data-webpack is not used as build has no uniqueName
/******/ 		// loadScript function to load a script via script tag
/******/ 		__webpack_require__.l = (url, done, key, chunkId) => {
/******/ 			if(inProgress[url]) { inProgress[url].push(done); return; }
/******/ 			var script, needAttach;
/******/ 			if(key !== undefined) {
/******/ 				var scripts = document.getElementsByTagName("script");
/******/ 				for(var i = 0; i < scripts.length; i++) {
/******/ 					var s = scripts[i];
/******/ 					if((s.getAttribute("src") == url) && /^(module|(text|application)\/(x-)?(java|ecma)script)?$/i.test(s.type)) { script = s; break; }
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
/******/ 		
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
/******/ 				doneFns?.forEach((fn) => (fn(event)));
/******/ 				script.parentNode?.removeChild(script);
/******/ 				if(prev) return prev(event);
/******/ 			}
/******/ 			var timeout = setTimeout(onScriptComplete.bind(0, 0, { type: 'timeout', target: script }), 120000);
/******/ 			script.onerror = onScriptComplete.bind(0, script.onerror);
/******/ 			script.onload = onScriptComplete.bind(0, script.onload);
/******/ 			needAttach && document.head.appendChild(script);
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/make namespace object */
/******/ 	// define __esModule on exports
/******/ 	__webpack_require__.r = (exports) => (Object.defineProperties(exports, { [Symbol.toStringTag]: { value: 'Module' }, __esModule: { value: true } }));
/******/ 	
/******/ 	/* webpack/runtime/publicPath */
/******/ 	(() => {
/******/ 		var scriptUrl, undoPath = "../";
/******/ 		if (typeof document !== "undefined") {
/******/ 			var currentScript = document.currentScript;
/******/ 			scriptUrl = currentScript && /^script$/i.test(currentScript.tagName) && currentScript.src || (undoPath = "", document.baseURI);
/******/ 		} else if (typeof importScripts !== "undefined") scriptUrl = location + "";
/******/ 		// When supporting browsers where an automatic publicPath is not supported you must specify an output.publicPath manually via configuration
/******/ 		// or pass an empty string ("") and set the __webpack_public_path__ variable from your code to use your own logic.
/******/ 		if (!scriptUrl) throw new Error("Automatic publicPath is not supported in this browser");
/******/ 		__webpack_require__.p = scriptUrl.replace(/^blob:|[?#].*$/g, "").replace(/\/[^/]+$/, "/") + undoPath;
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
/******/ 			"frontend": 0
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
/******/ 							// create error before stack unwound to get useful stacktrace later
/******/ 							var error = new Error();
/******/ 							var loadingEnded = (event) => {
/******/ 								if(__webpack_require__.o(installedChunks, chunkId)) {
/******/ 									installedChunkData = installedChunks[chunkId];
/******/ 									if(installedChunkData !== 0) installedChunks[chunkId] = undefined;
/******/ 									if(installedChunkData) {
/******/ 										var errorType = event && (event.type === 'load' ? 'missing' : event.type);
/******/ 										var realSrc = event?.target?.src;
/******/ 										error.message = 'Loading chunk ' + chunkId + ' failed.\n(' + errorType + ': ' + realSrc + ')';
/******/ 										error.name = 'ChunkLoadError';
/******/ 										error.type = errorType;
/******/ 										error.request = realSrc;
/******/ 										error.event = event;
/******/ 										installedChunkData[1](error);
/******/ 									}
/******/ 								}
/******/ 							};
/******/ 							__webpack_require__.l(__webpack_require__.p + __webpack_require__.u(chunkId), loadingEnded, "chunk-" + chunkId, chunkId);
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
/******/ 			let [chunkIds, moreModules, runtime] = data;
/******/ 			// add "moreModules" to the modules object,
/******/ 			// then flag all "chunkIds" as loaded and fire callback
/******/ 			var moduleId, chunkId;
/******/ 			if(chunkIds.some((id) => (installedChunks[id] !== 0))) {
/******/ 				for(moduleId in moreModules) {
/******/ 					if(__webpack_require__.o(moreModules, moduleId)) {
/******/ 						__webpack_require__.m[moduleId] = moreModules[moduleId];
/******/ 					}
/******/ 				}
/******/ 				if(runtime) var result = runtime(__webpack_require__);
/******/ 			}
/******/ 			if(parentChunkLoadingFunction) parentChunkLoadingFunction(data);
/******/ 			for(chunkId of chunkIds) {
/******/ 				if(__webpack_require__.o(installedChunks, chunkId) && installedChunks[chunkId]) {
/******/ 					installedChunks[chunkId][0]();
/******/ 				}
/******/ 				installedChunks[chunkId] = 0;
/******/ 			}
/******/ 		
/******/ 		}
/******/ 		
/******/ 		var chunkLoadingGlobal = self["webpackChunk"];
/******/ 		if(!Array.isArray(chunkLoadingGlobal)) chunkLoadingGlobal = self["webpackChunk"] = [];
/******/ 		chunkLoadingGlobal.forEach(webpackJsonpCallback.bind(0, 0));
/******/ 		chunkLoadingGlobal.push = webpackJsonpCallback.bind(0, chunkLoadingGlobal.push.bind(chunkLoadingGlobal));
/******/ 	})();
/******/ 	
/************************************************************************/
// This entry needs to be wrapped in an IIFE because it needs to be isolated against other entry modules.
(() => {
/*!****************************!*\
  !*** ./src/js/frontend.js ***!
  \****************************/
/**
 * Wishlist for WooCommerce.
 *
 * @version 3.1.6
 * @since   3.1.6
 * @author  WPFactory
 */

__webpack_require__.p = ALG_WC_WISHLIST_JS_OBJ.plugin_url + "/assets/";

// Loaded with the page itself, because scripts in the page use it.
__webpack_require__(/*! ./modules/request */ "./src/js/modules/request.js");

// Dynamic modules.
var modules = ALG_WC_WISHLIST_JS_OBJ.modules_to_load;
if (modules && modules.length) {
  modules.forEach(function (module) {
    __webpack_require__("./src/js/modules lazy recursive ^\\.\\/.*$ referencedExports: init()")("./".concat(module)).then(function (component) {
      component.init();
    });
  });
}

// Static modules.
var staticModules = ['alg-wc-wish-list', 'social', 'thumb-btn-positioner', 'wish-list-counter'
//'multi-wishlist',
];
staticModules.forEach(function (module_name) {
  __webpack_require__("./src/js/modules lazy recursive ^\\.\\/.*$ referencedExports: init()")("./".concat(module_name)).then(function (component) {
    component.init();
  });
});
})();

// This entry needs to be wrapped in an IIFE because it needs to be isolated against other entry modules.
(() => {
/*!********************************!*\
  !*** ./src/scss/frontend.scss ***!
  \********************************/
// extracted by mini-css-extract-plugin
})();

/******/ })()
;
//# sourceMappingURL=frontend.js.map