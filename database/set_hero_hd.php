<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();
$row = $pdo->query("SELECT content_json FROM home_sections WHERE section_key = 'hero_slider'")->fetch();
$data = json_decode($row['content_json'], true) ?: [];
$data['slides'][0]['image'] = 'sacne/2026/11/DSC_8609-scaled.jpg';
$pdo->prepare("UPDATE home_sections SET content_json = ? WHERE section_key = 'hero_slider'")
    ->execute([json_encode($data, JSON_UNESCAPED_UNICODE)]);

echo "Hero image updated to 2560x1707 DSC_8609-scaled.jpg\n";
