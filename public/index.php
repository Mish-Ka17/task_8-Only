<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// var_dump(session_status()); exit;
use App\Core\Router;
use App\Controllers\DiskController;
use App\Services\YandexDiskService;

require_once dirname(__DIR__) . '/vendor/autoload.php'; 

$config = require dirname(__DIR__) . '/config/yandex.local.php';

try {
    // Создаём сервис Яндекс Диска (на основе библиотеки Arhitector/yandex)
    $diskService = new YandexDiskService($config['token']);

//     $path = '/test.txt';

// $content = $diskService->readTextFile($path);

// var_dump($content); exit;

// $path = '/test.txt';

// $newContent = 'Проверка редактирования файла!';

// $diskService->saveTextFile($path, $newContent);

// $content = $diskService->readTextFile($path);

// var_dump($content);
// exit;

    // Создаём контроллер: взаимодействут с библиотекой Arhitector/yandex через сервис YandexDiskService
    $diskController = new DiskController($diskService);

    //маршрутизатор
    $router = new Router();

    //Подключение маршрутов
    $routes = require dirname(__DIR__) . '/routes/web.php';

    $routes($router, $diskController);

    //обработка запроса
    $router->dispatch();

} 
catch (\Throwable $exception) {
    http_response_code(500);

    error_log(
        $exception->getMessage() . PHP_EOL .
        $exception->getFile() . ':' . $exception->getLine() . PHP_EOL .
        $exception->getTraceAsString()
    );

    echo '<h2>Внутренняя ошибка приложения</h2>';

    echo '<pre>';
    echo htmlspecialchars(
        $exception->getMessage() . PHP_EOL .
        $exception->getFile() . ':' . $exception->getLine(),
        ENT_QUOTES,
        'UTF-8'
    );
    echo '</pre>';
}