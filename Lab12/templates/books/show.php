<?php use App\Security\Csrf; ?>
<?php
$messages = ['created' => 'Книга добавлена.', 'updated' => 'Изменения сохранены.', 'issued' => 'Книга выдана, запись внесена в журнал.'];
if ($flash !== null && isset($messages[$flash])): ?>
    <p class="flash"><?= h($messages[$flash]) ?></p>
<?php endif; ?>

<h2><?= h($book['title']) ?></h2>
<table>
    <tr><th>ID</th><td><?= (int) $book['id'] ?></td></tr>
    <tr><th>ISBN</th><td><?= h($book['isbn']) ?></td></tr>
    <tr><th>Автор</th><td><?= h($book['author']) ?></td></tr>
    <tr><th>Экземпляров</th><td><?= (int) $book['copies'] ?></td></tr>
    <tr><th>Создано</th><td><?= h($book['created_at']) ?></td></tr>
    <tr><th>Обновлено</th><td><?= h($book['updated_at']) ?></td></tr>
</table>

<p style="display:flex;gap:.5rem">
    <a class="btn" href="index.php?action=edit&id=<?= (int) $book['id'] ?>">Изменить</a>
    <form method="post" action="index.php?action=delete&id=<?= (int) $book['id'] ?>"
          onsubmit="return confirm('Удалить книгу?');">
        <input type="hidden" name="csrf" value="<?= h(Csrf::token()) ?>">
        <button class="btn danger" type="submit">Удалить</button>
    </form>
</p>

<h3>Выдать книгу</h3>
<form method="post" action="index.php?action=issue&id=<?= (int) $book['id'] ?>">
    <input type="hidden" name="csrf" value="<?= h(Csrf::token()) ?>">
    <label>Читатель <input type="text" name="reader" maxlength="100"></label>
    <?php if ($issueError !== null): ?><div class="error"><?= h($issueError) ?></div><?php endif; ?>
    <p><button class="btn" type="submit" <?= (int) $book['copies'] === 0 ? 'disabled' : '' ?>>Выдать</button></p>
</form>

<h3>Журнал выдач</h3>
<table>
    <tr><th>Читатель</th><th>Действие</th><th>Время</th></tr>
    <?php foreach ($loans as $loan): ?>
        <tr><td><?= h($loan['reader']) ?></td><td><?= h($loan['action']) ?></td><td><?= h($loan['created_at']) ?></td></tr>
    <?php endforeach; ?>
    <?php if ($loans === []): ?><tr><td colspan="3">Записей нет.</td></tr><?php endif; ?>
</table>
<p><a href="index.php">← К списку</a></p>
