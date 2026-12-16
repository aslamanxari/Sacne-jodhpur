<?php
$headerMaxWidth = 'max-w-7xl';
$compactHeader = true;
require dirname(__DIR__) . '/partials/page-header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
    <?php if (has_renderable_content($page['content_html'] ?? '')): ?>
        <div class="max-w-4xl mb-8 gallery-intro">
            <?= $page['content_html'] ?>
        </div>
        <style>
            .gallery-intro h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin-top: 0.25rem; }
            .gallery-intro p { font-size: 1rem; line-height: 1.75; color: #4A524C; margin-top: 0.75rem; max-width: 44rem; }
        </style>
    <?php endif; ?>
    <div class="flex flex-wrap gap-2 mb-8">
        <button type="button" onclick="filterGallery('all')"
                class="gal-btn active px-4 py-2 rounded-lg text-sm font-medium bg-[#162B4D] text-[#F6F4EF] border border-transparent transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D97736] focus-visible:ring-offset-2">
            All
        </button>
        <?php foreach ($categories as $cat): ?>
            <button type="button" onclick="filterGallery('<?= e($cat['slug']) ?>')" data-cat="<?= e($cat['slug']) ?>"
                    class="gal-btn px-4 py-2 rounded-lg text-sm font-medium bg-white border border-hairline text-[#4A524C] hover:text-[#1F2421] hover:border-[#1F2421]/25 transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D97736] focus-visible:ring-offset-2">
                <?= e($cat['name']) ?>
            </button>
        <?php endforeach; ?>
        <button type="button" onclick="filterGallery('videos')" data-cat="videos"
                class="gal-btn px-4 py-2 rounded-lg text-sm font-medium bg-white border border-hairline text-[#4A524C] hover:text-[#1F2421] hover:border-[#1F2421]/25 transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D97736] focus-visible:ring-offset-2">
            Videos
        </button>
    </div>

    <?php if (!$items): ?>
        <div class="bg-white rounded-xl border border-hairline p-12 text-center text-[#6E7570]">
            Gallery photos can be uploaded from the Admin Panel &rarr; Activities Gallery.
        </div>
    <?php else: ?>
        <div id="gal-photo-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <?php foreach ($items as $it): ?>
                <button type="button"
                        class="gal-item group text-left flex flex-col bg-white rounded-xl border border-hairline hover:border-[#1F2421]/25 overflow-hidden cursor-pointer transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#D97736] focus-visible:ring-offset-2"
                        data-cat="<?= e($it['cat_slug']) ?>"
                        onclick="openLightbox('<?= e(upload_url($it['image_path'])) ?>', '<?= e($it['title'] ?: $it['cat_name']) ?>')">
                    <div class="aspect-[4/3] w-full overflow-hidden bg-[#EFECE4]">
                        <img src="<?= e(upload_url($it['image_path'])) ?>"
                             alt="<?= e($it['title'] ?: $it['cat_name']) ?>"
                             loading="lazy"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="px-4 py-3 border-t border-hairline w-full">
                        <div class="text-xs font-medium text-accent-ink truncate"><?= e($it['cat_name']) ?></div>
                        <?php if ($it['title']): ?>
                            <div class="text-sm font-medium text-[#1F2421] group-hover:text-[#A84F1A] truncate mt-0.5 transition-colors duration-150 ease-[cubic-bezier(0.22,1,0.36,1)]">
                                <?= e($it['title']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div id="gal-video-wrap" class="mt-12">
        <?php require dirname(__DIR__) . '/partials/youtube-playlist.php'; ?>
    </div>
</section>

<div id="lightbox" role="dialog" aria-modal="true" aria-labelledby="lbCap" class="hidden fixed inset-0 z-50 bg-black/85 flex items-center justify-center p-4" onclick="if(event.target===this) closeLightbox()">
    <div class="max-w-4xl w-full text-center relative">
        <button type="button" onclick="closeLightbox()" aria-label="Close"
                class="absolute -top-10 right-0 p-1.5 rounded-lg text-[#F6F4EF] hover:bg-white/10 transition-colors duration-150">
            <i data-lucide="x" stroke-width="1.5" class="w-5 h-5"></i>
        </button>
        <img id="lbImg" src="" alt="" class="max-h-[80vh] mx-auto rounded-xl object-contain">
        <div id="lbCap" class="text-[#F6F4EF] text-sm mt-3"></div>
    </div>
</div>

<script>
function filterGallery(slug) {
    const photoGrid = document.getElementById('gal-photo-grid');
    const videoWrap = document.getElementById('gal-video-wrap');
    const isVideos = slug === 'videos';

    if (photoGrid) {
        photoGrid.classList.toggle('hidden', isVideos);
    }
    if (!isVideos) {
        document.querySelectorAll('.gal-item').forEach(el => {
            el.style.display = (slug === 'all' || el.dataset.cat === slug) ? '' : 'none';
        });
    }
    if (videoWrap) {
        videoWrap.classList.toggle('hidden', slug !== 'all' && !isVideos);
        videoWrap.classList.toggle('mt-12', slug === 'all');
    }
    document.querySelectorAll('.gal-btn').forEach(btn => {
        const isTarget = (slug === 'all' && !btn.dataset.cat) || btn.dataset.cat === slug;
        btn.classList.toggle('bg-[#162B4D]', isTarget);
        btn.classList.toggle('text-[#F6F4EF]', isTarget);
        btn.classList.toggle('border-transparent', isTarget);
        btn.classList.toggle('bg-white', !isTarget);
        btn.classList.toggle('text-[#4A524C]', !isTarget);
        btn.classList.toggle('border-hairline', !isTarget);
        btn.classList.toggle('hover:text-[#1F2421]', !isTarget);
        btn.classList.toggle('hover:border-[#1F2421]/25', !isTarget);
    });
}
function openLightbox(src, cap) {
    document.getElementById('lbImg').src = src;
    document.getElementById('lbCap').textContent = cap;
    document.getElementById('lightbox').classList.remove('hidden');
}
function closeLightbox() {
    document.getElementById('lightbox').classList.add('hidden');
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeLightbox();
});
function applyGalleryHash() {
    const h = window.location.hash.replace('#', '');
    if (h && document.querySelector(`.gal-btn[data-cat="${CSS.escape(h)}"]`)) {
        filterGallery(h);
    } else if (!h) {
        filterGallery('all');
    }
}
applyGalleryHash();
window.addEventListener('hashchange', applyGalleryHash);
</script>
