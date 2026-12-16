<?php
$heroSection = null;
$overviewSection = null;
$principlesSection = null;
$personasSection = null;
$dimensionsSection = null;
$facilitiesSection = null;
$activitiesSection = null;
$noticesSection = null;
$gallerySection = null;
$contactFormSection = null;

foreach ($sections as $s) {
    match ($s['section_key']) {
        'hero_slider'  => $heroSection = $s,
        'overview'     => $overviewSection = $s,
        'principles'   => $principlesSection = $s,
        'personas'     => $personasSection = $s,
        'dimensions'   => $dimensionsSection = $s,
        'facilities'   => $facilitiesSection = $s,
        'activities'   => $activitiesSection = $s,
        'notices'      => $noticesSection = $s,
        'gallery'      => $gallerySection = $s,
        'contact_form' => $contactFormSection = $s,
        default        => null,
    };
}

$heroData = $heroSection ? (json_decode($heroSection['content_json'] ?: '{}', true) ?: []) : [];
$heroFirst = $heroData['slides'][0] ?? [];
$heroImg = !empty($heroFirst['image']) ? upload_url($heroFirst['image']) : '';

$galPhotos = array_map(fn($g) => upload_url($g['image_path']), $galleryPreview ?? []);
$photoAt = fn(int $i) => $galPhotos[$i] ?? $heroImg;
?>

<?php if ($heroSection): ?>
<!-- Slide 1: Digital Sanctuary Hero (Aurobindo Blue + Terracotta UI Kit) -->
<section class="relative bg-[#162B4D] text-[#F6F4EF] overflow-hidden border-b border-hairline min-h-[calc(100vh-4rem)] sm:min-h-[calc(100vh-5rem)] flex flex-col justify-between">
    <?php if ($heroImg): ?>
        <img src="<?= e($heroImg) ?>" alt="<?= e(setting('site_name', 'Sri Aurobindo Centre of New Education')) ?> Campus"
             class="absolute inset-0 w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-r from-[#162B4D] via-[#162B4D]/88 to-[#162B4D]/25"></div>
    <?php endif; ?>

    <!-- Subtle Sacred Lotus Watermark (Slide 1) -->
    <svg class="absolute right-8 top-1/2 -translate-y-1/2 w-[420px] h-[420px] text-[#F4B840] opacity-[0.07] pointer-events-none" viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="1">
        <circle cx="100" cy="100" r="88"/>
        <circle cx="100" cy="100" r="56"/>
        <path d="M100 12 C120 55, 120 145, 100 188 C80 145, 80 55, 100 12 Z"/>
        <path d="M12 100 C55 80, 145 80, 188 100 C145 120, 55 120, 12 100 Z"/>
        <path d="M38 38 C78 60, 140 122, 162 162 C122 140, 60 78, 38 38 Z"/>
        <path d="M162 38 C140 78, 78 140, 38 162 C60 122, 122 60, 162 38 Z"/>
    </svg>

    <div class="max-w-7xl w-full mx-auto px-6 py-12 lg:py-16 my-auto relative z-10">
        <div class="max-w-2xl space-y-6">
            <div class="text-sm sm:text-base font-medium text-[#F4B840]"><?= e(!empty($heroFirst['badge']) ? $heroFirst['badge'] : setting('site_motto')) ?></div>
            <h1 class="text-4xl sm:text-5xl lg:text-[54px] font-serif-heading leading-[1.12] text-[#F4B840]">
                <?= e($heroFirst['heading'] ?? $heroSection['title']) ?>
            </h1>
            <p class="text-base sm:text-lg text-[#E6ECE7] leading-relaxed max-w-xl">
                <?= e($heroFirst['subtext'] ?? 'Harmonizing Integral Education, CBSE Pedagogy, and Child-Centric Growth in Jodhpur.') ?>
            </p>
            <div class="w-24 h-px bg-[#D97736]"></div>
            <div class="flex flex-wrap items-center gap-4 pt-1">
                <a href="<?= e(url($heroFirst['cta_url'] ?? '/admission')) ?>"
                   class="px-7 py-3 rounded-full bg-[#D97736] text-white text-sm font-medium shadow-md hover:opacity-95 transition-opacity duration-150">
                    <?= e($heroFirst['cta_text'] ?? 'Apply Now') ?>
                </a>
                <?php
                $heroSecText = array_key_exists('secondary_cta_text', $heroFirst) ? trim((string)$heroFirst['secondary_cta_text']) : 'Explore Campus Map';
                $heroSecUrl  = array_key_exists('secondary_cta_url', $heroFirst) && trim((string)$heroFirst['secondary_cta_url']) !== '' ? trim((string)$heroFirst['secondary_cta_url']) : '#campus-map';
                if ($heroSecText !== ''):
                    $heroSecHref = str_starts_with($heroSecUrl, '#') ? $heroSecUrl : url($heroSecUrl);
                ?>
                    <a href="<?= e($heroSecHref) ?>"
                       class="px-6 py-3 rounded-full border border-[#F6F4EF]/40 text-[#F6F4EF] text-sm font-medium hover:bg-white/10 transition-colors duration-150">
                        <?= e($heroSecText) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($noticesSection && $notices): ?>
        <div class="relative z-10 border-t border-white/15 bg-[#10203A]/95">
            <div class="max-w-7xl mx-auto px-6 py-3 flex flex-wrap items-center justify-between gap-4 text-xs sm:text-sm">
                <a href="#notices" class="flex items-center gap-3 min-w-0 group">
                    <span class="w-2 h-2 rounded-full bg-[#F4B840] flex-shrink-0"></span>
                    <span class="text-[#F4B840] font-medium flex-shrink-0">Notice</span>
                    <span class="text-[#E6ECE7] group-hover:text-white truncate transition-colors duration-150"><?= e($notices[0]['title']) ?></span>
                </a>
                <a href="#notices" class="text-[#F6F4EF] hover:text-[#F4B840] font-medium flex-shrink-0 transition-colors duration-150">
                    View all notices &rarr;
                </a>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($overviewSection || $principlesSection):
    $ovData = $overviewSection ? (json_decode($overviewSection['content_json'] ?: '{}', true) ?: []) : [];
    $ovHighlights = $ovData['highlights'] ?? [];
    $prData = $principlesSection ? (json_decode($principlesSection['content_json'] ?: '{}', true) ?: []) : [];
    $prItems = $prData['items'] ?? [];
?>
<!-- Overview & Principles (Admin-controlled) -->
<section class="py-16 lg:py-20 bg-[#F6F4EF] relative overflow-hidden">
    <div class="max-w-7xl mx-auto px-6 relative z-10">
        <div class="max-w-3xl mb-12 space-y-2">
            <h2 class="text-3xl sm:text-4xl font-serif-heading text-[#1F2421]"><?= e($overviewSection['title'] ?? 'School Overview') ?></h2>
            <p class="text-sm sm:text-base text-[#555D57] leading-relaxed"><?= e($ovData['description'] ?? 'Guided by Sri Aurobindo Society, Puducherry — nurturing young minds in Jodhpur since 2006.') ?></p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <!-- Left Highlights (from Overview section in Admin) -->
            <div class="lg:col-span-4 space-y-4">
                <h3 class="text-2xl font-serif-heading text-[#1F2421]"><?= e(!empty($ovData['facts_title']) ? $ovData['facts_title'] : 'At a glance') ?></h3>
                <?php if ($ovHighlights): ?>
                    <div class="bg-white rounded-xl border border-hairline divide-y divide-[#1F2421]/10">
                        <?php foreach ($ovHighlights as $hl): ?>
                            <div class="px-5 py-4 flex items-baseline justify-between gap-4">
                                <span class="text-xs font-medium text-[#6E7570]"><?= e($hl['label'] ?? '') ?></span>
                                <span class="text-base font-serif-heading text-[#1F2421] text-right"><?= e($hl['value'] ?? '') ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="pt-2">
                    <a href="<?= e(url($ovData['cta_url'] ?? '/school-overview')) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#2F4536] hover:text-[#D97736] transition-colors">
                        <span><?= e($ovData['cta_text'] ?? 'Read school overview') ?></span>
                        <i data-lucide="arrow-right" stroke-width="1.5" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>

            <!-- Right 3 Principle -> Strategy Cards (Slide 2) -->
            <?php if ($principlesSection && $prItems): ?>
            <div class="lg:col-span-8 space-y-4">
                <h3 class="text-2xl font-serif-heading text-[#1F2421]"><?= e($principlesSection['title'] ?? 'Principles of Teaching') ?></h3>
                <?php foreach ($prItems as $idx => $item): ?>
                    <div class="bg-white rounded-xl border border-hairline p-5 sm:p-6 grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                        <div class="md:col-span-5">
                            <h4 class="text-lg font-serif-heading text-[#1F2421]"><?= e($item['title'] ?? '') ?></h4>
                        </div>
                        <div class="hidden md:flex md:col-span-1 justify-center text-[#6E7570]">
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </div>
                        <div class="md:col-span-6 text-sm text-[#4A524C] leading-relaxed">
                            <?= e($item['text'] ?? '') ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Slide 3: Four Distinct Ecosystem Personas (Admin-controlled) -->
<?php if ($personasSection):
    $perData = json_decode($personasSection['content_json'] ?: '{}', true) ?: [];
    $perItems = $perData['items'] ?? [];
    $perIcons = ['sprout', 'users', 'lamp', 'shield-check'];
    if ($perItems):
?>
<section class="py-16 lg:py-20 bg-[#162B4D] text-[#F6F4EF] border-y border-hairline">
    <div class="max-w-7xl mx-auto px-6">
        <div class="max-w-2xl mb-12 space-y-2">
            <h2 class="text-3xl sm:text-4xl font-serif-heading text-[#F6F4EF]"><?= e($personasSection['title'] ?? 'Built for Every Part of Our School Community') ?></h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 border-t border-white/15">
            <?php foreach ($perItems as $pi => $per):
                $pIcon = $perIcons[$pi % count($perIcons)];
                $borderCls = ($pi % 2 === 0) ? ' md:border-r' : '';
            ?>
                <a href="<?= e(url($per['url'] ?? '/')) ?>" class="p-6 sm:p-8 flex items-start gap-5 border-b<?= $borderCls ?> border-white/15 hover:bg-white/[0.04] transition-colors">
                    <div class="w-12 h-12 rounded-xl border border-[#F4B840]/40 text-[#F4B840] flex items-center justify-center flex-shrink-0">
                        <i data-lucide="<?= e($pIcon) ?>" class="w-6 h-6"></i>
                    </div>
                    <div class="space-y-1.5">
                        <h3 class="text-xl font-serif-heading text-[#F6F4EF]">
                            <?= e($per['title'] ?? '') ?>
                            <?php if (!empty($per['badge'])): ?>
                                <span class="text-sm text-[#F4B840] font-normal">(<?= e($per['badge']) ?>)</span>
                            <?php endif; ?>
                        </h3>
                        <?php if (!empty($per['goal'])): ?>
                            <p class="text-xs text-[#E6ECE7]"><strong class="text-[#F4B840]">Goal:</strong> <?= e($per['goal']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($per['portal'])): ?>
                            <p class="text-sm text-[#D4DDD6] leading-relaxed"><strong class="text-[#F6F4EF]">Portal:</strong> <?= e($per['portal']) ?></p>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<!-- Slide 4: Interactive 5-Dimensions Horizontal Accordion (Admin-controlled) -->
<?php if ($dimensionsSection):
    $dimData = json_decode($dimensionsSection['content_json'] ?: '{}', true) ?: [];
    $dimItems = $dimData['items'] ?? [];
    if ($dimItems):
?>
<section class="py-16 lg:py-20 bg-[#F6F4EF]">
    <div class="max-w-7xl mx-auto px-6">
        <div class="max-w-2xl mb-10 space-y-2">
            <h2 class="text-3xl sm:text-4xl font-serif-heading text-[#1F2421]"><?= e($dimensionsSection['title'] ?? 'Five Dimensions of Growth') ?></h2>
        </div>

        <!-- Desktop Horizontal Accordion -->
        <div class="hidden lg:flex gap-2 h-[360px] bg-white p-2 rounded-2xl border border-hairline">
            <?php foreach ($dimItems as $i => $dim):
                $title = $dim['title'] ?? '';
                $sub   = $dim['subtitle'] ?? '';
                $desc  = $dim['text'] ?? '';
                $rawImgs = !empty($dim['images']) && is_array($dim['images'])
                    ? $dim['images']
                    : (!empty($dim['image']) ? [$dim['image']] : []);
                $imgs  = array_values(array_filter(array_map(fn($p) => $p ? upload_url($p) : '', $rawImgs)));
                $isActive = ($i === 1) || (count($dimItems) === 1 && $i === 0);
            ?>
                <div onclick="activateDimSlide(<?= $i ?>)" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();activateDimSlide(<?= $i ?>);}" role="button" tabindex="0" data-slide-dim="<?= $i ?>"
                     class="dim-slide cursor-pointer rounded-lg overflow-hidden flex transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] <?= $isActive ? 'flex-[5] bg-[#FAF8F3] border border-hairline' : 'w-14 flex-none bg-[#4A6B53] text-[#F6F4EF] hover:bg-[#3d5a45]' ?>">
                    <!-- Vertical Spine (when collapsed) -->
                    <div class="dim-spine w-14 flex-none flex items-center justify-center <?= $isActive ? 'hidden' : 'flex' ?>">
                        <span class="-rotate-90 whitespace-nowrap font-serif-heading text-sm tracking-wide"><?= e(explode(' ', $title)[0]) ?></span>
                    </div>
                    <!-- Expanded Content -->
                    <div class="dim-body flex-1 grid grid-cols-12 <?= $isActive ? '' : 'hidden' ?>">
                        <div class="col-span-7 h-full bg-[#EFECE4] relative group/img overflow-hidden" data-dim-gallery>
                            <?php foreach ($imgs as $ii => $imgUrl): ?>
                                <img src="<?= e($imgUrl) ?>" alt="<?= e($title) ?>"
                                     class="dim-photo w-full h-full object-cover <?= $ii === 0 ? '' : 'hidden' ?>">
                            <?php endforeach; ?>
                            <?php if (count($imgs) > 1): ?>
                                <button type="button" onclick="event.stopPropagation(); stepDimPhoto(this, -1);" aria-label="Previous photo"
                                        class="absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/70 text-white flex items-center justify-center opacity-0 group-hover/img:opacity-100 focus:opacity-100 transition-opacity">
                                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                </button>
                                <button type="button" onclick="event.stopPropagation(); stepDimPhoto(this, 1);" aria-label="Next photo"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-black/70 text-white flex items-center justify-center opacity-0 group-hover/img:opacity-100 focus:opacity-100 transition-opacity">
                                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </button>
                                <div class="dim-counter absolute bottom-2.5 right-2.5 px-2 py-0.5 rounded-full bg-black/55 text-white text-[11px] font-mono tabular-nums">
                                    1 / <?= count($imgs) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-span-5 p-8 flex flex-col justify-center space-y-3 bg-[#FAF8F3]">
                            <h3 class="font-serif-heading text-2xl text-[#1F2421]"><?= e($title) ?></h3>
                            <div class="text-sm font-medium text-[#1F2421]"><?= e($sub) ?></div>
                            <p class="text-sm text-[#4A524C] leading-relaxed"><?= e($desc) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Mobile Stack -->
        <div class="lg:hidden space-y-4">
            <?php foreach ($dimItems as $i => $dim):
                $title = $dim['title'] ?? '';
                $sub   = $dim['subtitle'] ?? '';
                $desc  = $dim['text'] ?? '';
                $rawImgs = !empty($dim['images']) && is_array($dim['images'])
                    ? $dim['images']
                    : (!empty($dim['image']) ? [$dim['image']] : []);
                $imgs  = array_values(array_filter(array_map(fn($p) => $p ? upload_url($p) : '', $rawImgs)));
            ?>
                <div class="bg-white rounded-xl border border-hairline overflow-hidden">
                    <?php if ($imgs): ?>
                        <div class="relative aspect-[16/10] bg-[#EFECE4] overflow-hidden" data-dim-gallery>
                            <?php foreach ($imgs as $ii => $imgUrl): ?>
                                <img src="<?= e($imgUrl) ?>" alt="<?= e($title) ?>"
                                     class="dim-photo w-full h-full object-cover <?= $ii === 0 ? '' : 'hidden' ?>">
                            <?php endforeach; ?>
                            <?php if (count($imgs) > 1): ?>
                                <button type="button" onclick="stepDimPhoto(this, -1)" aria-label="Previous photo"
                                        class="absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 text-white flex items-center justify-center">
                                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                                </button>
                                <button type="button" onclick="stepDimPhoto(this, 1)" aria-label="Next photo"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 text-white flex items-center justify-center">
                                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </button>
                                <div class="dim-counter absolute bottom-2.5 right-2.5 px-2 py-0.5 rounded-full bg-black/55 text-white text-[11px] font-mono tabular-nums">
                                    1 / <?= count($imgs) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div class="p-5 space-y-1.5">
                        <h3 class="font-serif-heading text-xl text-[#1F2421]"><?= e($title) ?></h3>
                        <div class="text-sm font-medium text-[#1F2421]"><?= e($sub) ?></div>
                        <p class="text-sm text-[#4A524C] leading-relaxed"><?= e($desc) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<?php if (!empty($campusPins)): ?>
<!-- Slide 9: Interactive Isometric Campus Map ("Campus Life") -->
<?php
$facData = $facilitiesSection ? (json_decode($facilitiesSection['content_json'] ?: '{}', true) ?: []) : [];
$facItems = $facData['items'] ?? [];
$facMapHeading = array_key_exists('map_heading', $facData) && trim((string)$facData['map_heading']) !== '' ? trim((string)$facData['map_heading']) : 'Campus Life';
$facMapSubtext = array_key_exists('map_subtext', $facData) ? trim((string)$facData['map_subtext']) : 'Hover over any building pin to preview its photo or video, or click to explore.';
$facCtaText = array_key_exists('cta_text', $facData) ? trim((string)$facData['cta_text']) : 'All facilities';
$facCtaUrl  = array_key_exists('cta_url', $facData) && trim((string)$facData['cta_url']) !== '' ? trim((string)$facData['cta_url']) : '/facilities';
?>
<section id="campus-map" class="scroll-mt-16 py-16 lg:py-20 bg-white border-y border-hairline">
    <div class="max-w-7xl mx-auto px-6">
        <div class="flex flex-wrap justify-between items-end mb-8 gap-4">
            <div class="space-y-2">
                <h2 class="text-3xl sm:text-4xl font-serif-heading text-[#1F2421]"><?= e($facMapHeading) ?></h2>
                <?php if ($facMapSubtext !== ''): ?>
                    <p class="text-sm text-[#4A524C]"><?= e($facMapSubtext) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($facCtaText !== ''): ?>
                <a href="<?= e(url($facCtaUrl)) ?>" class="group inline-flex items-center gap-1.5 text-sm font-medium text-[#2F4536] hover:text-[#A84F1A] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D97736] focus-visible:ring-offset-2 rounded-md">
                    <span><?= e($facCtaText) ?></span>
                    <i data-lucide="arrow-right" stroke-width="1.5" class="w-4 h-4"></i>
                </a>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <!-- Left 7 Cols: Compact Campus Map -->
            <div class="lg:col-span-7 bg-[#FAF8F3] rounded-2xl border border-hairline p-2 sm:p-3">
                <div class="relative rounded-xl overflow-visible">
                    <?php $campusMapImg = setting('campus_map_image', 'campus-map/campus-map-isometric.jpg') ?: 'campus-map/campus-map-isometric.jpg'; ?>
                    <img src="<?= e(upload_url($campusMapImg)) ?>" alt="<?= e(setting('site_short_name', 'SACNE')) ?> Interactive Campus Map"
                         class="w-full h-auto block rounded-xl select-none">

                    <?php foreach ($campusPins as $pin):
                        $pinImg = $pin['photo_path'] ? upload_url($pin['photo_path']) : '';
                        $pinVid = $pin['video_path'] ? upload_url($pin['video_path']) : '';
                        $hasVideo = $pinVid !== '';
                        $pinPayload = json_encode([
                            'title' => $pin['title'],
                            'zone'  => $pin['zone_label'],
                            'desc'  => $pin['description'],
                            'photo' => $pinImg,
                            'video' => $pinVid,
                        ], JSON_HEX_APOS | JSON_HEX_QUOT);
                    ?>
                        <div class="group absolute -translate-x-1/2 -translate-y-1/2 z-20 hover:z-40"
                             style="left: <?= e((string)$pin['x_percent']) ?>%; top: <?= e((string)$pin['y_percent']) ?>%;"
                             data-campus-pin='<?= $pinPayload ?>'>

                            <button type="button"
                                    onclick="openCampusModal(JSON.parse(this.closest('[data-campus-pin]').dataset.campusPin))"
                                    class="relative flex flex-col items-center focus:outline-none">
                                <!-- Teardrop Pin Marker (Slide 9) -->
                                <span class="w-8 h-8 rounded-full rounded-br-none rotate-45 <?= $hasVideo ? 'bg-[#D97736]' : 'bg-[#4A6B53]' ?> text-[#F6F4EF] border-2 border-white shadow-md flex items-center justify-center">
                                    <span class="-rotate-45 flex items-center justify-center">
                                        <i data-lucide="<?= $hasVideo ? 'play' : 'building-2' ?>" class="w-3.5 h-3.5"></i>
                                    </span>
                                </span>
                            </button>

                            <!-- Hover Preview Speech-Bubble Card (Slide 9) -->
                            <button type="button"
                                    onclick="openCampusModal(JSON.parse(this.closest('[data-campus-pin]').dataset.campusPin))"
                                    class="pointer-events-none opacity-0 invisible group-hover:opacity-100 group-hover:visible group-hover:pointer-events-auto group-focus-within:opacity-100 group-focus-within:visible group-focus-within:pointer-events-auto transition-opacity duration-150 absolute bottom-full left-1/2 -translate-x-1/2 mb-3 w-56 bg-white rounded-xl shadow-2xl border border-hairline text-left cursor-pointer focus:outline-none">
                                <div class="overflow-hidden rounded-xl">
                                    <?php if ($pinImg): ?>
                                        <div class="relative h-28 bg-[#1F2421] m-2 rounded-lg overflow-hidden">
                                            <img src="<?= e($pinImg) ?>" alt="<?= e($pin['title']) ?>" class="w-full h-full object-cover">
                                            <?php if ($hasVideo): ?>
                                                <div class="absolute inset-0 bg-black/25 flex items-center justify-center">
                                                    <span class="w-9 h-9 rounded-full bg-[#D97736] text-white border-2 border-white flex items-center justify-center shadow">
                                                        <i data-lucide="play" class="w-4 h-4"></i>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="px-3 pb-3 pt-0.5 space-y-0.5">
                                        <div class="inline-flex items-center gap-1.5 text-xs font-medium <?= $hasVideo ? 'text-[#D97736]' : 'text-[#4A6B53]' ?>">
                                            <i data-lucide="<?= $hasVideo ? 'play-circle' : 'image' ?>" class="w-3.5 h-3.5"></i>
                                            <span><?= $hasVideo ? 'Play Video' : 'View Photo' ?></span>
                                        </div>
                                        <div class="font-serif-heading text-sm text-[#1F2421] leading-snug"><?= e($pin['title']) ?></div>
                                    </div>
                                </div>
                                <!-- Downward Pointer Triangle -->
                                <div class="w-3 h-3 bg-white border-r border-b border-hairline rotate-45 absolute -bottom-1.5 left-1/2 -translate-x-1/2"></div>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Right 5 Cols: Facilities (from Admin Infrastructure & Facilities section) -->
            <?php
            $facData = $facilitiesSection ? (json_decode($facilitiesSection['content_json'] ?: '{}', true) ?: []) : [];
            $facItems = $facData['items'] ?? [];
            ?>
            <div class="lg:col-span-5 space-y-5">
                <?php if ($facilitiesSection): ?>
                    <h3 class="text-2xl font-serif-heading text-[#1F2421]"><?= e($facilitiesSection['title'] ?? 'Infrastructure & Facilities') ?></h3>
                <?php endif; ?>
                <?php if ($facItems): ?>
                    <div class="divide-y divide-[#1F2421]/10">
                        <?php foreach ($facItems as $fi): ?>
                            <div class="py-4 first:pt-0 last:pb-0">
                                <h4 class="font-serif-heading text-lg text-[#1F2421]"><?= e($fi['title'] ?? '') ?></h4>
                                <p class="text-sm text-[#4A524C] mt-1 leading-relaxed"><?= e($fi['text'] ?? '') ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($noticesSection && $notices): ?>
<section id="notices" class="scroll-mt-16 py-16 bg-[#F6F4EF]">
    <div class="max-w-7xl mx-auto px-6">
        <div class="mb-8 space-y-2">
            <h2 class="text-3xl font-serif-heading text-[#1F2421]"><?= e($noticesSection['title'] ?? 'Notices & Announcements') ?></h2>
        </div>
        <div class="bg-white rounded-xl border border-hairline divide-y divide-[#1F2421]/10">
            <?php foreach ($notices as $n): ?>
                <div class="p-5 flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="text-xs text-[#6E7570] flex items-center gap-2">
                            <span><?= e(date('d M Y', strtotime($n['publish_date']))) ?></span>
                            <span>&bull;</span>
                            <span class="capitalize text-accent-ink font-medium"><?= e($n['category']) ?></span>
                        </div>
                        <h3 class="font-serif-heading text-lg text-[#1F2421]"><?= e($n['title']) ?></h3>
                        <?php if ($n['description']): ?>
                            <p class="text-sm text-[#4A524C]"><?= e($n['description']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if ($n['attachment_path']):
                        $attExt = strtolower(pathinfo((string)$n['attachment_path'], PATHINFO_EXTENSION));
                        $attLabel = match (true) {
                            $attExt === 'pdf' => 'View PDF',
                            in_array($attExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) => 'View Image',
                            default => 'View Attachment',
                        };
                    ?>
                        <a href="<?= e(upload_url($n['attachment_path'])) ?>" target="_blank" rel="noopener noreferrer"
                           class="px-4 py-2 rounded-lg border border-hairline bg-[#FAF8F3] text-[#1F2421] hover:border-[#1F2421]/30 hover:bg-[#EFECE4] text-xs font-medium shrink-0 transition-colors">
                            <?= e($attLabel) ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($activitiesSection):
    $actData = json_decode($activitiesSection['content_json'] ?: '{}', true) ?: [];
    $actItems = $actData['items'] ?? [];
    $actCtaText = array_key_exists('cta_text', $actData) ? trim((string)$actData['cta_text']) : 'Explore activities';
    $actCtaUrl  = array_key_exists('cta_url', $actData) && trim((string)$actData['cta_url']) !== '' ? trim((string)$actData['cta_url']) : '/activities';
    if ($actItems):
?>
<section class="py-16 bg-[#F6F4EF] border-t border-hairline">
    <div class="max-w-7xl mx-auto px-6">
        <div class="flex flex-wrap justify-between items-end mb-8 gap-4">
            <div class="space-y-2">
                <h2 class="text-3xl font-serif-heading text-[#1F2421]"><?= e($activitiesSection['title'] ?? 'Activities & Campus Life') ?></h2>
            </div>
            <?php if ($actCtaText !== ''): ?>
                <a href="<?= e(url($actCtaUrl)) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#4A524C] hover:text-[#1F2421] transition-colors">
                    <span><?= e($actCtaText) ?></span>
                    <i data-lucide="arrow-right" stroke-width="1.5" class="w-4 h-4"></i>
                </a>
            <?php endif; ?>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <?php foreach ($actItems as $act): ?>
                <a href="<?= e(url($act['url'] ?? '/activities')) ?>"
                   class="group bg-white rounded-xl border border-hairline hover:border-[#1F2421]/25 p-5 flex flex-col justify-between transition-colors duration-150">
                    <div>
                        <h3 class="font-serif-heading text-lg text-[#1F2421] group-hover:text-[#A84F1A] transition-colors duration-150"><?= e($act['title'] ?? '') ?></h3>
                        <p class="text-sm text-[#4A524C] mt-2 leading-relaxed"><?= e($act['text'] ?? '') ?></p>
                    </div>
                    <span class="text-xs font-medium text-accent-ink mt-4 inline-block">View more &rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<?php
$galSecActive = $gallerySection !== null || !isset($gallerySection);
$galData = $gallerySection ? (json_decode($gallerySection['content_json'] ?: '{}', true) ?: []) : [];
$galCtaText = array_key_exists('cta_text', $galData) ? trim((string)$galData['cta_text']) : 'View full gallery';
$galCtaUrl  = array_key_exists('cta_url', $galData) && trim((string)$galData['cta_url']) !== '' ? trim((string)$galData['cta_url']) : '/activities-gallery';
if ($gallerySection && !empty($galleryPreview)):
?>
<section class="py-16 bg-white border-t border-hairline">
    <div class="max-w-7xl mx-auto px-6">
        <div class="flex flex-wrap justify-between items-end mb-8 gap-4">
            <div class="space-y-2">
                <h2 class="text-3xl font-serif-heading text-[#1F2421]"><?= e($gallerySection['title'] ?? 'Photo Gallery') ?></h2>
            </div>
            <?php if ($galCtaText !== ''): ?>
                <a href="<?= e(url($galCtaUrl)) ?>"
                   class="group inline-flex items-center gap-2 text-sm font-medium text-[#4A524C] hover:text-[#1F2421] transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D97736] focus-visible:ring-offset-2 rounded-md">
                    <span><?= e($galCtaText) ?></span>
                    <i data-lucide="arrow-right" stroke-width="1.5" class="w-4 h-4 text-[#6E7570] group-hover:text-[#A84F1A] transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]"></i>
                </a>
            <?php endif; ?>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <?php foreach ($galleryPreview as $gp): ?>
                <a href="<?= e(url($galCtaUrl)) ?>"
                   class="group flex flex-col rounded-xl overflow-hidden bg-white border border-hairline hover:border-[#1F2421]/25 transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D97736] focus-visible:ring-offset-2">
                    <div class="aspect-[4/3] w-full overflow-hidden bg-[#EFECE4]">
                        <img src="<?= e(upload_url($gp['image_path'])) ?>"
                             alt="<?= e($gp['title'] ?: $gp['cat_name']) ?>"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="px-4 py-3 border-t border-hairline">
                        <div class="text-xs font-medium text-accent-ink truncate"><?= e($gp['cat_name']) ?></div>
                        <?php if (!empty($gp['title'])): ?>
                            <div class="text-sm font-medium text-[#1F2421] group-hover:text-[#A84F1A] truncate mt-0.5 transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]">
                                <?= e($gp['title']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Bottom Contact Form (Admin-controlled) -->
<?php if ($contactFormSection):
    $cfData = json_decode($contactFormSection['content_json'] ?: '{}', true) ?: [];
    $cfDesc = array_key_exists('description', $cfData) ? trim((string)$cfData['description']) : 'Questions about admissions, campus visits, or academics? Write to our office and we will respond during school hours.';
    $cfBtn  = array_key_exists('button_text', $cfData) && trim((string)$cfData['button_text']) !== '' ? trim((string)$cfData['button_text']) : 'Send message';
?>
<section class="py-16 lg:py-20 bg-[#F6F4EF] border-t border-hairline">
    <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
        <!-- Left 5 Cols: Context & School Contact Details -->
        <div class="lg:col-span-5 space-y-6">
            <div class="space-y-3">
                <h2 class="text-3xl sm:text-4xl font-serif-heading text-[#1F2421]"><?= e($contactFormSection['title'] ?? 'Send us a message') ?></h2>
                <?php if ($cfDesc !== ''): ?>
                    <p class="text-sm sm:text-base text-[#4A524C] leading-relaxed">
                        <?= e($cfDesc) ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="border-t border-hairline divide-y divide-[#1F2421]/10 text-sm">
                <?php if (setting('site_address')): ?>
                    <div class="py-3.5 flex items-start gap-3">
                        <i data-lucide="map-pin" class="w-4 h-4 text-[#6E7570] mt-0.5 shrink-0"></i>
                        <div>
                            <div class="text-xs font-medium text-[#6E7570]">Campus address</div>
                            <div class="text-[#1F2421] mt-0.5"><?= e(setting('site_address')) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (setting('site_phone') || setting('site_mobile')): ?>
                    <div class="py-3.5 flex items-start gap-3">
                        <i data-lucide="phone" class="w-4 h-4 text-[#6E7570] mt-0.5 shrink-0"></i>
                        <div>
                            <div class="text-xs font-medium text-[#6E7570]">Phone</div>
                            <div class="text-[#1F2421] mt-0.5 tabular-nums">
                                <?= e(setting('site_phone')) ?><?= (setting('site_phone') && setting('site_mobile')) ? ' · ' : '' ?><?= e(setting('site_mobile')) ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (setting('site_email')): ?>
                    <div class="py-3.5 flex items-start gap-3">
                        <i data-lucide="mail" class="w-4 h-4 text-[#6E7570] mt-0.5 shrink-0"></i>
                        <div>
                            <div class="text-xs font-medium text-[#6E7570]">Email</div>
                            <a href="mailto:<?= e(setting('site_email')) ?>" class="text-[#A84F1A] hover:underline mt-0.5 inline-block"><?= e(setting('site_email')) ?></a>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (setting('school_timings')): ?>
                    <div class="py-3.5 flex items-start gap-3">
                        <i data-lucide="clock" class="w-4 h-4 text-[#6E7570] mt-0.5 shrink-0"></i>
                        <div>
                            <div class="text-xs font-medium text-[#6E7570]">School hours</div>
                            <div class="text-[#1F2421] mt-0.5 tabular-nums"><?= e(setting('school_timings')) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right 7 Cols: Enquiry Form -->
        <form id="enquiry-form" method="POST" action="<?= e(url('submit-enquiry')) ?>" class="lg:col-span-7 min-w-0 bg-white rounded-xl border border-hairline p-5 sm:p-8 space-y-5">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="type" value="contact">
            <input type="hidden" name="return_slug" value="home">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="home-name" class="block text-xs font-medium text-[#4A524C] mb-1.5"><?= e(setting('home_label_name', 'Your name *') ?: 'Your name *') ?></label>
                    <input id="home-name" type="text" name="name" required
                           class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm text-[#1F2421] bg-[#FAF8F4] focus:outline-none focus:border-[#2B3F31] focus:ring-2 focus:ring-[#2B3F31]/10 transition-colors">
                </div>
                <div>
                    <label for="home-phone" class="block text-xs font-medium text-[#4A524C] mb-1.5"><?= e(setting('home_label_phone', 'Phone number *') ?: 'Phone number *') ?></label>
                    <input id="home-phone" type="tel" name="phone" required
                           class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm text-[#1F2421] bg-[#FAF8F4] focus:outline-none focus:border-[#2B3F31] focus:ring-2 focus:ring-[#2B3F31]/10 transition-colors">
                </div>
                <div>
                    <label for="home-email" class="block text-xs font-medium text-[#4A524C] mb-1.5"><?= e(setting('home_label_email', 'Email') ?: 'Email') ?></label>
                    <input id="home-email" type="email" name="email"
                           class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm text-[#1F2421] bg-[#FAF8F4] focus:outline-none focus:border-[#2B3F31] focus:ring-2 focus:ring-[#2B3F31]/10 transition-colors">
                </div>
                <div>
                    <label for="home-subject" class="block text-xs font-medium text-[#4A524C] mb-1.5"><?= e(setting('home_label_subject', 'Subject') ?: 'Subject') ?></label>
                    <input id="home-subject" type="text" name="subject"
                           class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm text-[#1F2421] bg-[#FAF8F4] focus:outline-none focus:border-[#2B3F31] focus:ring-2 focus:ring-[#2B3F31]/10 transition-colors">
                </div>
                <?= render_custom_form_fields('home_custom_fields', 'home', 'focus:outline-none focus:border-[#2B3F31] focus:ring-2 focus:ring-[#2B3F31]/10 transition-colors') ?>
            </div>
            <div>
                <label for="home-message" class="block text-xs font-medium text-[#4A524C] mb-1.5"><?= e(setting('home_label_message', 'Message *') ?: 'Message *') ?></label>
                <textarea id="home-message" name="message" required rows="4"
                          class="w-full px-3.5 py-2.5 border border-hairline rounded-lg text-sm text-[#1F2421] bg-[#FAF8F4] focus:outline-none focus:border-[#2B3F31] focus:ring-2 focus:ring-[#2B3F31]/10 transition-colors"></textarea>
            </div>
            <div class="pt-1">
                <button type="submit"
                        class="px-6 py-3 bg-[#D97736] text-white text-sm font-medium rounded-lg hover:opacity-95 transition-opacity focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D97736] focus-visible:ring-offset-2">
                    <?= e($cfBtn) ?>
                </button>
            </div>
        </form>
    </div>
</section>
<?php endif; ?>

<!-- Campus Media Modal -->
<div id="campusModal" role="dialog" aria-modal="true" aria-labelledby="cmTitle" class="hidden fixed inset-0 z-50 bg-black/75 flex items-center justify-center p-4" onclick="if(event.target===this) closeCampusModal()">
    <div class="bg-white rounded-2xl max-w-3xl w-full overflow-hidden shadow-2xl border border-hairline">
        <div class="px-6 py-4 bg-[#162B4D] text-[#F6F4EF] flex items-center justify-between">
            <div>
                <div id="cmZone" class="text-xs text-[#F4B840] font-medium"></div>
                <h3 id="cmTitle" class="text-lg font-serif-heading"></h3>
            </div>
            <button type="button" onclick="closeCampusModal()" class="p-1.5 rounded-lg hover:bg-white/10 text-[#F6F4EF]" aria-label="Close">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div id="cmMedia" class="bg-[#1F2421] max-h-[60vh] flex items-center justify-center"></div>
        <div class="p-6 bg-[#F6F4EF]">
            <p id="cmDesc" class="text-sm text-[#4A524C] leading-relaxed"></p>
        </div>
    </div>
</div>

<script>
function stepDimPhoto(el, delta, isAuto) {
    const box = el && el.matches && el.matches('[data-dim-gallery]') ? el : el?.closest?.('[data-dim-gallery]');
    if (!box) return;
    const photos = Array.from(box.querySelectorAll('.dim-photo'));
    if (photos.length <= 1) return;
    let cur = photos.findIndex(img => !img.classList.contains('hidden'));
    if (cur < 0) cur = 0;
    photos[cur].classList.add('hidden');
    const next = (cur + delta + photos.length) % photos.length;
    photos[next].classList.remove('hidden');
    const counter = box.querySelector('.dim-counter');
    if (counter) counter.textContent = (next + 1) + ' / ' + photos.length;
    if (!isAuto) restartDimAutoplay();
}
let dimAutoplayTimer = null;
let dimHoverPaused = false;
function tickDimAutoplay() {
    if (dimHoverPaused || document.hidden) return;
    document.querySelectorAll('[data-dim-gallery]').forEach(box => {
        if (box.offsetParent !== null) {
            stepDimPhoto(box, 1, true);
        }
    });
}
function restartDimAutoplay() {
    if (dimAutoplayTimer) clearInterval(dimAutoplayTimer);
    dimAutoplayTimer = setInterval(tickDimAutoplay, 3000);
}
document.querySelectorAll('[data-dim-gallery]').forEach(box => {
    box.addEventListener('mouseenter', () => { dimHoverPaused = true; });
    box.addEventListener('mouseleave', () => { dimHoverPaused = false; });
});
restartDimAutoplay();
function activateDimSlide(idx) {
    document.querySelectorAll('.dim-slide').forEach(el => {
        const active = Number(el.dataset.slideDim) === idx;
        el.className = 'dim-slide cursor-pointer rounded-lg overflow-hidden flex transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] ' +
            (active ? 'flex-[5] bg-[#FAF8F3] border border-hairline' : 'w-14 flex-none bg-[#4A6B53] text-[#F6F4EF] hover:bg-[#3d5a45]');
        el.querySelector('.dim-spine').classList.toggle('hidden', active);
        el.querySelector('.dim-spine').classList.toggle('flex', !active);
        el.querySelector('.dim-body').classList.toggle('hidden', !active);
    });
    restartDimAutoplay();
}
function getYouTubeId(url) {
    if (!url) return null;
    try {
        const u = new URL(url, window.location.origin);
        const host = u.hostname.replace(/^www\./, '');
        if (host === 'youtu.be') {
            return u.pathname.slice(1).split('/')[0] || null;
        }
        if (host === 'youtube.com' || host === 'm.youtube.com' || host === 'youtube-nocookie.com') {
            if (u.pathname === '/watch') return u.searchParams.get('v');
            const m = u.pathname.match(/^\/(embed|shorts|live)\/([^/?#]+)/);
            if (m) return m[2];
        }
    } catch (_) {}
    return null;
}
function openCampusModal(data) {
    document.getElementById('cmTitle').textContent = data.title || '';
    document.getElementById('cmZone').textContent = data.zone || '';
    document.getElementById('cmDesc').textContent = data.desc || '';
    const mediaBox = document.getElementById('cmMedia');
    mediaBox.innerHTML = '';
    if (data.video) {
        const ytId = getYouTubeId(data.video);
        if (ytId) {
            const iframe = document.createElement('iframe');
            iframe.src = 'https://www.youtube.com/embed/' + encodeURIComponent(ytId) + '?autoplay=1&rel=0';
            iframe.title = data.title || 'Campus Video';
            iframe.className = 'w-full aspect-video max-h-[60vh] bg-black';
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            iframe.allowFullscreen = true;
            mediaBox.appendChild(iframe);
        } else {
            const video = document.createElement('video');
            video.controls = true;
            video.autoplay = true;
            video.className = 'w-full max-h-[60vh] bg-black';
            const source = document.createElement('source');
            source.src = data.video;
            source.type = 'video/mp4';
            video.appendChild(source);
            mediaBox.appendChild(video);
        }
    } else if (data.photo) {
        const img = document.createElement('img');
        img.src = data.photo;
        img.alt = data.title || '';
        img.className = 'w-full max-h-[60vh] object-contain';
        mediaBox.appendChild(img);
    }
    document.getElementById('campusModal').classList.remove('hidden');
}
function closeCampusModal() {
    document.getElementById('cmMedia').innerHTML = '';
    document.getElementById('campusModal').classList.add('hidden');
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeCampusModal();
});
</script>
