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
            ? $request->headers->get('referer')
            : $request->session()->previousUrl();

        // Never redirect to another site, or to a language route (it would switch the locale again or loop)
        if (!$url || !$this->isSafeUrl($url, $request) || $this->isLanguageRoute($url)) {
            return redirect(config('language.url') ? url('/' . $locale) : url('/'));
        }

        return redirect(config('language.url') ? $this->localizeUrl($url, $locale) : $url);
    }

    /**
     * Put the locale as the first path segment of the url, replacing an existing locale.
     *
     * http://site.com/tr/products/5?page=2 => http://site.com/en/products/5?page=2
     * http://site.com/products/5           => http://site.com/en/products/5
     *
     * @param string $url
     * @param string $locale
     *
     * @return string
     */
    private function localizeUrl(string $url, string $locale): string
    {
        $parts = parse_url($url);

        if ($parts === false) {
            return $url;
        }

        $segments = array_values(array_filter(explode('/', $parts['path'] ?? ''), 'strlen'));

        if (isset($segments[0]) && language()->allowed($segments[0])) {
            $segments[0] = $locale;
        } else {
            array_unshift($segments, $locale);
        }

        $result = '';

        if (isset($parts['host'])) {
            $result .= (isset($parts['scheme']) ? $parts['scheme'] . ':' : '') . '//';
            $result .= isset($parts['user']) ? $parts['user'] . (isset($parts['pass']) ? ':' . $parts['pass'] : '') . '@' : '';
            $result .= $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        }

        $result .= '/' . implode('/', $segments);
        $result .= isset($parts['query']) ? '?' . $parts['query'] : '';
        $result .= isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

        return $result;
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
