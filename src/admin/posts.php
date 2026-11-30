<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Flash;
use App\Core\ImageProcessor;
use App\Core\Markdown;
use App\Core\Slug;
use App\Core\Storage;

const POST_STATUSES = [
    'draft'     => 'پیش‌نویس',
    'published' => 'منتشرشده',
];

function post_find(int $id): array
{
    $statement = Database::connection()->prepare('SELECT * FROM posts WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);
    $post = $statement->fetch();

    if (!is_array($post)) {
        http_response_code(404);
        view('404', ['path' => admin_url('posts/' . $id)]);
        exit;
    }

    return $post;
}

/**
 * @return list<array<string, mixed>>
 */
function post_categories(): array
{
    return Database::connection()
        ->query('SELECT id, name, slug FROM blog_categories ORDER BY name')
        ->fetchAll();
}

function estimate_reading_time(string $content): int
{
    $words = preg_split('/\s+/u', trim(strip_tags($content))) ?: [];
    $words = array_filter($words, static fn (string $word): bool => $word !== '');

    return max(1, (int) ceil(count($words) / 200));
}

/**
 * @return array{0: array<string, mixed>, 1: list<string>}
 */
function post_payload(): array
{
    $errors = [];

    $title = post_string('title');

    if ($title === '') {
        $errors[] = 'عنوان مقاله الزامی است.';
    } elseif (mb_strlen($title) > 190) {
        $errors[] = 'عنوان حداکثر ۱۹۰ کاراکتر است.';
    }

    $status = post_string('status', 'draft');

    if (!array_key_exists($status, POST_STATUSES)) {
        $errors[] = 'وضعیت مقاله معتبر نیست.';
    }

    $categoryId = post_int('category_id', 0);

    if ($categoryId > 0) {
        $check = Database::connection()->prepare('SELECT COUNT(*) FROM blog_categories WHERE id = :id');
        $check->execute(['id' => $categoryId]);

        if ((int) $check->fetchColumn() === 0) {
            $errors[] = 'دسته‌بندی انتخاب‌شده وجود ندارد.';
            $categoryId = 0;
        }
    }

    $excerpt = post_string('excerpt');

    if (mb_strlen($excerpt) > 500) {
        $errors[] = 'خلاصه حداکثر ۵۰۰ کاراکتر است.';
    }

    $content = (string) ($_POST['content'] ?? '');
    $readingTime = post_int('reading_time', 0);

    if ($readingTime <= 0) {
        $readingTime = estimate_reading_time($content);
    }

    $metaTitle = post_string('meta_title');
    $metaDescription = post_string('meta_description');

    if (mb_strlen($metaTitle) > 190) {
        $errors[] = 'عنوان سئو حداکثر ۱۹۰ کاراکتر است.';
    }

    if (mb_strlen($metaDescription) > 320) {
        $errors[] = 'توضیح سئو حداکثر ۳۲۰ کاراکتر است.';
    }

    return [[
        'title'            => $title,
        'category_id'      => $categoryId > 0 ? $categoryId : null,
        'excerpt'          => $excerpt !== '' ? $excerpt : Markdown::toText($content, 220),
        'content'          => $content,
        'tags'             => json_encode(parse_tags(post_string('tags')), JSON_UNESCAPED_UNICODE),
        'reading_time'     => max(1, min(600, $readingTime)),
        'status'           => $status,
        'meta_title'       => $metaTitle,
        'meta_description' => $metaDescription,
        'slug'             => post_string('slug'),
    ], $errors];
}

function post_form_data(?array $post, array $errors = [], array $old = []): array
{
    return [
        'post'       => $post,
        'categories' => post_categories(),
        'statuses'   => POST_STATUSES,
        'errors'     => $errors,
        'old'        => $old,
    ];
}

function admin_posts_index(): void
{
    require_admin();

    $pdo      = Database::connection();
    $search   = trim((string) ($_GET['q'] ?? ''));
    $status   = (string) ($_GET['status'] ?? '');
    $category = (int) ($_GET['category'] ?? 0);
    $page     = max(1, (int) ($_GET['page'] ?? 1));
    $perPage  = 12;

    $where  = [];
    $params = [];

    if ($search !== '') {
        $where[]          = '(p.title LIKE :search OR p.excerpt LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }

    if (array_key_exists($status, POST_STATUSES)) {
        $where[]          = 'p.status = :status';
        $params['status'] = $status;
    }

    if ($category > 0) {
        $where[]            = 'p.category_id = :category';
        $params['category'] = $category;
    }

    $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

    $count = $pdo->prepare('SELECT COUNT(*) FROM posts p' . $whereSql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $pages  = max(1, (int) ceil($total / $perPage));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $statement = $pdo->prepare(
        'SELECT p.id, p.title, p.slug, p.status, p.views, p.reading_time, p.cover_image, p.updated_at,
                c.name AS category
           FROM posts p
           LEFT JOIN blog_categories c ON c.id = p.category_id' . $whereSql .
        ' ORDER BY p.updated_at DESC, p.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $statement->execute($params);

    render_admin('posts/index', 'مقالات', 'posts', [
        'posts'      => $statement->fetchAll(),
        'total'      => $total,
        'page'       => $page,
        'pages'      => $pages,
        'search'     => $search,
        'status'     => $status,
        'category'   => $category,
        'categories' => post_categories(),
        'statuses'   => POST_STATUSES,
    ]);
}

function admin_posts_create(): void
{
    require_admin();
    render_admin('posts/form', 'مقاله جدید', 'posts', post_form_data(null));
}

function admin_posts_store(): void
{
    require_admin();
    verify_csrf_or_abort();

    [$data, $errors] = post_payload();

    if ($errors !== []) {
        render_admin('posts/form', 'مقاله جدید', 'posts', post_form_data(null, $errors, $_POST));
        return;
    }

    $pdo   = Database::connection();
    $slug  = Slug::unique($pdo, 'posts', Slug::make($data['slug'] !== '' ? $data['slug'] : $data['title'], 'post'));
    $cover = null;

    try {
        $files = normalized_files('cover');

        if ($files !== []) {
            $cover = (new ImageProcessor())->processUpload($files[0])['path'];
        }
    } catch (Throwable $exception) {
        render_admin('posts/form', 'مقاله جدید', 'posts', post_form_data(null, ['تصویر شاخص: ' . $exception->getMessage()], $_POST));
        return;
    }

    $statement = $pdo->prepare(
        'INSERT INTO posts
            (author_id, category_id, title, slug, excerpt, content, cover_image, tags, reading_time, status, meta_title, meta_description, published_at)
         VALUES
            (:author, :category, :title, :slug, :excerpt, :content, :cover, :tags, :reading, :status, :meta_title, :meta_description, :published_at)'
    );

    $statement->execute([
        'author'           => (int) current_admin()['id'],
        'category'         => $data['category_id'],
        'title'            => $data['title'],
        'slug'             => $slug,
        'excerpt'          => $data['excerpt'],
        'content'          => $data['content'],
        'cover'            => $cover,
        'tags'             => $data['tags'],
        'reading'          => $data['reading_time'],
        'status'           => $data['status'],
        'meta_title'       => $data['meta_title'],
        'meta_description' => $data['meta_description'],
        'published_at'     => $data['status'] === 'published' ? date('Y-m-d H:i:s') : null,
    ]);

    Flash::success('مقاله «' . $data['title'] . '» ذخیره شد.');
    redirect(admin_url('posts'));
}

function admin_posts_edit(array $params): void
{
    require_admin();
    render_admin('posts/form', 'ویرایش مقاله', 'posts', post_form_data(post_find((int) $params['id'])));
}

function admin_posts_update(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $post = post_find((int) $params['id']);
    [$data, $errors] = post_payload();

    if ($errors !== []) {
        render_admin('posts/form', 'ویرایش مقاله', 'posts', post_form_data($post, $errors, $_POST));
        return;
    }

    $pdo      = Database::connection();
    $slug     = Slug::unique($pdo, 'posts', Slug::make($data['slug'] !== '' ? $data['slug'] : $data['title'], 'post'), (int) $post['id']);
    $cover    = $post['cover_image'] !== null ? (string) $post['cover_image'] : null;
    $oldCover = $cover;

    try {
        $files = normalized_files('cover');

        if ($files !== []) {
            $cover = (new ImageProcessor())->processUpload($files[0])['path'];
        } elseif (post_bool('remove_cover')) {
            $cover = null;
        }
    } catch (Throwable $exception) {
        render_admin('posts/form', 'ویرایش مقاله', 'posts', post_form_data($post, ['تصویر شاخص: ' . $exception->getMessage()], $_POST));
        return;
    }

    $publishedAt = $post['published_at'];

    if ($data['status'] === 'published' && $publishedAt === null) {
        $publishedAt = date('Y-m-d H:i:s');
    }

    $statement = $pdo->prepare(
        'UPDATE posts SET
            category_id = :category, title = :title, slug = :slug, excerpt = :excerpt,
            content = :content, cover_image = :cover, tags = :tags, reading_time = :reading,
            status = :status, meta_title = :meta_title, meta_description = :meta_description,
            published_at = :published_at
         WHERE id = :id'
    );

    $statement->execute([
        'category'         => $data['category_id'],
        'title'            => $data['title'],
        'slug'             => $slug,
        'excerpt'          => $data['excerpt'],
        'content'          => $data['content'],
        'cover'            => $cover,
        'tags'             => $data['tags'],
        'reading'          => $data['reading_time'],
        'status'           => $data['status'],
        'meta_title'       => $data['meta_title'],
        'meta_description' => $data['meta_description'],
        'published_at'     => $publishedAt,
        'id'               => (int) $post['id'],
    ]);

    if ($oldCover !== null && $oldCover !== $cover) {
        Storage::delete($oldCover);
    }

    Flash::success('مقاله به‌روزرسانی شد.');
    redirect(admin_url('posts/' . (int) $post['id'] . '/edit'));
}

function admin_posts_delete(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $post = post_find((int) $params['id']);

    $delete = Database::connection()->prepare('DELETE FROM posts WHERE id = :id');
    $delete->execute(['id' => (int) $post['id']]);

    if ($post['cover_image'] !== null) {
        Storage::delete((string) $post['cover_image']);
    }

    Flash::success('مقاله «' . (string) $post['title'] . '» حذف شد.');
    redirect(admin_url('posts'));
}