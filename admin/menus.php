<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';

Auth::requireAdmin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $pdo->prepare('INSERT INTO menus (location, parent_id, title, url, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)')
            ->execute([
                'header',
                (int)($_POST['parent_id'] ?? 0),
                trim($_POST['title'] ?? ''),
                trim($_POST['url'] ?? '/'),
                (int)($_POST['sort_order'] ?? 0),
            ]);
        flash('admin', 'Navbar link added.');
    } elseif ($action === 'update') {
        $id = (int)$_POST['id'];
        $parentId = (int)($_POST['parent_id'] ?? 0);
        if ($parentId === $id) {
            $parentId = 0;
        }
        $pdo->prepare("UPDATE menus SET title = ?, url = ?, parent_id = ?, sort_order = ?, is_active = ? WHERE id = ? AND location = 'header'")
            ->execute([
                trim($_POST['title'] ?? ''),
                trim($_POST['url'] ?? '/'),
                $parentId,
                (int)($_POST['sort_order'] ?? 0),
                isset($_POST['is_active']) ? 1 : 0,
                $id,
            ]);
        flash('admin', 'Navbar link updated.');
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM menus WHERE (id = ? OR parent_id = ?) AND location = 'header'")->execute([$id, $id]);
        flash('admin', 'Navbar link deleted.');
    }
    redirect('admin/menus');
}

$rawMenus = $pdo->query("SELECT * FROM menus WHERE location = 'header' ORDER BY sort_order ASC, id ASC")->fetchAll();
$topHeader = [];
$childrenByParent = [];
foreach ($rawMenus as $row) {
    if ((int)$row['parent_id'] === 0) {
        $topHeader[] = $row;
    } else {
        $childrenByParent[(int)$row['parent_id']][] = $row;
    }
}

$topIds = array_flip(array_map(static fn($r) => (int)$r['id'], $topHeader));
$orphans = [];
foreach ($rawMenus as $row) {
    $pid = (int)$row['parent_id'];
    if ($pid !== 0 && !isset($topIds[$pid])) {
        $orphans[] = $row;
    }
}

$totalLinks = count($rawMenus);
$totalGroups = count($topHeader);

$adminTitle = 'Navbar Menu';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="space-y-6">
    <!-- Add New Header Link -->
    <section class="bg-white rounded-xl border border-stone-200 p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <h2 class="text-sm font-semibold text-stone-900">Add Navbar Link</h2>
                <p class="text-xs text-stone-500 mt-1">Create a top-level menu group or add a sub-link inside an existing group</p>
            </div>
            <a href="<?= e(url('admin/footer')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium text-[#A84F1A] hover:underline">
                <span>Footer Menu</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="add">
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-stone-600 mb-1">Parent Group</label>
                <select name="parent_id" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    <option value="0">Top Level (New Group)</option>
                    <?php foreach ($topHeader as $th): ?>
                        <option value="<?= (int)$th['id'] ?>"><?= e($th['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-stone-600 mb-1">Label</label>
                <input type="text" name="title" required class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]" placeholder="e.g. Admissions">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-stone-600 mb-1">URL / Slug</label>
                <input type="text" name="url" required class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]" placeholder="/admission">
            </div>
            <div class="md:col-span-1">
                <label class="block text-xs font-medium text-stone-600 mb-1">Order</label>
                <input type="number" name="sort_order" value="1" class="w-full h-9 px-2.5 border border-stone-200 rounded-lg text-sm text-stone-900 tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
            </div>
            <div class="md:col-span-2">
                <button type="submit" class="w-full h-9 inline-flex items-center justify-center gap-1.5 bg-[#162B4D] hover:bg-[#10203A] text-white font-medium px-4 rounded-lg text-sm transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    <span>Add Link</span>
                </button>
            </div>
        </form>
    </section>

    <!-- Group Summary & Quick Jump -->
    <?php if ($topHeader): ?>
        <div class="flex flex-wrap items-center justify-between gap-3 px-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-stone-500 mr-1">Groups:</span>
                <?php foreach ($topHeader as $th):
                    $subCount = count($childrenByParent[(int)$th['id']] ?? []);
                ?>
                    <a href="#menu-group-<?= (int)$th['id'] ?>" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-stone-200 hover:border-stone-300 hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                        <span><?= e($th['title']) ?></span>
                        <?php if ($subCount > 0): ?>
                            <span class="text-[11px] text-stone-400 tabular-nums"><?= $subCount ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="text-xs text-stone-500 tabular-nums">
                <?= $totalGroups ?> groups &middot; <?= $totalLinks ?> total links
            </div>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-xl border border-stone-200 p-8 text-center text-sm text-stone-500">
            No header menu links yet. Add a top-level link above to get started.
        </div>
    <?php endif; ?>

    <!-- Split Cards: One Card Per Top-Level Category -->
    <div class="space-y-4">
        <?php foreach ($topHeader as $parent):
            $parentId = (int)$parent['id'];
            $parentFormId = 'menuForm-' . $parentId;
            $subLinks = $childrenByParent[$parentId] ?? [];
            $subCount = count($subLinks);
        ?>
        <section id="menu-group-<?= $parentId ?>" class="bg-white rounded-xl border border-stone-200 overflow-hidden scroll-mt-6">
            <!-- Group Header (Top-Level Item) -->
            <div class="bg-stone-50/80 border-b border-stone-200 px-5 py-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-white border border-stone-200 text-[11px] font-medium text-stone-600">Top Level</span>
                        <h3 class="text-sm font-semibold text-stone-900"><?= e($parent['title']) ?></h3>
                    </div>
                    <span class="text-xs text-stone-500 tabular-nums">
                        <?= $subCount === 0 ? 'No sub-links' : $subCount . ($subCount === 1 ? ' sub-link' : ' sub-links') ?>
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                    <div class="md:col-span-2">
                        <select name="parent_id" form="<?= $parentFormId ?>" aria-label="Parent for <?= e($parent['title']) ?>" class="w-full h-9 px-2.5 border border-stone-200 rounded-lg text-xs text-stone-700 bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                            <option value="0" selected>Top Level</option>
                            <?php foreach ($topHeader as $th): if ((int)$th['id'] === $parentId) continue; ?>
                                <option value="<?= (int)$th['id'] ?>"><?= e($th['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <input type="text" name="title" form="<?= $parentFormId ?>" value="<?= e($parent['title']) ?>" aria-label="Title" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm font-medium text-stone-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div class="md:col-span-3">
                        <input type="text" name="url" form="<?= $parentFormId ?>" value="<?= e($parent['url']) ?>" aria-label="URL" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-700 bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div class="md:col-span-1">
                        <input type="number" name="sort_order" form="<?= $parentFormId ?>" value="<?= (int)$parent['sort_order'] ?>" aria-label="Order" class="w-full h-9 px-2.5 border border-stone-200 rounded-lg text-sm text-stone-900 bg-white tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                    </div>
                    <div class="md:col-span-1 flex items-center gap-2">
                        <label class="inline-flex items-center gap-1.5 text-xs text-stone-600 cursor-pointer">
                            <input type="checkbox" name="is_active" form="<?= $parentFormId ?>" <?= $parent['is_active'] ? 'checked' : '' ?> class="rounded border-stone-300 text-[#162B4D] focus:ring-[#162B4D]">
                            <span>Visible</span>
                        </label>
                    </div>
                    <div class="md:col-span-2 flex items-center justify-end gap-2">
                        <form id="<?= $parentFormId ?>" method="POST" class="inline">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= $parentId ?>">
                            <button type="submit" class="h-8 px-3 rounded-lg bg-[#162B4D] hover:bg-[#10203A] text-white text-xs font-medium transition-colors">Save</button>
                        </form>
                        <form method="POST" class="inline" data-confirm="<?= e($subCount > 0 ? 'Delete "' . $parent['title'] . '" and its ' . $subCount . ' sub-link' . ($subCount === 1 ? '' : 's') . '?' : 'Delete "' . $parent['title'] . '"?') ?>">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $parentId ?>">
                            <button type="submit" class="h-8 px-2.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200/70 text-xs font-medium transition-colors">Delete</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Sub-links inside this Group -->
            <?php if ($subLinks): ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-white border-b border-stone-100 text-xs font-medium text-stone-500">
                            <tr>
                                <th class="px-5 py-2.5 text-left w-44">Parent</th>
                                <th class="px-4 py-2.5 text-left">Sub-link Title</th>
                                <th class="px-4 py-2.5 text-left">URL</th>
                                <th class="px-4 py-2.5 text-left w-20">Order</th>
                                <th class="px-4 py-2.5 text-left w-20">Visible</th>
                                <th class="px-5 py-2.5 text-right w-36">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <?php foreach ($subLinks as $child):
                                $childId = (int)$child['id'];
                                $childFormId = 'menuForm-' . $childId;
                            ?>
                            <tr class="hover:bg-stone-50/50 transition-colors">
                                <td class="px-5 py-2.5">
                                    <select name="parent_id" form="<?= $childFormId ?>" class="w-full h-8 px-2 border border-stone-200 rounded-lg text-xs text-stone-700 bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                                        <option value="0">Top Level</option>
                                        <?php foreach ($topHeader as $th): if ((int)$th['id'] === $childId) continue; ?>
                                            <option value="<?= (int)$th['id'] ?>" <?= (int)$child['parent_id'] === (int)$th['id'] ? 'selected' : '' ?>><?= e($th['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 5.25v8.25a2.25 2.25 0 002.25 2.25h12m0 0l-3.75-3.75M18.75 15.75L15 19.5"/></svg>
                                        <input type="text" name="title" form="<?= $childFormId ?>" value="<?= e($child['title']) ?>" class="w-full h-8 px-2.5 border border-stone-200 rounded-lg text-sm text-stone-900 bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                                    </div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <input type="text" name="url" form="<?= $childFormId ?>" value="<?= e($child['url']) ?>" class="w-full h-8 px-2.5 border border-stone-200 rounded-lg text-sm text-stone-700 bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                                </td>
                                <td class="px-4 py-2.5">
                                    <input type="number" name="sort_order" form="<?= $childFormId ?>" value="<?= (int)$child['sort_order'] ?>" class="w-16 h-8 px-2 border border-stone-200 rounded-lg text-sm text-stone-900 bg-white tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                                </td>
                                <td class="px-4 py-2.5">
                                    <input type="checkbox" name="is_active" form="<?= $childFormId ?>" <?= $child['is_active'] ? 'checked' : '' ?> class="rounded border-stone-300 text-[#162B4D] focus:ring-[#162B4D]">
                                </td>
                                <td class="px-5 py-2.5 text-right whitespace-nowrap space-x-1.5">
                                    <form id="<?= $childFormId ?>" method="POST" class="inline">
                                        <?= Auth::csrfField() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id" value="<?= $childId ?>">
                                        <button type="submit" class="h-8 px-3 rounded-lg bg-[#162B4D] hover:bg-[#10203A] text-white text-xs font-medium transition-colors">Save</button>
                                    </form>
                                    <form method="POST" class="inline" data-confirm="<?= e('Delete "' . $child['title'] . '" from "' . $parent['title'] . '"?') ?>">
                                        <?= Auth::csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $childId ?>">
                                        <button type="submit" class="h-8 px-2.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200/70 text-xs font-medium transition-colors">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
        <?php endforeach; ?>

        <?php if ($orphans): ?>
        <section class="bg-white rounded-xl border border-stone-200 overflow-hidden">
            <div class="bg-stone-50/80 border-b border-stone-200 px-5 py-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-stone-900">Unassigned Sub-links</h3>
                <span class="text-xs text-stone-500 tabular-nums"><?= count($orphans) ?> links</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-stone-100">
                        <?php foreach ($orphans as $child):
                            $childId = (int)$child['id'];
                            $childFormId = 'menuForm-' . $childId;
                        ?>
                        <tr>
                            <td class="px-5 py-2.5 w-44">
                                <select name="parent_id" form="<?= $childFormId ?>" class="w-full h-8 px-2 border border-stone-200 rounded-lg text-xs text-stone-700 bg-white">
                                    <option value="0">Top Level</option>
                                    <?php foreach ($topHeader as $th): ?>
                                        <option value="<?= (int)$th['id'] ?>"><?= e($th['title']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="px-4 py-2.5"><input type="text" name="title" form="<?= $childFormId ?>" value="<?= e($child['title']) ?>" class="w-full h-8 px-2.5 border border-stone-200 rounded-lg text-sm"></td>
                            <td class="px-4 py-2.5"><input type="text" name="url" form="<?= $childFormId ?>" value="<?= e($child['url']) ?>" class="w-full h-8 px-2.5 border border-stone-200 rounded-lg text-sm"></td>
                            <td class="px-4 py-2.5 w-20"><input type="number" name="sort_order" form="<?= $childFormId ?>" value="<?= (int)$child['sort_order'] ?>" class="w-16 h-8 px-2 border border-stone-200 rounded-lg text-sm tabular-nums"></td>
                            <td class="px-4 py-2.5 w-20"><input type="checkbox" name="is_active" form="<?= $childFormId ?>" <?= $child['is_active'] ? 'checked' : '' ?> class="rounded border-stone-300"></td>
                            <td class="px-5 py-2.5 text-right whitespace-nowrap space-x-1.5 w-36">
                                <form id="<?= $childFormId ?>" method="POST" class="inline">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= $childId ?>">
                                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#162B4D] hover:bg-[#10203A] text-white text-xs font-medium transition-colors">Save</button>
                                </form>
                                <form method="POST" class="inline" data-confirm="<?= e('Delete "' . $child['title'] . '"?') ?>">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $childId ?>">
                                    <button type="submit" class="h-8 px-2.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200/70 text-xs font-medium transition-colors">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
