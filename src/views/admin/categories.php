<?php
declare(strict_types=1);

use App\Core\Security;

/** @var list<array<string, mixed>> $categories */
/** @var array<string, mixed>|null $editing */

$isEditing = $editing !== null;
$action    = $isEditing ? admin_url('categories/' . (int) $editing['id']) : admin_url('categories');
?>
<div class="split-grid">
    <form method="post" action="<?= e($action) ?>" class="card">
        <?= Security::csrfField() ?>

        <div class="card-head">
            <h2><?= $isEditing ? 'ÙˆÛŒØ±Ø§ÛŒØ´ Ø¯Ø³ØªÙ‡â€ŒØ¨Ù†Ø¯ÛŒ' : 'Ø¯Ø³ØªÙ‡â€ŒØ¨Ù†Ø¯ÛŒ Ø¬Ø¯ÛŒØ¯' ?></h2>
            <?php if ($isEditing): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('categories')) ?>">Ø§Ù†ØµØ±Ø§Ù</a>
            <?php endif; ?>
        </div>

        <div class="card-body">
            <label class="field mb-16">
                <span class="field-label">Ù†Ø§Ù… Ø¯Ø³ØªÙ‡ *</span>
                <input type="text" name="name" required maxlength="100"
                       value="<?= e((string) ($editing['name'] ?? '')) ?>"
                       data-slug-source data-slug-target="#category-slug"
                       placeholder="Ù…Ø«Ù„Ø§Ù‹: Ø§Ù…Ù†ÛŒØª ÙˆØ¨">
            </label>

            <label class="field mb-16">
                <span class="field-label">Ø§Ø³Ù„Ø§Ú¯</span>
                <input type="text" id="category-slug" name="slug" dir="ltr" maxlength="190"
                       value="<?= e((string) ($editing['slug'] ?? '')) ?>" placeholder="web-security">
            </label>

            <label class="field mb-16">
                <span class="field-label">ØªÙˆØ¶ÛŒØ­Ø§Øª Ø³Ø¦Ùˆ</span>
                <textarea name="description" rows="4" maxlength="320"
                          placeholder="ØªÙˆØ¶ÛŒØ­ Ú©ÙˆØªØ§Ù‡ Ø¨Ø±Ø§ÛŒ Ù…ØªØ§ÛŒ Ø¯Ø³ØªÙ‡â€ŒØ¨Ù†Ø¯ÛŒ"><?= e((string) ($editing['description'] ?? '')) ?></textarea>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $isEditing ? 'Ø°Ø®ÛŒØ±Ù‡ ØªØºÛŒÛŒØ±Ø§Øª' : 'Ø§ÛŒØ¬Ø§Ø¯ Ø¯Ø³ØªÙ‡â€ŒØ¨Ù†Ø¯ÛŒ' ?></button>
            </div>
        </div>
    </form>

    <section class="card">
        <div class="card-head">
            <h2>Ø¯Ø³ØªÙ‡â€ŒØ¨Ù†Ø¯ÛŒâ€ŒÙ‡Ø§ÛŒ Ù…ÙˆØ¬ÙˆØ¯ <span class="muted small">(<?= e((string) count($categories)) ?>)</span></h2>
        </div>

        <?php if ($categories === []): ?>
            <div class="empty">
                <strong>Ø¯Ø³ØªÙ‡â€ŒØ¨Ù†Ø¯ÛŒâ€ŒØ§ÛŒ ÙˆØ¬ÙˆØ¯ Ù†Ø¯Ø§Ø±Ø¯</strong>
                Ø§ÙˆÙ„ÛŒÙ† Ø¯Ø³ØªÙ‡ Ø±Ø§ Ø§Ø² ÙØ±Ù… Ú©Ù†Ø§Ø±ÛŒ Ø¨Ø³Ø§Ø²ÛŒØ¯.
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th>Ù†Ø§Ù…</th>
                        <th>Ø§Ø³Ù„Ø§Ú¯</th>
                        <th>Ù…Ù‚Ø§Ù„Ø§Øª</th>
                        <th>Ø¹Ù…Ù„ÛŒØ§Øª</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td>
                                <div><?= e((string) $category['name']) ?></div>
                                <?php if (!empty($category['description'])): ?>
                                    <div class="muted small"><?= e((string) $category['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="mono small">/<?= e((string) $category['slug']) ?></td>
                            <td class="mono"><?= e((string) $category['posts']) ?></td>
                            <td class="nowrap">
                                <div class="actions">
                                    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('categories?edit=' . (int) $category['id'])) ?>">ÙˆÛŒØ±Ø§ÛŒØ´</a>
                                    <form method="post"
                                          action="<?= e(admin_url('categories/' . (int) $category['id'] . '/delete')) ?>"
                                          data-confirm="Ø¯Ø³ØªÙ‡ Â«<?= e((string) $category['name']) ?>Â» Ø­Ø°Ù Ø´ÙˆØ¯ØŸ Ù…Ù‚Ø§Ù„Ø§Øª Ø¢Ù† Ø¨Ø¯ÙˆÙ† Ø¯Ø³ØªÙ‡â€ŒØ¨Ù†Ø¯ÛŒ Ø®ÙˆØ§Ù‡Ù†Ø¯ Ø´Ø¯.">
                                        <?= Security::csrfField() ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Ø­Ø°Ù</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>