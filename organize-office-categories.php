<?php
/**
 * Organize all ~590 Rapidline products into the exact 9-group Office Furniture hierarchy.
 *
 * Usage:
 *   C:\xampp\php\php.exe d:\Essenza_Furniture\organize-office-categories.php
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only.\n");
}

define('WP_USE_THEMES', false);
require_once __DIR__ . '/wp-load.php';

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce is not active.\n");
    exit(1);
}

$json_path = __DIR__ . '/rapidline_export/products_data.json';
$json_by_url = [];
$json_by_sku = [];
if (file_exists($json_path)) {
    $records = json_decode(file_get_contents($json_path), true);
    if (is_array($records)) {
        foreach ($records as $r) {
            if (!empty($r['canonical_url'])) {
                $json_by_url[$r['canonical_url']] = $r;
            }
            if (!empty($r['sku'])) {
                $json_by_sku[strtoupper(trim($r['sku']))] = $r;
            }
        }
    }
}

/**
 * Exact 9-group hierarchy under Office Furniture.
 */
$HIERARCHY = [
    'Desking' => [
        'slug' => 'desking',
        'subs' => [
            'Standalone Workstations'       => 'standalone-workstations',
            'Height Adjustable Workstations'=> 'height-adjustable-workstations',
            'Corner Workstations'           => 'corner-workstations',
            'Modular Workstations'          => 'modular-workstations',
            'Desk Components & Screens'     => 'desk-components-screens',
            'Desk Pedestals & Caddies'      => 'desking-desk-pedestals-caddies',
        ],
    ],
    'Storage' => [
        'slug' => 'storage',
        'subs' => [
            'Lockers'                           => 'lockers',
            'Cupboards, Tambours & Accessories' => 'cupboards-tambours-accessories',
            'Filing Cabinets'                   => 'filing-cabinets',
            'Desk Pedestals & Caddies'          => 'storage-desk-pedestals-caddies',
            'Pigeon Hole Units'                 => 'pigeon-hole-units',
            'Desk Hutch'                        => 'desk-hutch',
            'Bookcase'                          => 'bookcase',
            'Wall Units & Credenzas'            => 'wall-units-credenzas',
            'Trolleys'                          => 'storage-trolleys',
        ],
    ],
    'Tables' => [
        'slug' => 'tables',
        'subs' => [
            'Meeting & General Purpose Tables' => 'meeting-general-purpose-tables',
            'Boardroom Tables'                 => 'boardroom-tables',
            'Coffee & Side Tables'             => 'coffee-side-tables',
            'High Bar Tables'                  => 'high-bar-tables',
            'Folding & Flip Top'               => 'folding-flip-top',
            'Table Components'                 => 'table-components',
        ],
    ],
    'Accessories' => [
        'slug' => 'accessories',
        'subs' => [
            'Privacy Screens'         => 'privacy-screens',
            'Whiteboards & Pinboards' => 'whiteboards-pinboards',
            'Monitor Arms'            => 'monitor-arms',
            'Rapid Wiring'            => 'rapid-wiring',
            'Lecterns'                => 'lecterns',
            'Gardens & Greenery'      => 'accessories-gardens-greenery',
            'Trolleys'                => 'accessories-trolleys',
        ],
    ],
    'Seating' => [
        'slug' => 'seating',
        'subs' => [
            'Executive Chairs'           => 'executive-chairs',
            'Operator Chairs'            => 'operator-chairs',
            'Mesh Chairs'                => 'mesh-chairs',
            'Lounge Chairs'              => 'seating-lounge-chairs',
            'Visitor Chairs'             => 'seating-visitor-chairs',
            'Conference & Event Chairs'  => 'conference-event-chairs',
            'Hospitality Chairs'         => 'hospitality-chairs',
            'Stools'                     => 'stools',
            'Ottomans'                   => 'seating-ottomans',
            'Chair Components'           => 'chair-components',
        ],
    ],
    'Reception' => [
        'slug' => 'reception',
        'subs' => [
            'Reception Counters' => 'reception-counters',
            'Ottomans'           => 'reception-ottomans',
            'Visitor Chairs'     => 'reception-visitor-chairs',
            'Lounge Chairs'      => 'reception-lounge-chairs',
            'Gardens & Greenery' => 'reception-gardens-greenery',
        ],
    ],
    'Browse' => [
        'slug' => 'browse',
        'subs' => [
            'By Collection'     => 'by-collection',
            'Custom Collection' => 'custom-collection',
            'New Release'       => 'new-release',
            'SALE ITEMS'        => 'sale-items',
        ],
    ],
    'Acouline' => [
        'slug' => 'acouline',
        'subs' => [
            'Wall Panels'               => 'wall-panels',
            'Ceiling Panels & Tiles'    => 'ceiling-panels-tiles',
            'Workstation Screens'       => 'workstation-screens',
            'Eco Panel Pinboards'       => 'eco-panel-pinboards',
            'Hanging Screens'           => 'hanging-screens',
            'Quickmount Acoustic Tiles' => 'quickmount-acoustic-tiles',
        ],
    ],
    'Acoustic Pods' => [
        'slug' => 'acoustic-pods',
        'subs' => [
            'B.Quiet Acoustic Pods' => 'b-quiet-acoustic-pods',
        ],
    ],
];

function essenza_get_or_create_cat(string $name, string $slug, int $parent_id): int {
    // 1. Check exact slug under parent or globally
    $by_slug = get_term_by('slug', $slug, 'product_cat');
    if ($by_slug) {
        if ((int) $by_slug->parent !== $parent_id || $by_slug->name !== $name) {
            wp_update_term((int) $by_slug->term_id, 'product_cat', [
                'name'   => $name,
                'parent' => $parent_id,
            ]);
        }
        return (int) $by_slug->term_id;
    }
    // 2. Check by name under same parent
    $existing = get_terms([
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'parent'     => $parent_id,
        'name'       => $name,
        'number'     => 1,
    ]);
    if (!is_wp_error($existing) && !empty($existing)) {
        wp_update_term((int) $existing[0]->term_id, 'product_cat', ['slug' => $slug]);
        return (int) $existing[0]->term_id;
    }
    $res = wp_insert_term($name, 'product_cat', [
        'slug'   => $slug,
        'parent' => $parent_id,
    ]);
    if (is_wp_error($res)) {
        if (isset($res->error_data['term_exists'])) {
            $tid = (int) $res->error_data['term_exists'];
            wp_update_term($tid, 'product_cat', ['parent' => $parent_id, 'name' => $name]);
            return $tid;
        }
        fwrite(STDERR, "Failed term $name ($slug): " . $res->get_error_message() . "\n");
        return 0;
    }
    return (int) $res['term_id'];
}

$office_id = essenza_get_or_create_cat('Office Furniture', 'office-furniture', 0);
if (!$office_id) {
    fwrite(STDERR, "Could not create Office Furniture root term.\n");
    exit(1);
}

$group_ids = [];
$sub_ids   = []; // [$group][$sub] => term_id
$target_term_ids = [$office_id];

foreach ($HIERARCHY as $g_name => $g_info) {
    $gid = essenza_get_or_create_cat($g_name, $g_info['slug'], $office_id);
    $group_ids[$g_name] = $gid;
    $target_term_ids[] = $gid;
    foreach ($g_info['subs'] as $s_name => $s_slug) {
        $sid = essenza_get_or_create_cat($s_name, $s_slug, $gid);
        $sub_ids[$g_name][$s_name] = $sid;
        $target_term_ids[] = $sid;
    }
}
$target_term_ids = array_values(array_unique(array_filter($target_term_ids)));

/**
 * Determine [Group, Subcategory] (or multiple pairs for Reception/Browse overlap) for a Rapidline product.
 */
function essenza_classify_rapidline_product(string $title, string $sku, string $cat, string $sub, string $desc): array {
    $hay_meta  = strtolower(trim($cat . ' ' . $sub));
    $hay_title = strtolower(trim($title . ' ' . $sku));
    $hay_all   = $hay_meta . ' ' . $hay_title . ' ' . strtolower(wp_strip_all_tags($desc));

    // 1. Acoustic Pods
    if (str_contains($hay_all, 'b.quiet') || str_contains($hay_all, 'acoustic pod') || str_contains($hay_meta, 'acoustic pods')) {
        return [['Acoustic Pods', 'B.Quiet Acoustic Pods']];
    }

    // 2. Acouline
    if (str_contains($hay_meta, 'acouline') || str_contains($hay_title, 'acouline') || str_contains($hay_meta, 'eco panels') || str_contains($hay_title, 'eco panel')) {
        if (str_contains($hay_all, 'quickmount') || str_contains($hay_all, 'quick mount')) {
            return [['Acouline', 'Quickmount Acoustic Tiles']];
        }
        if (str_contains($hay_all, 'hanging')) {
            return [['Acouline', 'Hanging Screens']];
        }
        if (str_contains($hay_all, 'ceiling')) {
            return [['Acouline', 'Ceiling Panels & Tiles']];
        }
        if (str_contains($hay_all, 'pinboard')) {
            return [['Acouline', 'Eco Panel Pinboards']];
        }
        if (str_contains($hay_all, 'workstation screen') || str_contains($hay_all, 'desk screen') || str_contains($hay_all, 'privacy screen')) {
            return [['Acouline', 'Workstation Screens']];
        }
        return [['Acouline', 'Wall Panels']];
    }

    // 3. Reception (Counters + Reception items)
    if (str_contains($hay_all, 'reception counter') || str_contains($hay_meta, 'reception counters')) {
        return [['Reception', 'Reception Counters']];
    }

    // 4. Storage
    if (str_contains($hay_all, 'locker') || str_contains($hay_title, 'butterfly lock')) {
        return [['Storage', 'Lockers']];
    }
    if (str_contains($hay_all, 'tambour') || str_contains($hay_all, 'cupboard') || str_contains($hay_all, 'wardrobe unit') || str_contains($hay_all, 'slotted shelf') || str_contains($hay_all, 'pull out file')) {
        return [['Storage', 'Cupboards, Tambours & Accessories']];
    }
    if (str_contains($hay_all, 'filing cabinet')) {
        return [['Storage', 'Filing Cabinets']];
    }
    if (str_contains($hay_all, 'pigeon hole')) {
        return [['Storage', 'Pigeon Hole Units']];
    }
    if (str_contains($hay_all, 'hutch')) {
        return [['Storage', 'Desk Hutch']];
    }
    if (str_contains($hay_all, 'bookcase')) {
        return [['Storage', 'Bookcase']];
    }
    if (str_contains($hay_all, 'credenza') || str_contains($hay_all, 'wall unit')) {
        return [['Storage', 'Wall Units & Credenzas']];
    }
    if (str_contains($hay_all, 'pedestal') || str_contains($hay_all, 'caddy') || str_contains($hay_all, 'caddies') || str_contains($hay_all, 'mobile drawer')) {
        return [['Storage', 'Desk Pedestals & Caddies'], ['Desking', 'Desk Pedestals & Caddies']];
    }
    if (str_contains($hay_all, 'trolley') || str_contains($hay_all, 'trolleys')) {
        if (str_contains($hay_meta, 'chair') || str_contains($hay_all, 'chair trolley')) {
            return [['Accessories', 'Trolleys']];
        }
        return [['Storage', 'Trolleys'], ['Accessories', 'Trolleys']];
    }

    // 5. Accessories
    if (str_contains($hay_all, 'monitor arm') || str_contains($hay_all, 'tv mount') || str_contains($hay_all, 'laptop stand')) {
        return [['Accessories', 'Monitor Arms']];
    }
    if (str_contains($hay_all, 'whiteboard') || str_contains($hay_all, 'pinboard')) {
        return [['Accessories', 'Whiteboards & Pinboards']];
    }
    if (str_contains($hay_all, 'lectern')) {
        return [['Accessories', 'Lecterns']];
    }
    if (str_contains($hay_all, 'garden') || str_contains($hay_all, 'greenery') || str_contains($hay_all, 'planter')) {
        return [['Accessories', 'Gardens & Greenery'], ['Reception', 'Gardens & Greenery']];
    }
    if (str_contains($hay_meta, 'rapid wiring') || str_contains($hay_all, 'power rail') || str_contains($hay_all, 'power module') || str_contains($hay_all, 'soft wiring') || str_contains($hay_all, 'usb charging') || str_contains($hay_all, 'table box') || str_contains($hay_all, 'starter lead') || str_contains($hay_all, 'interconnect') || str_contains($hay_all, 'gpo')) {
        return [['Accessories', 'Rapid Wiring']];
    }

    // 6. Seating
    if (str_contains($hay_meta, 'chair components') || str_contains($hay_all, 'castor') || str_contains($hay_all, 'gas lift') || str_contains($hay_all, 'chair base') || str_contains($hay_all, 'armrest')) {
        return [['Seating', 'Chair Components']];
    }
    if (str_contains($hay_meta, 'executive chairs') || str_contains($hay_title, 'executive')) {
        return [['Seating', 'Executive Chairs']];
    }
    if (str_contains($hay_meta, 'operator chairs') || str_contains($hay_title, 'operator') || str_contains($hay_title, 'task chair')) {
        return [['Seating', 'Operator Chairs']];
    }
    if (str_contains($hay_meta, 'mesh chairs') || str_contains($hay_title, 'mesh')) {
        return [['Seating', 'Mesh Chairs']];
    }
    if (str_contains($hay_meta, 'hospitality chairs') || str_contains($hay_title, 'hospitality')) {
        return [['Seating', 'Hospitality Chairs']];
    }
    if (str_contains($hay_meta, 'conference') || str_contains($hay_title, 'conference chair') || str_contains($hay_title, 'meeting chair')) {
        return [['Seating', 'Conference & Event Chairs']];
    }
    if (str_contains($hay_meta, 'ottoman') || str_contains($hay_title, 'ottoman')) {
        return [['Seating', 'Ottomans'], ['Reception', 'Ottomans']];
    }
    if (str_contains($hay_meta, 'lounge') || str_contains($hay_title, 'lounge') || str_contains($hay_title, 'sofa') || str_contains($hay_title, 'booth')) {
        return [['Seating', 'Lounge Chairs'], ['Reception', 'Lounge Chairs']];
    }
    if (str_contains($hay_meta, 'visitor') || str_contains($hay_title, 'visitor')) {
        return [['Seating', 'Visitor Chairs'], ['Reception', 'Visitor Chairs']];
    }
    if (str_contains($hay_meta, 'stool') || str_contains($hay_title, 'stool')) {
        return [['Seating', 'Stools']];
    }
    if (str_contains($hay_meta, 'seating') || str_contains($hay_title, 'chair')) {
        return [['Seating', 'Operator Chairs']];
    }

    // 7. Tables
    if (str_contains($hay_meta, 'boardroom') || str_contains($hay_title, 'boardroom')) {
        return [['Tables', 'Boardroom Tables']];
    }
    if (str_contains($hay_meta, 'high bar') || str_contains($hay_title, 'bar table') || str_contains($hay_title, 'high table')) {
        return [['Tables', 'High Bar Tables']];
    }
    if (str_contains($hay_meta, 'coffee') || str_contains($hay_title, 'coffee table') || str_contains($hay_title, 'side table')) {
        return [['Tables', 'Coffee & Side Tables']];
    }
    if (str_contains($hay_meta, 'folding') || str_contains($hay_meta, 'flip') || str_contains($hay_title, 'folding') || str_contains($hay_title, 'flip')) {
        return [['Tables', 'Folding & Flip Top']];
    }
    if (str_contains($hay_meta, 'table components') || str_contains($hay_title, 'table base') || str_contains($hay_title, 'table leg') || str_contains($hay_title, 'table frame') || str_contains($hay_title, 'table top')) {
        return [['Tables', 'Table Components']];
    }
    if (str_contains($hay_meta, 'meeting') || str_contains($hay_meta, 'tables') || str_contains($hay_title, 'table')) {
        return [['Tables', 'Meeting & General Purpose Tables']];
    }

    // 8. Desking & Screens
    if (str_contains($hay_meta, 'privacy screens') || str_contains($hay_title, 'privacy screen') || str_contains($hay_title, 'acoustic screen')) {
        return [['Accessories', 'Privacy Screens']];
    }
    if (str_contains($hay_meta, 'height adjustable') || str_contains($hay_title, 'height adjustable') || str_contains($hay_title, 'sit stand') || str_contains($hay_title, 'boost') || str_contains($hay_title, 'halo')) {
        if (str_contains($hay_title, 'bracket') || str_contains($hay_title, 'cable tray') || str_contains($hay_title, 'modesty') || str_contains($hay_title, 'screen') || str_contains($hay_title, 'bridge') || str_contains($hay_title, 'snake') || str_contains($hay_title, 'batten')) {
            return [['Desking', 'Desk Components & Screens']];
        }
        return [['Desking', 'Height Adjustable Workstations']];
    }
    if (str_contains($hay_meta, 'corner workstation') || str_contains($hay_title, 'corner workstation') || str_contains($hay_title, 'corner desk')) {
        return [['Desking', 'Corner Workstations']];
    }
    if (str_contains($hay_meta, 'modular workstation') || str_contains($hay_title, 'modular') || str_contains($hay_title, 'back to back') || str_contains($hay_title, 'pod')) {
        return [['Desking', 'Modular Workstations']];
    }
    if (str_contains($hay_meta, 'desk components') || str_contains($hay_title, 'modesty') || str_contains($hay_title, 'cable tray') || str_contains($hay_title, 'screen') || str_contains($hay_title, 'desk top') || str_contains($hay_title, 'beam') || str_contains($hay_title, 'leg')) {
        return [['Desking', 'Desk Components & Screens']];
    }
    if (str_contains($hay_meta, 'desking') || str_contains($hay_meta, 'standalone') || str_contains($hay_title, 'desk') || str_contains($hay_title, 'workstation')) {
        return [['Desking', 'Standalone Workstations']];
    }

    // 9. Browse (Clearance / New Release / Custom Collection / By Collection)
    if (str_contains($hay_meta, 'clearance') || str_contains($hay_all, 'clearance') || str_contains($hay_all, 'sale')) {
        return [['Browse', 'SALE ITEMS']];
    }
    if (str_contains($hay_meta, 'new release')) {
        return [['Browse', 'New Release']];
    }
    if (str_contains($hay_meta, 'custom collection')) {
        return [['Browse', 'Custom Collection']];
    }
    if (str_contains($hay_meta, 'reception')) {
        return [['Reception', 'Reception Counters']];
    }

    // Fallback: By Collection
    return [['Browse', 'By Collection']];
}

// Gather all Rapidline products
$rapidline_ids = get_posts([
    'post_type'      => 'product',
    'post_status'    => ['publish', 'draft', 'private'],
    'posts_per_page' => -1,
    'fields'         => 'ids',
    'meta_key'       => '_rapidline_canonical_url',
]);

// Include RAPIDWIRINGBRDMEET if it lacks _rapidline_canonical_url
$extra_id = wc_get_product_id_by_sku('RAPIDWIRINGBRDMEET');
if ($extra_id && !in_array($extra_id, $rapidline_ids, true)) {
    $rapidline_ids[] = $extra_id;
}

$uncat_term = get_term_by('slug', 'uncategorized', 'product_cat');
$uncat_id   = $uncat_term ? (int) $uncat_term->term_id : 0;

$group_order = array_flip(array_keys($HIERARCHY));
$sort_rows = [];
$unmatched = [];

foreach ($rapidline_ids as $pid) {
    $product = wc_get_product($pid);
    if (!$product) {
        continue;
    }
    $title = $product->get_name();
    $sku   = $product->get_sku();
    $desc  = $product->get_short_description() . ' ' . $product->get_description();
    $url   = (string) get_post_meta($pid, '_rapidline_canonical_url', true);

    $rec = $json_by_url[$url] ?? ($sku !== '' ? ($json_by_sku[strtoupper($sku)] ?? null) : null);
    $raw_cat = $rec['category'] ?? '';
    $raw_sub = $rec['subcategory'] ?? '';

    $pairs = essenza_classify_rapidline_product($title, (string) $sku, (string) $raw_cat, (string) $raw_sub, $desc);

    // Also add Browse tags if raw metadata indicates Clearance / New Release / Custom Collection
    $meta_lower = strtolower($raw_cat . ' ' . $raw_sub);
    if (str_contains($meta_lower, 'clearance')) {
        $pairs[] = ['Browse', 'SALE ITEMS'];
    }
    if (str_contains($meta_lower, 'new ')) {
        $pairs[] = ['Browse', 'New Release'];
    }
    if (str_contains($meta_lower, 'custom collection')) {
        $pairs[] = ['Browse', 'Custom Collection'];
    }

    $cat_term_ids = [$office_id];
    $primary_group = $pairs[0][0];
    foreach ($pairs as [$g, $s]) {
        if (!empty($group_ids[$g])) {
            $cat_term_ids[] = $group_ids[$g];
        }
        if (!empty($sub_ids[$g][$s])) {
            $cat_term_ids[] = $sub_ids[$g][$s];
        }
    }
    $cat_term_ids = array_values(array_unique(array_filter($cat_term_ids)));

    if ($primary_group === 'Browse' && $pairs[0][1] === 'By Collection') {
        $unmatched[] = "$sku | $title ($raw_cat -> $raw_sub)";
    }

    // Replace product_cat terms cleanly (removes fragmented crawl categories & Uncategorized)
    wp_set_object_terms($pid, $cat_term_ids, 'product_cat', false);

    $sort_rows[] = [
        'id'    => $pid,
        'group' => $group_order[$primary_group] ?? 99,
        'title' => strtolower($title),
        'sku'   => strtolower((string) $sku),
    ];
}

// Sort products cleanly by Group -> Title -> SKU and assign menu_order
usort($sort_rows, function ($a, $b) {
    return [$a['group'], $a['title'], $a['sku']] <=> [$b['group'], $b['title'], $b['sku']];
});

global $wpdb;
foreach ($sort_rows as $idx => $row) {
    $wpdb->update($wpdb->posts, ['menu_order' => ($idx + 1) * 10], ['ID' => $row['id']]);
}

// Clean up empty/fragmented Rapidline sub-terms under Office Furniture that are NOT in our 9-group hierarchy
$all_terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
$deleted_old_terms = 0;
foreach ($all_terms as $t) {
    $tid = (int) $t->term_id;
    if ($tid === $uncat_id || in_array($tid, $target_term_ids, true)) {
        continue;
    }
    // Check if descendant of Office Furniture or count == 0 and not Living/Dining/etc.
    $ancestors = get_ancestors($tid, 'product_cat');
    if (in_array($office_id, $ancestors, true)) {
        wp_delete_term($tid, 'product_cat');
        $deleted_old_terms++;
    }
}

// Recount terms
$all_target_terms = get_terms(['taxonomy' => 'product_cat', 'include' => $target_term_ids, 'hide_empty' => false]);
wp_update_term_count_now($target_term_ids, 'product_cat');
flush_rewrite_rules();

// Verification Report
echo "=== RAPIDLINE CATEGORY ORGANIZATION REPORT ===\n";
echo "Total Rapidline products processed: " . count($sort_rows) . "\n";
echo "Deleted fragmented legacy terms: $deleted_old_terms\n\n";

$office_term = get_term($office_id, 'product_cat');
echo "Office Furniture (office-furniture): {$office_term->count}\n";
foreach ($HIERARCHY as $g_name => $g_info) {
    $g_term = get_term($group_ids[$g_name], 'product_cat');
    echo "\n[$g_name] ({$g_info['slug']}): {$g_term->count}\n";
    foreach ($g_info['subs'] as $s_name => $s_slug) {
        $s_term = get_term($sub_ids[$g_name][$s_name], 'product_cat');
        echo "  - $s_name ($s_slug): {$s_term->count}\n";
    }
}

echo "\nFallback 'By Collection' items (" . count($unmatched) . "):\n";
foreach (array_slice($unmatched, 0, 30) as $u) {
    echo "  * $u\n";
}
