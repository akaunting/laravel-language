<?php

namespace Akaunting\Language\Middleware;

use Closure;

class SetLocale
{
    /**
     * This function checks if language to set is an allowed lang of config.
     *
     * @param string $locale
     *
     * @return void
     **/
    private function setLocale(string $locale): void
    {
        // Check if is allowed and set default locale if not
        if (!language()->allowed($locale)) {
            $locale = config('app.locale');
        }

        // Set app language
        app()->setLocale($locale);

        // Set carbon language
        if (config('language.carbon')) {
            // Carbon uses only language code
            if (config('language.mode.code') === 'long') {
                $locale = explode('-', $locale)[0];
            }

            \Carbon\Carbon::setLocale($locale);
        }

        // Set date language
        if (config('language.date')) {
            // Date uses only language code
            if (config('language.mode.code') === 'long') {
                $locale = explode('-', $locale)[0];
            }

            if (class_exists('Jenssegers\Date\Date')) {
                \Jenssegers\Date\Date::setLocale($locale);
            } elseif (class_exists('Date')) {
                \Date::setLocale($locale);
            }
        }
    }

    /**
     * Set default locale.
     *
     * @return void
     */
    public function setDefaultLocale(): void
    {
        $locale = config('language.auto') ? $this->getBrowserLocale() : null;

        $this->setLocale($locale ?? config('app.locale'));
    }

    /**
     * Get the first allowed locale from the browser's Accept-Language header.
     *
     * Returns null when the header is missing (e.g. crawlers like Googlebot)
     * or none of the requested languages is allowed.
     *
     * @return string|null
     */
    protected function getBrowserLocale(): ?string
    {
        $allowed = array_keys(language()->allowed());

        foreach ($this->parseAcceptLanguage(request()->header('Accept-Language')) as $tag) {
            if ($locale = $this->matchAllowedLocale($tag, $allowed)) {
                return $locale;
            }
        }

        return null;
    }

    /**
     * Parse an Accept-Language header into language tags ordered by preference.
     *
     * @param mixed $header
     *
     * @return array<int, string>
     */
    protected function parseAcceptLanguage($header): array
    {
        if (!is_string($header) || trim($header) === '') {
            return [];
        }

        // Limit the work done for oversized headers
        $parts = array_slice(explode(',', substr($header, 0, 1024)), 0, 20);

        $languages = [];

        foreach ($parts as $index => $part) {
            $segments = explode(';', $part);
            $tag = str_replace('_', '-', trim($segments[0]));

            if ($tag === '' || $tag === '*') {
                continue;
            }

            $quality = 1.0;

            foreach (array_slice($segments, 1) as $param) {
                $param = trim($param);

                if (stripos($param, 'q=') === 0) {
                    $quality = (float) substr($param, 2);
                }
            }

            if ($quality <= 0) {
                continue;
            }

            $languages[] = ['tag' => $tag, 'quality' => $quality, 'index' => $index];
        }

        // Highest quality first, header order on ties
        usort($languages, function ($a, $b) {
            return [$b['quality'], $a['index']] <=> [$a['quality'], $b['index']];
        });

        return array_column($languages, 'tag');
    }

    /**
     * Match a browser language tag against the allowed locales.
     *
     * @param string             $tag
     * @param array<int, string> $allowed
     *
     * @return string|null
     */
    protected function matchAllowedLocale(string $tag, array $allowed): ?string
    {
        // Exact match, case insensitive (en-us => en-US)
        foreach ($allowed as $locale) {
            if (strcasecmp($locale, $tag) === 0) {
                return $locale;
            }
        }

        // Match through the language list (zh-CN => cn in short mode)
        $mode = config('language.mode.code') === 'long' ? 'long' : 'short';

        foreach (config('language.all') ?: [] as $language) {
            $code = $language[$mode] ?? null;

            if (strcasecmp($language['long'] ?? '', $tag) === 0 && in_array($code, $allowed, true)) {
                return $code;
            }
        }

        // Match by primary language (tr-TR => tr, de => de-DE)
        $primary = strtolower(explode('-', $tag)[0]);

        foreach ($allowed as $locale) {
            if (strtolower(explode('-', $locale)[0]) === $primary) {
                return $locale;
            }
        }

        return null;
    }

    /**
     * Set user locale.
     *
     * @return void
     */
    public function setUserLocale(): void
    {
        $user = auth()->user();

        if (!empty($user->locale) && is_string($user->locale)) {
            $this->setLocale($user->locale);
        } elseif ($locale = $this->getSessionLocale(request())) {
            $this->setLocale($locale);
        } else {
            $this->setDefaultLocale();
        }
    }

    /**
     * Set system locale.
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return void
     */
    public function setSystemLocale($request): void
    {
        if ($locale = $this->getSessionLocale($request)) {
            $this->setLocale($locale);
        } else {
            $this->setDefaultLocale();
        }
    }

    /**
     * Get the locale stored in the session, if the request has a session.
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return string|null
     */
    protected function getSessionLocale($request): ?string
    {
        if (!$request->hasSession()) {
            return null;
        }

        $locale = $request->session()->get('locale');

        return is_string($locale) && $locale !== '' ? $locale : null;
    }

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure                 $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $lang = $request->input('lang');

        if (is_string($lang) && $lang !== '') {
            $this->setLocale($lang);
        } elseif (auth()->check()) {
            $this->setUserLocale();
        } else {
            $this->setSystemLocale($request);
        }

        return $next($request);
    }
}
