<?php
require_once __DIR__ . '/wp-load.php';

$users = get_users(['role' => 'administrator']);
echo "Administrators in DB:\n";
foreach ($users as $u) {
    echo " - ID: {$u->ID}, Login: {$u->user_login}, Email: {$u->user_email}\n";
}

$page = get_page_by_path('admin-dashboard');
echo "Admin Dashboard page ID: " . ($page ? $page->ID : 'NOT FOUND') . "\n";
if ($page) {
    echo "Page Template: " . get_post_meta($page->ID, '_wp_page_template', true) . "\n";
    echo "Page Status: " . $page->post_status . "\n";
}
exit(0);
