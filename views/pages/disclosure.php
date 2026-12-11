<?php
$headerMaxWidth = 'max-w-7xl';
$compactHeader = true;
require dirname(__DIR__) . '/partials/page-header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-10">
    <?php if (trim(strip_tags($page['content_html'])) !== '' || str_contains($page['content_html'], '<iframe')):
        $discHtml = $page['content_html'];
        if (str_contains($discHtml, '<table')) {
            $discHtml = preg_replace('~<table\b[^>]*>.*?</table>~is', '<div class="ed-table-wrap">$0</div>', $discHtml);
        }
    ?>
        <div class="prose-content disclosure-content space-y-8">
            <?= $discHtml ?>
        </div>
        <style>
            .disclosure-content .space-y-3 h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin: 0.25rem 0 0; }
            .disclosure-content .space-y-3 p { font-size: 1rem; line-height: 1.75; color: #4A524C; margin: 0.75rem 0 0; max-width: 44rem; }
            .disclosure-content .divide-y { background-color: #FFFFFF; border-radius: 0.75rem; padding: 0 1.5rem; border: 1px solid var(--hairline); }
            .disclosure-content .divide-y p { margin: 0; }
            .disclosure-content .divide-y a { text-decoration: none; }
            .disclosure-content .divide-y a:hover { text-decoration: underline; }
            .disclosure-content iframe { background-color: #FFFFFF; border: 1px solid var(--hairline); border-radius: 0.75rem; margin: 0; min-height: <?= (($page['slug'] ?? '') === 'prospectus' || count($documents ?? []) <= 1) ? '640px; height: 700px;' : '480px; height: 520px;' ?> width: 100%; }
            .disclosure-content h2:not(.space-y-3 h2) { font-family: 'Playfair Display', serif; font-weight: 500; font-size: 1.375rem; line-height: 1.35; color: #162B4D; margin: 2rem 0 0.75rem; }
            .disclosure-content .ed-table-wrap { background-color: #FFFFFF; border: 1px solid var(--hairline); border-radius: 0.75rem; overflow-x: auto; }
            .disclosure-content .ed-table-wrap table { width: 100%; border-collapse: collapse; margin: 0; display: table; }
            .disclosure-content .ed-table-wrap th { background-color: #162B4D; color: #F6F4EF; font-size: 0.75rem; font-weight: 500; padding: 0.875rem 1.25rem; border: 0; border-bottom: 1px solid var(--hairline); text-align: left; white-space: nowrap; }
            .disclosure-content .ed-table-wrap td { color: #1F2421; font-size: 0.9375rem; padding: 0.875rem 1.25rem; border: 0; border-bottom: 1px solid var(--hairline); vertical-align: middle; }
            .disclosure-content .ed-table-wrap tr:last-child td { border-bottom: 0; }
            .disclosure-content .ed-table-wrap tbody tr:hover { background-color: #FAF8F4; }
            .disclosure-content .ed-table-wrap th:first-child { font-variant-numeric: tabular-nums; color: #D8DDD9; }
            .disclosure-content .ed-table-wrap td:first-child { font-variant-numeric: tabular-nums; color: #6E7570; }
            .disclosure-content .ed-table-wrap table a { color: #A84F1A; font-weight: 500; text-decoration: none; white-space: nowrap; }
            .disclosure-content .ed-table-wrap table a:hover { text-decoration: underline; }
        </style>
    <?php endif; ?>

    <?php if (trim(strip_tags($page['content_html'])) === '' && !str_contains($page['content_html'], '<iframe') && $documents): ?>
        <div class="pt-8 border-t border-hairline space-y-6">
            <div class="space-y-1">
                <h2 class="text-2xl font-serif-heading text-[#162B4D]">Mandatory Public Disclosures Vault</h2>
                <p class="text-sm text-[#4A524C]">Downloadable compliance documents, NOCs, and affiliation certificates.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <?php foreach ($documents as $doc): ?>
                    <div class="bg-white rounded-xl border border-hairline p-5 flex items-start gap-4 hover:border-[#162B4D]/30 transition-colors">
                        <div class="w-11 h-12 rounded-lg bg-[#F6F4EF] border border-hairline text-[#4A524C] flex flex-col items-center justify-center flex-shrink-0">
                            <i data-lucide="file-text" stroke-width="1.5" class="w-4 h-4"></i>
                            <span class="text-[10px] font-medium mt-0.5">PDF</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-serif-heading text-base text-[#162B4D] leading-snug"><?= e($doc['title']) ?></h3>
                            <div class="text-xs text-[#6E7570] mt-1 capitalize tabular-nums">
                                <?= e(str_replace('_', ' ', $doc['doc_type'])) ?> &middot; <?= e($doc['academic_year']) ?>
                            </div>
                            <div class="mt-3">
                                <a href="<?= e(upload_url($doc['file_path'])) ?>" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border border-hairline bg-[#F6F4EF] text-[#162B4D] hover:bg-[#162B4D] hover:text-[#F6F4EF] text-xs font-medium transition-colors">
                                    <span>Download PDF</span>
                                    <i data-lucide="download" stroke-width="1.5" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>
