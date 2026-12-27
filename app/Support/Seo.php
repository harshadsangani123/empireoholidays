<?php

namespace App\Support;

use App\Models\CmsPage;
use App\Models\Package;
use Illuminate\Support\Str;

/**
 * Single source for the `seo` prop of every public page. app.blade.php renders
 * it on the server and SeoHead.vue keeps it in sync during navigation.
 */
class Seo
{
    public const INDEX = 'index, follow';

    public const NOINDEX = 'noindex, follow';

    public static function home(?CmsPage $cmsPage): array
    {
        return self::page('home', '/', $cmsPage) + [
            'jsonLd' => self::travelAgency(),
        ];
    }

    public static function about(): array
    {
        // The seeded About page is stored as a "footer" page, so match its slug too.
        $cmsPage = CmsPage::published()
            ->where(fn ($query) => $query->where('page_type', 'about')->orWhere('slug', 'about-us'))
            ->orderByRaw("case when page_type = 'about' then 0 else 1 end")
            ->first();

        return self::page('about', '/about', $cmsPage);
    }

    public static function international(): array
    {
        return self::page('international', '/international');
    }

    public static function domestic(): array
    {
        return self::page('domestic', '/domestic');
    }

    public static function contact(): array
    {
        return self::page('contact', '/contact', CmsPage::published()->where('page_type', 'contact')->first());
    }

    public static function package(Package $package): array
    {
        $listing = $package->type === 'international'
            ? ['International Holiday Packages', '/international']
            : ['Domestic Holiday Packages', '/domestic'];

        return self::make(
            title: self::packageTitle($package),
            description: self::packageDescription($package),
            path: self::packagePath($package),
            image: $package->image,
        ) + [
            'jsonLd' => self::breadcrumbs([
                ['Home', '/'],
                $listing,
                ["{$package->name} Tour Package", self::packagePath($package)],
            ]),
        ];
    }

    public static function inquiry(Package $package): array
    {
        return self::make(
            title: "Inquiry for {$package->name} | ".config('seo.site_name'),
            description: "Send an inquiry for the {$package->name} tour package to ".config('seo.site_name').'.',
            path: self::packagePath($package).'/inquiry',
            image: $package->image,
            robots: self::NOINDEX,
        );
    }

    public static function packagePath(Package $package): string
    {
        return "/package/{$package->type}/{$package->id}";
    }

    /**
     * Turn a path or a URL on this application into a URL on the canonical domain.
     * URLs on other hosts are returned unchanged.
     */
    public static function url(string $pathOrUrl): string
    {
        if (preg_match('#^https?://#i', $pathOrUrl)) {
            $host = parse_url($pathOrUrl, PHP_URL_HOST);

            if ($host !== parse_url((string) config('app.url'), PHP_URL_HOST)) {
                return $pathOrUrl;
            }

            $query = parse_url($pathOrUrl, PHP_URL_QUERY);
            $pathOrUrl = parse_url($pathOrUrl, PHP_URL_PATH).($query ? "?{$query}" : '');
        }

        return config('seo.domain').'/'.str_replace(' ', '%20', ltrim($pathOrUrl, '/'));
    }

    private static function page(string $key, string $path, ?CmsPage $cmsPage = null): array
    {
        return self::make(
            title: self::clean($cmsPage?->getMetaField('meta_title')) ?: config("seo.pages.{$key}.title"),
            description: self::clean($cmsPage?->getMetaField('meta_description')) ?: config("seo.pages.{$key}.description"),
            path: $path,
        );
    }

    private static function make(
        string $title,
        string $description,
        string $path,
        ?string $image = null,
        string $robots = self::INDEX,
    ): array {
        return [
            'title' => $title,
            'description' => $description,
            'canonical' => self::url($path),
            'image' => self::url($image ?: config('seo.default_image')),
            'robots' => $robots,
        ];
    }

    private static function packageTitle(Package $package): string
    {
        return self::clean($package->meta_title)
            ?: "{$package->name} Tour Package | ".config('seo.site_name');
    }

    private static function packageDescription(Package $package): string
    {
        $text = self::clean($package->meta_description);

        if ($text !== '') {
            return $text;
        }

        $text = self::clean($package->description) ?: self::clean($package->detailed_description);

        return $text !== ''
            ? Str::limit($text, config('seo.description_length'), '…', preserveWords: true)
            : "Send an inquiry for the {$package->name} tour package to ".config('seo.site_name').'.';
    }

    /**
     * Only includes details that are really saved in the admin panel.
     */
    private static function travelAgency(): array
    {
        $contact = ContactDetails::current();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            '@id' => self::url('/').'#travelagency',
            'name' => config('seo.site_name'),
            'url' => self::url('/'),
            'logo' => self::url(config('seo.logo')),
            'image' => self::url(config('seo.default_image')),
            'telephone' => $contact['phone'],
            'email' => $contact['email'],
            'address' => $contact['address'],
            'sameAs' => array_values(array_filter($contact['social'])),
        ]);
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $items
     */
    private static function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item[0],
                'item' => self::url($item[1]),
            ], $items, array_keys($items)),
        ];
    }

    private static function clean(mixed $text): string
    {
        return is_string($text) ? Str::squish(strip_tags($text)) : '';
    }
}
