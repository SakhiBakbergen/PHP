# Лабораторная работа 12. Каталог книг (вариант 1: Библиотека)

CRUD-приложение на PHP 8.4, PDO и MySQL 8.4.
Сущность `books`: isbn, title, author, copies. Составная операция: **выдача книги и запись в журнал `loan_log`**.

## Запуск в Visual Studio Code

1. Расширения: **PHP Intelephense**, **PHP Debug** (Xdebug, по желанию), **SQLTools** (по желанию).
2. Проверьте среду в терминале VS Code (`Ctrl+``):
   ```
   php -v
   php -m        # должны быть PDO и pdo_mysql
   composer --version
   mysql --version
   ```
3. Создайте БД и таблицы (под администратором):
   ```
   mysql -u root -p < database/schema.sql
   ```
   Затем создайте пользователя с минимальными правами (команды в конце `schema.sql`, раскомментируйте и задайте свой пароль).
4. Настройте окружение:
   ```
   copy .env.example .env      # Windows
   cp .env.example .env        # Linux/macOS
   ```
   Впишите свой пароль в `.env` (файл в Git не попадает).
5. Установите автозагрузку и запустите:
   ```
   composer install
   composer start              # http://localhost:8000/index.php
   ```
6. Тесты (нужна работающая БД):
   ```
   composer check
   ```

## Структура

```
lab12-pdo-crud/
├── composer.json
├── .env.example
├── database/schema.sql
├── public/index.php            фронт-контроллер, маршрутизация, CSRF, коды ответов
├── src/
│   ├── Database/ConnectionFactory.php
│   ├── Repository/BookRepository.php   весь SQL только здесь
│   ├── Service/BookService.php
│   ├── Validation/BookValidator.php
│   ├── Security/Csrf.php
│   ├── Support/Html.php
│   └── Exception/
├── templates/ (layout, books/index|form|show|error)
└── tests/run.php               14 сценариев
```

## Соответствие маршрутов заданию

| CRUD | Запрос | SQL |
|---|---|---|
| Create | POST `index.php?action=store` | INSERT |
| Read list | GET `index.php?q=&sort=&page=` | SELECT + LIKE + LIMIT/OFFSET |
| Read one | GET `index.php?action=show&id=N` | SELECT |
| Update | POST `index.php?action=update&id=N` | UPDATE |
| Delete | POST `index.php?action=delete&id=N` | DELETE |
| Выдача | POST `index.php?action=issue&id=N` | транзакция UPDATE + INSERT |
