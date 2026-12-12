<?php

namespace Tests\Feature\Infrastructure;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiLocaleTest extends TestCase
{
    public function test_locale_negotiates_supported_tags_and_weights_on_unmatched_api_routes(): void
    {
        $cases = [
            ['fa', 'fa'],
            ['FA-ir', 'fa'],
            ['en-GB', 'en'],
            ['de, en-GB;q=0.5, fa-IR;q=0.8', 'fa'],
            ['fa;q=0.2, en;q=0.8', 'en'],
            ['fa;q=0, *;q=0.5', 'en'],
            ['fa-123456789, fr', 'en'],
            ['fa;q=invalid, en;q=0.5', 'en'],
        ];

        foreach ($cases as [$header, $locale]) {
            $response = $this->getJson('/api/v1/missing-test-route', ['Accept-Language' => $header])
                ->assertNotFound()
                ->assertHeader('Content-Language', $locale);
            $this->assertContains('Accept-Language', $response->baseResponse->getVary());
        }

        $this->getJson('/api/v1/missing-test-route')->assertNotFound()->assertHeader('Content-Language', 'en');
        $this->get('/', ['Accept-Language' => 'fa'])->assertOk()->assertHeaderMissing('Content-Language');
        $this->assertSame('en', app()->getLocale());
    }

    public function test_api_locale_applies_to_form_request_validation_and_authentication(): void
    {
        $this->postJson('/api/v1/auth/login', [], ['Accept-Language' => 'fa'])
            ->assertUnprocessable()
            ->assertHeader('Content-Language', 'fa')
            ->assertJsonPath('errors.email.0', 'وارد کردن ایمیل الزامی است.');

        $this->getJson('/api/v1/terms', ['Accept-Language' => 'fa'])
            ->assertUnauthorized()
            ->assertHeader('Content-Language', 'fa')
            ->assertExactJson(['message' => 'لطفاً وارد حساب کاربری خود شوید.']);

        $this->postJson('/api/v1/auth/login')
            ->assertUnprocessable()
            ->assertHeader('Content-Language', 'en')
            ->assertJsonPath('errors.email.0', 'The email field is required.');
    }

    public function test_persian_server_error_preserves_status_and_headers(): void
    {
        Route::get('/api/test-localized-unavailable', fn () => abort(503, 'internal detail', ['Retry-After' => '60']));

        $this->getJson('/api/test-localized-unavailable', ['Accept-Language' => 'fa'])
            ->assertStatus(503)
            ->assertHeader('Retry-After', '60')
            ->assertHeader('Content-Language', 'fa')
            ->assertExactJson(['status' => false, 'message' => 'خطای سرور']);
    }

    public function test_persian_routing_errors_and_welcome_page_have_localized_text(): void
    {
        $this->getJson('/api/v1/missing-test-route', ['Accept-Language' => 'fa'])
            ->assertNotFound()->assertJsonPath('message', 'مسیر یا اطلاعات درخواستی پیدا نشد.');

        $this->get('/?lang=fa')->assertOk()->assertSee('lang="fa" dir="rtl"', false)->assertSeeText('مستندات');
        $this->get('/?lang=en')->assertOk()->assertSee('lang="en" dir="ltr"', false)->assertSeeText('Documentation');
    }
}
