<?php
declare(strict_types=1);

/**
 * Отдельный HTTP-клиент: php tests/api_smoke.php
 * Требует запущенный сервер на 127.0.0.1:8000 и пустую тестовую БД php_lab14.
 * Сценарий T17 сам поднимает второй сервер на 127.0.0.1:8001 с недоступной БД.
 * Код возврата: 0 — все PASS, 1 — есть FAIL, 2 — ошибка окружения.
 */

const BASE = 'http://127.0.0.1:8000';   // адрес зафиксирован: только локальный
const CRASH_PORT = 8001;
$root = dirname(__DIR__);

/** @return array{status:int,body:string,headers:array<string,string>,json:mixed} */
function call(string $base, string $method, string $path, ?string $raw = null,
              array $headers = ['Accept: application/json']): array
{
    $ch = curl_init($base . $path);
    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_HEADERFUNCTION => function ($c, string $line) use (&$respHeaders): int {
            $p = explode(':', $line, 2);
            if (count($p) === 2) {
                $respHeaders[strtolower(trim($p[0]))] = trim($p[1]);
            }
            return strlen($line);
        },
    ]);
    if ($raw !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $raw);
    }
    $body = curl_exec($ch);
    if ($body === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('curl: ' . $err);
    }
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => $body, 'headers' => $respHeaders, 'json' => json_decode($body, true)];
}

function jcall(string $method, string $path, array $body, string $base = BASE): array
{
    return call($base, $method, $path,
        json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ['Accept: application/json', 'Content-Type: application/json']);
}

$results = [];
$failures = 0;

function check(string $id, string $name, array $r, bool $ok): void
{
    global $results, $failures;
    $results[] = compact('id', 'name', 'r', 'ok');
    if (!$ok) {
        $failures++;
    }
    echo ($ok ? 'PASS ' : 'FAIL ') . $id . ' ' . $name . ' [HTTP ' . $r['status'] . ']' . PHP_EOL;
    if (!$ok) {
        echo '     body: ' . substr($r['body'], 0, 300) . PHP_EOL;
    }
}

$usedCodes = [];
function newCode(): string
{
    global $usedCodes;
    do {
        $c = 'LAB' . random_int(1000, 9999);
    } while (isset($usedCodes[$c]));
    return $usedCodes[$c] = $c;
}

$createdIds = [];
function mk(array $override = []): array
{
    global $createdIds;
    $r = jcall('POST', '/api/courses', $override + ['code' => newCode(), 'title' => 'Тестовая дисциплина', 'credits' => 5]);
    if (isset($r['json']['data']['id'])) {
        $createdIds[] = $r['json']['data']['id'];
    }
    return $r;
}

function hasErr(array $r, string $field): bool
{
    return isset($r['json']['errors'][$field]) && is_array($r['json']['errors'][$field]) && $r['json']['errors'][$field] !== [];
}

$crashProc = null;
try {
    // --- окружение ---
    try {
        call(BASE, 'GET', '/api/courses?limit=1');
    } catch (RuntimeException $e) {
        fwrite(STDERR, "Сервер недоступен на " . BASE . ": запустите php -S 127.0.0.1:8000 -t public public/index.php\n");
        exit(2);
    }

    // T1
    $r = call(BASE, 'GET', '/api/courses');
    check('T1', 'Список в пустой БД', $r, $r['status'] === 200 && ($r['json']['data'] ?? null) === []);
    if ($r['status'] !== 200 || ($r['json']['data'] ?? null) !== []) {
        fwrite(STDERR, "Предусловие: БД должна быть пустой. Выполните: php bin/db.php reset\n");
    }

    // T2
    $r = mk();
    $main = $r['json']['data'] ?? [];
    $id = $main['id'] ?? 0;
    check('T2', 'Корректное создание', $r,
        $r['status'] === 201 && is_int($id) && $id > 0
        && ($r['headers']['location'] ?? '') === '/api/courses/' . $id
        && isset($r['headers']['x-request-id'])
        && str_contains($r['headers']['content-type'] ?? '', 'application/json'));

    // T3
    $r = call(BASE, 'GET', '/api/courses/' . $id);
    check('T3', 'Чтение созданной записи', $r, $r['status'] === 200 && ($r['json']['data'] ?? null) === $main);

    // T4
    $r = jcall('PATCH', '/api/courses/' . $id, ['title' => 'Новое название']);
    $d = $r['json']['data'] ?? [];
    check('T4', 'Частичное изменение title', $r,
        $r['status'] === 200 && ($d['title'] ?? '') === 'Новое название'
        && ($d['code'] ?? '') === $main['code'] && ($d['credits'] ?? 0) === $main['credits']);

    // T5
    $r = jcall('PATCH', '/api/courses/' . $id, ['title' => 'Новое название']);
    check('T5', 'Повтор PATCH тех же значений', $r, $r['status'] === 200 && ($r['json']['data']['title'] ?? '') === 'Новое название');

    // фикстура для T13/T14/T15
    $fx = mk();
    $fxId = $fx['json']['data']['id'] ?? 0;
    $fxCode = $fx['json']['data']['code'] ?? '';

    // T6
    $r = call(BASE, 'DELETE', '/api/courses/' . $id);
    check('T6', 'Удаление', $r, $r['status'] === 204 && $r['body'] === '');

    // T7
    $r = call(BASE, 'GET', '/api/courses/' . $id);
    check('T7', 'Чтение удалённой записи', $r, $r['status'] === 404);

    // T8
    $r = call(BASE, 'POST', '/api/courses', '{"code":', ['Content-Type: application/json']);
    check('T8', 'Сломанный JSON', $r, $r['status'] === 400 && ($r['json']['code'] ?? '') === 'invalid_json');

    // T9
    $a = call(BASE, 'POST', '/api/courses', '[]', ['Content-Type: application/json']);
    $b = call(BASE, 'POST', '/api/courses', 'null', ['Content-Type: application/json']);
    check('T9', 'Тело [] и null', $b,
        $a['status'] === 400 && ($a['json']['code'] ?? '') === 'object_required'
        && $b['status'] === 400 && ($b['json']['code'] ?? '') === 'object_required');

    // T10
    $r = call(BASE, 'POST', '/api/courses', '{"code":"AB12"}', ['Content-Type: text/plain']);
    check('T10', 'Content-Type text/plain', $r, $r['status'] === 415);

    // T11
    $bad = [['credits' => '5'], ['credits' => 0], ['credits' => 16], ['credits' => 5.5]];
    $ok = true;
    $last = $r;
    foreach ($bad as $b) {
        $last = jcall('POST', '/api/courses', $b + ['code' => newCode(), 'title' => 'X']);
        $ok = $ok && $last['status'] === 422 && hasErr($last, 'credits');
    }
    check('T11', 'credits строкой / вне диапазона', $last, $ok);

    // T12
    // пустой объект шлём сырым телом: json_encode([]) дал бы "[]"
    $r = call(BASE, 'POST', '/api/courses', '{}', ['Content-Type: application/json']);
    check('T12', 'POST пустого объекта {}', $r,
        $r['status'] === 422 && hasErr($r, 'code') && hasErr($r, 'title') && hasErr($r, 'credits'));

    // T13
    $r = call(BASE, 'PATCH', '/api/courses/' . $fxId, '{}', ['Content-Type: application/json']);
    check('T13', 'PATCH пустого объекта', $r, $r['status'] === 422 && hasErr($r, '_body'));

    // T14
    $r = jcall('PATCH', '/api/courses/' . $fxId, ['foo' => 1, 'id' => 999]);
    check('T14', 'Неизвестное поле и id', $r, $r['status'] === 422 && hasErr($r, 'foo') && hasErr($r, 'id'));

    // T15
    $r = jcall('POST', '/api/courses', ['code' => $fxCode, 'title' => 'Дубликат', 'credits' => 3]);
    check('T15', 'Повтор уникального code', $r, $r['status'] === 409);

    // T16
    $r = call(BASE, 'PUT', '/api/courses/' . $fxId);
    $r2 = call(BASE, 'DELETE', '/api/courses');
    check('T16', 'Запрещённый метод на известном пути', $r,
        $r['status'] === 405 && str_contains($r['headers']['allow'] ?? '', 'PATCH')
        && $r2['status'] === 405 && str_contains($r2['headers']['allow'] ?? '', 'POST'));

    // T17: управляемый сбой — второй сервер с недоступной БД
    $env = array_merge(getenv(), ['DB_DSN' => 'mysql:host=127.0.0.1;port=1;dbname=php_lab14_down']);
    $crashProc = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:' . CRASH_PORT, '-t', $root . '/public', $root . '/public/index.php'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env
    );
    $up = false;
    for ($i = 0; $i < 30 && !$up; $i++) {
        $s = @fsockopen('127.0.0.1', CRASH_PORT, $en, $es, 0.2);
        if ($s) { fclose($s); $up = true; } else { usleep(100000); }
    }
    $crashBase = 'http://127.0.0.1:' . CRASH_PORT;
    $r = call($crashBase, 'GET', '/api/courses');
    $rid = $r['json']['request_id'] ?? '';
    check('T17', 'Внутренний сбой: 500 без SQL и путей, с request_id', $r,
        $r['status'] === 500 && ($r['json']['code'] ?? '') === 'internal_error'
        && $rid !== '' && $rid === ($r['headers']['x-request-id'] ?? '')
        && !preg_match('/SQLSTATE|SELECT |mysql|\.php|\\\\|\/home|\/var|[A-Z]:\//i', $r['body']));
    $logFile = $root . '/storage/api.log';
    if ($rid !== '' && is_file($logFile)) {
        foreach (file($logFile, FILE_IGNORE_NEW_LINES) as $line) {
            if (str_contains($line, $rid)) {
                echo "     LOG  $line" . PHP_EOL;
                $results[count($results) - 1]['log'] = $line;
            }
        }
    }

    // T18
    $r1 = mk(['credits' => 1]);
    $r15 = mk(['credits' => 15]);
    check('T18', 'Граница credits 1 и 15', $r15, $r1['status'] === 201 && $r15['status'] === 201);

    // Дополнительно
    $r = call(BASE, 'GET', '/api/courses?limit=abc');
    check('X1', 'Неверный limit -> 400', $r, $r['status'] === 400);
    $r = call(BASE, 'GET', '/api/unknown');
    check('X2', 'Неизвестный путь -> 404', $r, $r['status'] === 404);
    $r = call(BASE, 'POST', '/api/courses', str_repeat('a', 70000), ['Content-Type: application/json']);
    check('X3', 'Тело > 64 KiB -> 413', $r, $r['status'] === 413);
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL);
    $failures++;
    $fatal = true;
} finally {
    // очистка только созданных тестом записей
    foreach ($createdIds as $cid) {
        try { call(BASE, 'DELETE', '/api/courses/' . $cid); } catch (Throwable) {}
    }
    if (is_resource($crashProc)) {
        proc_terminate($crashProc);
        proc_close($crashProc);
    }
    // отчёт для приложения к работе
    $md = "| ID | Сценарий | Статус | Заголовки | Тело (начало) | Результат |\n|---|---|---|---|---|---|\n";
    foreach ($results as $x) {
        $h = [];
        foreach (['location', 'allow', 'x-request-id', 'content-type'] as $k) {
            if (isset($x['r']['headers'][$k])) { $h[] = $k . ': ' . $x['r']['headers'][$k]; }
        }
        $md .= '| ' . $x['id'] . ' | ' . $x['name'] . ' | ' . $x['r']['status'] . ' | '
            . str_replace('|', '\|', implode('<br>', $h)) . ' | `'
            . str_replace(['|', '`', "\n"], ['\|', "'", ' '], mb_substr($x['r']['body'], 0, 100)) . '` | '
            . ($x['ok'] ? 'PASS' : 'FAIL') . " |\n";
    }
    @file_put_contents($root . '/storage/test_report.md', $md);
}

echo PHP_EOL . ($failures === 0 ? 'ALL PASS' : "FAILED: $failures") . ' (отчёт: storage/test_report.md)' . PHP_EOL;
exit(isset($fatal) ? 2 : ($failures === 0 ? 0 : 1));
