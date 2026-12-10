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
            this.initLiveSearch();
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
        },

        initLiveSearch: function() {
            const toggleBtn = document.getElementById('essenza-search-toggle');
            const searchBar = document.getElementById('essenza-search-bar');
            const input     = document.getElementById('essenza-search-input');
            const clearBtn  = document.getElementById('essenza-search-clear');
            const resultsEl = document.getElementById('essenza-search-results');
            const headerEl  = document.getElementById('masthead');
            if (!toggleBtn || !searchBar || !input || !resultsEl) {
                return;
            }

            let debounceTimer = null;
            let activeController = null;

            function escapeHtml(str) {
                return String(str || '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function openSearch() {
                searchBar.hidden = false;
                searchBar.classList.add('is-open');
                toggleBtn.setAttribute('aria-expanded', 'true');
                setTimeout(function() {
                    input.focus();
                }, 40);
            }

            function closeSearch() {
                searchBar.classList.remove('is-open');
                searchBar.hidden = true;
                resultsEl.hidden = true;
                toggleBtn.setAttribute('aria-expanded', 'false');
            }

            function renderResults(payload) {
                const q = payload.query || '';
                const items = Array.isArray(payload.results) ? payload.results : [];
                if (!items.length) {
                    resultsEl.innerHTML = '<div class="essenza-search-empty">No pieces found matching &#8216;' + escapeHtml(q) + '&#8217;. Try searching by category or contact our concierge.</div>';
                    resultsEl.hidden = false;
                    return;
                }

                let html = '<div class="essenza-search-list">';
                items.forEach(function(item) {
                    html += '<a class="essenza-search-item" href="' + escapeHtml(item.url) + '">'
                        + '<span class="essenza-search-thumb-wrap"><img src="' + escapeHtml(item.thumbnail) + '" alt="' + escapeHtml(item.title) + '" loading="lazy" /></span>'
                        + '<span class="essenza-search-item-body">'
                        + '<span class="essenza-search-item-title">' + escapeHtml(item.title) + '</span>'
                        + '<span class="essenza-search-item-meta">'
                        + '<span class="essenza-search-origin origin-' + escapeHtml(item.origin_key) + '">' + escapeHtml(item.origin_label) + '</span>'
                        + (item.sku ? '<span class="essenza-search-sku">' + escapeHtml(item.sku) + '</span>' : '')
                        + '</span>'
                        + '</span>'
                        + '<span class="essenza-search-item-price">' + item.price_html + '</span>'
                        + '</a>';
                });
                html += '</div>';
                html += '<a class="essenza-search-all-link" href="' + escapeHtml(payload.all_url) + '">View all results for &#8216;' + escapeHtml(q) + '&#8217; &rarr;</a>';
                resultsEl.innerHTML = html;
                resultsEl.hidden = false;
            }

            function performSearch(query) {
                if (activeController) {
                    activeController.abort();
                }
                if (typeof AbortController !== 'undefined') {
                    activeController = new AbortController();
                }
                const params = new URLSearchParams({
                    action: 'essenza_live_search',
                    nonce: (window.essenza_params && window.essenza_params.search_nonce) || '',
                    q: query
                });
                resultsEl.innerHTML = '<div class="essenza-search-loading">Searching collection...</div>';
                resultsEl.hidden = false;

                fetch((window.essenza_params && window.essenza_params.ajax_url) || '/wp-admin/admin-ajax.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: params.toString(),
                    signal: activeController ? activeController.signal : undefined
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res && res.success && res.data) {
                        renderResults(res.data);
                    }
                })
                .catch(function(err) {
                    if (err && err.name === 'AbortError') return;
                    resultsEl.hidden = true;
                });
            }

            toggleBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (searchBar.classList.contains('is-open')) {
                    closeSearch();
                } else {
                    openSearch();
                }
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (input.value.trim() !== '') {
                        input.value = '';
                        resultsEl.hidden = true;
                        resultsEl.innerHTML = '';
                        input.focus();
                    } else {
                        closeSearch();
                        toggleBtn.focus();
                    }
                });
            }

            input.addEventListener('input', function() {
                const q = input.value.trim();
                clearTimeout(debounceTimer);
                if (q.length < 2) {
                    resultsEl.hidden = true;
                    resultsEl.innerHTML = '';
                    return;
                }
                debounceTimer = setTimeout(function() {
                    performSearch(q);
                }, 250);
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && searchBar.classList.contains('is-open')) {
                    closeSearch();
                    toggleBtn.focus();
                }
            });

            document.addEventListener('click', function(e) {
                if (searchBar.classList.contains('is-open') && headerEl && !headerEl.contains(e.target)) {
                    closeSearch();
                }
            });
        }
    };

    $(document).ready(function() {
        EssenzaTheme.init();
    });

})(jQuery);
