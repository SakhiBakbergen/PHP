<?php use App\Security\Csrf; ?>
<?php if (($_GET['msg'] ?? '') === 'deleted'): ?><p class="flash">Книга удалена.</p><?php endif; ?>

<form method="get" action="index.php" style="display:flex;gap:.5rem;margin-bottom:1rem">
    <input type="text" name="q" value="<?= h($search) ?>" placeholder="Поиск по названию, автору, ISBN">
    <select name="sort">
        <?php foreach (['title' => 'Название', 'author' => 'Автор', 'isbn' => 'ISBN', 'copies' => 'Экземпляры', 'created_at' => 'Дата добавления'] as $key => $label): ?>
            <option value="<?= h($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Найти</button>
    <a class="btn" href="index.php?action=create">+ Добавить</a>
</form>

<p>Найдено: <?= (int) $total ?></p>

<table>
    <tr><th>ID</th><th>ISBN</th><th>Название</th><th>Автор</th><th>Экз.</th></tr>
    <?php foreach ($books as $book): ?>
        <tr>
            <td><?= (int) $book['id'] ?></td>
            <td><?= h($book['isbn']) ?></td>
            <td><a href="index.php?action=show&id=<?= (int) $book['id'] ?>"><?= h($book['title']) ?></a></td>
            <td><?= h($book['author']) ?></td>
            <td><?= (int) $book['copies'] ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($books === []): ?><tr><td colspan="5">Ничего не найдено.</td></tr><?php endif; ?>
</table>

<p class="pager">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
        <?php if ($p === $page): ?>
            <strong><?= $p ?></strong>
        <?php else: ?>
            <a href="index.php?<?= h(http_build_query(['q' => $search, 'sort' => $sort, 'page' => $p])) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</p>
