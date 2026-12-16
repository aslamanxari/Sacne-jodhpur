<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Uploader.php';

Auth::requireAdmin();
$pdo = db();

$defaultAcademicYear = date('n') >= 4
    ? date('Y') . '-' . substr((string)((int)date('Y') + 1), -2)
    : ((int)date('Y') - 1) . '-' . substr(date('Y'), -2);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $tcNumber = trim((string)($_POST['tc_number'] ?? ''));
            $admNumber = trim((string)($_POST['admission_number'] ?? ''));
            $studentName = trim((string)preg_replace('/\s+/', ' ', (string)($_POST['student_name'] ?? '')));
            if ($tcNumber === '' || $admNumber === '' || $studentName === '') {
                throw new RuntimeException('TC Number, Admission Number, and Student Name are required.');
            }

            $dupStmt = $pdo->prepare('SELECT id FROM transfer_certificates WHERE tc_number = ? AND id != ? LIMIT 1');
            $dupStmt->execute([$tcNumber, $id]);
            if ($dupStmt->fetch()) {
                throw new RuntimeException('A Transfer Certificate with TC Number "' . $tcNumber . '" already exists.');
            }

            $rollNumber = trim((string)($_POST['roll_number'] ?? ''));
            $fatherName = trim((string)($_POST['father_name'] ?? ''));
            $rawDob = trim((string)($_POST['date_of_birth'] ?? ''));
            $dob = parse_dmy_date($rawDob);
            if ($dob === null) {
                throw new RuntimeException('Please enter a valid Date of Birth in dd/mm/yyyy format.');
            }
            $classLeft = trim((string)($_POST['class_left'] ?? ''));
            $acadYear = trim((string)($_POST['academic_year'] ?? '')) ?: $defaultAcademicYear;
            $rawIssue = trim((string)($_POST['issue_date'] ?? ''));
            $issueDate = $rawIssue !== '' ? parse_dmy_date($rawIssue) : null;
            if ($rawIssue !== '' && $issueDate === null) {
                throw new RuntimeException('Please enter a valid Issue Date in dd/mm/yyyy format.');
            }
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            $existing = null;
            if ($id > 0) {
                $stmtEx = $pdo->prepare('SELECT * FROM transfer_certificates WHERE id = ? LIMIT 1');
                $stmtEx->execute([$id]);
                $existing = $stmtEx->fetch();
                if (!$existing) {
                    throw new RuntimeException('Transfer Certificate record not found.');
                }
            }

            $pdfPath = $existing['pdf_path'] ?? null;
            if (isset($_POST['remove_pdf']) && $pdfPath) {
                Uploader::delete($pdfPath);
                $pdfPath = null;
            }
            if (!empty($_FILES['pdf']['tmp_name'])) {
                $uploaded = Uploader::upload($_FILES['pdf'], 'tc', 'doc', 15);
                if ($uploaded) {
                    if ($pdfPath) {
                        Uploader::delete($pdfPath);
                    }
                    $pdfPath = $uploaded;
                }
            }

            if ($id > 0) {
                $pdo->prepare('UPDATE transfer_certificates SET tc_number=?, admission_number=?, roll_number=?, student_name=?, father_name=?, date_of_birth=?, class_left=?, academic_year=?, issue_date=?, pdf_path=?, is_active=? WHERE id=?')
                    ->execute([$tcNumber, $admNumber, $rollNumber ?: null, $studentName, $fatherName ?: null, $dob, $classLeft ?: null, $acadYear, $issueDate, $pdfPath, $isActive, $id]);
                flash('admin', 'Transfer Certificate updated.');
            } else {
                $pdo->prepare('INSERT INTO transfer_certificates (tc_number, admission_number, roll_number, student_name, father_name, date_of_birth, class_left, academic_year, issue_date, pdf_path, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$tcNumber, $admNumber, $rollNumber ?: null, $studentName, $fatherName ?: null, $dob, $classLeft ?: null, $acadYear, $issueDate, $pdfPath, $isActive]);
                flash('admin', 'Transfer Certificate added.');
            }
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
            redirect($id > 0 ? 'admin/tc?edit=' . $id : 'admin/tc');
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE transfer_certificates SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        flash('admin', 'TC visibility updated.');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT pdf_path FROM transfer_certificates WHERE id = ?');
        $stmt->execute([$id]);
        if ($tc = $stmt->fetch()) {
            Uploader::delete($tc['pdf_path']);
        }
        $pdo->prepare('DELETE FROM transfer_certificates WHERE id = ?')->execute([$id]);
        flash('admin', 'TC record deleted.');
    }
    redirect('admin/tc');
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editTc = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM transfer_certificates WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editTc = $stmt->fetch() ?: null;
}

$formTc = $editTc ?: [
    'id'               => 0,
    'tc_number'        => '',
    'admission_number' => '',
    'roll_number'      => '',
    'student_name'     => '',
    'father_name'      => '',
    'date_of_birth'    => '',
    'class_left'       => '',
    'academic_year'    => $defaultAcademicYear,
    'issue_date'       => date('Y-m-d'),
    'pdf_path'         => '',
    'is_active'        => 1,
];

$tcs = $pdo->query('SELECT * FROM transfer_certificates ORDER BY id DESC')->fetchAll();
$tcClasses = array_values(array_unique(array_filter(array_map(static fn($r) => trim((string)($r['class_left'] ?? '')), $tcs))));
sort($tcClasses);
$tcYears = array_values(array_unique(array_filter(array_map(static fn($r) => trim((string)($r['academic_year'] ?? '')), $tcs))));
rsort($tcYears);
$adminTitle = 'Transfer Certificates';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <p class="text-sm text-stone-600">
        Manage student Transfer Certificates for <a href="<?= e(url('transfer-certificate')) ?>" target="_blank" class="text-[#A84F1A] hover:underline font-medium">/transfer-certificate</a>
    </p>
    <a href="<?= e(url('transfer-certificate')) ?>" target="_blank"
       class="inline-flex items-center gap-1.5 h-9 px-3 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
        <span>View live page</span>
        <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
    </a>
</div>

<form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-stone-200 p-6 mb-6 space-y-5">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)$formTc['id'] ?>">

    <div class="flex items-center justify-between gap-4 border-b border-stone-100 pb-3">
        <h2 class="text-sm font-medium text-stone-900">
            <?= $editTc ? 'Edit Transfer Certificate' : 'Add Transfer Certificate' ?>
        </h2>
        <?php if ($editTc): ?>
            <a href="<?= e(url('admin/tc')) ?>" class="text-xs font-medium text-stone-500 hover:text-stone-900">Cancel edit</a>
        <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">TC number</label>
            <input type="text" name="tc_number" required value="<?= e($formTc['tc_number']) ?>"
                   placeholder="SACNE/TC/2026/001"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm font-mono transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Admission number</label>
            <input type="text" name="admission_number" required value="<?= e($formTc['admission_number']) ?>"
                   placeholder="ADM-2022-055"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm font-mono transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Roll number</label>
            <input type="text" name="roll_number" value="<?= e((string)$formTc['roll_number']) ?>"
                   placeholder="24"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm tabular-nums transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
        </div>

        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Student full name</label>
            <input type="text" name="student_name" required value="<?= e($formTc['student_name']) ?>"
                   placeholder="Student name"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Father's name</label>
            <input type="text" name="father_name" value="<?= e((string)$formTc['father_name']) ?>"
                   placeholder="Father's name"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Date of birth</label>
            <div class="relative dmy-wrap">
                <input type="text" name="date_of_birth" required value="<?= e(format_dmy_date((string)$formTc['date_of_birth'])) ?>"
                       placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}"
                       class="dmy-date-input w-full h-9 pl-3 pr-9 border border-stone-200 rounded-lg text-sm tabular-nums transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
                <input type="date" tabindex="-1" value="<?= e((string)$formTc['date_of_birth']) ?>" class="dmy-native-picker sr-only" aria-hidden="true">
                <button type="button" class="dmy-picker-btn absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded text-stone-400 hover:text-stone-700 transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30" aria-label="Open calendar">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </button>
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Class left</label>
            <input type="text" name="class_left" value="<?= e((string)$formTc['class_left']) ?>"
                   placeholder="Class X"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Academic year</label>
            <input type="text" name="academic_year" value="<?= e((string)$formTc['academic_year']) ?>"
                   placeholder="<?= e($defaultAcademicYear) ?>"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm tabular-nums transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Issue date</label>
            <div class="relative dmy-wrap">
                <input type="text" name="issue_date" value="<?= e(format_dmy_date((string)$formTc['issue_date'])) ?>"
                       placeholder="dd/mm/yyyy" maxlength="10" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}"
                       class="dmy-date-input w-full h-9 pl-3 pr-9 border border-stone-200 rounded-lg text-sm tabular-nums transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
                <input type="date" tabindex="-1" value="<?= e((string)$formTc['issue_date']) ?>" class="dmy-native-picker sr-only" aria-hidden="true">
                <button type="button" class="dmy-picker-btn absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded text-stone-400 hover:text-stone-700 transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30" aria-label="Open calendar">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </button>
            </div>
        </div>
    </div>

    <div class="p-4 bg-stone-50 rounded-lg border border-stone-200 flex flex-wrap items-center justify-between gap-4">
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">TC file (PDF or image)</label>
            <input type="file" name="pdf" accept=".pdf,.jpg,.jpeg,.png,.webp" class="text-xs text-stone-600 file:mr-3 file:h-8 file:px-3 file:rounded-lg file:border file:border-stone-200 file:bg-white file:text-xs file:font-medium file:text-stone-700 hover:file:bg-stone-100 file:transition-colors file:cursor-pointer">
            <p class="text-xs text-stone-500 mt-1.5">Supports PDF, JPG, PNG, WebP up to 15 MB</p>
        </div>
        <?php if (!empty($formTc['pdf_path'])): ?>
            <div class="flex items-center gap-3">
                <a href="<?= e(tc_signed_url((int)$formTc['id'], false)) ?>" target="_blank" class="text-xs font-medium text-[#A84F1A] hover:underline">View current file</a>
                <label class="inline-flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                    <input type="checkbox" name="remove_pdf" value="1"> Remove file
                </label>
            </div>
        <?php endif; ?>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-stone-100">
        <label class="inline-flex items-center gap-2 text-sm text-stone-700 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?= !empty($formTc['is_active']) ? 'checked' : '' ?>>
            <span>Active (searchable by students)</span>
        </label>
        <button type="submit" class="h-10 px-5 rounded-lg bg-[#162B4D] hover:opacity-95 text-white text-sm font-medium transition-opacity duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
            <?= $editTc ? 'Save changes' : 'Add TC record' ?>
        </button>
    </div>
</form>

<div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-stone-200 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-medium text-stone-900 tabular-nums">Issued records (<?= count($tcs) ?>)</h2>
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" id="adminTcSearch" placeholder="Search"
                   class="h-8 px-3 border border-stone-200 rounded-lg text-xs w-44 transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
            <select id="adminTcClassFilter" class="h-8 px-3 border border-stone-200 rounded-lg text-xs bg-white transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
                <option value="ALL">All classes</option>
                <?php foreach ($tcClasses as $c): ?>
                    <option value="<?= e($c) ?>"><?= e($c) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="adminTcYearFilter" class="h-8 px-3 border border-stone-200 rounded-lg text-xs bg-white tabular-nums transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25 focus:border-[#162B4D]">
                <option value="ALL">All years</option>
                <?php foreach ($tcYears as $y): ?>
                    <option value="<?= e($y) ?>"><?= e($y) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-xs font-medium text-stone-500 border-b border-stone-200">
                <tr>
                    <th class="px-6 py-3 text-left">TC / Adm / Roll</th>
                    <th class="px-6 py-3 text-left">Student &amp; DOB</th>
                    <th class="px-6 py-3 text-left">Class &amp; year</th>
                    <th class="px-6 py-3 text-left">Status</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <?php if (!$tcs): ?>
                    <tr><td colspan="5" class="px-6 py-8 text-center text-stone-500">No Transfer Certificate records yet</td></tr>
                <?php else: foreach ($tcs as $t): ?>
                    <tr class="admin-tc-row hover:bg-stone-50 transition-colors duration-150"
                        data-search="<?= e(strtolower($t['tc_number'] . ' ' . $t['admission_number'] . ' ' . ($t['roll_number'] ?? '') . ' ' . $t['student_name'] . ' ' . ($t['class_left'] ?? '') . ' ' . ($t['academic_year'] ?? ''))) ?>"
                        data-class="<?= e((string)($t['class_left'] ?? '')) ?>"
                        data-year="<?= e((string)($t['academic_year'] ?? '')) ?>">
                        <td class="px-6 py-3 whitespace-nowrap">
                            <div class="font-mono text-xs font-medium text-stone-900 tabular-nums"><?= e($t['tc_number']) ?></div>
                            <div class="text-xs text-stone-500 font-mono tabular-nums">
                                <?= e($t['admission_number']) ?><?= !empty($t['roll_number']) ? ' · Roll ' . e($t['roll_number']) : '' ?>
                            </div>
                        </td>
                        <td class="px-6 py-3">
                            <div class="font-medium text-stone-900"><?= e($t['student_name']) ?></div>
                            <div class="text-xs text-stone-500 tabular-nums">
                                <?= !empty($t['date_of_birth']) ? 'DOB: ' . e(format_dmy_date($t['date_of_birth'])) : '' ?>
                                <?= !empty($t['father_name']) ? (!empty($t['date_of_birth']) ? ' · ' : '') . e($t['father_name']) : '' ?>
                            </div>
                        </td>
                        <td class="px-6 py-3 text-xs text-stone-600 whitespace-nowrap">
                            <div><?= e($t['class_left'] ?: '—') ?></div>
                            <div class="text-stone-400 tabular-nums"><?= e($t['academic_year'] ?: '') ?></div>
                        </td>
                        <td class="px-6 py-3 whitespace-nowrap">
                            <form method="POST" class="inline">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button type="submit" class="inline-flex items-center gap-2 text-xs font-medium text-stone-700 hover:text-stone-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30 rounded">
                                    <span class="w-2 h-2 rounded-full <?= $t['is_active'] ? 'bg-[#2E6F4E]' : 'bg-stone-400' ?>"></span>
                                    <span><?= $t['is_active'] ? 'Active' : 'Hidden' ?></span>
                                </button>
                            </form>
                        </td>
                        <td class="px-6 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2">
                                <?php if ($t['pdf_path']): ?>
                                    <a href="<?= e(tc_signed_url((int)$t['id'], false)) ?>" target="_blank" class="inline-flex items-center h-7 px-3 rounded-md border border-stone-200 text-xs font-medium text-stone-600 hover:bg-stone-100 transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">View</a>
                                <?php endif; ?>
                                <a href="<?= e(url('admin/tc?edit=' . (int)$t['id'])) ?>" class="inline-flex items-center h-7 px-3 rounded-md border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-100 transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">Edit</a>
                                <form method="POST" class="inline" data-confirm="Delete TC record '<?= e($t['tc_number']) ?>'?">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" class="inline-flex items-center h-7 px-3 rounded-md bg-red-50 text-red-700 hover:bg-red-100 text-xs font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600/30">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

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
    const searchEl = document.getElementById('adminTcSearch');
    const classEl = document.getElementById('adminTcClassFilter');
    const yearEl = document.getElementById('adminTcYearFilter');
    const rows = document.querySelectorAll('.admin-tc-row');
    if (!searchEl || !rows.length) return;
    function applyTcFilter() {
        const q = searchEl.value.trim().toLowerCase();
        const cls = classEl ? classEl.value : 'ALL';
        const yr = yearEl ? yearEl.value : 'ALL';
        rows.forEach(function (row) {
            const hay = row.getAttribute('data-search') || '';
            const rCls = row.getAttribute('data-class') || '';
            const rYr = row.getAttribute('data-year') || '';
            const match = (!q || hay.includes(q)) && (cls === 'ALL' || rCls === cls) && (yr === 'ALL' || rYr === yr);
            row.classList.toggle('hidden', !match);
        });
    }
    searchEl.addEventListener('input', applyTcFilter);
    if (classEl) classEl.addEventListener('change', applyTcFilter);
    if (yearEl) yearEl.addEventListener('change', applyTcFilter);
})();
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
