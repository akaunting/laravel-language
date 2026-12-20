<?php

namespace Akaunting\Language\Tests\Feature;

use Akaunting\Language\Tests\TestCase;
use Illuminate\Support\Facades\Route;

class ControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Make sure routes are registered
        if (!Route::has('language::back')) {
            require __DIR__ . '/../../src/Routes/web.php';
        }
    }

    public function test_home_route_redirects_to_root_with_locale()
    {
        config(['language.url' => false]);

        $response = $this->get('/languages/tr/home');

        $response->assertRedirect(url('/'));
    }

    public function test_home_route_redirects_to_root_with_locale_in_url()
    {
        config(['language.url' => true]);

        $response = $this->get('/languages/tr/home');

        $response->assertRedirect(url('/tr'));
    }

    public function test_back_route_redirects_to_previous_url()
    {
        config(['language.back' => 'session']);

        $response = $this->get('/languages/tr/back');

        $response->assertRedirect();
    }

    public function test_back_route_with_referer_strategy()
    {
        config(['language.back' => 'referer']);

        $response = $this->get('/languages/tr/back', [
            'Referer' => url('/some-page')
        ]);

        $response->assertRedirect();
    }

    public function test_back_route_does_not_redirect_to_itself()
    {
        config(['language.back' => 'referer']);

        $response = $this->get('/languages/tr/back', [
            'referer' => 'http://localhost/languages/tr/back',
        ]);

        $response->assertRedirect('http://localhost');
    }

    public function test_back_route_does_not_redirect_to_another_language_route()
    {
        // Previous url is another switch link: following it would switch back to tr and loop
        $response = $this->withSession(['_previous.url' => 'http://localhost/languages/tr/back'])
            ->get('/languages/en/back');

        $response->assertRedirect('http://localhost');
        $response->assertSessionHas('locale', 'en');
    }

    public function test_back_route_still_redirects_to_normal_previous_page()
    {
        $response = $this->withSession(['_previous.url' => 'http://localhost/products/languages'])
            ->get('/languages/en/back');

        $response->assertRedirect('http://localhost/products/languages');
    }

    public function test_controller_stores_locale_in_session_for_guests()
    {
        $response = $this->get('/languages/es/back');

        $response->assertRedirect();

        // Session should be set before redirect
        $this->assertEquals('es', session('locale'));
    }

    public function test_controller_does_not_set_invalid_locale()
    {
        $response = $this->get('/languages/invalid-lang/back');

        $response->assertRedirect();

        // Invalid locale should not be stored in session
        // Should keep default or previous locale
        $locale = session('locale');
        $this->assertTrue($locale === null || $locale === config('app.locale'));
    }

    public function test_back_route_keeps_the_full_path_when_locale_is_in_url()
    {
        config(['language.url' => true]);

        $this->withSession(['_previous.url' => 'http://localhost/tr/products/5?page=2'])
            ->get('/languages/en/back')
            ->assertRedirect('http://localhost/en/products/5?page=2');
    }

    public function test_back_route_adds_locale_to_url_without_locale()
    {
        config(['language.url' => true, 'language.back' => 'referer']);

        $this->get('/languages/de/back', ['referer' => 'http://localhost/products/5'])
            ->assertRedirect('http://localhost/de/products/5');
    }

    public function test_back_route_does_not_redirect_to_language_route_when_locale_is_in_url()
    {
        config(['language.url' => true]);

        $this->withSession(['_previous.url' => 'http://localhost/languages/tr/back'])
            ->get('/languages/en/back')
            ->assertRedirect('http://localhost/en');
    }
}
