<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Flash;
use App\Core\ImageProcessor;
use App\Core\Slug;
use App\Core\Storage;

const PORTFOLIO_CATEGORIES = [
    'website'  => 'وب‌سایت',
    'app'      => 'اپلیکیشن',
    'game'     => 'بازی',
    'software' => 'نرم‌افزار',
];

const PORTFOLIO_STATUSES = [
    'completed'   => 'تکمیل‌شده',
    'in_progress' => 'در حال توسعه',
];

const PORTFOLIO_LINK_FIELDS = [
    'demo'       => 'سایت / دمو',
    'github'     => 'گیت‌هاب',
    'cafebazaar' => 'کافه‌بازار',
    'myket'      => 'مایکت',
];

/**
 * @return array<string, mixed>
 */
function portfolio_find(int $id): array
{
    $statement = Database::connection()->prepare('SELECT * FROM portfolio_items WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);
    $item = $statement->fetch();

    if (!is_array($item)) {
        http_response_code(404);
        view('404', ['path' => admin_url('portfolio/' . $id)]);
        exit;
    }

    return $item;
}

/**
 * @return list<array<string, mixed>>
 */
function portfolio_gallery(int $id): array
{
    $statement = Database::connection()->prepare(
        'SELECT id, image_path, alt_text, sort_order FROM portfolio_images WHERE portfolio_id = :id ORDER BY sort_order, id'
    );
    $statement->execute(['id' => $id]);

    return $statement->fetchAll();
}

/**
 * @return list<array{name: string, tmp_name: string, error: int, size: int}>
 */
function normalized_files(string $field): array
{
    if (!isset($_FILES[$field])) {
        return [];
    }

    $entry = $_FILES[$field];

    if (!is_array($entry['name'])) {
        return [[
            'name'     => (string) $entry['name'],
            'tmp_name' => (string) $entry['tmp_name'],
            'error'    => (int) $entry['error'],
            'size'     => (int) $entry['size'],
        ]];
    }

    $files = [];

    foreach (array_keys($entry['name']) as $index) {
        if ((int) $entry['error'][$index] === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $files[] = [
            'name'     => (string) $entry['name'][$index],
            'tmp_name' => (string) $entry['tmp_name'][$index],
            'error'    => (int) $entry['error'][$index],
            'size'     => (int) $entry['size'][$index],
        ];
    }

    return $files;
}

/**
 * @return list<string>
 */
function parse_tags(string $raw): array
{
    $tags = array_map('trim', preg_split('/[,،\n]+/u', $raw) ?: []);
    $tags = array_values(array_unique(array_filter($tags, static fn (string $tag): bool => $tag !== '')));

    return array_slice($tags, 0, 20);
}

/**
 * @return array<string, string>
 */
function parse_links(): array
{
    $links = [];

    foreach (PORTFOLIO_LINK_FIELDS as $key => $label) {
        $value = post_string('link_' . $key);

        if ($value !== '' && filter_var($value, FILTER_VALIDATE_URL) !== false) {
            $links[$key] = $value;
        }
    }

    $names = $_POST['link_name'] ?? [];
    $urls  = $_POST['link_url'] ?? [];

    if (is_array($names) && is_array($urls)) {
        foreach ($names as $index => $name) {
            $name = is_string($name) ? trim($name) : '';
            $url  = is_string($urls[$index] ?? '') ? trim((string) $urls[$index]) : '';

            if ($name !== '' && filter_var($url, FILTER_VALIDATE_URL) !== false) {
                $links[$name] = $url;
            }
        }
    }

    return $links;
}

/**
 * @param array<string, mixed>|null $existing
 * @return array{0: array<string, string>, 1: list<string>}
 */
function portfolio_payload(?array $existing = null): array
{
    $errors = [];

    $title = post_string('title');

    if ($title === '') {
        $errors[] = 'عنوان نمونه‌کار الزامی است.';
    } elseif (mb_strlen($title) > 190) {
        $errors[] = 'عنوان نباید بیشتر از ۱۹۰ کاراکتر باشد.';
    }

    $category = post_string('category', 'website');

    if (!array_key_exists($category, PORTFOLIO_CATEGORIES)) {
        $errors[] = 'دسته‌بندی انتخاب‌شده معتبر نیست.';
    }

    $status = post_string('status', 'completed');

    if (!array_key_exists($status, PORTFOLIO_STATUSES)) {
        $errors[] = 'وضعیت پروژه معتبر نیست.';
    }

    $summary = post_string('summary');

    if (mb_strlen($summary) > 500) {
        $errors[] = 'خلاصه کوتاه نباید بیشتر از ۵۰۰ کاراکتر باشد.';
    }

    $metaTitle = post_string('meta_title');
    $metaDescription = post_string('meta_description');

    if (mb_strlen($metaTitle) > 190) {
        $errors[] = 'عنوان سئو حداکثر ۱۹۰ کاراکتر است.';
    }

    if (mb_strlen($metaDescription) > 320) {
        $errors[] = 'توضیح سئو حداکثر ۳۲۰ کاراکتر است.';
    }

    $linkCount = count(parse_links());

    if ($linkCount > 10) {
        $errors[] = 'حداکثر ۱۰ لینک برای هر پروژه مجاز است.';
    }

    return [[
        'title'            => $title,
        'category'         => $category,
        'status'           => $status,
        'summary'          => $summary,
        'description'      => (string) ($_POST['description'] ?? ''),
        'tech_tags'        => json_encode(parse_tags(post_string('tech_tags')), JSON_UNESCAPED_UNICODE),
        'links'            => json_encode(parse_links(), JSON_UNESCAPED_UNICODE),
        'is_featured'      => post_bool('is_featured') ? 1 : 0,
        'sort_order'       => max(0, post_int('sort_order', 0)),
        'meta_title'       => $metaTitle,
        'meta_description' => $metaDescription,
        'slug'             => post_string('slug'),
    ], $errors];
}

function admin_portfolio_index(): void
{
    require_admin();

    $pdo      = Database::connection();
    $search   = trim((string) ($_GET['q'] ?? ''));
    $category = (string) ($_GET['category'] ?? '');
    $status   = (string) ($_GET['status'] ?? '');
    $sort     = (string) ($_GET['sort'] ?? 'order');
    $page     = max(1, (int) ($_GET['page'] ?? 1));
    $perPage  = 12;

    $where    = [];
    $params   = [];

    if ($search !== '') {
        $where[]        = '(title LIKE :search OR summary LIKE :search)';
        $params['search'] = '%' . $search . '%';
    }

    if (array_key_exists($category, PORTFOLIO_CATEGORIES)) {
        $where[]            = 'category = :category';
        $params['category'] = $category;
    }

    if (array_key_exists($status, PORTFOLIO_STATUSES)) {
        $where[]          = 'status = :status';
        $params['status'] = $status;
    }

    $orderBy = match ($sort) {
        'newest'  => 'created_at DESC, id DESC',
        'title'   => 'title ASC',
        'featured' => 'is_featured DESC, sort_order ASC',
        default   => 'sort_order ASC, id DESC',
    };

    $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

    $countStatement = $pdo->prepare('SELECT COUNT(*) FROM portfolio_items' . $whereSql);
    $countStatement->execute($params);
    $total = (int) $countStatement->fetchColumn();

    $pages  = max(1, (int) ceil($total / $perPage));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $statement = $pdo->prepare(
        'SELECT id, title, slug, category, status, is_featured, sort_order, cover_image, updated_at
           FROM portfolio_items' . $whereSql .
        ' ORDER BY ' . $orderBy . ' LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $statement->execute($params);

    render_admin('portfolio/index', 'نمونه‌کارها', 'portfolio', [
        'items'      => $statement->fetchAll(),
        'total'      => $total,
        'page'       => $page,
        'pages'      => $pages,
        'search'     => $search,
        'category'   => $category,
        'status'     => $status,
        'sort'       => $sort,
        'categories' => PORTFOLIO_CATEGORIES,
        'statuses'   => PORTFOLIO_STATUSES,
    ]);
}

function admin_portfolio_create(): void
{
    require_admin();

    render_admin('portfolio/form', 'نمونه‌کار جدید', 'portfolio', [
        'item'       => null,
        'gallery'    => [],
        'categories' => PORTFOLIO_CATEGORIES,
        'statuses'   => PORTFOLIO_STATUSES,
        'linkFields' => PORTFOLIO_LINK_FIELDS,
        'errors'     => [],
        'old'        => [],
    ]);
}

function admin_portfolio_store(): void
{
    require_admin();
    verify_csrf_or_abort();

    [$data, $errors] = portfolio_payload();

    if ($errors !== []) {
        render_admin('portfolio/form', 'نمونه‌کار جدید', 'portfolio', [
            'item'       => null,
            'gallery'    => [],
            'categories' => PORTFOLIO_CATEGORIES,
            'statuses'   => PORTFOLIO_STATUSES,
            'linkFields' => PORTFOLIO_LINK_FIELDS,
            'errors'     => $errors,
            'old'        => $_POST,
        ]);

        return;
    }

    $pdo  = Database::connection();
    $slug = Slug::make($data['slug'] !== '' ? $data['slug'] : $data['title'], 'portfolio');
    $slug = Slug::unique($pdo, 'portfolio_items', $slug);

    $cover = null;

    try {
        $coverFiles = normalized_files('cover');

        if ($coverFiles !== []) {
            $processed = (new ImageProcessor())->processUpload($coverFiles[0]);
            $cover     = $processed['path'];
        }
    } catch (Throwable $exception) {
        $errors[] = 'تصویر شاخص پذیرفته نشد: ' . $exception->getMessage();

        render_admin('portfolio/form', 'نمونه‌کار جدید', 'portfolio', [
            'item'       => null,
            'gallery'    => [],
            'categories' => PORTFOLIO_CATEGORIES,
            'statuses'   => PORTFOLIO_STATUSES,
            'linkFields' => PORTFOLIO_LINK_FIELDS,
            'errors'     => $errors,
            'old'        => $_POST,
        ]);

        return;
    }

    $statement = $pdo->prepare(
        'INSERT INTO portfolio_items
            (title, slug, category, summary, description, cover_image, tech_tags, links, status, is_featured, meta_title, meta_description, sort_order)
         VALUES
            (:title, :slug, :category, :summary, :description, :cover, :tags, :links, :status, :featured, :meta_title, :meta_description, :sort_order)'
    );

    $statement->execute([
        'title'            => $data['title'],
        'slug'             => $slug,
        'category'         => $data['category'],
        'summary'          => $data['summary'],
        'description'      => $data['description'],
        'cover'            => $cover,
        'tags'             => $data['tech_tags'],
        'links'            => $data['links'],
        'status'           => $data['status'],
        'featured'         => $data['is_featured'],
        'meta_title'       => $data['meta_title'],
        'meta_description' => $data['meta_description'],
        'sort_order'       => $data['sort_order'],
    ]);

    $id = (int) $pdo->lastInsertId();

    $galleryErrors = portfolio_attach_gallery($id);

    foreach ($galleryErrors as $galleryError) {
        Flash::error($galleryError);
    }

    Flash::success('نمونه‌کار «' . $data['title'] . '» ذخیره شد.');
    redirect(admin_url('portfolio'));
}

/**
 * @return list<string> errors for files that could not be stored
 */
function portfolio_attach_gallery(int $portfolioId): array
{
    $errors   = [];
    $files    = normalized_files('gallery');
    $pdo      = Database::connection();
    $position = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM portfolio_images WHERE portfolio_id = ' . $portfolioId)->fetchColumn();

    foreach ($files as $file) {
        try {
            $processed = (new ImageProcessor())->processUpload($file);
            $position++;

            $statement = $pdo->prepare(
                'INSERT INTO portfolio_images (portfolio_id, image_path, alt_text, sort_order)
                 VALUES (:portfolio, :path, :alt, :sort)'
            );
            $statement->execute([
                'portfolio' => $portfolioId,
                'path'      => $processed['path'],
                'alt'       => mb_substr(pathinfo($file['name'], PATHINFO_FILENAME), 0, 190),
                'sort'      => $position,
            ]);
        } catch (Throwable $exception) {
            $errors[] = 'یک تصویر گالری ذخیره نشد: ' . $exception->getMessage();
        }
    }

    return $errors;
}

function admin_portfolio_edit(array $params): void
{
    require_admin();

    $item = portfolio_find((int) $params['id']);

    render_admin('portfolio/form', 'ویرایش نمونه‌کار', 'portfolio', [
        'item'       => $item,
        'gallery'    => portfolio_gallery((int) $item['id']),
        'categories' => PORTFOLIO_CATEGORIES,
        'statuses'   => PORTFOLIO_STATUSES,
        'linkFields' => PORTFOLIO_LINK_FIELDS,
        'errors'     => [],
        'old'        => [],
    ]);
}

function admin_portfolio_update(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $item = portfolio_find((int) $params['id']);
    [$data, $errors] = portfolio_payload($item);

    if ($errors !== []) {
        render_admin('portfolio/form', 'ویرایش نمونه‌کار', 'portfolio', [
            'item'       => $item,
            'gallery'    => portfolio_gallery((int) $item['id']),
            'categories' => PORTFOLIO_CATEGORIES,
            'statuses'   => PORTFOLIO_STATUSES,
            'linkFields' => PORTFOLIO_LINK_FIELDS,
            'errors'     => $errors,
            'old'        => $_POST,
        ]);

        return;
    }

    $pdo      = Database::connection();
    $slugBase = $data['slug'] !== '' ? $data['slug'] : $data['title'];
    $slug     = Slug::unique($pdo, 'portfolio_items', Slug::make($slugBase, 'portfolio'), (int) $item['id']);

    $cover     = $item['cover_image'] !== null ? (string) $item['cover_image'] : null;
    $oldCover  = $cover;
    $coverErr  = null;

    try {
        $coverFiles = normalized_files('cover');

        if ($coverFiles !== []) {
            $processed = (new ImageProcessor())->processUpload($coverFiles[0]);
            $cover     = $processed['path'];
        } elseif (post_bool('remove_cover')) {
            $cover = null;
        }
    } catch (Throwable $exception) {
        $coverErr = 'تصویر شاخص پذیرفته نشد: ' . $exception->getMessage();
    }

    if ($coverErr !== null) {
        render_admin('portfolio/form', 'ویرایش نمونه‌کار', 'portfolio', [
            'item'       => $item,
            'gallery'    => portfolio_gallery((int) $item['id']),
            'categories' => PORTFOLIO_CATEGORIES,
            'statuses'   => PORTFOLIO_STATUSES,
            'linkFields' => PORTFOLIO_LINK_FIELDS,
            'errors'     => [$coverErr],
            'old'        => $_POST,
        ]);

        return;
    }

    $statement = $pdo->prepare(
        'UPDATE portfolio_items SET
            title = :title, slug = :slug, category = :category, summary = :summary,
            description = :description, cover_image = :cover, tech_tags = :tags, links = :links,
            status = :status, is_featured = :featured, meta_title = :meta_title,
            meta_description = :meta_description, sort_order = :sort_order
         WHERE id = :id'
    );

    $statement->execute([
        'title'            => $data['title'],
        'slug'             => $slug,
        'category'         => $data['category'],
        'summary'          => $data['summary'],
        'description'      => $data['description'],
        'cover'            => $cover,
        'tags'             => $data['tech_tags'],
        'links'            => $data['links'],
        'status'           => $data['status'],
        'featured'         => $data['is_featured'],
        'meta_title'       => $data['meta_title'],
        'meta_description' => $data['meta_description'],
        'sort_order'       => $data['sort_order'],
        'id'               => (int) $item['id'],
    ]);

    if ($oldCover !== null && $oldCover !== $cover) {
        Storage::delete($oldCover);
    }

    foreach (portfolio_attach_gallery((int) $item['id']) as $galleryError) {
        Flash::error($galleryError);
    }

    Flash::success('تغییرات نمونه‌کار ذخیره شد.');
    redirect(admin_url('portfolio/' . (int) $item['id'] . '/edit'));
}

function admin_portfolio_delete(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $item = portfolio_find((int) $params['id']);
    $pdo  = Database::connection();

    $images = portfolio_gallery((int) $item['id']);

    $delete = $pdo->prepare('DELETE FROM portfolio_items WHERE id = :id');
    $delete->execute(['id' => (int) $item['id']]);

    if ($item['cover_image'] !== null) {
        Storage::delete((string) $item['cover_image']);
    }

    foreach ($images as $image) {
        Storage::delete((string) $image['image_path']);
    }

    Flash::success('نمونه‌کار «' . (string) $item['title'] . '» و تصاویر آن حذف شد.');
    redirect(admin_url('portfolio'));
}

function admin_portfolio_gallery_delete(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $pdo = Database::connection();

    $statement = $pdo->prepare(
        'SELECT id, image_path FROM portfolio_images WHERE id = :id AND portfolio_id = :portfolio LIMIT 1'
    );
    $statement->execute(['id' => (int) $params['image'], 'portfolio' => (int) $params['id']]);
    $image = $statement->fetch();

    if (!is_array($image)) {
        http_response_code(404);
        view('404', ['path' => admin_url('portfolio')]);
        exit;
    }

    $delete = $pdo->prepare('DELETE FROM portfolio_images WHERE id = :id');
    $delete->execute(['id' => (int) $image['id']]);

    Storage::delete((string) $image['image_path']);

    Flash::success('تصویر گالری حذف شد.');
    redirect(admin_url('portfolio/' . (int) $params['id'] . '/edit'));
}

function admin_portfolio_gallery_alt(array $params): void
{
    require_admin();
    verify_csrf_or_abort();

    $alt = mb_substr(post_string('alt_text'), 0, 190);

    $statement = Database::connection()->prepare(
        'UPDATE portfolio_images SET alt_text = :alt WHERE id = :id AND portfolio_id = :portfolio'
    );
    $statement->execute([
        'alt'       => $alt,
        'id'        => (int) $params['image'],
        'portfolio' => (int) $params['id'],
    ]);

    Flash::success('متن جایگزین تصویر به‌روزرسانی شد.');
    redirect(admin_url('portfolio/' . (int) $params['id'] . '/edit') . '#gallery');
}