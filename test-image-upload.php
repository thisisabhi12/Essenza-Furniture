<?php
require_once __DIR__ . '/wp-load.php';

wp_set_current_user(1);

// Test image file
$sample_img = __DIR__ . '/wp-content/uploads/2026/10/bellagio-console.jpg';
if (!file_exists($sample_img)) {
    // find any jpg in uploads
    $imgs = glob(__DIR__ . '/wp-content/uploads/*/*/*.jpg');
    $sample_img = $imgs[0] ?? '';
}
echo "Sample image path: $sample_img\n";

$tmp_file = sys_get_temp_dir() . '/audit_test_img_' . uniqid() . '.jpg';
copy($sample_img, $tmp_file);

$_POST = [
    'action'             => 'essenza_admin_save_product',
    'security'           => wp_create_nonce('essenza_admin_nonce'),
    'product_id'         => '0',
    'title'              => 'Audit Image Armchair',
    'slug'               => 'audit-image-armchair',
    'sku'                => 'AUD-IMG-ARM-01',
    'regular_price'      => '1890.00',
    'sale_price'         => '',
    'stock_status'       => 'instock',
    'status'             => 'publish',
    'origin_type'        => 'local_supplier',
    'lead_time_label'    => 'Handcrafted • 2-3 weeks',
    'lead_time_min_days' => '14',
    'lead_time_max_days' => '21',
    'freight_tier'       => 'bulky_furniture',
    'cubic_meters'       => '0.6',
    'short_description'  => 'Local artisan armchair.',
    'description'        => 'Handmade in Melbourne with solid ash frame.',
    'categories'         => [31],
];
$_REQUEST = $_POST;
$_FILES = [
    'product_image' => [
        'name'     => 'audit-armchair.jpg',
        'type'     => 'image/jpeg',
        'tmp_name' => $tmp_file,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tmp_file),
    ]
];

add_filter('wp_die_ajax_handler', function() {
    return function($message) {
        throw new Exception("wp_die: " . $message);
    };
});

ob_start();
$res = null;
try {
    Essenza_Admin_Dashboard::ajax_save_product();
} catch (Exception $e) {
    $raw = ob_get_contents();
    $res = json_decode($raw, true);
    if (!$res) $res = ['raw' => $raw, 'error' => $e->getMessage()];
}
ob_end_clean();

echo "Result:\n" . print_r($res, true) . "\n";

$created_id = $res['data']['product']['id'] ?? 0;
if ($created_id > 0) {
    echo "Created Product with Image successfully! ID: $created_id\n";
    $thumb_id = get_post_thumbnail_id($created_id);
    echo "Thumbnail attachment ID: $thumb_id\n";
    $thumb_url = wp_get_attachment_url($thumb_id);
    echo "Thumbnail URL: $thumb_url\n";
    
    // Clean up
    wp_delete_post($created_id, true);
    if ($thumb_id) wp_delete_attachment($thumb_id, true);
    echo "Cleaned up product and attachment.\n";
}

exit(0);
