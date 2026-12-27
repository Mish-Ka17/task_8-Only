<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

abstract class Controller
{
    //Подключить view-шку
    protected function render(
        string $view,
        array $data = []
    ): void {
        $viewPath = dirname(__DIR__) . '/Views/' . $view . '.php';

        $layoutPath = dirname(__DIR__) . '/Views/layouts/main.php';

        if (!is_file($viewPath)) {
            throw new RuntimeException(
                "Представление не найдено: {$view}"
            );
        }

        extract($data, EXTR_SKIP);

        ob_start();

        require $viewPath;

        $content = ob_get_clean();

        require $layoutPath;
    }
}
