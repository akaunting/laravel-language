<?php

namespace Akaunting\Language\Tests\Feature;

use Akaunting\Language\Language;
use Akaunting\Language\Tests\TestCase;
use Illuminate\Support\Facades\Route;

class SecurityTest extends TestCase
{
    public function test_referer_to_another_site_is_not_followed()
    {
        config(['language.back' => 'referer']);

        $this->get('/languages/tr/back', ['referer' => 'https://evil.example.com/phish'])
            ->assertRedirect('http://localhost');
    }

    public function test_protocol_relative_and_backslash_referers_are_not_followed()
    {
        config(['language.back' => 'referer']);

        foreach (['//evil.example.com/x', '/\evil.example.com', 'javascript:alert(1)'] as $referer) {
            $this->get('/languages/tr/back', ['referer' => $referer])
                ->assertRedirect('http://localhost');
        }
    }

    public function test_referer_on_the_same_site_is_followed()
    {
        config(['language.back' => 'referer']);

        $this->get('/languages/tr/back', ['referer' => 'http://localhost/products?page=2'])
            ->assertRedirect('http://localhost/products?page=2');
    }

    public function test_array_lang_parameter_does_not_break_the_request()
    {
        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(app()->getLocale());
        });

        $response = $this->get('/test?lang[]=tr');

        $response->assertStatus(200);
        $this->assertEquals('en', $response->content());
    }

    public function test_oversized_accept_language_header_is_handled()
    {
        config(['language.auto' => true]);

        Route::middleware(['web', 'language'])->get('/test', function () {
            return response(app()->getLocale());
        });

        $header = str_repeat('xx-XX;q=0.1,', 5000) . 'tr';

        $response = $this->withHeaders(['Accept-Language' => $header])->get('/test');

        $response->assertStatus(200);
        $this->assertEquals('en', $response->content());
    }

    public function test_allowed_uses_strict_comparison()
    {
        $this->assertFalse(Language::allowed('EN'));
        $this->assertTrue(Language::allowed('en'));
    }
}
