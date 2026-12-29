"use strict";
(Array.isArray(self["webpackChunk"]) ? self["webpackChunk"] : (self["webpackChunk"] = [])).push([["src_js_modules_multi-wishlist_js"],{

/***/ "./src/js/modules/multi-wishlist.js"
/*!******************************************!*\
  !*** ./src/js/modules/multi-wishlist.js ***!
  \******************************************/
(module) {



/**
 * Named lists: the window to choose lists, and the tools of a list.
 *
 * @version 4.0.0
 */
var $ = jQuery;

// Button that opened the window. It gets the focus back.
var opener = null;
var multiWishlist = {
  defaults: {
    algwcwishlistmodal: '.js-algwcwishlistmodal',
    algwcwishlistmodalBtn: '.alg-wc-wl-toggle-btn',
    algwcwishlistmodalThumbBtn: '.alg-wc-wl-thumb-btn,.alg-wc-wl-thumb-btn-shortcode-wrapper .alg-wc-wl-btn',
    algwcwishlistmodalBtnClose: '.js-algwcwishlistmodal-btn-close',
    algwcwishlistmodalContainer: '.js-algwcwishlistmodal-container',
    algwcwishlistmodalOverlay: '.js-algwcwishlistmodal-overlay',
    algwcwishlistmodalCreate: '.js-algwcwishlistmodal-btn-create',
    algwcwishlistmodalSaveWishlist: '.js-algwcwishlistmodal-btn-save-wishlist',
    algwcwishlistmodalSave: '.js-algwcwishlistmodal-btn-save',
    algwcwishlistmodalCancel: '.js-algwcwishlistmodal-btn-cancel',
    algwcwishlistmodalForm: '.create-wishlist-form',
    algwcwishlistmodalSelect: '.select-wishlist',
    algwcwishlistContainer: '.algwc-wishlist-collections-wrapper',
    algwcwishlistDeleteWishlist: '.delete-customized-wishlist'
  },
  init: function init(options) {
    this.settings = $.extend({}, this.defaults, options);
    this.bindEvents();
    this.bindListTools();
  },
  isTouchScreen: function isTouchScreen() {
    return window.matchMedia("(pointer: coarse)").matches;
  },
  getText: function getText(name, fallback) {
    return alg_wc_wl_ajax.texts && alg_wc_wl_ajax.texts[name] ? alg_wc_wl_ajax.texts[name] : fallback;
  },
  /**
   * Runs one request at a time for a button.
   */
  request: function request(button, data) {
    button = $(button);
    if (button.hasClass('alg-wc-wl-busy')) {
      return $.Deferred();
    }
    button.addClass('alg-wc-wl-busy');
    return window.alg_wc_wl_request(data).always(function () {
      button.removeClass('alg-wc-wl-busy');
    });
  },
  openFor: function openFor(button) {
    // jQuery's data() remembers the first value. The product of the button changes with the chosen variation.
    $("#wishlist_form_product_id").val($(button).attr('data-item_id'));
    $("input#wishlist_name").val('');
    opener = button;
    this.showSelect();
    this.hideForm();
    $('.copy-wishlist-form').addClass('is-hidden');
    this.openModal();
    this.loadWishlist();
  },
  bindEvents: function bindEvents() {
    var self = this;
    var settings = self.settings;
    var toggleEvents = self.isTouchScreen() ? alg_wc_wl_ajax.toggle_item_events.touchscreen.join(' ') : alg_wc_wl_ajax.toggle_item_events["default"].join(' ');

    // Open modal
    $(document).on('click', settings.algwcwishlistmodalBtn, function () {
      if (alg_wc_wl_ajax.allow_unlogged_user_add_remove !== 'yes') {
        return;
      }
      self.openFor(this);
    });

    // Thumb button
    $(document).on(toggleEvents, settings.algwcwishlistmodalThumbBtn, function () {
      if (alg_wc_wl_ajax.allow_unlogged_user_add_remove !== 'yes') {
        return;
      }
      self.openFor(this);
    });

    // Close modal
    $(document).on('click', settings.algwcwishlistmodalBtnClose, function () {
      self.closeModal();
    });
    $(document).on('click', settings.algwcwishlistmodalContainer, function () {
      self.closeModal();
    });
    $(document).on('keydown', function (event) {
      if (!$(settings.algwcwishlistmodal).hasClass('is-open')) {
        return;
      }
      if ('Escape' === event.key) {
        self.closeModal();
      } else if ('Tab' === event.key) {
        self.keepFocusInside(event);
      }
    });

    // Create wishlist
    $(document).on('click', settings.algwcwishlistmodalCreate, function () {
      self.hideSelect();
      self.showForm();
      $("input#wishlist_name").trigger('focus');
    });
    $(document).on('keydown', 'input#wishlist_name', function (event) {
      if ('Enter' === event.key) {
        event.preventDefault();
        $(settings.algwcwishlistmodalSave).trigger('click');
      }
    });
    $(document).on('click', settings.algwcwishlistmodalCancel, function () {
      self.showSelect();
      self.hideForm();
    });

    // Save new wishlist
    $(document).on('click', settings.algwcwishlistmodalSave, function () {
      var checked = self.getCheckedLists();
      self.request(this, self.getSaveWishlistData()).done(function (response) {
        if (!response.success) return;

        // The new list is made for this product, and earlier choices stay.
        checked.push(String(response.data.index));
        self.showSelect();
        self.hideForm();
        self.loadWishlist(checked);
        $("input#wishlist_name").val('');
      });
    });

    // Save wishlist (add/remove product)
    $(document).on('click', settings.algwcwishlistmodalSaveWishlist, function () {
      var data = self.getSaveMultipleWishlistItemData();
      self.request(this, data).done(function (response) {
        if (!response.success) return;
        var btns = $(alg_wc_wl_toggle_btn.btn_class + '[data-item_id="' + data.item_id + '"]');
        self.closeModal();
        window.alg_wc_wish_list.show_notification(response);
        btns.removeClass('remove add');
        if (response.data.added_or_removed === 'removed') {
          btns.addClass('add');
        } else if (response.data.added_or_removed === 'added') {
          btns.addClass('remove');
        }
        window.alg_wc_wish_list.update_button_state(btns);
        $('body').trigger({
          type: 'alg_wc_wl_lists_saved',
          item_id: data.item_id,
          in_a_list: response.data.added_or_removed === 'added',
          response: response
        });
      });
    });

    // Delete wishlist
    $(document).on('click', settings.algwcwishlistDeleteWishlist, function (event) {
      event.preventDefault();
      if (!window.confirm(self.getText('delete_list', 'Delete this list and everything in it?'))) {
        return;
      }
      self.request(this, self.getDeleteWishlistData($(this))).done(function (response) {
        if (response.success) {
          window.location.href = response.data.redirect_url;
        }
      });
    });

    // Prevent modal click propagation
    $(document).on('click', settings.algwcwishlistmodal, function (event) {
      event.stopPropagation();
    });
  },
  /* =========================
     Tools of a list
  ========================== */

  bindListTools: function bindListTools() {
    var self = this;

    // Rename
    $(document).on('click', '.alg-wc-wl-rename-open', function () {
      var tools = $(this).closest('.alg-wc-wl-list-tools');
      var isOpen = 'true' === $(this).attr('aria-expanded');
      $(this).attr('aria-expanded', isOpen ? 'false' : 'true');
      tools.find('.alg-wc-wl-rename-form').prop('hidden', isOpen);
      if (!isOpen) {
        tools.find('.alg-wc-wl-rename-form input').trigger('focus').trigger('select');
      }
    });
    $(document).on('submit', '.alg-wc-wl-rename-form', function (event) {
      event.preventDefault();
      self.request(this, {
        action: 'alg_wc_wl_rename_list',
        security: alg_wc_wl_ajax.nonce,
        tab_id: $(this).attr('data-tab_id'),
        name: $(this).find('input').val()
      }).done(function (response) {
        if (response.success) {
          window.location.reload();
        }
      });
    });

    // Private or public
    $(document).on('click', '.alg-wc-wl-privacy', function () {
      self.request(this, {
        action: 'alg_wc_wl_set_list_privacy',
        security: alg_wc_wl_ajax.nonce,
        tab_id: $(this).attr('data-tab_id'),
        "private": 'true' === $(this).attr('aria-pressed') ? 0 : 1
      }).done(function (response) {
        if (response.success) {
          window.location.reload();
        }
      });
    });

    // Move
    $(document).on('change', '.alg-wc-wl-move-select', function () {
      var select = $(this);
      if ('' === select.val()) {
        return;
      }
      self.request(this, {
        action: 'alg_wc_wl_move_item',
        security: alg_wc_wl_ajax.nonce,
        item_id: select.attr('data-item_id'),
        from: select.attr('data-tab_id'),
        to: select.val()
      }).done(function (response) {
        if (!response.success) {
          select.val('');
          return;
        }
        window.alg_wc_wish_list.show_notification(response);
        // The page takes the product out of the table, the same way as after a removal.
        $('body').trigger({
          type: 'alg_wc_wl_item_moved',
          item_id: select.attr('data-item_id'),
          target: select,
          response: response
        });
      }).fail(function () {
        select.val('');
      });
    });
  },
  /* =========================
     Data Builders
  ========================== */

  getSaveWishlistData: function getSaveWishlistData() {
    return {
      action: alg_wc_wl_ajax.action_save_wishlist,
      security: alg_wc_wl_ajax.nonce,
      value: $("input#wishlist_name").val()
    };
  },
  getCheckedLists: function getCheckedLists() {
    return $('input.whichlist-check:checkbox:checked').map(function () {
      return $(this).val();
    }).get();
  },
  getSaveMultipleWishlistItemData: function getSaveMultipleWishlistItemData() {
    return {
      action: alg_wc_wl_ajax.action_save_multiple_wishlist,
      security: alg_wc_wl_ajax.nonce,
      value: this.getCheckedLists(),
      item_id: $("#wishlist_form_product_id").val()
    };
  },
  getDeleteWishlistData: function getDeleteWishlistData(el) {
    return {
      action: alg_wc_wl_ajax.action_delete_multiple_wishlist,
      security: alg_wc_wl_ajax.nonce,
      wishlist_tab_id: el.attr('data-wishlist_tab_id'),
      wishlist_page_id: el.attr('data-page')
    };
  },
  /* =========================
     UI Helpers
  ========================== */

  /**
   * @param {Array} checked Lists to tick, instead of the ones that are saved.
   */
  loadWishlist: function loadWishlist(checked) {
    var self = this;
    var container = $(this.settings.algwcwishlistContainer);
    var saveBtn = $(this.settings.algwcwishlistmodalSaveWishlist);
    container.html('<li><i class="loading fas fa-sync-alt fa-spin fa-fw"></i></li>');
    // Saving before the lists are shown would take the product out of all of them.
    saveBtn.prop('disabled', true);
    window.alg_wc_wl_request({
      action: alg_wc_wl_ajax.action_get_multiple_wishlist,
      security: alg_wc_wl_ajax.nonce,
      item_id: $("#wishlist_form_product_id").val()
    }).done(function (response) {
      if (!response.success) {
        self.closeModal();
        return;
      }
      container.html(response.data.list_html);
      if (checked) {
        container.find('input.whichlist-check').each(function () {
          $(this).prop('checked', -1 !== checked.indexOf($(this).val()));
        });
      }
      saveBtn.prop('disabled', false);
    }).fail(function () {
      self.closeModal();
    });
  },
  keepFocusInside: function keepFocusInside(event) {
    var items = $(this.settings.algwcwishlistmodal).find('button, input, a[href], select').filter(':visible:not(:disabled)');
    if (!items.length) {
      return;
    }
    var first = items.get(0);
    var last = items.get(items.length - 1);
    var modal = $(this.settings.algwcwishlistmodal).get(0);
    if (!modal.contains(document.activeElement) || event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      (event.shiftKey ? last : first).focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  },
  show: function show() {
    $(this.settings.algwcwishlistmodal).addClass('is-open');
  },
  hide: function hide() {
    $(this.settings.algwcwishlistmodal).removeClass('is-open');
  },
  showContainer: function showContainer() {
    $(this.settings.algwcwishlistmodalContainer).addClass('is-open');
  },
  hideContainer: function hideContainer() {
    $(this.settings.algwcwishlistmodalContainer).removeClass('is-open');
  },
  showOverlay: function showOverlay() {
    $(this.settings.algwcwishlistmodalOverlay).addClass('is-open');
  },
  hideOverlay: function hideOverlay() {
    $(this.settings.algwcwishlistmodalOverlay).removeClass('is-open');
  },
  showSelect: function showSelect() {
    $(this.settings.algwcwishlistmodalSelect).removeClass('is-hidden');
  },
  hideSelect: function hideSelect() {
    $(this.settings.algwcwishlistmodalSelect).addClass('is-hidden');
  },
  showForm: function showForm() {
    $(this.settings.algwcwishlistmodalForm).removeClass('is-hidden');
  },
  hideForm: function hideForm() {
    $(this.settings.algwcwishlistmodalForm).addClass('is-hidden');
  },
  openModal: function openModal() {
    var self = this;
    setTimeout(function () {
      self.show();
      self.showContainer();
      self.showOverlay();
      $(self.settings.algwcwishlistmodalBtnClose).first().trigger('focus');
    }, 10);
  },
  closeModal: function closeModal() {
    this.hide();
    this.hideContainer();
    this.hideOverlay();
    if (opener && document.contains(opener)) {
      opener.focus({
        preventScroll: true
      });
    }
    opener = null;
  }
};
module.exports = multiWishlist;

/***/ }

}]);
//# sourceMappingURL=src_js_modules_multi-wishlist_js.604b3b07.js.map