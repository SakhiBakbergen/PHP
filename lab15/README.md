# Лабораторная 15 — Дисциплины (вариант 1, `credits` 1–15)

CRUD ресурса `courses` + JSON API без фреймворка (Router → Controller → Service → Repository).
Учебный релиз: **не** production. Всё выполняется только на локальной изолированной среде.

## Версии
PHP ≥ 8.2 (проверено на 8.3), Composer 2.x, MySQL 8 / MariaDB 10.11, расширения `pdo_mysql`, `mbstring`, `curl`.
PHPUnit `^11.5` (требует PHP ≥ 8.2; если у вас PHP 8.3+, можно `composer require --dev phpunit/phpunit:^12.5`). Фиксируется в `composer.lock`.

## Подготовка (один раз)
```sql
CREATE DATABASE php_lab15_test  CHARACTER SET utf8mb4;
CREATE DATABASE php_lab15_stage CHARACTER SET utf8mb4;
CREATE USER 'lab15_test'@'127.0.0.1'  IDENTIFIED BY '<локальный пароль>';
CREATE USER 'lab15_stage'@'127.0.0.1' IDENTIFIED BY '<другой пароль>';
GRANT ALL ON php_lab15_test.*  TO 'lab15_test'@'127.0.0.1';
GRANT ALL ON php_lab15_stage.* TO 'lab15_stage'@'127.0.0.1';
```
Скопируйте `.env.example` в `.env.test` и `.env.staging`, подставьте значения (файлы в `.gitignore`).
Для `.env.test` нужны `APP_ENV=test`, `DB_*` (для dev-сервера) и `TEST_DB_*` (для PHPUnit).
PHPUnit читает `TEST_DB_*` из **окружения процесса**; в PowerShell:
```powershell
$env:TEST_DB_DSN="mysql:host=127.0.0.1;dbname=php_lab15_test;charset=utf8mb4"
$env:TEST_DB_USER="lab15_test"; $env:TEST_DB_PASSWORD="..."
```
```bash
composer validate --strict
composer install --prefer-dist --no-interaction
ENV_FILE=.env.test php scripts/migrate.php migrations/001_create_courses.sql
ENV_FILE=.env.test php scripts/seed.php 1000
```
(PowerShell: `$env:ENV_FILE=".env.test"; php scripts/migrate.php ...`)

## Тесты
```bash
vendor/bin/phpunit --testsuite Unit          # 6 тестовых методов, 21 проверка с провайдерами
vendor/bin/phpunit --testsuite Integration   # I1–I3, только БД из allow-list, APP_ENV=test
ENV_FILE=.env.test php -S 127.0.0.1:8080 -t public public/index.php   # терминал 1
API_BASE=http://127.0.0.1:8080 php tests/Http/api_smoke.php           # терминал 2: H1–H8 + X1,X2,S1,S2
composer audit
```
В VS Code те же шаги — **Terminal → Run Task…** (см. `.vscode/tasks.json`).

## Релизы
Теги git: `release-a` (1.0.0-A) и `release-b` (1.0.0-B, поле `description`). Сборка и запуск — `docs/deploy.md`, откат — `docs/rollback.md`.

## Структура
`public/` вход · `src/` классы · `config/routes.php` · `migrations/` · `tests/{Unit,Integration,Http}` · `docs/` · `storage/logs/` (непубличные журналы) · `scripts/`.

## API
| Метод | Путь | Успех | Ошибки |
|---|---|---|---|
| GET | `/api/courses?limit=20&offset=0` | 200 `{data:[],meta}` | 422 |
| POST | `/api/courses` | 201 + `Location` | 400, 409, 415, 422 |
| GET/PUT/DELETE | `/api/courses/{id}` | 200 / 200 / 204 | 404, 409, 422 |

Любая ошибка: `{"error":{"code","message","request_id","fields?"}}`; `500` — только общее сообщение + `request_id`, детали в `storage/logs/app.log`.
