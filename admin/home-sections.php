<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Uploader.php';

Auth::requireAdmin();
$pdo = db();

function build_section_payload(string $key, array $post, array $files): array
{
    $d = $post['data'] ?? [];

    if ($key === 'hero_slider') {
        $s = $d['slides'][0] ?? [];
        $img = trim((string)($s['existing_image'] ?? ''));
        if (!empty($files['slide_image']['tmp_name'][0])) {
            $fileItem = [
                'name'     => $files['slide_image']['name'][0],
                'type'     => $files['slide_image']['type'][0],
                'tmp_name' => $files['slide_image']['tmp_name'][0],
                'error'    => $files['slide_image']['error'][0],
                'size'     => $files['slide_image']['size'][0],
            ];
            $uploaded = Uploader::upload($fileItem, 'hero', 'image', 8);
            if ($uploaded) {
                $img = $uploaded;
            }
        }
        return [
            'slides' => [[
                'badge'              => trim((string)($s['badge'] ?? '')),
                'heading'            => trim((string)($s['heading'] ?? '')),
                'subtext'            => trim((string)($s['subtext'] ?? '')),
                'cta_text'           => trim((string)($s['cta_text'] ?? '')),
                'cta_url'            => trim((string)($s['cta_url'] ?? '')),
                'secondary_cta_text' => trim((string)($s['secondary_cta_text'] ?? '')),
                'secondary_cta_url'  => trim((string)($s['secondary_cta_url'] ?? '')),
                'image'              => $img,
            ]],
        ];
    }

    if ($key === 'overview') {
        $highlights = [];
        foreach (($d['highlights'] ?? []) as $h) {
            if (trim((string)($h['label'] ?? '')) === '' && trim((string)($h['value'] ?? '')) === '') {
                continue;
            }
            $highlights[] = [
                'label' => trim((string)($h['label'] ?? '')),
                'value' => trim((string)($h['value'] ?? '')),
            ];
        }
        return [
            'description' => trim((string)($d['description'] ?? '')),
            'facts_title' => trim((string)($d['facts_title'] ?? '')),
            'cta_text'    => trim((string)($d['cta_text'] ?? '')),
            'cta_url'     => trim((string)($d['cta_url'] ?? '')),
            'highlights'  => $highlights,
        ];
    }

    if ($key === 'principles') {
        $items = [];
        foreach (($d['items'] ?? []) as $it) {
            if (trim((string)($it['title'] ?? '')) === '' && trim((string)($it['text'] ?? '')) === '') {
                continue;
            }
            $items[] = [
                'title' => trim((string)($it['title'] ?? '')),
                'text'  => trim((string)($it['text'] ?? '')),
            ];
        }
        return ['items' => $items];
    }

    if ($key === 'dimensions') {
        $items = [];
        foreach (($d['items'] ?? []) as $idx => $it) {
            $title = trim((string)($it['title'] ?? ''));
            $sub   = trim((string)($it['subtitle'] ?? ''));
            $text  = trim((string)($it['text'] ?? ''));
            if ($title === '' && $sub === '' && $text === '') {
                continue;
            }
            $images = [];
            foreach (($it['existing_images'] ?? []) as $exImg) {
                $exImg = trim((string)$exImg);
                if ($exImg !== '') {
                    $images[] = $exImg;
                }
            }
            if (empty($images) && !empty($it['existing_image'])) {
                $images[] = trim((string)$it['existing_image']);
            }
            if (!empty($files['dim_images']['tmp_name'][$idx]) && is_array($files['dim_images']['tmp_name'][$idx])) {
                foreach ($files['dim_images']['tmp_name'][$idx] as $fIdx => $tmpName) {
                    if (empty($tmpName)) {
                        continue;
                    }
                    $fileItem = [
                        'name'     => $files['dim_images']['name'][$idx][$fIdx],
                        'type'     => $files['dim_images']['type'][$idx][$fIdx],
                        'tmp_name' => $tmpName,
                        'error'    => $files['dim_images']['error'][$idx][$fIdx],
                        'size'     => $files['dim_images']['size'][$idx][$fIdx],
                    ];
                    $uploaded = Uploader::upload($fileItem, 'dimensions', 'image', 8);
                    if ($uploaded) {
                        $images[] = $uploaded;
                    }
                }
            }
            $items[] = [
                'title'    => $title,
                'subtitle' => $sub,
                'text'     => $text,
                'image'    => $images[0] ?? '',
                'images'   => $images,
            ];
        }
        return ['items' => $items];
    }

    if ($key === 'personas') {
        $items = [];
        foreach (($d['items'] ?? []) as $it) {
            if (trim((string)($it['title'] ?? '')) === '') {
                continue;
            }
            $items[] = [
                'title'  => trim((string)($it['title'] ?? '')),
                'badge'  => trim((string)($it['badge'] ?? '')),
                'goal'   => trim((string)($it['goal'] ?? '')),
                'portal' => trim((string)($it['portal'] ?? '')),
                'url'    => trim((string)($it['url'] ?? '/')),
            ];
        }
        return ['items' => $items];
    }

    if ($key === 'facilities') {
        $items = [];
        foreach (($d['items'] ?? []) as $it) {
            if (trim((string)($it['title'] ?? '')) === '') {
                continue;
            }
            $items[] = [
                'title' => trim((string)($it['title'] ?? '')),
                'text'  => trim((string)($it['text'] ?? '')),
            ];
        }
        return [
            'map_heading' => trim((string)($d['map_heading'] ?? '')),
            'map_subtext' => trim((string)($d['map_subtext'] ?? '')),
            'cta_text'    => trim((string)($d['cta_text'] ?? '')),
            'cta_url'     => trim((string)($d['cta_url'] ?? '')),
            'items'       => $items,
        ];
    }

    if ($key === 'activities') {
        $items = [];
        foreach (($d['items'] ?? []) as $it) {
            if (trim((string)($it['title'] ?? '')) === '') {
                continue;
            }
            $items[] = [
                'title' => trim((string)($it['title'] ?? '')),
                'url'   => trim((string)($it['url'] ?? '/activities')),
                'text'  => trim((string)($it['text'] ?? '')),
            ];
        }
        return [
            'cta_text' => trim((string)($d['cta_text'] ?? '')),
            'cta_url'  => trim((string)($d['cta_url'] ?? '')),
            'items'    => $items,
        ];
    }

    if ($key === 'notices') {
        return ['limit' => max(1, min(20, (int)($d['limit'] ?? 5)))];
    }

    if ($key === 'gallery') {
        return [
            'cta_text' => trim((string)($d['cta_text'] ?? '')),
            'cta_url'  => trim((string)($d['cta_url'] ?? '')),
        ];
    }

    if ($key === 'contact_form') {
        $homeCustomJson = sanitize_custom_form_fields(is_array($_POST['home_custom_fields'] ?? null) ? $_POST['home_custom_fields'] : []);
        $sStmt = db()->prepare('INSERT INTO site_settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        $sStmt->execute(['home_custom_fields', $homeCustomJson, 'home']);
        foreach (['home_label_name' => 'Your name *', 'home_label_phone' => 'Phone number *', 'home_label_email' => 'Email', 'home_label_subject' => 'Subject', 'home_label_message' => 'Message *'] as $lk => $ld) {
            $sStmt->execute([$lk, trim((string)($d[$lk] ?? $ld)), 'home']);
        }
        return [
            'description' => trim((string)($d['description'] ?? '')),
            'button_text' => trim((string)($d['button_text'] ?? '')),
        ];
    }

    return [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $id = (int)($_POST['id'] ?? 0);
    $sectionKey = trim($_POST['section_key'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    try {
        $payload = build_section_payload($sectionKey, $_POST, $_FILES);
        $contentJson = json_encode($payload, JSON_UNESCAPED_UNICODE);

        $pdo->prepare('UPDATE home_sections SET title = ?, content_json = ?, sort_order = ?, is_active = ? WHERE id = ?')
            ->execute([$title, $contentJson, $sortOrder, $isActive, $id]);

        flash('admin', 'Homepage section saved.');
    } catch (Throwable $ex) {
        flash('admin', $ex->getMessage(), 'error');
    }
    redirect('admin/home-sections');
}

$sections = $pdo->query('SELECT * FROM home_sections ORDER BY sort_order ASC, id ASC')->fetchAll();
$adminTitle = 'Homepage';
require_once __DIR__ . '/_layout_top.php';

$sectionHints = [
    'hero_slider' => 'Top banner with background photo, headline, and Apply button.',
    'overview'    => 'School Overview intro, quick facts, and link below the hero.',
    'principles'   => 'Teaching principles cards shown next to School Overview.',
    'personas'     => '4-card School Community section (Parents, Families, Educators, Regulatory).',
    'dimensions'   => 'Interactive 5-Dimensions Growth accordion shown above Campus Life.',
    'facilities'   => 'Campus Life map header & facility highlights shown beside it.',
    'activities'   => '4-card Activities strip shown above the Photo Gallery.',
    'notices'      => 'Controls how many notices appear on the homepage.',
    'gallery'      => 'Photo Gallery strip heading and link above the contact form.',
    'contact_form' => 'Bottom contact form heading, description, and submit button.',
];
?>

<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <p class="text-sm text-slate-600">
        Click any section below to edit its text, photos, or visibility on the live homepage.
    </p>
    <a href="<?= e(url('admin/campus-map')) ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs font-medium text-slate-700 hover:border-slate-300 hover:text-slate-900 transition-colors">
        <svg class="w-4 h-4 text-[#A84F1A]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><circle cx="12" cy="11" r="2.5"/></svg>
        <span>Edit Campus Map Pins &rarr;</span>
    </a>
</div>

<div class="space-y-4">
    <?php foreach ($sections as $idx => $sec):
        $sKey = $sec['section_key'];
        $data = json_decode($sec['content_json'] ?: '{}', true) ?: [];
        $hint = $sectionHints[$sKey] ?? '';
    ?>
    <details <?= $idx === 0 ? 'open' : '' ?> class="bg-white rounded-xl border border-slate-200 overflow-hidden group">
        <summary class="px-6 py-4 cursor-pointer flex flex-wrap items-center justify-between gap-4 hover:bg-slate-50 select-none">
            <div>
                <div class="font-semibold text-slate-900"><?= e($sec['title']) ?></div>
                <?php if ($hint): ?>
                    <div class="text-xs text-slate-500 mt-0.5"><?= e($hint) ?></div>
                <?php endif; ?>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <span class="px-2.5 py-0.5 rounded-full font-medium <?= $sec['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                    <?= $sec['is_active'] ? 'Visible' : 'Hidden' ?>
                </span>
                <span class="text-slate-400">Edit &darr;</span>
            </div>
        </summary>

        <form method="POST" enctype="multipart/form-data" class="p-6 border-t border-slate-200 space-y-5">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="id" value="<?= (int)$sec['id'] ?>">
            <input type="hidden" name="section_key" value="<?= e($sKey) ?>">

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                <div class="md:col-span-6">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Section Title</label>
                    <input type="text" name="title" value="<?= e($sec['title']) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Order</label>
                    <input type="number" name="sort_order" value="<?= (int)$sec['sort_order'] ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                </div>
                <div class="md:col-span-4 pb-2">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" <?= $sec['is_active'] ? 'checked' : '' ?> class="rounded"> Show on Homepage
                    </label>
                </div>
            </div>

            <?php if ($sKey === 'hero_slider'):
                $sl = $data['slides'][0] ?? ['badge' => '', 'heading' => '', 'subtext' => '', 'cta_text' => '', 'cta_url' => '', 'image' => ''];
            ?>
                <div class="p-4 rounded-xl bg-[#FAF8F3] border border-slate-200 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <input type="hidden" name="data[slides][0][existing_image]" value="<?= e($sl['image'] ?? '') ?>">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Top Line / Motto</label>
                        <input type="text" name="data[slides][0][badge]" value="<?= e($sl['badge'] ?? '') ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Main Headline</label>
                        <input type="text" name="data[slides][0][heading]" value="<?= e($sl['heading'] ?? '') ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Description</label>
                        <textarea name="data[slides][0][subtext]" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><?= e($sl['subtext'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Primary Button Text</label>
                        <input type="text" name="data[slides][0][cta_text]" value="<?= e($sl['cta_text'] ?? '') ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Primary Button Link</label>
                        <input type="text" name="data[slides][0][cta_url]" value="<?= e($sl['cta_url'] ?? '') ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Secondary Button Text</label>
                        <input type="text" name="data[slides][0][secondary_cta_text]" value="<?= e(array_key_exists('secondary_cta_text', $sl) ? $sl['secondary_cta_text'] : 'Explore Campus Map') ?>" placeholder="Explore Campus Map" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Secondary Button Link</label>
                        <input type="text" name="data[slides][0][secondary_cta_url]" value="<?= e(array_key_exists('secondary_cta_url', $sl) ? $sl['secondary_cta_url'] : '#campus-map') ?>" placeholder="#campus-map" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Background Photo (Upload to Replace)</label>
                        <div class="flex flex-wrap items-center gap-4">
                            <?php if (!empty($sl['image'])): ?>
                                <img src="<?= e(upload_url($sl['image'])) ?>" alt="Hero" class="h-16 w-28 object-cover rounded-lg border">
                            <?php endif; ?>
                            <input type="file" name="slide_image[0]" accept="image/*" class="text-xs">
                        </div>
                    </div>
                </div>

            <?php elseif ($sKey === 'overview'):
                $highlights = $data['highlights'] ?? [];
            ?>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Description</label>
                        <textarea name="data[description]" rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><?= e($data['description'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Quick Facts Heading</label>
                        <input type="text" name="data[facts_title]" value="<?= e($data['facts_title'] ?? 'At a glance') ?>" placeholder="At a glance" class="w-full md:w-1/2 px-3 py-2 border border-slate-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-slate-600">Quick Facts</span>
                            <button type="button" onclick="addRepeaterRow('hlList', 'hlTpl')" class="text-xs font-medium text-[#A84F1A] hover:underline">+ Add Fact</button>
                        </div>
                        <div id="hlList" class="space-y-2">
                            <?php foreach ($highlights as $hi => $hl): ?>
                                <div class="grid grid-cols-12 gap-2 items-center rep-row">
                                    <input type="text" name="data[highlights][<?= $hi ?>][label]" value="<?= e($hl['label'] ?? '') ?>" placeholder="Label (e.g. Age Groups)" class="col-span-5 px-3 py-1.5 border border-slate-200 rounded-lg text-sm">
                                    <input type="text" name="data[highlights][<?= $hi ?>][value]" value="<?= e($hl['value'] ?? '') ?>" placeholder="Value (e.g. 3 to 18 Yrs)" class="col-span-6 px-3 py-1.5 border border-slate-200 rounded-lg text-sm">
                                    <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 hover:underline">Remove</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Bottom Link Label</label>
                            <input type="text" name="data[cta_text]" value="<?= e($data['cta_text'] ?? '') ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Bottom Link URL</label>
                            <input type="text" name="data[cta_url]" value="<?= e($data['cta_url'] ?? '') ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                        </div>
                    </div>
                </div>

            <?php elseif ($sKey === 'principles'):
                $items = $data['items'] ?? [];
            ?>
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-medium text-slate-600">Teaching Principles</span>
                        <button type="button" onclick="addRepeaterRow('prList', 'prTpl')" class="text-xs font-medium text-[#A84F1A] hover:underline">+ Add Principle</button>
                    </div>
                    <div id="prList" class="space-y-3">
                        <?php foreach ($items as $pi => $it): ?>
                            <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
                                <input type="text" name="data[items][<?= $pi ?>][title]" value="<?= e($it['title'] ?? '') ?>" placeholder="Principle Title" class="col-span-12 md:col-span-4 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                <textarea name="data[items][<?= $pi ?>][text]" rows="2" placeholder="Explanation" class="col-span-11 md:col-span-7 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><?= e($it['text'] ?? '') ?></textarea>
                                <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($sKey === 'personas'):
                $items = $data['items'] ?? [];
            ?>
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-medium text-slate-600">Community Cards</span>
                        <button type="button" onclick="addRepeaterRow('perList', 'perTpl')" class="text-xs font-medium text-[#A84F1A] hover:underline">+ Add Card</button>
                    </div>
                    <div id="perList" class="space-y-3">
                        <?php foreach ($items as $pi => $it): ?>
                            <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
                                <div class="col-span-12 md:col-span-4 space-y-2">
                                    <input type="text" name="data[items][<?= $pi ?>][title]" value="<?= e($it['title'] ?? '') ?>" placeholder="Title (e.g. Prospective Parents)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                    <input type="text" name="data[items][<?= $pi ?>][badge]" value="<?= e($it['badge'] ?? '') ?>" placeholder="Subtitle (e.g. The Seekers)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                    <input type="text" name="data[items][<?= $pi ?>][url]" value="<?= e($it['url'] ?? '') ?>" placeholder="Link URL (e.g. /admission)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                </div>
                                <div class="col-span-11 md:col-span-7 space-y-2">
                                    <input type="text" name="data[items][<?= $pi ?>][goal]" value="<?= e($it['goal'] ?? '') ?>" placeholder="Goal text" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                    <textarea name="data[items][<?= $pi ?>][portal]" rows="2" placeholder="Portal description" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><?= e($it['portal'] ?? '') ?></textarea>
                                </div>
                                <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($sKey === 'dimensions'):
                $items = $data['items'] ?? [];
            ?>
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-medium text-slate-600">Growth Dimensions (Accordion Slides)</span>
                        <button type="button" onclick="addRepeaterRow('dimList', 'dimTpl')" class="text-xs font-medium text-[#A84F1A] hover:underline">+ Add Dimension</button>
                    </div>
                    <div id="dimList" class="space-y-3">
                        <?php foreach ($items as $di => $it):
                            $dimImgs = !empty($it['images']) && is_array($it['images'])
                                ? $it['images']
                                : (!empty($it['image']) ? [$it['image']] : []);
                        ?>
                            <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
                                <div class="col-span-12 md:col-span-4 space-y-2">
                                    <input type="text" name="data[items][<?= $di ?>][title]" value="<?= e($it['title'] ?? '') ?>" placeholder="Dimension (e.g. Physical)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                    <input type="text" name="data[items][<?= $di ?>][subtitle]" value="<?= e($it['subtitle'] ?? '') ?>" placeholder="Subtitle (e.g. Sports & Yoga)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                </div>
                                <div class="col-span-11 md:col-span-7 space-y-2">
                                    <textarea name="data[items][<?= $di ?>][text]" rows="2" placeholder="Description" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><?= e($it['text'] ?? '') ?></textarea>
                                    <div class="space-y-2">
                                        <?php if ($dimImgs): ?>
                                            <div class="flex flex-wrap gap-2">
                                                <?php foreach ($dimImgs as $imgPath): ?>
                                                    <div class="dim-thumb relative group">
                                                        <input type="hidden" name="data[items][<?= $di ?>][existing_images][]" value="<?= e($imgPath) ?>">
                                                        <img src="<?= e(upload_url($imgPath)) ?>" alt="<?= e($it['title'] ?? 'Dimension') ?>" class="h-12 w-16 object-cover rounded border border-slate-200">
                                                        <button type="button" onclick="this.closest('.dim-thumb').remove()" title="Remove photo" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-red-600 text-white text-xs leading-none flex items-center justify-center shadow">&times;</button>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                                            <span>Add photos (multiple allowed):</span>
                                            <input type="file" name="dim_images[<?= $di ?>][]" multiple accept="image/*" class="text-xs text-slate-600">
                                        </label>
                                    </div>
                                </div>
                                <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($sKey === 'facilities'):
                $items = $data['items'] ?? [];
            ?>
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 py-2.5 rounded-lg bg-[#FAF8F3] border border-slate-200 text-xs">
                        <span class="text-slate-600">Interactive map building pins, photos, and videos are managed separately.</span>
                        <a href="<?= e(url('admin/campus-map')) ?>" class="font-medium text-[#A84F1A] hover:underline whitespace-nowrap">Manage Campus Map Pins &rarr;</a>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Map Section Heading</label>
                            <input type="text" name="data[map_heading]" value="<?= e(array_key_exists('map_heading', $data) ? $data['map_heading'] : 'Campus Life') ?>" placeholder="Campus Life" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Map Section Subtitle</label>
                            <input type="text" name="data[map_subtext]" value="<?= e(array_key_exists('map_subtext', $data) ? $data['map_subtext'] : 'Hover over any building pin to preview its photo or video, or click to explore.') ?>" placeholder="Hover over any building pin..." class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-slate-600">Facility Highlights (shown beside Campus Map)</span>
                            <button type="button" onclick="addRepeaterRow('facList', 'facTpl')" class="text-xs font-medium text-[#A84F1A] hover:underline">+ Add Facility</button>
                        </div>
                        <div id="facList" class="space-y-3">
                            <?php foreach ($items as $fi => $it): ?>
                                <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
                                    <input type="text" name="data[items][<?= $fi ?>][title]" value="<?= e($it['title'] ?? '') ?>" placeholder="Facility Name" class="col-span-12 md:col-span-4 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                    <textarea name="data[items][<?= $fi ?>][text]" rows="2" placeholder="Short description" class="col-span-11 md:col-span-7 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><?= e($it['text'] ?? '') ?></textarea>
                                    <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Top-Right Link Label</label>
                            <input type="text" name="data[cta_text]" value="<?= e(array_key_exists('cta_text', $data) ? $data['cta_text'] : 'All facilities') ?>" placeholder="All facilities" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Top-Right Link URL</label>
                            <input type="text" name="data[cta_url]" value="<?= e(array_key_exists('cta_url', $data) ? $data['cta_url'] : '/facilities') ?>" placeholder="/facilities" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                        </div>
                    </div>
                </div>

            <?php elseif ($sKey === 'activities'):
                $items = $data['items'] ?? [];
            ?>
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-medium text-slate-600">Activity Cards</span>
                        <button type="button" onclick="addRepeaterRow('actList', 'actTpl')" class="text-xs font-medium text-[#A84F1A] hover:underline">+ Add Activity</button>
                    </div>
                    <div id="actList" class="space-y-3">
                        <?php foreach ($items as $ai => $it): ?>
                            <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
                                <input type="text" name="data[items][<?= $ai ?>][title]" value="<?= e($it['title'] ?? '') ?>" placeholder="Activity Title" class="col-span-12 md:col-span-3 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                <input type="text" name="data[items][<?= $ai ?>][url]" value="<?= e($it['url'] ?? '') ?>" placeholder="Link URL" class="col-span-12 md:col-span-3 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
                                <textarea name="data[items][<?= $ai ?>][text]" rows="2" placeholder="Short description" class="col-span-11 md:col-span-5 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"><?= e($it['text'] ?? '') ?></textarea>
                                <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 mt-3 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Top-Right Link Label</label>
                            <input type="text" name="data[cta_text]" value="<?= e(array_key_exists('cta_text', $data) ? $data['cta_text'] : 'Explore activities') ?>" placeholder="Explore activities" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Top-Right Link URL</label>
                            <input type="text" name="data[cta_url]" value="<?= e(array_key_exists('cta_url', $data) ? $data['cta_url'] : '/activities') ?>" placeholder="/activities" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                        </div>
                    </div>
                </div>

            <?php elseif ($sKey === 'notices'): ?>
                <div class="max-w-xs">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Max Notices Shown on Homepage</label>
                    <input type="number" min="1" max="20" name="data[limit]" value="<?= (int)($data['limit'] ?? 5) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                </div>

            <?php elseif ($sKey === 'gallery'): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Top-Right Link Label</label>
                        <input type="text" name="data[cta_text]" value="<?= e(array_key_exists('cta_text', $data) ? $data['cta_text'] : 'View full gallery') ?>" placeholder="View full gallery" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Top-Right Link URL</label>
                        <input type="text" name="data[cta_url]" value="<?= e(array_key_exists('cta_url', $data) ? $data['cta_url'] : '/activities-gallery') ?>" placeholder="/activities-gallery" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                    </div>
                </div>

            <?php elseif ($sKey === 'contact_form'): ?>
                <div class="space-y-4">
                    <div class="bg-[#FAF8F3] border border-slate-200 rounded-lg px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="text-slate-600">Campus address, phone, email, and school hours shown on the left come from <strong>School Settings</strong>. Submitted messages appear in Enquiries.</span>
                        <div class="flex items-center gap-4 whitespace-nowrap">
                            <a href="settings" class="font-medium text-[#A84F1A] hover:underline">Open School Settings &rarr;</a>
                            <a href="enquiries?type=contact" class="font-medium text-[#A84F1A] hover:underline">Open Enquiries &rarr;</a>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Intro Description</label>
                        <textarea name="data[description]" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm"><?= e(array_key_exists('description', $data) ? $data['description'] : 'Questions about admissions, campus visits, or academics? Write to our office and we will respond during school hours.') ?></textarea>
                    </div>
                    <div class="max-w-xs">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Submit Button Text</label>
                        <input type="text" name="data[button_text]" value="<?= e(array_key_exists('button_text', $data) ? $data['button_text'] : 'Send message') ?>" placeholder="Send message" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                    </div>
                    <div class="pt-4 border-t border-slate-100">
                        <div class="text-xs font-medium text-slate-700 mb-3">Form Field Labels</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div class="min-w-0">
                                <label class="block text-xs text-slate-500 mb-1">Name Field</label>
                                <input type="text" name="data[home_label_name]" value="<?= e(setting('home_label_name', 'Your name *')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                            </div>
                            <div class="min-w-0">
                                <label class="block text-xs text-slate-500 mb-1">Phone Field</label>
                                <input type="text" name="data[home_label_phone]" value="<?= e(setting('home_label_phone', 'Phone number *')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                            </div>
                            <div class="min-w-0">
                                <label class="block text-xs text-slate-500 mb-1">Email Field</label>
                                <input type="text" name="data[home_label_email]" value="<?= e(setting('home_label_email', 'Email')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                            </div>
                            <div class="min-w-0">
                                <label class="block text-xs text-slate-500 mb-1">Subject Field</label>
                                <input type="text" name="data[home_label_subject]" value="<?= e(setting('home_label_subject', 'Subject')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                            </div>
                            <div class="min-w-0 sm:col-span-2">
                                <label class="block text-xs text-slate-500 mb-1">Message Field</label>
                                <input type="text" name="data[home_label_message]" value="<?= e(setting('home_label_message', 'Message *')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm">
                            </div>
                        </div>
                    </div>
                    <?php render_admin_custom_fields_builder('home_custom_fields', 'home_custom_fields', false); ?>
                </div>
            <?php endif; ?>

            <div class="flex justify-end pt-2">
                <button type="submit" class="bg-[#162B4D] hover:opacity-95 text-white text-sm font-medium px-5 py-2 rounded-lg">
                    Save Changes
                </button>
            </div>
        </form>
    </details>
    <?php endforeach; ?>
</div>

<template id="hlTpl">
    <div class="grid grid-cols-12 gap-2 items-center rep-row">
        <input type="text" name="data[highlights][__IDX__][label]" placeholder="Label" class="col-span-5 px-3 py-1.5 border border-slate-200 rounded-lg text-sm">
        <input type="text" name="data[highlights][__IDX__][value]" placeholder="Value" class="col-span-6 px-3 py-1.5 border border-slate-200 rounded-lg text-sm">
        <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 hover:underline">Remove</button>
    </div>
</template>
<template id="prTpl">
    <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
        <input type="text" name="data[items][__IDX__][title]" placeholder="Principle Title" class="col-span-12 md:col-span-4 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
        <textarea name="data[items][__IDX__][text]" rows="2" placeholder="Explanation" class="col-span-11 md:col-span-7 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"></textarea>
        <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
    </div>
</template>
<template id="perTpl">
    <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
        <div class="col-span-12 md:col-span-4 space-y-2">
            <input type="text" name="data[items][__IDX__][title]" placeholder="Title (e.g. Prospective Parents)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
            <input type="text" name="data[items][__IDX__][badge]" placeholder="Subtitle (e.g. The Seekers)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
            <input type="text" name="data[items][__IDX__][url]" placeholder="Link URL (e.g. /admission)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
        </div>
        <div class="col-span-11 md:col-span-7 space-y-2">
            <input type="text" name="data[items][__IDX__][goal]" placeholder="Goal text" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
            <textarea name="data[items][__IDX__][portal]" rows="2" placeholder="Portal description" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"></textarea>
        </div>
        <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
    </div>
</template>
<template id="dimTpl">
    <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
        <div class="col-span-12 md:col-span-4 space-y-2">
            <input type="text" name="data[items][__IDX__][title]" placeholder="Dimension (e.g. Physical)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
            <input type="text" name="data[items][__IDX__][subtitle]" placeholder="Subtitle (e.g. Sports & Yoga)" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
        </div>
        <div class="col-span-11 md:col-span-7 space-y-2">
            <textarea name="data[items][__IDX__][text]" rows="2" placeholder="Description" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"></textarea>
            <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                <span>Add photos (multiple allowed):</span>
                <input type="file" name="dim_images[__IDX__][]" multiple accept="image/*" class="text-xs text-slate-600">
            </label>
        </div>
        <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
    </div>
</template>
<template id="facTpl">
    <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
        <input type="text" name="data[items][__IDX__][title]" placeholder="Facility Name" class="col-span-12 md:col-span-4 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
        <textarea name="data[items][__IDX__][text]" rows="2" placeholder="Short description" class="col-span-11 md:col-span-7 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"></textarea>
        <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
    </div>
</template>
<template id="actTpl">
    <div class="p-3 rounded-lg bg-[#FAF8F3] border border-slate-200 grid grid-cols-12 gap-3 items-start rep-row">
        <input type="text" name="data[items][__IDX__][title]" placeholder="Activity Title" class="col-span-12 md:col-span-3 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
        <input type="text" name="data[items][__IDX__][url]" placeholder="Link URL" class="col-span-12 md:col-span-3 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white">
        <textarea name="data[items][__IDX__][text]" rows="2" placeholder="Short description" class="col-span-11 md:col-span-5 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-white"></textarea>
        <button type="button" onclick="this.closest('.rep-row').remove()" class="col-span-1 text-xs text-red-600 pt-2">Remove</button>
    </div>
</template>

<script>
let repCounter = Math.max(100, document.querySelectorAll('[name*="["]').length + 10);
function addRepeaterRow(listId, tplId) {
    const tpl = document.getElementById(tplId).innerHTML.replace(/__IDX__/g, String(++repCounter));
    document.getElementById(listId).insertAdjacentHTML('beforeend', tpl);
}
</script>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
