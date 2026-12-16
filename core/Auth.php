<?php
declare(strict_types=1);

final class Auth
{
    private const SESSION_TIMEOUT = 28800; // 8 hours idle timeout
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300;  // 5 minutes cooldown

    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.gc_maxlifetime', (string)self::SESSION_TIMEOUT);
            $sessDir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'scane_sessions';
            if (is_dir($sessDir) || @mkdir($sessDir, 0700, true)) {
                session_save_path($sessDir);
            }
            $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            session_set_cookie_params([
                'lifetime' => self::SESSION_TIMEOUT,
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function csrfToken(): string
    {
        self::initSession();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(): bool
    {
        self::initSession();
        $token = $_POST['_csrf'] ?? '';
        return is_string($token) && isset($_SESSION['_csrf_token']) && hash_equals($_SESSION['_csrf_token'], $token);
    }

    public static function requireCsrf(): void
    {
        if (!self::verifyCsrf()) {
            http_response_code(403);
            exit('Invalid CSRF token. Please refresh the page and try again.');
        }
    }

    private static function loginRateFile(): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
        return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sacne_login_rl_' . md5($ip) . '.json';
    }

    public static function isLoginLocked(): int
    {
        self::initSession();
        $now = time();
        $sessLock = (int)($_SESSION['_login_lock_until'] ?? 0);
        if ($sessLock > 0 && $sessLock <= $now) {
            unset($_SESSION['_login_lock_until'], $_SESSION['_login_attempts']);
            $sessLock = 0;
        }

        $ipLock = 0;
        $rlFile = self::loginRateFile();
        if (is_file($rlFile)) {
            $data = json_decode((string)@file_get_contents($rlFile), true);
            $ipLock = (int)($data['lock_until'] ?? 0);
            if ($ipLock > 0 && $ipLock <= $now) {
                @unlink($rlFile);
                $ipLock = 0;
            }
        }

        $lockUntil = max($sessLock, $ipLock);
        return $lockUntil > $now ? ($lockUntil - $now) : 0;
    }

    public static function attempt(string $email, string $password): bool
    {
        self::initSession();
        if (self::isLoginLocked() > 0) {
            return false;
        }

        $stmt = db()->prepare('SELECT * FROM admin_users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([trim($email)]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            unset($_SESSION['_login_attempts'], $_SESSION['_login_lock_until']);
            @unlink(self::loginRateFile());
            session_regenerate_id(true);
            $_SESSION['admin_user'] = [
                'id'    => (int)$user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];
            $_SESSION['_last_activity'] = time();
            db()->prepare('UPDATE admin_users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);
            return true;
        }

        $attempts = (int)($_SESSION['_login_attempts'] ?? 0) + 1;
        $_SESSION['_login_attempts'] = $attempts;
        if ($attempts >= self::MAX_LOGIN_ATTEMPTS) {
            $_SESSION['_login_lock_until'] = time() + self::LOCKOUT_SECONDS;
        }

        $rlFile = self::loginRateFile();
        $ipData = is_file($rlFile) ? (json_decode((string)@file_get_contents($rlFile), true) ?: []) : [];
        $ipAttempts = (int)($ipData['attempts'] ?? 0) + 1;
        $ipLockUntil = $ipAttempts >= self::MAX_LOGIN_ATTEMPTS ? (time() + self::LOCKOUT_SECONDS) : 0;
        @file_put_contents($rlFile, json_encode(['attempts' => $ipAttempts, 'lock_until' => $ipLockUntil]), LOCK_EX);

        return false;
    }

    public static function check(): bool
    {
        self::initSession();
        if (empty($_SESSION['admin_user']['id'])) {
            return false;
        }
        $last = (int)($_SESSION['_last_activity'] ?? 0);
        if ($last > 0 && (time() - $last) > self::SESSION_TIMEOUT) {
            self::logout();
            return false;
        }
        $_SESSION['_last_activity'] = time();
        return true;
    }

    public static function user(): ?array
    {
        self::initSession();
        return $_SESSION['admin_user'] ?? null;
    }

    public static function requireAdmin(): void
    {
        if (!self::check()) {
            redirect('admin/login');
        }
    }

    public static function logout(): void
    {
        self::initSession();
        unset($_SESSION['admin_user'], $_SESSION['_last_activity']);
        session_regenerate_id(true);
    }
}
