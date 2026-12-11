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
    if ($action === 'upload') {
        try {
            $path = Uploader::upload($_FILES['file'], 'documents', 'doc', 15);
            if ($path) {
                $pdo->prepare('INSERT INTO documents (title, doc_type, academic_year, file_path, sort_order, is_active) VALUES (?,?,?,?,?,1)')
                    ->execute([
                        trim($_POST['title'] ?? ''),
                        $_POST['doc_type'] ?? 'other',
                        trim($_POST['academic_year'] ?? '') ?: $defaultAcademicYear,
                        $path,
                        (int)($_POST['sort_order'] ?? 0),
                    ]);
                flash('admin', 'Document uploaded.');
            }
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare('SELECT file_path FROM documents WHERE id = ?');
        $stmt->execute([$id]);
        if ($d = $stmt->fetch()) {
            Uploader::delete($d['file_path']);
        }
        $pdo->prepare('DELETE FROM documents WHERE id = ?')->execute([$id]);
        flash('admin', 'Document deleted.');
    }
    redirect('admin/documents');
}

$docs = $pdo->query('SELECT * FROM documents ORDER BY doc_type ASC, sort_order ASC, id DESC')->fetchAll();
$adminTitle = 'Official Documents & Disclosures';
require_once __DIR__ . '/_layout_top.php';
?>

<form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-slate-200 p-6 mb-6 grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="upload">
    <div class="md:col-span-2">
        <label class="block text-xs font-medium text-slate-600 mb-1">Document Title</label>
        <input type="text" name="title" required class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="e.g. CBSE Affiliation Letter">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Category</label>
        <select name="doc_type" class="w-full px-3 py-2 border rounded-lg text-sm">
            <option value="mandatory_disclosure">Mandatory Disclosure</option>
            <option value="affiliation">Affiliation</option>
            <option value="prospectus">Prospectus</option>
            <option value="fee_structure">Fee Structure</option>
            <option value="other">Other</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Academic Year</label>
        <input type="text" name="academic_year" value="<?= e($defaultAcademicYear) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="<?= e($defaultAcademicYear) ?>">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Order</label>
        <input type="number" name="sort_order" value="0" class="w-full px-3 py-2 border rounded-lg text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">PDF / File</label>
        <input type="file" name="file" required class="w-full text-xs">
    </div>
    <div class="md:col-span-6 flex justify-end">
        <button type="submit" class="bg-[#162B4D] hover:opacity-95 text-white text-sm font-medium py-2 px-5 rounded-lg">Upload PDF</button>
    </div>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs font-medium text-slate-500">
            <tr>
                <th class="px-5 py-3 text-left">Title</th>
                <th class="px-5 py-3 text-left">Type</th>
                <th class="px-5 py-3 text-left">Year</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($docs as $d): ?>
            <tr>
                <td class="px-5 py-3 font-medium"><?= e($d['title']) ?></td>
                <td class="px-5 py-3 text-xs capitalize text-slate-600"><?= e(str_replace('_', ' ', $d['doc_type'])) ?></td>
                <td class="px-5 py-3 text-xs text-slate-500"><?= e($d['academic_year']) ?></td>
                <td class="px-5 py-3 text-right space-x-2">
                    <a href="<?= e(upload_url($d['file_path'])) ?>" target="_blank" class="text-xs font-medium text-[#A84F1A] hover:underline">View PDF</a>
                    <form method="POST" class="inline" data-confirm="Delete this document?">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                        <button class="text-xs text-red-600 hover:underline px-1.5 py-1">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
