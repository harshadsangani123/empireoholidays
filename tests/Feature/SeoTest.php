<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private const DOMAIN = 'https://www.empireoholidays.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function package(array $attributes = []): Package
    {
        return Package::create($attributes + [
            'name' => 'Goa',
            'type' => 'domestic',
            'state' => 'Goa',
            'description' => 'Beaches & forts.',
            'price_per_person' => 25999,
            'currency' => 'INR',
            'main_image' => 'packages/goa.jpg',
            'is_published' => true,
        ]);
    }

    private function contactPage(array $content = [], array $meta = []): CmsPage
    {
        return CmsPage::create([
            'title' => 'Contact',
            'page_type' => 'contact',
            'content' => $content,
            'meta_data' => $meta,
            'is_published' => true,
        ]);
    }

    private function jsonLd(TestResponse $response): ?array
    {
        preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $response->getContent(), $match);

        return isset($match[1]) ? json_decode($match[1], true, flags: JSON_THROW_ON_ERROR) : null;
    }

    public function test_every_public_page_has_one_set_of_tags_in_the_server_html(): void
    {
        $id = $this->package()->id;
        $titles = [];
        $descriptions = [];

        foreach (['/', '/about', '/international', '/domestic', '/contact', "/package/domestic/{$id}", "/package/domestic/{$id}/inquiry"] as $path) {
            $response = $this->get($path)->assertOk();
            $html = $response->getContent();
            $seo = $response->viewData('page')['props']['seo'];

            $this->assertStringStartsWith("<!DOCTYPE html>\n<html lang=\"en\">", $html);
            $this->assertSame(self::DOMAIN.$path, $seo['canonical']);
            $this->assertStringStartsWith('https://', $seo['image']);

            foreach ([
                '<title inertia="title">'.e($seo['title']).'</title>',
                '<meta name="description" content="'.e($seo['description']).'"',
                '<meta name="robots" content="'.$seo['robots'].'"',
                '<link rel="canonical" href="'.$seo['canonical'].'"',
                '<meta property="og:title" content="'.e($seo['title']).'"',
                '<meta property="og:description" content="'.e($seo['description']).'"',
                '<meta property="og:url" content="'.$seo['canonical'].'"',
                '<meta property="og:image" content="'.$seo['image'].'"',
                '<meta name="twitter:card" content="summary_large_image"',
                '<meta name="twitter:title" content="'.e($seo['title']).'"',
                '<meta name="twitter:image" content="'.$seo['image'].'"',
            ] as $tag) {
                $this->assertSame(1, substr_count($html, $tag), "{$path}: {$tag}");
            }

            $this->assertSame(1, substr_count($html, '<title'));
            $titles[] = $seo['title'];
            $descriptions[] = $seo['description'];
        }

        $this->assertSame($titles, array_unique($titles));
        $this->assertSame($descriptions, array_unique($descriptions));
    }

    public function test_server_tags_and_vue_head_use_the_same_keys(): void
    {
        preg_match_all('/ inertia="([^"]+)"/', file_get_contents(resource_path('views/partials/seo.blade.php')), $blade);
        preg_match_all('/ head-key="([^"]+)"/', file_get_contents(resource_path('js/Components/SeoHead.vue')), $vue);

        $this->assertNotEmpty($blade[1]);
        $this->assertSame($blade[1], $vue[1]);
        $this->assertSame($blade[1], array_unique($blade[1]));
    }

    public function test_package_uses_admin_meta_fields_first(): void
    {
        $id = $this->package(['meta_title' => 'Goa for Couples', 'meta_description' => 'Custom description.'])->id;

        $this->get("/package/domestic/{$id}")->assertInertia(fn ($page) => $page
            ->component('PackageDetail')
            ->where('seo.title', 'Goa for Couples')
            ->where('seo.description', 'Custom description.')
            ->where('seo.robots', 'index, follow'));
    }

    public function test_package_falls_back_to_name_and_trimmed_description(): void
    {
        $id = $this->package(['description' => str_repeat('Sunny beaches ', 30)])->id;

        $seo = $this->get("/package/domestic/{$id}")->viewData('page')['props']['seo'];

        $this->assertSame('Goa Tour Package | Empireo Holidays', $seo['title']);
        $this->assertStringStartsWith('Sunny beaches', $seo['description']);
        $this->assertStringEndsWith('…', $seo['description']);
        $this->assertLessThanOrEqual(156, mb_strlen($seo['description']));
        $this->assertSame(self::DOMAIN.'/storage/packages/goa.jpg', $seo['image']);
    }

    public function test_cms_meta_fields_are_used_when_published(): void
    {
        $page = $this->contactPage(meta: ['meta_title' => 'Talk to us', 'meta_description' => 'From the CMS.']);

        $this->get('/contact')->assertInertia(fn ($assert) => $assert
            ->where('seo.title', 'Talk to us')
            ->where('seo.description', 'From the CMS.'));

        $page->update(['is_published' => false]);

        $this->get('/contact')->assertInertia(fn ($assert) => $assert
            ->where('seo.title', 'Contact Us | Empireo Holidays'));
    }

    public function test_seo_values_are_escaped(): void
    {
        $id = $this->package(['name' => 'Goa </script><script>alert(1)</script>'])->id;

        $response = $this->get("/package/domestic/{$id}")->assertOk()->assertDontSee('<script>alert(1)', false);

        $this->assertStringContainsString('Goa </script>', $this->jsonLd($response)['itemListElement'][2]['name']);
    }

    public function test_inquiry_page_is_noindex(): void
    {
        $id = $this->package()->id;

        $this->get("/package/domestic/{$id}/inquiry")
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow"', false);
    }

    public function test_home_has_travel_agency_data_from_saved_details_only(): void
    {
        $this->contactPage([
            'phone' => '+91 9016393892',
            'email' => 'hello@example.com',
            'address' => '',
            'facebook' => 'https://www.facebook.com/',
            'instagram' => 'https://www.instagram.com/example',
        ]);

        $data = $this->jsonLd($this->get('/'));

        $this->assertSame('TravelAgency', $data['@type']);
        $this->assertSame('+91 9016393892', $data['telephone']);
        $this->assertSame('hello@example.com', $data['email']);
        $this->assertSame(['https://www.instagram.com/example'], $data['sameAs']);
        $this->assertArrayNotHasKey('address', $data);
    }

    public function test_home_structured_data_leaves_out_unsaved_details(): void
    {
        $data = $this->jsonLd($this->get('/'));

        foreach (['telephone', 'email', 'address', 'sameAs', 'priceRange', 'aggregateRating'] as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
    }

    public function test_package_has_breadcrumbs(): void
    {
        $id = $this->package()->id;
        $data = $this->jsonLd($this->get("/package/domestic/{$id}"));

        $this->assertSame('BreadcrumbList', $data['@type']);
        $this->assertSame(
            [self::DOMAIN.'/', self::DOMAIN.'/domestic', self::DOMAIN."/package/domestic/{$id}"],
            array_column($data['itemListElement'], 'item'),
        );
        $this->assertSame([1, 2, 3], array_column($data['itemListElement'], 'position'));
    }

    public function test_sitemap_lists_public_pages_and_published_packages_only(): void
    {
        $published = $this->package();
        $draft = $this->package(['is_published' => false]);
        $deleted = $this->package();
        $deleted->delete();

        $response = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));

        $locations = [];
        foreach (simplexml_load_string($response->getContent())->url as $url) {
            $locations[] = (string) $url->loc;
        }

        $this->assertSame([
            self::DOMAIN.'/',
            self::DOMAIN.'/about',
            self::DOMAIN.'/international',
            self::DOMAIN.'/domestic',
            self::DOMAIN.'/contact',
            self::DOMAIN."/package/domestic/{$published->id}",
        ], $locations);

        $this->assertStringContainsString('Sitemap: '.self::DOMAIN.'/sitemap.xml', file_get_contents(public_path('robots.txt')));
    }

    #[DataProvider('invalidPackageUrls')]
    public function test_invalid_package_urls_return_404(string $path): void
    {
        $this->get($path)->assertNotFound();
        $this->get("{$path}/inquiry")->assertNotFound();
    }

    public static function invalidPackageUrls(): array
    {
        return [
            'unknown package' => ['/package/domestic/999999'],
            'text id' => ['/package/domestic/goa'],
            'mixed id' => ['/package/domestic/1abc'],
            'id too large' => ['/package/domestic/99999999999999999999'],
            'unknown type' => ['/package/cruise/1'],
        ];
    }

    public function test_unpublished_package_and_wrong_type_return_404(): void
    {
        $draft = $this->package(['is_published' => false]);
        $published = $this->package();

        $this->get("/package/domestic/{$draft->id}")->assertNotFound();
        $this->get("/package/international/{$published->id}")->assertNotFound();
    }

    public function test_no_price_is_sent_to_public_pages(): void
    {
        $id = $this->package(['is_featured' => true])->id;

        foreach (['/', '/domestic', "/package/domestic/{$id}", "/package/domestic/{$id}/inquiry", '/sitemap.xml'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            foreach (['price_per_person', 'currency', '25999', 'INR'] as $needle) {
                $this->assertStringNotContainsString($needle, $html, "{$path}: {$needle}");
            }
        }

        // The saved price must stay available to the admin panel.
        $this->assertSame('25999.00', Package::find($id)->price_per_person);
    }

    public function test_contact_links_are_cleaned_for_public_pages(): void
    {
        $this->contactPage(['whatsapp' => '9016393892', 'linkedin' => 'https://www.linkedin.com/']);

        $this->get('/contact')->assertInertia(fn ($page) => $page
            ->where('footerContact.whatsapp', '919016393892')
            ->where('contactInfo.whatsapp', '919016393892')
            ->where('footerContact.social.linkedin', null));
    }

    public function test_no_fake_contact_numbers_without_saved_details(): void
    {
        $this->get('/contact')
            ->assertInertia(fn ($page) => $page
                ->where('footerContact.phone', null)
                ->where('footerContact.whatsapp', null))
            ->assertDontSee('1234567890')
            ->assertDontSee('234 567 890');
    }

    public function test_inquiry_form_still_validates(): void
    {
        config(['services.recaptcha.secret_key' => null]);

        $this->post('/inquiry', [])->assertSessionHasErrors(['name', 'email', 'phone', 'package_id']);
    }

    public function test_admin_login_still_loads(): void
    {
        $this->get('/admin/login')->assertOk();
    }
}
