<?php
declare(strict_types=1);

namespace App\Services;

use Arhitector\Yandex\Disk;
use RuntimeException;

class YandexDiskService
{
    private Disk $disk;

    public function __construct(string $token)
    {
        if (empty($token)) {
            throw new RuntimeException(
                'Не указан OAuth-токен Яндекс Диска.'
            );
        }

        $this->disk = new Disk($token);
    }

    //Получить информацию о диске
    public function getDiskInfo(): array
    {
        return $this->disk->toArray();
    }

    //Получить информацию о папке и её содержимом
    public function getFolderContents(
        string $path = '/',
        int $limit = 100,
        int $offset = 0
    ): array {
        $resource = $this->disk->getResource(
            $path,
            $limit,
            $offset
        );



// echo '<pre>';
// var_dump($resource->toArray());
// echo '</pre>';
// exit;


        if (!$resource->has()) {
            throw new RuntimeException(
                "Папка не найдена: {$path}"
            );
        }

        // Получаем коллекцию объектов Closed.
        $collection = $resource->items;

        $items = [];

        // Перебираем элементы коллекции.
        foreach ($collection as $item) {

            // Получаем массив данных отдельного ресурса.
            $itemData = $item->toArray();

            // Приводим путь к единому формату.
            $itemPath = $itemData['path'] ?? '';

            if (str_starts_with($itemPath, 'disk:/')) {
                $itemPath = '/' . substr($itemPath, 6);
            }

            $items[] = [
                'name' => $itemData['name'] ?? '',
                'path' => $itemPath,
                'type' => $itemData['type'] ?? '',
                'size' => (int) ($itemData['size'] ?? 0),
                'modified' => $itemData['modified'] ?? null,
                'mime_type' => $itemData['mime_type'] ?? '',
            ];
        }

        $data = $resource->toArray();

        return [
            'items' => $items,
            'total' => (int) ($data['total'] ?? count($items)),
            'path' => $path,
        ];
    }

// public function getFolderContents(
//     string $path = '/',
//     int $limit = 100,
//     int $offset = 0
//     ): array {
//     $resource = $this->disk->getResource(
//         $path,
//         $limit,
//         $offset
//     );

//     if (!$resource->has()) {
//         throw new RuntimeException(
//             "Папка не найдена: {$path}"
//         );
//     }

//     $data = $resource->toArray();  
//     return $data;
//     }


//продолжение метода
    // var_dump($data); return'';}

//     $items = $data['_embedded']['items'] ?? [];

//     return [
//         'items' => array_map(
//             static function (array $item): array {
//                 return [
//                     'name' => $item['name'] ?? '',
//                     'path' => $item['path'] ?? '',
//                     'type' => $item['type'] ?? '',
//                     'size' => (int) ($item['size'] ?? 0),
//                     'modified' => $item['modified'] ?? null,
//                     'mime_type' => $item['mime_type'] ?? '',
//                 ];
//             },
//             $items
//         ),

//         'total' => $data['_embedded']['total'] ?? count($items),

//         'path' => $data['path'] ?? $path,
//     ];
// }





    // public function getFolderContents(
    //     string $path = '/',
    //     int $limit = 100,
    //     int $offset = 0
    // ): array {
    //     $resource = $this->disk->getResource(
    //         $path,
    //         $limit,
    //         $offset
    //     );

    //     if (!$resource->has()) {
    //         throw new RuntimeException(
    //             "Папка не найдена: {$path}"
    //         );
    //     }

    //     return $resource->toArray();
    // }



    //Получить информацию об отдельном файле или папке
    public function getResourceInfo(string $path): array
    {
        $resource = $this->disk->getResource($path);

        if (!$resource->has()) {
            throw new RuntimeException(
                "Ресурс не найден: {$path}"
            );
        }
        //var_dump($resource->toArray());
        return $resource->toArray();
    }


    //Создать папку на Яндекс Диске

//Создание папки на Яндекс Диске  @param string $path Полный путь к новой папке
 public function createFolder(string $path): void
{
    // Проверяем путь.
    $path = trim($path);

    if ($path === '') {
        throw new \InvalidArgumentException(
            'Не указан путь к новой папке.'
        );
    }

    // Убираем префикс библиотеки.
    if (str_starts_with($path, 'disk:/')) {
        $path = '/' . substr($path, 6);
    }

    // Нормализуем путь.
    $path = '/' . trim($path, '/');

    // Запрещаем создание корневой папки.
    if ($path === '/') {
        throw new \InvalidArgumentException(
            'Не указано имя новой папки.'
        );
    }

    // Проверяем корректность пути.
    if (
        str_contains($path, "\0") ||
        str_contains($path, '\\') ||
        preg_match('~(^|/)\.\.?(/|$)~', $path)
    ) {
        throw new \InvalidArgumentException(
            'Некорректный путь к новой папке.'
        );
    }

    // Получаем объект нового ресурса.
    $resource = $this->disk->getResource($path);

    // Создаём папку.
    $resource->create();
}
/******************************************** */
//Загрузка файла на Яндекс.Диск
public function uploadFile(
    string $localPath,
    string $remotePath,
    bool $overwrite = false
): mixed {
    if (!is_file($localPath) || !is_readable($localPath)) {
        throw new RuntimeException('Локальный файл не найден или недоступен для чтения.');
    }

    $resource = $this->disk->getResource($remotePath);

    return $resource->upload($localPath, $overwrite);
}

/**
 * Перемещение файла или папки в корзину.
 */
public function deleteResource(string $path): mixed
{
    $resource = $this->disk->getResource($path);

    if (!$resource->has()) {
        throw new RuntimeException("Ресурс не найден: {$path}");
    }

    // Без true — удаление в корзину.
    return $resource->delete();
}

// Скачивание ресурса во временный поток
// @return resource
public function downloadResource(string $path)
{
    $resource = $this->disk->getResource($path);

    if (!$resource->has()) {
        throw new RuntimeException("Ресурс не найден: {$path}");
    }

    if (!$resource->isFile()) {
        throw new RuntimeException('Нельзя просмотреть папку как файл.');
    }

    $stream = fopen('php://temp', 'w+b');

    if ($stream === false) {
        throw new RuntimeException('Не удалось создать временный поток.');
    }

    try {
        $resource->download($stream);
        rewind($stream);

        return $stream;
    } catch (\Throwable $exception) {
        fclose($stream);
        throw $exception;
    }
}

//Чтение содержимого текстового файла
public function readTextFile(string $path): string
{
    $stream = $this->downloadResource($path);

    try {
        $content = stream_get_contents($stream);

        if ($content === false) {
            throw new RuntimeException(
                'Не удалось прочитать содержимое файла.'
            );
        }

        return $content;
    } finally {
        if (is_resource($stream)) {
            fclose($stream);
        }
    }
}

//Сохранение содержимого текстового файла
public function saveTextFile(
    string $path,
    string $content
): void {
    $stream = fopen('php://temp', 'r+');

    if ($stream === false) {
        throw new RuntimeException(
            'Не удалось создать временный поток.'
        );
    }

    try {
        if (fwrite($stream, $content) === false) {
            throw new RuntimeException(
                'Не удалось записать содержимое файла.'
            );
        }

        rewind($stream);

        $resource = $this->disk->getResource($path);

        if (!$resource->has()) {
            throw new RuntimeException(
                'Файл не найден на Яндекс Диске.'
            );
        }

        // Перезаписываем существующий файл.
        $resource->upload($stream, true);

    } finally {
        fclose($stream);
    }
}

//Проверка возможности редактирования текстового файла
public function isEditableTextFile(string $path): bool
{
    $allowedExtensions = [
        'txt',
        'md',
        'html',
        'css',
        'js',
        'json',
        'xml',
        'csv',
        'php',
    ];

    $extension = strtolower(
        pathinfo($path, PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowedExtensions, true)) {
        return false;
    }

    $resource = $this->disk->getResource($path);

    if (!$resource->has()) {
        return false;
    }

    $info = $resource->toArray();

    return ($info['type'] ?? '') === 'file';
}

// Проверка размера текстового файла
public function checkTextFileSize(
    string $path,
    int $maxSize = 1048576
): bool {
    $info = $this->getResourceInfo($path);

    return (int) ($info['size'] ?? 0) <= $maxSize;
}

//хлебные крошки
public function getBreadcrumbs(string $path): array
{
    $path = trim($path, '/');

    if ($path === '') {
        return [
            [
                'name' => 'Мой диск',
                'path' => '/',
            ],
        ];
    }

    $breadcrumbs = [
        [
            'name' => 'Мой диск',
            'path' => '/',
        ],
    ];

    $currentPath = '';

    foreach (explode('/', $path) as $segment) {
        $currentPath .= '/' . $segment;

        $breadcrumbs[] = [
            'name' => $segment,
            'path' => $currentPath,
        ];
    }

    return $breadcrumbs;
}

}
