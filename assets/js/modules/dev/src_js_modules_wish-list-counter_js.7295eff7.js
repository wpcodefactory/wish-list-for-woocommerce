(Array.isArray(self["webpackChunk"]) ? self["webpackChunk"] : (self["webpackChunk"] = [])).push([["src_js_modules_wish-list-counter_js"],{

/***/ "./src/js/modules/wish-list-counter.js"
/*!*********************************************!*\
  !*** ./src/js/modules/wish-list-counter.js ***!
  \*********************************************/
(module) {

/**
 * Updates wish list counter.
 *
 * @version   3.4.7
 * @since     1.0.0
 * @requires  jQuery.js
 */

var alg_wc_wl_counter = {};
alg_wc_wl_counter = {
  counter_selector: '.alg-wc-wl-counter',
  init: function init() {
    jQuery("body").on('alg_wc_wl_toggle_wl_item alg_wc_wl_remove_all alg_wc_wl_lists_saved', function (e) {
      if (jQuery(alg_wc_wl_counter.counter_selector).length) {
        alg_wc_wl_counter.update_counter();
      }
    });
  },
  /**
   * Updates the counter through Ajax.
   *
   * @version 3.4.7
   */
  update_counter: function update_counter() {
    if (jQuery(alg_wc_wl_counter.counter_selector).length) {
      window.alg_wc_wl_silent_request({
        action: alg_wc_wl_ajax.ajax_action,
        security: alg_wc_wl_ajax.nonce,
        ignore_excluded_items: true
      }).done(function (response) {
        if (response && response.success) {
          var wishlist = response.data.wishlist;
          jQuery(alg_wc_wl_counter.counter_selector).html(Object.keys(wishlist).length);
        }
      });
    }
  }
};
var wishListCounter = {
  init: function init() {
    jQuery(function ($) {
      alg_wc_wl_counter.init();
      $("body").trigger({
        type: "alg_wc_wl_counter",
        obj: alg_wc_wl_counter
      });
    });
  }
};
module.exports = wishListCounter;

/***/ }

}]);
//# sourceMappingURL=src_js_modules_wish-list-counter_js.7295eff7.js.map