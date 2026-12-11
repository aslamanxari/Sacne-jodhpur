<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();

// Apply Digital Sanctuary palette from SACNE_Digital_Sanctuary-2.pptx (Slide 8)
$theme = [
    'primary_color' => '#2B3F31',
    'accent_color'  => '#D97736',
    'header_bg'     => '#F6F4EF',
    'footer_bg'     => '#1E2D23',
];
$stmt = $pdo->prepare('UPDATE site_settings SET setting_value = ? WHERE setting_key = ?');
foreach ($theme as $k => $v) {
    $stmt->execute([$v, $k]);
}

// Align pin coordinates with the generated isometric campus-map.jpg
$coords = [
    1 => [39.0, 64.0],
    2 => [21.0, 44.0],
    3 => [50.0, 23.0],
    4 => [50.0, 49.0],
    5 => [79.0, 46.0],
    6 => [79.0, 75.0],
    7 => [67.0, 62.0],
];
$upPin = $pdo->prepare('UPDATE campus_map_pins SET x_percent = ?, y_percent = ? WHERE id = ?');
foreach ($coords as $id => [$x, $y]) {
    $upPin->execute([$x, $y, $id]);
}

echo "Applied Digital Sanctuary theme & aligned campus map pin coordinates.\n";
