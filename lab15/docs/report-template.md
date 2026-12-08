# Отчёт — Лабораторная 15, вариант 1 (Дисциплины, credits 1–15)
1. Титул, цель, вариант, описание приложения.
2. Структура проекта и схема модулей (Router → Controller → Service/Validator → Repository → MySQL).
3. Версии: `php -v`, `composer -V`, `mysql --version`, `composer show phpunit/phpunit`. Команды воспроизведения (README).
4. Автотесты: вывод `phpunit` (Unit/Integration) и `api_smoke.php` (H1–H8) — вставить фактический вывод; всего ≥ 17 сценариев.
5. Производительность: `storage/bench/before.json`, `after.json` (30 измерений), таблица P50/P95, ошибки, `EXPLAIN` до/после, вывод (честно: ускорение или «в пределах шума»).
6. Commit ID: `git rev-parse release-a release-b`; миграция 002; результаты smoke A → B → откат на A.
7. Backup: вывод сравнения `COUNT(*)` исходной и восстановленной БД (без дампа).
8. Ссылки: README, docs/deploy.md, docs/rollback.md, репозиторий без секретов.
9. Вывод о готовности и ограничениях (см. docs/deploy.md, раздел «Что осталось»).
