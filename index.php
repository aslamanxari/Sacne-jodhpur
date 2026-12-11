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
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    echo "  <url><loc>" . e($host . url('/')) . "</loc><priority>1.0</priority></url>\n";
    foreach ($pages as $p) {
        echo "  <url><loc>" . e($host . url($p['slug'])) . "</loc><lastmod>" . e(date('Y-m-d', strtotime($p['updated_at']))) . "</lastmod></url>\n";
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

// Dynamic CMS Page Route
$router->get('([a-zA-Z0-9_-]+)', function (string $slug) {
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
        $q = trim($_GET['q'] ?? '');
        $data['query'] = $q;
        $data['results'] = [];
        if ($q !== '') {
            $tcStmt = $pdo->prepare('SELECT * FROM transfer_certificates WHERE is_active = 1 AND (tc_number LIKE ? OR admission_number LIKE ? OR student_name LIKE ? OR father_name LIKE ?) ORDER BY id DESC');
            $like = '%' . $q . '%';
            $tcStmt->execute([$like, $like, $like, $like]);
            $data['results'] = $tcStmt->fetchAll();
        }
        View::render('pages/tc', $data);
    } elseif ($tpl === 'disclosure') {
        $data['documents'] = $pdo->query('SELECT * FROM documents WHERE is_active = 1 ORDER BY doc_type ASC, sort_order ASC, id DESC')->fetchAll();
        View::render('pages/disclosure', $data);
    } elseif ($tpl === 'team') {
        $data['members'] = $pdo->query('SELECT * FROM team_members WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
        View::render('pages/team', $data);
    } elseif (in_array($tpl, ['admission', 'contact', 'career'], true)) {
        View::render('pages/' . $tpl, $data);
    } else {
        View::render('page', $data);
    }
});

$router->dispatch($_SERVER['REQUEST_METHOD'], current_route());
