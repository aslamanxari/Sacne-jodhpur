<?php
declare(strict_types=1);

/**
 * Organizes public/uploads/ into clean semantic folders with readable filenames
 * and updates all database references accordingly.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';

$pdo = db();

function move_upload(?string $oldRel, string $newRel): ?string
{
    if (!$oldRel) {
        return null;
    }
    $oldFull = UPLOAD_PATH . '/' . ltrim($oldRel, '/');
    $newFull = UPLOAD_PATH . '/' . ltrim($newRel, '/');

    if (is_file($newFull)) {
        return $newRel;
    }
    if (!is_file($oldFull)) {
        return $oldRel;
    }
    $dir = dirname($newFull);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    if (@rename($oldFull, $newFull) || @copy($oldFull, $newFull)) {
        return $newRel;
    }
    return $oldRel;
}

echo "1. Organizing branding...\n";
$logoNew = move_upload(setting('logo_path'), 'branding/school-logo.jpg');
$favNew  = move_upload(setting('favicon_path'), 'branding/school-favicon.jpg');
$pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = 'logo_path'")->execute([$logoNew]);
$pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = 'favicon_path'")->execute([$favNew]);

echo "2. Organizing hero banner...\n";
$heroRow = $pdo->query("SELECT content_json FROM home_sections WHERE section_key = 'hero_slider'")->fetch();
if ($heroRow) {
    $heroData = json_decode($heroRow['content_json'], true) ?: [];
    if (!empty($heroData['slides'][0]['image'])) {
        $heroData['slides'][0]['image'] = move_upload($heroData['slides'][0]['image'], 'hero/campus-hall-banner.jpg');
    }
    if (!empty($heroData['slides'][0]['video'])) {
        $heroData['slides'][0]['video'] = move_upload($heroData['slides'][0]['video'], 'campus-map/activity-hall-nukkad-natak.mp4');
    }
    $pdo->prepare("UPDATE home_sections SET content_json = ? WHERE section_key = 'hero_slider'")
        ->execute([json_encode($heroData, JSON_UNESCAPED_UNICODE)]);
}

echo "3. Organizing campus map & pins...\n";
move_upload('sacne/campus-map.jpg', 'campus-map/campus-map-isometric.jpg');
$pins = $pdo->query('SELECT * FROM campus_map_pins')->fetchAll();
$updPin = $pdo->prepare('UPDATE campus_map_pins SET photo_path = ?, video_path = ? WHERE id = ?');
foreach ($pins as $pin) {
    $slug = slugify($pin['title']);
    $newPhoto = $pin['photo_path'] ? move_upload($pin['photo_path'], 'campus-map/' . $slug . '.' . strtolower(pathinfo($pin['photo_path'], PATHINFO_EXTENSION) ?: 'jpg')) : '';
    $newVideo = $pin['video_path'] ? move_upload($pin['video_path'], 'campus-map/activity-hall-nukkad-natak.mp4') : '';
    $updPin->execute([$newPhoto, $newVideo, $pin['id']]);
}

echo "4. Organizing official documents (PDFs)...\n";
$docs = $pdo->query('SELECT * FROM documents')->fetchAll();
$updDoc = $pdo->prepare('UPDATE documents SET file_path = ? WHERE id = ?');
foreach ($docs as $d) {
    $ext = strtolower(pathinfo($d['file_path'], PATHINFO_EXTENSION) ?: 'pdf');
    $newPath = move_upload($d['file_path'], 'documents/' . slugify($d['title']) . '.' . $ext);
    $updDoc->execute([$newPath, $d['id']]);
}

echo "5. Organizing gallery items by category...\n";
$galItems = $pdo->query('SELECT gi.*, gc.slug AS cat_slug FROM gallery_items gi JOIN gallery_categories gc ON gc.id = gi.category_id ORDER BY gc.id, gi.id')->fetchAll();
$updGal = $pdo->prepare('UPDATE gallery_items SET title = ?, image_path = ? WHERE id = ?');
$catCounters = [];
foreach ($galItems as $gi) {
    $cSlug = $gi['cat_slug'];
    $catCounters[$cSlug] = ($catCounters[$cSlug] ?? 0) + 1;
    $num = str_pad((string)$catCounters[$cSlug], 2, '0', STR_PAD_LEFT);
    $ext = strtolower(pathinfo($gi['image_path'], PATHINFO_EXTENSION) ?: 'jpg');
    $cleanTitle = ucwords(str_replace('_', ' ', $cSlug)) . ' Activity ' . $num;
    $newPath = move_upload($gi['image_path'], "gallery/{$cSlug}/{$cSlug}-{$num}.{$ext}");
    $updGal->execute([$cleanTitle, $newPath, $gi['id']]);
}

echo "6. Organizing embedded media in CMS pages...\n";
$pages = $pdo->query('SELECT id, slug, content_html FROM pages')->fetchAll();
$updPage = $pdo->prepare('UPDATE pages SET content_html = ? WHERE id = ?');
foreach ($pages as $pg) {
    $html = $pg['content_html'] ?? '';
    if (!preg_match_all('#/public/uploads/(sacne/[^\s"\'<>()\]]+)#i', $html, $m)) {
        continue;
    }
    foreach (array_unique($m[1]) as $idx => $rel) {
        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION) ?: 'jpg');
        $cleanName = $pg['slug'] . '-' . ($idx + 1) . '.' . $ext;
        $newRel = move_upload($rel, 'pages/' . $cleanName);
        if ($newRel && $newRel !== $rel) {
            $html = str_replace('/public/uploads/' . $rel, '/public/uploads/' . $newRel, $html);
        }
    }
    $updPage->execute([$html, $pg['id']]);
}

echo "7. Cleaning up legacy date-based sacne/ folder...\n";
$sacneDir = UPLOAD_PATH . '/sacne';
if (is_dir($sacneDir)) {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sacneDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $file) {
        $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
    }
    @rmdir($sacneDir);
}

echo "Media organization complete!\n";
