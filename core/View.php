<?php
declare(strict_types=1);

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'layouts/main'): void
    {
        extract($data, EXTR_SKIP);

        ob_start();
        $viewFile = ROOT_PATH . '/views/' . $template . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$template}");
        }
        require $viewFile;
        $content = ob_get_clean();

        if ($layout !== '') {
            $layoutFile = ROOT_PATH . '/views/' . $layout . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException("Layout not found: {$layout}");
            }
            require $layoutFile;
        } else {
            echo $content;
        }
    }
}
