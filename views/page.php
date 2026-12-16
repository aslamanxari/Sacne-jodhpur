<?php
$slug = $page['slug'] ?? '';
$template = $page['template'] ?? '';
$isSchoolPhilosophy = $template === 'philosophy' || $slug === 'school-philosophy';
$isAbout = $slug === 'about';
$useEditorialLayout = $template === 'editorial' || in_array($slug, [
    'directors-message',
    'school-overview',
    'sri-aurobindo-society',
    'governing-council-members',
    'consultant',
    'important-links',
], true);
$useSequentialEditorial = !($isSchoolPhilosophy || $isAbout || $useEditorialLayout);
$headerMaxWidth = 'max-w-7xl';
$useHeroImage = !($isSchoolPhilosophy || $useEditorialLayout);
$compactHeader = true;
require __DIR__ . '/partials/page-header.php';
?>

<?php if ($isSchoolPhilosophy):
    $introHtml = '';
    $sections = [];
    if (trim((string)$page['content_html']) !== '') {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="sp-root">' . $page['content_html'] . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $xp = new DOMXPath($dom);
        $root = $xp->query('//*[@id="sp-root"]')->item(0);
        while ($root && $xp->query('./*', $root)->length === 1) {
            $only = $xp->query('./*', $root)->item(0);
            $onlyCls = ' ' . ($only->attributes?->getNamedItem('class')?->nodeValue ?? '') . ' ';
            if (strtolower($only->nodeName) === 'div' && !str_contains($onlyCls, ' md:grid-cols-12 ') && !str_contains($onlyCls, ' divide-y ') && !str_contains($onlyCls, ' space-y-3 ')) {
                $root = $only;
            } else {
                break;
            }
        }
        if ($root) {
            $current = null;
            foreach ($root->childNodes as $child) {
                if ($child->nodeType !== XML_ELEMENT_NODE) {
                    continue;
                }
                $tag = strtolower($child->nodeName);
                $cls = ' ' . ($child->attributes?->getNamedItem('class')?->nodeValue ?? '') . ' ';
                if ($introHtml === '' && $tag === 'div' && str_contains($cls, ' space-y-3 ') && $xp->query('.//*[contains(@class, "text-accent-ink")]', $child)->length > 0) {
                    $introHtml = $dom->saveHTML($child);
                    continue;
                }
                if (in_array($tag, ['h1', 'h2', 'h3'], true)) {
                    if ($current !== null) {
                        $sections[] = $current;
                    }
                    $current = ['title' => trim($child->textContent), 'body' => ''];
                } else {
                    if ($current === null) {
                        $current = ['title' => '', 'body' => ''];
                    }
                    $current['body'] .= $dom->saveHTML($child);
                }
            }
            if ($current !== null) {
                $sections[] = $current;
            }
        }
        libxml_clear_errors();
    }
?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
    <?php if ($introHtml !== ''): ?>
        <div class="philosophy-intro pb-8 sm:pb-10 border-b border-hairline max-w-4xl">
            <?= $introHtml ?>
        </div>
    <?php endif; ?>

    <div class="divide-y divide-[rgba(31,36,33,0.09)]">
        <?php foreach ($sections as $sec): ?>
            <div class="py-7 sm:py-9 grid grid-cols-1 md:grid-cols-12 gap-4 md:gap-10 items-start">
                <div class="md:col-span-4">
                    <?php if ($sec['title'] !== ''): ?>
                        <h2 class="text-xl sm:text-2xl font-serif-heading text-[#162B4D] leading-snug"><?= e($sec['title']) ?></h2>
                    <?php endif; ?>
                </div>
                <div class="md:col-span-8 prose-content philosophy-body">
                    <?= $sec['body'] ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<style>
    .philosophy-intro .w-10 { width: 3rem; margin-bottom: 0.75rem; }
    .philosophy-intro h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin-top: 0.25rem; }
    .philosophy-intro p { font-size: 1rem; line-height: 1.75; color: #4A524C; margin-top: 0.75rem; max-width: 42rem; }
    .philosophy-body p { font-size: 1rem; line-height: 1.8; color: #2F3631; margin-bottom: 1rem; max-width: 44rem; }
    .philosophy-body p:last-child { margin-bottom: 0; }
    .philosophy-body ul { list-style: disc; padding-left: 1.25rem; margin: 0; max-width: 44rem; color: #2F3631; }
    .philosophy-body li { font-size: 1rem; line-height: 1.75; margin-bottom: 0.625rem; }
    .philosophy-body li:last-child { margin-bottom: 0; }
    .philosophy-body:has(> img) { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 1.25rem; }
    @media (min-width: 640px) { .philosophy-body:has(> img) { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .philosophy-body:has(> img) { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .philosophy-body > img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; margin: 0; border-radius: 0.75rem; border: 1px solid var(--hairline); }
    .ed-video-card { display: grid; grid-template-columns: 1fr; gap: 1.5rem; }
    .ed-video-card p { font-size: 0.9375rem; line-height: 1.7; color: #4A524C; margin: 0; }
    @media (min-width: 1024px) {
        .ed-video-card { grid-template-columns: repeat(12, minmax(0, 1fr)); column-gap: 2rem; row-gap: 0.75rem; align-items: center; align-content: center; }
        .ed-video-card > h2 { grid-column: 1 / span 5; margin: 0; align-self: end; }
        .ed-video-card > p { grid-column: 1 / span 5; align-self: start; }
        .ed-video-card > .aspect-video { grid-column: 6 / span 7; grid-row: 1 / span 3; max-width: 100%; margin: 0; }
    }
</style>
<?php elseif ($useSequentialEditorial):
    $currHtml = trim((string)$page['content_html']);
    if (preg_match('~^<div\b[^>]*class="[^"]*\bspace-y-10\b[^"]*"[^>]*>(.*)</div>$~is', $currHtml, $m)) {
        $currHtml = trim($m[1]);
    }
    if (str_contains($currHtml, '<table')) {
        $currHtml = preg_replace('~<table\b[^>]*>.*?</table>~is', '<div class="ed-table-wrap">$0</div>', $currHtml);
    }
    if (str_contains($currHtml, '<img')) {
        $currHtml = preg_replace_callback('~(?:<img\b[^>]*>\s*){2,}~is', function ($m) {
            $cnt = preg_match_all('/<img\b/i', $m[0]);
            $cls = ($cnt === 3 || $cnt === 6) ? 'ed-photo-grid ed-photo-grid-3' : 'ed-photo-grid';
            return '<div class="' . $cls . '">' . $m[0] . '</div>';
        }, $currHtml);
    }
?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
    <div class="prose-content curriculum-body space-y-8">
        <?= resolve_page_dynamic_blocks($currHtml, (string)($page['slug'] ?? '')) ?>
    </div>
    <style>
        .curriculum-body .space-y-3 h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin: 0.25rem 0 0; }
        .curriculum-body .space-y-3 p { font-size: 1rem; line-height: 1.75; color: #4A524C; margin: 0.75rem 0 0; max-width: 44rem; }
        .curriculum-body > h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: 1.5rem; line-height: 1.3; color: #162B4D; margin: 2.5rem 0 0.75rem; }
        .curriculum-body > h2:first-child { margin-top: 0; }
        .curriculum-body > p, .curriculum-body > ul, .curriculum-body > ol { max-width: 44rem; }
        .curriculum-body .bg-\[\#F6F4EF\] { background-color: #FFFFFF; }
        .curriculum-body .md\:grid-cols-12 img { margin: 0; }
        .curriculum-body .md\:grid-cols-12 h2 { margin-top: 0.25rem; color: #162B4D; }
        .curriculum-body .md\:grid-cols-12 p { margin-bottom: 0; }
        .curriculum-body .divide-y { background-color: #FFFFFF; border-radius: 0.75rem; padding: 0 1.5rem; border: 1px solid var(--hairline); }
        .curriculum-body .divide-y > div { min-width: 0; }
        .curriculum-body .divide-y p { margin: 0; min-width: 0; overflow-wrap: break-word; word-break: normal; }
        .curriculum-body .ed-table-wrap { background-color: #FFFFFF; border: 1px solid var(--hairline); border-radius: 0.75rem; overflow-x: auto; }
        .curriculum-body .ed-table-wrap table { width: 100%; border-collapse: collapse; margin: 0; display: table; }
        .curriculum-body .ed-table-wrap th { background-color: #162B4D; color: #F6F4EF; font-size: 0.75rem; font-weight: 500; padding: 0.875rem 1.25rem; border: 0; border-bottom: 1px solid var(--hairline); text-align: left; white-space: nowrap; }
        .curriculum-body .ed-table-wrap td { color: #1F2421; font-size: 0.9375rem; padding: 0.875rem 1.25rem; border: 0; border-bottom: 1px solid var(--hairline); vertical-align: middle; }
        .curriculum-body .ed-table-wrap tr:last-child td { border-bottom: 0; }
        .curriculum-body .ed-table-wrap tbody tr:hover { background-color: #FAF8F4; }
        .curriculum-body .ed-photo-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 1rem; }
        @media (min-width: 640px) { .curriculum-body .ed-photo-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1024px) { .curriculum-body .ed-photo-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        @media (min-width: 1024px) { .curriculum-body .ed-photo-grid.ed-photo-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        .curriculum-body .ed-photo-grid img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; margin: 0; border-radius: 0.75rem; border: 1px solid var(--hairline); }
    </style>
</section>
<?php elseif ($useEditorialLayout):
    $edIntroHtml = '';
    $edBlocksHtml = [];
    $edSections = [];
    if (trim((string)$page['content_html']) !== '') {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="ed-root">' . $page['content_html'] . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $xp = new DOMXPath($dom);
        $root = $xp->query('//*[@id="ed-root"]')->item(0);
        while ($root && $xp->query('./*', $root)->length === 1) {
            $only = $xp->query('./*', $root)->item(0);
            $onlyCls = ' ' . ($only->attributes?->getNamedItem('class')?->nodeValue ?? '') . ' ';
            if (strtolower($only->nodeName) === 'div' && !str_contains($onlyCls, ' md:grid-cols-12 ') && !str_contains($onlyCls, ' divide-y ') && !str_contains($onlyCls, ' space-y-3 ')) {
                $root = $only;
            } else {
                break;
            }
        }
        if ($root) {
            $current = null;
            foreach ($root->childNodes as $child) {
                if ($child->nodeType !== XML_ELEMENT_NODE) {
                    continue;
                }
                $tag = strtolower($child->nodeName);
                $cls = ' ' . ($child->attributes?->getNamedItem('class')?->nodeValue ?? '') . ' ';
                if ($edIntroHtml === '' && $tag === 'div' && str_contains($cls, ' space-y-3 ') && $xp->query('.//*[contains(@class, "text-accent-ink")]', $child)->length > 0) {
                    $edIntroHtml = $dom->saveHTML($child);
                    continue;
                }
                if ($tag === 'div' && (str_contains($cls, ' md:grid-cols-12 ') || str_contains($cls, ' divide-y '))) {
                    $edBlocksHtml[] = $dom->saveHTML($child);
                    continue;
                }
                if ($tag === 'table') {
                    $edBlocksHtml[] = '<div class="ed-table-wrap">' . $dom->saveHTML($child) . '</div>';
                    continue;
                }
                if (in_array($tag, ['h1', 'h2', 'h3'], true)) {
                    if ($current !== null) {
                        $edSections[] = $current;
                    }
                    $current = ['title' => trim($child->textContent), 'body' => ''];
                } else {
                    if ($current === null) {
                        $current = ['title' => '', 'body' => ''];
                    }
                    $current['body'] .= $dom->saveHTML($child);
                }
            }
            if ($current !== null) {
                $edSections[] = $current;
            }
        }
        libxml_clear_errors();
    }
?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-10">
    <?php if ($edIntroHtml !== ''): ?>
        <div class="philosophy-intro max-w-4xl">
            <?= $edIntroHtml ?>
        </div>
    <?php endif; ?>

    <?php foreach ($edBlocksHtml as $blkHtml): ?>
        <div class="dm-card prose-content">
            <?= $blkHtml ?>
        </div>
    <?php endforeach; ?>

    <?php if ($edSections): ?>
        <div class="divide-y divide-[rgba(31,36,33,0.09)] border-t border-hairline">
            <?php foreach ($edSections as $sec):
                $hasMedia = str_contains($sec['body'], '<img') || str_contains($sec['body'], 'aspect-video');
            ?>
                <?php if (str_contains($sec['body'], 'aspect-video')): ?>
                    <div class="py-7 sm:py-9">
                        <div class="ed-video-card rounded-xl border border-hairline bg-white p-6 sm:p-8">
                            <?php if ($sec['title'] !== ''): ?>
                                <h2 class="text-xl sm:text-2xl font-serif-heading text-[#162B4D] leading-snug"><?= e($sec['title']) ?></h2>
                            <?php endif; ?>
                            <?= $sec['body'] ?>
                        </div>
                    </div>
                <?php elseif ($hasMedia): ?>
                    <div class="py-7 sm:py-9 space-y-5">
                        <?php if ($sec['title'] !== ''): ?>
                            <h2 class="text-xl sm:text-2xl font-serif-heading text-[#162B4D] leading-snug"><?= e($sec['title']) ?></h2>
                        <?php endif; ?>
                        <div class="prose-content philosophy-body">
                            <?= $sec['body'] ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="py-7 sm:py-9 grid grid-cols-1 md:grid-cols-12 gap-4 md:gap-10 items-start">
                        <div class="md:col-span-4">
                            <?php if ($sec['title'] !== ''): ?>
                                <h2 class="text-xl sm:text-2xl font-serif-heading text-[#162B4D] leading-snug"><?= e($sec['title']) ?></h2>
                            <?php endif; ?>
                        </div>
                        <div class="md:col-span-8 prose-content philosophy-body">
                            <?= $sec['body'] ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<style>
    .philosophy-intro h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin-top: 0.25rem; }
    .philosophy-intro p { font-size: 1rem; line-height: 1.75; color: #4A524C; margin-top: 0.75rem; max-width: 44rem; }
    .philosophy-body p { font-size: 1rem; line-height: 1.8; color: #2F3631; margin-bottom: 1rem; max-width: 44rem; }
    .philosophy-body p:last-child { margin-bottom: 0; }
    .philosophy-body ul { list-style: disc; padding-left: 1.25rem; margin: 0; max-width: 44rem; color: #2F3631; }
    .philosophy-body li { font-size: 1rem; line-height: 1.75; margin-bottom: 0.625rem; }
    .philosophy-body li:last-child { margin-bottom: 0; }
    .philosophy-body:has(> img) { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 1.25rem; }
    @media (min-width: 640px) { .philosophy-body:has(> img) { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1024px) { .philosophy-body:has(> img) { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .philosophy-body > img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; margin: 0; border-radius: 0.75rem; border: 1px solid var(--hairline); }
    .ed-video-card { display: grid; grid-template-columns: 1fr; gap: 1.5rem; }
    .ed-video-card p { font-size: 0.9375rem; line-height: 1.7; color: #4A524C; margin: 0; }
    @media (min-width: 1024px) {
        .ed-video-card { grid-template-columns: repeat(12, minmax(0, 1fr)); column-gap: 2rem; row-gap: 0.75rem; align-items: center; align-content: center; }
        .ed-video-card > h2 { grid-column: 1 / span 5; margin: 0; align-self: end; }
        .ed-video-card > p { grid-column: 1 / span 5; align-self: start; }
        .ed-video-card > .aspect-video { grid-column: 6 / span 7; grid-row: 1 / span 3; max-width: 100%; margin: 0; }
    }
    .dm-card .bg-\[\#F6F4EF\] { background-color: #FFFFFF; }
    .dm-card .divide-y { background-color: #FFFFFF; border-radius: 0.75rem; padding: 0 1.5rem; border: 1px solid var(--hairline); }
    .dm-card .divide-y a { text-decoration: none; }
    .dm-card .divide-y a:hover { text-decoration: underline; }
    .dm-card img { margin: 0; }
    .dm-card h2 { margin-top: 0.25rem; color: #162B4D; font-weight: 500; line-height: 1.28; }
    .dm-card p { margin-bottom: 0; }
    .ed-table-wrap { background-color: #FFFFFF; border: 1px solid var(--hairline); border-radius: 0.75rem; overflow-x: auto; }
    .ed-table-wrap table { width: 100%; border-collapse: collapse; margin: 0; display: table; }
    .ed-table-wrap th { background-color: #162B4D; color: #F6F4EF; font-size: 0.75rem; font-weight: 500; padding: 0.875rem 1.25rem; border: 0; border-bottom: 1px solid var(--hairline); text-align: left; }
    .ed-table-wrap td { color: #1F2421; font-size: 0.9375rem; padding: 1rem 1.25rem; border: 0; border-bottom: 1px solid var(--hairline); vertical-align: middle; }
    .ed-table-wrap tr:last-child td { border-bottom: 0; }
    .ed-table-wrap tbody tr:hover { background-color: #FAF8F4; }
    .ed-table-wrap th:first-child { width: 5.5rem; font-variant-numeric: tabular-nums; color: #D8DDD9; }
    .ed-table-wrap td:first-child { width: 5.5rem; font-variant-numeric: tabular-nums; color: #6E7570; }
    .ed-table-wrap td:nth-child(2) { font-weight: 500; color: #162B4D; }
</style>
<?php elseif ($isAbout):
    $aboutHtml = trim((string)$page['content_html']);
    if (preg_match('~^<div\b[^>]*class="[^"]*\bspace-y-10\b[^"]*"[^>]*>(.*)</div>$~is', $aboutHtml, $m)) {
        $aboutHtml = trim($m[1]);
    }
    if (str_contains($aboutHtml, 'aspect-video') && !preg_match('~<div\b[^>]*class="[^"]*\bed-video-card\b[^"]*"~is', $aboutHtml)) {
        $aboutHtml = preg_replace(
            '~(<h[23]\b[^>]*>(?:(?!</h[23]>).)*</h[23]>\s*<p\b[^>]*>(?:(?!</p>).)*</p>\s*<div\b[^>]*class="[^"]*\baspect-video\b[^"]*"[^>]*>(?:(?!</div>).)*</div>)~is',
            '<div class="space-y-3 ed-video-card">$1</div>',
            $aboutHtml,
            1
        );
    }
?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-10">
    <div class="prose-content about-body space-y-10">
        <?= resolve_page_dynamic_blocks($aboutHtml, (string)($page['slug'] ?? '')) ?>
    </div>
    <style>
        .about-body .bg-\[\#F6F4EF\] { background-color: #FFFFFF; }
        .about-body .divide-y { background-color: #FFFFFF; border-radius: 0.75rem; padding: 0 1.5rem; border: 1px solid var(--hairline); }
        .about-body .divide-y > div { min-width: 0; }
        .about-body .divide-y p { margin: 0; min-width: 0; overflow-wrap: break-word; word-break: normal; }
        .about-body .space-y-10 > * + * { margin-top: 2.5rem; }
        .about-body div:not(.space-y-10):has(> .aspect-video) {
            background-color: #FFFFFF;
            border: 1px solid var(--hairline);
            border-radius: 0.75rem;
            padding: 1.5rem;
        }
        @media (min-width: 1024px) {
            .about-body div:not(.space-y-10):has(> .aspect-video) {
                padding: 2rem;
                display: grid;
                grid-template-columns: repeat(12, minmax(0, 1fr));
                column-gap: 2rem;
                row-gap: 0.75rem;
                align-items: center;
                align-content: center;
            }
            .about-body div:not(.space-y-10):has(> .aspect-video) > h2 {
                grid-column: 1 / span 5;
                margin: 0;
                align-self: end;
            }
            .about-body div:not(.space-y-10):has(> .aspect-video) > p {
                grid-column: 1 / span 5;
                margin: 0;
                font-size: 0.875rem;
                line-height: 1.65;
                color: #4A524C;
                align-self: start;
            }
            .about-body div:not(.space-y-10):has(> .aspect-video) > .aspect-video {
                grid-column: 6 / span 7;
                grid-row: 1 / span 3;
                max-width: 100%;
                margin-top: 0;
            }
        }
    </style>

    <?php if ($isAbout && setting('about_form_enabled', '1') === '1'):
        $aboutFormHeading = setting('about_form_heading', 'Send us a message') ?: 'Send us a message';
        $aboutFormButton  = setting('about_form_button', 'Send Message') ?: 'Send Message';
        $aboutFormImg     = setting('about_form_image', 'gallery/gk/gk-03.webp') ?: 'gallery/gk/gk-03.webp';
        $aboutFormImgAlt  = setting('about_form_image_alt', 'Students walking on campus');
        $aboutFormImgUrl  = (str_starts_with($aboutFormImg, '/') || str_starts_with($aboutFormImg, 'http://') || str_starts_with($aboutFormImg, 'https://'))
            ? $aboutFormImg
            : upload_url($aboutFormImg);
    ?>
        <div id="enquiry-form" class="bg-white rounded-xl border border-hairline p-5 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-center">
            <form method="POST" action="<?= e(url('submit-enquiry')) ?>" class="lg:col-span-7 space-y-4 min-w-0">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="type" value="contact">
                <input type="hidden" name="return_slug" value="<?= e($page['slug'] ?: 'about') ?>">

                <h2 class="text-2xl font-serif-heading text-[#1F2421]"><?= e($aboutFormHeading) ?></h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="min-w-0">
                        <label for="about-name" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e(setting('about_label_name', 'First Name *') ?: 'First Name *') ?></label>
                        <input id="about-name" type="text" name="name" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4]">
                    </div>
                    <div class="min-w-0">
                        <label for="about-email" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e(setting('about_label_email', 'Email') ?: 'Email') ?></label>
                        <input id="about-email" type="email" name="email" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4]">
                    </div>
                    <div class="min-w-0">
                        <label for="about-phone" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e(setting('about_label_phone', 'Phone Number *') ?: 'Phone Number *') ?></label>
                        <input id="about-phone" type="tel" name="phone" required class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4]">
                    </div>
                    <div class="min-w-0">
                        <label for="about-subject" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e(setting('about_label_subject', 'Subject') ?: 'Subject') ?></label>
                        <input id="about-subject" type="text" name="subject" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4]">
                    </div>
                    <?= render_custom_form_fields('about_custom_fields', 'about') ?>
                </div>
                <div class="min-w-0">
                    <label for="about-message" class="block text-xs font-medium text-[#4A524C] mb-1"><?= e(setting('about_label_message', 'Your Message *') ?: 'Your Message *') ?></label>
                    <textarea id="about-message" name="message" required rows="4" class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4]"></textarea>
                </div>
                <button type="submit" class="px-6 py-3 bg-[#162B4D] text-[#F6F4EF] text-sm font-medium rounded-lg hover:opacity-95 transition-opacity">
                    <?= e($aboutFormButton) ?>
                </button>
            </form>
            <div class="lg:col-span-5 min-w-0">
                <img src="<?= e($aboutFormImgUrl) ?>" alt="<?= e($aboutFormImgAlt) ?>"
                     class="w-full aspect-square rounded-xl object-cover border border-hairline">
            </div>
        </div>
    <?php endif; ?>

    <?php
    $aboutMapEnabled = setting('about_map_enabled', '1') === '1';
    $aboutMapUrl = trim((string)setting('map_embed_url'));
    if ($isAbout && $aboutMapEnabled && $aboutMapUrl !== ''):
        $aboutMapHeading = trim((string)setting('about_map_heading', 'Campus location')) ?: 'Campus location';
        $aboutMapLinkText = trim((string)setting('about_map_link_text', 'Open in Google Maps')) ?: 'Open in Google Maps';
        $aboutMapLink = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode((string)setting('site_address', 'Sri Aurobindo Centre of New Education, Jodhpur, Rajasthan'));
    ?>
        <div class="bg-white rounded-xl border border-hairline p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-4 space-y-3">
                <h2 class="text-xl font-serif-heading text-[#162B4D]"><?= e($aboutMapHeading) ?></h2>
                <?php if (setting('site_address')): ?>
                    <p class="text-sm text-[#4A524C] leading-relaxed"><?= e(setting('site_address')) ?></p>
                <?php endif; ?>
                <?php if (setting('school_timings')): ?>
                    <p class="text-xs text-[#6E7570]">Hours: <?= e(setting('school_timings')) ?></p>
                <?php endif; ?>
                <div class="pt-1">
                    <a href="<?= e($aboutMapLink) ?>" target="_blank" rel="noopener noreferrer"
                       class="text-xs font-medium text-[#A84F1A] hover:underline">
                        <?= e($aboutMapLinkText) ?>
                    </a>
                </div>
            </div>
            <div class="lg:col-span-8 rounded-lg overflow-hidden border border-hairline bg-[#FAF8F4] h-64 sm:h-72">
                <iframe src="<?= e($aboutMapUrl) ?>" title="<?= e(setting('site_short_name', 'SACNE')) ?> Campus Location"
                        class="w-full h-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
