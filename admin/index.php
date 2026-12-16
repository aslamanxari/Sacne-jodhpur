<?php
declare(strict_types=1);

$adminTitle = 'Dashboard';
require_once __DIR__ . '/_layout_top.php';

$pdo = db();
$stats = [
    'enquiries' => (int)$pdo->query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn(),
    'notices'   => (int)$pdo->query('SELECT COUNT(*) FROM notices WHERE is_active = 1')->fetchColumn(),
    'gallery'   => (int)$pdo->query('SELECT COUNT(*) FROM gallery_items WHERE is_active = 1')->fetchColumn(),
    'tcs'       => (int)$pdo->query('SELECT COUNT(*) FROM transfer_certificates WHERE is_active = 1')->fetchColumn(),
    'docs'      => (int)$pdo->query('SELECT COUNT(*) FROM documents WHERE is_active = 1')->fetchColumn(),
    'pages'     => (int)$pdo->query('SELECT COUNT(*) FROM pages WHERE is_published = 1')->fetchColumn(),
    'blogs'     => (int)$pdo->query('SELECT COUNT(*) FROM blog_posts WHERE is_published = 1')->fetchColumn(),
];

$recentEnquiries = $pdo->query('SELECT * FROM enquiries ORDER BY created_at DESC LIMIT 8')->fetchAll();
?>

<!-- Summary Counts -->
<div class="space-y-4 mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="enquiries" class="sm:col-span-2 bg-white rounded-xl p-5 border border-stone-200 hover:border-stone-300 transition-colors flex items-end justify-between gap-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
            <div>
                <div class="text-xs font-medium text-stone-500">New Enquiries</div>
                <div class="text-3xl font-medium tabular-nums <?= $stats['enquiries'] > 0 ? 'text-[#A84F1A]' : 'text-stone-900' ?> mt-1"><?= $stats['enquiries'] ?></div>
            </div>
            <div class="text-xs font-medium <?= $stats['enquiries'] > 0 ? 'text-[#A84F1A]' : 'text-stone-500' ?> whitespace-nowrap">
                <?= $stats['enquiries'] > 0 ? 'Awaiting review &rarr;' : 'All caught up' ?>
            </div>
        </a>
        <a href="notices" class="bg-white rounded-xl p-5 border border-stone-200 hover:border-stone-300 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
            <div class="text-xs font-medium text-stone-500">Active Notices</div>
            <div class="text-2xl font-medium tabular-nums text-stone-900 mt-1"><?= $stats['notices'] ?></div>
        </a>
        <a href="gallery" class="bg-white rounded-xl p-5 border border-stone-200 hover:border-stone-300 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
            <div class="text-xs font-medium text-stone-500">Gallery Photos</div>
            <div class="text-2xl font-medium tabular-nums text-stone-900 mt-1"><?= $stats['gallery'] ?></div>
        </a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="tc" class="bg-white rounded-xl p-5 border border-stone-200 hover:border-stone-300 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
            <div class="text-xs font-medium text-stone-500">Transfer Certificates</div>
            <div class="text-2xl font-medium tabular-nums text-stone-900 mt-1"><?= $stats['tcs'] ?></div>
        </a>
        <a href="documents" class="bg-white rounded-xl p-5 border border-stone-200 hover:border-stone-300 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
            <div class="text-xs font-medium text-stone-500">Documents &amp; PDFs</div>
            <div class="text-2xl font-medium tabular-nums text-stone-900 mt-1"><?= $stats['docs'] ?></div>
        </a>
        <a href="pages" class="bg-white rounded-xl p-5 border border-stone-200 hover:border-stone-300 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
            <div class="text-xs font-medium text-stone-500">Published Pages</div>
            <div class="text-2xl font-medium tabular-nums text-stone-900 mt-1"><?= $stats['pages'] ?></div>
        </a>
        <a href="blog" class="bg-white rounded-xl p-5 border border-stone-200 hover:border-stone-300 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30">
            <div class="text-xs font-medium text-stone-500">Published Blog Posts</div>
            <div class="text-2xl font-medium tabular-nums text-stone-900 mt-1"><?= $stats['blogs'] ?></div>
        </a>
    </div>
</div>

<!-- Recent Enquiries -->
<div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
    <div class="px-5 py-4 border-b border-stone-200 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-stone-900">Recent Enquiries &amp; Applications</h2>
        <a href="enquiries" class="text-xs font-medium text-[#A84F1A] hover:underline">View all &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-stone-50 text-stone-600 text-xs">
                <tr>
                    <th class="px-5 py-3 font-medium">Type</th>
                    <th class="px-5 py-3 font-medium">Name</th>
                    <th class="px-5 py-3 font-medium">Contact</th>
                    <th class="px-5 py-3 font-medium">Subject</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <?php if (!$recentEnquiries): ?>
                    <tr><td colspan="6" class="px-5 py-8 text-center text-stone-400">No enquiries received yet.</td></tr>
                <?php else: foreach ($recentEnquiries as $eq): ?>
                    <tr class="hover:bg-stone-50 transition-colors">
                        <td class="px-5 py-3 capitalize text-xs text-stone-600 whitespace-nowrap"><?= e($eq['type']) ?></td>
                        <td class="px-5 py-3 font-medium text-stone-900"><?= e($eq['name']) ?></td>
                        <td class="px-5 py-3 text-stone-600 whitespace-nowrap tabular-nums"><?= e($eq['phone'] ?: $eq['email']) ?></td>
                        <td class="px-5 py-3 text-stone-600"><?= e($eq['subject']) ?></td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center gap-2 text-xs font-medium <?= $eq['status'] === 'new' ? 'text-stone-900' : 'text-stone-600' ?>">
                                <span class="w-1.5 h-1.5 rounded-full <?= $eq['status'] === 'new' ? 'bg-[#A84F1A]' : 'bg-emerald-600' ?>"></span>
                                <?= e(ucfirst($eq['status'])) ?>
                            </span>
                        </td>
                        <td class="px-5 py-3 text-stone-500 text-xs whitespace-nowrap tabular-nums"><?= e(date('d M Y, h:i A', strtotime($eq['created_at']))) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/_layout_bottom.php'; ?>
