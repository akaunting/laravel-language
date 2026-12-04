<?php

namespace Akaunting\Language\Tests\Feature;

use Akaunting\Language\Tests\TestCase;
use Illuminate\Support\Facades\Route;

class MiddlewareTest extends TestCase
{
    /** @test */
    public function it_sets_locale_from_request_parameter()
    {
        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(app()->getLocale());
        });

        $response = $this->get('/test?lang=tr');

        $response->assertStatus(200);
        $this->assertEquals('tr', $response->content());
    }

    /** @test */
    public function it_does_not_set_invalid_locale()
    {
        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(app()->getLocale());
        });

        $response = $this->get('/test?lang=invalid');

        $response->assertStatus(200);
        $this->assertEquals('en', $response->content());
    }

    /** @test */
    public function it_sets_default_locale_when_auto_is_disabled()
    {
        config(['language.auto' => false]);

        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(app()->getLocale());
        });

        $response = $this->get('/test');

        $response->assertStatus(200);
        $this->assertEquals('en', $response->content());
    }

    /** @test */
    public function it_sets_locale_from_session()
    {
        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(app()->getLocale());
        });

        $response = $this->withSession(['locale' => 'fr'])->get('/test');

        $response->assertStatus(200);
        $this->assertEquals('fr', $response->content());
    }

    /** @test */
    public function it_sets_carbon_locale_when_enabled()
    {
        config(['language.carbon' => true]);

        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(\Carbon\Carbon::getLocale());
        });

        $response = $this->get('/test?lang=tr');

        $response->assertStatus(200);
        $this->assertEquals('tr', $response->content());
    }

    /** @test */
    public function it_handles_long_language_codes_for_carbon()
    {
        config(['language.carbon' => true, 'language.mode.code' => 'long']);

        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(\Carbon\Carbon::getLocale());
        });

        $response = $this->get('/test?lang=en-GB');

        $response->assertStatus(200);

        // Carbon should get only the language part
        $this->assertEquals('en', $response->content());
    }

    /** @test */
    public function it_sets_locale_from_browser_when_auto_is_enabled()
    {
        config(['language.auto' => true]);

        $this->assertBrowserLocale('tr-TR,tr;q=0.9,en-US;q=0.8', 'tr');
    }

    /** @test */
    public function it_respects_accept_language_quality_values()
    {
        config(['language.auto' => true]);

        $this->assertBrowserLocale('en;q=0.5,de;q=0.9,fr;q=0.7', 'de');
    }

    /** @test */
    public function it_skips_browser_languages_that_are_not_allowed()
    {
        config(['language.auto' => true, 'language.allowed' => ['de', 'fr', 'it'], 'app.locale' => 'de']);

        $this->assertBrowserLocale('en-US,en;q=0.9,fr;q=0.8', 'fr');
    }

    /** @test */
    public function it_falls_back_to_app_locale_when_no_browser_language_is_allowed()
    {
        config(['language.auto' => true]);

        $this->assertBrowserLocale('ja-JP,ja;q=0.9', 'en');
    }

    /** @test */
    public function it_falls_back_to_app_locale_without_accept_language_header()
    {
        // Crawlers like Googlebot send no Accept-Language header
        config(['language.auto' => true]);

        Route::middleware(['web', 'language'])->get('/test', function () {
            return response()->json([
                'locale' => app()->getLocale(),
                'carbon' => \Carbon\Carbon::getLocale(),
            ]);
        });

        $this->withHeaders(['Accept-Language' => ''])->get('/test')
            ->assertStatus(200)
            ->assertJson(['locale' => 'en', 'carbon' => 'en']);
    }

    /** @test */
    public function it_matches_browser_language_with_long_codes()
    {
        config(['language.auto' => true, 'language.mode.code' => 'long', 'language.allowed' => ['en-GB', 'de-DE'], 'app.locale' => 'en-GB']);

        $this->assertBrowserLocale('de,en;q=0.5', 'de-DE');
        $this->assertBrowserLocale('en-gb', 'en-GB');
    }

    /** @test */
    public function it_matches_browser_language_through_language_list()
    {
        config(['language.auto' => true, 'language.allowed' => ['en', 'cn']]);

        $this->assertBrowserLocale('zh-CN,zh;q=0.9', 'cn');
    }

    protected function assertBrowserLocale(string $header, string $expected): void
    {
        Route::middleware(['web', 'language'])->get('/browser-test', function () {
            return response(app()->getLocale());
        });

        $response = $this->withHeaders(['Accept-Language' => $header])->get('/browser-test');

        $response->assertStatus(200);
        $this->assertEquals($expected, $response->content());
    }
}
