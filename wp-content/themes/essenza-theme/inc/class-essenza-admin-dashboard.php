<?php

/**
 * Essenza Furniture - Enterprise Dynamic Admin Dashboard Controller
 *
 * Provides a secure, full-featured product management suite allowing administrators
 * to create, edit, delete, publish/unpublish, and upload images for WooCommerce products dynamically.
 *
 * @package Essenza_Theme
 */

if (! defined('ABSPATH')) {
    exit;
}

class Essenza_Admin_Dashboard
{

    const PAGE_SLUG  = 'ops-portal';
    const ALIAS_SLUG = 'admin-inventory-suite';

    /**
     * Initialize hooks
     */
    public static function init()
    {
        // Auto-provision admin dashboard page on init
        add_action('init', [__CLASS__, 'provision_dashboard_page']);

        // Dedicated template loader & route isolation
        add_filter('template_include', [__CLASS__, 'route_dashboard_template']);

        // Handle Admin Login submission
        add_action('init', [__CLASS__, 'handle_admin_login']);

        // Handle Admin Logout
        add_action('init', [__CLASS__, 'handle_admin_logout']);

        // AJAX Product Management Endpoints
        add_action('wp_ajax_essenza_admin_save_product', [__CLASS__, 'ajax_save_product']);
        add_action('wp_ajax_essenza_admin_delete_product', [__CLASS__, 'ajax_delete_product']);
        add_action('wp_ajax_essenza_admin_toggle_visibility', [__CLASS__, 'ajax_toggle_visibility']);
        add_action('wp_ajax_essenza_admin_toggle_featured', [__CLASS__, 'ajax_toggle_featured']);
        add_action('wp_ajax_essenza_admin_add_category', [__CLASS__, 'ajax_add_category']);
        add_action('wp_ajax_essenza_admin_get_product_data', [__CLASS__, 'ajax_get_product_data']);

        // AJAX Split-Fulfillment Order Endpoints
        add_action('wp_ajax_essenza_admin_get_orders', [__CLASS__, 'ajax_get_orders']);
        add_action('wp_ajax_essenza_admin_update_order_item_fulfillment', [__CLASS__, 'ajax_update_order_item_fulfillment']);
        add_action('wp_ajax_essenza_admin_update_order_status', [__CLASS__, 'ajax_update_order_status']);
    }

    /**
     * Check if the current user has admin/management capability
     */
    public static function is_admin_authorized()
    {
        if (! is_user_logged_in()) {
            return false;
        }

        return current_user_can('manage_woocommerce') ||
            current_user_can('administrator');
    }

    /**
     * Ensure the /ops-portal/ page exists in the database
     */
    public static function provision_dashboard_page()
    {
        $page = get_page_by_path(self::PAGE_SLUG);
        if (! $page) {
            // Check if legacy page exists and update slug, or create new
            $legacy_page = get_page_by_path('admin-dashboard');
            if ($legacy_page) {
                wp_update_post([
                    'ID'        => $legacy_page->ID,
                    'post_name' => self::PAGE_SLUG,
                    'post_title' => 'Essenza Operations Portal',
                ]);
                update_post_meta($legacy_page->ID, '_wp_page_template', 'template-admin-dashboard.php');
            } else {
                $page_id = wp_insert_post([
                    'post_title'     => 'Essenza Operations Portal',
                    'post_name'      => self::PAGE_SLUG,
                    'post_status'    => 'publish',
                    'post_type'      => 'page',
                    'comment_status' => 'closed',
                ]);

                if ($page_id && ! is_wp_error($page_id)) {
                    update_post_meta($page_id, '_wp_page_template', 'template-admin-dashboard.php');
                }
            }
        }
    }

    /**
     * Intercept and load the custom dashboard template exclusively on private endpoints
     */
    public static function route_dashboard_template($template)
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '';

        // Safely redirect legacy /admin-dashboard/ requests to /ops-portal/
        if (is_page('admin-dashboard') || strpos($uri, '/admin-dashboard') !== false) {
            wp_safe_redirect(home_url('/' . self::PAGE_SLUG . '/'), 301);
            exit;
        }

        if (
            is_page(self::PAGE_SLUG) || is_page(self::ALIAS_SLUG) ||
            strpos($uri, '/' . self::PAGE_SLUG) !== false ||
            strpos($uri, '/' . self::ALIAS_SLUG) !== false
        ) {
            $custom_template = get_template_directory() . '/template-admin-dashboard.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        return $template;
    }

    /**
     * Handle Admin Login
     */
    public static function handle_admin_login()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ! isset($_POST['essenza_admin_login_action'])) {
            return;
        }

        if (! isset($_POST['essenza_login_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['essenza_login_nonce'])), 'essenza_admin_login')) {
            wp_die(esc_html__('Security check failed. Please refresh and try again.', 'essenza-theme'));
        }

        $username = sanitize_user(wp_unslash($_POST['username'] ?? ''));
        $password = isset($_POST['password']) ? wp_unslash($_POST['password']) : '';
        $remember = ! empty($_POST['remember']);

        $creds = [
            'user_login'    => $username,
            'user_password' => $password,
            'remember'      => $remember,
        ];

        $user = wp_signon($creds, is_ssl());

        if (is_wp_error($user)) {
            set_transient('essenza_login_error', $user->get_error_message(), 30);
            wp_safe_redirect(home_url('/' . self::PAGE_SLUG . '/?error=invalid_credentials'));
            exit;
        }

        // Verify authorized role
        if (! user_can($user, 'manage_woocommerce') && ! user_can($user, 'administrator')) {
            wp_logout();
            set_transient('essenza_login_error', __('Access Denied: Administrative permissions required to access the inventory suite.', 'essenza-theme'), 30);
            wp_safe_redirect(home_url('/' . self::PAGE_SLUG . '/?error=forbidden'));
            exit;
        }

        wp_safe_redirect(home_url('/' . self::PAGE_SLUG . '/'));
        exit;
    }

    /**
     * Handle Admin Logout
     */
    public static function handle_admin_logout()
    {
        if (isset($_GET['action']) && 'essenza_logout' === $_GET['action']) {
            if (isset($_GET['_wpnonce']) && wp_verify_nonce($_GET['_wpnonce'], 'essenza_admin_logout')) {
                wp_logout();
                wp_safe_redirect(home_url('/' . self::PAGE_SLUG . '/?logged_out=1'));
                exit;
            }
        }
    }

    /**
     * AJAX: Save Product (Create & Update)
     */
    public static function ajax_save_product()
    {
        check_ajax_referer('essenza_admin_nonce', 'security');

        if (! self::is_admin_authorized()) {
            wp_send_json_error(['message' => __('Unauthorized: You do not have permission to manage products.', 'essenza-theme')], 403);
        }

        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $title      = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        $slug       = sanitize_title(wp_unslash($_POST['slug'] ?? ''));
        $desc       = wp_kses_post(wp_unslash($_POST['description'] ?? ''));
        $short_desc = wp_kses_post(wp_unslash($_POST['short_description'] ?? ''));

        // Sanitize price inputs (strip currency symbols, spaces, commas)
        $raw_rrp_price  = sanitize_text_field(wp_unslash($_POST['rrp_price'] ?? ''));
        $rrp_price      = preg_replace('/[^0-9.]/', '', $raw_rrp_price);
        if ('' !== $rrp_price && (! is_numeric($rrp_price) || floatval($rrp_price) < 0)) {
            $rrp_price = '';
        }

        $raw_reg_price  = sanitize_text_field(wp_unslash($_POST['regular_price'] ?? ''));
        $reg_price      = preg_replace('/[^0-9.]/', '', $raw_reg_price);
        if ('' === $reg_price || ! is_numeric($reg_price) || floatval($reg_price) < 0) {
            $reg_price = '0.00';
        }

        $raw_sale_price = sanitize_text_field(wp_unslash($_POST['sale_price'] ?? ''));
        $sale_price     = preg_replace('/[^0-9.]/', '', $raw_sale_price);
        if ('' !== $sale_price) {
            if (! is_numeric($sale_price) || floatval($sale_price) < 0 || floatval($sale_price) >= floatval($reg_price)) {
                wp_send_json_error(['message' => __('Sale Price must be strictly lower than Customer Price.', 'essenza-theme')], 400);
            }
        }

        $sku          = sanitize_text_field(wp_unslash($_POST['sku'] ?? ''));
        $stock_status = in_array($_POST['stock_status'] ?? '', ['instock', 'outofstock', 'onbackorder'], true) ? $_POST['stock_status'] : 'instock';
        $manage_stock = ! empty($_POST['manage_stock']);
        $stock_qty    = null;
        if (isset($_POST['stock_quantity']) && '' !== $_POST['stock_quantity']) {
            $raw_qty = wp_unslash($_POST['stock_quantity']);
            if (! is_numeric($raw_qty) || intval($raw_qty) < 0) {
                wp_send_json_error(['message' => __('Stock quantity must be a non-negative integer.', 'essenza-theme')], 400);
            }
            $stock_qty = absint($raw_qty);
        }
        $status       = in_array($_POST['status'] ?? '', ['publish', 'draft'], true) ? $_POST['status'] : 'publish';
        $featured     = ! empty($_POST['is_featured']);

        // Essenza Supply Chain Metadata
        $origin       = in_array($_POST['origin_type'] ?? '', ['in_house', 'local_supplier', 'overseas_import'], true) ? $_POST['origin_type'] : 'in_house';
        $lead_label   = sanitize_text_field(wp_unslash($_POST['lead_time_label'] ?? ''));
        $lead_min     = isset($_POST['lead_time_min_days']) ? min(365, absint($_POST['lead_time_min_days'])) : 1;
        $lead_max     = isset($_POST['lead_time_max_days']) ? min(365, max($lead_min, absint($_POST['lead_time_max_days']))) : max($lead_min, 3);

        $allowed_freight_tiers = ['standard_parcel', 'bulky_furniture', 'oversized_pallet', 'fragile_two_man'];
        $raw_freight_tier      = sanitize_text_field(wp_unslash($_POST['freight_tier'] ?? 'bulky_furniture'));
        if (! in_array($raw_freight_tier, $allowed_freight_tiers, true)) {
            wp_send_json_error(['message' => __('Invalid freight tier selected.', 'essenza-theme')], 400);
        }
        $freight_tier = $raw_freight_tier;

        $cubic_m3 = 0.0;
        if (isset($_POST['cubic_meters']) && '' !== $_POST['cubic_meters']) {
            $raw_cubic = wp_unslash($_POST['cubic_meters']);
            if (! is_numeric($raw_cubic) || floatval($raw_cubic) < 0 || floatval($raw_cubic) > 100) {
                wp_send_json_error(['message' => __('Cubic volume must be between 0 and 100 m³.', 'essenza-theme')], 400);
            }
            $cubic_m3 = round(floatval($raw_cubic), 3);
        }

        // Categories (Departments + Merchandising Offers)
        $dept_categories  = isset($_POST['categories']) ? array_map('absint', (array) $_POST['categories']) : [];
        $offer_categories = isset($_POST['offer_categories']) ? array_map('absint', (array) $_POST['offer_categories']) : [];
        $categories       = array_values(array_unique(array_filter(array_merge($dept_categories, $offer_categories))));

        // Basic Validation
        if (empty($title)) {
            wp_send_json_error(['message' => __('Product name is required.', 'essenza-theme')]);
        }

        // Auto-generate unique SKU if empty or resolve conflicts gracefully
        if (empty($sku)) {
            $prefix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $title), 0, 4));
            if (empty($prefix)) {
                $prefix = 'ESS';
            }
            $sku = 'ESS-' . $prefix . '-' . rand(100, 999);
        } else {
            $existing_sku_id = wc_get_product_id_by_sku($sku);
            if ($existing_sku_id && $existing_sku_id !== $product_id) {
                $sku .= '-' . rand(10, 99);
            }
        }

        $is_new = ($product_id === 0);

        // Post array for WordPress
        $post_data = [
            'post_title'   => $title,
            'post_content' => $desc,
            'post_excerpt' => $short_desc,
            'post_status'  => $status,
            'post_type'    => 'product',
        ];

        if (! empty($slug)) {
            $post_data['post_name'] = $slug;
        }

        if ($product_id > 0) {
            if ('product' !== get_post_type($product_id) || ! current_user_can('edit_post', $product_id)) {
                wp_send_json_error(['message' => __('Unauthorized: You do not have permission to edit this product.', 'essenza-theme')], 403);
            }
            if ('publish' === $status && 'publish' !== get_post_status($product_id) && ! current_user_can('publish_products')) {
                wp_send_json_error(['message' => __('Unauthorized: You do not have permission to publish products.', 'essenza-theme')], 403);
            }
            $post_data['ID'] = $product_id;
            $updated_id = wp_update_post($post_data, true);
            if (is_wp_error($updated_id)) {
                wp_send_json_error(['message' => $updated_id->get_error_message()]);
            }
        } else {
            if (! current_user_can('edit_products')) {
                wp_send_json_error(['message' => __('Unauthorized: You do not have permission to create products.', 'essenza-theme')], 403);
            }
            if ('publish' === $status && ! current_user_can('publish_products')) {
                wp_send_json_error(['message' => __('Unauthorized: You do not have permission to publish products.', 'essenza-theme')], 403);
            }
            $product_id = wp_insert_post($post_data, true);
            if (is_wp_error($product_id)) {
                wp_send_json_error(['message' => $product_id->get_error_message()]);
            }
            // Set simple product taxonomy
            wp_set_object_terms($product_id, 'simple', 'product_type');
        }

        // Handle Image Upload safely with handler-level allowlist & binary content verification
        $image_notice = '';
        if (! empty($_FILES['product_image']['name'])) {
            $tmp_path  = $_FILES['product_image']['tmp_name'] ?? '';
            $orig_name = sanitize_file_name(wp_unslash($_FILES['product_image']['name']));
            $ext       = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));

            $allowed_exts  = ['jpg', 'jpeg', 'jfif', 'png', 'webp', 'avif'];
            $allowed_mimes = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'jfif' => 'image/jpeg',
                'png'  => 'image/png',
                'webp' => 'image/webp',
                'avif' => 'image/avif',
            ];

            $detected_mime = '';
            if (! empty($tmp_path) && is_uploaded_file($tmp_path)) {
                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo) {
                        $detected_mime = (string) finfo_file($finfo, $tmp_path);
                        finfo_close($finfo);
                    }
                }
                if (empty($detected_mime) && function_exists('wp_get_image_mime')) {
                    $detected_mime = (string) wp_get_image_mime($tmp_path);
                }
            }

            $valid_image_bytes = true;
            if (in_array($ext, ['jpg', 'jpeg', 'jfif', 'png', 'webp'], true) && ! empty($tmp_path)) {
                $valid_image_bytes = (false !== @getimagesize($tmp_path));
            }

            if (! in_array($ext, $allowed_exts, true) || ! in_array($detected_mime, array_values($allowed_mimes), true) || ! $valid_image_bytes) {
                $image_notice = __('Invalid image file type or corrupted image content; saved piece without new photo.', 'essenza-theme');
            } elseif (($_FILES['product_image']['size'] ?? 0) > 15 * 1024 * 1024) {
                $image_notice = __('Image exceeds 15MB limit; saved piece without new photo.', 'essenza-theme');
            } else {
                require_once ABSPATH . 'wp-admin/includes/image.php';
                require_once ABSPATH . 'wp-admin/includes/file.php';
                require_once ABSPATH . 'wp-admin/includes/media.php';

                // Restrict upload_mimes strictly to verified image types for this upload
                $mime_filter = function () use ($allowed_mimes) {
                    return $allowed_mimes;
                };
                add_filter('upload_mimes', $mime_filter);

                // Normalize .jfif extension in filename to .jpg
                if ('jfif' === $ext) {
                    $_FILES['product_image']['name'] = preg_replace('/\.(jfif)$/i', '.jpg', $orig_name);
                }

                $attachment_id = media_handle_upload('product_image', $product_id, [], ['test_form' => false, 'test_upload' => false]);
                if (is_wp_error($attachment_id)) {
                    $image_notice = __('Photo could not be attached: ', 'essenza-theme') . $attachment_id->get_error_message();
                } else {
                    set_post_thumbnail($product_id, $attachment_id);
                    update_post_meta($product_id, '_thumbnail_id', $attachment_id);
                }

                remove_filter('upload_mimes', $mime_filter);
            }
        } elseif (isset($_POST['remove_image']) && '1' === $_POST['remove_image']) {
            delete_post_thumbnail($product_id);
            delete_post_meta($product_id, '_thumbnail_id');
        }

        // Auto-enable stock management if quantity is specified
        if (null !== $stock_qty && $stock_qty >= 0) {
            $manage_stock = true;
        }

        // Update WooCommerce Product Properties with exception safety
        try {
            $product = wc_get_product($product_id);
            if (! $product) {
                $product = new WC_Product_Simple($product_id);
            }

            // Sync product featured image directly into WooCommerce object
            if (! empty($attachment_id) && ! is_wp_error($attachment_id)) {
                $product->set_image_id($attachment_id);
            } elseif (isset($_POST['remove_image']) && '1' === $_POST['remove_image']) {
                $product->set_image_id('');
            }

            $product->set_name($title);
            $product->set_status($status);
            $product->set_catalog_visibility('visible');
            $product->set_regular_price(wc_format_decimal($reg_price));

            if ('' !== $sale_price) {
                $product->set_sale_price(wc_format_decimal($sale_price));
                $product->set_price(wc_format_decimal($sale_price));
            } else {
                $product->set_sale_price('');
                $product->set_price(wc_format_decimal($reg_price));
            }

            $product->set_sku($sku);
            $product->set_stock_status($stock_status);
            $product->set_manage_stock($manage_stock);
            if ($manage_stock && null !== $stock_qty) {
                $product->set_stock_quantity($stock_qty);
            }

            $product->set_featured($featured);
            $product->save();
        } catch (Exception $e) {
            wp_send_json_error(['message' => __('WooCommerce save error: ', 'essenza-theme') . $e->getMessage()]);
        }

        // Set Categories
        if (! empty($categories)) {
            wp_set_object_terms($product_id, $categories, 'product_cat');
        } else {
            $living_term = get_term_by('slug', 'living', 'product_cat');
            $default_cat = $living_term ? $living_term->term_id : get_option('default_product_cat');
            if ($default_cat) {
                wp_set_object_terms($product_id, [(int) $default_cat], 'product_cat');
            }
        }

        // Update RRP Reference & Supply Chain Origin Metadata
        if ('' !== $rrp_price) {
            update_post_meta($product_id, '_essenza_rrp_price', wc_format_decimal($rrp_price));
        } else {
            delete_post_meta($product_id, '_essenza_rrp_price');
        }
        update_post_meta($product_id, '_essenza_origin_type', $origin);
        update_post_meta($product_id, '_essenza_lead_time_label', $lead_label);
        update_post_meta($product_id, '_essenza_lead_time_min_days', $lead_min);
        update_post_meta($product_id, '_essenza_lead_time_max_days', $lead_max);
        update_post_meta($product_id, '_essenza_freight_tier', $freight_tier);
        update_post_meta($product_id, '_essenza_cubic_meters', $cubic_m3);

        // Clear Transients
        wc_delete_product_transients($product_id);

        // Fetch refreshed product row data for seamless client-side update
        $row_data = self::get_product_table_payload($product_id);

        $msg = __('Product saved and synchronized successfully!', 'essenza-theme');
        if (! empty($image_notice)) {
            $msg .= ' (' . $image_notice . ')';
        }

        wp_send_json_success([
            'message' => $msg,
            'product' => $row_data,
        ]);
    }

    /**
     * AJAX: Delete Product
     */
    public static function ajax_delete_product()
    {
        check_ajax_referer('essenza_admin_nonce', 'security');

        if (! self::is_admin_authorized()) {
            wp_send_json_error(['message' => __('Unauthorized: You do not have permission to delete products.', 'essenza-theme')], 403);
        }

        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        if (! $product_id || get_post_type($product_id) !== 'product') {
            wp_send_json_error(['message' => __('Invalid product ID.', 'essenza-theme')]);
        }

        if (! current_user_can('delete_post', $product_id)) {
            wp_send_json_error(['message' => __('Unauthorized: You do not have permission to delete this product.', 'essenza-theme')], 403);
        }

        $deleted = wp_delete_post($product_id, true);
        if (! $deleted) {
            wp_send_json_error(['message' => __('Could not delete product.', 'essenza-theme')]);
        }

        wp_send_json_success([
            'message'    => __('Product permanently removed from catalog.', 'essenza-theme'),
            'product_id' => $product_id,
        ]);
    }

    /**
     * AJAX: Quick Toggle Visibility (Publish / Draft)
     */
    public static function ajax_toggle_visibility()
    {
        check_ajax_referer('essenza_admin_nonce', 'security');

        if (! self::is_admin_authorized() || ! current_user_can('manage_product_terms')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'essenza-theme')], 403);
        }

        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        if (! $product_id || 'product' !== get_post_type($product_id) || ! current_user_can('edit_post', $product_id)) {
            wp_send_json_error(['message' => __('Unauthorized: You cannot edit this product.', 'essenza-theme')], 403);
        }

        $current    = get_post_status($product_id);
        $new_status = ('publish' === $current) ? 'draft' : 'publish';
        if ('publish' === $new_status && ! current_user_can('publish_products')) {
            wp_send_json_error(['message' => __('Unauthorized: You cannot publish products.', 'essenza-theme')], 403);
        }

        wp_update_post([
            'ID'          => $product_id,
            'post_status' => $new_status,
        ]);

        wc_delete_product_transients($product_id);

        wp_send_json_success([
            'new_status' => $new_status,
            'label'      => ('publish' === $new_status) ? __('Published', 'essenza-theme') : __('Draft', 'essenza-theme'),
            'message'    => sprintf(__('Visibility changed to %s', 'essenza-theme'), ucfirst($new_status)),
        ]);
    }

    /**
     * AJAX: Quick Toggle Featured Status
     */
    public static function ajax_toggle_featured()
    {
        check_ajax_referer('essenza_admin_nonce', 'security');

        if (! self::is_admin_authorized() || ! current_user_can('manage_product_terms')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'essenza-theme')], 403);
        }

        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        if (! $product_id || 'product' !== get_post_type($product_id) || ! current_user_can('edit_post', $product_id)) {
            wp_send_json_error(['message' => __('Unauthorized.', 'essenza-theme')], 403);
        }
        $product    = wc_get_product($product_id);

        if (! $product) {
            wp_send_json_error(['message' => __('Product not found.', 'essenza-theme')]);
        }

        $is_featured = ! $product->is_featured();
        $product->set_featured($is_featured);
        $product->save();

        wc_delete_product_transients($product_id);

        wp_send_json_success([
            'is_featured' => $is_featured,
            'message'     => $is_featured ? __('Marked as Featured on Homepage', 'essenza-theme') : __('Removed from Featured list', 'essenza-theme'),
        ]);
    }

    /**
     * AJAX: Add New Category on the fly
     */
    public static function ajax_add_category()
    {
        check_ajax_referer('essenza_admin_nonce', 'security');

        if (! self::is_admin_authorized() || ! current_user_can('manage_product_terms')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'essenza-theme')], 403);
        }

        $name        = sanitize_text_field(wp_unslash($_POST['cat_name'] ?? ''));
        $parent_slug = sanitize_title(wp_unslash($_POST['parent_slug'] ?? ''));
        $parent_id   = isset($_POST['parent_id']) ? absint($_POST['parent_id']) : 0;
        if (empty($name)) {
            wp_send_json_error(['message' => __('Category name cannot be empty.', 'essenza-theme')]);
        }

        if ('offers' === $parent_slug && function_exists('essenza_ensure_offers_taxonomy_tree')) {
            $parent_id = essenza_ensure_offers_taxonomy_tree();
        }

        $insert_args = $parent_id > 0 ? ['parent' => $parent_id] : [];
        $term        = wp_insert_term($name, 'product_cat', $insert_args);
        if (is_wp_error($term)) {
            if ('term_exists' === $term->get_error_code()) {
                $existing_id = absint($term->get_error_data('term_exists'));
                $existing    = $existing_id ? get_term($existing_id, 'product_cat') : null;
                if ($existing && ! is_wp_error($existing)) {
                    wp_send_json_success([
                        'term_id' => (int) $existing->term_id,
                        'name'    => $existing->name,
                        'slug'    => $existing->slug,
                        'parent'  => (int) $existing->parent,
                        'message' => sprintf(__('"%s" is already available and selected.', 'essenza-theme'), $existing->name),
                    ]);
                }
            }
            wp_send_json_error(['message' => $term->get_error_message()]);
        }

        $created_term = get_term((int) $term['term_id'], 'product_cat');
        wp_send_json_success([
            'term_id' => (int) $term['term_id'],
            'name'    => $name,
            'slug'    => ($created_term && ! is_wp_error($created_term)) ? $created_term->slug : sanitize_title($name),
            'parent'  => $parent_id,
            'message' => sprintf(__('Category "%s" created successfully.', 'essenza-theme'), $name),
        ]);
    }

    /**
     * AJAX: Retrieve single product full dataset for editing modal
     */
    public static function ajax_get_product_data()
    {
        check_ajax_referer('essenza_admin_nonce', 'security');

        if (! self::is_admin_authorized() || ! current_user_can('manage_product_terms')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'essenza-theme')], 403);
        }

        $product_id = isset($_GET['product_id']) ? absint($_GET['product_id']) : 0;
        if (! $product_id || ! current_user_can('edit_post', $product_id)) {
            wp_send_json_error(['message' => __('Unauthorized.', 'essenza-theme')], 403);
        }
        $product    = wc_get_product($product_id);

        if (! $product) {
            wp_send_json_error(['message' => __('Product not found.', 'essenza-theme')]);
        }

        $post = get_post($product_id);
        $img_id = get_post_thumbnail_id($product_id);
        if (! $img_id && $product) {
            $img_id = $product->get_image_id();
        }
        $img_url = '';
        if ($img_id) {
            $img_url = wp_get_attachment_image_url($img_id, 'large');
            if (empty($img_url)) {
                $img_url = wp_get_attachment_url($img_id);
            }
        }

        $cats = wp_get_post_terms($product_id, 'product_cat', ['fields' => 'ids']);

        $regular_price = $product->get_regular_price();
        if ('' === $regular_price || null === $regular_price) {
            $fallback_price = $product->get_price();
            if ('' === $fallback_price || null === $fallback_price) {
                $fallback_price = get_post_meta($product_id, '_price', true);
            }
            $regular_price = ('' !== $fallback_price && null !== $fallback_price) ? $fallback_price : '';
        }

        $data = [
            'id'                => $product_id,
            'title'             => $product->get_name(),
            'slug'              => $post->post_name,
            'description'       => $post->post_content,
            'short_description' => $post->post_excerpt,
            'rrp_price'         => get_post_meta($product_id, '_essenza_rrp_price', true) ?: '',
            'regular_price'     => $regular_price,
            'sale_price'        => $product->get_sale_price(),
            'sku'               => $product->get_sku(),
            'stock_status'      => $product->get_stock_status(),
            'manage_stock'      => $product->get_manage_stock(),
            'stock_quantity'    => $product->get_stock_quantity(),
            'status'            => $post->post_status,
            'is_featured'       => $product->is_featured(),
            'image_url'         => $img_url,
            'categories'        => $cats,
            'origin_type'       => get_post_meta($product_id, '_essenza_origin_type', true) ?: 'in_house',
            'lead_time_label'   => get_post_meta($product_id, '_essenza_lead_time_label', true) ?: '',
            'lead_time_min_days' => get_post_meta($product_id, '_essenza_lead_time_min_days', true) ?: 1,
            'lead_time_max_days' => get_post_meta($product_id, '_essenza_lead_time_max_days', true) ?: 3,
            'freight_tier'      => get_post_meta($product_id, '_essenza_freight_tier', true) ?: 'standard_parcel',
            'cubic_meters'      => get_post_meta($product_id, '_essenza_cubic_meters', true) ?: 0.0,
        ];

        wp_send_json_success($data);
    }

    /**
     * Helper to prepare table row JSON payload
     */
    public static function get_product_table_payload($product_id)
    {
        $product = wc_get_product($product_id);
        if (! $product) {
            return null;
        }

        $post = get_post($product_id);
        $img_id = get_post_thumbnail_id($product_id);
        if (! $img_id && $product) {
            $img_id = $product->get_image_id();
        }
        $img_url = '';
        if ($img_id) {
            $img_url = wp_get_attachment_image_url($img_id, 'woocommerce_thumbnail');
            if (empty($img_url)) {
                $img_url = wp_get_attachment_image_url($img_id, 'thumbnail');
            }
            if (empty($img_url)) {
                $img_url = wp_get_attachment_url($img_id);
            }
        }

        $cats = wp_get_post_terms($product_id, 'product_cat', ['fields' => 'names']);
        $cat_list = ! empty($cats) ? implode(', ', $cats) : 'Uncategorized';

        $origin     = get_post_meta($product_id, '_essenza_origin_type', true) ?: 'in_house';
        $rrp_price  = get_post_meta($product_id, '_essenza_rrp_price', true);
        $reg_price  = $product->get_regular_price();
        if ('' === $reg_price || null === $reg_price) {
            $reg_price = $product->get_price();
        }
        $sale_price = $product->get_sale_price();

        $reg_num  = is_numeric($reg_price) ? (float) $reg_price : 0.0;
        $sale_num = ('' !== $sale_price && is_numeric($sale_price)) ? (float) $sale_price : 0.0;
        $rrp_num  = ('' !== $rrp_price && is_numeric($rrp_price)) ? (float) $rrp_price : 0.0;

        if ($sale_num > 0 && $sale_num < $reg_num) {
            $price_display = '<div style="line-height:1.35;">'
                . '<span style="color:#6EE7B7;font-weight:700;">$' . number_format($sale_num, 2) . ' AUD</span>'
                . '<div style="font-size:11.5px;color:#9CA3AF;text-decoration:line-through;">Was $' . number_format($reg_num, 2) . ' AUD</div>';
            if ($rrp_num > 0) {
                $price_display .= '<div style="font-size:10.5px;color:var(--text-muted);" title="Manufacturer / RRP benchmark">RRP $' . number_format($rrp_num, 2) . '</div>';
            }
            $price_display .= '</div>';
        } elseif ($reg_num > 0) {
            $price_display = '<div style="line-height:1.35;">'
                . '<span>$' . number_format($reg_num, 2) . ' AUD</span>';
            if ($rrp_num > 0) {
                $price_display .= '<div style="font-size:10.5px;color:var(--text-muted);" title="Manufacturer / RRP benchmark">RRP $' . number_format($rrp_num, 2) . '</div>';
            }
            $price_display .= '</div>';
        } else {
            $price_display = '<span style="color:var(--text-muted);font-size:12px;">POA / Not Set</span>';
        }

        return [
            'id'           => $product_id,
            'title'        => $product->get_name(),
            'sku'          => $product->get_sku() ?: '—',
            'permalink'    => get_permalink($product_id),
            'image_url'    => $img_url,
            'categories'   => $cat_list,
            'price_html'   => $price_display,
            'rrp_price'    => $rrp_price ?: '',
            'regular_price' => $reg_price,
            'sale_price'   => $sale_price,
            'stock_status' => $product->get_stock_status(),
            'status'       => $post->post_status,
            'is_featured'  => $product->is_featured(),
            'origin'       => $origin,
            'origin_badge' => essenza_get_product_origin_badge($product_id),
        ];
    }

    /**
     * AJAX: Fetch all orders with multi-origin split details
     */
    public static function ajax_get_orders()
    {
        check_ajax_referer('essenza_admin_nonce', 'nonce');

        if (! self::is_admin_authorized()) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'essenza-theme')], 403);
        }

        $orders = wc_get_orders([
            'limit'   => 100,
            'orderby' => 'date',
            'order'   => 'DESC',
            'status'  => ['wc-processing', 'wc-on-hold', 'wc-pending', 'wc-completed', 'wc-partially-shipped'],
        ]);

        $data    = [];
        $metrics = [
            'total'            => 0,
            'partial_dispatch' => 0,
            'awaiting_import'  => 0,
            'delivered'        => 0,
        ];

        foreach ($orders as $order) {
            $payload = self::get_order_row_payload($order);
            $data[]  = $payload;
            $metrics['total']++;

            $has_import    = false;
            $all_delivered = ! empty($payload['items']);
            foreach ($payload['items'] as $itm) {
                if ('awaiting_import' === $itm['status']) {
                    $has_import = true;
                }
                if ('delivered' !== $itm['status']) {
                    $all_delivered = false;
                }
            }
            if ('partially-shipped' === $payload['status']) {
                $metrics['partial_dispatch']++;
            }
            if ($has_import) {
                $metrics['awaiting_import']++;
            }
            if ($all_delivered || 'completed' === $payload['status']) {
                $metrics['delivered']++;
            }
        }

        $item_statuses = class_exists('Essenza_Fulfillment_Core') ? Essenza_Fulfillment_Core::get_item_statuses() : [];

        wp_send_json_success([
            'orders'        => $data,
            'metrics'       => $metrics,
            'item_statuses' => $item_statuses,
        ]);
    }

    /**
     * Format Order Payload for Admin Suite
     */
    public static function get_order_row_payload($order)
    {
        if (! $order) return [];

        $shipments = $order->get_meta('_essenza_shipments') ?: [];
        $items_data = [];
        $origin_counts = [];

        foreach ($order->get_items() as $item_id => $item) {
            $origin_raw  = $item->get_meta('_fulfillment_origin') ?: $item->get_meta('_essenza_origin_source');
            $origin_info = class_exists('Essenza_Fulfillment_Core') ? Essenza_Fulfillment_Core::get_origin_info($origin_raw) : ['key' => 'warehouse', 'title' => 'Warehouse', 'badge' => 'Warehouse'];
            $shipment    = $shipments[$item_id] ?? [];

            $status   = $shipment['status'] ?? ($item->get_meta('_fulfillment_status') ?: 'in_stock');
            $carrier  = $shipment['carrier'] ?? ($item->get_meta('_carrier_name') ?: 'Australia Post');
            $tracking = $shipment['tracking'] ?? ($item->get_meta('_tracking_number') ?: '');

            $origin_counts[$origin_info['key']] = ($origin_counts[$origin_info['key']] ?? 0) + $item->get_quantity();

            $items_data[] = [
                'item_id'      => $item_id,
                'name'         => $item->get_name(),
                'qty'          => $item->get_quantity(),
                'total'        => wc_price($item->get_total(), ['currency' => $order->get_currency()]),
                'origin_key'   => $origin_info['key'],
                'origin_title' => $origin_info['title'],
                'origin_badge' => $origin_info['badge'],
                'status'       => $status,
                'carrier'      => $carrier,
                'tracking'     => $tracking,
            ];
        }

        $origin_badges_html = '';
        foreach ($origin_counts as $o_key => $count) {
            $info = class_exists('Essenza_Fulfillment_Core') ? Essenza_Fulfillment_Core::get_origin_info($o_key) : ['badge' => $o_key];
            $origin_badges_html .= '<span style="display:inline-block;margin-right:6px;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;background:' . esc_attr($info['bg'] ?? '#f1f5f9') . ';color:' . esc_attr($info['color'] ?? '#334155') . ';">' . esc_html($count . 'x ' . ($info['short_title'] ?? $o_key)) . '</span>';
        }

        return [
            'id'            => $order->get_id(),
            'order_number'  => $order->get_order_number(),
            'customer_name' => $order->get_formatted_billing_full_name() ?: 'Guest Client',
            'email'         => $order->get_billing_email(),
            'date'          => wc_format_datetime($order->get_date_created()),
            'total'         => wc_price($order->get_total(), ['currency' => $order->get_currency()]),
            'status'        => $order->get_status(),
            'status_name'   => wc_get_order_status_name($order->get_status()),
            'origins_html'  => $origin_badges_html,
            'items'         => $items_data,
        ];
    }

    /**
     * AJAX: Update single line-item fulfillment status, carrier, tracking & optionally notify
     */
    public static function ajax_update_order_item_fulfillment()
    {
        check_ajax_referer('essenza_admin_nonce', 'nonce');

        if (! self::is_admin_authorized()) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'essenza-theme')], 403);
        }

        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $item_id  = isset($_POST['item_id']) ? absint($_POST['item_id']) : 0;
        $status   = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : 'in_stock';
        $carrier  = isset($_POST['carrier']) ? sanitize_text_field(wp_unslash($_POST['carrier'])) : '';
        $tracking = isset($_POST['tracking']) ? sanitize_text_field(wp_unslash($_POST['tracking'])) : '';
        $notify   = ! empty($_POST['notify_customer']);

        $allowed_statuses = class_exists('Essenza_Fulfillment_Core')
            ? array_keys(Essenza_Fulfillment_Core::get_item_statuses())
            : ['in_stock', 'supplier_ordered', 'awaiting_import', 'in_transit', 'ready_for_white_glove', 'delivered'];

        if (! in_array($status, $allowed_statuses, true)) {
            wp_send_json_error(['message' => __('Invalid fulfillment status.', 'essenza-theme')], 400);
        }

        $order = wc_get_order($order_id);
        if (! $order) {
            wp_send_json_error(['message' => __('Order not found.', 'essenza-theme')]);
        }

        $order_item = $order->get_item($item_id);
        if (! $order_item) {
            wp_send_json_error(['message' => __('Order line item not found.', 'essenza-theme')]);
        }

        $order_item->update_meta_data('_fulfillment_status', $status);
        $order_item->update_meta_data('_carrier_name', $carrier);
        $order_item->update_meta_data('_tracking_number', $tracking);
        $order_item->save();

        $shipments = $order->get_meta('_essenza_shipments') ?: [];
        $shipments[$item_id] = [
            'carrier'  => $carrier,
            'tracking' => $tracking,
            'status'   => $status,
            'updated'  => current_time('mysql'),
        ];
        $order->update_meta_data('_essenza_shipments', $shipments);

        // Automatically sync master order status using the shared Essenza_Fulfillment_Core rule
        if (class_exists('Essenza_Fulfillment_Core')) {
            Essenza_Fulfillment_Core::sync_master_order_status($order, $shipments);
        }

        $email_notice = '';
        if ($notify && class_exists('Essenza_Fulfillment_Core')) {
            $sent = Essenza_Fulfillment_Core::send_partial_shipment_notification_email($order, $item_id, $status, $carrier, $tracking);
            $email_notice = $sent
                ? ' ' . __('Dispatch email sent to client.', 'essenza-theme')
                : ' ' . __('(Note: local SMTP/mail server is not configured, so email was not sent.)', 'essenza-theme');
        }

        $order->save();

        wp_send_json_success([
            'message' => __('Line-item fulfillment updated successfully.', 'essenza-theme') . $email_notice,
            'order'   => self::get_order_row_payload($order),
        ]);
    }

    /**
     * AJAX: Update Master WooCommerce Order Status directly
     */
    public static function ajax_update_order_status()
    {
        check_ajax_referer('essenza_admin_nonce', 'nonce');

        if (! self::is_admin_authorized()) {
            wp_send_json_error(['message' => __('Unauthorized access.', 'essenza-theme')], 403);
        }

        $order_id   = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $new_status = isset($_POST['status']) ? sanitize_key(wp_unslash($_POST['status'])) : '';
        $new_status = preg_replace('/^wc-/', '', $new_status);

        $order = wc_get_order($order_id);
        if (! $order) {
            wp_send_json_error(['message' => __('Order not found.', 'essenza-theme')], 404);
        }

        if (! current_user_can('manage_woocommerce') && ! current_user_can('edit_shop_order', $order_id)) {
            wp_send_json_error(['message' => __('Unauthorized: You cannot edit this order.', 'essenza-theme')], 403);
        }

        $valid_statuses = [];
        foreach (array_keys(wc_get_order_statuses()) as $slug) {
            $valid_statuses[] = preg_replace('/^wc-/', '', $slug);
        }

        if (empty($new_status) || ! in_array($new_status, $valid_statuses, true)) {
            wp_send_json_error(['message' => __('Invalid master order status.', 'essenza-theme')], 400);
        }

        $order->set_status($new_status, __('Master order status updated via Operations Portal.', 'essenza-theme'));
        $order->save();

        wp_send_json_success([
            'message' => sprintf(__('Master status updated to %s.', 'essenza-theme'), wc_get_order_status_name($new_status)),
            'order'   => self::get_order_row_payload($order),
        ]);
    }
}

// Boot Controller
Essenza_Admin_Dashboard::init();
