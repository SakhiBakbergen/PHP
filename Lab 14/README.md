# Лабораторная 14 — JSON API каталога дисциплин (вариант 1: courses)

PHP 8.2+, PDO MySQL, mbstring, curl. Сервер запускать только на 127.0.0.1, БД — только тестовая `php_lab14`.

## Быстрый старт (VS Code / Visual Studio Code)
1. Откройте папку проекта (`File → Open Folder`), установите рекомендованные расширения (Intelephense, PHP Debug).
2. Скопируйте `.env.example` в `.env` и впишите `DB_USER`/`DB_PASSWORD` (файл в `.gitignore`).
3. `Terminal → Run Task…`:
   - **DB: init** — создаст базу `php_lab14` и таблицу `courses` (аналог: `database/schema.sql`);
   - **Server: start 127.0.0.1:8000** — запустит API (терминал 1);
   - **Tests: api_smoke** — запустит клиент (терминал 2).
   Либо вручную: `php bin/db.php init`, `php -S 127.0.0.1:8000 -t public public/index.php`, `php tests/api_smoke.php`.
4. Перед повторным прогоном: `php bin/db.php reset` (работает только для БД `php_lab14`).
5. Результаты: консоль (PASS/FAIL), таблица `storage/test_report.md`, журнал `storage/api.log`.

Если PHP не в PATH (Windows): добавьте папку с `php.exe` в PATH, в `php.ini` включите `extension=pdo_mysql`, `mbstring`, `curl`.
Для Visual Studio (не Code) нужно расширение PHP Tools; проект открывается как «Open Folder».

## Структура
- `public/index.php` — единственная точка входа (front controller);
- `src/Http` — `Router`, `CourseController`, `Response`; `src/Http/Json` — `JsonReader`, `Validator`, `ApiException`;
- `src/Repository` — интерфейс и `PdoCourseRepository` (prepared statements, allow-list полей);
- `src/Logger.php`, `src/Database.php`, `src/bootstrap.php`;
- `tests/api_smoke.php` — отдельный HTTP-клиент (T1–T18 + 3 дополнительных);
- `docs/api.md` — контракт; `requests.http` — ручные запросы.

## Тест T17 (500)
Клиент сам запускает второй сервер на 127.0.0.1:8001 с заведомо недоступной БД и проверяет, что ответ 500 не содержит SQL и путей, а `request_id` совпадает с заголовком и записью в журнале. Публичных `?crash=1` нет.

## Ограничения
Нет аутентификации, rate limiting и версионирования — публиковать API нельзя. Нет транзакций/версий для параллельных PATCH.
