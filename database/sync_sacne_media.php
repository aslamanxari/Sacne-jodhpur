<?php
declare(strict_types=1);

/**
 * Downloads all images, videos, and PDFs from https://sacne.in/
 * and wires them into site_settings, home_sections, pages, gallery_items, and documents.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();
$ctx = stream_context_create([
    'http' => ['timeout' => 30, 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'],
    'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
]);

function fetch_url(string $url, $ctx): string
{
    $res = @file_get_contents($url, false, $ctx);
    return is_string($res) ? $res : '';
}

function download_media(string $url, string $destRoot, $ctx): ?string
{
    $url = html_entity_decode(trim($url), ENT_QUOTES, 'UTF-8');
    $parsed = parse_url($url);
    $path = $parsed['path'] ?? '';
    if (!$path || !str_contains($path, '/wp-content/uploads/')) {
        return null;
    }

    $rel = substr($path, strpos($path, '/wp-content/uploads/') + strlen('/wp-content/uploads/'));
    $rel = ltrim($rel, '/');
    // Sanitize relative path
    $rel = preg_replace('/[^a-zA-Z0-9._\/-]/', '_', $rel) ?? '';
    if ($rel === '') {
        return null;
    }

    $localRel = 'sacne/' . $rel;
    $localFull = $destRoot . '/' . $localRel;
    $dir = dirname($localFull);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    if (!is_file($localFull) || filesize($localFull) === 0) {
        $in = @fopen($url, 'rb', false, $ctx);
        if (!$in) {
            return null;
        }
        $out = @fopen($localFull, 'wb');
        if (!$out) {
            fclose($in);
            return null;
        }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        if (filesize($localFull) === 0) {
            @unlink($localFull);
            return null;
        }
    }

    return $localRel;
}

echo "1. Fetching homepage HTML from https://sacne.in/...\n";
$homeHtml = fetch_url('https://sacne.in/', $ctx);

// Find all wp-content/uploads URLs on homepage
preg_match_all('#https?://sacne\.in/wp-content/uploads/[^\s"\'<>()\]]+#i', $homeHtml, $mHome);
$homeMediaUrls = array_unique($mHome[0]);
echo "   Found " . count($homeMediaUrls) . " media URLs on homepage.\n";

// Find any MP4/WebM or YouTube/Vimeo videos on homepage
preg_match_all('#https?://[^\s"\'<>()]+\.(?:mp4|webm|ogg)(?:\?[^\s"\'<>()]*)?#i', $homeHtml, $mVid);
preg_match_all('#https?://(?:www\.)?(?:youtube\.com/embed/|youtube\.com/watch\?v=|youtu\.be/)[^\s"\'<>()]+#i', $homeHtml, $mYt);
$videoUrls = array_unique(array_merge($mVid[0], $mYt[0]));
echo "   Found " . count($videoUrls) . " video URLs on homepage:\n";
foreach ($videoUrls as $vu) {
    echo "     VIDEO: $vu\n";
}

// Find logo / favicon on homepage
$logoUrl = '';
$faviconUrl = '';
if (preg_match('#<link[^>]+rel=["\'](?:shortcut )?icon["\'][^>]+href=["\']([^"\']+)["\']#i', $homeHtml, $favM)) {
    $faviconUrl = $favM[1];
}
if (preg_match('#<img[^>]+src=["\'](https?://sacne\.in/wp-content/uploads/[^"\']*(?:logo|sacne|aurobindo)[^"\']*)["\']#i', $homeHtml, $logoM)) {
    $logoUrl = $logoM[1];
}

// Download all homepage media
$downloadedMap = [];
foreach ($homeMediaUrls as $u) {
    $local = download_media($u, UPLOAD_PATH, $ctx);
    if ($local) {
        $downloadedMap[$u] = $local;
    }
}

// Update logo & favicon in site_settings
if ($logoUrl && isset($downloadedMap[$logoUrl])) {
    $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = 'logo_path'")
        ->execute([$downloadedMap[$logoUrl]]);
    echo "   Logo saved: {$downloadedMap[$logoUrl]}\n";
}
if ($faviconUrl && isset($downloadedMap[$faviconUrl])) {
    $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = 'favicon_path'")
        ->execute([$downloadedMap[$faviconUrl]]);
    echo "   Favicon saved: {$downloadedMap[$faviconUrl]}\n";
}

echo "2. Scanning all CMS pages in DB for sacne.in media URLs...\n";
$pages = $pdo->query('SELECT id, slug, content_html FROM pages')->fetchAll();
$updPage = $pdo->prepare('UPDATE pages SET content_html = ? WHERE id = ?');
$pageMediaCount = 0;

foreach ($pages as $pg) {
    $html = $pg['content_html'] ?? '';
    if (!preg_match_all('#https?://sacne\.in/wp-content/uploads/[^\s"\'<>()\]]+#i', $html, $pm)) {
        continue;
    }
    foreach (array_unique($pm[0]) as $u) {
        if (!isset($downloadedMap[$u])) {
            $local = download_media($u, UPLOAD_PATH, $ctx);
            if ($local) {
                $downloadedMap[$u] = $local;
                $pageMediaCount++;
            }
        }
        if (isset($downloadedMap[$u])) {
            $localUrl = BASE_URL . '/public/uploads/' . $downloadedMap[$u];
            $html = str_replace($u, $localUrl, $html);
        }
    }
    $updPage->execute([$html, $pg['id']]);
}
echo "   Downloaded {$pageMediaCount} additional media files from pages and rewrote URLs.\n";

echo "3. Fetching WP Media Library & Activities Gallery...\n";
$actHtml = fetch_url('https://sacne.in/activities_gallery/', $ctx);
preg_match_all('#https?://sacne\.in/wp-content/uploads/[^\s"\'<>()\]]+\.(?:jpg|jpeg|png|webp)#i', $actHtml, $actImgs);
$actImgList = array_unique($actImgs[0]);
echo "   Found " . count($actImgList) . " images on /activities_gallery/.\n";

// Also fetch WP media endpoint for any extra images/videos/PDFs
$mediaJson = fetch_url('https://sacne.in/wp-json/wp/v2/media?per_page=100', $ctx);
$wpMedia = $mediaJson ? json_decode($mediaJson, true) : [];
if (is_array($wpMedia)) {
    echo "   WP Media API returned " . count($wpMedia) . " items.\n";
    foreach ($wpMedia as $wm) {
        $src = $wm['source_url'] ?? '';
        if ($src && !isset($downloadedMap[$src])) {
            $local = download_media($src, UPLOAD_PATH, $ctx);
            if ($local) {
                $downloadedMap[$src] = $local;
            }
        }
    }
}

// Populate gallery_items from downloaded images (skip tiny thumbnails & icons)
$cats = $pdo->query('SELECT id, slug FROM gallery_categories')->fetchAll();
$catIds = array_column($cats, 'id', 'slug');

$existingGal = (int)$pdo->query('SELECT COUNT(*) FROM gallery_items')->fetchColumn();
if ($existingGal === 0 && !empty($catIds)) {
    $stmtGal = $pdo->prepare('INSERT INTO gallery_items (category_id, title, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, 1)');
    $catSlugs = array_keys($catIds);
    $idx = 0;
    foreach ($downloadedMap as $origUrl => $localRel) {
        $ext = strtolower(pathinfo($localRel, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            continue;
        }
        // Skip WordPress resized thumbnails (-150x150, -300x200, etc.) and tiny logos
        if (preg_match('/-\d+x\d+\.(jpg|jpeg|png|webp)$/i', $localRel)) {
            continue;
        }
        if (stripos($localRel, 'logo') !== false || stripos($localRel, 'cropped-') !== false) {
            continue;
        }
        // Infer category from filename if possible
        $targetSlug = $catSlugs[$idx % count($catSlugs)];
        foreach ($catSlugs as $cs) {
            if (stripos($localRel, str_replace('_', '', $cs)) !== false || stripos($localRel, $cs) !== false) {
                $targetSlug = $cs;
                break;
            }
        }
        $title = ucwords(str_replace(['-', '_'], ' ', pathinfo($localRel, PATHINFO_FILENAME)));
        $stmtGal->execute([$catIds[$targetSlug], $title, $localRel, $idx + 1]);
        $idx++;
        if ($idx >= 36) {
            break;
        }
    }
    echo "   Added {$idx} photos to Activities Gallery.\n";
}

// Populate documents from any downloaded PDFs
$existingDocs = (int)$pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn();
if ($existingDocs === 0) {
    $stmtDoc = $pdo->prepare('INSERT INTO documents (title, doc_type, academic_year, file_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)');
    $docIdx = 0;
    foreach ($downloadedMap as $origUrl => $localRel) {
        if (strtolower(pathinfo($localRel, PATHINFO_EXTENSION)) !== 'pdf') {
            continue;
        }
        $name = ucwords(str_replace(['-', '_'], ' ', pathinfo($localRel, PATHINFO_FILENAME)));
        $type = 'other';
        if (stripos($name, 'affil') !== false) $type = 'affiliation';
        elseif (stripos($name, 'disclos') !== false || stripos($name, 'mandatory') !== false) $type = 'mandatory_disclosure';
        elseif (stripos($name, 'prospectus') !== false) $type = 'prospectus';
        elseif (stripos($name, 'fee') !== false) $type = 'fee_structure';
        $stmtDoc->execute([$name, $type, '2026-27', $localRel, ++$docIdx]);
    }
    echo "   Added {$docIdx} PDFs to Documents.\n";
}

// Wire Hero image/video + section images into home_sections
$heroMedia = '';
$heroVideo = '';
foreach ($downloadedMap as $origUrl => $localRel) {
    $ext = strtolower(pathinfo($localRel, PATHINFO_EXTENSION));
    if (in_array($ext, ['mp4', 'webm'], true) && $heroVideo === '') {
        $heroVideo = $localRel;
    }
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && !preg_match('/-\d+x\d+\./', $localRel) && stripos($localRel, 'logo') === false && $heroMedia === '') {
        $heroMedia = $localRel;
    }
}
if (!$heroVideo && !empty($videoUrls)) {
    $heroVideo = $videoUrls[0];
}

$heroRow = $pdo->query("SELECT content_json FROM home_sections WHERE section_key = 'hero_slider'")->fetch();
if ($heroRow) {
    $heroData = json_decode($heroRow['content_json'], true) ?: [];
    if (!empty($heroData['slides'][0])) {
        if ($heroMedia) $heroData['slides'][0]['image'] = $heroMedia;
        if ($heroVideo) $heroData['slides'][0]['video'] = $heroVideo;
    }
    $pdo->prepare("UPDATE home_sections SET content_json = ? WHERE section_key = 'hero_slider'")
        ->execute([json_encode($heroData, JSON_UNESCAPED_UNICODE)]);
    echo "   Updated hero_slider with media (image={$heroMedia}, video={$heroVideo}).\n";
}

echo "Total downloaded media files: " . count($downloadedMap) . "\n";
