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

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '') ?: ucfirst($type) . ' Enquiry';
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
