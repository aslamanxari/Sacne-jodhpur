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
        $title = trim($_POST['title'] ?? '');
        $url = trim($_POST['url'] ?? '/') ?: '/';
        if ($title === '') {
            flash('admin', 'Please enter a link label.', 'error');
        } else {
            $pdo->prepare('INSERT INTO menus (location, parent_id, title, url, sort_order, is_active) VALUES (?, 0, ?, ?, ?, 1)')
                ->execute([
                    'footer',
                    $title,
                    $url,
                    (int)($_POST['sort_order'] ?? 0),
                ]);
            flash('admin', 'Footer link added.');
        }
    } elseif ($action === 'update') {
        $title = trim($_POST['title'] ?? '');
        $url = trim($_POST['url'] ?? '/') ?: '/';
        if ($title === '') {
            flash('admin', 'Link label cannot be empty.', 'error');
        } else {
            $pdo->prepare("UPDATE menus SET title = ?, url = ?, sort_order = ?, is_active = ? WHERE id = ? AND location = 'footer'")
                ->execute([
                    $title,
                    $url,
                    (int)($_POST['sort_order'] ?? 0),
                    isset($_POST['is_active']) ? 1 : 0,
                    (int)$_POST['id'],
                ]);
            flash('admin', 'Footer link updated.');
        }
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM menus WHERE id = ? AND location = 'footer'")->execute([$id]);
        flash('admin', 'Footer link deleted.');
    }
    redirect('admin/footer');
}

$footerMenus = $pdo->query("SELECT * FROM menus WHERE location = 'footer' ORDER BY sort_order ASC, id ASC")->fetchAll();
$publishedPages = $pdo->query("SELECT slug, title FROM pages WHERE is_published = 1 ORDER BY title ASC")->fetchAll();
$publishedSlugMap = array_flip(array_map(static fn($p) => (string)$p['slug'], $publishedPages));

$adminTitle = 'Footer Menu Builder';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="bg-white rounded-xl border border-stone-200 p-6 mb-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-sm font-semibold text-stone-900">Add New Footer Link</h2>
            <p class="text-xs text-stone-500 mt-1">Manage Quick Links shown in the website footer. Contact details, map, and social links are in <a href="<?= e(url('admin/settings')) ?>" class="text-[#A84F1A] hover:underline">School Settings</a>.</p>
        </div>
        <a href="<?= e(url('admin/menus')) ?>" class="text-xs font-medium text-[#A84F1A] hover:underline">&larr; Manage Header Menu</a>
    </div>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="add">
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1">Label</label>
            <input type="text" name="title" required class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]" placeholder="e.g. Mandatory Disclosure">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1">URL / Slug</label>
            <input type="text" name="url" list="footerPageUrls" required class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]" placeholder="/mandatory-disclosure">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1">Order</label>
            <input type="number" name="sort_order" value="1" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm text-stone-900 tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
        </div>
        <button type="submit" class="h-9 bg-[#162B4D] hover:bg-[#10203A] text-white font-medium py-2 px-4 rounded-lg text-sm transition-colors">
            + Add Link
        </button>
    </form>
    <datalist id="footerPageUrls">
        <?php foreach ($publishedPages as $pg): ?>
            <option value="/<?= e($pg['slug']) ?>"><?= e($pg['title']) ?></option>
        <?php endforeach; ?>
    </datalist>
</div>

<div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-stone-200 flex items-center justify-between">
        <span class="text-sm font-semibold text-stone-900">Footer Quick Links</span>
        <span class="text-xs text-stone-500 tabular-nums"><?= count($footerMenus) ?> links</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-xs font-medium text-stone-500">
                <tr>
                    <th class="px-4 py-3 text-left">Title</th>
                    <th class="px-4 py-3 text-left">URL</th>
                    <th class="px-4 py-3 text-left">Order</th>
                    <th class="px-4 py-3 text-left">Visible</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <?php if (!$footerMenus): ?>
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-stone-500 text-sm">No footer links yet. Add one above.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($footerMenus as $m):
                    $formId = 'footerForm-' . (int)$m['id'];
                    $rawUrl = trim((string)($m['url'] ?? ''));
                    $isMissingSlug = false;
                    if ($rawUrl !== '' && $rawUrl !== '/' && !str_starts_with($rawUrl, '#') && !preg_match('#^https?://#i', $rawUrl)) {
                        $urlPath = ltrim((string)(parse_url($rawUrl, PHP_URL_PATH) ?? ''), '/');
                        if ($urlPath !== '' && preg_match('/^[a-zA-Z0-9_-]+$/', $urlPath) && !isset($publishedSlugMap[$urlPath])) {
                            $isMissingSlug = true;
                        }
                    }
                ?>
                <tr class="hover:bg-stone-50/50 transition-colors">
                    <td class="px-4 py-2.5"><input type="text" name="title" form="<?= $formId ?>" value="<?= e($m['title']) ?>" class="h-8 px-2.5 border border-stone-200 rounded-lg w-full text-sm text-stone-900 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]"></td>
                    <td class="px-4 py-2.5">
                        <input type="text" name="url" list="footerPageUrls" form="<?= $formId ?>" value="<?= e($m['url']) ?>" class="h-8 px-2.5 border border-stone-200 rounded-lg w-full text-sm text-stone-700 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]">
                        <?php if ($isMissingSlug): ?>
                            <div class="text-[11px] text-[#A84F1A] mt-1">Hidden on live site until a published page with this slug exists.</div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2.5"><input type="number" name="sort_order" form="<?= $formId ?>" value="<?= (int)$m['sort_order'] ?>" class="h-8 px-2 border border-stone-200 rounded-lg w-16 text-sm text-stone-900 tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/20 focus:border-[#162B4D]"></td>
                    <td class="px-4 py-2.5"><input type="checkbox" name="is_active" form="<?= $formId ?>" <?= $m['is_active'] ? 'checked' : '' ?> class="rounded border-stone-300 text-[#162B4D] focus:ring-[#162B4D]"></td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap space-x-1.5">
                        <form id="<?= $formId ?>" method="POST" class="inline">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <button type="submit" class="h-8 text-xs bg-[#162B4D] text-white px-3 rounded-lg hover:bg-[#10203A] font-medium transition-colors">Save</button>
                        </form>
                        <form method="POST" class="inline" data-confirm="<?= e('Delete footer link "' . $m['title'] . '"?') ?>">
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <button type="submit" class="h-8 text-xs bg-red-50 text-red-700 border border-red-200/70 px-2.5 rounded-lg hover:bg-red-100 font-medium transition-colors">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
