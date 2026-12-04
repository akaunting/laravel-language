<?php

namespace Akaunting\Language\Controllers;

use Illuminate\Routing\Controller;

class Flag extends Controller
{
    /**
     * Serve a flag image bundled with the package.
     *
     * @param string $code
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     **/
    public function __invoke(string $code)
    {
        $path = realpath(__DIR__ . '/../Resources/assets/img/flags/' . strtolower($code) . '.png');

        abort_unless($path && is_file($path), 404);

        return response()->file($path, [
            'Content-Type'  => 'image/png',
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }
}
