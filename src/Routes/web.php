<?php

if (!config('language.route')) {
    return;
}

Route::group([
    'middleware' => ['web', 'language'],
    'as'         => 'language::',
    'prefix'     => config('language.prefix'),
], function () {
    $controller = config('language.controller');

    Route::get('/{locale}/back', $controller . '@back')->name('back');

    if (config('language.home')) {
        Route::get('/{locale}/home', $controller . '@home')->name('home');
    }
});

// Serve bundled flag images, so flags work without publishing assets
Route::get(config('language.prefix') . '/flags/{code}.png', 'Akaunting\Language\Controllers\Flag')
    ->where('code', '[A-Za-z]{2}')
    ->name('language::flag');
