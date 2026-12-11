<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();
$theme = [
    'primary_color' => '#1D4E89', // Aurobindo Blue (Authority / Depth)
    'accent_color'  => '#D97736', // Terracotta Orange (Warmth / Earth)
    'header_bg'     => '#F6F4EF', // Soft Parchment
    'footer_bg'     => '#162B4D', // Deep Aurobindo Blue
];
$st = $pdo->prepare('UPDATE site_settings SET setting_value = ? WHERE setting_key = ?');
foreach ($theme as $k => $v) {
    $st->execute([$v, $k]);
}
echo "Applied Aurobindo Blue + Terracotta + Soft Parchment theme.\n";
