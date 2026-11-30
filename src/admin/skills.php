<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Flash;

const SKILL_CATEGORIES = [
    'backend' => 'بک‌اند',
    'game'    => 'توسعه بازی',
    'mobile'  => 'موبایل',
    'frontend' => 'فرانت‌اند',
    'tools'   => 'ابزارها',
];

function admin_skills_index(): void
{
    require_admin();

    $pdo      = Database::connection();
    $editId   = (int) ($_GET['edit'] ?? 0);
    $editing  = null;

    if ($editId > 0) {
        $statement = $pdo->prepare('SELECT * FROM skills WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $editId]);
        $editing = $statement->fetch() ?: null;
    }

    $skills = $pdo->query(
        'SELECT id, name, category, level, sort_order, updated_at FROM skills ORDER BY sort_order, id'
    )->fetchAll();

    $byCategory = [];

    foreach ($skills as $skill) {
        $byCategory[(string) $skill['category']][] = $skill;
    }

    render_admin('skills', 'مهارت‌ها', 'skills', [
        'skills'     => $skills,
        'byCategory' => $byCategory,
        'categories' => SKILL_CATEGORIES,
        'editing'    => $editing,
    ]);
}

function admin_skills_store(): void
{
    require_admin();
    verify_csrf_or_abort();

    $name     = post_string('name');
    $category = post_string('category', 'backend');
    $level    = max(0, min(100, post_int('level', 50)));
    $sort     = post_int('sort_order', 0);

    if ($name === '' || mb_strlen($name) > 100) {
        Flash::error('نام مهارت الزامی و حداکثر ۱۰۰ کاراکتر است.');
        redirect(admin_url('skills'));
    }

    if (!array_key_exists($category, SKILL_CATEGORIES)) {
        Flash::error('دسته‌بندی مهارت معتبر نیست.');
        redirect(admin_url('skills'));
    }

    $statement = Database::connection()->prepare(
        'INSERT INTO skills (name, category, level, sort_order) VALUES (:name, :category, :level, :sort)'
    );
    $statement->execute(['name' => $name, 'category' => $category, 'level' => $level, 'sort' => $sort]);

    Flash::success('مهارت «' . $name . '» اضافه شد.');
    redirect(admin_url('skills'));
}

function admin_skills_update(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $id        = (int) $params['id'];
    $statement = Database::connection()->prepare('SELECT id FROM skills WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);

    if ($statement->fetchColumn() === false) {
        Flash::error('مهارت یافت نشد.');
        redirect(admin_url('skills'));
    }

    $name     = post_string('name');
    $category = post_string('category', 'backend');
    $level    = max(0, min(100, post_int('level', 0)));
    $sort     = post_int('sort_order', 0);

    if ($name === '' || !array_key_exists($category, SKILL_CATEGORIES)) {
        Flash::error('داده‌های مهارت معتبر نیست.');
        redirect(admin_url('skills?edit=' . $id));
    }

    $update = Database::connection()->prepare(
        'UPDATE skills SET name = :name, category = :category, level = :level, sort_order = :sort WHERE id = :id'
    );
    $update->execute([
        'name'     => $name,
        'category' => $category,
        'level'    => $level,
        'sort'     => $sort,
        'id'       => $id,
    ]);

    Flash::success('مهارت به‌روزرسانی شد.');
    redirect(admin_url('skills'));
}

function admin_skills_delete(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $statement = Database::connection()->prepare('DELETE FROM skills WHERE id = :id');
    $statement->execute(['id' => (int) $params['id']]);

    Flash::success('مهارت حذف شد.');
    redirect(admin_url('skills'));
}