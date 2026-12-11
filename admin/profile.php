<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';

Auth::requireAdmin();
$pdo = db();
$user = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $name = trim($_POST['name'] ?? '');
    $newPass = $_POST['new_password'] ?? '';

    $pdo->prepare('UPDATE admin_users SET name = ? WHERE id = ?')->execute([$name, $user['id']]);
    $_SESSION['admin_user']['name'] = $name;

    if ($newPass !== '') {
        if (strlen($newPass) < 6) {
            flash('admin', 'Password must be at least 6 characters.', 'error');
            redirect('admin/profile');
        }
        $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($newPass, PASSWORD_DEFAULT), $user['id']]);
    }
    flash('admin', 'Admin profile updated.');
    redirect('admin/profile');
}

$adminTitle = 'Admin Profile';
require_once __DIR__ . '/_layout_top.php';
?>

<form method="POST" class="max-w-lg bg-white rounded-xl border border-slate-200 p-6 space-y-4">
    <?= Auth::csrfField() ?>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Admin Name</label>
        <input type="text" name="name" required value="<?= e($user['name']) ?>" class="w-full px-3 py-2 border rounded-lg">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Email (Login ID)</label>
        <input type="email" disabled value="<?= e($user['email']) ?>" class="w-full px-3 py-2 border rounded-lg bg-slate-50 text-slate-500">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">New Password (leave blank to keep current)</label>
        <input type="password" name="new_password" class="w-full px-3 py-2 border rounded-lg" placeholder="Min 6 characters">
    </div>
    <button type="submit" class="bg-[#162B4D] hover:bg-[#10203A] text-white font-semibold px-6 py-2 rounded-lg">Update Profile</button>
</form>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
