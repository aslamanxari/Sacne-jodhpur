<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Auth.php';

Auth::initSession();
if (Auth::check()) {
    redirect('admin');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireCsrf();
    $wait = Auth::isLoginLocked();
    if ($wait > 0) {
        $error = "Too many failed login attempts. Please wait {$wait} seconds.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (Auth::attempt($email, $password)) {
            redirect('admin');
        }
        $waitAfter = Auth::isLoginLocked();
        $error = $waitAfter > 0
            ? "Too many failed attempts. Locked for {$waitAfter} seconds."
            : 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | <?= e(setting('site_short_name', 'SACNE')) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#162B4D] flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-[#F6F4EF] rounded-2xl shadow-2xl overflow-hidden border border-white/10">
        <div class="bg-[#10203A] px-8 py-6 text-white text-center">
            <p class="text-[#F4B840] text-sm font-medium mb-1"><?= e(setting('site_motto', 'ॐ सत्यं ज्ञानं ज्योतिररविन्द')) ?></p>
            <h1 class="text-xl font-bold"><?= e(setting('site_name', 'Sri Aurobindo Centre of New Education')) ?></h1>
            <p class="text-[#D4DDD6] text-xs mt-1">Admin Control Panel</p>
        </div>
        <form method="POST" class="p-8 space-y-5 bg-white">
            <?= Auth::csrfField() ?>
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3 rounded-lg">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>
            <div>
                <label class="block text-sm font-medium text-[#1F2421] mb-1">Email Address</label>
                <input type="email" name="email" required autofocus
                       class="w-full px-4 py-2.5 border border-stone-300 rounded-lg bg-[#FAF8F3] focus:ring-2 focus:ring-[#162B4D] outline-none"
                       placeholder="admin@sacne.in">
            </div>
            <div>
                <label class="block text-sm font-medium text-[#1F2421] mb-1">Password</label>
                <input type="password" name="password" required
                       class="w-full px-4 py-2.5 border border-stone-300 rounded-lg bg-[#FAF8F3] focus:ring-2 focus:ring-[#162B4D] outline-none"
                       placeholder="••••••••">
            </div>
            <button type="submit"
                    class="w-full bg-[#D97736] hover:opacity-95 text-white font-semibold py-2.5 rounded-lg transition">
                Sign In to Admin Panel
            </button>
            <div class="text-center pt-2">
                <a href="<?= e(url('/')) ?>" class="text-xs text-[#555D57] hover:text-[#162B4D]">&larr; Back to Public Website</a>
            </div>
        </form>
    </div>
</body>
</html>
