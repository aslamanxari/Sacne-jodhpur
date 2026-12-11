<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Uploader.php';

Auth::requireAdmin();
$pdo = db();

function clean_block_text(string $s): string
{
    $s = str_replace("\xC2\xA0", ' ', $s);
    return trim((string)preg_replace('/\s+/', ' ', $s));
}

function parse_html_to_blocks(string $html): array
{
    if (trim($html) === '') {
        return [];
    }
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    $xp = new DOMXPath($dom);

    $blocks = [];
    $seenImgs = [];
    $seenIframes = [];

    $nodes = $xp->query('//h1 | //h2 | //h3 | //h4 | //p | //ul | //ol | //table | //div[contains(concat(" ", normalize-space(@class), " "), " divide-y ")] | //div[contains(concat(" ", normalize-space(@class), " "), " md:grid-cols-12 ")] | //div[contains(concat(" ", normalize-space(@class), " "), " space-y-3 ") and .//div[contains(@class, "text-accent-ink")]] | //img | //video | //iframe | //figcaption | //a | //div[text()[normalize-space()!=\'\'] and not(*)]');
    foreach ($nodes as $n) {
        $tag = strtolower($n->nodeName);
        $cls = ' ' . trim((string)($n->attributes?->getNamedItem('class')?->nodeValue ?? '')) . ' ';
        $isDivideY = ($tag === 'div' && str_contains($cls, ' divide-y '));
        $isSplitCard = ($tag === 'div' && str_contains($cls, ' md:grid-cols-12 '));
        $isIntro = ($tag === 'div' && str_contains($cls, ' space-y-3 ') && $xp->query('.//div[contains(@class, "text-accent-ink")]', $n)->length > 0);
        if ($tag !== 'table' && $xp->query('ancestor::table', $n)->length > 0) {
            continue;
        }
        if (!$isDivideY && $xp->query('ancestor::div[contains(concat(" ", normalize-space(@class), " "), " divide-y ")]', $n)->length > 0) {
            continue;
        }
        if (!$isSplitCard && $xp->query('ancestor::div[contains(concat(" ", normalize-space(@class), " "), " md:grid-cols-12 ")]', $n)->length > 0) {
            continue;
        }
        if (!$isIntro && $xp->query('ancestor::div[contains(concat(" ", normalize-space(@class), " "), " space-y-3 ") and .//div[contains(@class, "text-accent-ink")]]', $n)->length > 0) {
            continue;
        }
        if ($tag === 'p' && $xp->query('ancestor::ul | ancestor::ol', $n)->length > 0) {
            continue;
        }
        if ($tag === 'div' && $xp->query('ancestor::h1 | ancestor::h2 | ancestor::h3 | ancestor::h4 | ancestor::p | ancestor::ul | ancestor::ol | ancestor::figcaption | ancestor::a', $n)->length > 0) {
            continue;
        }
        if ($tag === 'a' && $xp->query('ancestor::h1 | ancestor::h2 | ancestor::h3 | ancestor::h4 | ancestor::p | ancestor::ul | ancestor::ol | ancestor::figcaption', $n)->length > 0) {
            continue;
        }

        if (in_array($tag, ['h1', 'h2', 'h3', 'h4'], true)) {
            $t = clean_block_text($n->textContent);
            if ($t === '') {
                continue;
            }
            $a = $xp->query('.//a', $n)->item(0);
            $href = $a ? trim($a->getAttribute('href')) : '';
            $blocks[] = ['type' => 'heading', 'level' => $tag, 'text' => $t, 'url' => $href];
        } elseif ($isIntro) {
            $eyebrowNode = $xp->query('.//div[contains(@class, "text-accent-ink")]', $n)->item(0);
            $headingNode = $xp->query('.//h1 | .//h2 | .//h3', $n)->item(0);
            $pNode = $xp->query('.//p', $n)->item(0);
            $blocks[] = [
                'type'    => 'intro',
                'eyebrow' => $eyebrowNode ? clean_block_text($eyebrowNode->textContent) : '',
                'heading' => $headingNode ? clean_block_text($headingNode->textContent) : '',
                'text'    => $pNode ? clean_block_text($pNode->textContent) : '',
            ];
        } elseif ($isSplitCard) {
            $imgNode = $xp->query('.//img[1]', $n)->item(0);
            $eyebrowNode = $xp->query('.//div[contains(@class, "text-accent-ink")]', $n)->item(0);
            $headingNode = $xp->query('.//h2 | .//h3', $n)->item(0);
            $pNode = $xp->query('.//p[1]', $n)->item(0);
            $aNode = $xp->query('.//a[1]', $n)->item(0);
            $firstDiv = $xp->query('./div[1]', $n)->item(0);
            $imgInFirstDiv = $firstDiv && $xp->query('.//img', $firstDiv)->length > 0;
            $blocks[] = [
                'type'       => 'split_card',
                'style'      => str_contains($cls, 'bg-[#F6F4EF]') ? 'card' : 'plain',
                'image_side' => $imgInFirstDiv ? 'left' : 'right',
                'image_src'  => $imgNode ? trim($imgNode->getAttribute('src')) : '',
                'image_alt'  => $imgNode ? trim($imgNode->getAttribute('alt')) : '',
                'eyebrow'    => $eyebrowNode ? clean_block_text($eyebrowNode->textContent) : '',
                'heading'    => $headingNode ? clean_block_text($headingNode->textContent) : '',
                'text'       => $pNode ? clean_block_text($pNode->textContent) : '',
                'link_text'  => $aNode ? clean_block_text($aNode->textContent) : '',
                'link_url'   => $aNode ? trim($aNode->getAttribute('href')) : '',
            ];
        } elseif ($isDivideY) {
            $rows = [];
            foreach ($xp->query('./div', $n) as $rowEl) {
                $labelNode = $xp->query('./div[1]', $rowEl)->item(0);
                $detailsNode = $xp->query('./p[1]', $rowEl)->item(0) ?: $xp->query('./div[2]', $rowEl)->item(0);
                $linkNode = $xp->query('.//a[1]', $rowEl)->item(0);
                $label = $labelNode ? clean_block_text($labelNode->textContent) : '';
                $details = $detailsNode ? clean_block_text($detailsNode->textContent) : '';
                $linkText = $linkNode ? clean_block_text($linkNode->textContent) : '';
                $linkUrl = $linkNode ? trim($linkNode->getAttribute('href')) : '';
                if ($label !== '' || $details !== '' || $linkText !== '') {
                    $rows[] = [
                        'label'     => $label,
                        'details'   => $details,
                        'link_text' => $linkText,
                        'link_url'  => $linkUrl,
                    ];
                }
            }
            if ($rows) {
                $blocks[] = ['type' => 'info_table', 'rows' => $rows];
            }
        } elseif ($tag === 'p' || $tag === 'figcaption' || $tag === 'div') {
            $t = clean_block_text($n->textContent);
            if ($t === '') {
                continue;
            }
            $a = $xp->query('.//a', $n)->item(0);
            $href = $a ? trim($a->getAttribute('href')) : '';
            if ($href !== '') {
                $blocks[] = ['type' => 'link', 'text' => $t, 'url' => $href];
            } else {
                $blocks[] = ['type' => 'text', 'text' => $t, 'url' => ''];
            }
        } elseif ($tag === 'a') {
            $t = clean_block_text($n->textContent);
            $href = trim($n->getAttribute('href'));
            if ($t === '' || $href === '' || $href === '#') {
                continue;
            }
            $blocks[] = ['type' => 'link', 'text' => $t, 'url' => $href];
        } elseif ($tag === 'ul' || $tag === 'ol') {
            $lines = [];
            foreach ($xp->query('./li', $n) as $li) {
                $lt = clean_block_text($li->textContent);
                if ($lt !== '') {
                    $lines[] = $lt;
                }
            }
            if ($lines) {
                $blocks[] = ['type' => 'list', 'items' => implode("\n", $lines)];
            }
        } elseif ($tag === 'img') {
            $src = trim($n->getAttribute('src'));
            if (!$src || isset($seenImgs[$src])) {
                continue;
            }
            $seenImgs[$src] = true;
            $blocks[] = ['type' => 'image', 'src' => $src, 'alt' => trim($n->getAttribute('alt'))];
        } elseif ($tag === 'video') {
            $src = trim($n->getAttribute('src'));
            if (!$src) {
                $s = $xp->query('.//source', $n)->item(0);
                $src = $s ? trim($s->getAttribute('src')) : '';
            }
            if ($src) {
                $blocks[] = ['type' => 'embed', 'url' => $src];
            }
        } elseif ($tag === 'iframe') {
            $src = trim($n->getAttribute('src'));
            if (!$src || isset($seenIframes[$src])) {
                continue;
            }
            if (str_contains($src, 'maps.google.com') || str_contains($src, 'google.com/maps')) {
                continue;
            }
            $seenIframes[$src] = true;
            $blocks[] = ['type' => 'embed', 'url' => $src];
        } elseif ($tag === 'table') {
            $rows = [];
            foreach ($xp->query('.//tr', $n) as $tr) {
                $cells = [];
                foreach ($xp->query('./th|./td', $tr) as $td) {
                    $cells[] = clean_block_text($td->textContent);
                }
                if ($cells) {
                    $rows[] = $cells;
                }
            }
            if ($rows) {
                $blocks[] = ['type' => 'table', 'rows' => $rows];
            }
        }
    }
    return $blocks;
}

/**
 * Groups flat blocks into collapsible sections by Heading, just like admin/home-sections.php.
 */
function group_blocks_into_sections(array $blocks, string $fallbackTitle): array
{
    $sections = [];
    $current = ['title' => $fallbackTitle ?: 'Main Content', 'items' => []];
    foreach ($blocks as $b) {
        $isSectionBreak = ($b['type'] === 'heading' && in_array($b['level'] ?? 'h2', ['h1', 'h2'], true))
            || in_array($b['type'], ['intro', 'split_card'], true);
        $onlyLeadingEyebrow = empty($sections)
            && count($current['items']) === 1
            && ($current['items'][0]['type'] ?? '') === 'text'
            && mb_strlen((string)($current['items'][0]['text'] ?? '')) <= 120;

        if ($isSectionBreak && !empty($current['items']) && !$onlyLeadingEyebrow) {
            $sections[] = $current;
            $secTitle = $b['heading'] ?? $b['text'] ?? 'Section';
            $current = ['title' => $secTitle ?: 'Section', 'items' => [$b]];
        } else {
            if (($b['type'] === 'heading' || $b['type'] === 'intro' || $b['type'] === 'split_card') && (empty($current['items']) || $onlyLeadingEyebrow)) {
                $secTitle = $b['heading'] ?? $b['text'] ?? '';
                $current['title'] = $secTitle ?: $current['title'];
            }
            $current['items'][] = $b;
        }
    }
    if (!empty($current['items'])) {
        $sections[] = $current;
    }
    return $sections;
}

function normalize_youtube_embed(string $url): string
{
    if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    return $url;
}

function blocks_to_html(array $blocks): string
{
    $hasRichBlocks = false;
    foreach ($blocks as $b) {
        if (in_array($b['type'] ?? '', ['intro', 'split_card', 'info_table'], true)) {
            $hasRichBlocks = true;
            break;
        }
    }

    $out = [];
    foreach ($blocks as $b) {
        $type = $b['type'] ?? '';
        if ($type === 'intro') {
            $eyebrow = trim((string)($b['eyebrow'] ?? ''));
            $heading = trim((string)($b['heading'] ?? ''));
            $text = trim((string)($b['text'] ?? ''));
            if ($eyebrow === '' && $heading === '' && $text === '') {
                continue;
            }
            $h = '<div class="space-y-3">';
            if ($eyebrow !== '') {
                $h .= '<div class="text-sm font-medium text-accent-ink">' . e($eyebrow) . '</div>';
            }
            if ($heading !== '') {
                $h .= '<h2 class="text-2xl sm:text-3xl font-serif-heading text-[#1F2421]">' . e($heading) . '</h2>';
            }
            if ($text !== '') {
                $h .= '<p class="text-sm sm:text-base text-[#4A524C] leading-relaxed">' . e($text) . '</p>';
            }
            $h .= '</div>';
            $out[] = $h;
        } elseif ($type === 'split_card') {
            $style = ($b['style'] ?? 'card') === 'card' ? 'card' : 'plain';
            $imgSide = ($b['image_side'] ?? 'left') === 'right' ? 'right' : 'left';
            $imgSrc = trim((string)($b['image_src'] ?? ''));
            $imgAlt = trim((string)($b['image_alt'] ?? ''));
            $eyebrow = trim((string)($b['eyebrow'] ?? ''));
            $heading = trim((string)($b['heading'] ?? ''));
            $text = trim((string)($b['text'] ?? ''));
            $linkText = trim((string)($b['link_text'] ?? ''));
            $linkUrl = trim((string)($b['link_url'] ?? ''));
            if ($heading === '' && $text === '' && $imgSrc === '') {
                continue;
            }
            $wrapCls = $style === 'card'
                ? 'rounded-xl border border-hairline bg-[#F6F4EF] p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-6 items-center'
                : 'grid grid-cols-1 md:grid-cols-12 gap-6 items-center py-2';
            $imgCol = '<div class="md:col-span-5">';
            if ($imgSrc !== '') {
                $imgCol .= '<img src="' . e($imgSrc) . '" alt="' . e($imgAlt) . '" class="w-full aspect-[4/3] rounded-xl object-cover border border-hairline">';
            }
            $imgCol .= '</div>';

            $txtCol = '<div class="md:col-span-7 space-y-2">';
            if ($eyebrow !== '') {
                $txtCol .= '<div class="text-xs font-medium text-accent-ink">' . e($eyebrow) . '</div>';
            }
            if ($heading !== '') {
                $txtCol .= '<h2 class="text-2xl font-serif-heading text-[#1F2421]">' . e($heading) . '</h2>';
            }
            if ($text !== '') {
                $txtCol .= '<p class="text-sm text-[#4A524C] leading-relaxed">' . e($text) . '</p>';
            }
            if ($linkText !== '' && $linkUrl !== '') {
                $txtCol .= '<a href="' . e($linkUrl) . '" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#A84F1A] hover:text-[#1F2421] pt-1 transition-colors duration-150">' . e($linkText) . '</a>';
            }
            $txtCol .= '</div>';

            $out[] = '<div class="' . $wrapCls . '">' . ($imgSide === 'left' ? $imgCol . $txtCol : $txtCol . $imgCol) . '</div>';
        } elseif ($type === 'heading') {
            $text = trim((string)($b['text'] ?? ''));
            $url = trim((string)($b['url'] ?? ''));
            if ($text === '') {
                continue;
            }
            $clsAttr = $hasRichBlocks ? ' class="text-2xl font-serif-heading text-[#1F2421]"' : '';
            $out[] = $url !== '' ? '<h2' . $clsAttr . '><a href="' . e($url) . '">' . e($text) . '</a></h2>' : '<h2' . $clsAttr . '>' . e($text) . '</h2>';
        } elseif ($type === 'text' || $type === 'link') {
            $text = trim((string)($b['text'] ?? ''));
            $url = trim((string)($b['url'] ?? ''));
            if ($text === '') {
                continue;
            }
            $out[] = $url !== '' ? '<p><a href="' . e($url) . '">' . e($text) . '</a></p>' : '<p>' . e($text) . '</p>';
        } elseif ($type === 'list') {
            $lines = array_filter(array_map('trim', explode("\n", (string)($b['items'] ?? ''))), fn($l) => $l !== '');
            if ($lines) {
                $lis = implode('', array_map(fn($l) => '<li>' . e($l) . '</li>', $lines));
                $out[] = '<ul>' . $lis . '</ul>';
            }
        } elseif ($type === 'image') {
            $src = trim((string)($b['src'] ?? ''));
            $alt = trim((string)($b['alt'] ?? ''));
            if ($src === '') {
                continue;
            }
            $out[] = '<img src="' . e($src) . '" alt="' . e($alt) . '" class="w-full rounded-xl border border-hairline my-4">';
        } elseif ($type === 'embed') {
            $url = trim((string)($b['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            if (preg_match('/\.(mp4|webm)(\?.*)?$/i', $url)) {
                $out[] = '<video controls preload="metadata" class="w-full rounded-xl border border-hairline my-4"><source src="' . e($url) . '" type="video/mp4"></video>';
            } elseif (preg_match('/youtube\.com|youtu\.be/i', $url)) {
                $embed = normalize_youtube_embed($url);
                $out[] = '<div class="aspect-video w-full max-w-3xl rounded-xl overflow-hidden border border-hairline bg-[#1F2421]"><iframe src="' . e($embed) . '" title="Video" class="w-full h-full border-0" style="min-height: 100%; margin: 0;" allowfullscreen loading="lazy"></iframe></div>';
            } else {
                $out[] = '<iframe src="' . e($url) . '" loading="lazy"></iframe>';
            }
        } elseif ($type === 'info_table') {
            $rows = $b['rows'] ?? [];
            $validRows = [];
            foreach ($rows as $r) {
                if (!is_array($r)) {
                    continue;
                }
                $label = trim((string)($r['label'] ?? ''));
                $details = trim((string)($r['details'] ?? ''));
                $linkText = trim((string)($r['link_text'] ?? ''));
                $linkUrl = trim((string)($r['link_url'] ?? ''));
                if ($label === '' && $details === '' && $linkText === '') {
                    continue;
                }
                $rowHtml = '<div class="py-4 flex flex-col sm:flex-row sm:items-baseline justify-between gap-2 sm:gap-6">';
                $rowHtml .= '<div class="sm:w-36 flex-shrink-0 font-medium text-sm text-[#1F2421]">' . e($label) . '</div>';
                $rowHtml .= '<p class="text-sm text-[#4A524C] leading-relaxed flex-1">' . e($details) . '</p>';
                if ($linkText !== '' && $linkUrl !== '') {
                    $rowHtml .= '<a href="' . e($linkUrl) . '" class="text-sm font-medium text-[#A84F1A] hover:text-[#1F2421] flex-shrink-0 transition-colors duration-150">' . e($linkText) . '</a>';
                }
                $rowHtml .= '</div>';
                $validRows[] = $rowHtml;
            }
            if ($validRows) {
                $out[] = '<div class="divide-y divide-[#1F2421]/10 border-y border-hairline">' . "\n" . implode("\n", $validRows) . "\n</div>";
            }
        } elseif ($type === 'table') {
            $rows = $b['rows'] ?? [];
            if (!$rows) {
                continue;
            }
            $html = '<table>';
            foreach ($rows as $rIdx => $cells) {
                if (!is_array($cells)) {
                    continue;
                }
                $tag = $rIdx === 0 ? 'th' : 'td';
                $rowHtml = '<tr>';
                foreach ($cells as $cell) {
                    $rowHtml .= "<$tag>" . e(trim((string)$cell)) . "</$tag>";
                }
                $rowHtml .= '</tr>';
                if ($rIdx === 0) {
                    $html .= '<thead>' . $rowHtml . '</thead><tbody>';
                } else {
                    $html .= $rowHtml;
                }
            }
            $html .= '</tbody></table>';
            $out[] = $html;
        }
    }
    $joined = implode("\n", $out);
    return $hasRichBlocks ? '<div class="space-y-10 not-prose">' . "\n" . $joined . "\n</div>" : $joined;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $slug = slugify(trim($_POST['slug'] ?? '') ?: $title);
        $subtitle = trim($_POST['subtitle'] ?? '');
        $template = trim($_POST['template'] ?? 'default');
        $blocks = $_POST['blocks'] ?? [];
        $contentHtml = sanitize_html(blocks_to_html(is_array($blocks) ? $blocks : []));
        $metaTitle = trim($_POST['meta_title'] ?? '');
        $metaDesc = trim($_POST['meta_description'] ?? '');
        $isPublished = isset($_POST['is_published']) ? 1 : 0;

        $heroImage = trim($_POST['existing_hero'] ?? '');
        if (!empty($_POST['remove_hero'])) {
            $heroImage = '';
        }
        try {
            if (!empty($_FILES['hero_image']['tmp_name'])) {
                $heroImage = Uploader::upload($_FILES['hero_image'], 'pages', 'image', 6) ?? $heroImage;
            }

            if ($id > 0) {
                $oldSlugStmt = $pdo->prepare('SELECT slug FROM pages WHERE id = ?');
                $oldSlugStmt->execute([$id]);
                $oldSlug = (string)$oldSlugStmt->fetchColumn();

                $pdo->prepare('UPDATE pages SET slug=?, title=?, subtitle=?, template=?, hero_image=?, content_html=?, meta_title=?, meta_description=?, is_published=? WHERE id=?')
                    ->execute([$slug, $title, $subtitle, $template, $heroImage, $contentHtml, $metaTitle, $metaDesc, $isPublished, $id]);

                if ($oldSlug !== '' && $oldSlug !== $slug) {
                    $oldClean = ltrim($oldSlug, '/');
                    $newUrl = '/' . ltrim($slug, '/');
                    $pdo->prepare('UPDATE menus SET url = ? WHERE url IN (?, ?)')->execute([$newUrl, $oldClean, '/' . $oldClean]);
                }
                flash('admin', 'Page saved.');
            } else {
                $pdo->prepare('INSERT INTO pages (slug, title, subtitle, template, hero_image, content_html, meta_title, meta_description, is_published) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$slug, $title, $subtitle, $template, $heroImage, $contentHtml, $metaTitle, $metaDesc, $isPublished]);
                $id = (int)$pdo->lastInsertId();
                flash('admin', 'New page created.');
            }

            if (!empty($_POST['add_to_navbar']) && $slug !== '') {
                $cleanNavSlug = ltrim($slug, '/');
                $navUrl = '/' . $cleanNavSlug;
                $navExistsStmt = $pdo->prepare("SELECT id FROM menus WHERE location = 'header' AND url IN (?, ?) LIMIT 1");
                $navExistsStmt->execute([$cleanNavSlug, $navUrl]);
                if (!$navExistsStmt->fetchColumn()) {
                    $navParentId = max(0, (int)($_POST['navbar_parent_id'] ?? 0));
                    $navTitle = trim((string)($_POST['navbar_title'] ?? '')) ?: $title;
                    $navOrder = max(0, (int)($_POST['navbar_sort_order'] ?? 1));
                    $pdo->prepare('INSERT INTO menus (location, parent_id, title, url, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)')
                        ->execute(['header', $navParentId, $navTitle, $navUrl, $navOrder]);
                }
            }

            if (!empty($_POST['about_form_present']) || $slug === 'about') {
                $aboutImg = trim((string)($_POST['about_form_image'] ?? 'gallery/gk/gk-03.webp'));
                if (!empty($_FILES['about_form_image_file']['tmp_name'])) {
                    $aboutImg = Uploader::upload($_FILES['about_form_image_file'], 'pages', 'image', 6) ?? $aboutImg;
                }
                $aboutSettings = [
                    'about_form_enabled'   => isset($_POST['about_form_enabled']) ? '1' : '0',
                    'about_form_heading'   => trim((string)($_POST['about_form_heading'] ?? 'Send us a message')),
                    'about_form_button'    => trim((string)($_POST['about_form_button'] ?? 'Send Message')),
                    'about_form_image'     => $aboutImg,
                    'about_form_image_alt' => trim((string)($_POST['about_form_image_alt'] ?? 'Students walking on campus')),
                ];
                $sStmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
                foreach ($aboutSettings as $k => $v) {
                    $sStmt->execute([$k, $v, 'about']);
                }
            }
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
            $errOpenSec = isset($_POST['open_section']) && $_POST['open_section'] !== '' ? max(0, (int)$_POST['open_section']) : null;
            $errSuffix = $errOpenSec !== null ? '&open_section=' . $errOpenSec . (!empty($_POST['scroll_to_section']) ? '#section-' . $errOpenSec : '') : '';
            redirect(($id > 0 ? 'admin/pages?edit=' . $id : 'admin/pages?new=1') . $errSuffix);
        }

        $openSec = isset($_POST['open_section']) && $_POST['open_section'] !== '' ? max(0, (int)$_POST['open_section']) : null;
        $secSuffix = $openSec !== null ? '&open_section=' . $openSec . (!empty($_POST['scroll_to_section']) ? '#section-' . $openSec : '') : '';
        redirect('admin/pages?edit=' . $id . $secSuffix);
    } elseif ($action === 'delete') {
        $delId = (int)$_POST['id'];
        $slugStmt = $pdo->prepare('SELECT slug FROM pages WHERE id = ?');
        $slugStmt->execute([$delId]);
        $delSlug = $slugStmt->fetchColumn();

        $pdo->prepare('DELETE FROM pages WHERE id = ?')->execute([$delId]);
        if ($delSlug) {
            $cleanSlug = ltrim((string)$delSlug, '/');
            $pdo->prepare('DELETE FROM menus WHERE url IN (?, ?)')->execute([$cleanSlug, '/' . $cleanSlug]);
            $pdo->exec('DELETE FROM menus WHERE parent_id > 0 AND parent_id NOT IN (SELECT id FROM (SELECT id FROM menus) AS m)');
        }
        flash('admin', 'Page and matching navigation links deleted.');
        redirect('admin/pages');
    }
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$isNew = isset($_GET['new']);
$openSection = isset($_GET['open_section']) && $_GET['open_section'] !== '' ? max(0, (int)$_GET['open_section']) : 0;
$editPage = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM pages WHERE id = ?');
    $stmt->execute([$editId]);
    $editPage = $stmt->fetch();
}

$pages = $pdo->query('SELECT id, slug, title, template, is_published, updated_at FROM pages ORDER BY title ASC')->fetchAll();
$adminTitle = $editPage ? ('Edit: ' . $editPage['title']) : ($isNew ? 'Create New Page' : 'Pages');
require_once __DIR__ . '/_layout_top.php';
?>

<?php if ($editPage || $isNew):
    $p = $editPage ?: ['id' => 0, 'slug' => '', 'title' => '', 'subtitle' => '', 'template' => 'default', 'hero_image' => '', 'content_html' => '', 'meta_title' => '', 'meta_description' => '', 'is_published' => 1];
    $topNavGroups = $pdo->query("SELECT id, title FROM menus WHERE location = 'header' AND parent_id = 0 ORDER BY sort_order ASC, id ASC")->fetchAll();
    $existingNavLink = null;
    if (!empty($p['slug'])) {
        $cleanPageSlug = ltrim((string)$p['slug'], '/');
        $navCheckStmt = $pdo->prepare("SELECT id, parent_id, title FROM menus WHERE location = 'header' AND url IN (?, ?) LIMIT 1");
        $navCheckStmt->execute([$cleanPageSlug, '/' . $cleanPageSlug]);
        $existingNavLink = $navCheckStmt->fetch() ?: null;
    }
    $existingNavParentTitle = 'Top Level';
    if ($existingNavLink && (int)$existingNavLink['parent_id'] > 0) {
        foreach ($topNavGroups as $ng) {
            if ((int)$ng['id'] === (int)$existingNavLink['parent_id']) {
                $existingNavParentTitle = (string)$ng['title'];
                break;
            }
        }
    }
    $blocks = parse_html_to_blocks((string)$p['content_html']);
    if ($isNew && !$blocks) {
        $blocks = [
            ['type' => 'heading', 'text' => '', 'url' => ''],
            ['type' => 'text', 'text' => '', 'url' => ''],
        ];
    }
    $sections = group_blocks_into_sections($blocks, $p['title'] ?: 'Main Content');
?>
    <div class="mb-4 flex items-center justify-between gap-4">
        <a href="pages" class="text-sm font-medium text-slate-600 hover:text-slate-900">&larr; Back to All Pages</a>
        <?php if (!empty($p['slug'])): ?>
            <a href="<?= e(url($p['slug'])) ?>" target="_blank" class="text-sm font-medium text-[#A84F1A] hover:underline">View Live Page &nearr;</a>
        <?php endif; ?>
    </div>

    <form method="POST" enctype="multipart/form-data" id="pageForm" class="space-y-5">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
        <input type="hidden" name="existing_hero" value="<?= e($p['hero_image']) ?>">
        <input type="hidden" name="open_section" id="openSectionInput" value="<?= $openSection ?>">
        <input type="hidden" name="scroll_to_section" id="scrollToSectionInput" value="0">

        <!-- Basic Info -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Page Title</label>
                    <input type="text" name="title" required value="<?= e($p['title']) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Subtitle (shown above title)</label>
                    <input type="text" name="subtitle" value="<?= e($p['subtitle']) ?>" placeholder="Optional" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100">
                <label class="block text-xs font-medium text-slate-600 mb-1.5">Header Hero Image <span class="font-normal text-slate-400">(optional, shown in page header)</span></label>
                <div class="flex flex-wrap items-center gap-4">
                    <?php if (!empty($p['hero_image'])): ?>
                        <div class="flex items-center gap-3">
                            <img src="<?= e(upload_url($p['hero_image'])) ?>" alt="Current hero image" class="w-24 h-16 object-cover rounded-lg border border-slate-200 bg-slate-50">
                            <label class="inline-flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                                <input type="checkbox" name="remove_hero" value="1" class="rounded">
                                <span>Remove image</span>
                            </label>
                        </div>
                    <?php endif; ?>
                    <div class="flex-1 min-w-[220px]">
                        <input type="file" name="hero_image" accept="image/*" class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-slate-200 file:text-xs file:font-medium file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100">
                    </div>
                </div>
            </div>
        </div>

        <?php
        $tplHints = [
            'gallery'    => ['Photo Gallery', 'gallery', 'The photos shown on this page are managed in Photo Gallery.'],
            'tc'         => ['Transfer Certificates', 'tc', 'The TC search and student records on this page are managed in Transfer Certificates.'],
            'disclosure' => ['Documents & PDFs', 'documents', 'The official PDFs listed on this page are managed in Documents & PDFs.'],
            'team'       => ['Council & Faculty', 'team', 'The member cards shown on this page are managed in Council & Faculty.'],
            'contact'    => ['School Settings', 'settings', 'The address, phone numbers, email, and map on this page come from School Settings.'],
            'admission'  => ['Enquiries', 'enquiries', 'Submitted admission forms appear in Enquiries.'],
            'career'     => ['Enquiries', 'enquiries', 'Submitted job applications appear in Enquiries.'],
        ];
        if (isset($tplHints[$p['template']])):
            [$tLabel, $tUrl, $tDesc] = $tplHints[$p['template']];
        ?>
            <div class="bg-[#FAF8F3] border border-slate-200 rounded-xl px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                <span class="text-slate-700"><?= e($tDesc) ?></span>
                <a href="<?= e($tUrl) ?>" class="font-medium text-[#A84F1A] hover:underline whitespace-nowrap">Open <?= e($tLabel) ?> &rarr;</a>
            </div>
        <?php endif; ?>

        <!-- Section-by-Section Accordion Editor -->
        <div class="space-y-4" id="sectionsWrap">
            <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                <p class="text-xs text-slate-500">Click any section below to edit its text, links, or photos. No HTML needed.</p>
                <span id="uploadStatus" class="text-xs font-medium text-[#A84F1A]"></span>
            </div>

            <input type="file" id="blockImageFile" accept="image/*" class="hidden">
            <input type="file" id="blockMediaFile" accept="video/mp4,video/webm,.pdf" class="hidden">

            <?php
            $bi = 0;
            if ($openSection >= count($sections)) {
                $openSection = 0;
            }
            foreach ($sections as $sIdx => $sec):
            ?>
                <details id="section-<?= $sIdx ?>" data-section-index="<?= $sIdx ?>" <?= $sIdx === $openSection ? 'open' : '' ?> class="section-card bg-white rounded-xl border border-slate-200 overflow-hidden scroll-mt-6">
                    <summary class="px-6 py-4 cursor-pointer flex flex-wrap items-center justify-between gap-4 hover:bg-slate-50 select-none">
                        <div class="font-semibold text-slate-900 truncate"><?= e($sec['title']) ?></div>
                        <div class="flex items-center gap-3 flex-shrink-0 text-xs">
                            <span class="px-2.5 py-0.5 rounded-full font-medium bg-slate-100 text-slate-600"><?= count($sec['items']) ?> item<?= count($sec['items']) === 1 ? '' : 's' ?></span>
                            <span class="text-slate-400">Edit &darr;</span>
                        </div>
                    </summary>

                    <div class="p-6 border-t border-slate-200 space-y-4">
                        <div class="section-items space-y-3">
                        <?php foreach ($sec['items'] as $b):
                            $bType = $b['type'];
                        ?>
                            <div class="block-card p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 space-y-2" data-type="<?= e($bType) ?>">
                                <input type="hidden" name="blocks[<?= $bi ?>][type]" value="<?= e($bType) ?>" class="blk-type">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-medium text-slate-500">
                                        <?= match ($bType) {
                                            'intro'      => 'Intro Section',
                                            'split_card' => 'Photo + Text Card',
                                            'heading'    => 'Heading',
                                            'text'    => 'Paragraph',
                                            'link'    => 'Button / Link',
                                            'list'    => 'Bullet List',
                                            'image'   => 'Photo',
                                            'embed'      => 'Video / PDF',
                                            'info_table' => 'Info Rows (Table)',
                                            'table'      => 'Table',
                                            default   => 'Block',
                                        } ?>
                                    </span>
                                    <div class="flex items-center gap-1.5 text-xs">
                                        <button type="button" onclick="moveBlock(this, -1)" class="px-1.5 py-0.5 rounded border border-slate-200 bg-white text-slate-600 hover:bg-slate-50" title="Move Up">&uarr;</button>
                                        <button type="button" onclick="moveBlock(this, 1)" class="px-1.5 py-0.5 rounded border border-slate-200 bg-white text-slate-600 hover:bg-slate-50" title="Move Down">&darr;</button>
                                        <button type="button" onclick="removeBlock(this)" class="px-2 py-0.5 rounded border border-red-200 bg-white text-red-600 hover:bg-red-50">Remove</button>
                                    </div>
                                </div>

                                <?php if ($bType === 'intro'): ?>
                                    <div class="space-y-2">
                                        <input type="text" name="blocks[<?= $bi ?>][eyebrow]" value="<?= e($b['eyebrow'] ?? '') ?>" placeholder="Top Accent Text / Mantra (optional)" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white text-[#A84F1A] font-medium">
                                        <input type="text" name="blocks[<?= $bi ?>][heading]" value="<?= e($b['heading'] ?? '') ?>" placeholder="Main Heading" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white font-semibold">
                                        <textarea name="blocks[<?= $bi ?>][text]" rows="3" placeholder="Intro paragraph..." class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white"><?= e($b['text'] ?? '') ?></textarea>
                                    </div>
                                <?php elseif ($bType === 'split_card'): ?>
                                    <div class="space-y-3">
                                        <div class="flex flex-wrap items-center gap-3 text-xs">
                                            <label class="inline-flex items-center gap-1.5 text-slate-600">
                                                Photo Side:
                                                <select name="blocks[<?= $bi ?>][image_side]" class="px-2 py-1 border border-slate-200 rounded bg-white">
                                                    <option value="left" <?= ($b['image_side'] ?? 'left') === 'left' ? 'selected' : '' ?>>Left</option>
                                                    <option value="right" <?= ($b['image_side'] ?? 'left') === 'right' ? 'selected' : '' ?>>Right</option>
                                                </select>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 text-slate-600">
                                                Style:
                                                <select name="blocks[<?= $bi ?>][style]" class="px-2 py-1 border border-slate-200 rounded bg-white">
                                                    <option value="card" <?= ($b['style'] ?? 'card') === 'card' ? 'selected' : '' ?>>Warm Card Box</option>
                                                    <option value="plain" <?= ($b['style'] ?? 'card') === 'plain' ? 'selected' : '' ?>>Clean White</option>
                                                </select>
                                            </label>
                                        </div>
                                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
                                            <div class="md:col-span-4 space-y-2">
                                                <img src="<?= e($b['image_src'] ?? '') ?>" alt="" class="blk-img-preview h-28 w-full object-cover rounded-lg border border-slate-200 bg-white">
                                                <input type="hidden" name="blocks[<?= $bi ?>][image_src]" value="<?= e($b['image_src'] ?? '') ?>" class="blk-img-src">
                                                <input type="text" name="blocks[<?= $bi ?>][image_alt]" value="<?= e($b['image_alt'] ?? '') ?>" placeholder="Photo alt / caption" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs bg-white">
                                                <button type="button" onclick="uploadForImageBlock(this.closest('.block-card'))" class="px-3 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-800">Replace Photo</button>
                                            </div>
                                            <div class="md:col-span-8 space-y-2">
                                                <input type="text" name="blocks[<?= $bi ?>][eyebrow]" value="<?= e($b['eyebrow'] ?? '') ?>" placeholder="Small label above heading (optional)" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white text-[#A84F1A] font-medium">
                                                <input type="text" name="blocks[<?= $bi ?>][heading]" value="<?= e($b['heading'] ?? '') ?>" placeholder="Heading" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white font-semibold">
                                                <textarea name="blocks[<?= $bi ?>][text]" rows="3" placeholder="Description paragraph..." class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white"><?= e($b['text'] ?? '') ?></textarea>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    <input type="text" name="blocks[<?= $bi ?>][link_text]" value="<?= e($b['link_text'] ?? '') ?>" placeholder="Link Text (e.g. Read more →)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                                                    <input type="text" name="blocks[<?= $bi ?>][link_url]" value="<?= e($b['link_url'] ?? '') ?>" placeholder="Link URL (e.g. /admission)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php elseif ($bType === 'heading'): ?>
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2">
                                        <input type="text" name="blocks[<?= $bi ?>][text]" value="<?= e($b['text'] ?? '') ?>" placeholder="Section Heading" class="md:col-span-8 px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white font-medium">
                                        <input type="text" name="blocks[<?= $bi ?>][url]" value="<?= e($b['url'] ?? '') ?>" placeholder="Optional link URL" class="md:col-span-4 px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                                    </div>
                                <?php elseif ($bType === 'text'): ?>
                                    <textarea name="blocks[<?= $bi ?>][text]" rows="2" placeholder="Write paragraph text..." class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white"><?= e($b['text'] ?? '') ?></textarea>
                                    <input type="hidden" name="blocks[<?= $bi ?>][url]" value="">
                                <?php elseif ($bType === 'link'): ?>
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2">
                                        <input type="text" name="blocks[<?= $bi ?>][text]" value="<?= e($b['text'] ?? '') ?>" placeholder="Link Label" class="md:col-span-5 px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white">
                                        <input type="text" name="blocks[<?= $bi ?>][url]" value="<?= e($b['url'] ?? '') ?>" placeholder="Link URL" class="md:col-span-7 px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                                    </div>
                                <?php elseif ($bType === 'list'): ?>
                                    <textarea name="blocks[<?= $bi ?>][items]" rows="3" placeholder="One item per line" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white"><?= e($b['items'] ?? '') ?></textarea>
                                <?php elseif ($bType === 'image'): ?>
                                    <div class="flex flex-wrap items-center gap-4">
                                        <img src="<?= e($b['src'] ?? '') ?>" alt="" class="blk-img-preview h-20 w-32 object-cover rounded-lg border border-slate-200 bg-white">
                                        <div class="flex-1 min-w-[200px] space-y-2">
                                            <input type="hidden" name="blocks[<?= $bi ?>][src]" value="<?= e($b['src'] ?? '') ?>" class="blk-img-src">
                                            <input type="text" name="blocks[<?= $bi ?>][alt]" value="<?= e($b['alt'] ?? '') ?>" placeholder="Photo caption (optional)" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white">
                                            <button type="button" onclick="uploadForImageBlock(this.closest('.block-card'))" class="px-3 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-800">
                                                Replace Photo
                                            </button>
                                        </div>
                                    </div>
                                <?php elseif ($bType === 'embed'): ?>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="text" name="blocks[<?= $bi ?>][url]" value="<?= e($b['url'] ?? '') ?>" placeholder="YouTube link, MP4 video URL, or PDF URL" class="blk-media-url flex-1 min-w-[220px] px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white">
                                        <button type="button" onclick="uploadForMediaBlock(this.closest('.block-card'))" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-800 whitespace-nowrap">
                                            Upload Video / PDF
                                        </button>
                                    </div>
                                <?php elseif ($bType === 'info_table'): ?>
                                    <div class="space-y-2">
                                        <div class="hidden md:grid md:grid-cols-12 gap-1.5 text-[11px] font-medium text-slate-500 px-1">
                                            <span class="md:col-span-3">Label / Title</span>
                                            <span class="md:col-span-4">Details / Description</span>
                                            <span class="md:col-span-2">Link Text</span>
                                            <span class="md:col-span-2">Link URL</span>
                                            <span class="md:col-span-1 text-right">Row</span>
                                        </div>
                                        <div class="info-rows space-y-1.5">
                                            <?php foreach (($b['rows'] ?? []) as $ri => $row): ?>
                                                <div class="info-row grid grid-cols-1 md:grid-cols-12 gap-1.5 items-center bg-white p-1.5 rounded-lg border border-slate-200">
                                                    <input type="text" name="blocks[<?= $bi ?>][rows][<?= $ri ?>][label]" value="<?= e($row['label'] ?? '') ?>" placeholder="Label (e.g. Activities)" class="md:col-span-3 px-2.5 py-1.5 border border-slate-200 rounded text-xs font-medium">
                                                    <input type="text" name="blocks[<?= $bi ?>][rows][<?= $ri ?>][details]" value="<?= e($row['details'] ?? '') ?>" placeholder="Details / items..." class="md:col-span-4 px-2.5 py-1.5 border border-slate-200 rounded text-xs">
                                                    <input type="text" name="blocks[<?= $bi ?>][rows][<?= $ri ?>][link_text]" value="<?= e($row['link_text'] ?? '') ?>" placeholder="View more →" class="md:col-span-2 px-2.5 py-1.5 border border-slate-200 rounded text-xs">
                                                    <input type="text" name="blocks[<?= $bi ?>][rows][<?= $ri ?>][link_url]" value="<?= e($row['link_url'] ?? '') ?>" placeholder="/facilities" class="md:col-span-2 px-2.5 py-1.5 border border-slate-200 rounded text-xs">
                                                    <div class="md:col-span-1 flex items-center justify-end gap-1">
                                                        <button type="button" onclick="moveInfoRow(this, -1)" class="px-1.5 py-1 rounded border border-slate-200 text-[11px] text-slate-600 hover:bg-slate-50" title="Move Up">&uarr;</button>
                                                        <button type="button" onclick="moveInfoRow(this, 1)" class="px-1.5 py-1 rounded border border-slate-200 text-[11px] text-slate-600 hover:bg-slate-50" title="Move Down">&darr;</button>
                                                        <button type="button" onclick="removeInfoRow(this)" class="px-1.5 py-1 rounded border border-red-200 text-[11px] text-red-600 hover:bg-red-50" title="Remove Row">&times;</button>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <button type="button" onclick="addInfoTableRow(this.closest('.block-card'))" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-700">+ Add Row</button>
                                    </div>
                                <?php elseif ($bType === 'table'): ?>
                                    <div class="space-y-2">
                                        <div class="overflow-x-auto space-y-1.5 tbl-rows">
                                            <?php foreach (($b['rows'] ?? []) as $ri => $cells): ?>
                                                <div class="flex items-center gap-1.5 tbl-row-wrap">
                                                    <div class="grid gap-1.5 tbl-row flex-1" style="grid-template-columns: repeat(<?= max(1, count($cells)) ?>, minmax(110px, 1fr));">
                                                        <?php foreach ($cells as $ci => $cell): ?>
                                                            <input type="text" name="blocks[<?= $bi ?>][rows][<?= $ri ?>][<?= $ci ?>]" value="<?= e($cell) ?>"
                                                                   placeholder="<?= $ri === 0 ? 'Header' : 'Cell' ?>"
                                                                   class="px-2.5 py-1 border border-slate-200 rounded text-xs <?= $ri === 0 ? 'bg-slate-100 font-semibold' : 'bg-white' ?>">
                                                        <?php endforeach; ?>
                                                    </div>
                                                    <button type="button" onclick="removeTableRow(this)" class="px-2 py-1 rounded border border-red-200 bg-white text-xs text-red-600 hover:bg-red-50 flex-shrink-0" title="Remove Row">&times;</button>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <button type="button" onclick="addTableRow(this.closest('.block-card'))" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-700">+ Add Row</button>
                                            <button type="button" onclick="addTableColumn(this.closest('.block-card'))" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-700">+ Add Column</button>
                                            <button type="button" onclick="removeTableColumn(this.closest('.block-card'))" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-600">- Remove Last Column</button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php
                            $bi++;
                        endforeach;
                        ?>
                        </div>

                        <div class="pt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs text-slate-400 mr-1">Add:</span>
                                <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'intro')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Intro</button>
                                <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'heading')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Heading</button>
                                <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'text')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Paragraph</button>
                                <button type="button" onclick="addPhotoToSection(this.closest('.section-card').querySelector('.section-items'))" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Photo</button>
                                <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'embed')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Video / PDF</button>
                                <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'list')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ List</button>
                                <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'link')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Link</button>
                                <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'info_table')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Info Table</button>
                                <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'table')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Table</button>
                                <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'split_card')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Photo + Text Card</button>
                            </div>
                            <div class="flex items-center gap-3">
                                <button type="button" onclick="deleteSection(this)" class="text-xs text-red-600 hover:underline">Delete Section</button>
                                <button type="submit" class="bg-[#162B4D] hover:opacity-95 text-white text-sm font-medium px-5 py-2 rounded-lg">Save Changes</button>
                            </div>
                        </div>
                    </div>
                </details>
            <?php endforeach; ?>

            <!-- Add New Section -->
            <div id="addSectionBar" class="bg-white rounded-xl border border-dashed border-slate-300 p-4 flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs text-slate-500">Need another section on this page?</span>
                <button type="button" onclick="addNewSection()" class="px-4 py-2 rounded-lg bg-[#162B4D] text-white hover:opacity-95 text-xs font-medium">
                    + Add New Section
                </button>
            </div>
        </div>

        <?php if ($p['slug'] === 'about'):
            $aboutFormEnabled = setting('about_form_enabled', '1') === '1';
            $aboutFormHeading = setting('about_form_heading', 'Send us a message');
            $aboutFormButton  = setting('about_form_button', 'Send Message');
            $aboutFormImg     = setting('about_form_image', 'gallery/gk/gk-03.webp');
            $aboutFormImgAlt  = setting('about_form_image_alt', 'Students walking on campus');
            $aboutFormImgSrc  = ($aboutFormImg !== '' && (str_starts_with($aboutFormImg, '/') || str_starts_with($aboutFormImg, 'http://') || str_starts_with($aboutFormImg, 'https://')))
                ? $aboutFormImg
                : upload_url($aboutFormImg);
        ?>
            <input type="hidden" name="about_form_present" value="1">
            <details open class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <summary class="px-6 py-4 cursor-pointer flex flex-wrap items-center justify-between gap-4 hover:bg-slate-50 select-none">
                    <div class="font-semibold text-slate-900">Bottom Contact Form &amp; Photo</div>
                    <div class="flex items-center gap-3 flex-shrink-0 text-xs">
                        <span class="px-2.5 py-0.5 rounded-full font-medium bg-[#FAF8F3] text-[#A84F1A] border border-slate-200">About Page Bottom Section</span>
                        <span class="text-slate-400">Edit &darr;</span>
                    </div>
                </summary>
                <div class="p-6 border-t border-slate-200 space-y-4">
                    <div class="bg-[#FAF8F3] border border-slate-200 rounded-lg px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-slate-600">Messages submitted from this form appear in Enquiries.</span>
                        <a href="enquiries" class="font-medium text-[#A84F1A] hover:underline whitespace-nowrap">Open Enquiries &rarr;</a>
                    </div>

                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-800 cursor-pointer">
                        <input type="checkbox" name="about_form_enabled" <?= $aboutFormEnabled ? 'checked' : '' ?> class="rounded">
                        Show Contact Form &amp; Photo at bottom of About page
                    </label>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                        <div class="md:col-span-7 space-y-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Form Heading</label>
                                <input type="text" name="about_form_heading" value="<?= e($aboutFormHeading) ?>" placeholder="Send us a message" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Submit Button Text</label>
                                <input type="text" name="about_form_button" value="<?= e($aboutFormButton) ?>" placeholder="Send Message" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Photo Alt Text</label>
                                <input type="text" name="about_form_image_alt" value="<?= e($aboutFormImgAlt) ?>" placeholder="Students walking on campus" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                            </div>
                        </div>

                        <div class="md:col-span-5 block-card p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 space-y-2.5">
                            <div class="text-xs font-medium text-slate-600">Side Photo</div>
                            <img src="<?= e($aboutFormImgSrc) ?>" alt="<?= e($aboutFormImgAlt) ?>" class="blk-img-preview h-40 w-full object-cover rounded-lg border border-slate-200 bg-white">
                            <input type="hidden" name="about_form_image" value="<?= e($aboutFormImg) ?>" class="blk-img-src">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" onclick="uploadForImageBlock(this.closest('.block-card'))" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-800">Replace Photo</button>
                                <span class="text-[11px] text-slate-500">or choose file on save:</span>
                            </div>
                            <input type="file" name="about_form_image_file" accept="image/*" class="w-full text-xs text-slate-600">
                        </div>
                    </div>
                </div>
            </details>
        <?php endif; ?>

        <!-- Visibility & Save -->
        <div class="bg-white rounded-xl border border-stone-200 p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-6">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-stone-800 cursor-pointer">
                        <input type="checkbox" name="is_published" <?= $p['is_published'] ? 'checked' : '' ?> class="rounded border-stone-300 text-[#162B4D] focus:ring-[#162B4D]/30">
                        Published (Visible on Website)
                    </label>
                    <?php if ($existingNavLink): ?>
                        <span class="inline-flex items-center gap-2 text-xs font-medium text-stone-600">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            In Navbar (<?= e($existingNavParentTitle) ?>)
                            <a href="<?= e(url('admin/menus')) ?>" class="text-[#A84F1A] hover:underline ml-1">Edit &rarr;</a>
                        </span>
                    <?php else: ?>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-stone-800 cursor-pointer">
                            <input type="checkbox" name="add_to_navbar" id="addToNavbarChk" onchange="document.getElementById('navbarOptionsRow').classList.toggle('hidden', !this.checked);" class="rounded border-stone-300 text-[#162B4D] focus:ring-[#162B4D]/30">
                            Add to Navbar Menu
                        </label>
                    <?php endif; ?>
                </div>
                <button type="submit" class="bg-[#162B4D] hover:bg-[#10203A] text-white text-sm font-medium px-6 h-10 rounded-lg transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
                    Save Page
                </button>
            </div>

            <?php if (!$existingNavLink): ?>
                <div id="navbarOptionsRow" class="hidden pt-4 border-t border-stone-100 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-5">
                        <label class="block text-xs font-medium text-stone-600 mb-1">Navbar Group</label>
                        <select name="navbar_parent_id" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                            <option value="0">Top Level (New Group)</option>
                            <?php foreach ($topNavGroups as $ng): ?>
                                <option value="<?= (int)$ng['id'] ?>"><?= e($ng['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="md:col-span-5">
                        <label class="block text-xs font-medium text-stone-600 mb-1">Menu Label (optional)</label>
                        <input type="text" name="navbar_title" value="" placeholder="Defaults to page title" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-stone-600 mb-1">Order</label>
                        <input type="number" name="navbar_sort_order" value="1" min="0" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                </div>
            <?php endif; ?>

            <details class="pt-3 border-t border-stone-100">
                <summary class="text-xs font-medium text-stone-500 cursor-pointer select-none">Advanced Settings (URL, Layout Template &amp; SEO)</summary>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">Web Address (Slug)</label>
                        <input type="text" name="slug" value="<?= e($p['slug']) ?>" placeholder="auto-generated-from-title" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">Page Template</label>
                        <select name="template" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                            <?php foreach (['default', 'editorial', 'philosophy', 'admission', 'contact', 'career', 'tc', 'gallery', 'disclosure', 'team'] as $tpl): ?>
                                <option value="<?= e($tpl) ?>" <?= $p['template'] === $tpl ? 'selected' : '' ?>><?= ucfirst($tpl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">SEO Title</label>
                        <input type="text" name="meta_title" value="<?= e($p['meta_title']) ?>" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">SEO Description</label>
                        <input type="text" name="meta_description" value="<?= e($p['meta_description']) ?>" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                </div>
            </details>
        </div>
    </form>

    <script>
        const csrfToken = <?= json_encode(Auth::csrfToken()) ?>;
        let blockIdx = <?= $bi ?>;
        let activeImageCard = null;
        let activeMediaCard = null;
        let targetPhotoContainer = null;

        function reindexBlocks() {
            document.querySelectorAll('#sectionsWrap .block-card').forEach((card, i) => {
                card.querySelectorAll('[name^="blocks["]').forEach(el => {
                    el.name = el.name.replace(/^blocks\[\d+\]/, `blocks[${i}]`);
                });
            });
        }

        function moveBlock(btn, dir) {
            const card = btn.closest('.block-card');
            const list = card.parentElement;
            if (dir < 0 && card.previousElementSibling) {
                list.insertBefore(card, card.previousElementSibling);
            } else if (dir > 0 && card.nextElementSibling) {
                list.insertBefore(card.nextElementSibling, card);
            }
            reindexBlocks();
        }

        function removeBlock(btn) {
            window.adminConfirm('Remove this item?', function () {
                btn.closest('.block-card').remove();
                reindexBlocks();
            });
        }

        function deleteSection(btn) {
            window.adminConfirm('Delete this entire section?', function () {
                btn.closest('.section-card').remove();
                reindexBlocks();
            });
        }

        function makeBlockHeader(label) {
            return `
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-medium text-slate-500">${label}</span>
                    <div class="flex items-center gap-1.5 text-xs">
                        <button type="button" onclick="moveBlock(this, -1)" class="px-1.5 py-0.5 rounded border border-slate-200 bg-white text-slate-600 hover:bg-slate-50">&uarr;</button>
                        <button type="button" onclick="moveBlock(this, 1)" class="px-1.5 py-0.5 rounded border border-slate-200 bg-white text-slate-600 hover:bg-slate-50">&darr;</button>
                        <button type="button" onclick="removeBlock(this)" class="px-2 py-0.5 rounded border border-red-200 bg-white text-red-600 hover:bg-red-50">Remove</button>
                    </div>
                </div>`;
        }

        function createBlockElement(type, extra = {}) {
            const i = blockIdx++;
            const card = document.createElement('div');
            card.className = 'block-card p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 space-y-2';
            card.dataset.type = type;

            if (type === 'intro') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="intro">` + makeBlockHeader('Intro Section') +
                    `<div class="space-y-2">
                        <input type="text" name="blocks[${i}][eyebrow]" placeholder="Top Accent Text / Mantra (optional)" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white text-[#A84F1A] font-medium">
                        <input type="text" name="blocks[${i}][heading]" placeholder="Main Heading" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white font-semibold">
                        <textarea name="blocks[${i}][text]" rows="3" placeholder="Intro paragraph..." class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white"></textarea>
                    </div>`;
            } else if (type === 'split_card') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="split_card">` + makeBlockHeader('Photo + Text Card') +
                    `<div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <label class="inline-flex items-center gap-1.5 text-slate-600">
                                Photo Side:
                                <select name="blocks[${i}][image_side]" class="px-2 py-1 border border-slate-200 rounded bg-white">
                                    <option value="left">Left</option>
                                    <option value="right">Right</option>
                                </select>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-slate-600">
                                Style:
                                <select name="blocks[${i}][style]" class="px-2 py-1 border border-slate-200 rounded bg-white">
                                    <option value="card">Warm Card Box</option>
                                    <option value="plain">Clean White</option>
                                </select>
                            </label>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-start">
                            <div class="md:col-span-4 space-y-2">
                                <img src="" alt="" class="blk-img-preview h-28 w-full object-cover rounded-lg border border-slate-200 bg-white">
                                <input type="hidden" name="blocks[${i}][image_src]" value="" class="blk-img-src">
                                <input type="text" name="blocks[${i}][image_alt]" placeholder="Photo alt / caption" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs bg-white">
                                <button type="button" onclick="uploadForImageBlock(this.closest('.block-card'))" class="px-3 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-800">Upload Photo</button>
                            </div>
                            <div class="md:col-span-8 space-y-2">
                                <input type="text" name="blocks[${i}][eyebrow]" placeholder="Small label above heading (optional)" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white text-[#A84F1A] font-medium">
                                <input type="text" name="blocks[${i}][heading]" placeholder="Heading" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white font-semibold">
                                <textarea name="blocks[${i}][text]" rows="3" placeholder="Description paragraph..." class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white"></textarea>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="text" name="blocks[${i}][link_text]" placeholder="Link Text (e.g. Read more →)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                                    <input type="text" name="blocks[${i}][link_url]" placeholder="Link URL (e.g. /admission)" class="px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                                </div>
                            </div>
                        </div>
                    </div>`;
            } else if (type === 'heading') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="heading">` + makeBlockHeader('Heading') +
                    `<div class="grid grid-cols-1 md:grid-cols-12 gap-2">
                        <input type="text" name="blocks[${i}][text]" value="${extra.text || ''}" placeholder="Section Heading" class="md:col-span-8 px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white font-medium">
                        <input type="text" name="blocks[${i}][url]" placeholder="Optional link URL" class="md:col-span-4 px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                    </div>`;
            } else if (type === 'text') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="text">` + makeBlockHeader('Paragraph') +
                    `<textarea name="blocks[${i}][text]" rows="2" placeholder="Write paragraph text..." class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white"></textarea>
                    <input type="hidden" name="blocks[${i}][url]" value="">`;
            } else if (type === 'link') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="link">` + makeBlockHeader('Button / Link') +
                    `<div class="grid grid-cols-1 md:grid-cols-12 gap-2">
                        <input type="text" name="blocks[${i}][text]" placeholder="Link Label" class="md:col-span-5 px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white">
                        <input type="text" name="blocks[${i}][url]" placeholder="Link URL" class="md:col-span-7 px-3 py-1.5 border border-slate-200 rounded-lg text-xs bg-white">
                    </div>`;
            } else if (type === 'list') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="list">` + makeBlockHeader('Bullet List') +
                    `<textarea name="blocks[${i}][items]" rows="3" placeholder="One item per line" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white"></textarea>`;
            } else if (type === 'embed') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="embed">` + makeBlockHeader('Video / PDF') +
                    `<div class="flex flex-wrap items-center gap-2">
                        <input type="text" name="blocks[${i}][url]" placeholder="YouTube link, MP4 video URL, or PDF URL" class="blk-media-url flex-1 min-w-[220px] px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white">
                        <button type="button" onclick="uploadForMediaBlock(this.closest('.block-card'))" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-800 whitespace-nowrap">Upload Video / PDF</button>
                    </div>`;
            } else if (type === 'info_table') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="info_table">` + makeBlockHeader('Info Rows (Table)') +
                    `<div class="space-y-2">
                        <div class="hidden md:grid md:grid-cols-12 gap-1.5 text-[11px] font-medium text-slate-500 px-1">
                            <span class="md:col-span-3">Label / Title</span>
                            <span class="md:col-span-4">Details / Description</span>
                            <span class="md:col-span-2">Link Text</span>
                            <span class="md:col-span-2">Link URL</span>
                            <span class="md:col-span-1 text-right">Row</span>
                        </div>
                        <div class="info-rows space-y-1.5"></div>
                        <button type="button" onclick="addInfoTableRow(this.closest('.block-card'))" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-700">+ Add Row</button>
                    </div>`;
                addInfoTableRow(card);
            } else if (type === 'table') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="table">` + makeBlockHeader('Table') +
                    `<div class="space-y-2">
                        <div class="overflow-x-auto space-y-1.5 tbl-rows"></div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="addTableRow(this.closest('.block-card'))" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-700">+ Add Row</button>
                            <button type="button" onclick="addTableColumn(this.closest('.block-card'))" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-700">+ Add Column</button>
                            <button type="button" onclick="removeTableColumn(this.closest('.block-card'))" class="px-2.5 py-1 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-600">- Remove Last Column</button>
                        </div>
                    </div>`;
                addTableRow(card, 2);
                addTableRow(card, 2);
            } else if (type === 'image') {
                card.innerHTML = `<input type="hidden" name="blocks[${i}][type]" value="image">` + makeBlockHeader('Photo') +
                    `<div class="flex flex-wrap items-center gap-4">
                        <img src="${extra.url || ''}" alt="" class="blk-img-preview h-20 w-32 object-cover rounded-lg border border-slate-200 bg-white">
                        <div class="flex-1 min-w-[200px] space-y-2">
                            <input type="hidden" name="blocks[${i}][src]" value="${extra.url || ''}" class="blk-img-src">
                            <input type="text" name="blocks[${i}][alt]" placeholder="Photo caption (optional)" class="w-full px-3 py-1.5 border border-slate-200 rounded-lg text-sm bg-white">
                            <button type="button" onclick="uploadForImageBlock(this.closest('.block-card'))" class="px-3 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-800">Replace Photo</button>
                        </div>
                    </div>`;
            }
            return card;
        }

        function getBlockIndex(card) {
            const typeInput = card.querySelector('input[name^="blocks["][name$="[type]"]');
            const m = typeInput ? typeInput.name.match(/^blocks\[(\d+)\]/) : null;
            return m ? m[1] : '0';
        }

        function reindexInfoRows(card) {
            const bi = getBlockIndex(card);
            card.querySelectorAll('.info-row').forEach((row, ri) => {
                row.querySelectorAll('[name]').forEach(el => {
                    el.name = el.name.replace(/^blocks\[\d+\]\[rows\]\[\d+\]/, `blocks[${bi}][rows][${ri}]`);
                });
            });
        }

        function addInfoTableRow(card) {
            const bi = getBlockIndex(card);
            const list = card.querySelector('.info-rows');
            const ri = list.querySelectorAll('.info-row').length;
            const row = document.createElement('div');
            row.className = 'info-row grid grid-cols-1 md:grid-cols-12 gap-1.5 items-center bg-white p-1.5 rounded-lg border border-slate-200';
            row.innerHTML = `
                <input type="text" name="blocks[${bi}][rows][${ri}][label]" placeholder="Label (e.g. Activities)" class="md:col-span-3 px-2.5 py-1.5 border border-slate-200 rounded text-xs font-medium">
                <input type="text" name="blocks[${bi}][rows][${ri}][details]" placeholder="Details / items..." class="md:col-span-4 px-2.5 py-1.5 border border-slate-200 rounded text-xs">
                <input type="text" name="blocks[${bi}][rows][${ri}][link_text]" placeholder="View more →" class="md:col-span-2 px-2.5 py-1.5 border border-slate-200 rounded text-xs">
                <input type="text" name="blocks[${bi}][rows][${ri}][link_url]" placeholder="/facilities" class="md:col-span-2 px-2.5 py-1.5 border border-slate-200 rounded text-xs">
                <div class="md:col-span-1 flex items-center justify-end gap-1">
                    <button type="button" onclick="moveInfoRow(this, -1)" class="px-1.5 py-1 rounded border border-slate-200 text-[11px] text-slate-600 hover:bg-slate-50" title="Move Up">&uarr;</button>
                    <button type="button" onclick="moveInfoRow(this, 1)" class="px-1.5 py-1 rounded border border-slate-200 text-[11px] text-slate-600 hover:bg-slate-50" title="Move Down">&darr;</button>
                    <button type="button" onclick="removeInfoRow(this)" class="px-1.5 py-1 rounded border border-red-200 text-[11px] text-red-600 hover:bg-red-50" title="Remove Row">&times;</button>
                </div>`;
            list.appendChild(row);
        }

        function moveInfoRow(btn, dir) {
            const row = btn.closest('.info-row');
            const list = row.parentElement;
            const card = btn.closest('.block-card');
            if (dir < 0 && row.previousElementSibling) {
                list.insertBefore(row, row.previousElementSibling);
            } else if (dir > 0 && row.nextElementSibling) {
                list.insertBefore(row.nextElementSibling, row);
            }
            reindexInfoRows(card);
        }

        function removeInfoRow(btn) {
            const card = btn.closest('.block-card');
            const rows = card.querySelectorAll('.info-row');
            if (rows.length <= 1) {
                rows[0].querySelectorAll('input').forEach(i => i.value = '');
                return;
            }
            btn.closest('.info-row').remove();
            reindexInfoRows(card);
        }

        function reindexTableRows(card) {
            const bi = getBlockIndex(card);
            card.querySelectorAll('.tbl-row-wrap').forEach((wrap, ri) => {
                const inputs = wrap.querySelectorAll('.tbl-row input');
                const grid = wrap.querySelector('.tbl-row');
                grid.style.gridTemplateColumns = `repeat(${Math.max(1, inputs.length)}, minmax(110px, 1fr))`;
                inputs.forEach((inp, ci) => {
                    inp.name = `blocks[${bi}][rows][${ri}][${ci}]`;
                    inp.placeholder = ri === 0 ? 'Header' : 'Cell';
                    inp.classList.toggle('bg-slate-100', ri === 0);
                    inp.classList.toggle('font-semibold', ri === 0);
                    inp.classList.toggle('bg-white', ri !== 0);
                });
            });
        }

        function addTableRow(card, defaultCols = 2) {
            const list = card.querySelector('.tbl-rows');
            const firstRow = list.querySelector('.tbl-row');
            const colCount = firstRow ? firstRow.querySelectorAll('input').length : defaultCols;
            const wrap = document.createElement('div');
            wrap.className = 'flex items-center gap-1.5 tbl-row-wrap';
            let inputsHtml = '';
            for (let c = 0; c < colCount; c++) {
                inputsHtml += `<input type="text" value="" class="px-2.5 py-1 border border-slate-200 rounded text-xs bg-white">`;
            }
            wrap.innerHTML = `<div class="grid gap-1.5 tbl-row flex-1">${inputsHtml}</div>
                <button type="button" onclick="removeTableRow(this)" class="px-2 py-1 rounded border border-red-200 bg-white text-xs text-red-600 hover:bg-red-50 flex-shrink-0" title="Remove Row">&times;</button>`;
            list.appendChild(wrap);
            reindexTableRows(card);
        }

        function removeTableRow(btn) {
            const card = btn.closest('.block-card');
            if (card.querySelectorAll('.tbl-row-wrap').length <= 1) return;
            btn.closest('.tbl-row-wrap').remove();
            reindexTableRows(card);
        }

        function addTableColumn(card) {
            card.querySelectorAll('.tbl-row-wrap .tbl-row').forEach(grid => {
                const inp = document.createElement('input');
                inp.type = 'text';
                inp.value = '';
                inp.className = 'px-2.5 py-1 border border-slate-200 rounded text-xs bg-white';
                grid.appendChild(inp);
            });
            reindexTableRows(card);
        }

        function removeTableColumn(card) {
            const firstRow = card.querySelector('.tbl-row-wrap .tbl-row');
            if (!firstRow || firstRow.querySelectorAll('input').length <= 1) return;
            card.querySelectorAll('.tbl-row-wrap .tbl-row').forEach(grid => {
                if (grid.lastElementChild) grid.lastElementChild.remove();
            });
            reindexTableRows(card);
        }

        function addBlockToSection(container, type, extra = {}) {
            container.appendChild(createBlockElement(type, extra));
            reindexBlocks();
        }

        function addNewSection() {
            const wrap = document.getElementById('sectionsWrap');
            const bar = document.getElementById('addSectionBar');
            const det = document.createElement('details');
            det.open = true;
            det.className = 'section-card bg-white rounded-xl border border-slate-200 overflow-hidden';
            det.innerHTML = `
                <summary class="px-6 py-4 cursor-pointer flex flex-wrap items-center justify-between gap-4 hover:bg-slate-50 select-none">
                    <div class="font-semibold text-slate-900">New Section</div>
                    <div class="flex items-center gap-3 flex-shrink-0 text-xs">
                        <span class="px-2.5 py-0.5 rounded-full font-medium bg-slate-100 text-slate-600">2 items</span>
                        <span class="text-slate-400">Edit &darr;</span>
                    </div>
                </summary>
                <div class="p-6 border-t border-slate-200 space-y-4">
                    <div class="section-items space-y-3"></div>
                    <div class="pt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs text-slate-400 mr-1">Add:</span>
                            <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'intro')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Intro</button>
                            <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'heading')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Heading</button>
                            <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'text')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Paragraph</button>
                            <button type="button" onclick="addPhotoToSection(this.closest('.section-card').querySelector('.section-items'))" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Photo</button>
                            <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'embed')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Video / PDF</button>
                            <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'list')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ List</button>
                            <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'link')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Link</button>
                            <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'info_table')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Info Table</button>
                            <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'table')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Table</button>
                            <button type="button" onclick="addBlockToSection(this.closest('.section-card').querySelector('.section-items'), 'split_card')" class="px-2.5 py-1 rounded-md bg-[#FAF8F3] border border-slate-200 hover:bg-slate-100 text-xs font-medium text-slate-700">+ Photo + Text Card</button>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" onclick="deleteSection(this)" class="text-xs text-red-600 hover:underline">Delete Section</button>
                            <button type="submit" class="bg-[#162B4D] hover:opacity-95 text-white text-sm font-medium px-5 py-2 rounded-lg">Save Changes</button>
                        </div>
                    </div>
                </div>`;
            wrap.insertBefore(det, bar);
            const itemsBox = det.querySelector('.section-items');
            addBlockToSection(itemsBox, 'heading', { text: 'New Section' });
            addBlockToSection(itemsBox, 'text');
        }

        function addPhotoToSection(container) {
            targetPhotoContainer = container;
            activeImageCard = null;
            document.getElementById('blockImageFile').click();
        }

        function uploadForImageBlock(card) {
            targetPhotoContainer = null;
            activeImageCard = card;
            document.getElementById('blockImageFile').click();
        }

        function uploadForMediaBlock(card) {
            activeMediaCard = card;
            document.getElementById('blockMediaFile').click();
        }

        document.getElementById('blockImageFile').addEventListener('change', async function () {
            const file = this.files[0];
            if (!file) return;
            const status = document.getElementById('uploadStatus');
            status.textContent = 'Uploading photo...';

            const fd = new FormData();
            fd.append('_csrf', csrfToken);
            fd.append('image', file);

            try {
                const res = await fetch('upload-image', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Upload failed');

                if (targetPhotoContainer) {
                    addBlockToSection(targetPhotoContainer, 'image', { url: data.url });
                    status.textContent = 'Photo added. Click Save Page to publish.';
                } else if (activeImageCard) {
                    activeImageCard.querySelector('.blk-img-preview').src = data.url;
                    activeImageCard.querySelector('.blk-img-src').value = data.url;
                    status.textContent = 'Photo replaced. Click Save Page to publish.';
                }
            } catch (err) {
                status.textContent = err.message;
            } finally {
                this.value = '';
                activeImageCard = null;
                targetPhotoContainer = null;
            }
        });

        document.getElementById('blockMediaFile').addEventListener('change', async function () {
            const file = this.files[0];
            if (!file || !activeMediaCard) return;
            const status = document.getElementById('uploadStatus');
            status.textContent = 'Uploading file...';

            const fd = new FormData();
            fd.append('_csrf', csrfToken);
            fd.append('media_type', 'video_or_doc');
            fd.append('image', file);

            try {
                const res = await fetch('upload-image', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Upload failed');
                activeMediaCard.querySelector('.blk-media-url').value = data.url;
                status.textContent = 'File uploaded. Click Save Page to publish.';
            } catch (err) {
                status.textContent = err.message;
            } finally {
                this.value = '';
                activeMediaCard = null;
            }
        });

        const pageForm = document.getElementById('pageForm');
        const openSectionInput = document.getElementById('openSectionInput');
        const scrollToSectionInput = document.getElementById('scrollToSectionInput');
        if (pageForm && openSectionInput && scrollToSectionInput) {
            pageForm.addEventListener('submit', function (e) {
                const cards = Array.from(document.querySelectorAll('#sectionsWrap .section-card'));
                const submitter = e.submitter || document.activeElement;
                const activeCard = submitter && submitter.closest ? submitter.closest('.section-card') : null;
                if (activeCard) {
                    const idx = cards.indexOf(activeCard);
                    openSectionInput.value = idx >= 0 ? String(idx) : '';
                    scrollToSectionInput.value = '1';
                } else {
                    const firstOpen = cards.find(function (c) { return c.hasAttribute('open'); });
                    openSectionInput.value = firstOpen ? String(cards.indexOf(firstOpen)) : '';
                    scrollToSectionInput.value = '0';
                }
            });
        }
    </script>
<?php else: ?>
    <div class="flex flex-wrap justify-between items-center gap-4 mb-5">
        <div class="relative flex-1 max-w-sm">
            <input type="search" id="pageSearch" placeholder="Search pages..." oninput="filterPages(this.value)"
                   class="w-full px-3.5 py-2 bg-white border border-slate-200 rounded-lg text-sm">
        </div>
        <a href="pages?new=1" class="bg-[#162B4D] hover:opacity-95 text-white text-sm font-medium px-4 py-2 rounded-lg">+ Create New Page</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
                <tr>
                    <th class="px-5 py-3 text-left font-medium">Page Name</th>
                    <th class="px-5 py-3 text-left font-medium hidden sm:table-cell">Web Address</th>
                    <th class="px-5 py-3 text-left font-medium">Status</th>
                    <th class="px-5 py-3 text-right font-medium">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100" id="pagesTableBody">
                <?php foreach ($pages as $pg): ?>
                <tr class="hover:bg-slate-50 page-row" data-search="<?= e(strtolower($pg['title'] . ' ' . $pg['slug'])) ?>">
                    <td class="px-5 py-3 font-medium text-slate-900"><?= e($pg['title']) ?></td>
                    <td class="px-5 py-3 text-slate-500 font-mono text-xs hidden sm:table-cell">/<?= e($pg['slug']) ?></td>
                    <td class="px-5 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium <?= $pg['is_published'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>">
                            <?= $pg['is_published'] ? 'Visible' : 'Hidden' ?>
                        </span>
                    </td>
                    <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                        <a href="<?= e(url($pg['slug'])) ?>" target="_blank" class="text-xs text-slate-500 hover:text-[#A84F1A]">View</a>
                        <a href="pages?edit=<?= (int)$pg['id'] ?>" class="text-xs bg-[#162B4D] text-white px-3 py-1 rounded-md hover:opacity-90">Edit</a>
                        <form method="POST" class="inline" data-confirm="Delete this page and its navigation links?">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$pg['id'] ?>">
                            <button type="submit" class="text-xs text-red-600 hover:underline px-1.5 py-1">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script>
        function filterPages(q) {
            const term = q.trim().toLowerCase();
            document.querySelectorAll('#pagesTableBody .page-row').forEach(row => {
                row.style.display = row.dataset.search.includes(term) ? '' : 'none';
            });
        }
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
