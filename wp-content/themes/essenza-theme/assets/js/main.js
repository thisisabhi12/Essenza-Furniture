/**
 * Essenza Furniture Luxury Theme - Main JavaScript Controller
 * Handles off-canvas cart interactions, WooCommerce AJAX hooks, and drawer animations.
 */

(function($) {
    'use strict';

    const EssenzaTheme = {
        init: function() {
            this.cacheDOM();
            this.bindEvents();
        },

        cacheDOM: function() {
            this.$body = $('body');
            this.$cartToggle = $('#essenza-cart-toggle');
            this.$cartDrawer = $('#essenza-cart-drawer');
            this.$drawerBackdrop = $('#essenza-drawer-backdrop');
            this.$drawerClose = $('#essenza-drawer-close');
        },

        bindEvents: function() {
            const self = this;

            // 1. Open drawer on cart toggle click
            this.$cartToggle.on('click', function(e) {
                e.preventDefault();
                self.openDrawer();
            });

            // 2. Close drawer on close button click
            this.$drawerClose.on('click', function(e) {
                e.preventDefault();
                self.closeDrawer();
            });

            // 3. Close drawer on backdrop click
            this.$drawerBackdrop.on('click', function(e) {
                e.preventDefault();
                self.closeDrawer();
            });

            // 4. Close drawer on ESC key & trap Tab focus inside active modal drawer
            $(document).on('keydown', function(e) {
                if (!self.$cartDrawer.hasClass('is-active')) {
                    return;
                }
                if (e.key === 'Escape') {
                    self.closeDrawer();
                    return;
                }
                if (e.key === 'Tab') {
                    const $focusable = self.$cartDrawer
                        .find('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')
                        .filter(':visible');
                    if (!$focusable.length) {
                        e.preventDefault();
                        return;
                    }
                    const first = $focusable[0];
                    const last  = $focusable[$focusable.length - 1];
                    if (e.shiftKey && document.activeElement === first) {
                        e.preventDefault();
                        last.focus();
                    } else if (!e.shiftKey && document.activeElement === last) {
                        e.preventDefault();
                        first.focus();
                    }
                }
            });

            // 5. AUTO-OPEN DRAWER ON WOOCOMMERCE AJAX "added_to_cart" EVENT
            $(document.body).on('added_to_cart', function(event, fragments, cart_hash, $button) {
                self.openDrawer();
            });

            // 6. Handle mini-cart remove item AJAX
            $(document.body).on('removed_from_cart', function() {
                // WooCommerce automatically refreshes fragments
            });

            // 7. My Account unified auth tab switching
            $(document).on('click', '.auth-tab-btn', function(e) {
                e.preventDefault();
                const $btn = $(this);
                const targetTab = $btn.data('tab');

                $('.auth-tab-btn').removeClass('active').attr('aria-selected', 'false');
                $('.essenza-auth-pane').removeClass('active');

                $btn.addClass('active').attr('aria-selected', 'true');
                $('#pane-' + targetTab).addClass('active');
            });
        },

        openDrawer: function() {
            this.lastFocusedElement = document.activeElement;
            this.$cartDrawer.addClass('is-active');
            this.$drawerBackdrop.addClass('is-active');
            this.$body.css('overflow', 'hidden');
            const self = this;
            setTimeout(function() {
                if (self.$drawerClose.length) {
                    self.$drawerClose.focus();
                } else {
                    self.$cartDrawer.focus();
                }
            }, 50);
        },

        closeDrawer: function() {
            this.$cartDrawer.removeClass('is-active');
            this.$drawerBackdrop.removeClass('is-active');
            this.$body.css('overflow', '');
            if (this.lastFocusedElement && typeof this.lastFocusedElement.focus === 'function') {
                this.lastFocusedElement.focus();
            } else if (this.$cartToggle.length) {
                this.$cartToggle.focus();
            }
            this.lastFocusedElement = null;
        }
    };

    $(document).ready(function() {
        EssenzaTheme.init();
    });

})(jQuery);
