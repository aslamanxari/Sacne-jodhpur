<?php
$headerMaxWidth = 'max-w-5xl';
require dirname(__DIR__) . '/partials/page-header.php';
?>

<section class="max-w-5xl mx-auto px-6 py-8 sm:py-10 space-y-8">
    <?php if (trim(strip_tags($page['content_html'])) !== ''): ?>
        <div class="bg-white rounded-xl border border-hairline p-6 sm:p-8 prose-content">
            <?= $page['content_html'] ?>
        </div>
    <?php endif; ?>

    <?php if ($members): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
            <?php foreach ($members as $m): ?>
                <div class="bg-white rounded-xl border border-hairline p-6 text-center">
                    <?php if ($m['photo_path']): ?>
                        <img src="<?= e(upload_url($m['photo_path'])) ?>" alt="<?= e($m['name']) ?>" class="w-24 h-24 rounded-full object-cover mx-auto mb-4 border border-hairline">
                    <?php else: ?>
                        <div class="w-20 h-20 rounded-full bg-[#EFECE4] text-[#2B3F31] font-serif-heading text-2xl flex items-center justify-center mx-auto mb-4">
                            <?= e(mb_substr($m['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <h3 class="font-serif-heading text-lg text-[#1F2421]"><?= e($m['name']) ?></h3>
                    <div class="text-xs font-medium text-accent-ink mt-1"><?= e($m['designation']) ?></div>
                    <?php if ($m['bio']): ?>
                        <p class="text-xs text-[#4A524C] mt-3 leading-relaxed"><?= e($m['bio']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
