<?php
$headerMaxWidth = $headerMaxWidth ?? 'max-w-5xl';
$hasHeroImg = !empty($useHeroImage) && !empty($page['hero_image']);
$isCompact = !empty($compactHeader);
$headerPadding = $isCompact ? 'py-3 sm:py-4' : 'py-6 sm:py-8';
$titleSize = $isCompact ? 'text-xl sm:text-2xl' : 'text-2xl sm:text-3xl';
?>
<section class="bg-[#162B4D] text-[#F6F4EF] <?= $headerPadding ?> px-4 sm:px-6 border-b border-hairline">
    <div class="<?= e($headerMaxWidth) ?> mx-auto <?= $hasHeroImg ? 'grid grid-cols-1 md:grid-cols-12 gap-6 items-center' : '' ?>">
        <div class="<?= $hasHeroImg ? 'md:col-span-8' : '' ?>">
            <div class="text-xs text-[#F4B840] font-medium"><?= e(($page['subtitle'] ?? '') ?: setting('site_name')) ?></div>
            <h1 class="<?= $titleSize ?> font-serif-heading mt-1 leading-tight"><?= e($page['title']) ?></h1>
        </div>
        <?php if ($hasHeroImg): ?>
            <div class="md:col-span-4">
                <img src="<?= e(upload_url($page['hero_image'])) ?>"
                     alt="<?= e($page['title']) ?>"
                     class="w-full aspect-[3/2] object-cover object-top rounded-xl border border-white/15">
            </div>
        <?php endif; ?>
    </div>
</section>
