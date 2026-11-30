<?php
declare(strict_types=1);

use App\Core\Env;
use App\Core\Security;

/**
 * Creates (or reconciles) the bootstrap administrator from .env.
 * Idempotent: safe to run on every deploy.
 */
return [
    'label' => 'AdminSeeder',
    'run'   => static function (PDO $pdo): void {
        $email    = Env::get('ADMIN_EMAIL');
        $password = Env::get('ADMIN_PASSWORD');
        $name     = Env::get('ADMIN_NAME', 'مدیر سایت');

        if ($email === null || $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('ADMIN_EMAIL is missing or invalid in .env');
        }

        if ($password === null || mb_strlen($password) < 20) {
            throw new RuntimeException('ADMIN_PASSWORD must exist and be at least 20 characters long.');
        }

        $hash = password_hash($password, PASSWORD_ARGON2ID);

        if ($hash === false) {
            throw new RuntimeException('Could not hash the administrator password.');
        }

        $existing = $pdo->prepare('SELECT id, password_hash FROM admins WHERE email = :email LIMIT 1');
        $existing->execute(['email' => $email]);
        $admin = $existing->fetch();

        if (!is_array($admin)) {
            $insert = $pdo->prepare(
                'INSERT INTO admins (name, email, password_hash) VALUES (:name, :email, :hash)'
            );
            $insert->execute([
                'name'  => (string) $name,
                'email' => $email,
                'hash'  => $hash,
            ]);

            return;
        }

        // Keep the account in sync with .env without touching unrelated data.
        if (!password_verify($password, (string) $admin['password_hash'])) {
            $update = $pdo->prepare(
                'UPDATE admins SET name = :name, password_hash = :hash WHERE id = :id'
            );
            $update->execute([
                'name' => (string) $name,
                'hash' => $hash,
                'id'   => (int) $admin['id'],
            ]);
        }
    },
];