<section class="disk-page">

    <h1>Мой диск</h1>

    <?php if ($error !== null): ?>

        <div class="alert alert-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php else: ?>

        <?php
        $formatSize = static function (int $bytes): string {
            if ($bytes === 0) {
                return '—';
            }

            $units = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];

            $size = (float) $bytes;
            $unit = 0;

            while ($size >= 1024 && $unit < count($units) - 1) {
                $size /= 1024;
                $unit++;
            }

            return round($size, 2) . ' ' . $units[$unit];
        };
        ?>

        <!-- Информация о диске -->
        <?php
        $totalSpace = (int) ($diskInfo['total_space'] ?? 0);
        $usedSpace = (int) ($diskInfo['used_space'] ?? 0);

        $freeSpace = max(0, $totalSpace - $usedSpace);

        $usedPercent = $totalSpace > 0
            ? min(100, round($usedSpace / $totalSpace * 100))
            : 0;
        ?>

        <section class="disk-info">

            <h2>Место на диске</h2>

            <div class="storage-progress">
                <div
                    class="storage-progress-bar"
                    style="width: <?= $usedPercent ?>%"
                ></div>
            </div>

            <p>
                Занято: <?= $formatSize($usedSpace) ?>
                из <?= $formatSize($totalSpace) ?>
            </p>

            <p>
                Свободно: <?= $formatSize($freeSpace) ?>
            </p>

        </section>

        <!-- Хлебные крошки -->
        <nav class="breadcrumbs">

            <?php foreach ($breadcrumbs as $index => $breadcrumb): ?>

                <?php if ($index > 0): ?>
                    <span class="breadcrumb-separator">/</span>
                <?php endif; ?>

                <a href="/disk?<?= htmlspecialchars(
                    http_build_query(['path' => $breadcrumb['path']]),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>">
                    <?= htmlspecialchars(
                        $breadcrumb['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </a>

            <?php endforeach; ?>

        </nav>

        <!-- Таблица файлов -->
        <section class="disk-content">

            <div class="disk-toolbar">
                <h2>Файлы и папки</h2>

                <span>
                    Всего: <?= (int) $folderContents['total'] ?>
                </span>
            </div>

<section class="upload-section">
    <h3>Загрузить файл</h3>

    <form
        action="/disk/upload"
        method="POST"
        enctype="multipart/form-data"
    >
        <input
            type="hidden"
            name="path"
            value="<?= htmlspecialchars($currentPath ?? '/', ENT_QUOTES, 'UTF-8') ?>"
        >

        <input
            type="file"
            name="file"
            required
        >

        <button type="submit">
            Загрузить
        </button>
    </form>

<form
    action="/disk/create-folder"
    method="POST"
    class="create-folder-form"
>
<h3>Создать папку</h3>
    <input
        type="hidden"
        name="path"
        value="<?= htmlspecialchars(
            $currentPath ?? '/',
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
    >

    <input
        type="text"
        name="folder_name"
        placeholder="Название новой папки"
        required
        maxlength="255"
    >

    <button type="submit">
        Создать папку
    </button>
</form>

</section>
            <table class="files-table">

                <thead>
                    <tr>
                        <th>Название</th>
                        <th>Тип</th>
                        <th>Размер</th>
                        <th>Изменён</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (empty($folderContents['items'])): ?>

                    <tr>
                        <td colspan="4" class="empty-message">
                            Эта папка пуста
                        </td>
                    </tr>

                <?php else: ?>

<?php
$editableExtensions = [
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
?>
                    <?php foreach ($folderContents['items'] as $item): ?>

                        <?php
                        $isDirectory = $item['type'] === 'dir';

                        $name = htmlspecialchars(
                            $item['name'],
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>

                        <tr>

                            <td class="file-name">

                                <?php if ($isDirectory): ?>

                                    <a href="/disk?<?= htmlspecialchars(
                                        http_build_query([
                                            'path' => $item['path']
                                        ]),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">
                                        <span class="file-icon">📁</span>
                                        <?= $name ?>
                                    </a>

                                <?php else: ?>

                                    <span class="file-icon">📄</span>
                                    <?= $name ?>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= $isDirectory ? 'Папка' : 'Файл' ?>
                            </td>

                            <td>
                                <?= $isDirectory
                                    ? '—'
                                    : $formatSize($item['size']) ?>
                            </td>

                            <td>
                                <?php if (!empty($item['modified'])): ?>
                                    <?= htmlspecialchars(
                                        date(
                                            'd.m.Y H:i',
                                            strtotime($item['modified'])
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
<td>
    <?php if ($item['type'] === 'file'): ?>

        <a href="/disk/preview?path=<?= urlencode($item['path']) ?>">
            Просмотр
        </a>

        <a href="/disk/download?path=<?= urlencode($item['path']) ?>">
            Скачать
        </a>

        <?php
        $extension = strtolower(
            pathinfo($item['name'], PATHINFO_EXTENSION)
        );
        ?>

        <?php if (
            $item['type'] === 'file' &&
            in_array($extension, $editableExtensions, true)
        ): ?>

            <a href="/disk/edit?<?= http_build_query([
                'path' => $item['path']
            ]) ?>">
                Редактировать
            </a>

        <?php endif; ?>

    <?php endif; ?>

    <form
        action="/disk/delete"
        method="POST"
        onsubmit="return confirm('Отправить ресурс в корзину?')"
        style="display: inline;"
    >
        <input
            type="hidden"
            name="path"
            value="<?= htmlspecialchars($item['path'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit">
            Удалить
        </button>
    </form>
</td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

            <!-- Пагинация -->
            <?php if ($totalPages > 1): ?>

                <div class="pagination">

                    <?php if ($page > 1): ?>

                        <a href="/disk?<?= htmlspecialchars(
                            http_build_query([
                                'path' => $currentPath,
                                'page' => $page - 1
                            ]),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">
                            ← Назад
                        </a>

                    <?php endif; ?>

                    <span>
                        Страница <?= $page ?> из <?= $totalPages ?>
                    </span>

                    <?php if ($page < $totalPages): ?>

                        <a href="/disk?<?= htmlspecialchars(
                            http_build_query([
                                'path' => $currentPath,
                                'page' => $page + 1
                            ]),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">
                            Далее →
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</section>



<!-- <section class="disk-page">

    <h1>Мой диск</h1>

    <?php if ($error !== null): ?>

        <div class="alert alert-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php else: ?>

        <section class="disk-info">
            <h2>Информация о диске</h2>

            <pre><?= htmlspecialchars(
                json_encode(
                    $diskInfo,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                ) ?: '',
                ENT_QUOTES,
                'UTF-8'
            ) ?></pre>
        </section>

        <section class="disk-content">
            <h2>Содержимое корневой папки</h2>

            <pre><?= htmlspecialchars(
                json_encode(
                    $folderContents,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                ) ?: '',
                ENT_QUOTES,
                'UTF-8'
            ) ?></pre>
        </section>

    <?php endif; ?>

</section> -->
