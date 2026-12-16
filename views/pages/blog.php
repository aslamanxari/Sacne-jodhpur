<?php
$blogCatIcon = static function (string $category): string {
    $cat = strtolower($category);
    if (str_contains($cat, 'educat') || str_contains($cat, 'learn') || str_contains($cat, 'integral')) return 'book-open';
    if (str_contains($cat, 'campus') || str_contains($cat, 'life') || str_contains($cat, 'nature')) return 'trees';
    if (str_contains($cat, 'activit') || str_contains($cat, 'art') || str_contains($cat, 'sport')) return 'feather';
    if (str_contains($cat, 'parent') || str_contains($cat, 'communit') || str_contains($cat, 'family')) return 'users';
    if (str_contains($cat, 'notice') || str_contains($cat, 'event') || str_contains($cat, 'news')) return 'megaphone';
    return 'file-text';
};

$badgeText = trim((string)($badge ?? 'School journal'));
if ($badgeText === strtoupper($badgeText)) {
    $badgeText = ucfirst(strtolower($badgeText));
}
?>

<section class="bg-[#162B4D] text-[#F6F4EF] py-8 sm:py-12 px-4 sm:px-6 border-b border-hairline">
    <div class="max-w-7xl mx-auto">
        <div class="text-xs text-[#F4B840] font-medium mb-2"><?= e($badgeText) ?></div>
        <h1 class="text-3xl sm:text-4xl font-serif-heading leading-tight"><?= e($heading ?? 'Blog & Resources') ?></h1>
        <?php if (!empty($subHeading)): ?>
            <p class="mt-3 text-sm sm:text-base text-[#D8DDD9] max-w-2xl leading-relaxed"><?= e($subHeading) ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-12">
    <!-- Category Filter -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div class="flex flex-wrap gap-2" id="blogCategoryFilters">
            <?php foreach ($categories as $idx => $cat): ?>
                <button type="button"
                        data-cat="<?= e($cat) ?>"
                        class="blog-cat-btn px-4 py-2 rounded-lg text-sm font-medium border transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/25 <?= $idx === 0 ? 'bg-[#162B4D] text-white border-[#162B4D]' : 'bg-white text-[#4A524C] border-hairline hover:bg-[#EFECE4] hover:text-[#1F2421]' ?>">
                    <?= e($cat) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="flex items-center gap-3">
            <input type="text" id="blogSearchInput" placeholder="Search"
                   class="h-9 px-3 border border-hairline rounded-lg text-sm bg-white w-44 sm:w-52 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20">
            <div id="blogCountLabel" class="text-xs text-[#6E7570] tabular-nums whitespace-nowrap">
                <?= count($posts) ?> <?= count($posts) === 1 ? 'article' : 'articles' ?>
            </div>
        </div>
    </div>

    <?php if (empty($posts)): ?>
        <div class="bg-white rounded-xl border border-hairline p-12 text-center">
            <h2 class="text-2xl font-serif-heading text-[#1F2421]">No articles published yet</h2>
            <p class="mt-2 text-sm text-[#6E7570]">Articles and school updates will appear here once published.</p>
        </div>
    <?php else: ?>
        <div id="blogGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($posts as $idx => $post):
                $cat = $post['category'] ?: 'School updates';
                $icon = $blogCatIcon($cat);
                $hasImg = !empty(trim((string)($post['image_path'] ?? '')));
                $postUrl = url('blog/' . $post['slug']);
                $formattedDate = !empty($post['publish_date']) ? date('d M Y', strtotime($post['publish_date'])) : '';
                $author = trim((string)($post['author'] ?? ''));
            ?>
            <article class="blog-card bg-white rounded-xl border border-hairline overflow-hidden flex flex-col hover:border-[#1F2421]/25 transition-colors duration-150 group"
                     data-category="<?= e($cat) ?>"
                     data-search="<?= e(strtolower($post['title'] . ' ' . ($post['summary'] ?? '') . ' ' . $author . ' ' . $cat)) ?>">
                <div class="flex-1 flex flex-col">
                    <a href="<?= e($postUrl) ?>" class="block relative h-44 border-b border-hairline bg-[#EFECE4] overflow-hidden">
                        <?php if ($hasImg): ?>
                            <img src="<?= e(upload_url($post['image_path'])) ?>"
                                 alt="<?= e($post['title']) ?>"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                 class="w-full h-full object-cover">
                            <div style="display:none" class="w-full h-full bg-[#EFECE4] flex-col items-center justify-center p-6 text-center select-none">
                                <div class="w-11 h-11 rounded-lg border border-hairline bg-[#F6F4EF] flex items-center justify-center text-[#6E7570]">
                                    <i data-lucide="<?= e($icon) ?>" class="w-5 h-5"></i>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="w-full h-full bg-[#EFECE4] flex flex-col items-center justify-center p-6 text-center select-none">
                                <div class="w-11 h-11 rounded-lg border border-hairline bg-[#F6F4EF] flex items-center justify-center text-[#4A524C]">
                                    <i data-lucide="<?= e($icon) ?>" class="w-5 h-5"></i>
                                </div>
                            </div>
                        <?php endif; ?>
                    </a>

                    <div class="p-6">
                        <div class="flex items-center justify-between gap-2 text-xs mb-2">
                            <span class="blog-card-cat font-medium text-[#A84F1A]"><?= e($cat) ?></span>
                            <?php if ($formattedDate): ?>
                                <span class="text-[#6E7570] tabular-nums"><?= e($formattedDate) ?></span>
                            <?php endif; ?>
                        </div>
                        <h2 class="text-xl font-serif-heading text-[#1F2421] group-hover:text-[#A84F1A] transition-colors duration-150 leading-snug">
                            <a href="<?= e($postUrl) ?>"><?= e($post['title']) ?></a>
                        </h2>
                        <?php if (!empty($post['summary'])): ?>
                            <p class="mt-2.5 text-sm text-[#4A524C] leading-relaxed line-clamp-3">
                                <?= e($post['summary']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-hairline flex items-center justify-between gap-4 text-xs mt-auto">
                    <span class="text-[#6E7570] truncate min-w-0"><?= e($author ?: setting('site_short_name', 'SACNE')) ?></span>
                    <a href="<?= e($postUrl) ?>"
                       class="font-medium text-[#162B4D] group-hover:text-[#A84F1A] transition-colors duration-150 shrink-0">
                        Read article
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <div id="blogEmptyFiltered" class="hidden bg-white rounded-xl border border-hairline p-12 text-center">
            <h2 class="text-2xl font-serif-heading text-[#1F2421]">No articles in this category</h2>
            <p class="mt-2 text-sm text-[#6E7570]">Select All or another category to read published articles.</p>
        </div>
    <?php endif; ?>
</section>

<script>
(function () {
    const buttons = document.querySelectorAll('.blog-cat-btn');
    const cards = document.querySelectorAll('.blog-card');
    const searchInput = document.getElementById('blogSearchInput');
    const emptyBox = document.getElementById('blogEmptyFiltered');
    const countLabel = document.getElementById('blogCountLabel');
    if (!buttons.length || !cards.length) return;

    let currentCat = 'All';

    function applyFilter(selected, updateUrl) {
        let matchedBtn = null;
        buttons.forEach(function (b) {
            const active = (b.getAttribute('data-cat') || 'All') === selected;
            if (active) matchedBtn = b;
            b.classList.toggle('bg-[#162B4D]', active);
            b.classList.toggle('text-white', active);
            b.classList.toggle('border-[#162B4D]', active);
            b.classList.toggle('bg-white', !active);
            b.classList.toggle('text-[#4A524C]', !active);
            b.classList.toggle('border-hairline', !active);
        });
        if (!matchedBtn) {
            selected = 'All';
            if (buttons[0]) {
                buttons[0].classList.add('bg-[#162B4D]', 'text-white', 'border-[#162B4D]');
                buttons[0].classList.remove('bg-white', 'text-[#4A524C]', 'border-hairline');
            }
        }
        currentCat = selected;

        const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
        let visible = 0;
        const showCategoryOnCard = selected === 'All';
        cards.forEach(function (card) {
            const cat = card.getAttribute('data-category') || '';
            const hay = card.getAttribute('data-search') || '';
            const matchCat = showCategoryOnCard || cat === selected;
            const matchQ = !q || hay.includes(q);
            const match = matchCat && matchQ;
            card.classList.toggle('hidden', !match);
            const catLabel = card.querySelector('.blog-card-cat');
            if (catLabel) {
                catLabel.classList.toggle('hidden', !showCategoryOnCard);
            }
            if (match) visible++;
        });

        if (emptyBox) {
            emptyBox.classList.toggle('hidden', visible > 0);
        }
        if (countLabel) {
            countLabel.textContent = visible + (visible === 1 ? ' article' : ' articles');
        }
        if (updateUrl && window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            if (selected === 'All') {
                url.searchParams.delete('category');
            } else {
                url.searchParams.set('category', selected);
            }
            window.history.replaceState({}, '', url.toString());
        }
    }

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyFilter(btn.getAttribute('data-cat') || 'All', true);
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            applyFilter(currentCat, false);
        });
    }

    const initialCat = new URLSearchParams(window.location.search).get('category');
    if (initialCat) {
        applyFilter(initialCat, false);
    }
})();
</script>
