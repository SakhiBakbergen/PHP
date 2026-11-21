<?php use App\Security\Csrf; ?>
<h2><?= h($title) ?></h2>
<form method="post" action="index.php?action=<?= h($formAction) ?>">
    <input type="hidden" name="csrf" value="<?= h(Csrf::token()) ?>">

    <?php foreach (['isbn' => 'ISBN', 'title' => 'Название', 'author' => 'Автор'] as $field => $label): ?>
        <label><?= h($label) ?>
            <input type="text" name="<?= h($field) ?>" value="<?= h($book[$field] ?? '') ?>">
        </label>
        <?php if (isset($errors[$field])): ?><div class="error"><?= h($errors[$field]) ?></div><?php endif; ?>
    <?php endforeach; ?>

    <label>Экземпляры
        <input type="number" name="copies" value="<?= h($book['copies'] ?? '') ?>" min="0" max="1000">
    </label>
    <?php if (isset($errors['copies'])): ?><div class="error"><?= h($errors['copies']) ?></div><?php endif; ?>

    <p>
        <button class="btn" type="submit">Сохранить</button>
        <a class="btn" href="index.php">Отмена</a>
    </p>
</form>
