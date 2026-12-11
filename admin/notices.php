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
            $attachment = !empty($_FILES['attachment']['tmp_name']) ? Uploader::upload($_FILES['attachment'], 'notices', 'doc', 10) : null;
            $pdo->prepare('INSERT INTO notices (title, category, description, publish_date, attachment_path, is_pinned, is_active) VALUES (?,?,?,?,?,?,1)')
                ->execute([
                    trim($_POST['title'] ?? ''),
                    $_POST['category'] ?? 'notice',
                    trim($_POST['description'] ?? ''),
                    $_POST['publish_date'] ?: date('Y-m-d'),
                    $attachment,
                    isset($_POST['is_pinned']) ? 1 : 0,
                ]);
            flash('admin', 'Notice added.');
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare('SELECT attachment_path FROM notices WHERE id = ?');
        $stmt->execute([$id]);
        if ($n = $stmt->fetch()) {
            Uploader::delete($n['attachment_path']);
        }
        $pdo->prepare('DELETE FROM notices WHERE id = ?')->execute([$id]);
        flash('admin', 'Notice deleted.');
    } elseif ($action === 'toggle') {
        $pdo->prepare('UPDATE notices SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('admin', 'Notice visibility updated.');
    }
    redirect('admin/notices');
}

$notices = $pdo->query('SELECT * FROM notices ORDER BY is_pinned DESC, publish_date DESC, id DESC')->fetchAll();
$adminTitle = 'Notices & Events Manager';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <h2 class="font-bold text-slate-800 mb-4">Post New Notice / Event</h2>
    <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="add">
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Title</label>
            <input type="text" name="title" required class="w-full px-3 py-2 border rounded-lg text-sm">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Category</label>
                <select name="category" class="w-full px-3 py-2 border rounded-lg text-sm">
                    <option value="notice">Notice</option>
                    <option value="event">Event</option>
                    <option value="circular">Circular</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Publish Date</label>
                <input type="date" name="publish_date" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 border rounded-lg text-sm">
            </div>
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-slate-600 mb-1">Details</label>
            <textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Attachment (PDF/Image Optional)</label>
            <input type="file" name="attachment" class="text-sm">
        </div>
        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_pinned"> Pin to Top</label>
            <button type="submit" class="bg-[#162B4D] hover:opacity-95 text-white text-sm font-medium px-5 py-2 rounded-lg">Publish</button>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs font-medium text-slate-500">
            <tr>
                <th class="px-5 py-3 text-left">Title</th>
                <th class="px-5 py-3 text-left">Category</th>
                <th class="px-5 py-3 text-left">Date</th>
                <th class="px-5 py-3 text-left">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($notices as $n): ?>
            <tr>
                <td class="px-5 py-3 font-medium">
                    <?= $n['is_pinned'] ? '<span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 text-xs font-medium mr-1.5">Pinned</span>' : '' ?>
                    <?= e($n['title']) ?>
                </td>
                <td class="px-5 py-3 capitalize text-xs"><?= e($n['category']) ?></td>
                <td class="px-5 py-3 text-xs text-slate-500"><?= $n['publish_date'] ? e(date('d M Y', strtotime($n['publish_date']))) : '' ?></td>
                <td class="px-5 py-3">
                    <form method="POST" class="inline">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                        <button class="px-2 py-0.5 rounded-full text-xs <?= $n['is_active'] ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' ?>">
                            <?= $n['is_active'] ? 'Active' : 'Hidden' ?>
                        </button>
                    </form>
                </td>
                <td class="px-5 py-3 text-right">
                    <form method="POST" class="inline" data-confirm="Delete this notice?">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                        <button class="text-xs bg-red-100 text-red-700 px-2.5 py-1 rounded">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
