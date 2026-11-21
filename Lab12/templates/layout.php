<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title ?? 'Каталог книг') ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 860px; margin: 2rem auto; padding: 0 1rem; color: #222; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ccc; padding: .45rem .6rem; text-align: left; }
        th { background: #f3f3f3; }
        .error { color: #b00020; font-size: .9rem; }
        .flash { background: #e6f4ea; padding: .6rem 1rem; border-radius: 6px; }
        .btn { padding: .35rem .8rem; border: 1px solid #888; border-radius: 6px; background: #fafafa; cursor: pointer; text-decoration: none; color: inherit; }
        .danger { border-color: #b00020; color: #b00020; }
        label { display: block; margin-top: .8rem; }
        input[type=text], input[type=number] { width: 100%; padding: .4rem; box-sizing: border-box; }
        .pager a, .pager span { margin-right: .5rem; }
    </style>
</head>
<body>
<h1><a href="index.php" style="text-decoration:none;color:inherit">📚 Каталог книг</a></h1>
<?= $content ?>
</body>
</html>
