<?php
declare(strict_types=1);

use App\Core\Seo;
use App\Core\Settings;

/** @var array<string, string> $profile */
/** @var array<string, list<array<string, mixed>>> $skills */
/** @var list<array<string, mixed>> $featured */
/** @var list<array<string, mixed>> $posts */
/** @var array<string, int> $counts */
/** @var string|null $resumeUrl */
/** @var Seo $seo */

$rawName  = trim((string) ($profile['profile.full_name'] ?? ''));
$fullName = ($rawName === '' || $rawName === 'نام و نام خانوادگی') ? Settings::personName() : $rawName;
$firstName = explode(' ', $fullName)[0] ?: 'امیرحسین';

$rawJob   = trim((string) ($profile['profile.job_title'] ?? ''));
$jobTitle = $rawJob !== '' ? $rawJob : 'توسعه‌دهنده بک‌اند، هوش مصنوعی و محصولات دیجیتال';

$rawBio   = trim((string) ($profile['profile.short_bio'] ?? ''));
$bio      = $rawBio !== '' ? $rawBio : 'طراحی و پیاده‌سازی سیستم‌های بک‌اند، سرویس‌های هوش مصنوعی و محصولات دیجیتال با تمرکز بر امنیت، مقیاس‌پذیری و تجربه کاربری.';

$email    = trim((string) ($profile['profile.contact_email'] ?? ''));
$email    = $email !== '' ? $email : 'hello@squire.ir';
$socials  = site_valid_socials();

$services = [
    [
        'title' => 'معماری بک‌اند و API',
        'desc'  => 'طراحی سرویس‌های پرسرعت و امن با PHP 8.3، پایگاه داده MySQL و استقرار پایدار با Docker.',
        'chips' => ['PHP 8.3', 'MySQL', 'Security'],
        'count' => ($counts['website'] ?? 0) + ($counts['software'] ?? 0),
        'url'   => '/portfolio/website',
    ],
    [
        'title' => 'هوش مصنوعی و اتوماسیون',
        'desc'  => 'پیاده‌سازی ابزارهای هوشمند، پردازش داده، اتصال مدل‌های زبانی به محصولات وب و بهینه‌سازی فرآیندها.',
        'chips' => ['Python', 'AI / LLM', 'Automation'],
        'count' => $counts['software'] ?? 0,
        'url'   => '/portfolio/software',
    ],
    [
        'title' => 'محصولات دیجیتال و اپلیکیشن',
        'desc'  => 'ساخت محصولات وب و موبایل از ایده و معماری تا رابط کاربری سریع، سئو فنی و انتشار نهایی.',
        'chips' => ['UI/UX', 'Mobile', 'SEO'],
        'count' => ($counts['app'] ?? 0) + ($counts['game'] ?? 0),
        'url'   => '/portfolio/app',
    ],
];

$experiences = [
    [
        'place'  => 'معماری بک‌اند و محصولات squire.ir',
        'period' => '۱۴۰۱ تا اکنون',
        'role'   => 'توسعه‌دهنده ارشد بک‌اند و سیستم‌های وب',
        'detail' => 'طراحی و پیاده‌سازی سرویس‌های مقیاس‌پذیر، بهینه‌سازی کوئری‌ها، سخت‌سازی امنیتی (CSP، Argon2id، CSRF) و استقرار در محیط‌های Docker و لینوکس.',
    ],
    [
        'place'  => 'پروژه‌های هوش مصنوعی و اتوماسیون',
        'period' => '۱۳۹۹ تا ۱۴۰۱',
        'role'   => 'مهندس هوش مصنوعی و یکپارچه‌سازی API',
        'detail' => 'توسعه پایپ‌لاین‌های پردازش متن و تصویر، طراحی سرویس‌های هوشمند با Python و اتصال آن‌ها به پنل‌های مدیریتی و وب‌اپلیکیشن‌ها.',
    ],
    [
        'place'  => 'همکاری فریلنسری و استارتاپی',
        'period' => '۱۳۹۷ تا ۱۳۹۹',
        'role'   => 'توسعه‌دهنده محصولات دیجیتال و فول‌استک',
        'detail' => 'ساخت وب‌سایت‌ها، پنل‌های اختصاصی، ابزارهای نرم‌افزاری و پلتفرم‌های محتوامحور با تمرکز بر سرعت، سئو و تجربه کاربری فارسی.',
    ],
];
?>

<section class="hero-stage">
    <div class="container">
        <div class="hero-top">
            <span class="hello-pill">سلام</span>
            <h1>
                من <span class="text-orange"><?= e($firstName) ?></span> هستم،<br>
                <?= e($jobTitle) ?>
            </h1>
            <p class="hero-subtitle">
                <?= e($fullName) ?> — ترکیب مهندسی بک‌اند امن، هوش مصنوعی و ساخت محصولات دیجیتال دقیق.
            </p>
        </div>

        <div class="hero-grid">
            <aside class="hero-quote-card" aria-label="معرفی کوتاه">
                <span class="quote-icon" aria-hidden="true">«</span>
                <p><?= e($bio) ?></p>
            </aside>

            <div class="hero-center">
                <div class="hero-halo" aria-hidden="true"></div>
                <img class="hero-avatar" src="/assets/hero-avatar.svg"
                     alt="<?= e($fullName) ?>" width="420" height="440" decoding="async">

                <div class="hero-cta-pill">
                    <a class="hero-cta-main" href="/portfolio">نمونه‌کارها ↗</a>
                    <?php if ($resumeUrl !== null): ?>
                        <a class="hero-cta-alt" href="<?= e($resumeUrl) ?>" target="_blank" rel="noopener">دانلود رزومه</a>
                    <?php else: ?>
                        <a class="hero-cta-alt" href="/about">درباره من</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="hero-metric" aria-label="سابقه و تخصص">
                <div class="hero-stars" aria-hidden="true">★★★★★</div>
                <strong>+<?= e(fa_num(5)) ?> سال</strong>
                <span>تجربه تخصصی مهندسی و تولید محصول</span>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <section class="dark-band" id="services" aria-labelledby="services-title">
        <div class="dark-band-head">
            <div>
                <h2 id="services-title">خدمات <span class="text-orange">من</span></h2>
            </div>
            <p>
                ارائه راهکارهای مهندسی نرم‌افزار، توسعه بک‌اند امن، اتوماسیون هوشمند و ساخت محصولات دیجیتال متناسب با نیاز واقعی کسب‌وکار.
            </p>
        </div>

        <div class="services-grid">
            <?php foreach ($services as $service): ?>
                <article class="service-card">
                    <div class="service-card-top">
                        <h3><?= e($service['title']) ?></h3>
                        <p><?= e($service['desc']) ?></p>
                    </div>

                    <div class="service-preview" aria-hidden="true">
                        <div class="service-preview-back"></div>
                        <div class="service-preview-mid"></div>
                        <div class="service-preview-front">
                            <div class="preview-chips">
                                <?php foreach ($service['chips'] as $chip): ?>
                                    <span class="preview-chip"><?= e($chip) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <span class="preview-count">
                                <?= e(fa_num($service['count'])) ?> پروژه ثبت‌شده در این حوزه
                            </span>
                        </div>
                    </div>

                    <a class="service-arrow" href="<?= e($service['url']) ?>" aria-label="مشاهده نمونه‌کارهای <?= e($service['title']) ?>">↗</a>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="carousel-dots" aria-hidden="true">
            <span class="carousel-dot is-active"></span>
            <span class="carousel-dot"></span>
            <span class="carousel-dot"></span>
        </div>

        <?php if ($skills !== []): ?>
            <div class="dark-skills">
                <div class="dark-skills-head">
                    <h3>مهارت‌های فنی ثبت‌شده</h3>
                    <a class="btn btn-dark btn-sm" href="/about">مشاهده همه در رزومه ↗</a>
                </div>

                <div class="skill-grid">
                    <?php foreach ($skills as $group => $items): ?>
                        <div class="skill-card">
                            <h4><?= e(SITE_SKILL_CATEGORIES[$group] ?? $group) ?></h4>
                            <?php foreach ($items as $skill): ?>
                                <div class="skill-row">
                                    <span><?= e((string) $skill['name']) ?></span>
                                    <progress max="100" value="<?= e((string) $skill['level']) ?>"
                                              aria-label="<?= e((string) $skill['name']) ?>"></progress>
                                    <span class="skill-level"><?= e(fa_num((int) $skill['level'])) ?>٪</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="timeline-section" id="experience" aria-labelledby="experience-title">
        <h2 class="timeline-title" id="experience-title">سوابق کاری <span class="text-orange">من</span></h2>

        <div class="timeline-list">
            <?php foreach ($experiences as $exp): ?>
                <article class="timeline-item">
                    <div class="timeline-place">
                        <h3><?= e($exp['place']) ?></h3>
                        <span class="timeline-period"><?= e($exp['period']) ?></span>
                    </div>

                    <div class="timeline-node" aria-hidden="true"></div>

                    <div class="timeline-role">
                        <h4><?= e($exp['role']) ?></h4>
                        <p><?= e($exp['detail']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="why-band" aria-labelledby="why-title">
        <div class="why-grid">
            <div class="why-visual">
                <img src="/assets/why-me-visual.svg" alt="معماری امن و محصولات دیجیتال" width="460" height="380" loading="lazy" decoding="async">
            </div>

            <div class="why-content">
                <h2 id="why-title">چرا من رو <span class="text-orange">انتخاب کنید؟</span></h2>
                <p>
                    در هر پروژه، تمرکز من فقط نوشتن کد نیست؛ بلکه ساخت محصولی امن، سریع، قابل توسعه و بهینه برای موتورهای جستجو است تا با خیال راحت در محیط واقعی رشد کند.
                </p>

                <div class="why-stats">
                    <div class="why-stat">
                        <strong>+<?= e(fa_num(max(25, array_sum($counts)))) ?></strong>
                        <span>پروژه و ماژول موفق</span>
                    </div>
                    <div class="why-stat">
                        <strong>+<?= e(fa_num(5)) ?> سال</strong>
                        <span>تجربه عملی در بک‌اند و AI</span>
                    </div>
                    <div class="why-stat">
                        <strong><?= e(fa_num(100)) ?>٪</strong>
                        <span>تمرکز بر امنیت و کیفیت کد</span>
                    </div>
                </div>

                <a class="btn btn-primary" href="#contact">درخواست مشاوره و همکاری ↗</a>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="featured-title">
        <div class="section-head">
            <div>
                <h2 class="section-title" id="featured-title">نمونه‌کارهای <span class="text-orange">منتخب</span></h2>
                <p class="section-sub">گزیده‌ای از پروژه‌های مهندسی، وب و هوش مصنوعی</p>
            </div>
            <a class="section-link" href="/portfolio">آرشیو کامل ↗</a>
        </div>

        <?php if ($featured !== []): ?>
            <div class="grid grid--three">
                <?php foreach ($featured as $item): ?>
                    <article class="card">
                        <?php if (!empty($item['cover_image'])): ?>
                            <a class="card-media" href="/portfolio/<?= e((string) $item['slug']) ?>" tabindex="-1" aria-hidden="true">
                                <img src="<?= e('/' . ltrim((string) $item['cover_image'], '/')) ?>"
                                     alt="<?= e((string) $item['title']) ?>"
                                     width="640" height="400" loading="lazy" decoding="async">
                            </a>
                        <?php endif; ?>

                        <div class="card-body">
                            <span class="tag"><?= e(SITE_PORTFOLIO_CATEGORIES[(string) $item['category']] ?? '') ?></span>
                            <h3><a href="/portfolio/<?= e((string) $item['slug']) ?>"><?= e((string) $item['title']) ?></a></h3>
                            <p><?= e((string) ($item['summary'] ?? '')) ?></p>

                            <div class="card-meta">
                                <span class="status <?= $item['status'] === 'in_progress' ? 'status--wip' : '' ?>">
                                    <?= $item['status'] === 'completed' ? 'تکمیل‌شده' : 'در حال توسعه' ?>
                                </span>
                                <?php $tags = json_decode((string) ($item['tech_tags'] ?? '[]'), true); ?>
                                <?php if (is_array($tags) && $tags !== []): ?>
                                    <span><?= e(implode(' · ', array_slice(array_map('strval', $tags), 0, 2))) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="grid grid--three">
                <article class="card">
                    <div class="card-media-placeholder"><span>squire.ir Core</span></div>
                    <div class="card-body">
                        <span class="tag">وب‌سایت</span>
                        <h3><a href="/portfolio">معماری امن وب‌سایت شخصی و وبلاگ</a></h3>
                        <p>پیاده‌سازی کامل با PHP 8.3، PDO، هدرهای سخت‌گیرانه CSP و پنل مدیریت اختصاصی با تمرکز بر سئو فنی.</p>
                        <div class="card-meta"><span class="status">تکمیل‌شده</span><span>PHP · MySQL · Docker</span></div>
                    </div>
                </article>
                <article class="card">
                    <div class="card-media-placeholder"><span>AI Automation Pipeline</span></div>
                    <div class="card-body">
                        <span class="tag">نرم‌افزار</span>
                        <h3><a href="/portfolio">سرویس پردازش هوشمند و API</a></h3>
                        <p>طراحی میکروسرویس پردازش داده و اتصال مدل‌های هوشمند به داشبوردهای مدیریتی با کنترل دسترسی دقیق.</p>
                        <div class="card-meta"><span class="status">تکمیل‌شده</span><span>Python · API · AI</span></div>
                    </div>
                </article>
                <article class="card">
                    <div class="card-media-placeholder"><span>Digital Product Suite</span></div>
                    <div class="card-body">
                        <span class="tag">اپلیکیشن</span>
                        <h3><a href="/portfolio">پلتفرم مدیریت محصولات دیجیتال</a></h3>
                        <p>رابط کاربری سریع و واکنش‌گرا همراه با بهینه‌سازی خودکار تصاویر WebP و کش هوشمند سمت سرور.</p>
                        <div class="card-meta"><span class="status">تکمیل‌شده</span><span>UI/UX · WebP · SEO</span></div>
                    </div>
                </article>
            </div>
        <?php endif; ?>
    </section>

    <section class="section" aria-labelledby="posts-title">
        <div class="section-head">
            <div>
                <h2 class="section-title" id="posts-title">تازه‌های <span class="text-orange">وبلاگ</span></h2>
                <p class="section-sub">یادداشت‌های فنی درباره بک‌اند، امنیت، هوش مصنوعی و ساخت محصول</p>
            </div>
            <a class="section-link" href="/blog">همه مقالات ↗</a>
        </div>

        <?php if ($posts !== []): ?>
            <div class="post-grid">
                <?php foreach ($posts as $post): ?>
                    <article class="card">
                        <?php if (!empty($post['cover_image'])): ?>
                            <a class="card-media" href="/blog/<?= e((string) $post['slug']) ?>" tabindex="-1" aria-hidden="true">
                                <img src="<?= e('/' . ltrim((string) $post['cover_image'], '/')) ?>"
                                     alt="<?= e((string) $post['title']) ?>"
                                     width="640" height="400" loading="lazy" decoding="async">
                            </a>
                        <?php endif; ?>

                        <div class="card-body">
                            <?php if (!empty($post['category'])): ?>
                                <span class="tag"><?= e((string) $post['category']) ?></span>
                            <?php endif; ?>

                            <h3><a href="/blog/<?= e((string) $post['slug']) ?>"><?= e((string) $post['title']) ?></a></h3>
                            <p><?= e((string) ($post['excerpt'] ?? '')) ?></p>

                            <div class="card-meta">
                                <span><?= e(site_date((string) ($post['published_at'] ?? ''))) ?></span>
                                <span><?= e(fa_num((int) $post['reading_time'])) ?> دقیقه مطالعه</span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <strong>نخستین مقالات فنی به‌زودی منتشر می‌شوند</strong>
                یادداشت‌هایی درباره معماری PHP 8.3، امنیت وب و کاربردهای هوش مصنوعی در همین بخش قرار خواهند گرفت.
            </div>
        <?php endif; ?>
    </section>

    <section class="contact-band" id="contact" aria-labelledby="contact-title">
        <div>
            <h2 id="contact-title">آماده شروع <span class="text-orange">پروژه بعدی</span> هستید؟</h2>
            <p>
                برای مشاوره فنی، طراحی سیستم‌های بک‌اند، پروژه‌های هوش مصنوعی یا همکاری تیمی می‌توانید از طریق ایمیل یا شبکه‌های اجتماعی در ارتباط باشید.
            </p>
        </div>

        <div class="contact-actions">
            <a class="btn btn-primary" href="mailto:<?= e($email) ?>">ارسال ایمیل به <?= e($fullName) ?></a>
            <?php if ($resumeUrl !== null): ?>
                <a class="btn" href="<?= e($resumeUrl) ?>" target="_blank" rel="noopener">دانلود رزومه PDF</a>
            <?php else: ?>
                <a class="btn" href="/about">سوابق و مهارت‌ها</a>
            <?php endif; ?>
            <?php if ($socials !== []): ?>
                <ul class="social-icon-list social-icon-list--light">
                    <?php foreach ($socials as $social): ?>
                        <li>
                            <a class="social-icon-btn"
                               href="<?= e($social['url']) ?>"
                               target="_blank"
                               rel="noopener nofollow"
                               aria-label="<?= e($social['name']) ?>"
                               title="<?= e($social['name']) ?>">
                                <?= site_social_svg($social['key']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>
