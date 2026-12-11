<?php
$headerMaxWidth = 'max-w-7xl';
$compactHeader = true;
require dirname(__DIR__) . '/partials/page-header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 space-y-8">
    <?php if (trim(strip_tags($page['content_html'])) !== ''): ?>
        <div class="max-w-4xl tc-intro">
            <?= $page['content_html'] ?>
        </div>
        <style>
            .tc-intro h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin-top: 0.25rem; }
            .tc-intro p { font-size: 1rem; line-height: 1.75; color: #4A524C; margin-top: 0.75rem; max-width: 44rem; }
        </style>
    <?php endif; ?>

    <form method="GET" class="bg-white rounded-xl border border-hairline p-5 sm:p-6 flex flex-col sm:flex-row gap-3">
        <input type="text" name="q" value="<?= e($query) ?>" required
               placeholder="Enter TC Number, Admission Number, or Student Name (e.g. <?= e(setting('site_short_name', 'SACNE')) ?>/TC/2026/001)"
               class="flex-1 px-4 py-2.5 border border-hairline rounded-lg text-sm bg-[#FAF8F4] focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
        <div class="flex items-center gap-2 shrink-0">
            <button type="submit" class="w-full sm:w-auto bg-[#162B4D] text-[#F6F4EF] font-medium px-6 py-2.5 rounded-lg text-sm hover:opacity-95 transition-opacity">
                Verify TC
            </button>
            <?php if ($query !== ''): ?>
                <a href="<?= e(url($page['slug'])) ?>" class="px-4 py-2.5 rounded-lg border border-hairline text-sm font-medium text-[#4A524C] hover:text-[#1F2421] bg-[#F6F4EF]">
                    Clear
                </a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($query !== ''): ?>
        <div class="bg-white rounded-xl border border-hairline overflow-hidden">
            <div class="px-6 py-4 border-b border-hairline font-serif-heading text-lg text-[#1F2421]">Search results for "<?= e($query) ?>"</div>
            <?php if (!$results): ?>
                <div class="p-8 text-center text-[#6E7570] text-sm">No matching Transfer Certificate record found.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-[#F6F4EF] text-xs text-[#6E7570]">
                            <tr>
                                <th class="px-5 py-3 text-left font-medium">TC Number</th>
                                <th class="px-5 py-3 text-left font-medium">Admission No</th>
                                <th class="px-5 py-3 text-left font-medium">Student Name</th>
                                <th class="px-5 py-3 text-left font-medium">Father's Name</th>
                                <th class="px-5 py-3 text-left font-medium">Class Left</th>
                                <th class="px-5 py-3 text-left font-medium">Issue Date</th>
                                <th class="px-5 py-3 text-right font-medium">Document</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#1F2421]/10">
                            <?php foreach ($results as $r): ?>
                            <tr>
                                <td class="px-5 py-3 font-mono font-medium text-primary"><?= e($r['tc_number']) ?></td>
                                <td class="px-5 py-3 font-mono text-xs text-[#4A524C]"><?= e($r['admission_number']) ?></td>
                                <td class="px-5 py-3 font-medium text-[#1F2421]"><?= e($r['student_name']) ?></td>
                                <td class="px-5 py-3 text-[#4A524C]"><?= e($r['father_name'] ?? '') ?></td>
                                <td class="px-5 py-3 text-[#4A524C]"><?= e($r['class_left']) ?></td>
                                <td class="px-5 py-3 text-xs text-[#6E7570]"><?= $r['issue_date'] ? e(date('d M Y', strtotime($r['issue_date']))) : '' ?></td>
                                <td class="px-5 py-3 text-right">
                                    <?php if ($r['pdf_path']): ?>
                                        <a href="<?= e(upload_url($r['pdf_path'])) ?>" target="_blank" rel="noopener noreferrer" class="text-xs bg-[#162B4D] text-[#F6F4EF] px-3 py-1.5 rounded-lg">Download TC</a>
                                    <?php else: ?>
                                        <span class="text-xs text-[#4A6B53] font-medium">Verified</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
