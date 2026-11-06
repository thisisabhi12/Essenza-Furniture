<?php
require_once __DIR__ . '/wp-load.php';

$mimes = [
    'jpg|jpeg|jpe' => 'image/jpeg',
    'png'          => 'image/png',
    'webp'         => 'image/webp',
];

$test_files = [
    'chair.jpg',
    'chair.JPG',
    'chair.jpeg',
    'chair.jfif',
    'chair.png',
    'chair.PNG',
    'chair.webp',
    'chair.avif',
    'chair.gif',
    'unnamed (1).jpg',
    'Screenshot 2026-10-28 004120.png',
];

foreach ($test_files as $f) {
    $res = wp_check_filetype(strtolower(sanitize_file_name($f)), $mimes);
    echo "$f -> ext: " . ($res['ext'] ?: 'NULL') . " | type: " . ($res['type'] ?: 'NULL') . "\n";
}
exit(0);
