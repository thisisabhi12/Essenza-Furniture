<?php
/**
 * Essenza Furniture Pty Ltd - Production-Ready Stripe Payment Gateway
 *
 * Implements a hardened, enterprise-grade Stripe gateway with runtime credential resolution
 * (wp-config.php constants / environment variables), 3D Secure 2 (SCA), Australian compliance,
 * single master AUD settlement, and rich metadata for multi-origin split fulfillment tracking.
 *
 * @package Essenza_Fulfillment
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WC_Gateway_Essenza_Stripe extends WC_Payment_Gateway {

    const GATEWAY_ID = 'essenza_stripe';

    /**
     * Secret API Key
     *
     * @var string
     */
    protected $secret_key;

    /**
     * Publishable API Key
     *
     * @var string
     */
    protected $publishable_key;

    /**
     * Webhook Secret
     *
     * @var string
     */
    protected $webhook_secret;

    /**
     * Constructor
     */
    public function __construct() {
        $this->id                 = self::GATEWAY_ID;
        $this->has_fields         = true;
        $this->method_title       = __( 'Essenza Stripe — Credit/Debit Card & Digital Pay', 'essenza-fulfillment' );
        $this->method_description = __( 'Accept Visa, Mastercard, American Express, Apple Pay, and Google Pay in Australian Dollars (AUD) with bank-grade 3D Secure 2 compliance.', 'essenza-fulfillment' );
        $this->supports           = [
            'products',
            'refunds',
        ];

        // Load configuration and settings
        $this->init_form_fields();
        $this->init_settings();

        $this->title       = $this->get_option( 'title', __( 'Credit / Debit Card & Digital Wallets', 'essenza-fulfillment' ) );
        $this->description = $this->get_option( 'description', __( 'Pay securely using Visa, Mastercard, American Express, Apple Pay or Google Pay. All transactions are authorized in Australian Dollars (AUD) under a single master payment.', 'essenza-fulfillment' ) );
        $this->enabled     = $this->get_option( 'enabled', 'yes' );

        // Runtime credential resolution
        $this->resolve_credentials();

        // Admin Options Save Hook
        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, [ $this, 'process_admin_options' ] );

        // Frontend Scripts Hook
        add_action( 'wp_enqueue_scripts', [ $this, 'payment_scripts' ] );

        // Webhook Endpoint Hook
        add_action( 'woocommerce_api_essenza_stripe_webhook', [ $this, 'handle_webhook' ] );
    }

    /**
     * Check if test mode is enabled
     */
    public function is_test_mode() {
        return 'yes' === $this->get_option( 'testmode', 'yes' );
    }

    /**
     * Resolve API Credentials from wp-config constants, environment variables, or options
     */
    protected function resolve_credentials() {
        $is_test = $this->is_test_mode();

        if ( $is_test ) {
            $this->publishable_key = defined( 'STRIPE_TEST_PUBLISHABLE_KEY' ) && STRIPE_TEST_PUBLISHABLE_KEY
                ? STRIPE_TEST_PUBLISHABLE_KEY
                : ( getenv( 'STRIPE_TEST_PUBLISHABLE_KEY' ) ?: $this->get_option( 'test_publishable_key', '' ) );

            $this->secret_key = defined( 'STRIPE_TEST_SECRET_KEY' ) && STRIPE_TEST_SECRET_KEY
                ? STRIPE_TEST_SECRET_KEY
                : ( getenv( 'STRIPE_TEST_SECRET_KEY' ) ?: $this->get_option( 'test_secret_key', '' ) );
        } else {
            $this->publishable_key = defined( 'STRIPE_LIVE_PUBLISHABLE_KEY' ) && STRIPE_LIVE_PUBLISHABLE_KEY
                ? STRIPE_LIVE_PUBLISHABLE_KEY
                : ( getenv( 'STRIPE_LIVE_PUBLISHABLE_KEY' ) ?: $this->get_option( 'live_publishable_key', '' ) );

            $this->secret_key = defined( 'STRIPE_LIVE_SECRET_KEY' ) && STRIPE_LIVE_SECRET_KEY
                ? STRIPE_LIVE_SECRET_KEY
                : ( getenv( 'STRIPE_LIVE_SECRET_KEY' ) ?: $this->get_option( 'live_secret_key', '' ) );
        }

        $this->webhook_secret = defined( 'STRIPE_WEBHOOK_SECRET' ) && STRIPE_WEBHOOK_SECRET
            ? STRIPE_WEBHOOK_SECRET
            : ( getenv( 'STRIPE_WEBHOOK_SECRET' ) ?: $this->get_option( 'webhook_secret', '' ) );
    }

    public function get_publishable_key() {
        return $this->publishable_key;
    }

    public function get_secret_key() {
        return $this->secret_key;
    }

    public function get_webhook_secret() {
        return $this->webhook_secret;
    }

    /**
     * Check if the gateway is running in mock/simulated sandbox mode
     */
    public function is_mock_key() {
        $pub_key = $this->get_publishable_key();
        $sec_key = $this->get_secret_key();

        if ( empty( $pub_key ) || empty( $sec_key ) ) {
            return true;
        }
        if ( strpos( $pub_key, 'Mock' ) !== false || strpos( $pub_key, 'PASTE_' ) !== false ) {
            return true;
        }
        if ( strpos( $sec_key, 'Mock' ) !== false || strpos( $sec_key, 'PASTE_' ) !== false ) {
            return true;
        }
        if ( ! preg_match( '/^pk_(test|live)_[0-9a-zA-Z]{20,}$/', $pub_key ) ) {
            return true;
        }
        if ( ! preg_match( '/^sk_(test|live)_[0-9a-zA-Z]{20,}$/', $sec_key ) ) {
            return true;
        }
        return false;
    }

    /**
     * Admin Settings Form Fields
     */
    public function init_form_fields() {
        $has_const_test_pub  = defined( 'STRIPE_TEST_PUBLISHABLE_KEY' ) && STRIPE_TEST_PUBLISHABLE_KEY;
        $has_const_test_sec  = defined( 'STRIPE_TEST_SECRET_KEY' ) && STRIPE_TEST_SECRET_KEY;
        $has_const_live_pub  = defined( 'STRIPE_LIVE_PUBLISHABLE_KEY' ) && STRIPE_LIVE_PUBLISHABLE_KEY;
        $has_const_live_sec  = defined( 'STRIPE_LIVE_SECRET_KEY' ) && STRIPE_LIVE_SECRET_KEY;
        $has_const_webhook   = defined( 'STRIPE_WEBHOOK_SECRET' ) && STRIPE_WEBHOOK_SECRET;

        $this->form_fields = [
            'enabled' => [
                'title'   => __( 'Enable / Disable', 'essenza-fulfillment' ),
                'type'    => 'checkbox',
                'label'   => __( 'Enable Essenza Stripe Gateway', 'essenza-fulfillment' ),
                'default' => 'yes',
            ],
            'title' => [
                'title'       => __( 'Title', 'essenza-fulfillment' ),
                'type'        => 'text',
                'description' => __( 'Payment method title displayed during checkout.', 'essenza-fulfillment' ),
                'default'     => __( 'Credit / Debit Card & Digital Wallets', 'essenza-fulfillment' ),
                'desc_tip'    => true,
            ],
            'description' => [
                'title'       => __( 'Description', 'essenza-fulfillment' ),
                'type'        => 'textarea',
                'description' => __( 'Payment method description displayed during checkout.', 'essenza-fulfillment' ),
                'default'     => __( 'Pay securely using Visa, Mastercard, American Express, Apple Pay, or Google Pay. All transactions are authorized in Australian Dollars (AUD).', 'essenza-fulfillment' ),
            ],
            'testmode' => [
                'title'       => __( 'Stripe Environment', 'essenza-fulfillment' ),
                'type'        => 'checkbox',
                'label'       => __( 'Enable Test Mode (Sandbox)', 'essenza-fulfillment' ),
                'default'     => 'yes',
                'description' => __( 'Place the gateway in test mode using test API keys for simulated checkout.', 'essenza-fulfillment' ),
            ],
            'test_publishable_key' => [
                'title'       => __( 'Test Publishable Key', 'essenza-fulfillment' ),
                'type'        => 'text',
                'description' => $has_const_test_pub ? __( '🔒 Managed securely via wp-config.php constant (STRIPE_TEST_PUBLISHABLE_KEY).', 'essenza-fulfillment' ) : __( 'Get your test publishable key from your Stripe Dashboard.', 'essenza-fulfillment' ),
                'default'     => '',
                'custom_attributes' => $has_const_test_pub ? [ 'readonly' => 'readonly' ] : [],
            ],
            'test_secret_key' => [
                'title'       => __( 'Test Secret Key', 'essenza-fulfillment' ),
                'type'        => 'password',
                'description' => $has_const_test_sec ? __( '🔒 Managed securely via wp-config.php constant (STRIPE_TEST_SECRET_KEY).', 'essenza-fulfillment' ) : __( 'Get your test secret key from your Stripe Dashboard.', 'essenza-fulfillment' ),
                'default'     => '',
                'custom_attributes' => $has_const_test_sec ? [ 'readonly' => 'readonly' ] : [],
            ],
            'live_publishable_key' => [
                'title'       => __( 'Live Publishable Key', 'essenza-fulfillment' ),
                'type'        => 'text',
                'description' => $has_const_live_pub ? __( '🔒 Managed securely via wp-config.php constant (STRIPE_LIVE_PUBLISHABLE_KEY).', 'essenza-fulfillment' ) : __( 'Get your live publishable key from your Stripe Dashboard.', 'essenza-fulfillment' ),
                'default'     => '',
                'custom_attributes' => $has_const_live_pub ? [ 'readonly' => 'readonly' ] : [],
            ],
            'live_secret_key' => [
                'title'       => __( 'Live Secret Key', 'essenza-fulfillment' ),
                'type'        => 'password',
                'description' => $has_const_live_sec ? __( '🔒 Managed securely via wp-config.php constant (STRIPE_LIVE_SECRET_KEY).', 'essenza-fulfillment' ) : __( 'Get your live secret key from your Stripe Dashboard.', 'essenza-fulfillment' ),
                'default'     => '',
                'custom_attributes' => $has_const_live_sec ? [ 'readonly' => 'readonly' ] : [],
            ],
            'webhook_secret' => [
                'title'       => __( 'Stripe Webhook Signing Secret', 'essenza-fulfillment' ),
                'type'        => 'password',
                'description' => $has_const_webhook ? __( '🔒 Managed securely via wp-config.php constant (STRIPE_WEBHOOK_SECRET).', 'essenza-fulfillment' ) : sprintf( __( 'Webhook endpoint URL: <code>%s</code>', 'essenza-fulfillment' ), esc_url( home_url( '/?wc-api=essenza_stripe_webhook' ) ) ),
                'default'     => '',
                'custom_attributes' => $has_const_webhook ? [ 'readonly' => 'readonly' ] : [],
            ],
        ];
    }

    /**
     * Enqueue Stripe.js & Luxury Card Elements Scripts
     */
    public function payment_scripts() {
        if ( ! is_checkout() && ! isset( $_GET['pay_for_order'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return;
        }

        if ( 'no' === $this->enabled ) {
            return;
        }

        $pub_key = $this->get_publishable_key();
        if ( empty( $pub_key ) ) {
            return;
        }

        $is_mock = $this->is_mock_key();
        $js_path = dirname( __FILE__ ) . '/../assets/js/essenza-stripe.js';
        $js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.3';

        $deps = [ 'jquery' ];
        // Official Stripe.js v3 is enqueued in <head> so it is ready before checkout scripts execute
        if ( ! $is_mock ) {
            wp_enqueue_script( 'stripe-v3', 'https://js.stripe.com/v3/', [], '3.0', false );
            $deps[] = 'stripe-v3';
        }

        // Custom Luxury Stripe Elements Controller
        wp_register_script(
            'essenza-stripe-checkout',
            plugins_url( 'assets/js/essenza-stripe.js', dirname( __FILE__ ) ),
            $deps,
            $js_ver,
            true
        );

        wp_localize_script( 'essenza-stripe-checkout', 'essenza_stripe_params', [
            'publishable_key' => $pub_key,
            'is_test'         => $this->is_test_mode(),
            'is_mock'         => $is_mock,
            'currency'        => 'aud',
            'locale'          => 'en-AU',
            'ajax_url'        => admin_url( 'admin-ajax.php' ),
            'i18n'            => [
                'card_error' => __( 'Please verify your credit or debit card details.', 'essenza-fulfillment' ),
            ],
        ] );

        wp_enqueue_script( 'essenza-stripe-checkout' );
    }

    /**
     * Luxury Checkout Payment Fields
     */
    public function payment_fields() {
        if ( $this->description ) {
            echo '<div class="essenza-stripe-desc" style="font-size:13px;line-height:1.6;color:#666666;margin-bottom:18px;">' . wp_kses_post( $this->description ) . '</div>';
        }

        $pub_key = $this->get_publishable_key();
        $is_mock = $this->is_mock_key();
        ?>
        <div class="essenza-stripe-payment-box" style="background:#FFFFFF;border:1px solid #E5E3DE;border-radius:6px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,0.02);">
            
            <!-- Card Logos -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #F0EEE9;">
                <span style="font-size:12px;font-weight:600;letter-spacing:0.5px;text-transform:uppercase;color:#1C1C1C;">Card Information</span>
                <div style="display:flex;gap:6px;font-size:18px;">
                    <span title="Visa">💳</span>
                    <span style="font-size:11px;font-weight:700;color:#1A1F71;background:#EBF0FA;padding:2px 6px;border-radius:3px;">VISA</span>
                    <span style="font-size:11px;font-weight:700;color:#EB001B;background:#FDF0EE;padding:2px 6px;border-radius:3px;">MC</span>
                    <span style="font-size:11px;font-weight:700;color:#0077A6;background:#EAF6FA;padding:2px 6px;border-radius:3px;">AMEX</span>
                </div>
            </div>

            <?php if ( $is_mock ) : ?>
                <!-- Interactive Test Mode Card Inputs (Direct User Entry in Sandbox) -->
                <div id="essenza-card-element" style="border:1px solid #DCD9D2;border-radius:6px;background:#FAFAF9;padding:16px;">
                    <div class="essenza-card-inputs-grid" style="display:flex;flex-direction:column;gap:12px;">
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
                            <span>⚡</span> <span>Sandbox Simulator Active &bull; Test Card 4242 Editable &amp; Ready</span>
                        </div>
                    </div>
                </div>
            <?php else : ?>
                <!-- Stripe Elements Mount Container (Production / Real Stripe Key) -->
                <div id="essenza-card-element" style="min-height:46px;padding:12px 14px;border:1px solid #DCD9D2;border-radius:4px;background:#FAFAF9;transition:border-color 0.2s ease;">
                    <!-- Stripe.js mounts card input here -->
                </div>
            <?php endif; ?>

            <!-- Error display -->
            <div id="essenza-card-errors" role="alert" style="color:#DC2626;font-size:12px;margin-top:8px;display:none;"></div>

            <!-- Fallback hidden input for token or payment method -->
            <input type="hidden" name="essenza_stripe_payment_method_id" id="essenza_stripe_payment_method_id" value="">

            <!-- Australian Trust Badges -->
            <div style="margin-top:16px;padding-top:12px;border-top:1px dashed #EDECE8;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:11px;color:#777777;">
                <span style="display:inline-flex;align-items:center;gap:4px;">
                    <span>🔒</span> 256-Bit SSL Encrypted
                </span>
                <span style="display:inline-flex;align-items:center;gap:4px;font-weight:600;color:#1C1C1C;">
                    <span>🇦🇺</span> Single AUD Authorized Charge
                </span>
                <span style="display:inline-flex;align-items:center;gap:4px;">
                    <span>🧾</span> Master Tax Invoice
                </span>
            </div>
        </div>
        <?php
    }

    /**
     * Process Order Payment
     *
     * Creates a Stripe PaymentIntent for the single master AUD total,
     * attaching Australian merchant metadata and sourcing origin breakdowns.
     *
     * @param int $order_id
     * @return array
     */
    public function process_payment( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return [
                'result'   => 'fail',
                'redirect' => '',
            ];
        }

        // Amount in cents (strictly AUD)
        $amount_cents = (int) round( $order->get_total() * 100 );
        $currency     = strtolower( $order->get_currency() ?: 'aud' );

        // Extract Sourcing Origins breakdown for Stripe Metadata
        $origin_summary = [];
        foreach ( $order->get_items() as $item ) {
            $origin = $item->get_meta( '_fulfillment_origin' ) ?: 'warehouse';
            $info   = class_exists( 'Essenza_Fulfillment_Core' ) ? Essenza_Fulfillment_Core::get_origin_info( $origin ) : [ 'title' => $origin ];
            $title  = $info['short_title'] ?? $origin;
            $origin_summary[] = sprintf( '%s (Qty: %d)', $title, $item->get_quantity() );
        }
        $origin_metadata_str = implode( '; ', array_slice( $origin_summary, 0, 5 ) );

        $payment_method_id = isset( $_POST['essenza_stripe_payment_method_id'] ) ? sanitize_text_field( wp_unslash( $_POST['essenza_stripe_payment_method_id'] ) ) : '';

        // Check secret key validity; simulated payments are strictly forbidden outside test mode
        $secret_key   = $this->get_secret_key();
        $is_test_mode = $this->is_test_mode();
        $is_invalid_key = (
            empty( $secret_key ) ||
            strpos( $secret_key, 'Mock' ) !== false ||
            strpos( $secret_key, 'PASTE_' ) !== false ||
            ! preg_match( '/^sk_(test|live)_[0-9a-zA-Z]{20,}$/', $secret_key )
        );

        if ( ! $is_test_mode && $is_invalid_key ) {
            wc_add_notice( __( 'Live Stripe payment gateway is not configured. Please contact support.', 'essenza-fulfillment' ), 'error' );
            return [ 'result' => 'fail' ];
        }

        if ( $is_test_mode && $is_invalid_key ) {
            // Local dev simulation (strictly test mode only)
            $mock_intent_id = 'pi_mock_' . wp_generate_uuid4();
            $order->payment_complete( $mock_intent_id );
            $order->add_order_note( sprintf(
                __( 'Stripe payment of %s AUD authorized & settled via Essenza Stripe Test Gateway (PaymentIntent: %s). Master invoice generated under ABN 84 629 104 293.', 'essenza-fulfillment' ),
                wc_price( $order->get_total() ),
                $mock_intent_id
            ) );
            $order->update_meta_data( '_stripe_intent_id', $mock_intent_id );
            $order->update_meta_data( '_essenza_payment_gateway', 'stripe' );
            $order->save();

            WC()->cart->empty_cart();

            return [
                'result'   => 'success',
                'redirect' => $this->get_return_url( $order ),
            ];
        }

        // When live or real test keys are active, ensure payment method was collected
        if ( empty( $payment_method_id ) ) {
            wc_add_notice( __( 'Please enter your card details to complete payment.', 'essenza-fulfillment' ), 'error' );
            return [ 'result' => 'fail' ];
        }

        // Real Stripe REST API Invocation
        $endpoint = 'https://api.stripe.com/v1/payment_intents';
        $post_args = [
            'amount'               => $amount_cents,
            'currency'             => $currency,
            'description'                 => sprintf( 'Essenza Furniture Order #%s (%s)', $order->get_order_number(), $order->get_billing_email() ),
            'statement_descriptor_suffix' => 'ESSENZA FURNITURE',
            'confirmation_method'         => 'automatic',
            'confirm'              => 'true',
            'return_url'           => $this->get_return_url( $order ),
            'receipt_email'        => $order->get_billing_email(),
            'shipping'             => [
                'name'    => $order->get_formatted_shipping_full_name() ?: $order->get_formatted_billing_full_name(),
                'address' => [
                    'line1'       => $order->get_shipping_address_1() ?: $order->get_billing_address_1(),
                    'line2'       => $order->get_shipping_address_2() ?: $order->get_billing_address_2(),
                    'city'        => $order->get_shipping_city() ?: $order->get_billing_city(),
                    'state'       => $order->get_shipping_state() ?: $order->get_billing_state(),
                    'postal_code' => $order->get_shipping_postcode() ?: $order->get_billing_postcode(),
                    'country'     => $order->get_shipping_country() ?: ( $order->get_billing_country() ?: 'AU' ),
                ],
            ],
            'metadata'             => [
                'order_id'         => (string) $order->get_id(),
                'order_number'     => (string) $order->get_order_number(),
                'customer_name'    => $order->get_formatted_billing_full_name(),
                'customer_email'   => $order->get_billing_email(),
                'merchant_abn'     => '84 629 104 293',
                'sourcing_split'   => $origin_metadata_str,
            ],
        ];

        if ( ! empty( $payment_method_id ) ) {
            $post_args['payment_method'] = $payment_method_id;
        }

        $response = wp_remote_post( $endpoint, [
            'method'    => 'POST',
            'headers'   => [
                'Authorization'  => 'Bearer ' . $secret_key,
                'Stripe-Version' => '2023-10-16',
            ],
            'body'      => $this->flatten_array_for_stripe( $post_args ),
            'timeout'   => 45,
            'sslverify' => true,
        ] );

        if ( is_wp_error( $response ) ) {
            wc_add_notice( __( 'Connection to Stripe payment services timed out. Please try again.', 'essenza-fulfillment' ), 'error' );
            return [ 'result' => 'fail' ];
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body        = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $status_code >= 400 || empty( $body ) || ! empty( $body['error'] ) ) {
            $err_msg = $body['error']['message'] ?? __( 'Payment authorization was declined by your bank.', 'essenza-fulfillment' );
            wc_add_notice( $err_msg, 'error' );
            return [ 'result' => 'fail' ];
        }

        $intent_id     = $body['id'] ?? '';
        $intent_status = $body['status'] ?? '';

        // Handle 3D Secure 2 / SCA Authentication Action
        if ( 'requires_action' === $intent_status && ! empty( $body['next_action'] ) ) {
            $order->update_meta_data( '_stripe_intent_id', $intent_id );
            $order->save();

            $next_action = $body['next_action'];
            $redirect_url = $next_action['redirect_to_url']['url'] ?? '';

            if ( ! empty( $redirect_url ) ) {
                return [
                    'result'   => 'success',
                    'redirect' => $redirect_url,
                ];
            }
        }

        // Succeeded
        if ( 'succeeded' === $intent_status ) {
            $order->payment_complete( $intent_id );
            $order->add_order_note( sprintf(
                __( 'Stripe payment of %s AUD settled successfully (PaymentIntent ID: %s). Single master payment recorded under ABN 84 629 104 293.', 'essenza-fulfillment' ),
                wc_price( $order->get_total() ),
                $intent_id
            ) );
            $order->update_meta_data( '_stripe_intent_id', $intent_id );
            $order->update_meta_data( '_essenza_payment_gateway', 'stripe' );
            $order->save();

            WC()->cart->empty_cart();

            return [
                'result'   => 'success',
                'redirect' => $this->get_return_url( $order ),
            ];
        }

        wc_add_notice( __( 'Payment processing was unconfirmed. Please verify with your card issuer.', 'essenza-fulfillment' ), 'error' );
        return [ 'result' => 'fail' ];
    }

    /**
     * Process Automated Refunds via Stripe API
     */
    public function process_refund( $order_id, $amount = null, $reason = '' ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return new WP_Error( 'invalid_order', __( 'Order not found.', 'essenza-fulfillment' ) );
        }

        $intent_id = $order->get_meta( '_stripe_intent_id' );
        if ( empty( $intent_id ) ) {
            return new WP_Error( 'missing_intent', __( 'No Stripe PaymentIntent ID found on this order.', 'essenza-fulfillment' ) );
        }

        if ( null !== $amount && floatval( $amount ) <= 0 ) {
            return new WP_Error( 'invalid_refund_amount', __( 'Refund amount must be greater than zero.', 'essenza-fulfillment' ) );
        }

        $secret_key     = $this->get_secret_key();
        $is_mock_secret = (
            empty( $secret_key ) ||
            strpos( $secret_key, 'Mock' ) !== false ||
            strpos( $secret_key, 'PASTE_' ) !== false ||
            ! preg_match( '/^sk_(test|live)_[0-9a-zA-Z]{20,}$/', $secret_key )
        );
        if ( ! $this->is_test_mode() && $is_mock_secret ) {
            return new WP_Error( 'stripe_not_configured', __( 'Live Stripe secret key is not configured for refunds.', 'essenza-fulfillment' ) );
        }
        if ( $this->is_test_mode() && $is_mock_secret ) {
            // Simulated refund for dev (test mode only)
            $mock_refund_id = 're_mock_' . wp_generate_uuid4();
            $order->update_meta_data( '_stripe_last_refund_id', $mock_refund_id );
            $order->add_order_note( sprintf( __( 'Simulated refund of %s AUD processed (ID: %s) for: %s', 'essenza-fulfillment' ), wc_price( $amount ), $mock_refund_id, esc_html( $reason ) ) );
            $order->save();
            return true;
        }

        $endpoint  = 'https://api.stripe.com/v1/refunds';
        $post_args = [
            'payment_intent' => $intent_id,
            'amount'         => (int) round( floatval( $amount ) * 100 ),
            'reason'         => 'requested_by_customer',
            'metadata'       => [
                'order_id'       => (string) $order_id,
                'refund_reason'  => (string) $reason,
            ],
        ];

        $response = wp_remote_post( $endpoint, [
            'method'    => 'POST',
            'headers'   => [
                'Authorization' => 'Bearer ' . $secret_key,
            ],
            'body'      => $this->flatten_array_for_stripe( $post_args ),
            'timeout'   => 30,
            'sslverify' => true,
        ] );

        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'stripe_refund_error', $response->get_error_message() );
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body        = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( $status_code < 200 || $status_code >= 300 || ! empty( $body['error'] ) || empty( $body['id'] ) || 'failed' === ( $body['status'] ?? '' ) ) {
            $err_msg = $body['error']['message'] ?? sprintf( __( 'Stripe refund failed with HTTP %d.', 'essenza-fulfillment' ), $status_code );
            return new WP_Error( 'stripe_refund_failed', $err_msg );
        }

        $refund_id = sanitize_text_field( $body['id'] );
        $order->update_meta_data( '_stripe_last_refund_id', $refund_id );
        $order->add_order_note( sprintf(
            __( 'Stripe refund of %s AUD completed successfully (Refund ID: %s).', 'essenza-fulfillment' ),
            wc_price( $amount ),
            esc_html( $refund_id )
        ) );
        $order->save();

        return true;
    }

    /**
     * Webhook Endpoint Listener
     */
    public function handle_webhook() {
        $payload   = file_get_contents( 'php://input' );
        $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

        if ( empty( $payload ) ) {
            wp_die( 'Empty payload', 'Webhook Error', [ 'response' => 400 ] );
        }

        $event = json_decode( $payload, true );
        if ( empty( $event ) || empty( $event['type'] ) ) {
            wp_die( 'Malformed payload', 'Webhook Error', [ 'response' => 400 ] );
        }

        // Signature verification if webhook secret is configured
        $wh_secret = $this->get_webhook_secret();
        if ( ! empty( $wh_secret ) ) {
            if ( empty( $sig_header ) || ! $this->verify_stripe_signature( $payload, $sig_header, $wh_secret ) ) {
                wp_die( 'Invalid signature', 'Webhook Error', [ 'response' => 403 ] );
            }
        }

        $type     = $event['type'];
        $event_id = sanitize_text_field( $event['id'] ?? '' );
        $obj      = $event['data']['object'] ?? [];

        // Idempotency guard for webhook events
        if ( ! empty( $event_id ) && get_transient( 'essenza_stripe_evt_' . md5( $event_id ) ) ) {
            wp_send_json_success( [ 'received' => true, 'duplicate' => true ] );
        }

        switch ( $type ) {
            case 'payment_intent.succeeded':
                $order_id = $obj['metadata']['order_id'] ?? 0;
                $order    = wc_get_order( $order_id );
                if ( $order ) {
                    $processed = (array) ( $order->get_meta( '_stripe_processed_events' ) ?: [] );
                    if ( ! empty( $event_id ) && in_array( $event_id, $processed, true ) ) {
                        break;
                    }
                    if ( ! $order->is_paid() ) {
                        $order->payment_complete( $obj['id'] );
                        $order->add_order_note( sprintf(
                            __( 'Stripe Webhook: PaymentIntent %s confirmed succeeded. Master invoice authorized in AUD.', 'essenza-fulfillment' ),
                            esc_html( $obj['id'] )
                        ) );
                    }
                    if ( ! empty( $event_id ) ) {
                        $processed[] = $event_id;
                        $order->update_meta_data( '_stripe_processed_events', array_slice( $processed, -25 ) );
                        $order->save();
                    }
                }
                break;

            case 'payment_intent.payment_failed':
                $order_id = $obj['metadata']['order_id'] ?? 0;
                $order    = wc_get_order( $order_id );
                if ( $order ) {
                    $processed = (array) ( $order->get_meta( '_stripe_processed_events' ) ?: [] );
                    if ( ! empty( $event_id ) && in_array( $event_id, $processed, true ) ) {
                        break;
                    }
                    $err = $obj['last_payment_error']['message'] ?? 'Unknown card error';
                    $order->add_order_note( sprintf(
                        __( 'Stripe Webhook Alert: Payment failed with error: %s', 'essenza-fulfillment' ),
                        esc_html( $err )
                    ) );
                    if ( ! empty( $event_id ) ) {
                        $processed[] = $event_id;
                        $order->update_meta_data( '_stripe_processed_events', array_slice( $processed, -25 ) );
                        $order->save();
                    }
                }
                break;
        }

        if ( ! empty( $event_id ) ) {
            set_transient( 'essenza_stripe_evt_' . md5( $event_id ), 1, DAY_IN_SECONDS );
        }

        wp_send_json_success( [ 'received' => true ] );
    }

    /**
     * Helper to verify Stripe signature
     */
    protected function verify_stripe_signature( $payload, $header, $secret ) {
        $parts = explode( ',', $header );
        $timestamp = '';
        $signatures = [];

        foreach ( $parts as $part ) {
            $item = explode( '=', trim( $part ), 2 );
            if ( count( $item ) === 2 ) {
                if ( 't' === $item[0] ) {
                    $timestamp = $item[1];
                } elseif ( 'v1' === $item[0] ) {
                    $signatures[] = $item[1];
                }
            }
        }

        if ( empty( $timestamp ) || ! ctype_digit( (string) $timestamp ) || empty( $signatures ) ) {
            return false;
        }

        // Enforce 5-minute tolerance window to prevent replay attacks
        if ( abs( time() - (int) $timestamp ) > 300 ) {
            return false;
        }

        $signed_payload = $timestamp . '.' . $payload;
        $expected_sig   = hash_hmac( 'sha256', $signed_payload, $secret );

        foreach ( $signatures as $sig ) {
            if ( hash_equals( $expected_sig, $sig ) ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Helper to flatten nested array keys for standard application/x-www-form-urlencoded
     */
    protected function flatten_array_for_stripe( array $array, $prefix = '' ) {
        $result = [];
        foreach ( $array as $key => $value ) {
            $full_key = empty( $prefix ) ? $key : sprintf( '%s[%s]', $prefix, $key );
            if ( is_array( $value ) ) {
                $result = array_merge( $result, $this->flatten_array_for_stripe( $value, $full_key ) );
            } else {
                $result[ $full_key ] = $value;
            }
        }
        return $result;
    }
}

