<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Engine;

final class PhpView
{
    /** @param array<string, mixed> $data */
    public static function render(Engine $app, string $name, array $data = []): string
    {
        $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name) . '.php';
        if (!is_file($file)) {
            $app->halt(500, 'Vue introuvable.');
            return '';
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $html = (string) ob_get_clean();
        $app->response()->write($html);
        return $html;
    }
}
