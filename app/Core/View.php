<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'layouts/app'): string
    {
        $viewRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR;
        $templatePath = $viewRoot . str_replace('/', DIRECTORY_SEPARATOR, $template) . '.php';
        $layoutPath = $viewRoot . str_replace('/', DIRECTORY_SEPARATOR, $layout) . '.php';

        if (!is_file($templatePath) || !is_file($layoutPath)) {
            throw new RuntimeException("Vue introuvable : {$template}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        ob_start();
        require $layoutPath;

        return (string) ob_get_clean();
    }
}
