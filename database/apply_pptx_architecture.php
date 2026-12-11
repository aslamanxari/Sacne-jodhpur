<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();

// 1. Exact Slide 8 Digital Sanctuary Palette
$theme = [
    'primary_color' => '#2F4536',
    'accent_color'  => '#D97736',
    'header_bg'     => '#F6F4EF',
    'footer_bg'     => '#1E2D23',
];
$st = $pdo->prepare('UPDATE site_settings SET setting_value = ? WHERE setting_key = ?');
foreach ($theme as $k => $v) {
    $st->execute([$v, $k]);
}

// 2. Consolidate Header Navigation to 5 Pillars (Slide 5)
$pdo->exec('TRUNCATE TABLE menus');
$ins = $pdo->prepare('INSERT INTO menus (location, parent_id, title, url, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)');

$pillars = [
    ['About SACNE', '/school-overview', 1, [
        ['School Overview', '/school-overview', 1],
        ['School Philosophy', '/school-philosophy', 2],
        ['Director\'s Message', '/directors-message', 3],
        ['Governing Council', '/governing-council-members', 4],
        ['Sri Aurobindo Society', '/sri-aurobindo-society', 5],
        ['Consultant', '/consultant', 6],
    ]],
    ['Academics', '/curriculum', 2, [
        ['Integral Curriculum', '/curriculum', 1],
        ['3 to 5 Years', '/3-to-5-years', 2],
        ['5 to 7 Years', '/5-to-7-years', 3],
        ['7 to 13 Years', '/7-to-13-years', 4],
        ['13 to 18 Years', '/13-to-18-years', 5],
    ]],
    ['Campus Life', '/facilities', 3, [
        ['Interactive Campus Map', '/#campus-map', 1],
        ['Facilities & Labs', '/facilities', 2],
        ['Activities Gallery', '/activities-gallery', 3],
        ['Sports & Co-curriculars', '/activities', 4],
        ['Workshops', '/workshops', 5],
        ['Rotary Club', '/rotary-club', 6],
    ]],
    ['Admissions', '/admission', 4, [
        ['Digital Application Form', '/admission', 1],
        ['Prospectus', '/prospectus', 2],
        ['Fee Structure', '/fee-structure', 3],
        ['Transfer Certificate (TC)', '/transfer-certificate', 4],
    ]],
    ['Public Disclosures', '/mandatory-disclosure', 5, [
        ['Mandatory Disclosure Vault', '/mandatory-disclosure', 1],
        ['Affiliation Letter', '/affiliation-letter', 2],
        ['Affiliation Documents', '/affiliation-documents', 3],
        ['Important Links', '/important-links', 4],
    ]],
];

foreach ($pillars as [$title, $url, $order, $children]) {
    $ins->execute(['header', 0, $title, $url, $order]);
    $pid = (int)$pdo->lastInsertId();
    foreach ($children as [$cTitle, $cUrl, $cOrder]) {
        $ins->execute(['header', $pid, $cTitle, $cUrl, $cOrder]);
    }
}

$footerLinks = [
    ['About SACNE', '/school-overview', 1],
    ['Integral Curriculum', '/curriculum', 2],
    ['Admissions', '/admission', 3],
    ['Fee Structure', '/fee-structure', 4],
    ['Transfer Certificate', '/transfer-certificate', 5],
    ['Public Disclosures', '/mandatory-disclosure', 6],
    ['Activities Gallery', '/activities-gallery', 7],
    ['Career', '/career', 8],
    ['Contact Us', '/contact-us', 9],
];
foreach ($footerLinks as [$title, $url, $order]) {
    $ins->execute(['footer', 0, $title, $url, $order]);
}

echo "Updated Digital Sanctuary theme colors & 5-pillar navigation.\n";
