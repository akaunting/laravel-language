<?php

namespace Akaunting\Language\Tests\Feature;

use Akaunting\Language\Tests\TestCase;
use Illuminate\Support\Facades\Route;

/**
 * Simulates an app that puts the language code in the url (/{locale}/...)
 * and sets the locale from that segment, as language.url expects.
 */
class LocaleUrlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['language.url' => true]);

        Route::middleware('web')->prefix('{locale}')->group(function () {
            Route::get('/', function (string $locale) {
                app()->setLocale($locale);

                return response(app()->getLocale());
            });

            Route::get('products/{id}', function (string $locale, string $id) {
                app()->setLocale($locale);

                return response(app()->getLocale() . ':' . $id . ':' . request('page'));
            });
        });
    }

    public function test_switching_language_lands_on_the_same_page_in_the_new_language()
    {
        // The user is on the Turkish product page
        $this->get('/tr/products/5?page=2')->assertSee('tr:5:2');

        // and switches to English
        $response = $this->get('/languages/en/back');

        $response->assertRedirect('http://localhost/en/products/5?page=2');

        // The page they land on is English
        $this->get('/en/products/5?page=2')->assertSee('en:5:2');
    }

    public function test_back_route_with_referer_strategy_keeps_the_page()
    {
        config(['language.back' => 'referer']);

        $this->get('/languages/de/back', ['referer' => 'http://localhost/tr/products/7'])
            ->assertRedirect('http://localhost/de/products/7');
    }

    public function test_home_route_goes_to_the_new_language_home()
    {
        $this->get('/languages/fr/home')->assertRedirect('http://localhost/fr');

        $this->get('/fr')->assertSee('fr');
    }
}
