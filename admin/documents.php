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

function doc_escape_like(string $value): string
{
    return strtr($value, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
}

function doc_find_used_pages(PDO $pdo, string $filePath): array
{
    if ($filePath === '') {
        return [];
    }
    $stmt = $pdo->prepare("SELECT id, slug, title, content_html FROM pages WHERE content_html LIKE ? ESCAPE '\\\\'");
    $stmt->execute(['%' . doc_escape_like($filePath) . '%']);
    return $stmt->fetchAll();
}

function doc_sync_pages_path(PDO $pdo, string $oldPath, string $newPath): int
{
    if ($oldPath === '' || $newPath === '' || $oldPath === $newPath) {
        return 0;
    }
    $oldUrl = upload_url($oldPath);
    $newUrl = upload_url($newPath);
    $usedPages = doc_find_used_pages($pdo, $oldPath);
    $updPage = $pdo->prepare('UPDATE pages SET content_html = ? WHERE id = ?');
    foreach ($usedPages as $pg) {
        $html = str_replace([$oldUrl, $oldPath], [$newUrl, $newPath], (string)$pg['content_html']);
        $updPage->execute([$html, (int)$pg['id']]);
    }
    return count($usedPages);
}

function doc_delete_if_unused(PDO $pdo, ?string $filePath, int $excludeDocId = 0): void
{
    if (!$filePath || str_starts_with($filePath, 'http')) {
        return;
    }
    $chkDoc = $pdo->prepare('SELECT id FROM documents WHERE id != ? AND file_path = ? LIMIT 1');
    $chkDoc->execute([$excludeDocId, $filePath]);
    if ($chkDoc->fetch()) {
        return;
    }
    $chkPage = $pdo->prepare("SELECT id FROM pages WHERE content_html LIKE ? ESCAPE '\\\\' LIMIT 1");
    $chkPage->execute(['%' . doc_escape_like($filePath) . '%']);
    if ($chkPage->fetch()) {
        return;
    }
    Uploader::delete($filePath);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'upload') {
        try {
            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '') {
                throw new RuntimeException('Document title is required.');
            }
            $path = Uploader::upload($_FILES['file'], 'documents', 'doc', 15);
            if (!$path) {
                throw new RuntimeException('Please choose a PDF or document file.');
            }
            $pdo->prepare('INSERT INTO documents (title, doc_type, academic_year, file_path, sort_order, is_active) VALUES (?,?,?,?,?,1)')
                ->execute([
                    $title,
                    $_POST['doc_type'] ?? 'other',
                    trim((string)($_POST['academic_year'] ?? '')) ?: $defaultAcademicYear,
                    $path,
                    (int)($_POST['sort_order'] ?? 0),
                ]);
            flash('admin', 'Document uploaded.');
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
        }
    } elseif ($action === 'update') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $doc = $stmt->fetch();
            if (!$doc) {
                throw new RuntimeException('Document not found.');
            }
            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '') {
                throw new RuntimeException('Document title is required.');
            }
            $docType = $_POST['doc_type'] ?? $doc['doc_type'];
            $year = trim((string)($_POST['academic_year'] ?? '')) ?: $defaultAcademicYear;
            $sortOrder = (int)($_POST['sort_order'] ?? 0);

            $oldPath = (string)$doc['file_path'];
            $newPath = $oldPath;
            $syncedCount = 0;

            if (!empty($_FILES['file']['tmp_name'])) {
                $uploaded = Uploader::upload($_FILES['file'], 'documents', 'doc', 15);
                if ($uploaded) {
                    $newPath = $uploaded;
                }
            }

            $pdo->prepare('UPDATE documents SET title = ?, doc_type = ?, academic_year = ?, sort_order = ?, file_path = ? WHERE id = ?')
                ->execute([$title, $docType, $year, $sortOrder, $newPath, $id]);

            if ($newPath !== $oldPath) {
                $syncedCount = doc_sync_pages_path($pdo, $oldPath, $newPath);
                doc_delete_if_unused($pdo, $oldPath, $id);
            }

            flash('admin', $syncedCount > 0
                ? "Document updated and synced across {$syncedCount} page(s)."
                : 'Document updated.');
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
        }
    } elseif ($action === 'replace') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $doc = $stmt->fetch();
            if (!$doc) {
                throw new RuntimeException('Document not found.');
            }
            $newPath = Uploader::upload($_FILES['file'], 'documents', 'doc', 15);
            if (!$newPath) {
                throw new RuntimeException('Please choose a PDF or document file.');
            }

            $oldPath = (string)$doc['file_path'];
            $pdo->prepare('UPDATE documents SET file_path = ? WHERE id = ?')->execute([$newPath, $id]);
            $syncedCount = doc_sync_pages_path($pdo, $oldPath, $newPath);
            doc_delete_if_unused($pdo, $oldPath, $id);

            flash('admin', $syncedCount > 0
                ? "PDF updated and synced across {$syncedCount} page(s)."
                : 'PDF updated.');
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT file_path FROM documents WHERE id = ?');
        $stmt->execute([$id]);
        $d = $stmt->fetch();
        $pdo->prepare('DELETE FROM documents WHERE id = ?')->execute([$id]);
        if ($d) {
            doc_delete_if_unused($pdo, $d['file_path'], $id);
        }
        flash('admin', 'Document removed.');
    }
    redirect('admin/documents');
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editDoc = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editDoc = $stmt->fetch() ?: null;
}

$docs = $pdo->query('SELECT * FROM documents ORDER BY doc_type ASC, sort_order ASC, id DESC')->fetchAll();
$allPages = $pdo->query('SELECT id, slug, title, content_html FROM pages')->fetchAll();

$docUsedMap = [];
foreach ($docs as $d) {
    $fp = (string)$d['file_path'];
    $used = [];
    foreach ($allPages as $pg) {
        if ($fp !== '' && str_contains((string)$pg['content_html'], $fp)) {
            $used[] = ['id' => (int)$pg['id'], 'slug' => $pg['slug'], 'title' => $pg['title']];
        }
    }
    $docUsedMap[(int)$d['id']] = $used;
}

$docTypes = [
    'mandatory_disclosure' => 'Mandatory Disclosure',
    'affiliation'          => 'Affiliation',
    'prospectus'           => 'Prospectus',
    'fee_structure'        => 'Fee Structure',
    'other'                => 'Other',
];

$adminTitle = 'Official Documents & Disclosures';
require_once __DIR__ . '/_layout_top.php';
?>

<?php if ($editDoc): ?>
<form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-stone-200 p-6 mb-6 space-y-4">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" value="<?= (int)$editDoc['id'] ?>">
    <div class="flex items-center justify-between gap-4">
        <h2 class="text-sm font-medium text-stone-900">Edit document</h2>
        <a href="<?= e(url('admin/documents')) ?>" class="text-xs font-medium text-stone-500 hover:text-stone-900">Cancel</a>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Title</label>
            <input type="text" name="title" required value="<?= e($editDoc['title']) ?>"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Category</label>
            <select name="doc_type" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                <?php foreach ($docTypes as $val => $label): ?>
                    <option value="<?= e($val) ?>" <?= $editDoc['doc_type'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Academic year</label>
            <input type="text" name="academic_year" value="<?= e($editDoc['academic_year']) ?>"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Order</label>
            <input type="number" name="sort_order" value="<?= (int)$editDoc['sort_order'] ?>"
                   class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Replace PDF (optional)</label>
            <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full text-xs text-stone-600">
        </div>
    </div>
    <div class="flex items-center justify-between pt-2 border-t border-stone-100">
        <a href="<?= e(upload_url($editDoc['file_path'])) ?>" target="_blank" class="text-xs font-medium text-[#A84F1A] hover:underline">View current PDF</a>
        <button type="submit" class="h-9 px-5 rounded-lg bg-[#162B4D] hover:opacity-95 text-white text-xs font-medium transition-opacity duration-150">Save changes</button>
    </div>
</form>
<?php else: ?>
<form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-stone-200 p-6 mb-6 grid grid-cols-1 md:grid-cols-6 gap-4 items-end">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="upload">
    <div class="md:col-span-2">
        <label class="block text-xs font-medium text-stone-600 mb-1.5">Title</label>
        <input type="text" name="title" required placeholder="Document title"
               class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
    </div>
    <div>
        <label class="block text-xs font-medium text-stone-600 mb-1.5">Category</label>
        <select name="doc_type" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
            <?php foreach ($docTypes as $val => $label): ?>
                <option value="<?= e($val) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-stone-600 mb-1.5">Academic year</label>
        <input type="text" name="academic_year" value="<?= e($defaultAcademicYear) ?>" placeholder="<?= e($defaultAcademicYear) ?>"
               class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
    </div>
    <div>
        <label class="block text-xs font-medium text-stone-600 mb-1.5">Order</label>
        <input type="number" name="sort_order" value="0"
               class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
    </div>
    <div>
        <label class="block text-xs font-medium text-stone-600 mb-1.5">PDF / file</label>
        <input type="file" name="file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="w-full text-xs text-stone-600">
    </div>
    <div class="md:col-span-6 flex justify-end">
        <button type="submit" class="h-9 px-5 rounded-lg bg-[#162B4D] hover:opacity-95 text-white text-xs font-medium transition-opacity duration-150">Upload PDF</button>
    </div>
</form>
<?php endif; ?>

<div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-stone-200 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-medium text-stone-900 tabular-nums">Documents (<?= count($docs) ?>)</h2>
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" id="adminDocSearch" placeholder="Search"
                   class="h-8 px-3 border border-stone-200 rounded-lg text-xs w-44 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
            <select id="adminDocTypeFilter" class="h-8 px-2.5 border border-stone-200 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                <option value="ALL">All categories</option>
                <?php foreach ($docTypes as $val => $label): ?>
                    <option value="<?= e($val) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-xs font-medium text-stone-500 border-b border-stone-200">
                <tr>
                    <th class="px-5 py-3 text-left">Title</th>
                    <th class="px-5 py-3 text-left">Type</th>
                    <th class="px-5 py-3 text-left">Year</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <?php foreach ($docs as $d):
                    $usedOn = $docUsedMap[(int)$d['id']] ?? [];
                    $confirmMsg = $usedOn
                        ? 'This document is linked on ' . count($usedOn) . ' page(s). Remove it from Documents & PDFs?'
                        : 'Delete this document?';
                ?>
                <tr class="admin-doc-row hover:bg-stone-50 transition-colors duration-150"
                    data-search="<?= e(strtolower($d['title'] . ' ' . $d['academic_year'])) ?>"
                    data-type="<?= e($d['doc_type']) ?>">
                    <td class="px-5 py-3.5">
                        <div class="font-medium text-stone-900"><?= e($d['title']) ?></div>
                        <?php if ($usedOn): ?>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-stone-500">
                                <span>Used on:</span>
                                <?php foreach ($usedOn as $up): ?>
                                    <a href="<?= e(url('admin/pages?edit=' . $up['id'])) ?>" class="px-2 py-0.5 rounded bg-stone-100 hover:bg-stone-200 text-stone-700 transition-colors duration-150"><?= e($up['slug']) ?></a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 text-xs text-stone-600 whitespace-nowrap"><?= e($docTypes[$d['doc_type']] ?? ucfirst(str_replace('_', ' ', $d['doc_type']))) ?></td>
                    <td class="px-5 py-3.5 text-xs text-stone-500 tabular-nums whitespace-nowrap"><?= e($d['academic_year']) ?></td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                        <a href="<?= e(upload_url($d['file_path'])) ?>" target="_blank" class="inline-flex items-center h-7 px-2.5 rounded-md border border-stone-200 text-xs text-stone-600 hover:bg-stone-100 transition-colors duration-150">View</a>
                        <a href="<?= e(url('admin/documents?edit=' . (int)$d['id'])) ?>" class="inline-flex items-center h-7 px-2.5 rounded-md border border-stone-200 text-xs text-stone-700 hover:bg-stone-100 transition-colors duration-150">Edit</a>
                        <form method="POST" enctype="multipart/form-data" class="inline doc-replace-form">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="replace">
                            <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                            <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="hidden doc-replace-input">
                            <button type="button" onclick="this.previousElementSibling.click()" class="inline-flex items-center h-7 px-2.5 rounded-md border border-stone-200 text-xs text-stone-700 hover:bg-stone-100 transition-colors duration-150">Update PDF</button>
                        </form>
                        <form method="POST" class="inline" data-confirm="<?= e($confirmMsg) ?>">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                            <button class="inline-flex items-center h-7 px-2.5 rounded-md bg-red-50 text-red-700 hover:bg-red-100 text-xs transition-colors duration-150">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.querySelectorAll('.doc-replace-input').forEach(function (inp) {
    inp.addEventListener('change', function () {
        if (this.files && this.files.length > 0) {
            this.closest('form').submit();
        }
    });
});

(function () {
    const searchEl = document.getElementById('adminDocSearch');
    const typeEl = document.getElementById('adminDocTypeFilter');
    const rows = document.querySelectorAll('.admin-doc-row');
    if (!searchEl || !typeEl || !rows.length) return;
    function applyDocFilter() {
        const q = searchEl.value.trim().toLowerCase();
        const t = typeEl.value;
        rows.forEach(function (row) {
            const hay = row.getAttribute('data-search') || '';
            const rType = row.getAttribute('data-type') || '';
            row.classList.toggle('hidden', !((!q || hay.includes(q)) && (t === 'ALL' || rType === t)));
        });
    }
    searchEl.addEventListener('input', applyDocFilter);
    typeEl.addEventListener('change', applyDocFilter);
})();
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
