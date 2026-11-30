<?php
declare(strict_types=1);

/** @var array<string, mixed> $stats */
/** @var list<array<string, mixed>> $latestPosts */
/** @var list<array<string, mixed>> $latestPortfolio */
/** @var array<string, mixed> $resume */
/** @var string $theme */

$categoryLabels = [
    'website'  => 'ÙˆØ¨â€ŒØ³Ø§ÛŒØª',
    'app'      => 'Ø§Ù¾Ù„ÛŒÚ©ÛŒØ´Ù†',
    'game'     => 'Ø¨Ø§Ø²ÛŒ',
    'software' => 'Ù†Ø±Ù…â€ŒØ§ÙØ²Ø§Ø±',
];
?>
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Ú©Ù„ Ù†Ù…ÙˆÙ†Ù‡â€ŒÚ©Ø§Ø±Ù‡Ø§</div>
        <div class="stat-value"><?= e((string) $stats['portfolio_total']) ?></div>
        <div class="stat-split">
            <?php foreach ($stats['portfolio_by_category'] as $key => $count): ?>
                <span><?= e($categoryLabels[$key] ?? $key) ?> <b><?= e((string) $count) ?></b></span>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Ù…Ù‚Ø§Ù„Ø§Øª</div>
        <div class="stat-value"><?= e((string) ($stats['posts_published'] + $stats['posts_draft'])) ?></div>
        <div class="stat-split">
            <span>Ù…Ù†ØªØ´Ø±Ø´Ø¯Ù‡ <b><?= e((string) $stats['posts_published']) ?></b></span>
            <span>Ù¾ÛŒØ´â€ŒÙ†ÙˆÛŒØ³ <b><?= e((string) $stats['posts_draft']) ?></b></span>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Ù…Ø¬Ù…ÙˆØ¹ Ø¨Ø§Ø²Ø¯ÛŒØ¯ Ù…Ù‚Ø§Ù„Ø§Øª</div>
        <div class="stat-value"><?= e(number_format((int) $stats['views'])) ?></div>
        <div class="stat-note">Ø¨Ø± Ø§Ø³Ø§Ø³ ÙÛŒÙ„Ø¯ views</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Ø¯Ø³ØªÙ‡â€ŒØ¨Ù†Ø¯ÛŒâ€ŒÙ‡Ø§ / Ù…Ù‡Ø§Ø±Øªâ€ŒÙ‡Ø§</div>
        <div class="stat-value"><?= e((string) $stats['categories']) ?> / <?= e((string) $stats['skills']) ?></div>
        <div class="stat-note"><?= e((string) $stats['featured']) ?> Ù†Ù…ÙˆÙ†Ù‡â€ŒÚ©Ø§Ø± ÙˆÛŒÚ˜Ù‡</div>
    </div>
</div>

<div class="dash-grid">
    <div>
        <section class="card">
            <div class="card-head">
                <h2>Ø¢Ø®Ø±ÛŒÙ† Ù…Ù‚Ø§Ù„Ø§Øª</h2>
                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('posts')) ?>">Ù‡Ù…Ù‡ Ù…Ù‚Ø§Ù„Ø§Øª</a>
            </div>
            <?php if ($latestPosts === []): ?>
                <div class="empty">
                    <strong>Ù‡Ù†ÙˆØ² Ù…Ù‚Ø§Ù„Ù‡â€ŒØ§ÛŒ Ø«Ø¨Øª Ù†Ø´Ø¯Ù‡ Ø§Ø³Øª</strong>
                    Ø§ÙˆÙ„ÛŒÙ† Ù…Ù‚Ø§Ù„Ù‡ Ø±Ø§ Ø¨Ø³Ø§Ø²ÛŒØ¯ ØªØ§ Ø¯Ø± ÙˆØ¨Ù„Ø§Ú¯ Ù†Ù…Ø§ÛŒØ´ Ø¯Ø§Ø¯Ù‡ Ø´ÙˆØ¯.
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                        <tr>
                            <th>Ø¹Ù†ÙˆØ§Ù†</th>
                            <th>Ø¯Ø³ØªÙ‡</th>
                            <th>ÙˆØ¶Ø¹ÛŒØª</th>
                            <th>Ø¨Ø§Ø²Ø¯ÛŒØ¯</th>
                            <th>Ø¢Ø®Ø±ÛŒÙ† ØªØºÛŒÛŒØ±</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($latestPosts as $post): ?>
                            <tr>
                                <td>
                                    <div class="cell-title">
                                        <span><?= e((string) $post['title']) ?></span>
                                    </div>
                                </td>
                                <td class="muted"><?= e((string) ($post['category'] ?? 'â€”')) ?></td>
                                <td><span class="badge badge-<?= e((string) $post['status']) ?>"><?= $post['status'] === 'published' ? 'Ù…Ù†ØªØ´Ø±Ø´Ø¯Ù‡' : 'Ù¾ÛŒØ´â€ŒÙ†ÙˆÛŒØ³' ?></span></td>
                                <td class="mono"><?= e((string) $post['views']) ?></td>
                                <td class="muted small nowrap"><?= e(fa_date((string) $post['updated_at'])) ?></td>
                                <td class="nowrap">
                                    <div class="actions">
                                        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('posts/' . (int) $post['id'] . '/edit')) ?>">ÙˆÛŒØ±Ø§ÛŒØ´</a>
                                        <?php if ($post['status'] === 'published'): ?>
                                            <a class="btn btn-ghost btn-sm" href="/blog/<?= e((string) $post['slug']) ?>" target="_blank" rel="noopener">Ù…Ø´Ø§Ù‡Ø¯Ù‡</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Ø¢Ø®Ø±ÛŒÙ† Ù†Ù…ÙˆÙ†Ù‡â€ŒÚ©Ø§Ø±Ù‡Ø§</h2>
                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('portfolio')) ?>">Ù‡Ù…Ù‡ Ù†Ù…ÙˆÙ†Ù‡â€ŒÚ©Ø§Ø±Ù‡Ø§</a>
            </div>
            <?php if ($latestPortfolio === []): ?>
                <div class="empty">
                    <strong>Ù‡Ù†ÙˆØ² Ù†Ù…ÙˆÙ†Ù‡â€ŒÚ©Ø§Ø±ÛŒ Ø«Ø¨Øª Ù†Ø´Ø¯Ù‡ Ø§Ø³Øª</strong>
                    Ù¾Ø±ÙˆÚ˜Ù‡â€ŒÙ‡Ø§ÛŒ Ø®ÙˆØ¯ Ø±Ø§ Ø§Ø¶Ø§ÙÙ‡ Ú©Ù†ÛŒØ¯ ØªØ§ Ø¯Ø± ØµÙØ­Ù‡ Ù†Ù…ÙˆÙ†Ù‡â€ŒÚ©Ø§Ø±Ù‡Ø§ Ø¯ÛŒØ¯Ù‡ Ø´ÙˆÙ†Ø¯.
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                        <tr>
                            <th>Ù¾Ø±ÙˆÚ˜Ù‡</th>
                            <th>Ø¯Ø³ØªÙ‡</th>
                            <th>ÙˆØ¶Ø¹ÛŒØª</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($latestPortfolio as $item): ?>
                            <tr>
                                <td>
                                    <div class="cell-title">
                                        <?php if (!empty($item['cover_image'])): ?>
                                            <img class="thumb" src="<?= e('/' . (string) $item['cover_image']) ?>" alt="">
                                        <?php endif; ?>
                                        <div>
                                            <div><?= e((string) $item['title']) ?></div>
                                            <?php if ((int) $item['is_featured'] === 1): ?>
                                                <span class="badge badge-featured">ÙˆÛŒÚ˜Ù‡</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?= e((string) $item['category']) ?>"><?= e($categoryLabels[(string) $item['category']] ?? '') ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-<?= e((string) $item['status']) ?>"><?= $item['status'] === 'completed' ? 'ØªÚ©Ù…ÛŒÙ„â€ŒØ´Ø¯Ù‡' : 'Ø¯Ø± Ø­Ø§Ù„ ØªÙˆØ³Ø¹Ù‡' ?></span>
                                </td>
                                <td class="nowrap">
                                    <div class="actions">
                                        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('portfolio/' . (int) $item['id'] . '/edit')) ?>">ÙˆÛŒØ±Ø§ÛŒØ´</a>
                                        <a class="btn btn-ghost btn-sm" href="/portfolio/<?= e((string) $item['slug']) ?>" target="_blank" rel="noopener">Ù…Ø´Ø§Ù‡Ø¯Ù‡</a>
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

    <div>
        <section class="card">
            <div class="card-head"><h2>ÙˆØ¶Ø¹ÛŒØª Ø±Ø²ÙˆÙ…Ù‡</h2></div>
            <div class="card-body">
                <?php if ($resume['exists']): ?>
                    <p class="small mt-0">
                        ÙØ§ÛŒÙ„ PDF Ø¢Ù¾Ù„ÙˆØ¯ Ø´Ø¯Ù‡ Ø§Ø³Øª.
                        <br>
                        <span class="muted">Ø¢Ø®Ø±ÛŒÙ† Ø¬Ø§ÛŒÚ¯Ø²ÛŒÙ†ÛŒ: <?= e(fa_date((string) $resume['updated'])) ?></span>
                    </p>
                    <div class="actions">
                        <a class="btn btn-primary btn-sm" href="<?= e((string) $resume['url']) ?>" target="_blank" rel="noopener">Ø¯Ø§Ù†Ù„ÙˆØ¯ / ØªØ³Øª</a>
                        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('settings')) ?>#resume">Ù…Ø¯ÛŒØ±ÛŒØª</a>
                    </div>
                <?php else: ?>
                    <p class="small mt-0">Ù‡Ù†ÙˆØ² Ø±Ø²ÙˆÙ…Ù‡â€ŒØ§ÛŒ Ø¢Ù¾Ù„ÙˆØ¯ Ù†Ø´Ø¯Ù‡ Ø§Ø³Øª. Ø§Ø² ØµÙØ­Ù‡ ØªÙ†Ø¸ÛŒÙ…Ø§Øª ÙØ§ÛŒÙ„ PDF Ø±Ø§ Ø¨Ø§Ø±Ú¯Ø°Ø§Ø±ÛŒ Ú©Ù†ÛŒØ¯.</p>
                    <a class="btn btn-primary btn-sm" href="<?= e(admin_url('settings')) ?>#resume">Ø¢Ù¾Ù„ÙˆØ¯ Ø±Ø²ÙˆÙ…Ù‡</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>ØªÙ… ÙØ¹Ø§Ù„ Ø³Ø§ÛŒØª</h2></div>
            <div class="card-body">
                <p class="mono muted-mono"><?= e($theme) ?></p>
                <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('settings')) ?>#profile">ØªØºÛŒÛŒØ± ØªÙ…</a>
            </div>
        </section>

        <section class="card">
            <div class="card-head"><h2>Ø¯Ø³ØªØ±Ø³ÛŒ Ø³Ø±ÛŒØ¹</h2></div>
            <div class="card-body">
                <div class="actions">
                    <a class="btn btn-primary btn-sm" href="<?= e(admin_url('portfolio/create')) ?>">Ù†Ù…ÙˆÙ†Ù‡â€ŒÚ©Ø§Ø± Ø¬Ø¯ÛŒØ¯</a>
                    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('posts/create')) ?>">Ù…Ù‚Ø§Ù„Ù‡ Ø¬Ø¯ÛŒØ¯</a>
                    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('skills')) ?>">Ù…Ù‡Ø§Ø±Øª Ø¬Ø¯ÛŒØ¯</a>
                </div>
            </div>
        </section>
    </div>
</div>