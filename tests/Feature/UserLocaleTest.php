<?php

namespace Akaunting\Language\Tests\Feature;

use Akaunting\Language\Tests\TestCase;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Route;

class UserLocaleTest extends TestCase
{
    /** @test */
    public function it_saves_locale_to_user_when_locale_column_exists()
    {
        $user = $this->makeUser(['id' => 1, 'locale' => 'en']);

        $this->actingAs($user)->get('/languages/tr/back')->assertSessionMissing('locale');

        $this->assertEquals('tr', $user->locale);
        $this->assertTrue($user->saved);
    }

    /** @test */
    public function it_stores_locale_in_session_when_user_has_no_locale_column()
    {
        $user = $this->makeUser(['id' => 1]);

        $this->actingAs($user)->get('/languages/tr/back')->assertSessionHas('locale', 'tr');

        $this->assertFalse($user->saved);
    }

    /** @test */
    public function it_uses_user_locale_for_authenticated_users()
    {
        $this->assertLocaleFor($this->makeUser(['id' => 1, 'locale' => 'de']), ['locale' => 'fr'], 'de');
    }

    /** @test */
    public function it_uses_session_locale_when_user_has_no_locale()
    {
        $this->assertLocaleFor($this->makeUser(['id' => 1]), ['locale' => 'fr'], 'fr');
    }

    protected function assertLocaleFor(User $user, array $session, string $expected): void
    {
        Route::middleware(['web', 'language'])->get('/user-test', function () {
            return response(app()->getLocale());
        });

        $response = $this->actingAs($user)->withSession($session)->get('/user-test');

        $this->assertEquals($expected, $response->content());
    }

    protected function makeUser(array $attributes): User
    {
        $user = new class extends User {
            public $saved = false;

            public function save(array $options = [])
            {
                return $this->saved = true;
            }
        };

        $user->setRawAttributes($attributes, true);

        return $user;
    }
}
