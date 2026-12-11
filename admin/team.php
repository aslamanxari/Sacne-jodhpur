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
            $photo = !empty($_FILES['photo']['tmp_name']) ? Uploader::upload($_FILES['photo'], 'team', 'image', 5) : null;
            $pdo->prepare('INSERT INTO team_members (name, designation, group_type, bio, photo_path, sort_order, is_active) VALUES (?,?,?,?,?,?,1)')
                ->execute([
                    trim($_POST['name'] ?? ''),
                    trim($_POST['designation'] ?? ''),
                    $_POST['group_type'] ?? 'governing_council',
                    trim($_POST['bio'] ?? ''),
                    $photo,
                    (int)($_POST['sort_order'] ?? 0),
                ]);
            flash('admin', 'Member added.');
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare('SELECT photo_path FROM team_members WHERE id = ?');
        $stmt->execute([$id]);
        if ($m = $stmt->fetch()) {
            Uploader::delete($m['photo_path']);
        }
        $pdo->prepare('DELETE FROM team_members WHERE id = ?')->execute([$id]);
        flash('admin', 'Member removed.');
    }
    redirect('admin/team');
}

$members = $pdo->query('SELECT * FROM team_members ORDER BY group_type ASC, sort_order ASC')->fetchAll();
$adminTitle = 'Governing Council & Faculty';
require_once __DIR__ . '/_layout_top.php';
?>

<form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-slate-200 p-6 mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="action" value="add">
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Full Name</label>
        <input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Designation</label>
        <input type="text" name="designation" required class="w-full px-3 py-2 border rounded-lg text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Group</label>
        <select name="group_type" class="w-full px-3 py-2 border rounded-lg text-sm">
            <option value="director">Director</option>
            <option value="governing_council">Governing Council</option>
            <option value="consultant">Consultant</option>
            <option value="faculty">Faculty</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Short Bio / Note</label>
        <input type="text" name="bio" class="w-full px-3 py-2 border rounded-lg text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Order</label>
        <input type="number" name="sort_order" value="0" class="w-full px-3 py-2 border rounded-lg text-sm">
    </div>
    <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Photo</label>
        <input type="file" name="photo" accept="image/*" class="text-xs">
    </div>
    <div class="md:col-span-3 flex justify-end">
        <button type="submit" class="bg-[#162B4D] hover:opacity-95 text-white text-sm font-medium px-5 py-2 rounded-lg">+ Add Member</button>
    </div>
</form>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs font-medium text-slate-500">
            <tr>
                <th class="px-5 py-3 text-left">Name</th>
                <th class="px-5 py-3 text-left">Designation</th>
                <th class="px-5 py-3 text-left">Group</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($members as $m): ?>
            <tr>
                <td class="px-5 py-3 font-medium"><?= e($m['name']) ?></td>
                <td class="px-5 py-3 text-slate-600"><?= e($m['designation']) ?></td>
                <td class="px-5 py-3 text-xs capitalize"><?= e(str_replace('_', ' ', $m['group_type'])) ?></td>
                <td class="px-5 py-3 text-right">
                    <form method="POST" class="inline" data-confirm="Remove this member?">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                        <button class="text-xs text-red-600 hover:underline px-1.5 py-1">Remove</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
