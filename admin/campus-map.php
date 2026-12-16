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

    if ($action === 'save') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $photoPath = trim($_POST['existing_photo'] ?? '');
            $videoPath = trim($_POST['existing_video'] ?? '');

            if (!empty($_FILES['photo']['tmp_name'])) {
                $photoPath = Uploader::upload($_FILES['photo'], 'campus_map', 'image', 10) ?? $photoPath;
            }
            if (isset($_POST['video_url'])) {
                $videoUrl = trim((string)$_POST['video_url']);
                if ($videoUrl !== '' && !preg_match('#^https?://(?:www\.|m\.)?(?:youtube\.com|youtu\.be|youtube-nocookie\.com)/#i', $videoUrl)) {
                    throw new RuntimeException('Please enter a valid YouTube video link (youtube.com or youtu.be). Direct video uploads are disabled.');
                }
                $videoPath = $videoUrl;
            }

            $params = [
                trim($_POST['title'] ?? ''),
                trim($_POST['zone_label'] ?? ''),
                trim($_POST['description'] ?? ''),
                (float)($_POST['x_percent'] ?? 50),
                (float)($_POST['y_percent'] ?? 50),
                trim($_POST['icon_type'] ?? '') ?: 'building',
                $photoPath,
                $videoPath,
                (int)($_POST['sort_order'] ?? 0),
                isset($_POST['is_active']) ? 1 : 0,
            ];

            if ($id > 0) {
                $params[] = $id;
                $pdo->prepare('UPDATE campus_map_pins SET title=?, zone_label=?, description=?, x_percent=?, y_percent=?, icon_type=?, photo_path=?, video_path=?, sort_order=?, is_active=? WHERE id=?')
                    ->execute($params);
                flash('admin', 'Campus map pin updated.');
            } else {
                $pdo->prepare('INSERT INTO campus_map_pins (title, zone_label, description, x_percent, y_percent, icon_type, photo_path, video_path, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute($params);
                flash('admin', 'New campus map pin added.');
            }
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
            redirect($id > 0 ? 'admin/campus-map?edit=' . $id : 'admin/campus-map');
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare('SELECT photo_path, video_path FROM campus_map_pins WHERE id = ?');
        $stmt->execute([$id]);
        if ($pin = $stmt->fetch()) {
            Uploader::delete($pin['photo_path']);
            Uploader::delete($pin['video_path']);
        }
        $pdo->prepare('DELETE FROM campus_map_pins WHERE id = ?')->execute([$id]);
        flash('admin', 'Pin removed.');
    }

    redirect('admin/campus-map');
}

$pins = $pdo->query('SELECT * FROM campus_map_pins ORDER BY sort_order ASC, id ASC')->fetchAll();
$editPin = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM campus_map_pins WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $editPin = $st->fetch();
}

$adminTitle = 'Interactive Campus Map Pins';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-8">
    <!-- Clickable Coordinate Picker -->
    <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-800 mb-2">Click on Map to Set Pin Coordinates (X%, Y%)</h2>
        <p class="text-xs text-slate-500 mb-3">Click anywhere on the campus illustration to automatically fill X% and Y% in the form.</p>
        <div id="adminMapCanvas" class="relative rounded-xl overflow-hidden border border-slate-200 cursor-crosshair bg-[#F6F4EF]">
            <img src="<?= e(upload_url(setting('campus_map_image', 'campus-map/campus-map-isometric.jpg') ?: 'campus-map/campus-map-isometric.jpg')) ?>" alt="Campus Map" class="w-full h-auto block select-none">
            <?php foreach ($pins as $pn): ?>
                <a href="campus-map?edit=<?= (int)$pn['id'] ?>"
                   title="<?= e($pn['title']) ?>"
                   style="left: <?= e((string)$pn['x_percent']) ?>%; top: <?= e((string)$pn['y_percent']) ?>%;"
                   class="absolute -translate-x-1/2 -translate-y-1/2 w-7 h-7 rounded-full bg-amber-500 text-slate-950 font-bold text-xs flex items-center justify-center shadow-lg border-2 border-white hover:scale-110 transition">
                    <?= (int)$pn['sort_order'] ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Add / Edit Pin Form -->
    <?php $ep = $editPin ?: ['id' => 0, 'title' => '', 'zone_label' => '', 'description' => '', 'x_percent' => '50', 'y_percent' => '50', 'icon_type' => 'building', 'photo_path' => '', 'video_path' => '', 'sort_order' => count($pins) + 1, 'is_active' => 1]; ?>
    <form method="POST" enctype="multipart/form-data" class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$ep['id'] ?>">
        <input type="hidden" name="existing_photo" value="<?= e($ep['photo_path']) ?>">
        <input type="hidden" name="existing_video" value="<?= e($ep['video_path']) ?>">
        <input type="hidden" name="icon_type" value="<?= e($ep['icon_type'] ?: 'building') ?>">

        <div class="flex justify-between items-center border-b pb-2">
            <h2 class="font-bold text-slate-800"><?= $ep['id'] ? 'Edit Pin: ' . e($ep['title']) : 'Add New Campus Pin' ?></h2>
            <?php if ($ep['id']): ?>
                <a href="campus-map" class="text-xs text-[#D97736] hover:underline">+ New Pin</a>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Building / Zone Title</label>
                <input type="text" name="title" required value="<?= e($ep['title']) ?>" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Subtitle / Tag</label>
                <input type="text" name="zone_label" value="<?= e($ep['zone_label']) ?>" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">X Position (%)</label>
                <input type="number" step="0.01" name="x_percent" id="xInput" value="<?= e((string)$ep['x_percent']) ?>" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm tabular-nums">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Y Position (%)</label>
                <input type="number" step="0.01" name="y_percent" id="yInput" value="<?= e((string)$ep['y_percent']) ?>" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm tabular-nums">
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1">Description (shown on hover/click)</label>
            <textarea name="description" rows="2" class="w-full px-3 py-2 border border-stone-200 rounded-lg text-sm"><?= e($ep['description']) ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Upload Photo (for Hover Card)</label>
                <input type="file" name="photo" accept="image/*" class="text-xs w-full text-stone-600">
                <?php if ($ep['photo_path']): ?>
                    <img src="<?= e(upload_url($ep['photo_path'])) ?>" class="h-14 mt-2 rounded border border-stone-200 object-cover">
                <?php endif; ?>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">YouTube Video Link (optional)</label>
                <input type="url" name="video_url" value="<?= e($ep['video_path']) ?>" placeholder="https://www.youtube.com/watch?v=..." class="w-full h-9 px-3 border border-stone-200 rounded-lg text-xs">
                <p class="text-xs text-stone-400 mt-1">Only YouTube links are supported (youtube.com / youtu.be).</p>
            </div>
        </div>

        <div class="flex items-center justify-between pt-2">
            <div class="flex items-center gap-4 text-sm text-stone-700">
                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" <?= $ep['is_active'] ? 'checked' : '' ?>> Active</label>
                <label class="flex items-center gap-1.5">Order: <input type="number" name="sort_order" value="<?= (int)$ep['sort_order'] ?>" class="w-16 h-8 px-2 border border-stone-200 rounded text-xs tabular-nums"></label>
            </div>
            <button type="submit" class="h-9 px-5 rounded-lg bg-[#162B4D] hover:opacity-95 text-white text-xs font-medium transition-opacity duration-150">Save Pin</button>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-xs font-medium text-slate-500">
            <tr>
                <th class="px-5 py-3 text-left">#</th>
                <th class="px-5 py-3 text-left">Zone Title</th>
                <th class="px-5 py-3 text-left">Coords (X%, Y%)</th>
                <th class="px-5 py-3 text-left">Media</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($pins as $pn): ?>
            <tr>
                <td class="px-5 py-3 font-bold"><?= (int)$pn['sort_order'] ?></td>
                <td class="px-5 py-3">
                    <div class="font-semibold text-slate-800"><?= e($pn['title']) ?></div>
                    <div class="text-xs text-slate-500"><?= e($pn['zone_label']) ?></div>
                </td>
                <td class="px-5 py-3 font-mono text-xs"><?= e((string)$pn['x_percent']) ?>%, <?= e((string)$pn['y_percent']) ?>%</td>
                <td class="px-5 py-3 text-xs space-x-2">
                    <?php if ($pn['photo_path']): ?><span class="bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded">Photo</span><?php endif; ?>
                    <?php if ($pn['video_path']): ?><span class="bg-amber-100 text-amber-800 px-2 py-0.5 rounded">Video</span><?php endif; ?>
                </td>
                <td class="px-5 py-3 text-right space-x-2">
                    <a href="campus-map?edit=<?= (int)$pn['id'] ?>" class="text-xs bg-slate-800 text-white px-3 py-1 rounded">Edit</a>
                    <form method="POST" class="inline" data-confirm="Delete this campus map pin?">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$pn['id'] ?>">
                        <button class="text-xs bg-red-100 text-red-700 px-2.5 py-1 rounded">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
document.getElementById('adminMapCanvas')?.addEventListener('click', function (e) {
    if (e.target.tagName === 'A') return;
    const rect = this.getBoundingClientRect();
    const x = (((e.clientX - rect.left) / rect.width) * 100).toFixed(2);
    const y = (((e.clientY - rect.top) / rect.height) * 100).toFixed(2);
    document.getElementById('xInput').value = x;
    document.getElementById('yInput').value = y;
});
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
