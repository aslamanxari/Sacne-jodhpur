<?php
$ytChannelUrl = setting('youtube_url', 'https://www.youtube.com/@sacnejodhpur') ?: 'https://www.youtube.com/@sacnejodhpur';
$ytChannelAvatar = 'https://yt3.googleusercontent.com/ytc/AIdro_kGLdsFEa8BHlOdeTTom9hqAiIsmnbaVNEPgsdRE8SK8g=s176-c-k-c0x00ffffff-no-rj';
$ytFallbackLogo = setting('logo_path') ? upload_url(setting('logo_path')) : '';
$ytVideos = [
    ['id' => '79XPBPuM9NM', 'title' => 'AURO UTSAV PART-2 05 11 26'],
    ['id' => 'Xx7dqSAPhpA', 'title' => 'AURO UTSAV PART- 1 05 11 26'],
    ['id' => 'mUZ9VIkYNK4', 'title' => 'Classical Music'],
    ['id' => 'aOQSf_GGL8w', 'title' => 'Clay Activity 2026'],
    ['id' => 'rcGUvY4K5c4', 'title' => 'SAS Dental Check up'],
    ['id' => 'S17G1QVYD5I', 'title' => "'Music – The Quest' Project Presentation by Purity Group, Class 5"],
    ['id' => 'HOXUsP_M6sU', 'title' => 'MAPU UNIVERSITIES FAIR'],
    ['id' => 'mzfnhAoA3gQ', 'title' => 'SAS Self Defence'],
    ['id' => 'lZT88f1g6zc', 'title' => 'Grandparents Day Celebration'],
    ['id' => 'Q7WhDNZVL3U', 'title' => 'Safarnama - Nukkad Natak'],
    ['id' => 'aRi5HpX4kWA', 'title' => 'Clean Jodhpur Campaign'],
    ['id' => 'CW3RQlyowlM', 'title' => 'APNA BHARAT: A Spectacular Play by Our Students'],
    ['id' => 'sbJUYmS0Q54', 'title' => 'The school warmly welcomes back its students after the summer break'],
    ['id' => 'SJhU6Nb0-4Q', 'title' => 'Cuneiform Language demonstration by students'],
    ['id' => 'HEn_tLFss4A', 'title' => 'Flowers Speak to Us'],
];
?>
<div class="pt-8 border-t border-hairline space-y-6" id="sacne-yt-section">
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white rounded-xl border border-hairline p-4 sm:p-5">
        <div class="flex items-center gap-3 min-w-0">
            <img src="<?= e($ytChannelAvatar) ?>"
                 alt="<?= e(setting('site_short_name', 'SACNE')) ?> YouTube Channel"
                 referrerpolicy="no-referrer"
                 <?php if ($ytFallbackLogo): ?>onerror="this.onerror=null;this.src='<?= e($ytFallbackLogo) ?>';"<?php endif; ?>
                 class="w-11 h-11 rounded-full object-cover border border-hairline shrink-0">
            <div class="min-w-0">
                <div class="font-serif-heading text-base sm:text-lg text-[#162B4D] truncate"><?= e(setting('site_name', 'Sri Aurobindo Centre of New Education')) ?></div>
                <div class="text-xs text-[#6E7570]">Official School YouTube Channel</div>
            </div>
        </div>
        <a href="<?= e($ytChannelUrl . '?sub_confirmation=1') ?>" target="_blank" rel="noopener noreferrer"
           class="px-4 py-2 rounded-lg bg-[#162B4D] text-[#F6F4EF] text-xs font-medium hover:opacity-95 transition-opacity shrink-0">
            Visit YouTube Channel &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5" id="sacne-yt-grid">
        <?php foreach ($ytVideos as $idx => $v): ?>
            <div data-yt-id="<?= e($v['id']) ?>"
                 data-yt-title="<?= e($v['title']) ?>"
                 class="sacne-yt-item group rounded-xl border border-hairline bg-white overflow-hidden transition-colors hover:border-[#162B4D]/40 <?= $idx >= 3 ? 'hidden' : '' ?>">
                <button type="button" class="sacne-yt-trigger w-full text-left block focus:outline-none">
                    <div class="sacne-yt-stage relative aspect-video bg-[#1F2421] overflow-hidden">
                        <img src="https://i.ytimg.com/vi/<?= e($v['id']) ?>/hqdefault.jpg"
                             alt="<?= e($v['title']) ?>"
                             loading="lazy"
                             class="w-full h-full object-cover">
                        <span class="absolute inset-0 flex items-center justify-center bg-black/15 group-hover:bg-black/25 transition-colors">
                            <span class="w-11 h-11 rounded-full bg-[#162B4D]/85 text-[#F6F4EF] flex items-center justify-center shadow-sm">
                                <svg class="w-4 h-4 ml-0.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M8 5v14l11-7z"/>
                                </svg>
                            </span>
                        </span>
                    </div>
                    <div class="p-3.5">
                        <div class="text-sm font-medium text-[#1F2421] line-clamp-2 group-hover:text-[#162B4D]"><?= e($v['title']) ?></div>
                    </div>
                </button>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="text-center pt-2">
        <button type="button" id="sacne-yt-load-more"
                class="px-5 py-2.5 rounded-lg bg-[#162B4D] text-[#F6F4EF] text-sm font-medium hover:opacity-95 transition-opacity">
            Load More
        </button>
    </div>
</div>

<script>
(function () {
    const items = Array.from(document.querySelectorAll('.sacne-yt-item'));
    const loadMoreBtn = document.getElementById('sacne-yt-load-more');
    let visibleCount = 3;
    let activeCard = null;

    function restorePoster(card) {
        if (!card) return;
        const stage = card.querySelector('.sacne-yt-stage');
        const orig = card.getAttribute('data-poster-html');
        if (stage && orig !== null) {
            stage.innerHTML = orig;
        }
    }

    items.forEach(function (card) {
        const stage = card.querySelector('.sacne-yt-stage');
        const trigger = card.querySelector('.sacne-yt-trigger');
        if (!stage || !trigger) return;
        card.setAttribute('data-poster-html', stage.innerHTML);

        trigger.addEventListener('click', function () {
            if (activeCard === card) return;
            restorePoster(activeCard);
            const vid = card.getAttribute('data-yt-id');
            const title = card.getAttribute('data-yt-title') || '';
            if (!vid) return;
            stage.innerHTML = '<iframe src="https://www.youtube.com/embed/' + encodeURIComponent(vid) + '?autoplay=1" title="' + title.replace(/"/g, '&quot;') + '" class="w-full h-full border-0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
            activeCard = card;
        });
    });

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function () {
            visibleCount += 3;
            items.forEach(function (item, idx) {
                if (idx < visibleCount) item.classList.remove('hidden');
            });
            if (visibleCount >= items.length) {
                loadMoreBtn.classList.add('hidden');
            }
        });
    }
})();
</script>
