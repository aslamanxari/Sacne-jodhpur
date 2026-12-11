<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';

Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');

    $fields = [
        'site_name', 'site_short_name', 'site_motto', 'site_tagline',
        'header_cta_text', 'header_cta_url',
        'site_email', 'site_phone', 'site_mobile', 'site_address', 'school_timings', 'map_embed_url',
        'facebook_url', 'youtube_url', 'instagram_url', 'twitter_url',
        'seo_title', 'seo_description',
    ];

    foreach ($fields as $f) {
        if (isset($_POST[$f])) {
            $stmt->execute([$f, trim((string)$_POST[$f])]);
        }
    }

    flash('admin', 'Site settings & theme updated successfully.');

    redirect('admin/settings');
}

$adminTitle = 'Site & Theme Control';
require_once __DIR__ . '/_layout_top.php';
?>

<form method="POST" class="space-y-6">
    <?= Auth::csrfField() ?>

    <!-- Branding & Identity -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-800 mb-4 pb-2 border-b">School Identity & Branding</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">School Full Name</label>
                <input type="text" name="site_name" value="<?= e(setting('site_name')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Short Name</label>
                <input type="text" name="site_short_name" value="<?= e(setting('site_short_name')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Sanskrit Motto</label>
                <input type="text" name="site_motto" value="<?= e(setting('site_motto')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tagline</label>
                <input type="text" name="site_tagline" value="<?= e(setting('site_tagline')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Header Button Text</label>
                <input type="text" name="header_cta_text" value="<?= e(setting('header_cta_text', 'Contact Us')) ?>" placeholder="Contact Us" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Header Button Link</label>
                <input type="text" name="header_cta_url" value="<?= e(setting('header_cta_url', 'contact-us')) ?>" placeholder="contact-us" class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
    </div>

    <!-- Contact & Timings -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-800 mb-4 pb-2 border-b">Contact Details & School Timings</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="site_email" value="<?= e(setting('site_email')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Landline Phone</label>
                <input type="text" name="site_phone" value="<?= e(setting('site_phone')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Mobile Numbers</label>
                <input type="text" name="site_mobile" value="<?= e(setting('site_mobile')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">School Timings</label>
                <input type="text" name="school_timings" value="<?= e(setting('school_timings')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Campus Address</label>
                <input type="text" name="site_address" value="<?= e(setting('site_address')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Google Maps Embed URL</label>
                <input type="text" name="map_embed_url" value="<?= e(setting('map_embed_url')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
    </div>

    <!-- SEO & Social -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-800 mb-4 pb-2 border-b">SEO & Social Media</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Facebook URL</label>
                <input type="url" name="facebook_url" value="<?= e(setting('facebook_url')) ?>" placeholder="https://facebook.com/..." class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">YouTube URL</label>
                <input type="url" name="youtube_url" value="<?= e(setting('youtube_url')) ?>" placeholder="https://youtube.com/@..." class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Instagram URL</label>
                <input type="url" name="instagram_url" value="<?= e(setting('instagram_url')) ?>" placeholder="https://instagram.com/..." class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Twitter / X URL</label>
                <input type="url" name="twitter_url" value="<?= e(setting('twitter_url')) ?>" placeholder="https://x.com/..." class="w-full px-3 py-2 border rounded-lg">
            </div>
        </div>
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Default Meta Title</label>
                <input type="text" name="seo_title" value="<?= e(setting('seo_title')) ?>" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Default Meta Description</label>
                <textarea name="seo_description" rows="2" class="w-full px-3 py-2 border rounded-lg"><?= e(setting('seo_description')) ?></textarea>
            </div>
        </div>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="bg-[#162B4D] hover:bg-[#10203A] text-white font-semibold px-6 py-2.5 rounded-lg shadow">
            Save All Settings
        </button>
    </div>
</form>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
