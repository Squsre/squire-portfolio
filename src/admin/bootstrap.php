<?php
declare(strict_types=1);

/**
 * Shared admin helpers: URL building, guard, redirects, CSRF checks,
 * settings access and the layout renderer.
 *
 * Required by index.php after src/bootstrap.php.
 */

use App\Core\Database;
use App\Core\Flash;
use App\Core\Security;

if (!defined('ADMIN_BASE')) {
    define('ADMIN_BASE', '/' . ltrim((string) env('ADMIN_PATH', '/manage-portal'), '/'));
}

const ADMIN_LOGIN_PATH = '/login';

function admin_url(string $path = ''): string
{
    $path = ltrim($path, '/');

    return $path === '' ? ADMIN_BASE : ADMIN_BASE . '/' . $path;
}

function admin_login_url(): string
{
    return ADMIN_BASE . ADMIN_LOGIN_PATH;
}

function redirect(string $location, int $status = 302): never
{
    if (!headers_sent()) {
        header('Location: ' . $location, true, $status);
    }

    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_string(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

function post_int(string $key, int $default = 0): int
{
    $value = $_POST[$key] ?? null;

    return is_numeric($value) ? (int) $value : $default;
}

function post_bool(string $key): bool
{
    return in_array((string) ($_POST[$key] ?? ''), ['1', 'on', 'true'], true);
}

/**
 * CSRF guard for every state changing request.
 */
function verify_csrf_or_abort(): void
{
    if (Security::verifyCsrf($_POST['_token'] ?? null)) {
        return;
    }

    http_response_code(419);
    Flash::error('نشست شما منقضی شده است؛ لطفاً دوباره تلاش کنید.');
    redirect(current_admin() !== null ? admin_url('dashboard') : admin_login_url());
}

/**
 * @return array{id: int, name: string, email: string, last_login_at: ?string}|null
 */
function current_admin(): ?array
{
    static $admin = null;
    static $resolved = false;

    if ($resolved) {
        return $admin;
    }

    $resolved = true;
    $id       = Security::currentAdminId();

    if ($id === null) {
        return null;
    }

    $statement = Database::connection()->prepare(
        'SELECT id, name, email, last_login_at FROM admins WHERE id = :id LIMIT 1'
    );
    $statement->execute(['id' => $id]);
    $row = $statement->fetch();

    if (!is_array($row)) {
        Security::logout();
        return null;
    }

    $admin = [
        'id'            => (int) $row['id'],
        'name'          => (string) $row['name'],
        'email'         => (string) $row['email'],
        'last_login_at' => $row['last_login_at'] !== null ? (string) $row['last_login_at'] : null,
    ];

    return $admin;
}

/**
 * @return array{id: int, name: string, email: string, last_login_at: ?string}
 */
function require_admin(): array
{
    $admin = current_admin();

    if ($admin === null) {
        Flash::error('برای ادامه باید وارد شوید.');
        redirect(admin_login_url());
    }

    return $admin;
}

function require_guest(): void
{
    if (current_admin() !== null) {
        redirect(admin_url('dashboard'));
    }
}

/**
 * @return array<string, string>
 */
function settings_all(bool $refresh = false): array
{
    static $settings = null;

    if ($settings !== null && !$refresh) {
        return $settings;
    }

    $settings = [];

    foreach (Database::connection()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $row) {
        $settings[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
    }

    return $settings;
}

function setting(string $key, string $default = ''): string
{
    $value = settings_all()[$key] ?? '';

    return $value === '' ? $default : $value;
}

function save_setting(string $key, string $value, string $group = 'general'): void
{
    $statement = Database::connection()->prepare(
        'INSERT INTO site_settings (setting_key, setting_value, setting_group)
         VALUES (:key, :value, :group)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $statement->execute(['key' => $key, 'value' => $value, 'group' => $group]);
}

/**
 * Render an admin view inside the shared RTL layout.
 *
 * @param array<string, mixed> $data
 */
function render_admin(string $view, string $title, string $active = '', array $data = []): void
{
    $admin   = current_admin();
    $flashes = Flash::pull();

    ob_start();
    view('admin/' . $view, $data + ['admin' => $admin]);
    $content = (string) ob_get_clean();

    require VIEWS_PATH . '/admin/layout.php';
}

/**
 * Tiny helper for date formatting in the panel.
 */
function fa_date(?string $value): string
{
    if ($value === null || $value === '' || $value === '0000-00-00 00:00:00') {
        return '—';
    }

    $timestamp = strtotime($value);

    if ($timestamp === false) {
        return '—';
    }

    return date('Y/m/d H:i', $timestamp);
}