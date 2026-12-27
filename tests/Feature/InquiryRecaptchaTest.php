<?php

namespace Tests\Feature;

use App\Mail\PackageInquiryMail;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InquiryRecaptchaTest extends TestCase
{
    use RefreshDatabase;

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Mail::fake();
        Http::preventStrayRequests();
        config([
            'services.recaptcha.site_key' => 'site-key',
            'services.recaptcha.secret_key' => 'secret-key',
            'mail.inquiry_email' => 'inquiry@example.com',
        ]);

        $this->package = Package::create([
            'name' => 'Goa',
            'type' => 'domestic',
            'is_published' => true,
        ]);
    }

    private function inquiry(array $data = []): array
    {
        return $data + [
            'name' => 'Test',
            'email' => 'test@example.com',
            'phone' => '9000000000',
            'package_id' => $this->package->id,
            'package_name' => 'Goa',
            'package_type' => 'domestic',
        ];
    }

    public function test_page_gets_the_site_key_but_no_global_script_or_secret(): void
    {
        $this->get("/package/domestic/{$this->package->id}/inquiry")
            ->assertInertia(fn ($page) => $page->where('recaptchaSiteKey', 'site-key'))
            ->assertDontSee('recaptcha/api.js', false)
            ->assertDontSee('secret-key');
    }

    public function test_missing_token_is_rejected_without_calling_google(): void
    {
        Http::fake();

        $this->post('/inquiry', $this->inquiry())
            ->assertSessionHasErrors(['g-recaptcha-response' => 'Please complete the CAPTCHA']);

        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_token_rejected_by_google_is_rejected(): void
    {
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false])]);

        $this->post('/inquiry', $this->inquiry(['g-recaptcha-response' => 'bad']))
            ->assertSessionHasErrors('g-recaptcha-response');

        Mail::assertNothingSent();
    }

    public function test_valid_token_is_verified_and_the_inquiry_is_sent(): void
    {
        Http::fake(['www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true])]);

        $this->post('/inquiry', $this->inquiry(['g-recaptcha-response' => 'good']))
            ->assertSessionHasNoErrors();

        Http::assertSent(fn ($request) => $request['secret'] === 'secret-key' && $request['response'] === 'good');
        Mail::assertSent(PackageInquiryMail::class, 1);
    }
}
