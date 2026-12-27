<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($title ?? 'Yandex Disk Manager') ?>
    </title>

    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

    <header class="header">
        <div class="container">
            <a href="/" class="logo">
                Yandex Disk Manager-task_8-only
            </a>

            <nav class="navigation">
                <a href="/disk">Мой диск</a>
            </nav>
        </div>
    </header>

    <main class="container main">
        <?= $content ?>
    </main>

    <footer class="footer">
        <div class="container">
            Yandex Disk Manager
        </div>
    </footer>

</body>
</html>
