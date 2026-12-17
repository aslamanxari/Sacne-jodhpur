<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/helpers.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Uploader.php';
require_once __DIR__ . '/core/View.php';
require_once __DIR__ . '/core/Router.php';

Auth::initSession();
$router = new Router();

// Homepage
$router->get('', function () {
    $pdo = db();
    $sections = $pdo->query('SELECT * FROM home_sections WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    $noticesLimit = 6;
    foreach ($sections as $sec) {
        if ($sec['section_key'] === 'notices') {
            $nCfg = json_decode($sec['content_json'] ?: '{}', true) ?: [];
            $noticesLimit = max(1, min(20, (int)($nCfg['limit'] ?? 6)));
            break;
        }
    }
    $notices = $pdo->query("SELECT * FROM notices WHERE is_active = 1 ORDER BY is_pinned DESC, publish_date DESC LIMIT {$noticesLimit}")->fetchAll();
    $galleryPreview = $pdo->query('SELECT gi.*, gc.name AS cat_name FROM gallery_items gi JOIN gallery_categories gc ON gc.id = gi.category_id WHERE gi.is_active = 1 ORDER BY gi.sort_order ASC, gi.id DESC LIMIT 8')->fetchAll();
    $campusPins = $pdo->query('SELECT * FROM campus_map_pins WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

    View::render('home', [
        'pageTitle'      => setting('seo_title', setting('site_name')),
        'metaDesc'       => setting('seo_description'),
        'sections'       => $sections,
        'notices'        => $notices,
        'galleryPreview' => $galleryPreview,
        'campusPins'     => $campusPins,
    ]);
});

// Sitemap XML
$router->get('sitemap.xml', function () {
    header('Content-Type: application/xml; charset=utf-8');
    $pages = db()->query('SELECT slug, updated_at FROM pages WHERE is_published = 1')->fetchAll();
    $blogPosts = db()->query('SELECT slug, updated_at FROM blog_posts WHERE is_published = 1 ORDER BY publish_date DESC')->fetchAll();
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    echo "  <url><loc>" . e($host . url('/')) . "</loc><priority>1.0</priority></url>\n";
    echo "  <url><loc>" . e($host . url('blog')) . "</loc><priority>0.8</priority></url>\n";
    foreach ($pages as $p) {
        echo "  <url><loc>" . e($host . url($p['slug'])) . "</loc><lastmod>" . e(date('Y-m-d', strtotime($p['updated_at']))) . "</lastmod></url>\n";
    }
    foreach ($blogPosts as $bp) {
        echo "  <url><loc>" . e($host . url('blog/' . $bp['slug'])) . "</loc><lastmod>" . e(date('Y-m-d', strtotime($bp['updated_at']))) . "</lastmod></url>\n";
    }
    echo "</urlset>";
    exit;
});

// Robots.txt
$router->get('robots.txt', function () {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin/\nDisallow: /config/\nDisallow: /core/\n";
    exit;
});

// Handle public form submissions (Admission, Contact, Career)
$router->post('submit-enquiry', function () {
    Auth::requireCsrf();
    $type = $_POST['type'] ?? 'contact';
    if (!in_array($type, ['admission', 'contact', 'career'], true)) {
        $type = 'contact';
    }

    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $phone = is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '';
    $subject = (is_string($_POST['subject'] ?? null) ? trim($_POST['subject']) : '') ?: ucfirst($type) . ' Enquiry';
    $rawReturn = trim((string)($_POST['return_slug'] ?? 'contact-us'));
    $returnSlug = ($rawReturn === '' || $rawReturn === '/' || $rawReturn === 'home')
        ? ''
        : safe_slug($rawReturn);
    $returnTarget = ($returnSlug === '' ? '/#enquiry-form' : $returnSlug . '#enquiry-form');

    if ($name === '' || ($phone === '' && $email === '')) {
        flash('public', 'Please provide your name and phone or email.', 'error');
        redirect($returnTarget);
    }

    // Rate limit enquiry submissions: max 5 per 5 minutes per IP
    $eqIpKey = md5((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'));
    $eqRlFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sacne_eq_rl_' . $eqIpKey . '.json';
    $eqNow = time();
    $eqHits = [];
    if (is_file($eqRlFile)) {
        $eqDecoded = json_decode((string)@file_get_contents($eqRlFile), true);
        if (is_array($eqDecoded)) {
            $eqHits = array_values(array_filter($eqDecoded, static fn($ts): bool => is_int($ts) && ($eqNow - $ts) < 300));
        }
    }
    if (count($eqHits) >= 5) {
        flash('public', 'Too many submissions. Please wait a few minutes before trying again.', 'error');
        redirect($returnTarget);
    }
    $eqHits[] = $eqNow;
    @file_put_contents($eqRlFile, json_encode($eqHits), LOCK_EX);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('public', 'Please enter a valid email address.', 'error');
        redirect($returnTarget);
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        flash('public', 'Please enter a valid phone number.', 'error');
        redirect($returnTarget);
    }

    $exclude = ['_csrf', 'type', 'name', 'email', 'phone', 'subject', 'return_slug'];
    $payload = [];
    foreach ($_POST as $k => $v) {
        if (!in_array($k, $exclude, true)) {
            $payload[$k] = trim((string)$v);
        }
    }

    $attachment = null;
    if (!empty($_FILES['attachment']['tmp_name'])) {
        try {
            $attachment = Uploader::upload($_FILES['attachment'], 'enquiries', 'doc', 8);
        } catch (Throwable $ex) {
            flash('public', $ex->getMessage(), 'error');
            redirect($returnTarget);
        }
    }

    db()->prepare('INSERT INTO enquiries (type, name, email, phone, subject, payload_json, attachment_path) VALUES (?,?,?,?,?,?,?)')
        ->execute([$type, $name, $email, $phone, $subject, json_encode($payload, JSON_UNESCAPED_UNICODE), $attachment]);

    flash('public', 'Thank you! Your ' . $type . ' submission has been received. Our school office will contact you shortly.');
    redirect($returnTarget);
});

// Blog Index Route
$router->get('blog', function () {
    $pdo = db();
    $posts = $pdo->query('SELECT * FROM blog_posts WHERE is_published = 1 ORDER BY publish_date DESC, id DESC')->fetchAll();
    $catRows = $pdo->query('SELECT name FROM blog_categories WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_COLUMN);

    $postCats = [];
    foreach ($posts as $p) {
        $c = trim((string)($p['category'] ?? ''));
        if ($c !== '') {
            $postCats[$c] = true;
        }
    }

    $categories = ['All'];
    foreach ($catRows as $c) {
        $c = trim((string)$c);
        if ($c !== '' && isset($postCats[$c]) && !in_array($c, $categories, true)) {
            $categories[] = $c;
        }
    }
    foreach (array_keys($postCats) as $c) {
        if (!in_array($c, $categories, true)) {
            $categories[] = $c;
        }
    }

    $heading = setting('blog_heading', 'Blog & Resources');
    View::render('pages/blog', [
        'pageTitle'  => $heading . ' | ' . setting('site_short_name', 'SACNE'),
        'metaDesc'   => setting('blog_sub_heading', setting('seo_description')),
        'badge'      => setting('blog_badge', 'JOURNAL & INSIGHTS'),
        'heading'    => $heading,
        'subHeading' => setting('blog_sub_heading', 'Reflections on integral education, student activities, and campus life.'),
        'categories' => $categories,
        'posts'      => $posts,
    ]);
});

// Blog Detail Route
$router->get('blog/([a-zA-Z0-9_-]+)', function (string $slug) {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM blog_posts WHERE slug = ? AND is_published = 1 LIMIT 1');
    $stmt->execute([$slug]);
    $post = $stmt->fetch();

    if (!$post) {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'Article Not Found']);
        return;
    }

    $relatedStmt = $pdo->prepare('SELECT id, title, slug, category, publish_date, summary FROM blog_posts WHERE is_published = 1 AND id != ? ORDER BY publish_date DESC, id DESC LIMIT 3');
    $relatedStmt->execute([(int)$post['id']]);
    $relatedPosts = $relatedStmt->fetchAll();

    $metaTitle = trim((string)($post['meta_title'] ?? '')) ?: $post['title'];
    $metaDesc = trim((string)($post['meta_description'] ?? '')) ?: trim((string)($post['summary'] ?? '')) ?: setting('seo_description');

    View::render('pages/blog-detail', [
        'pageTitle'    => $metaTitle . ' | ' . setting('site_short_name', 'SACNE'),
        'metaDesc'     => $metaDesc,
        'post'         => $post,
        'relatedPosts' => $relatedPosts,
    ]);
});

// Protected Transfer Certificate File Stream
$router->get('tc-file/([0-9]+)', function (string $idStr) {
    $id = (int)$idStr;
    $exp = (int)($_GET['exp'] ?? 0);
    $sig = (string)($_GET['sig'] ?? '');
    $dl = !empty($_GET['dl']);
    $isAdmin = Auth::check();

    if (!$isAdmin) {
        if ($exp < time() || $sig === '') {
            http_response_code(403);
            exit('Download link expired. Please verify your Transfer Certificate again.');
        }
        $expected = hash_hmac('sha256', $id . '|' . $exp, Auth::csrfToken());
        if (!hash_equals($expected, $sig)) {
            http_response_code(403);
            exit('Invalid download signature.');
        }
    }

    $sql = $isAdmin
        ? 'SELECT tc_number, student_name, pdf_path FROM transfer_certificates WHERE id = ? LIMIT 1'
        : 'SELECT tc_number, student_name, pdf_path FROM transfer_certificates WHERE id = ? AND is_active = 1 LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || empty($row['pdf_path'])) {
        http_response_code(404);
        exit('Transfer Certificate file not found.');
    }

    $uploadBase = realpath(UPLOAD_PATH);
    $absPath = realpath(UPLOAD_PATH . '/' . ltrim((string)$row['pdf_path'], '/'));
    if (!$uploadBase || !$absPath || !str_starts_with($absPath, $uploadBase . DIRECTORY_SEPARATOR) || !is_file($absPath)) {
        http_response_code(404);
        exit('Transfer Certificate file not found.');
    }

    $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'pdf'  => 'application/pdf',
        'jpg', 'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        default => 'application/octet-stream',
    };
    $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', ($row['tc_number'] ?: 'TC') . '_' . ($row['student_name'] ?: 'certificate')) . ($ext ? '.' . $ext : '');

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($absPath));
    header('Content-Disposition: ' . ($dl ? 'attachment' : 'inline') . '; filename="' . $safeName . '"');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    readfile($absPath);
    exit;
});

// Admin-only Enquiry Attachment Stream
$router->get('enquiry-file/([0-9]+)', function (string $idStr) {
    if (!Auth::check()) {
        http_response_code(403);
        exit('Admin authentication required.');
    }
    $stmt = db()->prepare('SELECT attachment_path FROM enquiries WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$idStr]);
    $row = $stmt->fetch();
    if (!$row || empty($row['attachment_path'])) {
        http_response_code(404);
        exit('Attachment not found.');
    }
    $uploadBase = realpath(UPLOAD_PATH);
    $absPath = realpath(UPLOAD_PATH . '/' . ltrim((string)$row['attachment_path'], '/'));
    if (!$uploadBase || !$absPath || !str_starts_with($absPath, $uploadBase . DIRECTORY_SEPARATOR) || !is_file($absPath)) {
        http_response_code(404);
        exit('Attachment not found.');
    }
    $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
    $mime = match ($ext) {
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        default => 'application/octet-stream',
    };
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($absPath));
    header('Content-Disposition: inline; filename="' . basename($absPath) . '"');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow');
    readfile($absPath);
    exit;
});

// In-site School Search Index API (strictly scoped to published school content)
$router->get('api/school-search', function () {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, max-age=0');

    // Rate limit search requests: max 60 per 60 seconds per IP
    $ipKey = md5((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'));
    $rlFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sacne_srch_rl_' . $ipKey . '.json';
    $now = time();
    $hits = [];
    if (is_file($rlFile)) {
        $decoded = json_decode((string)@file_get_contents($rlFile), true);
        if (is_array($decoded)) {
            $hits = array_values(array_filter($decoded, static fn($ts): bool => is_int($ts) && ($now - $ts) < 60));
        }
    }
    if (count($hits) >= 60) {
        http_response_code(429);
        echo json_encode(['query' => '', 'total' => 0, 'reply' => '', 'groups' => [], 'error' => 'Too many requests. Please wait a moment.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $hits[] = $now;
    @file_put_contents($rlFile, json_encode($hits), LOCK_EX);

    $rawQ = (isset($_GET['q']) && is_string($_GET['q'])) ? trim($_GET['q']) : '';
    $q = mb_substr(preg_replace('/\s+/', ' ', $rawQ) ?? '', 0, 100);
    $pdo = db();

    $makeSnippet = static function (?string $html, int $max = 88): string {
        $spaced = str_replace('<', ' <', (string)$html);
        $txt = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if ($txt === '') {
            return '';
        }
        return mb_strlen($txt) > $max ? mb_substr($txt, 0, $max - 1) . '…' : $txt;
    };

    $siteNameLower = mb_strtolower(trim((string)setting('site_name', '')));
    $cleanPageMeta = static function (?string $sub, ?string $metaDesc, ?string $html) use ($makeSnippet, $siteNameLower): string {
        foreach ([$sub, $metaDesc, $html] as $cand) {
            $s = $makeSnippet($cand, 68);
            if ($s !== '' && mb_strtolower($s) !== $siteNameLower) {
                return $s;
            }
        }
        return 'School page';
    };

    if ($q === '') {
        $quickSlugs = ['admission', 'fee-structure', 'transfer-certificate', 'prospectus', 'mandatory-disclosure', 'contact-us'];
        $placeholders = implode(',', array_fill(0, count($quickSlugs), '?'));
        $stmt = $pdo->prepare("SELECT slug, title, subtitle, meta_description, content_html FROM pages WHERE is_published = 1 AND slug IN ($placeholders)");
        $stmt->execute($quickSlugs);
        $bySlug = [];
        foreach ($stmt->fetchAll() as $row) {
            $bySlug[$row['slug']] = $row;
        }
        $quickItems = [];
        foreach ($quickSlugs as $s) {
            if (isset($bySlug[$s])) {
                $quickItems[] = [
                    'title'    => $bySlug[$s]['title'],
                    'meta'     => $cleanPageMeta($bySlug[$s]['subtitle'], $bySlug[$s]['meta_description'], $bySlug[$s]['content_html']),
                    'url'      => url($s),
                    'icon'     => 'file-text',
                    'external' => false,
                ];
            }
        }
        $quickItems[] = [
            'title'    => setting('blog_heading', 'Blog & Resources'),
            'meta'     => 'Articles and updates',
            'url'      => url('blog'),
            'icon'     => 'book-open',
            'external' => false,
        ];

        echo json_encode([
            'query'  => '',
            'total'  => count($quickItems),
            'groups' => [
                ['category' => 'Quick links', 'items' => $quickItems],
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $qLower = mb_strtolower($q);
    $siteShort = trim((string)setting('site_short_name', 'SACNE')) ?: 'SACNE';
    $contactSlug = trim((string)setting('header_cta_url', 'contact-us')) ?: 'contact-us';

    // Conversational greetings & polite closings
    $cleanPunct = trim((string)preg_replace('/\s+/', ' ', (string)preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $qLower)));
    if (preg_match('/^(hi|hello|hey|hii+|namaste|good\s+(morning|afternoon|evening)|hola)$/u', $cleanPunct)) {
        echo json_encode([
            'query'  => $q,
            'total'  => 1,
            'reply'  => "Hello. I'm the {$siteShort} school assistant. You can ask me about admissions, fee structure, transfer certificates, notices, or school timings.",
            'groups' => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (preg_match('/^(thanks|thank\s+you|thx|dhanyawad|shukriya|ok|okay|bye|goodbye)$/u', $cleanPunct)) {
        echo json_encode([
            'query'  => $q,
            'total'  => 1,
            'reply'  => "You're welcome. Feel free to ask if you need any other information about {$siteShort}.",
            'groups' => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (preg_match('/^(what\s+is\s+your\s+name|whats\s+your\s+name|who\s+are\s+you|tum\s+kaun\s+ho|aap\s+kaun\s+ho|aapka\s+naam(\s+kya\s+hai)?|tera\s+naam(\s+kya\s+hai)?|how\s+are\s+you|kaise\s+ho)$/u', $cleanPunct)) {
        $fullSiteName = trim((string)setting('site_name', 'Sri Aurobindo Centre of New Education'));
        echo json_encode([
            'query'  => $q,
            'total'  => 1,
            'reply'  => "I'm the {$siteShort} Assistant for {$fullSiteName}. Ask me about admissions, fee structure, transfer certificates, notices, or school timings.",
            'groups' => [],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rawTokens = preg_split('/\s+/', $cleanPunct ?: $qLower, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $stopWords = [
        'the', 'a', 'an', 'of', 'for', 'in', 'on', 'at', 'to', 'and', 'or', 'is', 'are', 'am', 'was',
        'how', 'what', 'where', 'when', 'who', 'which', 'can', 'do', 'does', 'did', 'will', 'would', 'could', 'should',
        'i', 'we', 'you', 'my', 'your', 'our', 'their', 'this', 'that', 'with', 'from', 'have', 'has',
        'tell', 'me', 'about', 'show', 'give', 'get', 'find', 'please', 'pls', 'plz', 'need', 'want',
        'school', 'sacne', 'jodhpur',
        // Common Hinglish filler words
        'kya', 'hai', 'hain', 'kaise', 'kaha', 'kahan', 'kab', 'kaun', 'konsa', 'ka', 'ki', 'ke',
        'ko', 'se', 'me', 'mein', 'pe', 'par', 'milega', 'milegi', 'chahiye', 'chiye', 'batao',
        'btao', 'dikhao', 'dekhna', 'hoga', 'hogi', 'karna', 'krna', 'kre', 'kare', 'kitna', 'kitni',
        'aapka', 'tumhara', 'mera', 'hamara', 'bhi', 'toh',
        'details', 'detail', 'info', 'information', 'process',
    ];
    $tokens = [];
    foreach ($rawTokens as $tok) {
        if (mb_strlen($tok) < 2 || in_array($tok, $stopWords, true)) {
            continue;
        }
        $variants = [$tok];
        if ($tok === 'tc') {
            $variants[] = 'transfer certificate';
        } elseif ($tok === 'fees') {
            $variants[] = 'fee';
        } elseif ($tok === 'timings' || $tok === 'timing' || $tok === 'time') {
            $variants[] = 'hours';
            $variants[] = 'timings';
        } elseif (str_ends_with($tok, 'ies') && mb_strlen($tok) > 4) {
            $variants[] = mb_substr($tok, 0, -3) . 'y';
        } elseif (str_ends_with($tok, 's') && !str_ends_with($tok, 'ss') && mb_strlen($tok) > 3) {
            $variants[] = mb_substr($tok, 0, -1);
        }
        $tokens[] = array_values(array_unique($variants));
    }
    if (!$tokens && $qLower !== '') {
        $tokens[] = [$qLower];
    }

    $matchesText = static function (string $haystack) use ($qLower, $tokens): bool {
        $h = mb_strtolower($haystack);
        if (mb_strlen($qLower) > 3 && str_contains($h, $qLower)) {
            return true;
        }
        foreach ($tokens as $variants) {
            $found = false;
            foreach ($variants as $v) {
                if (mb_strlen($v) <= 3) {
                    if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($v, '/') . '(?![\p{L}\p{N}])/u', $h)) {
                        $found = true;
                        break;
                    }
                } elseif (str_contains($h, $v)) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                return false;
            }
        }
        return !empty($tokens);
    };

    $groups = [];
    $total = 0;

    // 1. Published School Pages (match against visible text only, never raw HTML tags/attributes)
    $allPages = $pdo->query('SELECT id, slug, title, subtitle, meta_description, content_html FROM pages WHERE is_published = 1 ORDER BY id ASC')->fetchAll();
    $pageMatches = [];
    foreach ($allPages as $p) {
        $plainBody = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)$p['content_html']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        $titleStr = (string)$p['title'];
        $subStr = (string)($p['subtitle'] ?? '');
        $metaStr = (string)($p['meta_description'] ?? '');
        $slugText = str_replace('-', ' ', (string)$p['slug']);
        $combined = $titleStr . ' ' . $subStr . ' ' . $metaStr . ' ' . $slugText . ' ' . $plainBody;

        if ($matchesText($combined)) {
            $score = $matchesText($titleStr) ? 0 : ($matchesText($subStr . ' ' . $slugText) ? 1 : 2);
            $snippet = $cleanPageMeta($subStr, $metaStr, $plainBody);
            $pageMatches[] = [
                'score' => $score,
                'item'  => [
                    'title'    => $titleStr,
                    'meta'     => $snippet ?: 'School page',
                    'url'      => url($p['slug']),
                    'icon'     => 'file-text',
                    'external' => false,
                ],
            ];
        }
    }
    usort($pageMatches, static fn(array $a, array $b): int => $a['score'] <=> $b['score']);
    $pageItems = array_column(array_slice($pageMatches, 0, 5), 'item');
    if ($pageItems) {
        $groups[] = ['category' => 'Pages', 'items' => $pageItems];
        $total += count($pageItems);
    }

    // 2. Notices & Circulars (supports singular/plural like "notices", "circulars", "events")
    $allNotices = $pdo->query('SELECT title, category, description, publish_date, attachment_path FROM notices WHERE is_active = 1 ORDER BY is_pinned DESC, publish_date DESC')->fetchAll();
    $noticeItems = [];
    foreach ($allNotices as $n) {
        $catRaw = (string)($n['category'] ?: 'notice');
        $combined = $n['title'] . ' ' . $catRaw . ' ' . $catRaw . 's ' . ($n['description'] ?? '');
        if (!$matchesText($combined)) {
            continue;
        }
        $hasFile = !empty($n['attachment_path']);
        $dateLabel = !empty($n['publish_date']) ? date('d M Y', strtotime((string)$n['publish_date'])) : '';
        $noticeItems[] = [
            'title'    => $n['title'],
            'meta'     => trim(ucfirst($catRaw) . ($dateLabel !== '' ? ' · ' . $dateLabel : '')),
            'url'      => $hasFile ? upload_url($n['attachment_path']) : url('/') . '#notices',
            'icon'     => 'bell',
            'external' => $hasFile,
        ];
        if (count($noticeItems) >= 4) {
            break;
        }
    }
    if ($noticeItems) {
        $groups[] = ['category' => 'Notices & circulars', 'items' => $noticeItems];
        $total += count($noticeItems);
    }

    // 3. School Documents & Disclosures
    $allDocs = $pdo->query('SELECT title, doc_type, academic_year, file_path FROM documents WHERE is_active = 1 ORDER BY sort_order ASC, id DESC')->fetchAll();
    $docItems = [];
    foreach ($allDocs as $d) {
        $typeLabel = ucwords(str_replace('_', ' ', (string)($d['doc_type'] ?: 'document')));
        $yr = trim((string)($d['academic_year'] ?? ''));
        $combined = $d['title'] . ' ' . $typeLabel . ' ' . $yr . ' document documents pdf';
        if (!$matchesText($combined)) {
            continue;
        }
        $docItems[] = [
            'title'    => $d['title'],
            'meta'     => $typeLabel . ($yr !== '' ? ' · ' . $yr : ''),
            'url'      => upload_url($d['file_path']),
            'icon'     => 'folder',
            'external' => true,
        ];
        if (count($docItems) >= 4) {
            break;
        }
    }
    if ($docItems) {
        $groups[] = ['category' => 'Documents & disclosures', 'items' => $docItems];
        $total += count($docItems);
    }

    // 4. Blog & School Updates
    $allBlogs = $pdo->query('SELECT title, slug, category, summary, primary_keywords FROM blog_posts WHERE is_published = 1 ORDER BY publish_date DESC, id DESC')->fetchAll();
    $blogItems = [];
    foreach ($allBlogs as $b) {
        $combined = $b['title'] . ' ' . ($b['category'] ?? '') . ' ' . ($b['summary'] ?? '') . ' ' . ($b['primary_keywords'] ?? '') . ' blog article';
        if (!$matchesText($combined)) {
            continue;
        }
        $blogItems[] = [
            'title'    => $b['title'],
            'meta'     => $makeSnippet($b['summary'], 72) ?: ($b['category'] ?: 'School blog'),
            'url'      => url('blog/' . $b['slug']),
            'icon'     => 'book-open',
            'external' => false,
        ];
        if (count($blogItems) >= 4) {
            break;
        }
    }
    if ($blogItems) {
        $groups[] = ['category' => 'Blog & resources', 'items' => $blogItems];
        $total += count($blogItems);
    }

    // 5. Leadership, Council & Faculty
    $allTeam = $pdo->query('SELECT name, designation, group_type, bio FROM team_members WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    $teamItems = [];
    foreach ($allTeam as $t) {
        $combined = $t['name'] . ' ' . ($t['designation'] ?? '') . ' ' . ($t['bio'] ?? '');
        if (!$matchesText($combined)) {
            continue;
        }
        $teamUrl = match ($t['group_type']) {
            'director'          => url('directors-message'),
            'consultant'        => url('consultant'),
            'governing_council' => url('governing-council-members'),
            default             => url('about'),
        };
        $teamItems[] = [
            'title'    => $t['name'],
            'meta'     => $t['designation'] ?: 'School team',
            'url'      => $teamUrl,
            'icon'     => 'users',
            'external' => false,
        ];
        if (count($teamItems) >= 4) {
            break;
        }
    }
    if ($teamItems) {
        $groups[] = ['category' => 'Leadership & faculty', 'items' => $teamItems];
        $total += count($teamItems);
    }

    // 6. Campus Map Locations (if table exists)
    try {
        $allPins = $pdo->query('SELECT title, category, description FROM campus_map_pins WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
        $pinItems = [];
        foreach ($allPins as $pin) {
            $combined = $pin['title'] . ' ' . ($pin['category'] ?? '') . ' ' . ($pin['description'] ?? '') . ' campus map';
            if (!$matchesText($combined)) {
                continue;
            }
            $pinItems[] = [
                'title'    => $pin['title'],
                'meta'     => $makeSnippet($pin['description'], 72) ?: ($pin['category'] ?: 'Campus facility'),
                'url'      => url('/') . '#campus-map',
                'icon'     => 'map-pin',
                'external' => false,
            ];
            if (count($pinItems) >= 3) {
                break;
            }
        }
        if ($pinItems) {
            $groups[] = ['category' => 'Campus locations', 'items' => $pinItems];
            $total += count($pinItems);
        }
    } catch (Throwable) {
        // Campus map table optional
    }

    // 7. School Office Hours, Phone, Email & Address (from site_settings)
    $timingsVal = trim((string)setting('school_timings'));
    $phoneVal = trim((string)setting('site_phone'));
    $mobileVal = trim((string)setting('site_mobile'));
    $emailVal = trim((string)setting('site_email'));
    $addrVal = trim((string)setting('site_address'));
    $contactKeywords = 'school timings hours schedule open time phone mobile number call email mail address location campus office contact';
    if ($matchesText($contactKeywords . ' ' . $timingsVal . ' ' . $phoneVal . ' ' . $emailVal . ' ' . $addrVal)) {
        $officeItems = [];
        if ($timingsVal !== '' && $matchesText('school timings hours schedule open time ' . $timingsVal)) {
            $officeItems[] = [
                'title'    => 'School hours & timings',
                'meta'     => $timingsVal,
                'url'      => url(trim((string)setting('header_cta_url', 'contact-us')) ?: 'contact-us'),
                'icon'     => 'clock',
                'external' => false,
            ];
        }
        if (($phoneVal !== '' || $mobileVal !== '') && $matchesText('phone mobile number call contact office ' . $phoneVal . ' ' . $mobileVal)) {
            $officeItems[] = [
                'title'    => 'School phone & office',
                'meta'     => implode(' · ', array_filter([$phoneVal, $mobileVal])),
                'url'      => url(trim((string)setting('header_cta_url', 'contact-us')) ?: 'contact-us'),
                'icon'     => 'phone',
                'external' => false,
            ];
        }
        if ($emailVal !== '' && $matchesText('email mail contact ' . $emailVal)) {
            $officeItems[] = [
                'title'    => 'School email',
                'meta'     => $emailVal,
                'url'      => 'mailto:' . $emailVal,
                'icon'     => 'mail',
                'external' => false,
            ];
        }
        if ($officeItems) {
            $groups[] = ['category' => 'School office & hours', 'items' => $officeItems];
            $total += count($officeItems);
        }
    }

    // Build a natural, fact-grounded conversational reply
    $replyText = '';
    if ($total > 0) {
        $timingsVal = trim((string)setting('school_timings'));
        $phoneVal = trim((string)setting('site_phone'));
        $emailVal = trim((string)setting('site_email'));
        $addrVal = trim((string)setting('site_address'));

        if ($matchesText('timing timings hours schedule open close') && $timingsVal !== '') {
            $replyText = "Our school hours are {$timingsVal}. You can also check the links below:";
        } elseif ($matchesText('phone mobile number call contact') && $phoneVal !== '') {
            $replyText = "You can reach the school office at {$phoneVal}" . ($emailVal !== '' ? " or {$emailVal}" : '') . '.';
        } elseif ($matchesText('email mail') && $emailVal !== '') {
            $replyText = "You can email the school office at {$emailVal}.";
        } elseif ($matchesText('address location where') && $addrVal !== '') {
            $replyText = "Our campus is located at {$addrVal}.";
        } elseif ($matchesText('tc transfer certificate')) {
            $replyText = 'You can verify or download a Transfer Certificate on the Transfer Certificate page below:';
        } elseif ($matchesText('admission admissions apply')) {
            $replyText = 'Here are the admission details and related links on our website:';
        } elseif ($matchesText('fee fees structure')) {
            $replyText = 'Here is the fee structure and related school information:';
        } else {
            $replyText = "Here is what I found on the {$siteShort} website:";
        }
    }

    echo json_encode([
        'query'  => $q,
        'total'  => $total,
        'reply'  => $replyText,
        'groups' => $groups,
    ], JSON_UNESCAPED_UNICODE);
    exit;
});

// Dynamic CMS Page Route (GET + POST for TC verification)
$handleCmsPage = function (string $slug) {
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM pages WHERE slug = ? AND is_published = 1 LIMIT 1');
    $stmt->execute([$slug]);
    $page = $stmt->fetch();

    if (!$page) {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'Page Not Found']);
        return;
    }

    $tpl = $page['template'] ?: 'default';
    $data = [
        'pageTitle' => $page['meta_title'] ?: ($page['title'] . ' | ' . setting('site_short_name')),
        'metaDesc'  => $page['meta_description'] ?: setting('seo_description'),
        'page'      => $page,
    ];

    if ($tpl === 'gallery') {
        $data['categories'] = $pdo->query('SELECT * FROM gallery_categories WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
        $data['items'] = $pdo->query('SELECT gi.*, gc.slug AS cat_slug, gc.name AS cat_name FROM gallery_items gi JOIN gallery_categories gc ON gc.id = gi.category_id WHERE gi.is_active = 1 ORDER BY gi.sort_order ASC, gi.id DESC')->fetchAll();
        View::render('pages/gallery', $data);
    } elseif ($tpl === 'tc') {
        $isPost = ($_SERVER['REQUEST_METHOD'] === 'POST');
        $src = $isPost ? $_POST : [];
        $mode = (($src['mode'] ?? '') === 'number') ? 'number' : 'student';
        $q = trim((string)($src['q'] ?? ''));
        $studentName = trim((string)preg_replace('/\s+/', ' ', (string)($src['student_name'] ?? '')));
        $dobRaw = trim((string)($src['dob'] ?? ''));
        $dob = parse_dmy_date($dobRaw) ?? '';
        $rollNo = trim((string)($src['roll_number'] ?? ''));
        $classLeft = trim((string)($src['class_left'] ?? ''));
        $acadYear = trim((string)($src['academic_year'] ?? ''));

        if ($q !== '' && $studentName === '' && !isset($src['mode'])) {
            $mode = 'number';
        }

        $data['mode'] = $mode;
        $data['query'] = $q;
        $data['filters'] = [
            'student_name'  => $studentName,
            'dob'           => $dobRaw !== '' ? ($dob !== '' ? format_dmy_date($dob) : $dobRaw) : '',
            'roll_number'   => $rollNo,
            'class_left'    => $classLeft,
            'academic_year' => $acadYear,
        ];
        $data['results'] = [];
        $data['searched'] = false;
        $data['tcError'] = '';

        $isTcLookup = ($mode === 'number' && $q !== '') || ($mode === 'student' && ($studentName !== '' || $dob !== '' || $rollNo !== ''));
        if ($isTcLookup) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('X-Robots-Tag: noindex, nofollow');
            $data['searched'] = true;

            // Rate limit TC lookups: max 15 searches per 120 seconds per IP
            $ipKey = md5((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'));
            $rlFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sacne_tc_rl_' . $ipKey . '.json';
            $now = time();
            $hits = [];
            if (is_file($rlFile)) {
                $decoded = json_decode((string)@file_get_contents($rlFile), true);
                if (is_array($decoded)) {
                    $hits = array_values(array_filter($decoded, static fn($ts): bool => is_int($ts) && ($now - $ts) < 120));
                }
            }
            if (count($hits) >= 15) {
                http_response_code(429);
                $data['tcError'] = 'Too many verification attempts. Please wait a couple of minutes and try again.';
            } else {
                $hits[] = $now;
                @file_put_contents($rlFile, json_encode($hits), LOCK_EX);

                $tcEscLike = static fn(string $v): string => strtr($v, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);

                if ($mode === 'number') {
                    if (mb_strlen($q) < 4) {
                        $data['tcError'] = 'Please enter the full TC Number or Admission Number (at least 4 characters).';
                    } else {
                        $sql = 'SELECT * FROM transfer_certificates WHERE is_active = 1 AND (LOWER(tc_number) = LOWER(?) OR LOWER(admission_number) = LOWER(?))';
                        $params = [$q, $q];
                        if ($dob !== '') {
                            $sql .= ' AND date_of_birth = ?';
                            $params[] = $dob;
                        }
                        $sql .= ' ORDER BY id DESC';
                        $tcStmt = $pdo->prepare($sql);
                        $tcStmt->execute($params);
                        $data['results'] = $tcStmt->fetchAll();
                    }
                } else {
                    if (mb_strlen($studentName) < 2 || $dob === '') {
                        $data['tcError'] = 'Please enter both Student Full Name and valid Date of Birth (dd/mm/yyyy).';
                    } else {
                        $sql = 'SELECT * FROM transfer_certificates WHERE is_active = 1 AND LOWER(TRIM(student_name)) = LOWER(?) AND date_of_birth = ?';
                        $params = [$studentName, $dob];
                        if ($rollNo !== '') {
                            $sql .= ' AND LOWER(TRIM(roll_number)) = LOWER(?)';
                            $params[] = $rollNo;
                        }
                        if ($classLeft !== '') {
                            $sql .= ' AND class_left = ?';
                            $params[] = $classLeft;
                        }
                        if ($acadYear !== '') {
                            $sql .= ' AND academic_year = ?';
                            $params[] = $acadYear;
                        }
                        $sql .= ' ORDER BY id DESC';
                        $tcStmt = $pdo->prepare($sql);
                        $tcStmt->execute($params);
                        $data['results'] = $tcStmt->fetchAll();
                    }
                }
            }
        }

        $data['classOptions'] = $pdo->query("SELECT DISTINCT class_left FROM transfer_certificates WHERE is_active = 1 AND class_left IS NOT NULL AND class_left != '' ORDER BY class_left ASC")->fetchAll(PDO::FETCH_COLUMN);
        $data['yearOptions'] = $pdo->query("SELECT DISTINCT academic_year FROM transfer_certificates WHERE is_active = 1 AND academic_year IS NOT NULL AND academic_year != '' ORDER BY academic_year DESC")->fetchAll(PDO::FETCH_COLUMN);
        View::render('pages/tc', $data);
    } elseif (in_array($tpl, ['admission', 'contact', 'career'], true)) {
        View::render('pages/' . $tpl, $data);
    } else {
        View::render('page', $data);
    }
};

$router->get('([a-zA-Z0-9_-]+)', $handleCmsPage);
$router->post('([a-zA-Z0-9_-]+)', function (string $slug) use ($handleCmsPage) {
    $stmt = db()->prepare('SELECT template FROM pages WHERE slug = ? AND is_published = 1 LIMIT 1');
    $stmt->execute([$slug]);
    if ($stmt->fetchColumn() !== 'tc') {
        http_response_code(405);
        exit('Method Not Allowed');
    }
    Auth::requireCsrf();
    $handleCmsPage($slug);
});

$router->dispatch($_SERVER['REQUEST_METHOD'], current_route());
