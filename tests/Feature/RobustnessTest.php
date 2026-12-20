<?php

namespace Akaunting\Language\Tests\Feature;

use Akaunting\Language\Tests\TestCase;
use Illuminate\Support\Facades\Route;

class RobustnessTest extends TestCase
{
    public function test_middleware_works_without_session()
    {
        Route::middleware('language')->get('/api-test', function () {
            return response(app()->getLocale());
        });

        $response = $this->get('/api-test');

        $response->assertStatus(200);
        $this->assertEquals('en', $response->content());
    }

    public function test_middleware_works_without_session_and_auto_detection()
    {
        config(['language.auto' => true]);

        Route::middleware('language')->get('/api-test', function () {
            return response(app()->getLocale());
        });

        $response = $this->withHeaders(['Accept-Language' => 'de-DE,de;q=0.9'])->get('/api-test');

        $response->assertStatus(200);
        $this->assertEquals('de', $response->content());
    }

    public function test_date_option_does_not_fail_without_date_package()
    {
        config(['language.date' => true]);

        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(app()->getLocale());
        });

        $response = $this->get('/test?lang=tr');

        $response->assertStatus(200);
        $this->assertEquals('tr', $response->content());
    }

    public function test_non_string_session_locale_is_ignored()
    {
        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(app()->getLocale());
        });

        $response = $this->withSession(['locale' => ['tr']])->get('/test');

        $response->assertStatus(200);
        $this->assertEquals('en', $response->content());
    }
}
