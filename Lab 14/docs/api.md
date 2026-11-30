# Контракт API — вариант 1 (courses)

Базовый адрес: `http://127.0.0.1:8000` (только локально, без аутентификации).

## Ресурс `course`
| Поле | Тип | Правило |
|---|---|---|
| id | integer | положительный, задаёт сервер |
| code | string | 2–6 латинских заглавных букв + 2–4 цифры, уникален |
| title | string | после trim 1–150 символов |
| credits | integer | 1–15; строка `"5"` не принимается |

Все поля не допускают `null`. В PATCH отсутствие ключа = «оставить как было». Поле `id` и любые неизвестные поля → 422.

## Операции
| Операция | Метод и URI | Успех | Ошибки |
|---|---|---|---|
| Список | GET /api/courses?limit=&offset= | 200 `{"data":[...]}` | 400 (limit 1–100, offset ≥ 0) |
| Чтение | GET /api/courses/{id} | 200 `{"data":{...}}` | 404 |
| Создание | POST /api/courses | 201 + `Location` | 400 409 413 415 422 |
| Изменение | PATCH /api/courses/{id} | 200 `{"data":{...}}` | 400 404 409 413 415 422 |
| Удаление | DELETE /api/courses/{id} | 204, тело пустое | 404 |

Известный URI с чужим методом → 405 + `Allow`. Неизвестный путь → 404. Повторный DELETE → 404 (конечное состояние идемпотентно).

## Формат ошибок (`application/problem+json`)
```json
{ "title": "Ошибка валидации", "status": 422, "code": "validation_failed",
  "errors": { "credits": ["Ожидается integer от 1 до 15"] }, "request_id": "…32 hex…" }
```
Коды: `invalid_json`, `empty_body`, `object_required` (400), `invalid_limit`/`invalid_offset` (400),
`unsupported_media_type` (415), `payload_too_large` (413), `validation_failed` (422),
`duplicate_code` (409), `course_not_found`/`not_found` (404), `method_not_allowed` (405), `internal_error` (500).
Каждый ответ содержит заголовок `X-Request-ID`.

## Журнал
`storage/api.log` (вне `public`, в `.gitignore`): одна JSON-строка на запрос — `time` (UTC), `level`, `event`,
`request_id`, `method`, `route` (например `/api/courses/{id}`), `status`, `duration_ms`; при сбое — `exception_class`.
Тело запроса, SQL, текст исключений и пароли в журнал не пишутся.

## Команды
```
php bin/db.php init                              # БД php_lab14 + таблица
php bin/db.php reset                             # очистка courses (только php_lab14)
php -S 127.0.0.1:8000 -t public public/index.php # сервер (терминал 1)
php tests/api_smoke.php                          # клиент и 18 сценариев (терминал 2)
```
