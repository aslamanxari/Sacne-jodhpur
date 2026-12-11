<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Uploader.php';

Auth::requireAdmin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        try {
            $pdf = !empty($_FILES['pdf']['tmp_name']) ? Uploader::upload($_FILES['pdf'], 'tc', 'doc', 10) : null;
            $pdo->prepare('INSERT INTO transfer_certificates (tc_number, admission_number, student_name, father_name, class_left, issue_date, pdf_path, is_active) VALUES (?,?,?,?,?,?,?,1)')
                ->execute([
                    trim($_POST['tc_number'] ?? ''),
                    trim($_POST['admission_number'] ?? ''),
                    trim($_POST['student_name'] ?? ''),
                    trim($_POST['father_name'] ?? ''),
                    trim($_POST['class_left'] ?? ''),
                    $_POST['issue_date'] ?: null,
                    $pdf,
                ]);
            flash('admin', 'Transfer Certificate added.');
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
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

$tcs = $pdo->query('SELECT * FROM transfer_certificates ORDER BY id DESC')->fetchAll();
$adminTitle = 'Transfer Certificate (TC) Manager';
require_once __DIR__ . '/_layout_top.php';
?>

<form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-slate-200 p-6 mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="add">
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">TC Number</label>
        <input type="text" name="tc_number" required class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="SACNE/TC/2026/002">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Admission Number</label>
        <input type="text" name="admission_number" required class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="ADM-2022-055">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Student Name</label>
        <input type="text" name="student_name" required class="w-full px-3 py-2 border rounded-lg text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Father's Name</label>
        <input type="text" name="father_name" class="w-full px-3 py-2 border rounded-lg text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Class Left</label>
        <input type="text" name="class_left" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="Class X">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Issue Date & TC PDF</label>
        <div class="flex gap-2">
            <input type="date" name="issue_date" value="<?= date('Y-m-d') ?>" class="px-2 py-2 border rounded-lg text-xs">
            <input type="file" name="pdf" accept=".pdf,image/*" class="text-xs">
        </div>
    </div>
    <div class="md:col-span-3 flex justify-end">
        <button type="submit" class="bg-[#162B4D] hover:opacity-95 text-white text-sm font-medium px-5 py-2 rounded-lg">+ Add TC Record</button>
    </div>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs font-medium text-slate-500">
            <tr>
                <th class="px-5 py-3 text-left">TC No</th>
                <th class="px-5 py-3 text-left">Admission No</th>
                <th class="px-5 py-3 text-left">Student Name</th>
                <th class="px-5 py-3 text-left">Class</th>
                <th class="px-5 py-3 text-left">Issue Date</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($tcs as $t): ?>
            <tr>
                <td class="px-5 py-3 font-mono text-xs font-semibold"><?= e($t['tc_number']) ?></td>
                <td class="px-5 py-3 font-mono text-xs"><?= e($t['admission_number']) ?></td>
                <td class="px-5 py-3 font-medium"><?= e($t['student_name']) ?></td>
                <td class="px-5 py-3 text-xs"><?= e($t['class_left']) ?></td>
                <td class="px-5 py-3 text-xs text-slate-500"><?= $t['issue_date'] ? e(date('d M Y', strtotime($t['issue_date']))) : '' ?></td>
                <td class="px-5 py-3 text-right space-x-2">
                    <?php if ($t['pdf_path']): ?>
                        <a href="<?= e(upload_url($t['pdf_path'])) ?>" target="_blank" class="text-xs font-medium text-[#A84F1A] hover:underline">View PDF</a>
                    <?php endif; ?>
                    <form method="POST" class="inline" data-confirm="Delete this Transfer Certificate?">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <button class="text-xs bg-red-100 text-red-700 px-2.5 py-1 rounded">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
