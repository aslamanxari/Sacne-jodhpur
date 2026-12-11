<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();
$ctx = stream_context_create([
    'http' => ['timeout' => 25, 'user_agent' => 'Mozilla/5.0'],
    'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
]);

$pages = $pdo->query('SELECT id, slug, content_html FROM pages')->fetchAll();
$upd = $pdo->prepare('UPDATE pages SET content_html = ? WHERE id = ?');

$fixedPaths = 0;
$reDownloaded = 0;

foreach ($pages as $pg) {
    $html = $pg['content_html'] ?? '';
    $orig = $html;

    // 1. Fix broken CLI BASE_URL paths (including spaces in 'app data'): e:/app data/.../public/uploads/... -> /scane/public/uploads/
    $html = preg_replace('#[a-zA-Z]:/[^"\'<>]*?/public/uploads/#i', '/scane/public/uploads/', $html) ?? $html;

    // 2. Find any remaining /scane/public/uploads/ paths that don't exist on disk (e.g. sacne/2025/12/...)
    if (preg_match_all('#/scane/public/uploads/([^"\'\s<>]+)#i', $html, $m)) {
        foreach (array_unique($m[1]) as $rel) {
            $disk = UPLOAD_PATH . '/' . $rel;
            if (is_file($disk) && filesize($disk) > 0) {
                continue;
            }
            // If it was sacne/YYYY/MM/file, re-download cleanly to pages/{slug}-{basename}
            if (str_starts_with($rel, 'sacne/')) {
                $remoteUrl = 'https://sacne.in/wp-content/uploads/' . substr($rel, 6);
                $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION) ?: 'jpg');
                $newRel = 'pages/' . $pg['slug'] . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '-', basename($rel));
                $dest = UPLOAD_PATH . '/' . $newRel;
                if (!is_dir(dirname($dest))) {
                    mkdir(dirname($dest), 0755, true);
                }
                $in = @fopen($remoteUrl, 'rb', false, $ctx);
                if ($in) {
                    $out = @fopen($dest, 'wb');
                    if ($out) {
                        stream_copy_to_stream($in, $out);
                        fclose($out);
                        $reDownloaded++;
                        $html = str_replace('/scane/public/uploads/' . $rel, '/scane/public/uploads/' . $newRel, $html);
                    }
                    fclose($in);
                }
            }
        }
    }

    if ($html !== $orig) {
        $upd->execute([$html, $pg['id']]);
        $fixedPaths++;
        echo "Fixed page: /{$pg['slug']}\n";
    }
}

echo "Total pages fixed: $fixedPaths | Re-downloaded missing assets: $reDownloaded\n";
