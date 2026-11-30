<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Flash;
use App\Core\Slug;

function admin_categories_index(): void
{
    require_admin();

    $pdo       = Database::connection();
    $editId    = (int) ($_GET['edit'] ?? 0);
    $editing   = null;
    $errors    = [];

    if ($editId > 0) {
        $statement = $pdo->prepare('SELECT * FROM blog_categories WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $editId]);
        $editing = $statement->fetch() ?: null;

        if ($editing === null) {
            Flash::error('دسته‌بندی مورد نظر یافت نشد.');
            redirect(admin_url('categories'));
        }
    }

    $categories = $pdo->query(
        'SELECT c.id, c.name, c.slug, c.description, c.updated_at, COUNT(p.id) AS posts
           FROM blog_categories c
           LEFT JOIN posts p ON p.category_id = c.id
          GROUP BY c.id, c.name, c.slug, c.description, c.updated_at
          ORDER BY c.name'
    )->fetchAll();

    render_admin('categories', 'دسته‌بندی مقالات', 'categories', [
        'categories' => $categories,
        'editing'    => $editing,
        'errors'     => $errors,
        'old'        => [],
    ]);
}

function admin_categories_store(): void
{
    require_admin();
    verify_csrf_or_abort();

    $name        = post_string('name');
    $description = post_string('description');
    $slugInput   = post_string('slug');
    $errors      = [];

    if ($name === '') {
        $errors[] = 'نام دسته‌بندی الزامی است.';
    } elseif (mb_strlen($name) > 100) {
        $errors[] = 'نام دسته‌بندی حداکثر ۱۰۰ کاراکتر است.';
    }

    if (mb_strlen($description) > 320) {
        $errors[] = 'توضیح سئو حداکثر ۳۲۰ کاراکتر است.';
    }

    if ($errors !== []) {
        foreach ($errors as $error) {
            Flash::error($error);
        }

        redirect(admin_url('categories'));
    }

    $pdo  = Database::connection();
    $slug = Slug::unique($pdo, 'blog_categories', Slug::make($slugInput !== '' ? $slugInput : $name, 'category'));

    $statement = $pdo->prepare(
        'INSERT INTO blog_categories (name, slug, description) VALUES (:name, :slug, :description)'
    );
    $statement->execute(['name' => $name, 'slug' => $slug, 'description' => $description]);

    Flash::success('دسته‌بندی «' . $name . '» ایجاد شد.');
    redirect(admin_url('categories'));
}

function admin_categories_update(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $pdo       = Database::connection();
    $id        = (int) $params['id'];
    $statement = $pdo->prepare('SELECT * FROM blog_categories WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);
    $category = $statement->fetch();

    if (!is_array($category)) {
        http_response_code(404);
        view('404', ['path' => admin_url('categories')]);
        exit;
    }

    $name        = post_string('name');
    $description = post_string('description');
    $slugInput   = post_string('slug');

    if ($name === '') {
        Flash::error('نام دسته‌بندی الزامی است.');
        redirect(admin_url('categories?edit=' . $id));
    }

    $slug = Slug::unique(
        $pdo,
        'blog_categories',
        Slug::make($slugInput !== '' ? $slugInput : $name, 'category'),
        $id
    );

    $update = $pdo->prepare(
        'UPDATE blog_categories SET name = :name, slug = :slug, description = :description WHERE id = :id'
    );
    $update->execute(['name' => $name, 'slug' => $slug, 'description' => $description, 'id' => $id]);

    Flash::success('دسته‌بندی به‌روزرسانی شد.');
    redirect(admin_url('categories'));
}

function admin_categories_delete(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $pdo       = Database::connection();
    $id        = (int) $params['id'];
    $statement = $pdo->prepare('SELECT name FROM blog_categories WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);
    $name = $statement->fetchColumn();

    if ($name === false) {
        Flash::error('دسته‌بندی یافت نشد.');
        redirect(admin_url('categories'));
    }

    $delete = $pdo->prepare('DELETE FROM blog_categories WHERE id = :id');
    $delete->execute(['id' => $id]);

    Flash::success('دسته‌بندی «' . (string) $name . '» حذف شد. مقالات آن بدون دسته‌بندی شدند.');
    redirect(admin_url('categories'));
}