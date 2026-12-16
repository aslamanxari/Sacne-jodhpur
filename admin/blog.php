<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Uploader.php';

Auth::requireAdmin();
$pdo = db();

function blog_extract_upload_paths(string $html): array
{
    if ($html === '') {
        return [];
    }
    if (!preg_match_all('#/public/uploads/(blog/[^"\'\s<>]+)#i', $html, $matches)) {
        return [];
    }
    return array_values(array_unique($matches[1]));
}

function blog_delete_unused_upload(PDO $pdo, ?string $relPath, int $excludePostId = 0): void
{
    if (!$relPath || str_starts_with($relPath, 'http')) {
        return;
    }
    $stmt = $pdo->prepare('SELECT id FROM blog_posts WHERE id != ? AND (image_path = ? OR content_html LIKE ?) LIMIT 1');
    $stmt->execute([$excludePostId, $relPath, '%' . $relPath . '%']);
    if ($stmt->fetch()) {
        return;
    }
    Uploader::delete($relPath);
}

function blog_cleanup_empty_dir(string $slug): void
{
    $cleanSlug = trim((string)preg_replace('/[^a-zA-Z0-9_-]/', '', $slug), '-_');
    if ($cleanSlug === '') {
        return;
    }
    $dir = UPLOAD_PATH . '/blog/' . $cleanSlug;
    if (is_dir($dir)) {
        $items = @scandir($dir);
        if ($items !== false && count($items) <= 2) {
            @rmdir($dir);
        }
    }
}

function blog_move_general_uploads(string $html, string $targetSlug): string
{
    $cleanSlug = trim((string)preg_replace('/[^a-zA-Z0-9_-]/', '', $targetSlug), '-_');
    if ($html === '' || $cleanSlug === '' || $cleanSlug === 'general') {
        return $html;
    }
    if (!preg_match_all('#/public/uploads/(blog/general/([^"\'\s<>]+))#i', $html, $matches, PREG_SET_ORDER)) {
        return $html;
    }
    $targetDir = UPLOAD_PATH . '/blog/' . $cleanSlug;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return $html;
    }
    foreach ($matches as $m) {
        $oldRel = $m[1];
        $fileName = basename($m[2]);
        $newRel = 'blog/' . $cleanSlug . '/' . $fileName;
        $oldAbs = UPLOAD_PATH . '/' . $oldRel;
        $newAbs = UPLOAD_PATH . '/' . $newRel;
        if (is_file($oldAbs) && @rename($oldAbs, $newAbs)) {
            $html = str_replace($oldRel, $newRel, $html);
        }
    }
    blog_cleanup_empty_dir('general');
    return $html;
}

function blog_unique_slug(PDO $pdo, string $rawSlug, int $excludeId = 0): string
{
    $base = strtolower(trim($rawSlug));
    $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
    $base = trim($base, '-') ?: 'post-' . time();

    $slug = $base;
    $suffix = 2;
    $stmt = $pdo->prepare('SELECT id FROM blog_posts WHERE slug = ? AND id != ? LIMIT 1');
    while (true) {
        $stmt->execute([$slug, $excludeId]);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $suffix;
        $suffix++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_header') {
        $badge = trim($_POST['blog_badge'] ?? '');
        $heading = trim($_POST['blog_heading'] ?? '');
        $subHeading = trim($_POST['blog_sub_heading'] ?? '');
        if ($heading === '') {
            flash('admin', 'Blog page heading is required.', 'error');
            redirect('admin/blog');
        }
        $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value, setting_group) VALUES (?,?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        $stmt->execute(['blog_badge', $badge, 'blog']);
        $stmt->execute(['blog_heading', $heading, 'blog']);
        $stmt->execute(['blog_sub_heading', $subHeading, 'blog']);
        flash('admin', 'Blog page header settings saved.');
        redirect('admin/blog');
    }

    if ($action === 'add_category') {
        $name = trim($_POST['category_name'] ?? '');
        if ($name !== '') {
            $catSlug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $name), '-')) ?: ('cat-' . time());
            $exists = $pdo->prepare('SELECT id FROM blog_categories WHERE slug = ? OR name = ? LIMIT 1');
            $exists->execute([$catSlug, $name]);
            if ($exists->fetch()) {
                flash('admin', 'Category already exists.', 'error');
            } else {
                $maxOrder = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM blog_categories')->fetchColumn();
                $pdo->prepare('INSERT INTO blog_categories (name, slug, sort_order, is_active) VALUES (?,?,?,1)')
                    ->execute([$name, $catSlug, $maxOrder + 1]);
                flash('admin', 'Category "' . $name . '" added.');
            }
        }
        redirect('admin/blog');
    }

    if ($action === 'delete_category') {
        $catId = (int)($_POST['id'] ?? 0);
        if ($catId > 0) {
            $pdo->prepare('DELETE FROM blog_categories WHERE id = ?')->execute([$catId]);
            flash('admin', 'Category removed.');
        }
        redirect('admin/blog');
    }

    if ($action === 'save_post') {
        try {
            $id = (int)($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            if ($title === '') {
                throw new RuntimeException('Article title is required.');
            }

            $rawSlug = trim($_POST['slug'] ?? '') ?: $title;
            $slug = blog_unique_slug($pdo, $rawSlug, $id);
            $category = trim($_POST['category'] ?? '') ?: 'School updates';
            $author = trim($_POST['author'] ?? '') ?: setting('site_short_name', 'SACNE');
            $publishDate = trim($_POST['publish_date'] ?? '') ?: date('Y-m-d');
            $summary = trim($_POST['summary'] ?? '');
            $contentHtml = sanitize_html((string)($_POST['content_html'] ?? ''));
            $metaTitle = trim($_POST['meta_title'] ?? '');
            $metaDesc = trim($_POST['meta_description'] ?? '');
            $primaryKeywords = trim($_POST['primary_keywords'] ?? '');
            $isPublished = isset($_POST['is_published']) ? 1 : 0;

            $existing = null;
            if ($id > 0) {
                $stmtEx = $pdo->prepare('SELECT * FROM blog_posts WHERE id = ? LIMIT 1');
                $stmtEx->execute([$id]);
                $existing = $stmtEx->fetch();
                if (!$existing) {
                    throw new RuntimeException('Article not found.');
                }
            }

            $contentHtml = blog_move_general_uploads($contentHtml, $slug);

            $imagePath = $existing['image_path'] ?? null;
            $removeRequested = isset($_POST['remove_image']);
            if ($removeRequested && $imagePath) {
                blog_delete_unused_upload($pdo, $imagePath, $id);
                $imagePath = null;
            }
            if (!empty($_FILES['image_file']['tmp_name'])) {
                $uploaded = Uploader::uploadWebp($_FILES['image_file'], 'blog/' . $slug, 10, 90);
                if ($uploaded) {
                    if ($imagePath && !str_starts_with($imagePath, 'http')) {
                        blog_delete_unused_upload($pdo, $imagePath, $id);
                    }
                    $imagePath = $uploaded;
                }
            } elseif (!$removeRequested && isset($_POST['image_url']) && trim($_POST['image_url']) !== '') {
                $imageUrl = trim($_POST['image_url']);
                if (preg_match('#^https?://#i', $imageUrl)) {
                    if ($imagePath && !str_starts_with($imagePath, 'http')) {
                        blog_delete_unused_upload($pdo, $imagePath, $id);
                    }
                    $imagePath = $imageUrl;
                }
            }

            if ($id > 0) {
                $oldInlineImages = blog_extract_upload_paths((string)($existing['content_html'] ?? ''));
                $newInlineImages = blog_extract_upload_paths($contentHtml);
                foreach (array_diff($oldInlineImages, $newInlineImages) as $removedPath) {
                    blog_delete_unused_upload($pdo, $removedPath, $id);
                }
                $pdo->prepare('UPDATE blog_posts SET title=?, slug=?, category=?, author=?, publish_date=?, summary=?, content_html=?, image_path=?, meta_title=?, meta_description=?, primary_keywords=?, is_published=? WHERE id=?')
                    ->execute([$title, $slug, $category, $author, $publishDate, $summary, $contentHtml, $imagePath, $metaTitle, $metaDesc, $primaryKeywords, $isPublished, $id]);
                blog_cleanup_empty_dir($slug);
                flash('admin', 'Article updated.');
            } else {
                $pdo->prepare('INSERT INTO blog_posts (title, slug, category, author, publish_date, summary, content_html, image_path, meta_title, meta_description, primary_keywords, is_published) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$title, $slug, $category, $author, $publishDate, $summary, $contentHtml, $imagePath, $metaTitle, $metaDesc, $primaryKeywords, $isPublished]);
                flash('admin', 'Article published.');
            }
        } catch (Throwable $ex) {
            flash('admin', $ex->getMessage(), 'error');
        }
        redirect('admin/blog');
    }

    if ($action === 'toggle_post') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE blog_posts SET is_published = 1 - is_published WHERE id = ?')->execute([$id]);
        flash('admin', 'Article visibility updated.');
        redirect('admin/blog');
    }

    if ($action === 'delete_inline_image') {
        header('Content-Type: application/json; charset=utf-8');
        $src = trim((string)($_POST['src'] ?? ''));
        $paths = blog_extract_upload_paths($src);
        foreach ($paths as $p) {
            blog_delete_unused_upload($pdo, $p, 0);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'delete_post') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT slug, image_path, video_path, content_html FROM blog_posts WHERE id = ?');
        $stmt->execute([$id]);
        if ($row = $stmt->fetch()) {
            blog_delete_unused_upload($pdo, $row['image_path'] ?? null, $id);
            Uploader::delete($row['video_path'] ?? null);
            foreach (blog_extract_upload_paths((string)($row['content_html'] ?? '')) as $inlinePath) {
                blog_delete_unused_upload($pdo, $inlinePath, $id);
            }
            $pdo->prepare('DELETE FROM blog_posts WHERE id = ?')->execute([$id]);
            blog_cleanup_empty_dir((string)($row['slug'] ?? ''));
        } else {
            $pdo->prepare('DELETE FROM blog_posts WHERE id = ?')->execute([$id]);
        }
        flash('admin', 'Article deleted.');
        redirect('admin/blog');
    }
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$isCreating = isset($_GET['new']);
$editPost = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM blog_posts WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editPost = $stmt->fetch() ?: null;
}

$categories = $pdo->query('SELECT * FROM blog_categories ORDER BY sort_order ASC, id ASC')->fetchAll();
$posts = $pdo->query('SELECT * FROM blog_posts ORDER BY publish_date DESC, id DESC')->fetchAll();

$blogBadge = setting('blog_badge', 'School journal');
$blogHeading = setting('blog_heading', 'Blog & Resources');
$blogSubHeading = setting('blog_sub_heading', 'Reflections on integral education, student activities, and campus life.');

$adminTitle = 'Blog & Articles';
require_once __DIR__ . '/_layout_top.php';
?>

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <p class="text-sm text-stone-600">
        Manage articles, categories, and header copy for <a href="<?= e(url('blog')) ?>" target="_blank" class="text-[#A84F1A] hover:underline font-medium">/blog</a>
    </p>
    <div class="flex items-center gap-2">
        <a href="<?= e(url('blog')) ?>" target="_blank"
           class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors duration-150">
            <span>View live blog</span>
            <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
        </a>
        <?php if (!$editPost && !$isCreating): ?>
            <a href="<?= e(url('admin/blog?new=1')) ?>"
               class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-[#162B4D] hover:opacity-95 text-white text-xs font-medium transition-opacity duration-150">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>New article</span>
            </a>
        <?php else: ?>
            <a href="<?= e(url('admin/blog')) ?>"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-stone-200 bg-white hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors duration-150">
                <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                <span>All articles</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($editPost || $isCreating):
    $formPost = $editPost ?: [
        'id' => 0,
        'title' => '',
        'slug' => '',
        'category' => $categories[0]['name'] ?? 'Integral Education',
        'author' => setting('site_short_name', 'SACNE'),
        'publish_date' => date('Y-m-d'),
        'summary' => '',
        'content_html' => '',
        'image_path' => '',
        'meta_title' => '',
        'meta_description' => '',
        'primary_keywords' => '',
        'is_published' => 1,
    ];
    $currentImg = (string)($formPost['image_path'] ?? '');
    $isExternalImg = str_starts_with($currentImg, 'http://') || str_starts_with($currentImg, 'https://');
?>
<div class="bg-white rounded-xl border border-stone-200 p-6 mb-6">
    <h2 class="text-base font-medium text-stone-900 mb-5">
        <?= $editPost ? 'Edit article' : 'New article' ?>
    </h2>
    <form method="POST" enctype="multipart/form-data" id="blogPostForm" class="space-y-5">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="action" value="save_post">
        <input type="hidden" name="id" value="<?= (int)$formPost['id'] ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1.5">Title</label>
                <input type="text" name="title" id="postTitleInput" required value="<?= e($formPost['title']) ?>"
                       placeholder="Article title"
                       class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1.5">URL slug</label>
                <div class="flex items-center">
                    <span class="h-9 px-2.5 inline-flex items-center bg-stone-50 border border-r-0 border-stone-200 rounded-l-lg text-xs text-stone-500">/blog/</span>
                    <input type="text" name="slug" id="postSlugInput" value="<?= e($formPost['slug']) ?>"
                           placeholder="article-slug"
                           class="w-full h-9 px-3 border border-stone-200 rounded-r-lg text-sm font-mono focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1.5">Category</label>
                <select name="category" class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                    <?php
                    $catNames = array_column($categories, 'name');
                    if ($formPost['category'] && !in_array($formPost['category'], $catNames, true)) {
                        $catNames[] = $formPost['category'];
                    }
                    foreach ($catNames as $cn):
                    ?>
                        <option value="<?= e($cn) ?>" <?= $formPost['category'] === $cn ? 'selected' : '' ?>><?= e($cn) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1.5">Author</label>
                <input type="text" name="author" value="<?= e($formPost['author']) ?>"
                       class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1.5">Publish date</label>
                <input type="date" name="publish_date" value="<?= e($formPost['publish_date']) ?>"
                       class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1.5">Summary</label>
            <textarea name="summary" rows="2" placeholder="Brief summary shown on the blog index"
                      class="w-full px-3 py-2 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25"><?= e($formPost['summary']) ?></textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 bg-stone-50 rounded-lg border border-stone-200">
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1.5">Cover image upload</label>
                <input type="file" name="image_file" accept="image/*" class="text-xs text-stone-600">
                <p class="text-xs text-stone-400 mt-1.5">Optional. Supports JPG, PNG, WebP up to 10MB</p>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1.5">External image URL</label>
                <input type="url" name="image_url" value="<?= $isExternalImg ? e($currentImg) : '' ?>" placeholder="https://"
                       class="w-full h-9 px-3 border border-stone-200 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                <?php if ($currentImg !== ''): ?>
                    <div class="mt-3 flex items-center gap-3">
                        <img src="<?= e(upload_url($currentImg)) ?>" alt="Current cover" class="h-12 w-20 object-cover rounded border border-stone-200">
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                            <input type="checkbox" name="remove_image" value="1"> Remove image
                        </label>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-medium text-stone-600">Content</label>
                <span id="blogImgUploadStatus" class="text-xs text-stone-500 hidden">Uploading WebP image...</span>
            </div>
            <style>
                #blogEditorWrap .ql-toolbar.ql-snow { border: 0; background: #fafaf9; padding: 8px 12px; }
                #blogEditorWrap .ql-container.ql-snow { border: 0; font-family: inherit; font-size: 14px; }
                #blogEditorWrap .ql-editor { min-height: 200px; padding: 14px 16px; line-height: 1.65; color: #1c1917; }
                #blogEditorWrap .ql-editor::after { content: ""; display: table; clear: both; }
                #blogEditorWrap .ql-editor h2 { font-size: 1.25rem; font-weight: 600; margin: 1rem 0 0.5rem; }
                #blogEditorWrap .ql-editor h3 { font-size: 1.1rem; font-weight: 600; margin: 0.75rem 0 0.4rem; }
                #blogEditorWrap .ql-editor img { max-width: 100%; height: auto; border-radius: 8px; margin: 10px 0; display: block; cursor: pointer; }
                #blogEditorWrap .ql-editor figure.blog-fig { display: block; float: none; max-width: 100%; width: 100%; margin: 12px 0; padding: 4px; border-radius: 10px; border: 1px solid transparent; cursor: pointer; transition: border-color 150ms; }
                #blogEditorWrap .ql-editor figure.blog-fig.is-selected { border-color: #162B4D; background: #fafaf9; }
                #blogEditorWrap .ql-editor figure.blog-fig img { width: 100%; height: auto; border-radius: 6px; display: block; margin: 0; }
                #blogEditorWrap .ql-editor figure.blog-fig figcaption { margin-top: 6px; font-size: 12px; line-height: 1.4; color: #78716c; text-align: center; }
                #blogEditorWrap .ql-editor figure.blog-fig figcaption:empty { display: none; }
                @media (min-width: 640px) {
                    #blogEditorWrap .ql-editor figure.blog-fig.blog-fig-sm { width: 35%; }
                    #blogEditorWrap .ql-editor figure.blog-fig.blog-fig-md { width: 48%; }
                    #blogEditorWrap .ql-editor figure.blog-fig.blog-fig-lg { width: 70%; }
                    #blogEditorWrap .ql-editor figure.blog-fig.blog-fig-xl,
                    #blogEditorWrap .ql-editor figure.blog-fig.blog-fig-full { width: 100%; }
                    #blogEditorWrap .ql-editor figure.blog-fig.blog-fig-left { float: left; margin: 4px 16px 12px 0; clear: left; }
                    #blogEditorWrap .ql-editor figure.blog-fig.blog-fig-right { float: right; margin: 4px 0 12px 16px; clear: right; }
                    #blogEditorWrap .ql-editor figure.blog-fig.blog-fig-center { float: none; margin: 14px auto; clear: both; }
                    #blogEditorWrap .ql-editor figure.blog-fig.blog-fig-full { float: none; margin: 14px 0; clear: both; }
                }
            </style>
            <div id="blogEditorWrap" class="rounded-lg border border-stone-200 bg-white">
                <div id="blogEditorStickyBar" class="sticky top-0 z-20 bg-stone-50 border-b border-stone-200 rounded-t-lg">
                    <div id="blogImageBar" class="hidden border-t border-stone-200 bg-white px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-stone-500 font-medium mr-1">Layout</span>
                            <button type="button" data-img-align="left" class="img-align-btn h-7 px-2.5 rounded border border-stone-200 bg-white text-stone-700 hover:bg-stone-100">Left</button>
                            <button type="button" data-img-align="center" class="img-align-btn h-7 px-2.5 rounded border border-stone-200 bg-white text-stone-700 hover:bg-stone-100">Center</button>
                            <button type="button" data-img-align="right" class="img-align-btn h-7 px-2.5 rounded border border-stone-200 bg-white text-stone-700 hover:bg-stone-100">Right</button>
                            <button type="button" data-img-align="full" class="img-align-btn h-7 px-2.5 rounded border border-stone-200 bg-white text-stone-700 hover:bg-stone-100">Full</button>
                            <span class="text-stone-300 mx-1">|</span>
                            <select id="imgSizeSelect" class="h-7 px-2 rounded border border-stone-200 bg-white text-stone-700 text-xs">
                                <option value="sm">Small (35%)</option>
                                <option value="md">Medium (48%)</option>
                                <option value="lg">Large (70%)</option>
                                <option value="xl">Full (100%)</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2 flex-1 min-w-[200px] max-w-sm">
                            <input type="text" id="imgCaptionInput" placeholder="Image caption" class="flex-1 h-7 px-2.5 rounded border border-stone-200 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                            <button type="button" id="imgRemoveBtn" class="h-7 px-2.5 rounded bg-red-50 text-red-700 hover:bg-red-100">Remove</button>
                        </div>
                    </div>
                </div>
                <div id="blogQuillEditor"></div>
            </div>
            <input type="hidden" name="content_html" id="blogContentHtml" value="<?= e($formPost['content_html']) ?>">
        </div>

        <details class="group border border-stone-200 rounded-lg p-4 bg-stone-50">
            <summary class="flex items-center justify-between text-xs font-medium text-stone-700 cursor-pointer select-none list-none [&::-webkit-details-marker]:hidden">
                <span>Search metadata</span>
                <svg class="w-4 h-4 text-stone-400 transition-transform duration-150 group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </summary>
            <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1.5">Meta title</label>
                    <input type="text" name="meta_title" value="<?= e($formPost['meta_title']) ?>"
                           placeholder="Custom search title"
                           class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1.5">Keywords</label>
                    <input type="text" name="primary_keywords" value="<?= e($formPost['primary_keywords']) ?>"
                           placeholder="Comma-separated keywords"
                           class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-stone-600 mb-1.5">Meta description</label>
                    <textarea name="meta_description" rows="2" placeholder="Short description for search results"
                              class="w-full px-3 py-2 border border-stone-200 rounded-lg text-sm bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25"><?= e($formPost['meta_description']) ?></textarea>
                </div>
            </div>
        </details>

        <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-stone-200">
            <label class="inline-flex items-center gap-2 text-sm text-stone-700 cursor-pointer">
                <input type="checkbox" name="is_published" value="1" <?= !empty($formPost['is_published']) ? 'checked' : '' ?>>
                <span>Publish on live site</span>
            </label>
            <div class="flex items-center gap-2">
                <a href="<?= e(url('admin/blog')) ?>" class="h-9 px-4 inline-flex items-center rounded-lg border border-stone-200 text-xs font-medium text-stone-700 hover:bg-stone-50 transition-colors duration-150">Cancel</a>
                <button type="submit" class="h-9 px-5 rounded-lg bg-[#162B4D] hover:opacity-95 text-white text-xs font-medium transition-opacity duration-150">
                    <?= $editPost ? 'Save changes' : 'Publish article' ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const titleEl = document.getElementById('postTitleInput');
    const slugEl = document.getElementById('postSlugInput');
    const statusEl = document.getElementById('blogImgUploadStatus');
    const toSlug = (s) => (s || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');

    function getBlogFolderSlug() {
        const s = toSlug(slugEl ? slugEl.value : '') || toSlug(titleEl ? titleEl.value : '');
        return s || 'general';
    }

    const BlockEmbed = Quill.import('blots/block/embed');
    class BlogFigureBlot extends BlockEmbed {
        static blotName = 'blogFigure';
        static tagName = 'FIGURE';
        static className = 'blog-fig';

        static create(value) {
            const node = super.create();
            const src = typeof value === 'string' ? value : (value && value.src) || '';
            const alt = (value && value.alt) || '';
            const align = (value && value.align) || 'center';
            const size = (value && value.size) || (align === 'full' ? 'xl' : 'md');
            const caption = (value && value.caption) || '';

            node.setAttribute('data-align', align);
            node.setAttribute('data-size', size);
            node.setAttribute('contenteditable', 'false');
            node.classList.add('blog-fig-' + align, 'blog-fig-' + size);

            const img = document.createElement('img');
            img.setAttribute('src', src);
            if (alt) img.setAttribute('alt', alt);

            const cap = document.createElement('figcaption');
            cap.textContent = caption;

            node.appendChild(img);
            node.appendChild(cap);
            return node;
        }

        static value(node) {
            const img = node.querySelector('img');
            const cap = node.querySelector('figcaption');
            return {
                src: img ? img.getAttribute('src') : '',
                alt: img ? (img.getAttribute('alt') || '') : '',
                align: node.getAttribute('data-align') || 'center',
                size: node.getAttribute('data-size') || 'md',
                caption: cap ? cap.textContent : '',
            };
        }
    }
    Quill.register(BlogFigureBlot);

    const quill = new Quill('#blogQuillEditor', {
        theme: 'snow',
        placeholder: 'Write the article content...',
        modules: {
            toolbar: {
                container: [
                    [{ header: [2, 3, false] }],
                    ['bold', 'italic', 'underline', 'blockquote'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['link', 'image', 'clean']
                ],
                handlers: {
                    image: function () {
                        const input = document.createElement('input');
                        input.type = 'file';
                        input.accept = 'image/*';
                        input.click();

                        input.onchange = async function () {
                            const file = input.files && input.files[0];
                            if (!file) return;

                            const range = quill.getSelection(true) || { index: quill.getLength() };
                            const fd = new FormData();
                            fd.append('image', file);
                            fd.append('_csrf', <?= json_encode(Auth::csrfToken()) ?>);
                            fd.append('folder', 'blog/' + getBlogFolderSlug());

                            if (statusEl) {
                                statusEl.textContent = 'Uploading WebP image...';
                                statusEl.classList.remove('hidden', 'text-red-600');
                                statusEl.classList.add('text-stone-500');
                            }

                            try {
                                const res = await fetch(<?= json_encode(url('admin/upload-image')) ?>, {
                                    method: 'POST',
                                    body: fd,
                                    credentials: 'same-origin'
                                });
                                const data = await res.json();
                                if (!res.ok || !data.ok || !data.url) {
                                    throw new Error(data.error || 'Image upload failed.');
                                }
                                sessionUploadedUrls.add(data.url);
                                quill.insertEmbed(range.index, 'blogFigure', {
                                    src: data.url,
                                    align: 'center',
                                    size: 'md',
                                    caption: ''
                                }, 'user');
                                quill.setSelection(range.index + 1);
                                setTimeout(function () {
                                    const figs = quill.root.querySelectorAll('figure.blog-fig');
                                    for (let i = figs.length - 1; i >= 0; i--) {
                                        const im = figs[i].querySelector('img');
                                        if (im && im.getAttribute('src') === data.url) {
                                            selectFigure(figs[i]);
                                            break;
                                        }
                                    }
                                }, 20);
                                if (statusEl) {
                                    statusEl.classList.add('hidden');
                                }
                            } catch (err) {
                                if (statusEl) {
                                    statusEl.textContent = err.message || 'Image upload failed.';
                                    statusEl.classList.remove('hidden', 'text-stone-500');
                                    statusEl.classList.add('text-red-600');
                                }
                            }
                        };
                    }
                }
            }
        }
    });

    const stickyBar = document.getElementById('blogEditorStickyBar');
    const imageBar = document.getElementById('blogImageBar');
    const qlToolbar = document.querySelector('#blogEditorWrap > .ql-toolbar');
    if (stickyBar && qlToolbar && imageBar) {
        stickyBar.insertBefore(qlToolbar, imageBar);
    }
    const alignBtns = document.querySelectorAll('.img-align-btn');
    const sizeSelect = document.getElementById('imgSizeSelect');
    const captionInput = document.getElementById('imgCaptionInput');
    const removeBtn = document.getElementById('imgRemoveBtn');
    const sessionUploadedUrls = new Set();
    let selectedFig = null;

    function clearSelectedFigure() {
        quill.root.querySelectorAll('figure.blog-fig.is-selected').forEach((f) => f.classList.remove('is-selected'));
        selectedFig = null;
        if (imageBar) imageBar.classList.add('hidden');
    }

    function syncImageBar() {
        if (!selectedFig || !imageBar) return;
        const align = selectedFig.getAttribute('data-align') || 'center';
        const size = selectedFig.getAttribute('data-size') || 'md';
        const cap = selectedFig.querySelector('figcaption');

        alignBtns.forEach(function (b) {
            const active = b.getAttribute('data-img-align') === align;
            b.classList.toggle('bg-[#162B4D]', active);
            b.classList.toggle('text-white', active);
            b.classList.toggle('border-[#162B4D]', active);
            b.classList.toggle('bg-white', !active);
            b.classList.toggle('text-stone-700', !active);
            b.classList.toggle('border-stone-200', !active);
        });
        if (sizeSelect) {
            sizeSelect.value = size;
            sizeSelect.disabled = false;
        }
        if (captionInput) {
            captionInput.value = cap ? cap.textContent : '';
        }
    }

    function selectFigure(fig) {
        clearSelectedFigure();
        if (!fig) return;
        selectedFig = fig;
        selectedFig.classList.add('is-selected');
        if (imageBar) imageBar.classList.remove('hidden');
        syncImageBar();
    }

    quill.root.addEventListener('click', function (e) {
        const fig = e.target.closest('figure.blog-fig');
        if (fig) {
            selectFigure(fig);
            return;
        }
        if (e.target.tagName === 'IMG') {
            const img = e.target;
            const blot = Quill.find(img);
            if (blot) {
                const idx = quill.getIndex(blot);
                const src = img.getAttribute('src') || '';
                const alt = img.getAttribute('alt') || '';
                quill.deleteText(idx, 1, 'user');
                quill.insertEmbed(idx, 'blogFigure', { src, alt, align: 'center', size: 'md', caption: '' }, 'user');
                setTimeout(function () {
                    const f = quill.root.querySelector('figure.blog-fig img[src="' + CSS.escape(src) + '"]');
                    if (f) selectFigure(f.closest('figure.blog-fig'));
                }, 20);
            }
            return;
        }
        clearSelectedFigure();
    });

    alignBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!selectedFig) return;
            const prevAlign = selectedFig.getAttribute('data-align') || 'center';
            const prevSize = selectedFig.getAttribute('data-size') || 'md';
            const align = btn.getAttribute('data-img-align') || 'center';

            selectedFig.classList.remove('blog-fig-left', 'blog-fig-center', 'blog-fig-right', 'blog-fig-full');
            selectedFig.classList.add('blog-fig-' + align);
            selectedFig.setAttribute('data-align', align);

            if (align === 'full') {
                if (prevSize !== 'xl') {
                    selectedFig.setAttribute('data-prev-size', prevSize);
                }
                selectedFig.classList.remove('blog-fig-sm', 'blog-fig-md', 'blog-fig-lg', 'blog-fig-xl');
                selectedFig.classList.add('blog-fig-xl');
                selectedFig.setAttribute('data-size', 'xl');
            } else if (prevAlign === 'full' || prevSize === 'xl') {
                const restoreSize = selectedFig.getAttribute('data-prev-size') || 'md';
                selectedFig.classList.remove('blog-fig-sm', 'blog-fig-md', 'blog-fig-lg', 'blog-fig-xl');
                selectedFig.classList.add('blog-fig-' + restoreSize);
                selectedFig.setAttribute('data-size', restoreSize);
            }
            syncImageBar();
        });
    });

    if (sizeSelect) {
        sizeSelect.addEventListener('change', function () {
            if (!selectedFig) return;
            const size = sizeSelect.value;
            selectedFig.classList.remove('blog-fig-sm', 'blog-fig-md', 'blog-fig-lg', 'blog-fig-xl');
            selectedFig.classList.add('blog-fig-' + size);
            selectedFig.setAttribute('data-size', size);
            if (size !== 'xl') {
                selectedFig.setAttribute('data-prev-size', size);
                if (selectedFig.getAttribute('data-align') === 'full') {
                    selectedFig.classList.remove('blog-fig-full');
                    selectedFig.classList.add('blog-fig-center');
                    selectedFig.setAttribute('data-align', 'center');
                }
            } else {
                selectedFig.classList.remove('blog-fig-left', 'blog-fig-center', 'blog-fig-right');
                selectedFig.classList.add('blog-fig-full');
                selectedFig.setAttribute('data-align', 'full');
            }
            syncImageBar();
        });
    }

    if (captionInput) {
        captionInput.addEventListener('input', function () {
            if (!selectedFig) return;
            let cap = selectedFig.querySelector('figcaption');
            if (!cap) {
                cap = document.createElement('figcaption');
                selectedFig.appendChild(cap);
            }
            cap.textContent = captionInput.value;
        });
    }

    function deleteSessionInlineImage(src) {
        if (!src || !sessionUploadedUrls.has(src)) return;
        sessionUploadedUrls.delete(src);
        const fd = new FormData();
        fd.append('action', 'delete_inline_image');
        fd.append('_csrf', <?= json_encode(Auth::csrfToken()) ?>);
        fd.append('src', src);
        fetch(<?= json_encode(url('admin/blog')) ?>, { method: 'POST', body: fd, credentials: 'same-origin' });
    }

    if (removeBtn) {
        removeBtn.addEventListener('click', function () {
            if (!selectedFig) return;
            const img = selectedFig.querySelector('img');
            const src = img ? (img.getAttribute('src') || '') : '';
            const blot = Quill.find(selectedFig);
            if (blot) {
                const idx = quill.getIndex(blot);
                quill.deleteText(idx, 1, 'user');
            }
            deleteSessionInlineImage(src);
            clearSelectedFigure();
        });
    }

    quill.on('text-change', function (_delta, _oldDelta, source) {
        if (source !== 'user' || sessionUploadedUrls.size === 0) return;
        const html = quill.root.innerHTML;
        Array.from(sessionUploadedUrls).forEach(function (url) {
            if (!html.includes(url)) {
                deleteSessionInlineImage(url);
            }
        });
    });

    const hiddenInput = document.getElementById('blogContentHtml');
    if (hiddenInput && hiddenInput.value) {
        quill.clipboard.dangerouslyPasteHTML(hiddenInput.value);
    }

    const form = document.getElementById('blogPostForm');
    if (form) {
        form.addEventListener('submit', function () {
            hiddenInput.value = quill.root.innerHTML;
        });
    }

    let lastAutoSlug = toSlug(titleEl ? titleEl.value : '');
    if (titleEl && slugEl) {
        titleEl.addEventListener('input', function () {
            const cur = slugEl.value.trim();
            if (cur === '' || cur === lastAutoSlug) {
                lastAutoSlug = toSlug(titleEl.value);
                slugEl.value = lastAutoSlug;
            } else {
                lastAutoSlug = toSlug(titleEl.value);
            }
        });
    }
})();
</script>
<?php endif; ?>

<?php if (!$editPost && !$isCreating): ?>
<!-- Blog Header Settings & Categories -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    <div class="lg:col-span-7 bg-white rounded-xl border border-stone-200 p-5">
        <h2 class="text-sm font-medium text-stone-900 mb-4">Page header</h2>
        <form method="POST" class="space-y-3">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="save_header">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Eyebrow label</label>
                    <input type="text" name="blog_badge" value="<?= e($blogBadge) ?>"
                           class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Heading</label>
                    <input type="text" name="blog_heading" required value="<?= e($blogHeading) ?>"
                           class="w-full h-9 px-3 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Sub-heading</label>
                <textarea name="blog_sub_heading" rows="2"
                          class="w-full px-3 py-2 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25"><?= e($blogSubHeading) ?></textarea>
            </div>
            <div class="flex justify-end pt-1">
                <button type="submit" class="h-9 px-4 rounded-lg bg-[#162B4D] hover:opacity-95 text-white text-xs font-medium transition-opacity duration-150">Save header</button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-5 bg-white rounded-xl border border-stone-200 p-5">
        <h2 class="text-sm font-medium text-stone-900 mb-4">Categories</h2>
        <form method="POST" class="flex gap-2 mb-4">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="action" value="add_category">
            <input type="text" name="category_name" required placeholder="Category name"
                   class="flex-1 h-9 px-3 border border-stone-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
            <button type="submit" class="h-9 px-4 rounded-lg bg-[#162B4D] hover:opacity-95 text-white text-xs font-medium transition-opacity duration-150">Add</button>
        </form>
        <div class="flex flex-wrap gap-2">
            <?php if (empty($categories)): ?>
                <span class="text-xs text-stone-400">No categories yet</span>
            <?php else: foreach ($categories as $cat): ?>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-stone-100 text-xs font-medium text-stone-700 border border-stone-200">
                    <?= e($cat['name']) ?>
                    <form method="POST" class="inline" data-confirm="Remove category '<?= e($cat['name']) ?>'?">
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="action" value="delete_category">
                        <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                        <button type="submit" class="text-stone-400 hover:text-red-600 transition-colors duration-150 leading-none" aria-label="Remove category">&times;</button>
                    </form>
                </span>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<!-- Articles Table -->
<div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-stone-200 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-medium text-stone-900 tabular-nums">Articles (<?= count($posts) ?>)</h2>
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" id="adminBlogSearch" placeholder="Search"
                   class="h-8 px-3 border border-stone-200 rounded-lg text-xs w-44 focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
            <select id="adminBlogCatFilter" class="h-8 px-2.5 border border-stone-200 rounded-lg text-xs bg-white focus:outline-none focus:ring-2 focus:ring-[#162B4D]/25">
                <option value="ALL">All categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat['name']) ?>"><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-xs font-medium text-stone-500 border-b border-stone-200">
                <tr>
                    <th class="px-5 py-3 text-left">Article</th>
                    <th class="px-5 py-3 text-left">Category</th>
                    <th class="px-5 py-3 text-left">Author &amp; date</th>
                    <th class="px-5 py-3 text-left">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="adminBlogTableBody" class="divide-y divide-stone-100">
                <?php if (empty($posts)): ?>
                    <tr><td colspan="5" class="px-5 py-10 text-center text-stone-400">No articles yet. Select New article to write your first post.</td></tr>
                <?php else: foreach ($posts as $p): ?>
                    <tr class="admin-blog-row hover:bg-stone-50 transition-colors duration-150"
                        data-title="<?= e(strtolower($p['title'] . ' ' . $p['author'] . ' ' . $p['slug'])) ?>"
                        data-cat="<?= e($p['category']) ?>">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <?php if (!empty($p['image_path'])): ?>
                                    <img src="<?= e(upload_url($p['image_path'])) ?>" alt="" class="w-11 h-8 rounded object-cover border border-stone-200 shrink-0">
                                <?php else: ?>
                                    <div class="w-11 h-8 rounded bg-stone-100 border border-stone-200 flex items-center justify-center text-stone-400 shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2"/></svg>
                                    </div>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <div class="font-medium text-stone-900 truncate max-w-xs"><?= e($p['title']) ?></div>
                                    <div class="text-xs font-mono text-stone-400 truncate max-w-xs">/blog/<?= e($p['slug']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-stone-700 whitespace-nowrap"><?= e($p['category']) ?></td>
                        <td class="px-5 py-3.5 text-xs text-stone-600 whitespace-nowrap">
                            <div><?= e($p['author']) ?></div>
                            <div class="text-xs text-stone-400 tabular-nums"><?= $p['publish_date'] ? e(date('d M Y', strtotime($p['publish_date']))) : '' ?></div>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <form method="POST" class="inline">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="toggle_post">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-700 hover:text-stone-900">
                                    <span class="w-1.5 h-1.5 rounded-full <?= $p['is_published'] ? 'bg-emerald-600' : 'bg-stone-400' ?>"></span>
                                    <span><?= $p['is_published'] ? 'Published' : 'Draft' ?></span>
                                </button>
                            </form>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1.5">
                            <a href="<?= e(url('blog/' . $p['slug'])) ?>" target="_blank" class="inline-flex items-center h-7 px-2.5 rounded-md border border-stone-200 text-xs text-stone-600 hover:bg-stone-100 transition-colors duration-150">View</a>
                            <a href="<?= e(url('admin/blog?edit=' . (int)$p['id'])) ?>" class="inline-flex items-center h-7 px-2.5 rounded-md border border-stone-200 text-stone-700 text-xs hover:bg-stone-100 transition-colors duration-150">Edit</a>
                            <form method="POST" class="inline" data-confirm="Delete article '<?= e($p['title']) ?>'?">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="action" value="delete_post">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="inline-flex items-center h-7 px-2.5 rounded-md bg-red-50 text-red-700 hover:bg-red-100 text-xs transition-colors duration-150">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const searchEl = document.getElementById('adminBlogSearch');
    const catEl = document.getElementById('adminBlogCatFilter');
    const rows = document.querySelectorAll('.admin-blog-row');
    if (!searchEl || !catEl || !rows.length) return;

    function applyFilter() {
        const q = searchEl.value.trim().toLowerCase();
        const cat = catEl.value;
        rows.forEach(function (row) {
            const title = row.getAttribute('data-title') || '';
            const rCat = row.getAttribute('data-cat') || '';
            const matchQ = !q || title.includes(q);
            const matchCat = cat === 'ALL' || rCat === cat;
            row.classList.toggle('hidden', !(matchQ && matchCat));
        });
    }
    searchEl.addEventListener('input', applyFilter);
    catEl.addEventListener('change', applyFilter);
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
