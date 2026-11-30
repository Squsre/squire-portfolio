<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Persian-first technical SEO builder.
 *
 * Produces the <head> block for a page: title, description, robots, canonical,
 * Open Graph, Twitter Card and one JSON-LD @graph. All URLs come from Url, so a
 * single APP_URL change in .env moves every tag, the sitemap and robots.txt.
 */
final class Seo
{
    public const LOCALE = 'fa_IR';

    public const LANGUAGE = 'fa-IR';

    private string $title = '';

    private string $description = '';

    private string $canonicalPath = '/';

    private ?string $image = null;

    private string $type = 'website';

    private bool $noindex = false;

    /** @var list<array<string, mixed>> */
    private array $schemas = [];

    public static function make(): self
    {
        $seo = new self();
        $seo->description = Settings::get('seo.default_description');

        return $seo;
    }

    public function title(string $title, bool $appendSiteName = true): self
    {
        $title = self::plain($title);
        $site  = self::plain(Settings::siteName());

        if ($appendSiteName && $site !== '' && $title !== $site) {
            $title .= ' | ' . $site;
        }

        $this->title = $title;

        return $this;
    }

    public function description(string $description): self
    {
        $description = self::plain($description);

        if ($description !== '') {
            $this->description = $description;
        }

        return $this;
    }

    public function canonical(string $path): self
    {
        $this->canonicalPath = $path;

        return $this;
    }

    public function image(?string $relativePath): self
    {
        $this->image = Url::media($relativePath);

        return $this;
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function noindex(bool $noindex = true): self
    {
        $this->noindex = $noindex;

        return $this;
    }

    /**
     * @param array<string, mixed> $schema
     */
    public function schema(array $schema): self
    {
        $this->schemas[] = $schema;

        return $this;
    }

    public function titleText(): string
    {
        return $this->title;
    }

    public function canonicalUrl(): string
    {
        return Url::canonical($this->canonicalPath);
    }

    public function isIndexable(): bool
    {
        return !$this->noindex && !Settings::indexingDisabled();
    }

    public function robotsContent(): string
    {
        return $this->isIndexable() ? 'index, follow, max-image-preview:large' : 'noindex, nofollow';
    }

    /**
     * Full <head> fragment.
     */
    public function render(): string
    {
        $title       = $this->title !== '' ? $this->title : Settings::siteName();
        $description = $this->truncate($this->description, 158);
        $canonical   = $this->canonicalUrl();
        $image       = $this->image;

        $tags = [];
        $tags[] = '<title>' . self::e($title) . '</title>';

        if ($description !== '') {
            $tags[] = '<meta name="description" content="' . self::e($description) . '">';
        }

        $tags[] = '<meta name="robots" content="' . self::e($this->robotsContent()) . '">';

        if (!$this->isIndexable()) {
            $tags[] = '<meta name="googlebot" content="noindex, nofollow">';
        }

        $tags[] = '<link rel="canonical" href="' . self::e($canonical) . '">';
        $tags[] = '<link rel="alternate" hreflang="fa-IR" href="' . self::e($canonical) . '">';
        $tags[] = '<link rel="alternate" hreflang="x-default" href="' . self::e($canonical) . '">';

        // Open Graph
        $tags[] = '<meta property="og:type" content="' . self::e($this->type) . '">';
        $tags[] = '<meta property="og:locale" content="' . self::LOCALE . '">';
        $tags[] = '<meta property="og:site_name" content="' . self::e(Settings::siteName()) . '">';
        $tags[] = '<meta property="og:title" content="' . self::e($title) . '">';

        if ($description !== '') {
            $tags[] = '<meta property="og:description" content="' . self::e($description) . '">';
        }

        $tags[] = '<meta property="og:url" content="' . self::e($canonical) . '">';

        if ($image !== null) {
            $tags[] = '<meta property="og:image" content="' . self::e($image) . '">';
            $tags[] = '<meta property="og:image:alt" content="' . self::e($title) . '">';
        }

        // Twitter Card
        $tags[] = '<meta name="twitter:card" content="summary_large_image">';
        $tags[] = '<meta name="twitter:title" content="' . self::e($title) . '">';

        if ($description !== '') {
            $tags[] = '<meta name="twitter:description" content="' . self::e($description) . '">';
        }

        if ($image !== null) {
            $tags[] = '<meta name="twitter:image" content="' . self::e($image) . '">';
        }

        if ($this->schemas !== []) {
            $tags[] = $this->renderJsonLd();
        }

        return implode("\n    ", $tags);
    }

    private function renderJsonLd(): string
    {
        $payload = [
            '@context' => 'https://schema.org',
            '@graph'   => $this->schemas,
        ];

        $json = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        if ($json === false) {
            return '';
        }

        return '<script type="application/ld+json">' . $json . '</script>';
    }

    // -----------------------------------------------------------------------
    // Reusable schema blocks
    // -----------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public static function personSchema(): array
    {
        $socials = array_values(array_map(
            static fn (array $link): string => $link['url'],
            Settings::socialLinks()
        ));

        $person = [
            '@type'       => 'Person',
            '@id'         => Url::to('/#person'),
            'name'        => Settings::personName(),
            'url'         => Url::to('/'),
            'jobTitle'    => Settings::get('profile.job_title'),
            'description' => Settings::get('profile.short_bio'),
            'email'       => Settings::get('profile.contact_email'),
        ];

        if ($socials !== []) {
            $person['sameAs'] = $socials;
        }

        $location = Settings::get('profile.location');

        if ($location !== '') {
            $person['address'] = [
                '@type'          => 'PostalAddress',
                'addressLocality' => $location,
                'addressCountry' => 'IR',
            ];
        }

        try {
            $skills = Database::connection()
                ->query('SELECT name FROM skills ORDER BY sort_order, id LIMIT 12')
                ->fetchAll(\PDO::FETCH_COLUMN);

            if ($skills !== []) {
                $person['knowsAbout'] = array_map('strval', $skills);
            }
        } catch (\Throwable) {
            // Structured data must never break the page.
        }

        return array_filter($person, static fn ($value): bool => $value !== '' && $value !== null);
    }

    /**
     * @return array<string, mixed>
     */
    public static function breadcrumbSchema(array $items): array
    {
        $elements = [];
        $position = 1;

        foreach ($items as $name => $url) {
            $elements[] = [
                '@type'    => 'ListItem',
                'position' => $position++,
                'name'     => (string) $name,
                'item'     => Url::to((string) $url),
            ];
        }

        return [
            '@type'           => 'BreadcrumbList',
            '@id'             => Url::to('/#breadcrumb'),
            'itemListElement' => $elements,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function websiteSchema(): array
    {
        return [
            '@type'     => 'WebSite',
            '@id'       => Url::to('/#website'),
            'url'       => Url::to('/'),
            'name'      => Settings::siteName(),
            'inLanguage' => self::LANGUAGE,
            'publisher' => ['@id' => Url::to('/#person')],
        ];
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    public static function plain(string $value): string
    {
        $value = strip_tags($value);
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    private function truncate(string $value, int $limit): string
    {
        $value = self::plain($value);

        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return rtrim(mb_substr($value, 0, $limit - 1)) . '…';
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}