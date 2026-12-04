<?php

namespace Akaunting\Language;

use Illuminate\Support\Str;

class Language
{
    /**
     * The Laravel application instance.
     *
     * @var \Illuminate\Foundation\Application
     */
    protected $app;

    /**
     * Normalized Laravel Version.
     *
     * @var string
     */
    protected $version;

    /**
     * True when this is a Lumen application.
     *
     * @var bool
     */
    protected $is_lumen = false;

    /**
     * @param Application $app
     */
    public function __construct($app = null)
    {
        if (!$app) {
            $app = app();   //Fallback when $app is not given
        }

        $this->app = $app;
        $this->version = $app->version();
        $this->is_lumen = Str::contains($this->version, 'Lumen');
    }

    /**
     * Get single flags view.
     *
     * @param string $code
     *
     * @return \Illuminate\Contracts\View\View
     **/
    public static function flag(string $code = 'default'): \Illuminate\Contracts\View\View
    {
        if ($code === 'default') {
            $code = app()->getLocale();
        }

        $name = self::getName($code);
        $code = self::country($code);

        return view('language::flag', compact('code', 'name'));
    }

    /**
     * Get country code based on locale.
     *
     * @param string $locale
     *
     * @return string
     **/
    public static function country(string $locale = 'default'): string
    {
        if ($locale === 'default') {
            $locale = app()->getLocale();
        }

        if (config('language.mode.code', 'short') === 'short') {
            $code = strtolower(substr(self::getLongCode($locale), 3));
        } else {
            $code = strtolower(substr($locale, 3));
        }

        return $code;
    }

    /**
     * Get all flags view.
     *
     * @return \Illuminate\Contracts\View\View
     **/
    public static function flags(): \Illuminate\Contracts\View\View
    {
        return view('language::flags');
    }

    /**
     * Return true if $code is an allowed lang.
     * Get all allowed languages.
     *
     * @param string|null $locale
     *
     * @return bool|array<string, string>
     **/
    public static function allowed(?string $locale = null)
    {
        if ($locale) {
            return in_array($locale, array_keys(self::allowed()), true);
        }

        if (config('language.allowed')) {
            return self::names(array_merge(config('language.allowed'), [config('app.locale')]));
        }

        return self::names([config('app.locale')]);
    }

    /**
     * Add names to an array of language codes as [$code => $language].
     *
     * @param array<int, string> $codes
     *
     * @return array<string, string>
     **/
    public static function names(array $codes): array
    {
        // Get mode
        $mode = self::mode();

        // Get languages from config
        $languages = config('language.all') ?: [];

        $array = [];

        // Generate an array with $code as key and $code language as value
        foreach ($codes as $code) {
            $lang_name = 'Unknown';

            foreach ($languages as $language) {
                if (($language[$mode['code']] ?? null) === $code) {
                    $lang_name = $language[$mode['name']] ?? $lang_name;
                }
            }

            $array[$code] = $lang_name;
        }

        return $array;
    }

    /**
     * Add names to an array of language codes as [$language => $code].
     *
     * @param array<int, string> $langs
     *
     * @return array<string, string>
     **/
    public static function codes(array $langs): array
    {
        // Get mode
        $mode = self::mode();

        // Get languages from config
        $languages = config('language.all') ?: [];

        $array = [];

        // Generate an array with $lang as key and $lang code as value
        foreach ($langs as $lang) {
            $lang_code = 'unk';

            foreach ($languages as $language) {
                if (($language[$mode['name']] ?? null) === $lang) {
                    $lang_code = $language[$mode['code']] ?? $lang_code;
                }
            }

            $array[$lang] = $lang_code;
        }

        return $array;
    }

    /**
     * Add directions to an array of language codes as [$code => $direction].
     *
     * @param array<int, string> $codes
     *
     * @return array<string, string>
     **/
    public static function directions(array $codes): array
    {
        // Get mode
        $mode = self::mode();

        // Get languages from config
        $languages = config('language.all') ?: [];

        $array = [];

        // Generate an array with $code as key and $code language as value
        foreach ($codes as $code) {
            $direction = 'ltr';

            foreach ($languages as $language) {
                if (($language[$mode['code']] ?? null) === $code) {
                    $direction = $language['direction'] ?? $direction;
                }
            }

            $array[$code] = $direction;
        }

        return $array;
    }

    /**
     * Returns the url to set up language and return back.
     *
     * @param string $code
     *
     * @return string
     **/
    public static function back(string $code): string
    {
        return route('language::back', ['locale' => $code]);
    }

    /**
     * Returns the url to set up language and return to url('/').
     *
     * @param string $code
     *
     * @return string
     **/
    public static function home(string $code): string
    {
        return route('language::home', ['locale' => $code]);
    }

    /**
     * Returns the language code.
     *
     * @param string $name
     *
     * @return string
     **/
    public static function getCode(string $name = 'default'): string
    {
        if ($name === 'default') {
            $name = self::getName();
        }

        return self::codes([$name])[$name];
    }

    /**
     * Returns the language long code.
     *
     * @param string $short
     *
     * @return string
     **/
    public static function getLongCode(string $short = 'default'): string
    {
        if ($short === 'default') {
            $short = app()->getLocale();
        }

        $long = 'en-GB';

        // Get languages from config
        $languages = config('language.all') ?: [];

        foreach ($languages as $language) {
            if (($language['short'] ?? null) !== $short || !isset($language['long'])) {
                continue;
            }

            $long = $language['long'];
        }

        return $long;
    }

    /**
     * Returns the language short code.
     *
     * @param string $long
     *
     * @return string
     **/
    public static function getShortCode(string $long = 'default'): string
    {
        if ($long === 'default') {
            $long = app()->getLocale();
        }

        $short = 'en';

        // Get languages from config
        $languages = config('language.all') ?: [];

        foreach ($languages as $language) {
            if (($language['long'] ?? null) !== $long || !isset($language['short'])) {
                continue;
            }

            $short = $language['short'];
        }

        return $short;
    }

    /**
     * Returns the language name.
     *
     * @param string $code
     *
     * @return string
     **/
    public static function getName(string $code = 'default'): string
    {
        if ($code === 'default') {
            $code = app()->getLocale();
        }

        return self::names([$code])[$code];
    }

    /**
     * Returns the language direction.
     *
     * @param string $code
     *
     * @return string
     **/
    public static function direction(string $code = 'default'): string
    {
        if ($code === 'default') {
            $code = app()->getLocale();
        }

        return self::directions([$code])[$code];
    }

    /**
     * Get flag image path (checks custom path first, then package path).
     *
     * @param string $code
     *
     * @return string
     **/
    public static function flagPath(string $code = 'default'): string
    {
        if ($code === 'default') {
            $code = app()->getLocale();
        }

        // Check if user published and customized flags
        $customPath = public_path('vendor/language/flags/' . $code . '.png');
        
        if (file_exists($customPath)) {
            return asset('vendor/language/flags/' . $code . '.png');
        }
        
        // Fall back to package flags served by the package route
        if (app('router')->has('language::flag')) {
            return route('language::flag', ['code' => $code]);
        }

        return asset('vendor/akaunting/language/src/Resources/assets/img/flags/' . $code . '.png');
    }

    /**
     * Get the code and name mode with defaults for missing values.
     *
     * @return array{code: string, name: string}
     **/
    protected static function mode(): array
    {
        $mode = (array) config('language.mode', []);

        return [
            'code' => in_array($mode['code'] ?? null, ['short', 'long'], true) ? $mode['code'] : 'short',
            'name' => in_array($mode['name'] ?? null, ['native', 'english'], true) ? $mode['name'] : 'native',
        ];
    }
}
