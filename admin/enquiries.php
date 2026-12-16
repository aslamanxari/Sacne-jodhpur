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
    if ($action === 'status') {
        $status = $_POST['status'] ?? 'reviewed';
        if (!in_array($status, ['new', 'reviewed', 'closed'], true)) {
            $status = 'reviewed';
        }
        $pdo->prepare('UPDATE enquiries SET status = ? WHERE id = ?')
            ->execute([$status, (int)$_POST['id']]);
        flash('admin', 'Enquiry status updated.');
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare('SELECT attachment_path FROM enquiries WHERE id = ?');
        $stmt->execute([$id]);
        if ($eq = $stmt->fetch()) {
            Uploader::delete($eq['attachment_path']);
        }
        $pdo->prepare('DELETE FROM enquiries WHERE id = ?')->execute([$id]);
        flash('admin', 'Enquiry deleted.');
    }
    $returnType = $_POST['return_type'] ?? '';
    if (!in_array($returnType, ['admission', 'contact', 'career'], true)) {
        $returnType = '';
    }
    redirect('admin/enquiries' . ($returnType !== '' ? '?type=' . $returnType : ''));
}

$filter = $_GET['type'] ?? '';
if (!in_array($filter, ['admission', 'contact', 'career'], true)) {
    $filter = '';
}
if ($filter !== '') {
    $stmt = $pdo->prepare('SELECT * FROM enquiries WHERE type = ? ORDER BY created_at DESC');
    $stmt->execute([$filter]);
    $enquiries = $stmt->fetchAll();
} else {
    $enquiries = $pdo->query('SELECT * FROM enquiries ORDER BY created_at DESC')->fetchAll();
}

$adminTitle = 'Enquiries & Applications Inbox';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="flex gap-2 mb-5">
    <?php foreach (['' => 'All', 'admission' => 'Admissions', 'contact' => 'Contact', 'career' => 'Careers'] as $k => $lbl): ?>
        <a href="enquiries<?= $k ? '?type=' . $k : '' ?>"
           data-preserve-scroll
           class="px-4 py-1.5 rounded-lg text-sm font-medium <?= $filter === $k ? 'bg-[#162B4D] text-white' : 'bg-white border text-slate-700' ?>">
            <?= e($lbl) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="space-y-4">
    <?php if (!$enquiries): ?>
        <div class="bg-white rounded-xl border p-8 text-center text-slate-400">No enquiries found.</div>
    <?php else: foreach ($enquiries as $eq):
        $payload = json_decode($eq['payload_json'] ?: '{}', true) ?: [];
    ?>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="flex flex-wrap justify-between items-start gap-4">
                <div>
                    <span class="px-2 py-0.5 rounded text-xs font-medium capitalize bg-slate-100 text-slate-700"><?= e($eq['type']) ?></span>
                    <span class="ml-2 font-bold text-slate-900"><?= e($eq['name']) ?></span>
                    <span class="ml-2 text-xs text-slate-500"><?= e(date('d M Y, h:i A', strtotime($eq['created_at']))) ?></span>
                    <div class="text-sm text-slate-600 mt-1">
                        <?= e($eq['phone']) ?> <?= $eq['email'] ? ' | ' . e($eq['email']) : '' ?>
                    </div>
                    <?php if ($eq['subject']): ?>
                        <div class="text-sm font-semibold text-slate-800 mt-2"><?= e($eq['subject']) ?></div>
                    <?php endif; ?>
                    <?php if ($payload): ?>
                        <div class="mt-2 text-xs text-slate-600 bg-slate-50 p-3 rounded-lg space-y-1">
                            <?php foreach ($payload as $pk => $pv): ?>
                                <div><span class="font-semibold capitalize"><?= e(str_replace('_', ' ', (string)$pk)) ?>:</span> <?= e((string)$pv) ?></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($eq['attachment_path']): ?>
                        <a href="<?= e(url('enquiry-file/' . (int)$eq['id'])) ?>" target="_blank" class="inline-block mt-2 text-xs text-[#D97736] font-semibold hover:underline">Download Attachment / Resume &nearr;</a>
                    <?php endif; ?>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" class="flex items-center gap-2">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="id" value="<?= (int)$eq['id'] ?>">
                        <input type="hidden" name="return_type" value="<?= e($filter) ?>">
                        <select name="status" onchange="this.form.submit()" class="px-2.5 py-1 border rounded text-xs">
                            <?php foreach (['new', 'reviewed', 'closed'] as $st): ?>
                                <option value="<?= $st ?>" <?= $eq['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <form method="POST" data-confirm="Delete this enquiry?">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$eq['id'] ?>">
                        <input type="hidden" name="return_type" value="<?= e($filter) ?>">
                        <button class="text-xs bg-red-100 text-red-700 px-2.5 py-1 rounded">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
