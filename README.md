# Language switcher package for Laravel

![Downloads](https://img.shields.io/packagist/dt/akaunting/laravel-language)
![Tests](https://github.com/akaunting/laravel-language/workflows/Tests/badge.svg)
[![StyleCI](https://github.styleci.io/repos/102290249/shield?style=flat&branch=master)](https://styleci.io/repos/102290249)
[![Quality](https://img.shields.io/scrutinizer/quality/g/akaunting/laravel-language?label=quality)](https://scrutinizer-ci.com/g/akaunting/laravel-language)
[![License](https://img.shields.io/github/license/akaunting/laravel-language)](LICENSE.md)

This package allows switching locale easily on Laravel projects. It's so simple to use, once it's installed, your App locale will change only by passing routes into SetLanguage middleware.

## Version Compatibility

| Laravel | PHP       | Package |
|---------|-----------|---------|
| 5.8     | 7.2 - 7.4 | ^2.0    |
| 6.x     | 7.2 - 8.0 | ^2.0    |
| 7.x     | 7.2 - 8.0 | ^2.0    |
| 8.x     | 7.3 - 8.1 | ^2.0    |
| 9.x     | 8.0 - 8.2 | ^2.0    |
| 10.x    | 8.1 - 8.3 | ^2.0    |
| 11.x    | 8.2 - 8.4 | ^2.0    |
| 12.x    | 8.2 - 8.5 | ^2.0    |
| 13.x    | 8.3 - 8.5 | ^2.1    |

**Top features:**

- Change automatically app locale depending on user browser configuration
- Language flags built-in for easy implementation
- Get language name like 'English' or 'Español' from codes such as 'en' or 'es'
- Option to choose short (en) or long (en-GB) language code
- Store locale on users table
- Restrict users to set languages you don't have translations
- Helper functions for clean, simple and easy to read API
- Supports Carbon and Date packages

## Getting Started

### 1. Install

Run the following command:

```
composer require akaunting/laravel-language
```

### 2. Register (Optional - Laravel 5.5+ Auto-Discovery)

> **Note**: Laravel 5.5+ automatically discovers the package. Manual registration is only needed for older versions.

For Laravel < 5.5, register the service provider in `config/app.php`:

```php
Akaunting\Language\Provider::class,
```

Add alias if you want to use the facade:

```php
'Language' => Akaunting\Language\Facade::class,
```

### 3. Publish

Publish config, migration and blade files.

```bash
php artisan vendor:publish --tag=language
```

**Optional:** Publish flag images for customization (only if you want to replace flag images):

```bash
php artisan vendor:publish --tag=language-flags
```

This will copy flag images to `public/vendor/language/flags/` where you can replace them with your custom flags. The package will automatically use your custom flags if they exist, otherwise the default package flags are served from the `languages/flags/{code}.png` route, so no publishing is required.

### 4. Migrate


Add locale column to users table:

```
php artisan migrate
```


### 5. Configure

Default values can be modified also on `config/language.php`

#### Keys

- route: Makes route available
- carbon: Sets briannesbitt/carbon translator language
- date: Sets jenssegers/date translator language
- home: Make home route available
- url: Add the language code as the first segment of the redirected url (`/tr/products` becomes `/en/products`)
- back: Where the back route returns to, `session` (previous url) or `referer`. Only urls of the application are followed, anything else redirects home
- auto: Sets language automatically depending on user's browser config. The first browser language (by `Accept-Language` priority) that is in `allowed` is used, otherwise `app.locale`
- prefix: Prefix of routes URI to set locale
- middleware: default middleware to set locale
- controller: default controller to handle locale
- flags: Settings such as width, class etc for flags
- mode: The language code and name mode
- allowed: Allowed language codes
- all: Available language names and codes

## Usage

### Middleware

All routes in which you want to set language should be under the `language`
middleware to set at each request to App locale.

```php
Route::group(['middleware' => 'language'], function () {

    // Here your routes

});
```

The middleware also works without a session (e.g. API routes): it then uses the `lang` parameter, the user's locale or the browser language.

Locale order: `?lang=` parameter, then the logged-in user's `locale` column, then the session, then the browser language (`auto`), then `app.locale`. If the `users` table has no `locale` column, the selected locale is kept in the session.

### URL

- Via URL with return home: /languages/{locale}/home
- Via URL with return back: /languages/{locale}/back

**Tip:** */languages prefix can be changed from ```config/language.php```*

## Methods

### language()->allowed()

Returns an array with ```[$code => $name]``` for all allowed
languages of config. Example usage on blade:

```php
@foreach (language()->allowed() as $code => $name)
    <a href="{{ language()->back($code) }}">{{ $name }}</a>
@endforeach
```

### language()->flags()

Returns an output with flags for all allowed languages of config.
Output can be changed from ```resources/views/vendor/language``` folder

### language()->flag()

Returns the flag of the current locale.
Output can be changed from ```resources/views/vendor/language``` folder

### language()->names($codes = null)

Get an array like ```[$code => $name]``` from an array of only $codes.


### language()->codes($langs = null)

Get an array like ```[$name => $code]``` from an array of only $langs.

### language()->back($code)

Returns the URL to set up language and return back: ```back()```

Also if you prefer to use directly route() function you can use it
as following code:

```php
{{ route('language::back', ['locale' => $code]) }}
```

### language()->home($code)

Returns the URL to set language and return to home: ```url('/')```

Also if you prefer to use directly route() function you can use it
as following code:

```php
{{ route('language::home', ['locale' => $code]) }}
```

### language()->getName($code = 'default')

Returns the language name of ```$code``` if specified or the current
language set if not.

**Tip:** *Use app()->getLocale() to get the current locale*

### language()->getCode($name = 'default')

Returns the language code of ```$name``` if specified or the current
language set if not.

## Changelog

Please see [Releases](../../releases) for more information what has changed recently.

## Contributing

Pull requests are more than welcome. You must follow the PSR coding standards.

## Security

If you discover any security related issues, please email security@akaunting.com instead of using the issue tracker.

## Credits

- [Cüneyt Şentürk](https://github.com/cuneytsenturk)
- [Denis Duliçi](https://github.com/denisdulici)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [LICENSE](LICENSE.md) for more information.
