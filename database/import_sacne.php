<?php
declare(strict_types=1);

/**
 * One-time importer & seeder for Sri Aurobindo Centre of New Education (sacne.in).
 * Run via CLI: php database/import_sacne.php
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$pdo = db();

echo "1. Seeding admin user...\n";
$adminHash = password_hash('Admin@123', PASSWORD_DEFAULT);
$pdo->prepare('INSERT IGNORE INTO admin_users (name, email, password_hash, role) VALUES (?, ?, ?, ?)')
    ->execute(['SACNE Administrator', 'admin@sacne.in', $adminHash, 'superadmin']);

echo "2. Seeding site settings...\n";
$settings = [
    ['site_name', 'Sri Aurobindo Centre of New Education', 'general'],
    ['site_short_name', 'SACNE Jodhpur', 'general'],
    ['site_motto', 'ॐ सत्यं ज्ञानं ज्योतिररविन्द', 'general'],
    ['site_tagline', 'Integral Education inspired by Sri Aurobindo & The Mother', 'general'],
    ['site_email', 'sacnelive@gmail.com', 'contact'],
    ['site_phone', '0291-2752245', 'contact'],
    ['site_mobile', '+91 7615876967, +91 9950605318', 'contact'],
    ['site_address', 'Sri Aurobindo Centre of New Education, Jodhpur, Rajasthan', 'contact'],
    ['school_timings', 'Mon - Sat: 8:00 AM - 2:00 PM', 'contact'],
    ['map_embed_url', 'https://www.google.com/maps?q=Sri+Aurobindo+Centre+of+New+Education+Jodhpur&output=embed', 'contact'],
    ['primary_color', '#7f1d1d', 'theme'],
    ['accent_color', '#d97706', 'theme'],
    ['header_bg', '#ffffff', 'theme'],
    ['footer_bg', '#0f172a', 'theme'],
    ['logo_path', '', 'theme'],
    ['favicon_path', '', 'theme'],
    ['facebook_url', 'https://sacne.in/', 'social'],
    ['youtube_url', 'https://sacne.in/', 'social'],
    ['instagram_url', 'https://sacne.in/', 'social'],
    ['seo_title', 'Sri Aurobindo Centre of New Education | SACNE Jodhpur', 'seo'],
    ['seo_description', 'Sri Aurobindo Centre of New Education (SACNE) offers integral education focusing on physical, vital, mental, psychic, and spiritual development.', 'seo'],
];
$stmtSet = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
foreach ($settings as $s) {
    $stmtSet->execute($s);
}

echo "3. Seeding navigation menus...\n";
$pdo->exec('TRUNCATE TABLE menus');
$insertMenu = $pdo->prepare('INSERT INTO menus (location, parent_id, title, url, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)');

// Header top-level
$headerMenus = [
    ['Home', '/', 1, []],
    ['About Us', '/school-overview', 2, [
        ['School Overview', '/school-overview', 1],
        ['School Philosophy', '/school-philosophy', 2],
        ['Director\'s Message', '/directors-message', 3],
        ['Sri Aurobindo Society', '/sri-aurobindo-society', 4],
        ['Governing Council Members', '/governing-council-members', 5],
        ['Consultant', '/consultant', 6],
    ]],
    ['Academics', '/curriculum', 3, [
        ['Curriculum Overview', '/curriculum', 1],
        ['3 to 5 Years', '/3-to-5-years', 2],
        ['5 to 7 Years', '/5-to-7-years', 3],
        ['7 to 13 Years', '/7-to-13-years', 4],
        ['13 to 18 Years', '/13-to-18-years', 5],
    ]],
    ['Admissions', '/admission', 4, [
        ['Online Admission Enquiry', '/admission', 1],
        ['Prospectus', '/prospectus', 2],
        ['Fee Structure', '/fee-structure', 3],
        ['Transfer Certificate (TC)', '/transfer-certificate', 4],
    ]],
    ['Campus Life', '/activities', 5, [
        ['Facilities & Infrastructure', '/facilities', 1],
        ['Activities', '/activities', 2],
        ['Activities Gallery', '/activities-gallery', 3],
        ['Extra Curricular Activity', '/extra-curricular-activity', 4],
        ['Rotary Club', '/rotary-club', 5],
        ['Workshops', '/workshops', 6],
    ]],
    ['Disclosure', '/mandatory-disclosure', 6, [
        ['Mandatory Disclosure', '/mandatory-disclosure', 1],
        ['Affiliation Letter', '/affiliation-letter', 2],
        ['Affiliation Documents', '/affiliation-documents', 3],
        ['Important Links', '/important-links', 4],
    ]],
    ['Career', '/career', 7, []],
    ['Contact Us', '/contact-us', 8, []],
];

foreach ($headerMenus as [$title, $url, $order, $children]) {
    $insertMenu->execute(['header', 0, $title, $url, $order]);
    $parentId = (int)$pdo->lastInsertId();
    foreach ($children as [$cTitle, $cUrl, $cOrder]) {
        $insertMenu->execute(['header', $parentId, $cTitle, $cUrl, $cOrder]);
    }
}

$footerLinks = [
    ['School Overview', '/school-overview', 1],
    ['School Philosophy', '/school-philosophy', 2],
    ['Admission Enquiry', '/admission', 3],
    ['Fee Structure', '/fee-structure', 4],
    ['Transfer Certificate', '/transfer-certificate', 5],
    ['Mandatory Disclosure', '/mandatory-disclosure', 6],
    ['Activities Gallery', '/activities-gallery', 7],
    ['Career', '/career', 8],
    ['Contact Us', '/contact-us', 9],
];
foreach ($footerLinks as [$title, $url, $order]) {
    $insertMenu->execute(['footer', 0, $title, $url, $order]);
}

echo "4. Fetching pages from https://sacne.in/wp-json/wp/v2/pages...\n";
$ctx = stream_context_create([
    'http' => ['timeout' => 20, 'user_agent' => 'SACNE-Migrator/1.0'],
    'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
]);
$json = @file_get_contents('https://sacne.in/wp-json/wp/v2/pages?per_page=100', false, $ctx);
$wpPages = $json ? json_decode($json, true) : [];

function clean_wp_html(string $html): string
{
    // Remove Elementor wrapper attributes & empty divs while keeping semantic text, headings, lists, tables, links
    $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
    $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html) ?? $html;
    $html = preg_replace('/\s(?:class|style|data-[a-z0-9_-]+)="[^"]*"/i', '', $html) ?? $html;
    $html = preg_replace('/<div>\s*<\/div>/i', '', $html) ?? $html;
    return trim($html);
}

$slugMap = [
    '5-to-7-years-copy'     => '5-to-7-years',
    'activities_gallery'    => 'activities-gallery',
    'alfiliation-documents' => 'affiliation-documents',
    'workshopes'            => 'workshops',
];

$templateMap = [
    'admission'             => 'admission',
    'contact-us'            => 'contact',
    'career'                => 'career',
    'transfer-certificate'  => 'tc',
    'activities-gallery'    => 'gallery',
    'mandatory-disclosure'  => 'disclosure',
    'affiliation-letter'    => 'disclosure',
    'affiliation-documents' => 'disclosure',
    'prospectus'            => 'disclosure',
    'fee-structure'         => 'disclosure',
    'governing-council-members' => 'team',
    'consultant'            => 'team',
];

$stmtPage = $pdo->prepare('
    INSERT INTO pages (slug, title, subtitle, template, content_html, meta_title, is_published)
    VALUES (?, ?, ?, ?, ?, ?, 1)
    ON DUPLICATE KEY UPDATE title = VALUES(title), content_html = VALUES(content_html), template = VALUES(template)
');

$importedCount = 0;
if (is_array($wpPages)) {
    foreach ($wpPages as $wp) {
        $rawSlug = $wp['slug'] ?? '';
        if ($rawSlug === '' || $rawSlug === 'home-page') {
            continue;
        }
        $slug = $slugMap[$rawSlug] ?? $rawSlug;
        $title = html_entity_decode(strip_tags($wp['title']['rendered'] ?? $slug), ENT_QUOTES, 'UTF-8');
        $title = str_replace(' – Copy', '', $title);
        $content = clean_wp_html($wp['content']['rendered'] ?? '');
        $template = $templateMap[$slug] ?? 'default';

        $stmtPage->execute([
            $slug,
            $title,
            'Sri Aurobindo Centre of New Education',
            $template,
            $content !== '' ? $content : "<p>Content for {$title} is managed from the Admin Panel.</p>",
            $title . ' | Sri Aurobindo Centre of New Education',
        ]);
        $importedCount++;
    }
}
echo "   Imported {$importedCount} pages from sacne.in.\n";

echo "5. Seeding homepage sections...\n";
$homeSections = [
    [
        'hero_slider',
        'Sri Aurobindo Centre of New Education',
        'ॐ सत्यं ज्ञानं ज्योतिररविन्द',
        json_encode([
            'slides' => [
                [
                    'badge' => 'Welcome to SACNE Jodhpur',
                    'heading' => 'Sri Aurobindo Centre of New Education',
                    'subtext' => 'Nurturing Physical, Vital, Mental, Psychic & Spiritual Growth in Harmony with Nature.',
                    'cta_text' => 'Apply for Admission',
                    'cta_url' => '/admission',
                    'image' => '',
                ],
                [
                    'badge' => 'Integral Education',
                    'heading' => 'Learning Beyond Textbooks',
                    'subtext' => 'Child-centric pedagogy inspired by Sri Aurobindo & The Mother — fostering curiosity, creativity, and character.',
                    'cta_text' => 'Explore Curriculum',
                    'cta_url' => '/curriculum',
                    'image' => '',
                ],
            ],
        ], JSON_UNESCAPED_UNICODE),
        1,
    ],
    [
        'overview',
        'School Overview',
        'A Sanctuary for Integral Learning',
        json_encode([
            'description' => 'Sri Aurobindo Centre of New Education (SACNE) is dedicated to the vision of Integral Education propounded by Sri Aurobindo and The Mother. We provide a joyful, stress-free, and stimulating environment where every child discovers their inner potential through experiential learning, arts, sports, and value-based education.',
            'highlights' => [
                ['label' => 'Age Groups', 'value' => '3 to 18 Yrs'],
                ['label' => 'Focus', 'value' => 'Integral Education'],
                ['label' => 'Campus', 'value' => 'Eco-Friendly & Safe'],
                ['label' => 'Co-Curricular', 'value' => 'Music, Art & Sports'],
            ],
            'cta_text' => 'Read School Overview',
            'cta_url' => '/school-overview',
        ], JSON_UNESCAPED_UNICODE),
        2,
    ],
    [
        'principles',
        'Principles of Teaching',
        'Three Principles of True Teaching by Sri Aurobindo',
        json_encode([
            'items' => [
                ['title' => 'Nothing Can Be Taught', 'text' => 'The teacher is not an instructor or task-master, he is a helper and a guide. His business is to suggest and not to impose.'],
                ['title' => 'Consult the Mind in Its Own Growth', 'text' => 'The mind has to be consulted in its own growth. The idea of hammering the child into the shape desired by the parent or teacher is barbarous.'],
                ['title' => 'Work from the Near to the Far', 'text' => 'Work from the near to the far, from that which is to that which shall be. Every child grows naturally from their own roots and environment.'],
            ],
        ], JSON_UNESCAPED_UNICODE),
        3,
    ],
    [
        'personas',
        'Built for Every Part of Our School Community',
        'School Community',
        json_encode([
            'items' => [
                ['title' => 'Prospective Parents', 'badge' => 'The Seekers', 'goal' => 'Seeking a balance of CBSE academic rigor and character building.', 'portal' => 'Clarity on ethos, Nursery–XII admission steps, fee structure, and Chokha bypass transport zones.', 'url' => '/admission'],
                ['title' => 'Current Families', 'badge' => 'The Community', 'goal' => 'Managing day-to-day school life efficiently.', 'portal' => 'Quick access to notices, campus activities, timings, and Transfer Certificate verification.', 'url' => '/transfer-certificate'],
                ['title' => 'Educators & Facilitators', 'badge' => 'The Guides', 'goal' => 'Joining a progressive, holistic teaching environment.', 'portal' => 'Dedicated career applications and insights into the Free Progress System.', 'url' => '/career'],
                ['title' => 'Regulatory Bodies', 'badge' => 'The Authorities', 'goal' => 'Verifying strict CBSE compliance.', 'portal' => 'One-click access to Mandatory Public Disclosures, NOCs, and Affiliation letters.', 'url' => '/mandatory-disclosure'],
            ],
        ], JSON_UNESCAPED_UNICODE),
        4,
    ],
    [
        'dimensions',
        'Five Dimensions of Growth',
        'Integral Curriculum',
        json_encode([
            'items' => [
                [
                    'title'    => 'Physical',
                    'subtitle' => 'Sports, Gymnastics & Yoga',
                    'text'     => 'Building strength, agility, and physical harmony through structured outdoor sports and morning yoga.',
                    'image'    => 'gallery/outdoor/outdoor-03.jpg',
                    'images'   => ['gallery/outdoor/outdoor-03.jpg', 'gallery/outdoor/outdoor-02.jpg', 'gallery/outdoor/outdoor-04.jpeg', 'gallery/outdoor/outdoor-05.jpg'],
                ],
                [
                    'title'    => 'Vital (Emotional)',
                    'subtitle' => 'Arts, Music, Dance & Theatre',
                    'text'     => 'Emotional refinement through classical music, dance, fine arts, and Nukkad Natak performances.',
                    'image'    => 'gallery/music/sacne-music-rhymes.webp',
                    'images'   => ['gallery/music/sacne-music-rhymes.webp', 'gallery/music/sacne-music-performance.webp', 'gallery/music/sacne-music-ensemble.webp', 'gallery/drawing/sacne-painting-class.webp'],
                ],
                [
                    'title'    => 'Mental',
                    'subtitle' => 'SmartClasses, Science Labs & CBSE STEM',
                    'text'     => 'Developing clarity of thought through inquiry-led classrooms, laboratories, and digital literacy.',
                    'image'    => 'gallery/gk/sacne-science-exhibition.webp',
                    'images'   => ['gallery/gk/sacne-science-exhibition.webp', 'gallery/gk/sacne-gk-session.webp', 'gallery/gk/sacne-youth-conference.webp', 'gallery/gk/gk-05.jpg'],
                ],
                [
                    'title'    => 'Psychic',
                    'subtitle' => 'Introspection & Montessori Tools',
                    'text'     => 'Awakening inner awareness, empathy, and self-discipline through sensorial and value-based learning.',
                    'image'    => 'gallery/sensorial/sacne-montessori-apparatus.webp',
                    'images'   => ['gallery/sensorial/sacne-montessori-apparatus.webp', 'gallery/sensorial/sacne-sensorial-apparatus.webp', 'gallery/sensorial/sacne-montessori-2.webp', 'gallery/life_skill/sacne-practical-life-1.webp'],
                ],
                [
                    'title'    => 'Spiritual',
                    'subtitle' => 'Unity of Self',
                    'text'     => 'Experiential harmony with nature and the timeless educational vision of Sri Aurobindo & The Mother.',
                    'image'    => 'campus-map/central-green-courtyard.webp',
                    'images'   => ['campus-map/central-green-courtyard.webp', 'gallery/outdoor/sacne-rao-jodha-park.webp', 'gallery/outdoor/sacne-nursery-visit.webp'],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE),
        5,
    ],
    [
        'facilities',
        'Infrastructure & Facilities',
        'Designed for Holistic Child Development',
        json_encode([
            'map_heading' => 'Campus Life',
            'map_subtext' => 'Hover over any building pin to preview its photo or video, or click to explore.',
            'cta_text'    => 'All facilities',
            'cta_url'     => '/facilities',
            'items'       => [
                ['icon' => 'book-open', 'title' => 'Modern Library', 'text' => 'Rich collection of age-appropriate books, journals, and quiet reading spaces.'],
                ['icon' => 'flask-conical', 'title' => 'Science & Computer Labs', 'text' => 'Hands-on experimentation and digital literacy from early grades.'],
                ['icon' => 'music', 'title' => 'Music, Art & Craft Studios', 'text' => 'Dedicated spaces for classical music, drawing, painting, and sensorial activities.'],
                ['icon' => 'trophy', 'title' => 'Sports & Outdoor Play', 'text' => 'Spacious playgrounds, athletics, yoga, and physical education programmes.'],
            ],
        ], JSON_UNESCAPED_UNICODE),
        6,
    ],
    [
        'notices',
        'Notices & Announcements',
        'Latest Updates from SACNE',
        json_encode(['limit' => 5], JSON_UNESCAPED_UNICODE),
        7,
    ],
    [
        'activities',
        'Activities & Campus Life',
        'Learning Through Joyful Expression',
        json_encode([
            'cta_text' => 'Explore activities',
            'cta_url'  => '/activities',
            'items'    => [
                ['title' => 'Outdoor Activities', 'url' => '/activities-gallery#outdoor', 'text' => 'Nature walks, gardening, and outdoor team games.'],
                ['title' => 'Sensorial & Life Skills', 'url' => '/activities-gallery#sensorial', 'text' => 'Montessori-inspired sensorial training and practical life skills.'],
                ['title' => 'Music & Drawing', 'url' => '/activities-gallery#music', 'text' => 'Creative expression through rhythm, melody, and visual arts.'],
                ['title' => 'Rotary Club & Workshops', 'url' => '/workshops', 'text' => 'Leadership, community service, and skill-building workshops.'],
            ],
        ], JSON_UNESCAPED_UNICODE),
        8,
    ],
    [
        'gallery',
        'Photo Gallery',
        'Campus Photography',
        json_encode(['cta_text' => 'View full gallery', 'cta_url' => '/activities-gallery'], JSON_UNESCAPED_UNICODE),
        9,
    ],
    [
        'contact_form',
        'Send us a message',
        'Contact Enquiry',
        json_encode([
            'description' => 'Questions about admissions, campus visits, or academics? Write to our office and we will respond during school hours.',
            'button_text' => 'Send message',
        ], JSON_UNESCAPED_UNICODE),
        10,
    ],
];

$stmtHome = $pdo->prepare('
    INSERT INTO home_sections (section_key, title, subtitle, content_json, sort_order, is_active)
    VALUES (?, ?, ?, ?, ?, 1)
    ON DUPLICATE KEY UPDATE title = VALUES(title), subtitle = VALUES(subtitle), content_json = VALUES(content_json)
');
foreach ($homeSections as $hs) {
    $stmtHome->execute($hs);
}

echo "6. Seeding gallery categories, notices, sample TC, and team...\n";
$cats = [
    ['outdoor', 'Outdoor', 1],
    ['sensorial', 'Sensorial', 2],
    ['gk', 'General Knowledge', 3],
    ['music', 'Music', 4],
    ['drawing', 'Drawing', 5],
    ['life_skill', 'Life Skill', 6],
];
$stmtCat = $pdo->prepare('INSERT IGNORE INTO gallery_categories (slug, name, sort_order) VALUES (?, ?, ?)');
foreach ($cats as $c) {
    $stmtCat->execute($c);
}

$noticeCount = (int)$pdo->query('SELECT COUNT(*) FROM notices')->fetchColumn();
if ($noticeCount === 0) {
    $pdo->prepare('INSERT INTO notices (title, category, description, publish_date, is_pinned, is_active) VALUES (?, ?, ?, ?, ?, 1)')
        ->execute(['Admissions Open for Academic Session 2026-27', 'notice', 'Online admission enquiry forms are now open for age groups 3 to 18 years.', date('Y-m-d'), 1]);
    $pdo->prepare('INSERT INTO notices (title, category, description, publish_date, is_pinned, is_active) VALUES (?, ?, ?, ?, ?, 1)')
        ->execute(['Annual Cultural & Sports Meet', 'event', 'Students showcase integral education talents in music, art, yoga, and athletics.', date('Y-m-d', strtotime('+7 days')), 0]);
}

$tcCount = (int)$pdo->query('SELECT COUNT(*) FROM transfer_certificates')->fetchColumn();
if ($tcCount === 0) {
    $pdo->prepare('INSERT INTO transfer_certificates (tc_number, admission_number, student_name, father_name, class_left, issue_date) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute(['SACNE/TC/2026/001', 'ADM-2021-104', 'Aarav Sharma', 'Rajesh Sharma', 'Class VIII', '2026-04-15']);
}

$teamCount = (int)$pdo->query('SELECT COUNT(*) FROM team_members')->fetchColumn();
if ($teamCount === 0) {
    $pdo->prepare('INSERT INTO team_members (name, designation, group_type, bio, sort_order) VALUES (?, ?, ?, ?, ?)')
        ->execute(['Director, SACNE', 'Director', 'director', 'Guiding Sri Aurobindo Centre of New Education with the vision of Integral Education.', 1]);
}

echo "Migration & seeding complete!\n";
