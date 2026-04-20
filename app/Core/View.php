<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function make(string $template, array $data = []): Response
    {
        $templatePath = base_path('app/Views/' . $template . '.php');
        if (!is_file($templatePath)) {
            return new Response('View not found: ' . $template, 500);
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        $layout = $data['layout'] ?? 'layouts/main';
        $layoutPath = base_path('app/Views/' . $layout . '.php');

        if (!is_file($layoutPath)) {
            return new Response($content);
        }

        ob_start();
        require $layoutPath;
        $final = (string) ob_get_clean();

        return new Response($final);
    }
}
