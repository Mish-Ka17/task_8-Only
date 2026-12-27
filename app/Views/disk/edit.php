<div class="editor-container">

    <h2>Редактирование файла</h2>

    <?php if (!empty($error)): ?>

        <div class="alert alert-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>

        <a href="/disk" class="btn btn-secondary">
            Вернуться к диску
        </a>

    <?php else: ?>

        <p class="editor-filename">
            Файл:
            <strong>
                <?= htmlspecialchars($path, ENT_QUOTES, 'UTF-8') ?>
            </strong>
        </p>

        <form action="/disk/save" method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    \App\Core\Csrf::token(),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >
            <input
                type="hidden"
                name="path"
                value="<?= htmlspecialchars($path, ENT_QUOTES, 'UTF-8') ?>"
            >

            <textarea
                name="content"
                class="text-editor"
                spellcheck="false"
                required
                maxlength="1048576"
            ><?= htmlspecialchars($content, ENT_QUOTES, 'UTF-8') ?></textarea>

            <div class="editor-actions">

                <button type="submit" class="btn btn-primary">
                    Сохранить
                </button>

                <a
                    href="/disk?<?= http_build_query([
                        'path' => dirname($path) === '\\' ? '/' : dirname($path)
                    ]) ?>"
                    class="btn btn-secondary"
                >
                    Отмена
                </a>

            </div>

        </form>

    <?php endif; ?>

</div>
