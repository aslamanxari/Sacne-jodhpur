<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Uploader.php';

Auth::requireAdmin();
$adminUser = Auth::user();
$currentScript = pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_FILENAME);

$_adminNavGroups = [
    'Daily Work' => [
        ['index', 'Dashboard', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['notices', 'Notices & Events', 'M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z'],
        ['gallery', 'Photo Gallery', 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['enquiries', 'Enquiries', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        ['tc', 'Transfer Certificates', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
    ],
    'Website Content' => [
        ['home-sections', 'Homepage', 'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z'],
        ['pages', 'Pages', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ['blog', 'Blog & Articles', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z'],
        ['documents', 'Documents & PDFs', 'M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
        ['campus-map', 'Campus Map', 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z'],
        ['team', 'Council & Faculty', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
    ],
    'Setup' => [
        ['menus', 'Navbar Menu', 'M4 6h16M4 12h16M4 18h16'],
        ['footer', 'Footer Menu', 'M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm0 10h16'],
        ['settings', 'School Settings', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
        ['profile', 'My Account', 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
    ],
];
$flashMsg = flash('admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle ?? 'Admin Panel') ?> | <?= e(setting('site_short_name', 'SACNE')) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
</head>
<body class="bg-[#F6F4EF] text-[#1F2421] antialiased">
<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-stone-200 flex-shrink-0 hidden md:flex md:sticky md:top-0 md:h-screen flex-col">
        <div class="px-4 h-16 border-b border-stone-200 flex items-center justify-between flex-shrink-0">
            <div class="min-w-0">
                <div class="text-xs font-medium text-[#A84F1A]">School Admin</div>
                <div class="text-sm font-semibold text-stone-900 truncate"><?= e(setting('site_short_name', 'SACNE Jodhpur')) ?></div>
            </div>
            <button type="button" onclick="document.getElementById('adminSidebar').classList.add('hidden')" class="md:hidden p-1.5 rounded-lg text-stone-500 hover:bg-stone-100 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30" aria-label="Close menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <nav class="flex-1 px-3 py-4 space-y-6 overflow-y-auto">
            <?php foreach ($_adminNavGroups as $_adminGroupLabel => $_adminGroupItems): ?>
                <div>
                    <div class="px-3 mb-2 text-xs font-medium text-stone-400"><?= e($_adminGroupLabel) ?></div>
                    <div class="space-y-1">
                        <?php foreach ($_adminGroupItems as [$_adminNavFile, $_adminNavLabel, $_adminNavIcon]):
                            $_adminNavActive = $currentScript === $_adminNavFile;
                        ?>
                            <a href="<?= e(url('admin/' . $_adminNavFile)) ?>"
                               class="flex items-center gap-2.5 px-3 h-8 rounded-lg text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30 <?= $_adminNavActive ? 'bg-[#162B4D] text-white' : 'text-stone-700 hover:bg-stone-100 hover:text-stone-900' ?>">
                                <svg class="w-4 h-4 flex-shrink-0 <?= $_adminNavActive ? 'text-white' : 'text-stone-400' ?>" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="<?= e($_adminNavIcon) ?>"/>
                                </svg>
                                <span class="truncate"><?= e($_adminNavLabel) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>
        <div class="p-3 border-t border-stone-200 grid grid-cols-2 gap-2">
            <a href="<?= e(url('/')) ?>" target="_blank" class="inline-flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg border border-stone-200 hover:bg-stone-50 text-xs font-medium text-stone-700 transition-colors">
                <span>Live Site</span>
                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
            </a>
            <a href="<?= e(url('admin/logout')) ?>" class="text-center py-1.5 px-2 rounded-lg bg-stone-100 hover:bg-stone-200 text-xs font-medium text-stone-700 transition-colors">
                Sign Out
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-stone-200 px-4 sm:px-6 h-16 flex items-center justify-between gap-3 flex-shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="document.getElementById('adminSidebar').classList.toggle('hidden'); document.getElementById('adminSidebar').classList.toggle('flex');" class="md:hidden p-2 rounded-lg border border-stone-200 text-stone-600 hover:bg-stone-50 transition-colors flex-shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#162B4D]/30" aria-label="Open menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="text-base sm:text-lg font-semibold text-stone-900 truncate"><?= e($adminTitle ?? 'Dashboard') ?></h1>
            </div>
            <div class="flex items-center gap-3 text-sm flex-shrink-0">
                <span class="text-xs text-stone-500 hidden sm:inline"><?= e($adminUser['email'] ?? '') ?></span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 max-w-6xl w-full mx-auto">
            <?php if ($flashMsg): ?>
                <div class="mb-6 px-4 py-3 rounded-lg border text-sm font-medium <?= $flashMsg['type'] === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
                    <?= e($flashMsg['message']) ?>
                </div>
            <?php endif; ?>
