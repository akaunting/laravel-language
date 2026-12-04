<?php

namespace Akaunting\Language\Tests\Unit;

use Akaunting\Language\Tests\TestCase;

class HelperTest extends TestCase
{
    public function test_helper_function_returns_language_instance()
    {
        $language = language();

        $this->assertInstanceOf(\Akaunting\Language\Language::class, $language);
    }

    public function test_helper_function_can_call_allowed_method()
    {
        $allowed = language()->allowed();

        $this->assertIsArray($allowed);
    }

    public function test_helper_function_can_call_getName_method()
    {
        $name = language()->getName('en');

        $this->assertIsString($name);
    }

    public function test_language_flag_helper_returns_view()
    {
        $view = language()->flag('en');

        $this->assertInstanceOf(\Illuminate\Contracts\View\View::class, $view);
    }

    public function test_language_flags_helper_returns_view()
    {
        $view = language()->flags();

        $this->assertInstanceOf(\Illuminate\Contracts\View\View::class, $view);
    }

    public function test_flag_path_helper_returns_string()
    {
        $path = language()->flagPath('tr');

        $this->assertIsString($path);
        $this->assertStringContainsString('flags/tr.png', $path);
    }
}
