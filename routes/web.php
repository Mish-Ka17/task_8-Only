<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\DiskController;

return static function (
    Router $router,
    DiskController $diskController
): void {

    $router->get('/', [$diskController, 'index']);

    $router->get('/disk', [$diskController, 'index']);

    $router->post('/disk/upload', [$diskController, 'upload']);
    $router->post('/disk/delete', [$diskController, 'delete']);

    $router->get('/disk/preview', [$diskController, 'preview']);
    $router->get('/disk/download', [$diskController, 'download']);

    $router->post('/disk/create-folder', [$diskController, 'createFolder']);

    // $router->post('/disk/edit-file', [$diskController, 'editFile']);
    // Редактирование текстового файла
    $router->get('/disk/edit', [$diskController, 'edit']);

    // Сохранение изменений текстового файла
    $router->post('/disk/save', [$diskController, 'save']);

};
