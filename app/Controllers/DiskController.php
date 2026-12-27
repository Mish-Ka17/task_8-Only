<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\YandexDiskService;
use InvalidArgumentException;
use Throwable;
use App\Core\Csrf;

class DiskController extends Controller
{
    public function __construct(
        private YandexDiskService $diskService
    ) {
    }

    public function index(): void
    {// Запрещаем кэширование страницы файлового менеджера.
// header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
// header('Pragma: no-cache');
// header('Expires: 0');
        try {
            // Получаем путь к текущей папке.
$path = (string) ($_GET['path'] ?? '/');

// Убираем префикс библиотеки, если он присутствует
if (str_starts_with($path, 'disk:/')) {
    $path = '/' . substr($path, 6);
}

// Нормализуем путь
$path = '/' . trim($path, '/');

if ($path === '/') {
    $path = '/';
}

            // Проверяем путь.
error_log('INDEX PATH: ' . var_export($path, true));
            if (
                str_contains($path, "\0") ||
                str_contains($path, '\\') ||
                preg_match('~(^|/)\.\.?(/|$)~', $path)
            ) {
                throw new InvalidArgumentException(
                    'Некорректный путь к папке.'
                );
            }

            // Параметры пагинации.
            $limit = 50;

            $page = max(1, (int) ($_GET['page'] ?? 1));

            $offset = ($page - 1) * $limit;

            // Получаем информацию о диске.
            $diskInfo = $this->diskService->getDiskInfo();

            // Получаем содержимое текущей папки.
            $folderContents = $this->diskService
                ->getFolderContents($path, $limit, $offset);

            // Формируем хлебные крошки.
            $breadcrumbs = $this->diskService
                ->getBreadcrumbs($path);

            $total = (int) $folderContents['total'];

            $this->render('disk/index', [
                'title' => 'Мой диск',
                'diskInfo' => $diskInfo,
                'folderContents' => $folderContents,
                'breadcrumbs' => $breadcrumbs,
                'currentPath' => $path,
                'page' => $page,
                'limit' => $limit,
                'totalPages' => max(1, (int) ceil($total / $limit)),
                'error' => null,
            ]);

        } catch (Throwable $exception) {
            $this->render('disk/index', [
                'title' => 'Мой диск',
                'diskInfo' => [],
                'folderContents' => [
                    'items' => [],
                    'total' => 0,
                    'path' => '/',
                ],
                'breadcrumbs' => [],
                'currentPath' => '/',
                'page' => 1,
                'limit' => 50,
                'totalPages' => 1,
                'error' => $exception->getMessage(),
            ]);
        }
    }

/**
 * Загрузка файла на Яндекс.Диск.
 */
public function upload(): void
{
    try {
        if (
            !isset($_FILES['file']) ||
            $_FILES['file']['error'] !== UPLOAD_ERR_OK
        ) {
            throw new \RuntimeException('Ошибка загрузки файла.');
        }

        $path = $_POST['path'] ?? '/';

        $fileName = basename($_FILES['file']['name']);

        $remotePath = rtrim($path, '/') . '/' . $fileName;

        $this->diskService->uploadFile(
            $_FILES['file']['tmp_name'],
            $remotePath
        );

        header('Location: /disk?path=' . urlencode($path));
        exit;

    } catch (\Throwable $exception) {
         error_log($exception->getMessage());

        http_response_code(500);
        echo 'Не удалось загрузить файл.';
    }

}


/**
 * Удаление файла или папки с Яндекс.Диска.
 */
public function delete(): void
{
// var_dump($_POST['path'] ?? null);
// exit;
    try {
        $path = (string) ($_POST['path'] ?? '');

        if ($path === '') {
            throw new \RuntimeException(
                'Не указан путь к ресурсу.'
            );
        }

        // Убираем префикс библиотеки.
        if (str_starts_with($path, 'disk:/')) {
            $path = '/' . substr($path, 6);
        }

        // Нормализуем путь.
        $path = '/' . trim($path, '/');

        if ($path === '/') {
            throw new \InvalidArgumentException(
                'Удаление корневой папки запрещено.'
            );
        }

        // Проверяем путь.
        if (
            str_contains($path, "\0") ||
            str_contains($path, '\\') ||
            preg_match('~(^|/)\.\.?(/|$)~', $path)
        ) {
            throw new \InvalidArgumentException(
                'Некорректный путь к ресурсу.'
            );
        }

        // Удаляем ресурс.
        $this->diskService->deleteResource($path);


        // $result = $this->diskService->deleteResource($path);

// echo '<pre>';
// var_dump($result->toArray());
// echo '</pre>';
//exit;

// Возвращаемся в родительскую папку.

// Определяем родительскую папку.
//$parentPath = dirname($path);

// Находим последний разделитель в пути.
$lastSlash = strrpos($path, '/');

// Определяем родительскую папку.
$parentPath = ($lastSlash === 0)
    ? '/'
    : substr($path, 0, $lastSlash);



// Для элементов корневой папки возвращаемся в корень.
// if ($parentPath === '/' || $parentPath === '.') {
//     $parentPath = '/';
// }

// Перенаправляем пользователя.
//error_log('DELETE REDIRECT PATH: ' . var_export($parentPath, true)); 
header(
    'Location: /disk?' . http_build_query([
        'path' => $parentPath,
    ])
);

exit;

        // $parentPath = dirname($path);

        // if ($parentPath === '.') {
        //     $parentPath = '/';
        // }

        // header(
        //     'Location: /disk?' . http_build_query([
        //         'path' => $parentPath,
        //     ])
        // );

        // exit;

    } catch (\Throwable $exception) {
        error_log(
            'DELETE ERROR: ' . $exception->getMessage()
        );

        http_response_code(500);

        echo 'Не удалось удалить файл или папку.';
    }
}

// Просмотр файла в браузере
public function preview(): void
{
    $this->sendFile(false);
}

/**
 * Скачивание файла.
 */
public function download(): void
{
    $this->sendFile(true);
}

//Передача файла браузеру
private function sendFile(bool $download): void
{
    try {
        $path = $_GET['path'] ?? '';

        if ($path === '') {
            throw new \RuntimeException('Не указан путь к файлу.');
        }

        $info = $this->diskService->getResourceInfo($path);

        $stream = $this->diskService->downloadResource($path);

        $fileName = basename($path);

        $mimeType = $info['mime_type'] ?? 'application/octet-stream';

        header('Content-Type: ' . $mimeType);

        header(
            'Content-Disposition: ' .
            ($download ? 'attachment' : 'inline') .
            '; filename="' . rawurlencode($fileName) . '"'
        );

        fpassthru($stream);
        fclose($stream);

        exit;

    } catch (\Throwable $exception) {
        error_log($exception->getMessage());

        http_response_code(500);
        echo 'Не удалось получить файл.';
    }
}

//создание папки
public function createFolder(): void
{
    try {
        // Получаем имя новой папки.
        $folderName = trim(
            (string) ($_POST['folder_name'] ?? '')
        );

        // Получаем текущую директорию.
        $currentPath = trim(
            (string) ($_POST['path'] ?? '/')
        );

        if ($folderName === '') {
            throw new \InvalidArgumentException(
                'Укажите имя новой папки.'
            );
        }

        // Имя должно обозначать один элемент пути.
        if (
            $folderName === '.' ||
            $folderName === '..' ||
            str_contains($folderName, '/') ||
            str_contains($folderName, '\\') ||
            str_contains($folderName, "\0")
        ) {
            throw new \InvalidArgumentException(
                'Некорректное имя папки.'
            );
        }

        // Нормализуем текущий путь.
        if (str_starts_with($currentPath, 'disk:/')) {
            $currentPath = '/' . substr($currentPath, 6);
        }

        $currentPath = '/' . trim($currentPath, '/');

        if ($currentPath === '/') {
            $currentPath = '/';
        }

        // Проверяем текущий путь.
        if (
            str_contains($currentPath, "\0") ||
            str_contains($currentPath, '\\') ||
            preg_match('~(^|/)\.\.?(/|$)~', $currentPath)
        ) {
            throw new \InvalidArgumentException(
                'Некорректный путь к папке.'
            );
        }

        // Формируем полный путь новой папки.
        $newFolderPath = rtrim($currentPath, '/')
            . '/'
            . $folderName;

        // Создаём папку через сервис.
        $this->diskService->createFolder($newFolderPath);

        // Возвращаемся в текущую директорию.
        header(
            'Location: /disk?' . http_build_query([
                'path' => $currentPath,
            ]),
            true,
            303
        );

        exit;

    } catch (\Throwable $exception) {
        error_log(
            'CREATE FOLDER ERROR: ' . $exception->getMessage()
        );

        http_response_code(500);

        echo 'Не удалось создать папку: '
            . htmlspecialchars(
                $exception->getMessage(),
                ENT_QUOTES,
                'UTF-8'
            );
    }
}

public function edit(): void
{
    try {
        $path = (string) ($_GET['path'] ?? '');

        if ($path === '' || str_contains($path, "\0")
            || str_contains($path, '\\')
            || preg_match('~(^|/)\.\.?(/|$)~', $path)
        ) {
            throw new InvalidArgumentException(
                'Некорректный путь к файлу.'
            );
        }
if (!$this->diskService->isEditableTextFile($path)) {
    throw new RuntimeException(
        'Этот файл нельзя редактировать.'
    );
}
if (!$this->diskService->checkTextFileSize($path)) {
    throw new RuntimeException(
        'Размер файла превышает допустимый предел 1 МБ.'
    );
}
        $content = $this->diskService->readTextFile($path);

        $this->render('disk/edit', [
            'title' => 'Редактирование файла',
            'path' => $path,
            'content' => $content,
            'error' => null,
        ]);

    } catch (Throwable $exception) {
        $this->render('disk/edit', [
            'title' => 'Редактирование файла',
            'path' => '',
            'content' => '',
            'error' => $exception->getMessage(),
        ]);
    }
}

public function save(): void
{
    try {
        // Проверяем CSRF-токен.
        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            http_response_code(403);

            throw new RuntimeException(
                'Ошибка проверки CSRF-токена.'
            );
        }

        // Временная проверка CSRF-защиты.
// if (!Csrf::validate('invalid-token')) {
//     echo 'CSRF-защита работает: запрос отклонён.';
//     exit;
// }

        $path = (string) ($_POST['path'] ?? '');
        $content = (string) ($_POST['content'] ?? '');

        // Максимальный размер содержимого — 1 МБ.
if (strlen($content) > 1048576) {
    throw new RuntimeException(
        'Размер содержимого превышает допустимый предел 1 МБ.'
    );
}

        if ($path === '' || str_contains($path, "\0")
            || str_contains($path, '\\')
            || preg_match('~(^|/)\.\.?(/|$)~', $path)
        ) {
            throw new InvalidArgumentException(
                'Некорректный путь к файлу.'
            );
        }

if (!$this->diskService->isEditableTextFile($path)) {
    throw new RuntimeException(
        'Этот файл нельзя редактировать.'
    );
}
if (!$this->diskService->checkTextFileSize($path)) {
    throw new RuntimeException(
        'Размер файла превышает допустимый предел 1 МБ.'
    );
}
        $this->diskService->saveTextFile($path, $content);

        $lastSlash = strrpos($path, '/');
        $parentPath = ($lastSlash === 0)
            ? '/'
            : substr($path, 0, $lastSlash);

        header(
            'Location: /disk?' . http_build_query([
                'path' => $parentPath,
            ]),
            true,
            303
        );
        exit;

    } catch (Throwable $exception) {
        error_log($exception->getMessage());

        http_response_code(500);
        echo htmlspecialchars(
            $exception->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

}
