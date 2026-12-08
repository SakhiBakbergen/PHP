# Развертывание

## Учебный локальный релиз (стенд, не production)
1. Тесты проходят на исходном дереве (Unit, Integration, HTTP smoke на :8080). `git rev-parse release-a` — запишите в отчёт.
2. Сборка (из корня репозитория, Git Bash / Linux):
   `scripts/build_release.sh release-a` · PowerShell: `powershell -File scripts\build_release.ps1 release-a`
   Внутри: `git archive` (без `.env` и `tests/`), `composer install --no-dev --prefer-dist --optimize-autoloader`, `composer check-platform-reqs --no-dev`.
3. Положите `.env.staging` как `build/release-a/.env` (не коммитить!).
4. Схема staging: `cd build/release-a` → `ENV_FILE=.env php scripts/migrate.php migrations/001_create_courses.sql` (+ `seed.php`).
5. Запуск: `cd build/release-a && php -S 127.0.0.1:8081 -t public public/index.php`
6. Проверка: `curl -i http://127.0.0.1:8081/.env`, `/composer.json`, `/src/App.php` → 404 (документ-root содержит только `public/index.php`).
7. Smoke из исходного дерева: `API_BASE=http://127.0.0.1:8081 php tests/Http/api_smoke.php`; запишите статус и `REVISION`.
8. Остановка: `Ctrl+C` в терминале сервера.

## План production (описание, выполнять не нужно)
- nginx/Apache + **PHP-FPM**, HTTPS (Let's Encrypt), `server_name`, `root …/public`, `try_files $uri /index.php`; `php -S` не использовать.
- Пользователь процесса без права записи в код; запись только в `storage/logs`; без `chmod 777`.
- Секреты — переменные окружения пула FPM / secret-хранилище; отдельная БД и пользователь на каждую среду (test/staging/prod), минимум прав (SELECT/INSERT/UPDATE/DELETE).
- `php.ini`: `display_errors=Off`, `log_errors=On`, `expose_php=Off`; OPcache с `validate_timestamps=0` → после выката `systemctl reload php-fpm` (или `opcache_reset()` из FPM-контекста).
- Выкат в новый каталог `releases/<commit>` + переключение симлинка `current`; резервная копия БД перед миграцией; миграции только совместимые (expand → contract).
- Мониторинг: журнал `request_id`, алерты на рост 5xx и P95, ротация логов.

## Что осталось до реальной публичной эксплуатации
Аутентификация/авторизация, rate limiting, CORS-политика, HTTPS/HSTS, CI, мониторинг, автоматизированные миграции, тесты под нагрузкой.
