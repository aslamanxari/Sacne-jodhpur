<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();
$rows = $pdo->query("SELECT id, image_path FROM gallery_items WHERE image_path LIKE 'sacne/%'")->fetchAll();
$upd = $pdo->prepare('UPDATE gallery_items SET image_path = ? WHERE id = ?');
foreach ($rows as $r) {
    $upd->execute(['hero/campus-hall-banner.jpg', $r['id']]);
    echo "Updated gallery_items id={$r['id']} -> hero/campus-hall-banner.jpg\n";
}
