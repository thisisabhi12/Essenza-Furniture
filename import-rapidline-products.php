<?php
/**
 * Repeatable Rapidline -> WooCommerce Importer for Essenza Furniture.
 *
 * Usage:
 *   C:\xampp\php\php.exe d:\Essenza_Furniture\import-rapidline-products.php [--limit=N]
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

define('WP_USE_THEMES', false);
require_once __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce is not active.\n");
    exit(1);
}

$limit = 0;
foreach ($argv as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = (int) $m[1];
    }
}

$json_path = __DIR__ . '/rapidline_export/products_data.json';
$img_dir   = __DIR__ . '/rapidline_export/images';

if (!file_exists($json_path)) {
    fwrite(STDERR, "Missing $json_path\n");
    exit(1);
}

$records = json_decode(file_get_contents($json_path), true);
if (!is_array($records)) {
    fwrite(STDERR, "Failed to decode $json_path\n");
    exit(1);
}

// Keep only essential WooCommerce/WP image sizes during bulk import for speed.
add_filter('intermediate_image_sizes_advanced', function ($sizes) {
    return array_intersect_key($sizes, array_flip(['thumbnail', 'medium', 'woocommerce_thumbnail', 'woocommerce_single']));
});

/**
 * Ensure a product_cat term exists under an optional parent term_id.
 */
function essenza_ensure_product_cat(string $name, int $parent_id = 0, string $preferred_slug = ''): int {
    $name = trim($name);
    if ($name === '') {
        return 0;
    }
    $slug = $preferred_slug !== '' ? $preferred_slug : sanitize_title($name);
    $existing = get_terms([
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'parent'     => $parent_id,
        'name'       => $name,
        'number'     => 1,
    ]);
    if (!is_wp_error($existing) && !empty($existing)) {
        return (int) $existing[0]->term_id;
    }
    $by_slug = get_term_by('slug', $slug, 'product_cat');
    if ($by_slug && (int) $by_slug->parent === $parent_id) {
        return (int) $by_slug->term_id;
    }
    $res = wp_insert_term($name, 'product_cat', [
        'parent' => $parent_id,
        'slug'   => $slug,
    ]);
    if (is_wp_error($res)) {
        if (isset($res->error_data['term_exists'])) {
            return (int) $res->error_data['term_exists'];
        }
        return 0;
    }
    return (int) $res['term_id'];
}

/**
 * Ensure shipping class exists.
 */
function essenza_ensure_shipping_class(string $slug, string $name): int {
    $term = get_term_by('slug', $slug, 'product_shipping_class');
    if ($term) {
        return (int) $term->term_id;
    }
    $res = wp_insert_term($name, 'product_shipping_class', ['slug' => $slug]);
    if (is_wp_error($res)) {
        return 0;
    }
    return (int) $res['term_id'];
}

/**
 * Import a local image file into WordPress Media Library, deduplicated by filename.
 */
function essenza_import_local_image(string $filepath, string $filename, int $parent_post_id = 0): int {
    static $cache = [];
    if (isset($cache[$filename])) {
        return $cache[$filename];
    }

    $existing = get_posts([
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_key'       => '_rapidline_image_filename',
        'meta_value'     => $filename,
    ]);
    if (!empty($existing)) {
        $cache[$filename] = (int) $existing[0];
        return $cache[$filename];
    }

    if (!file_exists($filepath)) {
        return 0;
    }

    $upload_dir = wp_upload_dir();
    if (!empty($upload_dir['error'])) {
        return 0;
    }

    $dest_name = wp_unique_filename($upload_dir['path'], $filename);
    $dest_path = trailingslashit($upload_dir['path']) . $dest_name;
    if (!@copy($filepath, $dest_path)) {
        return 0;
    }

    $filetype = wp_check_filetype($dest_name, null);
    $attachment = [
        'guid'           => trailingslashit($upload_dir['url']) . $dest_name,
        'post_mime_type' => $filetype['type'] ?: 'image/jpeg',
        'post_title'     => preg_replace('/\.[^.]+$/', '', $filename),
        'post_content'   => '',
        'post_status'    => 'inherit',
    ];

    $attach_id = wp_insert_attachment($attachment, $dest_path, $parent_post_id);
    if (is_wp_error($attach_id) || !$attach_id) {
        @unlink($dest_path);
        return 0;
    }

    $attach_data = wp_generate_attachment_metadata($attach_id, $dest_path);
    if (is_array($attach_data)) {
        wp_update_attachment_metadata($attach_id, $attach_data);
    }
    update_post_meta($attach_id, '_rapidline_image_filename', $filename);

    $cache[$filename] = (int) $attach_id;
    return (int) $attach_id;
}

function essenza_clean_rapidline_html(string $html): string {
    $html = preg_replace('/<div class="stock-by-state">.*?<\/div>/is', '', $html);
    return trim((string) $html);
}

$office_cat_id = essenza_ensure_product_cat('Office Furniture', 0, 'office-furniture');
if (!$office_cat_id) {
    fwrite(STDERR, "Failed to create/find Office Furniture category.\n");
    exit(1);
}
$shipping_class_id = essenza_ensure_shipping_class('rapidline-warehouse', 'Rapidline Warehouse');

$created = 0;
$skipped = 0;
$errors  = 0;
$processed = 0;

foreach ($records as $r) {
    if ($limit > 0 && $processed >= $limit) {
        break;
    }
    $processed++;

    $canonical_url = trim((string) ($r['canonical_url'] ?? ''));
    $sku           = trim((string) ($r['sku'] ?? ''));
    $name          = trim((string) ($r['name'] ?? ''));

    if ($name === '' || $canonical_url === '') {
        $errors++;
        continue;
    }

    // Check if already imported by canonical URL.
    $existing_by_url = get_posts([
        'post_type'      => 'product',
        'post_status'    => ['publish', 'draft', 'private'],
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_key'       => '_rapidline_canonical_url',
        'meta_value'     => $canonical_url,
    ]);
    if (!empty($existing_by_url)) {
        $skipped++;
        continue;
    }

    // Check if SKU already exists in WooCommerce.
    if ($sku !== '') {
        $sku_product_id = wc_get_product_id_by_sku($sku);
        if ($sku_product_id) {
            $sku_url = get_post_meta($sku_product_id, '_rapidline_canonical_url', true);
            if ($sku_url !== '') {
                $skipped++;
            } else {
                echo "SKIP (SKU conflict with existing non-Rapidline product): $sku | $name\n";
                $skipped++;
            }
            continue;
        }
    }

    try {
        // Categories: Office Furniture -> Category -> Subcategory
        $cat_ids = [$office_cat_id];
        $cat_name = trim((string) ($r['category'] ?? ''));
        $sub_name = trim((string) ($r['subcategory'] ?? ''));
        $cat_id = 0;
        if ($cat_name !== '' && strcasecmp($cat_name, 'Office Furniture') !== 0) {
            $cat_id = essenza_ensure_product_cat($cat_name, $office_cat_id);
            if ($cat_id) {
                $cat_ids[] = $cat_id;
            }
        }
        if ($sub_name !== '' && strcasecmp($sub_name, $cat_name) !== 0) {
            $parent_for_sub = $cat_id ?: $office_cat_id;
            $sub_id = essenza_ensure_product_cat($sub_name, $parent_for_sub);
            if ($sub_id) {
                $cat_ids[] = $sub_id;
            }
        }
        $cat_ids = array_values(array_unique(array_filter($cat_ids)));

        $variations = is_array($r['variations'] ?? null) ? $r['variations'] : [];
        $has_variations = count($variations) > 0;

        $product = $has_variations ? new WC_Product_Variable() : new WC_Product_Simple();
        $product->set_name($name);
        $product->set_status('publish');
        $product->set_catalog_visibility('visible');
        if ($sku !== '') {
            $product->set_sku($sku);
        }

        $short_desc = essenza_clean_rapidline_html((string) ($r['short_description'] ?? ''));
        $full_desc  = essenza_clean_rapidline_html((string) ($r['description'] ?? ''));
        $product->set_short_description($short_desc);
        $product->set_description($full_desc !== '' ? $full_desc : $short_desc);

        $dims = is_array($r['dimensions_weight'] ?? null) ? $r['dimensions_weight'] : [];
        if (!empty($dims['length_cm'])) {
            $product->set_length((string) $dims['length_cm']);
        }
        if (!empty($dims['width_cm'])) {
            $product->set_width((string) $dims['width_cm']);
        }
        if (!empty($dims['height_cm'])) {
            $product->set_height((string) $dims['height_cm']);
        }
        if (!empty($dims['weight_kg']) && (float) $dims['weight_kg'] > 0) {
            $product->set_weight((string) $dims['weight_kg']);
        }

        $product->set_stock_status('instock');
        $product->set_manage_stock(false);
        $product->set_category_ids($cat_ids);
        if ($shipping_class_id) {
            $product->set_shipping_class_id($shipping_class_id);
        }

        $base_price = trim((string) ($r['price'] ?? ''));
        if (!$has_variations && $base_price !== '' && is_numeric($base_price)) {
            $product->set_regular_price($base_price);
        }

        // Build product attributes if variable.
        $attr_map = [];
        if ($has_variations) {
            foreach ($variations as $v) {
                $v_attrs = is_array($v['attributes'] ?? null) ? $v['attributes'] : [];
                foreach ($v_attrs as $k => $val) {
                    $k_clean = trim((string) $k);
                    if ($k_clean === '') {
                        continue;
                    }
                    $vals = is_array($val) ? $val : [$val];
                    foreach ($vals as $one) {
                        $one_clean = trim((string) $one);
                        if ($one_clean !== '') {
                            $attr_map[$k_clean][$one_clean] = true;
                        }
                    }
                }
            }
            $wc_attrs = [];
            $pos = 0;
            foreach ($attr_map as $attr_key => $vals_set) {
                $attr_obj = new WC_Product_Attribute();
                $attr_obj->set_id(0);
                $attr_obj->set_name(ucwords(str_replace(['_', '-'], ' ', $attr_key)));
                $attr_obj->set_options(array_keys($vals_set));
                $attr_obj->set_position($pos++);
                $attr_obj->set_visible(true);
                $attr_obj->set_variation(true);
                $wc_attrs[] = $attr_obj;
            }
            if (!empty($wc_attrs)) {
                $product->set_attributes($wc_attrs);
            }
        }

        $product_id = $product->save();
        update_post_meta($product_id, '_rapidline_canonical_url', $canonical_url);
        update_post_meta($product_id, '_rapidline_imported_at', gmdate('c'));

        // Import images (featured + up to 4 gallery images).
        $local_images = is_array($r['local_images'] ?? null) ? $r['local_images'] : [];
        $image_ids = [];
        foreach (array_slice($local_images, 0, 5) as $fname) {
            $fname = basename((string) $fname);
            if ($fname === '') {
                continue;
            }
            $aid = essenza_import_local_image($img_dir . '/' . $fname, $fname, $product_id);
            if ($aid) {
                $image_ids[] = $aid;
            }
        }
        if (!empty($image_ids)) {
            $product->set_image_id($image_ids[0]);
            if (count($image_ids) > 1) {
                $product->set_gallery_image_ids(array_slice($image_ids, 1));
            }
            $product->save();
        }

        // Create variations.
        if ($has_variations) {
            foreach ($variations as $v) {
                $v_sku   = trim((string) ($v['sku'] ?? ''));
                $v_attrs = is_array($v['attributes'] ?? null) ? $v['attributes'] : [];
                if ($v_sku === '' && empty($v_attrs)) {
                    continue;
                }
                if ($v_sku !== '' && wc_get_product_id_by_sku($v_sku)) {
                    $v_sku = ''; // Avoid duplicate SKU collision on variation.
                }
                $var_obj = new WC_Product_Variation();
                $var_obj->set_parent_id($product_id);
                if ($v_sku !== '') {
                    $var_obj->set_sku($v_sku);
                }
                $formatted_attrs = [];
                foreach ($v_attrs as $k => $val) {
                    $label = ucwords(str_replace(['_', '-'], ' ', trim((string) $k)));
                    $val_str = is_array($val) ? implode(', ', $val) : trim((string) $val);
                    if ($label !== '' && $val_str !== '') {
                        $formatted_attrs[sanitize_title($label)] = $val_str;
                    }
                }
                $var_obj->set_attributes($formatted_attrs);
                $var_obj->set_status('publish');
                $var_obj->set_stock_status('instock');
                $var_obj->set_manage_stock(false);
                $v_price = trim((string) ($v['price'] ?? ''));
                if ($v_price !== '' && is_numeric($v_price)) {
                    $var_obj->set_regular_price($v_price);
                } elseif ($base_price !== '' && is_numeric($base_price)) {
                    $var_obj->set_regular_price($base_price);
                }
                $var_obj->save();
            }
            WC_Product_Variable::sync($product_id);
        }

        $created++;

        if ($created % 20 === 0) {
            echo "Imported $created products so far...\n";
        }
    } catch (Throwable $e) {
        $errors++;
        fwrite(STDERR, "ERROR importing $sku ($name): " . $e->getMessage() . "\n");
    }
}

if (function_exists('wc_recount_terms')) {
    wc_recount_terms();
} else {
    wp_update_term_count_now([$office_cat_id], 'product_cat');
}
flush_rewrite_rules();

$office_term = get_term($office_cat_id, 'product_cat');
echo "DONE: created=$created skipped=$skipped errors=$errors\n";
echo "Office Furniture term_id=$office_cat_id count=" . ($office_term ? $office_term->count : 0) . " url=" . get_term_link($office_cat_id, 'product_cat') . "\n";
