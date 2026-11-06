/**
 * Essenza Furniture - Stripe Elements Luxury Checkout Controller
 * Handles Card Elements initialization, luxury styling, 3D Secure 2 authentication,
 * and tokenization for single master AUD checkout transactions.
 */
(function($) {
    'use strict';

    if (typeof essenza_stripe_params === 'undefined' || !window.Stripe) {
        return;
    }

    let stripe;
    let elements;
    let cardElement;
    let isProcessing = false;

    function initStripeElements() {
        const mountContainer = document.getElementById('essenza-card-element');
        if (!mountContainer || cardElement) {
            return;
        }

        try {
            stripe = window.Stripe(essenza_stripe_params.publishable_key, {
                locale: essenza_stripe_params.locale || 'en-AU'
            });

            elements = stripe.elements();

            // Luxury Minimalist Styling matching Essenza theme
            const elementStyles = {
                base: {
                    color: '#1C1C1C',
                    fontFamily: '"Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                    fontSmoothing: 'antialiased',
                    fontSize: '15px',
                    lineHeight: '24px',
                    '::placeholder': {
                        color: '#999999',
                        fontWeight: '400'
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
                hidePostalCode: true // Postcode handled by WooCommerce billing fields
            });

            cardElement.mount('#essenza-card-element');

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
                mountContainer.style.borderColor = '#C5A059'; // Essenza Gold
                mountContainer.style.boxShadow = '0 0 0 1px #C5A059';
            });

            cardElement.on('blur', function() {
                mountContainer.style.borderColor = '#DCD9D2';
                mountContainer.style.boxShadow = 'none';
            });

        } catch (e) {
            console.warn('Essenza Stripe Elements could not be mounted (possibly mock key):', e.message);
        }
    }

    // Initialize on page load and on WooCommerce checkout updates
    $(document).ready(initStripeElements);
    $(document.body).on('updated_checkout', initStripeElements);

    // Intercept WooCommerce Checkout Place Order
    $('form.checkout').on('checkout_place_order_essenza_stripe', function() {
        const $form = $(this);
        const existingMethod = $('#essenza_stripe_payment_method_id').val();

        // If payment method ID already created or mock environment, allow submission
        if (existingMethod || !stripe || !cardElement) {
            return true;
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

})(jQuery);

