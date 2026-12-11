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
    if ($action === 'add_category') {
        $name = trim($_POST['name'] ?? '');
        $slug = slugify($name);
        if ($name === '' || $slug === '') {
            flash('admin', 'Valid category name is required.', 'error');
        } else {
            $stmt = $pdo->prepare('INSERT IGNORE INTO gallery_categories (slug, name, sort_order) VALUES (?, ?, ?)');
            $stmt->execute([$slug, $name, (int)($_POST['sort_order'] ?? 0)]);
            if ($stmt->rowCount() > 0) {
                flash('admin', 'Gallery category added.');
            } else {
                flash('admin', 'A category with this name already exists.', 'error');
            }
        }
    } elseif ($action === 'delete_category') {
        $catId = (int)($_POST['id'] ?? 0);
        if ($catId > 0) {
            $imgStmt = $pdo->prepare('SELECT image_path FROM gallery_items WHERE category_id = ?');
            $imgStmt->execute([$catId]);
            foreach ($imgStmt->fetchAll() as $imgRow) {
                Uploader::delete($imgRow['image_path']);
            }
            $delStmt = $pdo->prepare('DELETE FROM gallery_categories WHERE id = ?');
            $delStmt->execute([$catId]);
            if ($delStmt->rowCount() > 0) {
                flash('admin', 'Gallery category and its photos removed.');
            } else {
                flash('admin', 'Category not found.', 'error');
            }
        }
    } elseif ($action === 'upload') {
        try {
            $catId = (int)($_POST['category_id'] ?? 0);
            $catCheck = $pdo->prepare('SELECT id FROM gallery_categories WHERE id = ?');
            $catCheck->execute([$catId]);
            if (!$catCheck->fetchColumn()) {
                flash('admin', 'Please select a valid category first.', 'error');
            } elseif (empty($_FILES['image'])) {
                flash('admin', 'Please select a photo to upload.', 'error');
            } else {
                $title = trim($_POST['title'] ?? '');
                $path = Uploader::upload($_FILES['image'], 'gallery', 'image', 8);
                if ($path) {
                    $pdo->prepare('INSERT INTO gallery_items (category_id, title, image_path, is_active) VALUES (?, ?, ?, 1)')
                        ->execute([$catId, $title, $path]);
                    flash('admin', 'Photo uploaded to gallery.');
                } else {
                    flash('admin', 'Please select a photo to upload.', 'error');
                }
            }
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
        }
    } elseif ($action === 'delete_item') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $row = $pdo->prepare('SELECT image_path FROM gallery_items WHERE id = ?');
            $row->execute([$id]);
            if ($item = $row->fetch()) {
                Uploader::delete($item['image_path']);
            }
            $pdo->prepare('DELETE FROM gallery_items WHERE id = ?')->execute([$id]);
            flash('admin', 'Photo removed.');
        }
    }
    $rawReturnCat = $_POST['return_category'] ?? '';
    if ($rawReturnCat === 'videos') {
        redirect('admin/gallery?category=videos');
    }
    $returnCat = (int)$rawReturnCat;
    if ($action === 'delete_category' && $catId === $returnCat) {
        $returnCat = 0;
    }
    redirect('admin/gallery' . ($returnCat > 0 ? '?category=' . $returnCat : ''));
}

$rawFilterCat = $_GET['category'] ?? '';
$isVideosFilter = ($rawFilterCat === 'videos');
$filterCatId = $isVideosFilter ? 0 : (int)$rawFilterCat;
$filterValueAttr = $isVideosFilter ? 'videos' : (string)$filterCatId;

$categories = $pdo->query('SELECT gc.*, COUNT(gi.id) AS item_count FROM gallery_categories gc LEFT JOIN gallery_items gi ON gi.category_id = gc.id GROUP BY gc.id ORDER BY gc.sort_order ASC, gc.name ASC')->fetchAll();

$totalItemsCount = 0;
foreach ($categories as $c) {
    $totalItemsCount += (int)$c['item_count'];
}

$items = $pdo->query('SELECT gi.*, gc.name AS category_name FROM gallery_items gi JOIN gallery_categories gc ON gc.id = gi.category_id ORDER BY gi.id DESC')->fetchAll();

$visibleItemsCount = 0;
foreach ($items as $it) {
    if ($filterCatId === 0 || (int)$it['category_id'] === $filterCatId) {
        $visibleItemsCount++;
    }
}

$ytChannelUrl = setting('youtube_url', 'https://www.youtube.com/@sacnejodhpur') ?: 'https://www.youtube.com/@sacnejodhpur';
$ytVideos = [];
ob_start();
include __DIR__ . '/../views/partials/youtube-playlist.php';
ob_end_clean();

$adminTitle = 'Activities Gallery Manager';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-2 items-start gap-4 sm:gap-6 mb-6">
    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-stone-200 p-4 sm:p-6 space-y-4">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="upload">
        <input type="hidden" name="return_category" value="<?= e($filterValueAttr) ?>">
        <h2 class="text-sm font-semibold text-stone-900">Upload Photo to Gallery</h2>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1">Category</label>
            <select name="category_id" required class="w-full px-3 py-2 border border-stone-200 rounded-lg text-sm bg-white" <?= !$categories ? 'disabled' : '' ?>>
                <?php if (!$categories): ?>
                    <option value="">Add a category first</option>
                <?php else: foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $filterCatId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; endif; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1">Caption / Title</label>
            <input type="text" name="title" class="w-full px-3 py-2 border border-stone-200 rounded-lg text-sm" placeholder="Optional caption">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1">Photo</label>
            <input type="file" name="image" required accept="image/*" class="block w-full text-xs text-stone-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border file:border-stone-200 file:bg-[#F6F4EF] file:text-xs file:font-medium file:text-stone-700 hover:file:bg-stone-100 file:cursor-pointer" <?= !$categories ? 'disabled' : '' ?>>
        </div>
        <button type="submit" <?= !$categories ? 'disabled' : '' ?> class="w-full sm:w-auto bg-[#162B4D] hover:bg-[#10203A] disabled:opacity-50 text-white text-sm font-medium px-5 py-2 rounded-lg transition-colors">Upload Photo</button>
    </form>

    <div class="bg-white rounded-xl border border-stone-200 p-4 sm:p-6 space-y-5">
        <form method="POST" class="space-y-4">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="add_category">
            <input type="hidden" name="return_category" value="<?= e($filterValueAttr) ?>">
            <h2 class="text-sm font-semibold text-stone-900">Add Gallery Category</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-stone-600 mb-1">Category Name</label>
                    <input type="text" name="name" required class="w-full px-3 py-2 border border-stone-200 rounded-lg text-sm" placeholder="e.g. Science Fair">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Sort Order</label>
                    <input type="number" name="sort_order" value="10" class="w-full px-3 py-2 border border-stone-200 rounded-lg text-sm tabular-nums">
                </div>
            </div>
            <button type="submit" class="w-full sm:w-auto bg-stone-800 hover:bg-stone-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition-colors">Add Category</button>
        </form>

        <div class="pt-4 border-t border-stone-200">
            <h3 class="text-xs font-medium text-stone-500 mb-2">Existing Categories</h3>
            <?php if (!$categories): ?>
                <p class="text-xs text-stone-400">No categories added yet.</p>
            <?php else: ?>
                <div class="divide-y divide-stone-100 max-h-48 overflow-y-auto pr-2">
                    <?php foreach ($categories as $c): ?>
                        <div class="py-2 flex items-center justify-between gap-3 text-sm">
                            <div class="min-w-0 flex items-center gap-2">
                                <span class="font-medium text-stone-800 truncate"><?= e($c['name']) ?></span>
                                <span class="text-xs text-stone-400 tabular-nums">(<?= (int)$c['item_count'] ?>)</span>
                            </div>
                            <form method="POST" class="flex-shrink-0" data-confirm="Delete category &quot;<?= e($c['name']) ?>&quot; and all <?= (int)$c['item_count'] ?> photo(s) in it?">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <input type="hidden" name="return_category" value="<?= e($filterValueAttr) ?>">
                                <button type="submit" class="px-2 py-1 rounded text-xs font-medium text-red-600 hover:bg-red-50 transition-colors">Delete</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Category Filter -->
<div class="bg-white rounded-xl border border-stone-200 p-4 mb-6">
    <div class="flex flex-wrap items-center gap-2" id="galleryCategoryFilters">
        <span class="w-full sm:w-auto text-xs font-medium text-stone-500 sm:mr-1">Filter by category</span>
        <a href="gallery" data-category-filter="0" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors tabular-nums <?= (!$isVideosFilter && $filterCatId === 0) ? 'bg-[#162B4D] text-white' : 'bg-[#F6F4EF] border border-stone-200 text-stone-700 hover:bg-stone-100' ?>">
            All (<?= $totalItemsCount ?>)
        </a>
        <?php foreach ($categories as $c):
            $isActiveFilter = !$isVideosFilter && $filterCatId === (int)$c['id'];
        ?>
            <a href="gallery?category=<?= (int)$c['id'] ?>" data-category-filter="<?= (int)$c['id'] ?>" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors tabular-nums <?= $isActiveFilter ? 'bg-[#162B4D] text-white' : 'bg-[#F6F4EF] border border-stone-200 text-stone-700 hover:bg-stone-100' ?>">
                <?= e($c['name']) ?> (<?= (int)$c['item_count'] ?>)
            </a>
        <?php endforeach; ?>
        <a href="gallery?category=videos" data-category-filter="videos" data-category-id="videos" class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors tabular-nums <?= $isVideosFilter ? 'bg-[#162B4D] text-white' : 'bg-[#F6F4EF] border border-stone-200 text-stone-700 hover:bg-stone-100' ?>">
            Videos (<?= count($ytVideos) ?>)
        </a>
    </div>
</div>

<div id="galleryEmptyState" class="bg-white rounded-xl border border-stone-200 p-8 text-center text-sm text-stone-500 <?= ($isVideosFilter || $visibleItemsCount > 0) ? 'hidden' : '' ?>">
    No photos found in this category.
</div>

<?php if ($items): ?>
<div id="galleryGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4 <?= ($isVideosFilter || $visibleItemsCount === 0) ? 'hidden' : '' ?>">
    <?php foreach ($items as $it):
        $isItemHidden = $filterCatId > 0 && (int)$it['category_id'] !== $filterCatId;
    ?>
    <div data-category-id="<?= (int)$it['category_id'] ?>" class="bg-white rounded-xl border border-stone-200 overflow-hidden <?= $isItemHidden ? 'hidden' : '' ?>">
        <img src="<?= e(upload_url($it['image_path'])) ?>" alt="<?= e($it['title']) ?>" class="w-full h-32 sm:h-40 object-cover">
        <div class="p-3 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="text-xs font-medium text-[#A84F1A] truncate"><?= e($it['category_name']) ?></div>
                <div class="text-xs text-stone-600 truncate"><?= e($it['title'] ?: 'Untitled') ?></div>
            </div>
            <form method="POST" class="flex-shrink-0" data-confirm="Delete photo &quot;<?= e($it['title'] ?: 'Untitled') ?>&quot;?">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="action" value="delete_item">
                <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                <input type="hidden" name="return_category" value="<?= e($filterValueAttr) ?>">
                <button type="submit" class="px-2 py-1 rounded text-xs font-medium text-red-600 hover:bg-red-50 transition-colors">Delete</button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div id="gal-admin-videos-panel" class="space-y-4 <?= $isVideosFilter ? '' : 'hidden' ?>">
    <div class="bg-[#F6F4EF] border border-stone-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-0.5">
            <div class="text-xs font-semibold text-[#162B4D]">YouTube Channel Videos (Read-Only)</div>
            <p class="text-xs text-stone-600">Videos are automatically fetched/synced from the school's official YouTube channel (<span class="font-medium text-stone-800">@sacnejodhpur</span>) and are <span class="font-medium text-stone-800">not editable</span> from the admin panel.</p>
        </div>
        <a href="<?= e($ytChannelUrl) ?>" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg bg-[#162B4D] text-white text-xs font-medium hover:bg-[#10203A] transition-colors shrink-0">
            Open YouTube Channel &rarr;
        </a>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
        <?php foreach ($ytVideos as $v): ?>
            <a href="https://www.youtube.com/watch?v=<?= e($v['id']) ?>" target="_blank" rel="noopener noreferrer" class="group bg-white rounded-xl border border-stone-200 overflow-hidden hover:border-[#162B4D]/40 transition-colors">
                <div class="relative bg-stone-900">
                    <img src="https://i.ytimg.com/vi/<?= e($v['id']) ?>/hqdefault.jpg" alt="<?= e($v['title']) ?>" loading="lazy" class="w-full h-32 sm:h-40 object-cover">
                    <span class="absolute top-2 right-2 px-2 py-0.5 rounded bg-stone-900/75 text-white text-[10px] font-medium">Read-only</span>
                </div>
                <div class="p-3">
                    <div class="text-xs font-medium text-[#A84F1A]">YouTube Video</div>
                    <div class="text-xs text-stone-700 font-medium line-clamp-2 group-hover:text-[#162B4D] mt-0.5"><?= e($v['title']) ?></div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<script>
(function () {
    const filterContainer = document.getElementById('galleryCategoryFilters');
    if (!filterContainer) return;

    const pills = Array.from(filterContainer.querySelectorAll('[data-category-filter]'));
    const grid = document.getElementById('galleryGrid');
    const emptyState = document.getElementById('galleryEmptyState');
    const videosPanel = document.getElementById('gal-admin-videos-panel');
    const items = grid ? Array.from(grid.querySelectorAll('[data-category-id]')) : [];
    const uploadSelect = document.querySelector('form select[name="category_id"]');
    const returnInputs = Array.from(document.querySelectorAll('input[name="return_category"]'));

    const activeClasses = ['bg-[#162B4D]', 'text-white'];
    const inactiveClasses = ['bg-[#F6F4EF]', 'border', 'border-stone-200', 'text-stone-700', 'hover:bg-stone-100'];

    function setCategoryFilter(catKey) {
        const isVideos = catKey === 'videos';
        const catId = isVideos ? 0 : (Number(catKey) || 0);

        pills.forEach(function (pill) {
            const pVal = pill.dataset.categoryFilter;
            const isActive = isVideos ? (pVal === 'videos') : (pVal !== 'videos' && Number(pVal) === catId);
            pill.classList.remove.apply(pill.classList, isActive ? inactiveClasses : activeClasses);
            pill.classList.add.apply(pill.classList, isActive ? activeClasses : inactiveClasses);
        });

        if (isVideos) {
            if (grid) grid.classList.add('hidden');
            if (emptyState) emptyState.classList.add('hidden');
            if (videosPanel) videosPanel.classList.remove('hidden');
        } else {
            if (videosPanel) videosPanel.classList.add('hidden');
            let visibleCount = 0;
            items.forEach(function (card) {
                const match = catId === 0 || Number(card.dataset.categoryId) === catId;
                card.classList.toggle('hidden', !match);
                if (match) visibleCount++;
            });

            if (grid) grid.classList.toggle('hidden', visibleCount === 0);
            if (emptyState) emptyState.classList.toggle('hidden', visibleCount > 0);

            if (uploadSelect && catId > 0) {
                const hasOption = Array.from(uploadSelect.options).some(function (opt) {
                    return Number(opt.value) === catId;
                });
                if (hasOption) uploadSelect.value = String(catId);
            }
        }

        const returnVal = isVideos ? 'videos' : String(catId);
        returnInputs.forEach(function (input) {
            input.value = returnVal;
        });

        const url = new URL(window.location.href);
        if (isVideos) {
            url.searchParams.set('category', 'videos');
        } else if (catId > 0) {
            url.searchParams.set('category', String(catId));
        } else {
            url.searchParams.delete('category');
        }
        history.replaceState(null, '', url.toString());
    }

    filterContainer.addEventListener('click', function (e) {
        const pill = e.target.closest('[data-category-filter]');
        if (!pill) return;
        e.preventDefault();
        setCategoryFilter(pill.dataset.categoryFilter || '0');
    });
})();
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
