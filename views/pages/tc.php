<?php
$headerMaxWidth = 'max-w-7xl';
$compactHeader = true;
require dirname(__DIR__) . '/partials/page-header.php';

$mode = $mode ?? 'student';
$filters = $filters ?? ['student_name' => '', 'dob' => '', 'roll_number' => '', 'class_left' => '', 'academic_year' => ''];
$searched = !empty($searched);
$classOptions = $classOptions ?? [];
$yearOptions = $yearOptions ?? [];
$pageUrl = url($page['slug']);
?>

<section class="max-w-5xl mx-auto px-4 sm:px-6 py-10 sm:py-12 space-y-8">
    <?php if (has_renderable_content($page['content_html'] ?? '')): ?>
        <div class="max-w-3xl tc-intro">
            <?= $page['content_html'] ?>
        </div>
        <style>
            .tc-intro h2 { font-family: 'Playfair Display', serif; font-weight: 500; font-size: clamp(1.5rem, 2.5vw, 2rem); line-height: 1.28; color: #162B4D; margin-top: 0.25rem; }
            .tc-intro p { font-size: 0.9375rem; line-height: 1.6; color: #4A524C; margin-top: 0.5rem; }
        </style>
    <?php endif; ?>

    <!-- Verification Card -->
    <div class="bg-white rounded-xl border border-hairline overflow-hidden">
        <!-- Mode Switcher Tabs -->
        <div class="border-b border-hairline bg-[#FAF8F4] px-6 pt-3 flex flex-wrap gap-2" role="tablist">
            <button type="button"
                    role="tab"
                    aria-selected="<?= $mode === 'student' ? 'true' : 'false' ?>"
                    data-tc-tab="student"
                    class="tc-tab-btn px-4 py-2.5 text-sm font-medium rounded-t-lg border border-b-0 transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30 <?= $mode === 'student' ? 'bg-white text-[#162B4D] border-hairline -mb-px' : 'bg-transparent text-[#6E7570] border-transparent hover:text-[#1F2421]' ?>">
                Verify by Name &amp; Date of Birth
            </button>
            <button type="button"
                    role="tab"
                    aria-selected="<?= $mode === 'number' ? 'true' : 'false' ?>"
                    data-tc-tab="number"
                    class="tc-tab-btn px-4 py-2.5 text-sm font-medium rounded-t-lg border border-b-0 transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30 <?= $mode === 'number' ? 'bg-white text-[#162B4D] border-hairline -mb-px' : 'bg-transparent text-[#6E7570] border-transparent hover:text-[#1F2421]' ?>">
                Verify by TC / Admission No
            </button>
        </div>

        <!-- Tab 1: Student Name + Date of Birth (+ optional Class / Year / Roll) -->
        <form method="POST" action="<?= e($pageUrl) ?>" id="tcFormStudent" class="p-6 space-y-4 <?= $mode === 'student' ? '' : 'hidden' ?>">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="mode" value="student">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-[#4A524C] mb-1.5">Student full name</label>
                    <input type="text" name="student_name" required value="<?= e($filters['student_name']) ?>"
                           placeholder="Student name"
                           class="w-full h-10 px-3 border border-hairline rounded-lg text-sm bg-[#FAF8F4] transition-colors duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#4A524C] mb-1.5">Date of birth</label>
                    <div class="relative dmy-wrap">
                        <input type="text" name="dob" required value="<?= e($filters['dob']) ?>"
                               placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}"
                               class="dmy-date-input w-full h-10 pl-3 pr-10 border border-hairline rounded-lg text-sm bg-[#FAF8F4] tabular-nums transition-colors duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                        <input type="date" tabindex="-1" value="<?= e(parse_dmy_date($filters['dob']) ?? '') ?>" class="dmy-native-picker sr-only" aria-hidden="true">
                        <button type="button" class="dmy-picker-btn absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded text-[#6E7570] hover:text-[#1F2421] transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30" aria-label="Open calendar">
                            <i data-lucide="calendar" class="w-4 h-4" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-[#6E7570] mb-1.5">Roll number (optional)</label>
                    <input type="text" name="roll_number" value="<?= e($filters['roll_number']) ?>"
                           placeholder="Roll number"
                           class="w-full h-10 px-3 border border-hairline rounded-lg text-sm bg-[#FAF8F4] tabular-nums transition-colors duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#6E7570] mb-1.5">Class (optional)</label>
                    <?php if ($classOptions): ?>
                        <select name="class_left" class="w-full h-10 pl-3 pr-8 border border-hairline rounded-lg text-sm bg-[#FAF8F4] transition-colors duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                            <option value="">All classes</option>
                            <?php foreach ($classOptions as $co): ?>
                                <option value="<?= e($co) ?>" <?= $filters['class_left'] === $co ? 'selected' : '' ?>><?= e($co) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" name="class_left" value="<?= e($filters['class_left']) ?>" placeholder="e.g. Class X"
                               class="w-full h-10 px-3 border border-hairline rounded-lg text-sm bg-[#FAF8F4] transition-colors duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    <?php endif; ?>
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#6E7570] mb-1.5">Academic year (optional)</label>
                    <?php if ($yearOptions): ?>
                        <select name="academic_year" class="w-full h-10 pl-3 pr-8 border border-hairline rounded-lg text-sm bg-[#FAF8F4] tabular-nums transition-colors duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                            <option value="">All years</option>
                            <?php foreach ($yearOptions as $yo): ?>
                                <option value="<?= e($yo) ?>" <?= $filters['academic_year'] === $yo ? 'selected' : '' ?>><?= e($yo) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="text" name="academic_year" value="<?= e($filters['academic_year']) ?>" placeholder="e.g. 2025-26"
                               class="w-full h-10 px-3 border border-hairline rounded-lg text-sm bg-[#FAF8F4] tabular-nums transition-colors duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <p class="text-xs text-[#6E7570]">Enter student name and date of birth to verify and download the certificate</p>
                <div class="flex items-center gap-2">
                    <?php if ($searched): ?>
                        <a href="<?= e($pageUrl) ?>" class="h-10 px-4 inline-flex items-center rounded-lg border border-hairline text-sm font-medium text-[#4A524C] hover:text-[#1F2421] bg-[#F6F4EF] transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">Clear</a>
                    <?php endif; ?>
                    <button type="submit" class="h-10 px-5 rounded-lg bg-[#162B4D] text-[#F6F4EF] text-sm font-medium hover:opacity-95 transition-opacity duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
                        Verify &amp; Find TC
                    </button>
                </div>
            </div>
        </form>

        <!-- Tab 2: TC Number / Admission Number -->
        <form method="POST" action="<?= e($pageUrl) ?>" id="tcFormNumber" class="p-6 space-y-4 <?= $mode === 'number' ? '' : 'hidden' ?>">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="mode" value="number">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-[#4A524C] mb-1.5">TC number or admission number</label>
                    <input type="text" name="q" required value="<?= e($query) ?>"
                           placeholder="TC or admission number"
                           class="w-full h-10 px-3 border border-hairline rounded-lg text-sm bg-[#FAF8F4] transition-colors duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                </div>
                <div>
                    <label class="block text-xs font-medium text-[#6E7570] mb-1.5">Date of birth (optional)</label>
                    <div class="relative dmy-wrap">
                        <input type="text" name="dob" value="<?= e($filters['dob']) ?>"
                               placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}"
                               class="dmy-date-input w-full h-10 pl-3 pr-10 border border-hairline rounded-lg text-sm bg-[#FAF8F4] tabular-nums transition-colors duration-150 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                        <input type="date" tabindex="-1" value="<?= e(parse_dmy_date($filters['dob']) ?? '') ?>" class="dmy-native-picker sr-only" aria-hidden="true">
                        <button type="button" class="dmy-picker-btn absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded text-[#6E7570] hover:text-[#1F2421] transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30" aria-label="Open calendar">
                            <i data-lucide="calendar" class="w-4 h-4" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <p class="text-xs text-[#6E7570]">Search using the exact issued TC number or admission number</p>
                <div class="flex items-center gap-2">
                    <?php if ($searched): ?>
                        <a href="<?= e($pageUrl) ?>?mode=number" class="h-10 px-4 inline-flex items-center rounded-lg border border-hairline text-sm font-medium text-[#4A524C] hover:text-[#1F2421] bg-[#F6F4EF] transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">Clear</a>
                    <?php endif; ?>
                    <button type="submit" class="h-10 px-5 rounded-lg bg-[#162B4D] text-[#F6F4EF] text-sm font-medium hover:opacity-95 transition-opacity duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
                        Verify TC
                    </button>
                </div>
            </div>
        </form>
    </div>

    <?php if ($searched): ?>
        <div id="tcResultsWrap">
        <?php if (!empty($tcError)): ?>
            <div class="bg-white rounded-xl border border-hairline p-6 text-center">
                <p class="text-sm font-medium text-[#A84F1A]"><?= e($tcError) ?></p>
            </div>
        <?php elseif (!$results): ?>
            <div class="bg-white rounded-xl border border-hairline p-6 text-center">
                <h2 class="text-xl font-serif-heading text-[#1F2421]">No matching Transfer Certificate found</h2>
                <p class="mt-2 text-sm text-[#6E7570] max-w-md mx-auto">
                    Please check the student name and date of birth, or try searching with the exact TC or admission number.
                </p>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($results as $r):
                    $filePath = trim((string)($r['pdf_path'] ?? ''));
                    $hasLocalFile = $filePath !== '' && (str_starts_with($filePath, 'http') || is_file(UPLOAD_PATH . '/' . ltrim($filePath, '/')));
                    $viewUrl = $hasLocalFile ? (str_starts_with($filePath, 'http') ? $filePath : tc_signed_url((int)$r['id'], false)) : '';
                    $downloadUrl = $hasLocalFile ? (str_starts_with($filePath, 'http') ? $filePath : tc_signed_url((int)$r['id'], true)) : '';
                    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                    $dlName = preg_replace('/[^a-zA-Z0-9_-]/', '_', ($r['tc_number'] ?: 'TC') . '_' . ($r['student_name'] ?: 'certificate')) . ($ext ? '.' . $ext : '');
                ?>
                <div class="bg-white rounded-xl border border-hairline overflow-hidden">
                    <!-- Certificate Verification Header -->
                    <div class="px-6 py-4 bg-[#FAF8F4] border-b border-hairline flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs text-[#6E7570]"><?= e(setting('site_name')) ?></div>
                            <h2 class="text-xl font-serif-heading text-[#1F2421]">Transfer Certificate Record</h2>
                        </div>
                        <span class="inline-flex items-center gap-2 text-xs font-medium text-[#1F2421]">
                            <span class="w-2 h-2 rounded-full bg-[#2E6F4E]"></span>
                            Verified Record
                        </span>
                    </div>

                    <!-- Student Details Grid -->
                    <div class="p-6 grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-5 text-sm">
                        <div>
                            <div class="text-xs text-[#6E7570]">TC Number</div>
                            <div class="mt-1 font-medium text-[#162B4D] tabular-nums"><?= e($r['tc_number']) ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-[#6E7570]">Admission Number</div>
                            <div class="mt-1 text-[#1F2421] tabular-nums"><?= e($r['admission_number']) ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-[#6E7570]">Roll Number</div>
                            <div class="mt-1 text-[#1F2421] tabular-nums"><?= e($r['roll_number'] ?: '—') ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-[#6E7570]">Student Name</div>
                            <div class="mt-1 font-medium text-[#1F2421]"><?= e($r['student_name']) ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-[#6E7570]">Father's Name</div>
                            <div class="mt-1 text-[#1F2421]"><?= e($r['father_name'] ?: '—') ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-[#6E7570]">Date of Birth</div>
                            <div class="mt-1 text-[#1F2421] tabular-nums"><?= !empty($r['date_of_birth']) ? e(format_dmy_date($r['date_of_birth'])) : '—' ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-[#6E7570]">Class Left</div>
                            <div class="mt-1 text-[#1F2421]"><?= e($r['class_left'] ?: '—') ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-[#6E7570]">Academic Year</div>
                            <div class="mt-1 text-[#1F2421] tabular-nums"><?= e($r['academic_year'] ?: '—') ?></div>
                        </div>
                        <div>
                            <div class="text-xs text-[#6E7570]">Issue Date</div>
                            <div class="mt-1 text-[#1F2421] tabular-nums"><?= !empty($r['issue_date']) ? e(format_dmy_date($r['issue_date'])) : '—' ?></div>
                        </div>
                    </div>

                    <?php if ($viewUrl !== ''): ?>
                        <?php if ($isImg): ?>
                            <div class="px-6 pb-6">
                                <div class="rounded-lg border border-hairline bg-[#FAF8F4] p-3">
                                    <img src="<?= e($viewUrl) ?>" alt="Transfer Certificate - <?= e($r['student_name']) ?>" class="max-h-96 mx-auto rounded object-contain">
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="px-6 py-4 bg-[#FAF8F4] border-t border-hairline flex flex-wrap items-center justify-between gap-3">
                            <span class="text-xs text-[#6E7570]">Official Transfer Certificate (<?= strtoupper($ext ?: 'FILE') ?>)</span>
                            <div class="flex items-center gap-2">
                                <a href="<?= e($viewUrl) ?>" target="_blank" rel="noopener noreferrer"
                                   class="h-10 px-4 inline-flex items-center rounded-lg border border-hairline bg-white hover:bg-[#EFECE4] text-sm font-medium text-[#1F2421] transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
                                    View Document
                                </a>
                                <a href="<?= e($downloadUrl) ?>" download="<?= e($dlName) ?>"
                                   class="h-10 px-5 inline-flex items-center gap-2 rounded-lg bg-[#162B4D] hover:opacity-95 text-sm font-medium text-[#F6F4EF] transition-opacity duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
                                    <i data-lucide="download" class="w-4 h-4" aria-hidden="true"></i>
                                    <span>Download TC</span>
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="px-6 py-4 bg-[#FAF8F4] border-t border-hairline text-xs text-[#6E7570]">
                            Digital copy is not uploaded yet. Please contact the school office with your TC number.
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<script>
document.querySelectorAll('.dmy-wrap').forEach(function (wrap) {
    const inp = wrap.querySelector('.dmy-date-input');
    const picker = wrap.querySelector('.dmy-native-picker');
    const btn = wrap.querySelector('.dmy-picker-btn');
    if (!inp) return;

    inp.addEventListener('input', function () {
        let digits = inp.value.replace(/\D/g, '').slice(0, 8);
        if (digits.length >= 5) {
            inp.value = digits.slice(0, 2) + '/' + digits.slice(2, 4) + '/' + digits.slice(4);
        } else if (digits.length >= 3) {
            inp.value = digits.slice(0, 2) + '/' + digits.slice(2);
        } else {
            inp.value = digits;
        }
        if (picker && /^\d{2}\/\d{2}\/\d{4}$/.test(inp.value)) {
            const p = inp.value.split('/');
            picker.value = p[2] + '-' + p[1] + '-' + p[0];
        }
    });

    if (btn && picker) {
        btn.addEventListener('click', function () {
            if (typeof picker.showPicker === 'function') {
                picker.showPicker();
            } else {
                picker.click();
            }
        });
        picker.addEventListener('change', function () {
            if (/^\d{4}-\d{2}-\d{2}$/.test(picker.value)) {
                const p = picker.value.split('-');
                inp.value = p[2] + '/' + p[1] + '/' + p[0];
            }
        });
    }
});

(function () {
    const tabBtns = document.querySelectorAll('.tc-tab-btn');
    const formStudent = document.getElementById('tcFormStudent');
    const formNumber = document.getElementById('tcFormNumber');
    const resultsWrap = document.getElementById('tcResultsWrap');
    const searchedMode = <?= json_encode($mode) ?>;
    if (!tabBtns.length || !formStudent || !formNumber) return;

    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-tc-tab');
            tabBtns.forEach(function (b) {
                const active = b === btn;
                b.setAttribute('aria-selected', active ? 'true' : 'false');
                b.classList.toggle('bg-white', active);
                b.classList.toggle('text-[#162B4D]', active);
                b.classList.toggle('border-hairline', active);
                b.classList.toggle('-mb-px', active);
                b.classList.toggle('bg-transparent', !active);
                b.classList.toggle('text-[#6E7570]', !active);
                b.classList.toggle('border-transparent', !active);
            });
            formStudent.classList.toggle('hidden', target !== 'student');
            formNumber.classList.toggle('hidden', target !== 'number');
            if (resultsWrap) {
                resultsWrap.classList.toggle('hidden', target !== searchedMode);
            }
        });
    });
})();
</script>
