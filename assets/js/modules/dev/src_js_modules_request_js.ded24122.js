(Array.isArray(self["webpackChunk"]) ? self["webpackChunk"] : (self["webpackChunk"] = [])).push([["src_js_modules_request_js"],{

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

/***/ }

}]);
//# sourceMappingURL=src_js_modules_request_js.ded24122.js.map