(Array.isArray(self["webpackChunk"]) ? self["webpackChunk"] : (self["webpackChunk"] = [])).push([["src_js_modules_alg-wc-wish-list_js"],{

/***/ "./src/js/modules/alg-wc-wish-list.js"
/*!********************************************!*\
  !*** ./src/js/modules/alg-wc-wish-list.js ***!
  \********************************************/
(module) {

/**
 * @summary Main JS of Wish list for WooCommerce plugin.
 *
 * This js is mainly responsible for adding / removing WooCommerce product items from Wish list through Ajax,
 * and to show a notification to user when Ajax response is complete.
 *
 * @version   3.4.9
 * @since     1.0.0
 * @requires  jQuery.js
 */

alg_wc_wl_get_toggle_wishlist_item_data = function alg_wc_wl_get_toggle_wishlist_item_data(clicked_btn) {
  data = {
    action: alg_wc_wl_ajax.action_toggle_item,
    security: alg_wc_wl_ajax.nonce,
    alg_wc_wl_item_id: clicked_btn.attr('data-item_id'),
    wtab_id: clicked_btn.attr('data-wtab_id')
  };
  return data;
};
var alg_wc_wish_list = {};
alg_wc_wish_list = {
  /**
   * Initiate
   */
  init: function init() {
    var toggle_item_events_str = this.isTouchScreen() ? alg_wc_wl_ajax.toggle_item_events.touchscreen.join(' ') : alg_wc_wl_ajax.toggle_item_events["default"].join(' ');
    jQuery(document.body).on(toggle_item_events_str, alg_wc_wl_toggle_btn.btn_class, this.toggle_wishlist_item);
    this.setup_keyboard(toggle_item_events_str.split(' ')[0]);
    this.handle_item_removal_from_wishlist_page();
    this.setupRemoveAllButton();
    this.setup_izitoast();
    var toggle_item_return = this.get_notification_option('toggle_item_return');
    if (toggle_item_return) {
      alg_wc_wish_list.show_notification(toggle_item_return);
    }
    jQuery("body").on('alg_wc_wl_toggle_wl_item', this.removeItemFromDomOnThumbBtnClick);
    jQuery("body").on('alg_wc_wl_copied_to_clipboard', this.notify_on_copy_to_clipboard);
    jQuery('body').trigger({
      type: 'alg_wc_wish_list_init',
      obj: this
    });
  },
  isTouchScreen: function isTouchScreen() {
    return window.matchMedia("(pointer: coarse)").matches;
  },
  setupRemoveAllButton: function setupRemoveAllButton() {
    var remove_btn_selector = '.alg-wc-wl-remove-all';
    var toggle_item_events_str = this.isTouchScreen() ? alg_wc_wl_ajax.toggle_item_events.touchscreen.join(' ') : alg_wc_wl_ajax.toggle_item_events["default"].join(' ');
    // Remove items via ajax
    jQuery(document.body).on(toggle_item_events_str, remove_btn_selector, function () {
      var this_btn = jQuery(this);
      var data = {
        action: alg_wc_wl_ajax.action_remove_all,
        security: alg_wc_wl_ajax.nonce
      };
      if (!this_btn.hasClass('loading')) {
        this_btn.addClass('loading');
      }
      window.alg_wc_wl_request(data).done(function (response) {
        var notificationObj = {
          data: {
            message: alg_wc_wl.all_removed_text,
            action: 'removed'
          }
        };
        if (response.success) {
          alg_wc_wish_list.show_notification(notificationObj);
        }
        jQuery("body").trigger({
          type: "alg_wc_wl_remove_all",
          target: this_btn,
          response: response
        });
        this_btn.removeClass('loading');
      }).fail(function () {
        this_btn.removeClass('loading');
      });
    });
    // Remove wish list items from DOM
    jQuery("body").on('alg_wc_wl_remove_all', function (e) {
      if (e.response.success) {
        if (jQuery('.alg-wc-wl-view-table').length) {
          jQuery('.alg-wc-wl-view-table').remove();
          jQuery('.alg-wc-wl-empty-wishlist').show();
          jQuery('.alg-wc-wl-social').remove();
        }
      }
    });
    // Removes items from wish list on DOM only
    jQuery("body").on('alg_wc_wl_remove_all', function (e) {
      if (e.response.success) {
        jQuery('.alg-wc-wl-toggle-btn,.alg-wc-wl-thumb-btn').removeClass('remove').addClass('add');
        alg_wc_wish_list.update_button_state(jQuery('.alg-wc-wl-toggle-btn,.alg-wc-wl-thumb-btn'));
      }
    });
    // Auto hide (Removes own button)
    jQuery("body").on('alg_wc_wl_remove_all', function (e) {
      if (e.response.success) {
        var attr = e.target.attr('data-auto_hide');
        if (typeof attr !== 'undefined' && attr !== false && attr !== 'false') {
          e.target.remove();
        }
      }
    });
  },
  notify_on_copy_to_clipboard: function notify_on_copy_to_clipboard(link) {
    alg_wc_wish_list.show_notification({
      data: {
        message: alg_wc_wish_list.get_notification_option('copied_message'),
        icon: alg_wc_wl.fa_icons.copy
      }
    });
  },
  removeItemFromDomOnThumbBtnClick: function removeItemFromDomOnThumbBtnClick(e) {
    if (e.response.success && jQuery(e.target).hasClass('is_wish_list') && jQuery(e.target).hasClass('wish_list_wc_template')) {
      var item_removed = jQuery(e.target).closest('.product');
      item_removed.remove();
      jQuery("body").trigger({
        type: "alg_wc_wl_remove_item",
        item_id: e.target.attr('data-item_id'),
        target: e.target,
        removed_item: item_removed
      });
    }
  },
  /**
   * Get cookie.
   * @param cname
   * @returns {*}
   */
  get_cookie: function get_cookie(cname) {
    var name = cname + "=";
    var decodedCookie = decodeURIComponent(document.cookie);
    var ca = decodedCookie.split(';');
    for (var i = 0; i < ca.length; i++) {
      var c = ca[i];
      while (c.charAt(0) == ' ') {
        c = c.substring(1);
      }
      if (c.indexOf(name) == 0) {
        return c.substring(name.length, c.length);
      }
    }
    return "";
  },
  /**
   * Handle Item removal from wish list page.
   *
   * Here the item is removed from DOM only.
   * The real thing happens through ajax on function toggle_wishlist_item()
   */
  handle_item_removal_from_wishlist_page: function handle_item_removal_from_wishlist_page() {
    jQuery("body").on('alg_wc_wl_toggle_wl_item alg_wc_wl_item_moved', function (e) {
      if (e.response.success) {
        if (jQuery('.alg-wc-wl-view-table').length) {
          // Only the row of a product in the list. A button elsewhere on the page can be in another table.
          e.target.closest('.alg-wc-wl-view-table tbody tr').remove();
        }
        if (jQuery('.alg-wc-wl-view-table').length && jQuery('.alg-wc-wl-view-table tbody tr').length == 0) {
          jQuery('.alg-wc-wl-view-table').remove();
          jQuery('.alg-wc-wl-empty-wishlist').show();
          jQuery('.alg-wc-wl-social').remove();
        }
      }
    });
  },
  /**
   * Convert a string to Boolean.
   *
   * It handles 'True' and 'False' Strings written as Lowercase or Uppercase.
   * It also detects '0' and '1' Strings
   */
  convertToBoolean: function convertToBoolean(variable) {
    if (typeof variable === 'string' || variable instanceof String) {
      variable = variable.toLowerCase();
    }
    return Boolean(variable == true | variable === 'true');
  },
  /**
   * Toggle wish list item.
   * If it is already in wish list, it is removed or else it is added
   */
  toggle_wishlist_item: function toggle_wishlist_item() {
    var btns_with_same_item_id = jQuery(alg_wc_wl_toggle_btn.btn_class + '[data-item_id="' + jQuery(this).attr('data-item_id') + '"]');
    var this_btn = jQuery(this);
    var data = alg_wc_wl_get_toggle_wishlist_item_data(this_btn);

    // With named lists the other buttons open a window to choose the lists.
    var opens_window = alg_wc_wl_ajax.is_multiple_wishlist_enabled === 'yes' && alg_wc_wl_ajax.allow_unlogged_user_add_remove !== 'no' && !this_btn.hasClass('alg-wc-wl-remove-item-from-wl');
    if (!opens_window) {
      if (!this_btn.hasClass('loading')) {
        this_btn.addClass('loading');
        window.alg_wc_wl_silent_request(data).done(function (response) {
          if (response.success) {
            btns_with_same_item_id.removeClass('remove add');
            if (response.data.action === 'removed') {
              btns_with_same_item_id.addClass('add');
            } else if (response.data.action === 'added') {
              btns_with_same_item_id.addClass('remove');
            }
            alg_wc_wish_list.update_button_state(btns_with_same_item_id);
          }
          jQuery("body").trigger({
            type: "alg_wc_wl_toggle_wl_item",
            item_id: this_btn.attr('data-item_id'),
            target: this_btn,
            response: response
          });
          alg_wc_wish_list.show_notification(response);
          this_btn.removeClass('loading');
        }).fail(function () {
          this_btn.removeClass('loading');
          alg_wc_wish_list.show_notification({
            data: {
              message: alg_wc_wl.error_text,
              action: 'error'
            }
          });
        });
      }
    }
  },
  /**
   * Hearts are not real buttons, so the keyboard needs some help.
   *
   * @param {string} toggle_event Event that adds or removes a product.
   */
  setup_keyboard: function setup_keyboard(toggle_event) {
    jQuery(document.body).on('keydown', alg_wc_wl_toggle_btn.btn_class + '[role="button"]', function (e) {
      if ('Enter' === e.key || ' ' === e.key) {
        e.preventDefault();
        jQuery(this).trigger(toggle_event || 'click');
      }
    });
  },
  /**
   * Tells screen readers if the product is in the wishlist.
   */
  update_button_state: function update_button_state(btns) {
    btns.filter('[aria-pressed]').each(function () {
      jQuery(this).attr('aria-pressed', jQuery(this).hasClass('remove') ? 'true' : 'false');
    });
  },
  /**
   * Detect if user is browsing with a mobile.
   * @returns {boolean}
   */
  is_mobile: function is_mobile() {
    if (window.innerWidth <= 800 || window.innerHeight <= 600) {
      return true;
    } else {
      return false;
    }
  },
  /**
   * Get notification options dynamically through the object called 'alg_wc_wl_notification'.
   *
   * @param option
   * @param default_opt
   * @returns {*}
   */
  get_notification_option: function get_notification_option(option, default_opt) {
    var result = null;
    if (typeof default_opt !== "undefined") {
      result = default_opt;
    }
    if (typeof alg_wc_wl_notification !== 'undefined') {
      if (alg_wc_wl_notification.hasOwnProperty(option) && !jQuery.isEmptyObject(alg_wc_wl_notification[option])) {
        result = alg_wc_wl_notification[option];
      }
    }
    return result;
  },
  /**
   * Get notification icon.
   *
   * @param response
   * @returns {string}
   */
  get_notification_icon: function get_notification_icon(response) {
    var icon = 'fas fa-heart';
    switch (response.data.action) {
      case 'added':
        icon = alg_wc_wish_list.get_notification_option('icon_add', 'fas fa-heart');
        break;
      case 'removed':
        icon = alg_wc_wish_list.get_notification_option('icon_remove', 'far fa-heart');
        break;
      case 'error':
        icon = alg_wc_wish_list.get_notification_option('icon_error', 'fas fa-exclamation-circle');
        break;
      default:
        if (response.data.icon !== 'undefined') {
          icon = response.data.icon;
        }
    }
    return icon;
  },
  /**
   * Show notification.
   *
   * @param response
   */
  show_notification: function show_notification(response) {
    var can_show_notification = false;
    if (alg_wc_wish_list.convertToBoolean(alg_wc_wish_list.get_notification_option('mobile')) && alg_wc_wish_list.is_mobile()) {
      can_show_notification = true;
    } else if (alg_wc_wish_list.convertToBoolean(alg_wc_wish_list.get_notification_option('desktop')) && !alg_wc_wish_list.is_mobile()) {
      can_show_notification = true;
    }
    if (can_show_notification) {
      iziToast.destroy();
      iziToast.show({
        message: response.data.message,
        icon: alg_wc_wish_list.get_notification_icon(response)
      });
    }
  },
  /**
   * Setups Izitoast with default options.
   */
  setup_izitoast: function setup_izitoast() {
    this.setup_notification_to_close_on_esc();
    var settings = {
      resetOnHover: true,
      drag: false,
      layout: 2,
      theme: 'dark',
      timeout: alg_wc_wish_list.get_notification_option('timeout', 0),
      backgroundColor: '#000000',
      progressBar: alg_wc_wish_list.convertToBoolean(alg_wc_wish_list.get_notification_option('progressBar', true)),
      position: alg_wc_wish_list.get_notification_option('position', 'center'),
      // bottomRight, bottomLeft, topRight, topLeft, topCenter, bottomCenter
      progressBarColor: 'rgb(255, 255, 255)',
      "class": 'alg-wc-wl-izitoast',
      onClose: function onClose(instance, toast, closedBy) {
        jQuery("body").trigger({
          type: "alg_wc_wl_notification_close",
          message: jQuery(toast).find('p.slideIn')
        });
      }
    };

    // Handle ok button to close notification
    if (alg_wc_wish_list.convertToBoolean(alg_wc_wish_list.get_notification_option('ok_button', false))) {
      settings.buttons = [['<button>OK</button>', function (instance, toast) {
        instance.hide({}, toast);
      }]];
    }
    iziToast.settings(settings);
  },
  /**
   * Setups izitoast to close on esc.
   */
  setup_notification_to_close_on_esc: function setup_notification_to_close_on_esc() {
    jQuery(document).keyup(function (e) {
      if (e.keyCode == 27) {
        if (jQuery('.iziToast').length > 0) {
          iziToast.hide({}, '.iziToast');
        }
      }
    });
  }
};
var wishListMain = {
  init: function init() {
    jQuery(function ($) {
      alg_wc_wish_list.init();
      window.alg_wc_wish_list = alg_wc_wish_list;
    });
  }
};
module.exports = wishListMain;

/***/ }

}]);
//# sourceMappingURL=src_js_modules_alg-wc-wish-list_js.8c7dd221.js.map