<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Security core: output escaping, session hardening, CSRF, login throttling
 * and the Content-Security-Policy header.
 *
 * Transport-level headers (X-Content-Type-Options, X-Frame-Options,
 * Referrer-Policy, ServerTokens) are emitted by Apache; CSP is created here so
 * it can carry a per-request nonce for inline styles/scripts.
 */
final class Security
{
    public const SESSION_NAME = 'weblog_sid';

    public const CSRF_SESSION_KEY = '_csrf_token';

    /** Failed logins allowed before the IP is temporarily blocked. */
    public const MAX_LOGIN_ATTEMPTS = 5;

    /** How long an IP stays blocked after hitting the limit. */
    public const LOGIN_BLOCK_MINUTES = 15;

    /** Only failures inside this window count towards the block. */
    public const LOGIN_WINDOW_MINUTES = 15;

    private static ?string $cspNonce = null;

    // -----------------------------------------------------------------------
    // Output escaping
    // -----------------------------------------------------------------------

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    // -----------------------------------------------------------------------
    // Session
    // -----------------------------------------------------------------------

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = self::isHttps();

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.gc_maxlifetime', '7200');

        session_name(self::SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        session_start();
    }

    /**
     * Rotate the session id on privilege change (login / logout).
     */
    public static function regenerateSession(): void
    {
        self::startSession();
        session_regenerate_id(true);
        self::rotateCsrfToken();
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    }

    // -----------------------------------------------------------------------
    // CSRF
    // -----------------------------------------------------------------------

    public static function csrfToken(): string
    {
        self::startSession();

        if (empty($_SESSION[self::CSRF_SESSION_KEY]) || !is_string($_SESSION[self::CSRF_SESSION_KEY])) {
            $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CSRF_SESSION_KEY];
    }

    public static function rotateCsrfToken(): string
    {
        self::startSession();
        $_SESSION[self::CSRF_SESSION_KEY] = bin2hex(random_bytes(32));

        return $_SESSION[self::CSRF_SESSION_KEY];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_token" value="' . self::escape(self::csrfToken()) . '">';
    }

    /**
     * Constant-time comparison; rejects empty/malformed tokens.
     */
    public static function verifyCsrf(mixed $token): bool
    {
        self::startSession();

        $stored = $_SESSION[self::CSRF_SESSION_KEY] ?? null;

        if (!is_string($token) || !is_string($stored) || $stored === '' || strlen($token) !== strlen($stored)) {
            return false;
        }

        return hash_equals($stored, $token);
    }

    // -----------------------------------------------------------------------
    // Response headers
    // -----------------------------------------------------------------------

    public static function cspNonce(): string
    {
        if (self::$cspNonce === null) {
            self::$cspNonce = base64_encode(random_bytes(16));
        }

        return self::$cspNonce;
    }

    public static function securityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        $nonce = self::cspNonce();

        $policy = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "img-src 'self' data:",
            "font-src 'self'",
            "style-src 'self' 'nonce-" . $nonce . "'",
            "script-src 'self' 'nonce-" . $nonce . "'",
            "connect-src 'self'",
        ]);

        header('Content-Security-Policy: ' . $policy);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header_remove('X-Powered-By');
    }

    // -----------------------------------------------------------------------
    // Login throttling (IP based, backed by login_attempts)
    // -----------------------------------------------------------------------

    public static function clientIp(): string
    {
        // REMOTE_ADDR is the only value a client cannot spoof without a
        // trusted reverse proxy in front of the application.
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        return filter_var($ip, FILTER_VALIDATE_IP) === false ? '0.0.0.0' : $ip;
    }

    public static function isLoginBlocked(string $ip): bool
    {
        return self::blockRemainingSeconds($ip) > 0;
    }

    /**
     * Seconds left on the current block (0 when the IP is free).
     */
    public static function blockRemainingSeconds(string $ip): int
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'SELECT success, TIMESTAMPDIFF(SECOND, attempted_at, NOW()) AS age_seconds
               FROM login_attempts
              WHERE ip = :ip
                AND attempted_at >= (NOW() - INTERVAL ' . self::LOGIN_WINDOW_MINUTES . ' MINUTE)
              ORDER BY attempted_at DESC, id DESC'
        );
        $statement->execute(['ip' => $ip]);
        $rows = $statement->fetchAll();

        $consecutiveFailures = 0;
        $fifthFailureAge     = null;

        foreach ($rows as $row) {
            if ((int) $row['success'] === 1) {
                break; // a success resets the streak
            }

            $consecutiveFailures++;

            if ($consecutiveFailures === self::MAX_LOGIN_ATTEMPTS) {
                $fifthFailureAge = (int) $row['age_seconds'];
                break;
            }
        }

        if ($fifthFailureAge === null) {
            return 0;
        }

        return max(0, self::LOGIN_BLOCK_MINUTES * 60 - $fifthFailureAge);
    }

    public static function recordLoginAttempt(string $ip, ?string $email, bool $success): void
    {
        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'INSERT INTO login_attempts (ip, email, success) VALUES (:ip, :email, :success)'
        );
        $statement->execute([
            'ip'      => $ip,
            'email'   => $email !== null ? mb_substr($email, 0, 190) : null,
            'success' => $success ? 1 : 0,
        ]);

        // Opportunistic housekeeping, no cron required.
        if (random_int(1, 100) === 1) {
            $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 7 DAY)');
        }
    }

    public static function clearLoginAttempts(string $ip): void
    {
        $statement = Database::connection()->prepare('DELETE FROM login_attempts WHERE ip = :ip');
        $statement->execute(['ip' => $ip]);
    }

    /**
     * Full login flow: throttling, credential check, session rotation,
     * login bookkeeping.
     *
     * @return array{ok: bool, reason: string|null, admin_id?: int, retry_after?: int}
     */
    public static function attemptLogin(string $email, string $password): array
    {
        $ip = self::clientIp();

        $blocked = self::blockRemainingSeconds($ip);
        if ($blocked > 0) {
            return ['ok' => false, 'reason' => 'rate_limited', 'retry_after' => $blocked];
        }

        $pdo = Database::connection();

        $statement = $pdo->prepare(
            'SELECT id, name, password_hash FROM admins WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $admin = $statement->fetch();

        if (!is_array($admin) || !password_verify($password, (string) $admin['password_hash'])) {
            self::recordLoginAttempt($ip, $email, false);

            return ['ok' => false, 'reason' => 'invalid_credentials'];
        }

        if (password_needs_rehash((string) $admin['password_hash'], PASSWORD_ARGON2ID)) {
            $rehash = $pdo->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id');
            $rehash->execute([
                'hash' => password_hash($password, PASSWORD_ARGON2ID),
                'id'   => (int) $admin['id'],
            ]);
        }

        self::recordLoginAttempt($ip, $email, true);
        self::regenerateSession();

        $_SESSION['admin_id'] = (int) $admin['id'];

        $touch = $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id');
        $touch->execute(['id' => (int) $admin['id']]);

        return ['ok' => true, 'reason' => null, 'admin_id' => (int) $admin['id']];
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Strict',
            ]);
        }

        session_destroy();
    }

    public static function currentAdminId(): ?int
    {
        self::startSession();

        return isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
    }

    /**
     * Light query used by the health page and tests.
     */
    public static function countFailedAttempts(string $ip): int
    {
        $statement = Database::connection()->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE ip = :ip AND success = 0'
        );
        $statement->execute(['ip' => $ip]);

        return (int) $statement->fetchColumn();
    }
}