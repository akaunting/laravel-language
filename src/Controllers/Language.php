<?php

namespace Akaunting\Language\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class Language extends Controller
{
    /**
     * Set locale if it's allowed.
     *
     * @param string                   $locale
     * @param \Illuminate\Http\Request $request
     *
     * @return void
     **/
    private function setLocale(string $locale, Request $request): void
    {
        // Check if is allowed and set default locale if not
        if (!language()->allowed($locale)) {
            $locale = config('app.locale');
        }

        $user = Auth::user();

        // Save to the user only if the users table has the locale column (migration published)
        if ($user instanceof \Illuminate\Database\Eloquent\Model && array_key_exists('locale', $user->getAttributes())) {
            $user->setAttribute('locale', $locale)->save();
        } else {
            $request->session()->put('locale', $locale);
        }
    }

    /**
     * Set locale and return home url.
     *
     * @param string                   $locale
     * @param \Illuminate\Http\Request $request
     *
     * @return \Illuminate\Http\RedirectResponse
     **/
    public function home(string $locale, Request $request): \Illuminate\Http\RedirectResponse
    {
        $this->setLocale($locale, $request);

        $url = config('language.url') ? url('/' . $locale) : url('/');

        return redirect($url);
    }

    /**
     * Set locale and return back.
     *
     * @param string                   $locale
     * @param \Illuminate\Http\Request $request
     *
     * @return \Illuminate\Http\RedirectResponse
     **/
    public function back(string $locale, Request $request): \Illuminate\Http\RedirectResponse
    {
        $this->setLocale($locale, $request);

        $url = config('language.back', 'session') === 'referer'
            ? $this->getUrlFromReferer($locale, $request)
            : $this->getUrlFromSession($locale, $request);

        // Never redirect to another site, or to a language route (it would switch the locale again or loop)
        if (!$url || !$this->isSafeUrl($url, $request) || $this->isLanguageRoute($url)) {
            $url = config('language.url') ? url('/' . $locale) : url('/');
        }

        return redirect($url);
    }

    /**
     * Get URL from session.
     *
     * @param string                   $locale
     * @param \Illuminate\Http\Request $request
     *
     * @return string
     */
    private function getUrlFromSession(string $locale, Request $request): string
    {
        $session = $request->session();

        if (config('language.url')) {
            $app_url = config('app.url');
            $previous_url = substr(str_replace($app_url, '', $session->previousUrl()), 7);

            if (strlen($previous_url) === 3) {
                $previous_url = substr($previous_url, 3);
            } else {
                $previous_url = substr($previous_url, strrpos($previous_url, '/') + 1);
            }

            $url = rtrim($app_url, '/') . '/' . $locale . '/' . ltrim($previous_url, '/');

            $session->setPreviousUrl($url);
        }

        return $session->previousUrl() ?? config('app.url');
    }

    /**
     * Get URL from referer.
     *
     * @param string                   $locale
     * @param \Illuminate\Http\Request $request
     *
     * @return string|null
     */
    private function getUrlFromReferer(string $locale, Request $request): ?string
    {
        $url = $request->headers->get('referer');

        if (config('language.url')) {
            $app_url = config('app.url');
            $url = substr(str_replace($app_url, '', $url), 7);

            if (strlen($url) === 3) {
                $url = substr($url, 3);
            } else {
                $url = substr($url, strrpos($url, '/') + 1);
            }

            $url = rtrim($app_url, '/') . '/' . $locale . '/' . ltrim($url, '/');
        }

        return $url;
    }

    /**
     * Check if the url points to one of the language routes.
     *
     * @param string $url
     *
     * @return bool
     */
    private function isLanguageRoute(string $url): bool
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $prefix = trim((string) config('language.prefix'), '/');

        if ($prefix !== '' && strpos($path . '/', $prefix . '/') !== 0) {
            return false;
        }

        $segments = explode('/', $prefix === '' ? $path : substr($path, strlen($prefix)));
        $segments = array_values(array_filter($segments, 'strlen'));

        return count($segments) === 2 && in_array($segments[1], ['back', 'home'], true);
    }

    /**
     * Check if the url stays on this application.
     *
     * @param string                   $url
     * @param \Illuminate\Http\Request $request
     *
     * @return bool
     */
    private function isSafeUrl(string $url, Request $request): bool
    {
        $parts = parse_url($url);

        if ($parts === false) {
            return false;
        }

        // Relative path like /products, but not protocol relative //evil.com
        if (!isset($parts['host'])) {
            return !isset($parts['scheme']) && strpos($url, '//') !== 0 && strpos($url, '\\') === false;
        }

        if (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $hosts = array_filter([
            $request->getHost(),
            parse_url((string) config('app.url'), PHP_URL_HOST),
        ]);

        return in_array(strtolower($parts['host']), array_map('strtolower', $hosts), true);
    }
}
