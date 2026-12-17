<?php
$primaryColor = setting('primary_color', '#2B3F31');
$accentColor  = setting('accent_color', '#D97736');
$headerBg     = setting('header_bg', '#F6F4EF');
$footerBg     = setting('footer_bg', '#1E2D23');
$headerMenus  = get_menus('header');
$footerMenus  = get_menus('footer');
$publicFlash  = flash('public');
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? setting('site_name')) ?></title>
    <meta name="description" content="<?= e($metaDesc ?? setting('seo_description')) ?>">
    <?php if (setting('favicon_path')): ?>
        <link rel="icon" href="<?= e(upload_url(setting('favicon_path'))) ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        :root {
            --primary: <?= e($primaryColor) ?>;
            --accent: <?= e($accentColor) ?>;
            --accent-ink: #A84F1A;
            --bg-page: #F6F4EF;
            --bg-surface: #FFFFFF;
            --bg-subtle: #EFECE4;
            --ink-primary: #1F2421;
            --ink-secondary: #4A524C;
            --ink-muted: #6E7570;
            --hairline: rgba(31, 36, 33, 0.09);
            --header-bg: <?= e($headerBg) ?>;
            --footer-bg: <?= e($footerBg) ?>;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-page);
            color: var(--ink-primary);
            font-variant-numeric: tabular-nums;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, .font-serif-heading {
            font-family: 'Playfair Display', serif;
            font-weight: 500;
        }
        .bg-primary { background-color: var(--primary); }
        .text-primary { color: var(--primary); }
        .text-accent-ink { color: var(--accent-ink); }
        .bg-accent { background-color: var(--accent); }
        .border-hairline { border-color: var(--hairline); }
        .prose-content { overflow-wrap: break-word; word-break: normal; }
        .prose-content p { margin-bottom: 16px; line-height: 1.75; color: var(--ink-secondary); }
        .prose-content h2, .prose-content h3, .prose-content h4 { font-weight: 600; color: var(--ink-primary); margin: 24px 0 10px; line-height: 1.3; }
        .prose-content ul, .prose-content ol { margin: 12px 0 16px 24px; color: var(--ink-secondary); }
        .prose-content ul { list-style: disc; }
        .prose-content ol { list-style: decimal; }
        .prose-content table { width: 100%; border-collapse: collapse; margin: 20px 0; display: table; }
        .prose-content th, .prose-content td { border: 1px solid var(--hairline); padding: 10px 14px; text-align: left; font-size: 14px; overflow-wrap: break-word; word-break: normal; }
        .prose-content th { background: var(--bg-subtle); font-weight: 600; white-space: nowrap; }
        .prose-content img { max-width: 100%; height: auto; border-radius: 12px; margin: 12px 0; }
        .prose-content .not-prose img { margin: 0; }
        .prose-content svg { width: 1rem; height: 1rem; display: inline-block; vertical-align: -0.15em; margin-right: 0.35rem; flex-shrink: 0; fill: currentColor; color: var(--primary); }
        .prose-content ul:has(svg) { list-style: none; margin-left: 0; }
        .prose-content .not-prose svg { width: auto; height: auto; margin-right: 0; color: inherit; fill: none; }
        .prose-content iframe { width: 100%; min-height: 420px; border: 1px solid var(--hairline); border-radius: 12px; margin: 20px 0; display: block; }
        .prose-content iframe[src*=".pdf"] { min-height: 640px; }
        .prose-content figure { margin: 12px 0; display: inline-block; max-width: 100%; vertical-align: top; }
        .prose-content a { color: #A84F1A; text-decoration: underline; }
        .prose-content .not-prose a { color: inherit; text-decoration: none; }
        @media (min-width: 640px) {
            .prose-content figure { max-width: 48%; margin-right: 1.5%; }
        }
        @media (min-width: 1024px) {
            .prose-content figure { max-width: 31%; margin-right: 1.5%; }
        }
        #enquiry-form { scroll-margin-top: 6rem; }
    </style>
</head>
<body class="flex flex-col min-h-screen overflow-x-hidden">

<!-- Quiet Header -->
<header class="sticky top-0 z-40 border-b border-hairline" style="background-color: var(--header-bg);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 sm:h-20 flex items-center justify-between gap-4">
        <a href="<?= e(url('/')) ?>" class="flex items-center gap-3 min-w-0">
            <?php if (setting('logo_path')): ?>
                <img src="<?= e(upload_url(setting('logo_path'))) ?>" alt="<?= e(setting('site_short_name', 'SACNE')) ?> Logo" class="h-11 w-11 sm:h-14 sm:w-14 rounded-lg object-cover border border-hairline shrink-0">
            <?php else: ?>
                <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-lg bg-primary text-[#F6F4EF] flex items-center justify-center font-serif-heading text-lg shrink-0"><?= e(mb_substr(setting('site_short_name', 'S') ?: 'S', 0, 1)) ?></div>
            <?php endif; ?>
            <div class="min-w-0">
                <div class="font-serif-heading text-sm sm:text-base text-[#1F2421] leading-tight truncate xl:overflow-visible xl:whitespace-nowrap"><?= e(setting('site_name')) ?></div>
                <div class="text-xs text-[#6E7570] truncate"><?= e(setting('site_motto')) ?></div>
            </div>
        </a>

        <!-- Desktop Nav -->
        <?php
        $curRoute = current_route();
        $isRouteMatch = static function (string $menuUrl) use ($curRoute): bool {
            $path = trim((string)(parse_url($menuUrl, PHP_URL_PATH) ?? ''), '/');
            if ($path === '' && $curRoute === '') return true;
            if ($path === '') return false;
            return $curRoute === $path || str_starts_with($curRoute, $path . '/');
        };
        ?>
        <nav class="hidden xl:flex items-center gap-0.5 shrink-0" aria-label="Main navigation">
            <?php foreach ($headerMenus as $item):
                $hasKids = !empty($item['children']);
                $isActive = $isRouteMatch((string)$item['url']);
                if (!$isActive && $hasKids) {
                    foreach ($item['children'] as $ch) {
                        if ($isRouteMatch((string)$ch['url'])) {
                            $isActive = true;
                            break;
                        }
                    }
                }
            ?>
                <div class="relative group">
                    <a href="<?= e(url($item['url'])) ?>"
                       class="px-2.5 py-2 rounded-lg text-sm font-medium inline-flex items-center gap-1 whitespace-nowrap transition-colors duration-150 <?= $isActive ? 'bg-[#EFECE4] text-[#1F2421]' : 'text-[#4A524C] hover:text-[#1F2421] hover:bg-[#EFECE4]' ?>">
                        <?= e($item['title']) ?>
                        <?php if ($hasKids): ?>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 opacity-60 shrink-0"></i>
                        <?php endif; ?>
                    </a>
                    <?php if ($hasKids): ?>
                        <div class="absolute left-0 top-full pt-1.5 w-56 opacity-0 invisible group-hover:opacity-100 group-hover:visible group-focus-within:opacity-100 group-focus-within:visible transition-opacity duration-150 z-50">
                            <div class="bg-white rounded-xl shadow-lg border border-hairline py-1.5">
                                <?php foreach ($item['children'] as $child): ?>
                                    <a href="<?= e(url($child['url'])) ?>" class="block px-4 py-2 text-sm text-[#4A524C] hover:bg-[#F6F4EF] hover:text-[#1F2421] transition-colors duration-150">
                                        <?= e($child['title']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </nav>

        <?php
        $headerCtaText = trim((string)setting('header_cta_text', 'Contact Us'));
        $headerCtaUrl  = trim((string)setting('header_cta_url', 'contact-us')) ?: 'contact-us';
        if ($headerCtaText !== ''):
        ?>
        <div class="hidden xl:flex items-center shrink-0">
            <a href="<?= e(url($headerCtaUrl)) ?>" class="px-4 py-2 rounded-lg bg-[#D97736] text-white text-sm font-medium whitespace-nowrap hover:opacity-95 transition-opacity duration-150">
                <?= e($headerCtaText) ?>
            </a>
        </div>
        <?php endif; ?>

        <!-- Mobile Menu Button -->
        <button id="mobileMenuBtn" type="button" class="xl:hidden p-2 rounded-lg border border-hairline text-[#1F2421] hover:bg-[#EFECE4] transition-colors duration-150 shrink-0" aria-label="Toggle menu" aria-expanded="false">
            <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Mobile Drawer -->
    <div id="mobileMenu" class="hidden xl:hidden border-t border-hairline bg-white px-4 sm:px-6 py-4 space-y-1 max-h-[75vh] overflow-y-auto">
        <?php foreach ($headerMenus as $item): ?>
            <a href="<?= e(url($item['url'])) ?>" class="block px-3 py-2 rounded-lg text-sm font-medium text-[#1F2421] hover:bg-[#F6F4EF]"><?= e($item['title']) ?></a>
            <?php if (!empty($item['children'])): ?>
                <div class="pl-4 space-y-1 border-l border-hairline ml-3">
                    <?php foreach ($item['children'] as $child): ?>
                        <a href="<?= e(url($child['url'])) ?>" class="block px-3 py-1.5 text-sm text-[#4A524C] hover:text-[#1F2421]"><?= e($child['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if (!empty($headerCtaText)): ?>
        <div class="pt-3 mt-2 border-t border-hairline">
            <a href="<?= e(url($headerCtaUrl)) ?>" class="block w-full text-center px-4 py-2.5 rounded-lg bg-[#D97736] text-white text-sm font-medium hover:opacity-95 transition-opacity duration-150">
                <?= e($headerCtaText) ?>
            </a>
        </div>
        <?php endif; ?>
    </div>
</header>

<?php if ($publicFlash): ?>
    <div id="publicFlashBanner" class="max-w-7xl mx-auto px-6 mt-4 w-full">
        <div role="status" class="px-4 py-3 rounded-xl border text-sm font-medium <?= $publicFlash['type'] === 'error' ? 'bg-red-50 border-red-200 text-red-800' : 'bg-emerald-50 border-emerald-200 text-emerald-900' ?>">
            <?= e($publicFlash['message']) ?>
        </div>
    </div>
<?php endif; ?>

<main class="flex-1">
    <?= $content ?>
</main>

<!-- Footer -->
<?php
$footerMapUrl = trim((string)setting('map_embed_url'));
$footerMapLink = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode((string)setting('site_address', 'Sri Aurobindo Centre of New Education, Jodhpur, Rajasthan'));
?>
<footer class="text-[#D8DDD9] border-t border-white/10" style="background-color: var(--footer-bg);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-12 grid grid-cols-1 sm:grid-cols-2 <?= $footerMapUrl !== '' ? 'lg:grid-cols-12' : 'lg:grid-cols-3' ?> gap-8 lg:gap-10">
        <div class="space-y-3 <?= $footerMapUrl !== '' ? 'lg:col-span-3' : '' ?>">
            <div class="text-xs text-[#F4B840] font-medium"><?= e(setting('site_motto')) ?></div>
            <h3 class="text-[#F6F4EF] text-lg font-serif-heading leading-snug"><?= e(setting('site_name')) ?></h3>
            <p class="text-sm text-[#B8C0BA] leading-relaxed"><?= e(setting('site_tagline')) ?></p>
            <p class="text-sm text-[#B8C0BA] leading-relaxed"><?= e(setting('site_address')) ?></p>
        </div>
        <div class="<?= $footerMapUrl !== '' ? 'lg:col-span-3' : '' ?>">
            <h4 class="text-[#F6F4EF] text-sm font-medium mb-4">Quick links</h4>
            <ul class="grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-2 gap-x-4 gap-y-2.5 text-sm text-[#B8C0BA]">
                <?php foreach ($footerMenus as $fm): ?>
                    <li><a href="<?= e(url($fm['url'])) ?>" class="hover:text-[#F6F4EF] transition-colors duration-150"><?= e($fm['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="space-y-3 <?= $footerMapUrl !== '' ? 'lg:col-span-3' : '' ?>">
            <h4 class="text-[#F6F4EF] text-sm font-medium mb-4">Campus hours &amp; contact</h4>
            <div class="space-y-2 text-sm text-[#B8C0BA] leading-relaxed">
                <div><span class="text-[#F6F4EF] font-medium">Hours:</span> <?= e(setting('school_timings')) ?></div>
                <div><span class="text-[#F6F4EF] font-medium">Phone:</span> <span class="whitespace-nowrap"><?= e(setting('site_phone')) ?></span></div>
                <div>
                    <span class="text-[#F6F4EF] font-medium">Mobile:</span>
                    <?php
                    $mobParts = array_filter(array_map('trim', explode(',', (string)setting('site_mobile'))));
                    echo implode(', ', array_map(fn($p) => '<span class="whitespace-nowrap">' . e($p) . '</span>', $mobParts));
                    ?>
                </div>
                <div><span class="text-[#F6F4EF] font-medium">Email:</span> <a href="mailto:<?= e(setting('site_email')) ?>" class="text-[#F4B840] hover:underline break-all"><?= e(setting('site_email')) ?></a></div>
                <?php
                $socialLinks = array_filter([
                    'Facebook'  => trim((string)setting('facebook_url')),
                    'YouTube'   => trim((string)setting('youtube_url')),
                    'Instagram' => trim((string)setting('instagram_url')),
                    'Twitter'   => trim((string)setting('twitter_url')),
                ]);
                if ($socialLinks):
                ?>
                    <div class="pt-2 flex flex-wrap gap-4">
                        <?php foreach ($socialLinks as $sLabel => $sUrl): ?>
                            <a href="<?= e($sUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-xs text-[#F4B840] hover:underline"><?= e($sLabel) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($footerMapUrl !== ''): ?>
        <div class="lg:col-span-3 space-y-3">
            <h4 class="text-[#F6F4EF] text-sm font-medium">Campus location</h4>
            <div class="relative rounded-xl overflow-hidden border border-white/15 h-40 bg-[#10203A]">
                <iframe src="<?= e($footerMapUrl) ?>" title="<?= e(setting('site_short_name', 'SACNE')) ?> Campus Location" class="relative z-10 w-full h-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
            <a href="<?= e($footerMapLink) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs text-[#F4B840] hover:underline">
                <?= e(setting('contact_map_link_text', 'Open in Google Maps') ?: 'Open in Google Maps') ?>
            </a>
        </div>
        <?php endif; ?>
    </div>
    <div class="border-t border-white/10 py-4 px-4 sm:px-6 text-xs text-[#9AA39C]">
        <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-2">
            <span>&copy; <?= date('Y') ?> <?= e(setting('site_name')) ?></span>
            <span>All rights reserved</span>
        </div>
    </div>
</footer>

<?php require dirname(__DIR__) . '/partials/school-assistant.php'; ?>

<script>
    (function () {
        const flashWrap = document.getElementById('publicFlashBanner');
        const target = document.getElementById('admissionForm') || document.querySelector('#enquiry-form form') || document.getElementById('enquiry-form');
        if (flashWrap && target) {
            const alert = flashWrap.firstElementChild;
            if (alert) {
                target.prepend(alert);
                flashWrap.remove();
            }
        }
    })();
    lucide.createIcons({ attrs: { 'stroke-width': 1.5 } });
    document.getElementById('mobileMenuBtn')?.addEventListener('click', function () {
        const menu = document.getElementById('mobileMenu');
        if (!menu) return;
        const isHidden = menu.classList.toggle('hidden');
        this.setAttribute('aria-expanded', String(!isHidden));
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const menu = document.getElementById('mobileMenu');
            const btn = document.getElementById('mobileMenuBtn');
            if (menu && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                btn?.setAttribute('aria-expanded', 'false');
            }
        }
    });
</script>
</body>
</html>
