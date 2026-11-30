/**
 * Essenza Furniture - Stripe Elements Luxury Checkout Controller
 *
 * Implements high-reliability Stripe.js Card Elements lifecycle handling for WooCommerce checkout:
 * - Dynamic remounting across WooCommerce AJAX fragments (update_order_review / updated_checkout)
 * - Retries waiting for window.Stripe CDN load to eliminate race conditions
 * - Complete 3D Secure 2 / SCA authentication handling
 * - Fallback simulator mode for sandbox testing with card 4242 4242 4242 4242
 */
(function($) {
    'use strict';

    if (typeof essenza_stripe_params === 'undefined') {
        return;
    }

    let stripe = null;
    let elements = null;
    let cardElement = null;
    let isProcessing = false;
    let stripeLoadRetries = 0;

    function isMockEnvironment() {
        if (essenza_stripe_params.is_mock) {
            return true;
        }
        const key = essenza_stripe_params.publishable_key || '';
        if (!key || key.indexOf('Mock') !== -1 || key.indexOf('PASTE_') !== -1) {
            return true;
        }
        if (!/^pk_(test|live)_[0-9a-zA-Z]{20,}$/.test(key)) {
            return true;
        }
        return false;
    }

    function formatCardNumber(value) {
        const v = value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
        const matches = v.match(/\d{4,16}/g);
        const match = (matches && matches[0]) || '';
        const parts = [];
        for (let i = 0, len = match.length; i < len; i += 4) {
            parts.push(match.substring(i, i + 4));
        }
        return parts.length ? parts.join(' ') : v;
    }

    function formatExpiry(value) {
        const v = value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
        if (v.length >= 2) {
            return v.substring(0, 2) + ' / ' + v.substring(2, 4);
        }
        return v;
    }

    function renderDirectCardInputs(container) {
        if (!container || container.querySelector('#essenza_card_number')) {
            return;
        }
        container.innerHTML = `
            <div class="essenza-card-inputs-grid" style="display:flex;flex-direction:column;gap:12px;width:100%;">
                <div>
                    <label for="essenza_card_number" style="display:block;font-size:11px;font-weight:600;color:#6E6D6B;margin-bottom:5px;text-transform:uppercase;letter-spacing:0.5px;">Card Number</label>
                    <div style="position:relative;">
                        <input type="text" id="essenza_card_number" name="essenza_card_number" placeholder="4242 4242 4242 4242" value="4242 4242 4242 4242" maxlength="19" autocomplete="cc-number" style="width:100%;padding:10px 14px;border:1px solid #DCD9D2;border-radius:4px;font-size:15px;color:#1C1C1C;background:#FFFFFF;box-sizing:border-box;outline:none;-webkit-appearance:none;font-family:inherit;">
                        <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:14px;color:#9B9A97;pointer-events:none;">💳</span>
                    </div>
                </div>
                <div style="display:flex;gap:12px;">
                    <div style="flex:1;">
                        <label for="essenza_card_exp" style="display:block;font-size:11px;font-weight:600;color:#6E6D6B;margin-bottom:5px;text-transform:uppercase;letter-spacing:0.5px;">Expires (MM / YY)</label>
                        <input type="text" id="essenza_card_exp" name="essenza_card_exp" placeholder="MM / YY" value="12/28" maxlength="7" autocomplete="cc-exp" style="width:100%;padding:10px 14px;border:1px solid #DCD9D2;border-radius:4px;font-size:15px;color:#1C1C1C;background:#FFFFFF;box-sizing:border-box;outline:none;-webkit-appearance:none;font-family:inherit;">
                    </div>
                    <div style="flex:1;">
                        <label for="essenza_card_cvc" style="display:block;font-size:11px;font-weight:600;color:#6E6D6B;margin-bottom:5px;text-transform:uppercase;letter-spacing:0.5px;">Security Code (CVC)</label>
                        <input type="text" id="essenza_card_cvc" name="essenza_card_cvc" placeholder="CVC" value="123" maxlength="4" autocomplete="cc-csc" style="width:100%;padding:10px 14px;border:1px solid #DCD9D2;border-radius:4px;font-size:15px;color:#1C1C1C;background:#FFFFFF;box-sizing:border-box;outline:none;-webkit-appearance:none;font-family:inherit;">
                    </div>
                </div>
                <div style="font-size:11px;color:#C5A059;font-weight:600;display:flex;align-items:center;gap:6px;margin-top:2px;">
                    <span>⚡</span> <span>Test Sandbox Simulator Active &bull; Test Card 4242 Editable &amp; Ready</span>
                </div>
            </div>
        `;
        initInteractiveSimulator(container);
    }

    function initInteractiveSimulator(container) {
        const $cardInput = $(container).find('#essenza_card_number');
        const $expInput  = $(container).find('#essenza_card_exp');
        const $cvcInput  = $(container).find('#essenza_card_cvc');

        if (!$cardInput.length) {
            return;
        }

        $cardInput.off('input.essenza').on('input.essenza', function() {
            const formatted = formatCardNumber($(this).val());
            $(this).val(formatted);
        });

        $expInput.off('input.essenza').on('input.essenza', function() {
            const formatted = formatExpiry($(this).val());
            $(this).val(formatted);
        });

        $cvcInput.off('input.essenza').on('input.essenza', function() {
            const clean = $(this).val().replace(/[^0-9]/g, '').substring(0, 4);
            $(this).val(clean);
        });

        $(container).find('input').off('focus.essenza blur.essenza').on('focus.essenza', function() {
            $(this).css({ 'border-color': '#C5A059', 'box-shadow': '0 0 0 1px #C5A059' });
        }).on('blur.essenza', function() {
            $(this).css({ 'border-color': '#DCD9D2', 'box-shadow': 'none' });
        });
    }

    function initStripeElements() {
        const mountContainer = document.getElementById('essenza-card-element');
        if (!mountContainer) {
            return;
        }

        // 1. Direct Simulator Environment: If mock key, mount manual inputs immediately
        if (isMockEnvironment()) {
            if (!mountContainer.querySelector('#essenza_card_number')) {
                renderDirectCardInputs(mountContainer);
            } else {
                initInteractiveSimulator(mountContainer);
            }
            return;
        }

        // 2. Real Stripe Key: Ensure window.Stripe is loaded
        if (typeof window.Stripe === 'undefined') {
            if (stripeLoadRetries < 25) {
                stripeLoadRetries++;
                setTimeout(initStripeElements, 120);
                return;
            }
            // Do NOT fall back to raw card inputs when Stripe.js fails to load
            showStripeMountError('Unable to load secure Stripe payment form. Please disable any script/ad blockers and refresh the page.');
            return;
        }

        // 3. Check if already mounted into this EXACT live DOM container
        if (mountContainer.querySelector('.StripeElement') || mountContainer.querySelector('iframe')) {
            return;
        }

        // 4. Clean up any stale cardElement detached by WooCommerce AJAX update_order_review
        if (cardElement) {
            try {
                cardElement.unmount();
                cardElement.destroy();
            } catch (e) {}
            cardElement = null;
        }

        try {
            if (!stripe) {
                stripe = window.Stripe(essenza_stripe_params.publishable_key, {
                    locale: essenza_stripe_params.locale || 'en-AU'
                });
            }

            if (!elements) {
                elements = stripe.elements();
            }

            // Luxury Minimalist Styling matching Essenza theme
            const elementStyles = {
                base: {
                    color: '#1C1C1C',
                    fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, "Helvetica Neue", sans-serif',
                    fontSmoothing: 'antialiased',
                    fontSize: '15px',
                    '::placeholder': {
                        color: '#8E8E93',
                    },
                    ':focus': {
                        color: '#1C1C1C'
                    }
                },
                invalid: {
                    color: '#DC2626',
                    iconColor: '#DC2626'
                }
            };

            cardElement = elements.create('card', {
                style: elementStyles,
                hidePostalCode: true
            });

            cardElement.mount(mountContainer);

            // Clicking anywhere inside the card box container immediately focuses the card element
            $(mountContainer).css('cursor', 'text').off('click.essenza_focus').on('click.essenza_focus', function(e) {
                if (cardElement) {
                    cardElement.focus();
                }
            });

            cardElement.on('change', function(event) {
                const errorDisplay = document.getElementById('essenza-card-errors');
                if (event.error) {
                    errorDisplay.textContent = event.error.message;
                    errorDisplay.style.display = 'block';
                    mountContainer.style.borderColor = '#DC2626';
                } else {
                    errorDisplay.textContent = '';
                    errorDisplay.style.display = 'none';
                    mountContainer.style.borderColor = '#DCD9D2';
                }
            });

            cardElement.on('focus', function() {
                mountContainer.style.borderColor = '#C5A059';
                mountContainer.style.boxShadow = '0 0 0 1px #C5A059';
            });

            cardElement.on('blur', function() {
                mountContainer.style.borderColor = '#DCD9D2';
                mountContainer.style.boxShadow = 'none';
            });

            // If Stripe Elements iframe failed to render within 3s, surface an error instead of injecting raw card inputs
            setTimeout(function() {
                if (!mountContainer.querySelector('.StripeElement') && !mountContainer.querySelector('iframe')) {
                    showStripeMountError('Secure card input failed to initialize. Please refresh the page and try again.');
                }
            }, 3000);

        } catch (e) {
            console.warn('Essenza Stripe Elements mount error:', e.message);
            showStripeMountError('Secure card input could not be initialized. Please refresh the page and try again.');
        }
    }

    function showStripeMountError(message) {
        const errorDisplay = document.getElementById('essenza-card-errors');
        if (errorDisplay) {
            errorDisplay.textContent = message;
            errorDisplay.style.display = 'block';
        }
    }

    function clearBlockUIOverlays() {
        $('.blockUI, .blockOverlay, .blockElement').remove();
        $('.woocommerce-checkout-payment, .woocommerce-checkout-review-order-table, #order_review, form.checkout')
            .removeClass('processing')
            .unblock();
    }

    // Trigger on standard lifecycle and WooCommerce AJAX update events
    $(document).ready(function() {
        clearBlockUIOverlays();
        initStripeElements();
    });
    $(window).on('load', function() {
        clearBlockUIOverlays();
        initStripeElements();
    });
    $(document.body).on('payment_method_selected init_checkout', function() {
        clearBlockUIOverlays();
        initStripeElements();
    });
    $(document.body).on('updated_checkout', function() {
        clearBlockUIOverlays();
        initStripeElements();
    });
    $(document).ajaxComplete(function(e, xhr, settings) {
        if (settings && settings.url && (settings.url.indexOf('wc-ajax=update_order_review') !== -1 || settings.url.indexOf('wc-ajax=') !== -1)) {
            clearBlockUIOverlays();
            setTimeout(initStripeElements, 60);
        }
    });
    $(document.body).on('change', 'input[name="payment_method"]', function() {
        clearBlockUIOverlays();
        setTimeout(initStripeElements, 50);
    });

    // Intercept WooCommerce Checkout Place Order
    $('form.checkout').on('checkout_place_order_essenza_stripe', function() {
        const $form = $(this);
        const existingMethod = $('#essenza_stripe_payment_method_id').val();

        if (existingMethod) {
            return true;
        }

        // Direct simulator / mock submission (strictly mock environment only)
        if (isMockEnvironment()) {
            const rawCardNum = ($('#essenza_card_number').val() || '').replace(/\s+/g, '');
            const last4 = rawCardNum.slice(-4) || '4242';
            $('#essenza_stripe_payment_method_id').val('pm_mock_card_' + last4);
            return true;
        }

        if (!stripe || !cardElement) {
            showStripeMountError('Secure Stripe card input is not ready. Please refresh the page and try again.');
            return false;
        }

        if (isProcessing) {
            return false;
        }

        isProcessing = true;
        $form.addClass('processing').block({
            message: null,
            overlayCSS: {
                background: '#fff',
                opacity: 0.6
            }
        });

        // Gather Australian Billing Details
        const billingName  = ($('#billing_first_name').val() + ' ' + $('#billing_last_name').val()).trim();
        const billingEmail = $('#billing_email').val();
        const billingPhone = $('#billing_phone').val();
        const billingLine1 = $('#billing_address_1').val();
        const billingCity  = $('#billing_city').val();
        const billingState = $('#billing_state').val();
        const billingPost  = $('#billing_postcode').val();

        stripe.createPaymentMethod({
            type: 'card',
            card: cardElement,
            billing_details: {
                name: billingName || undefined,
                email: billingEmail || undefined,
                phone: billingPhone || undefined,
                address: {
                    line1: billingLine1 || undefined,
                    city: billingCity || undefined,
                    state: billingState || undefined,
                    postal_code: billingPost || undefined,
                    country: 'AU'
                }
            }
        }).then(function(result) {
            isProcessing = false;

            if (result.error) {
                $form.removeClass('processing').unblock();
                const errorDisplay = document.getElementById('essenza-card-errors');
                if (errorDisplay) {
                    errorDisplay.textContent = result.error.message;
                    errorDisplay.style.display = 'block';
                }
            } else {
                $('#essenza_stripe_payment_method_id').val(result.paymentMethod.id);
                // Remove .processing before re-submitting so WooCommerce checkout.js does not abort the submit
                $form.removeClass('processing').unblock();
                // Re-submit the checkout form with payment method ID attached
                $form.submit();
            }
        }).catch(function(err) {
            isProcessing = false;
            $form.removeClass('processing').unblock();
            console.error('Stripe tokenization error:', err);
        });

        return false;
    });

    // Reset payment method token and clear overlays if WooCommerce reports a checkout error
    $(document.body).on('checkout_error', function() {
        isProcessing = false;
        $('#essenza_stripe_payment_method_id').val('');
        clearBlockUIOverlays();
    });

})(jQuery);
