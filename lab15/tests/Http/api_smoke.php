<?php
declare(strict_types=1);
// Запуск: API_BASE=http://127.0.0.1:8081 php tests/Http/api_smoke.php
require __DIR__ . '/client.php';

$failures = [];
$created = [];
$check = function (string $id, bool $ok, string $detail = '') use (&$failures): void {
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $id . ($ok || $detail === '' ? '' : " — $detail") . PHP_EOL;
    if (!$ok) {
        $failures[] = $id;
    }
};
$json = static fn(string $raw): mixed => json_decode($raw, true);
$isJson = static fn(array $h): bool => str_starts_with($h['content-type'] ?? '', 'application/json');

try {
    // H1
    [$s, $raw, $h] = callApi('GET', '/api/courses?limit=5');
    $d = $json($raw);
    $check('H1 GET collection 200 JSON array', $s === 200 && $isJson($h) && is_array($d['data'] ?? null), "status=$s");

    // H2
    $code = 'HTT' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    [$s, $raw, $h] = callApi('POST', '/api/courses', json_encode(['code' => $code, 'title' => 'HTTP тест', 'credits' => 5]));
    $d = $json($raw);
    $id = $d['data']['id'] ?? null;
    if (is_int($id)) {
        $created[] = $id;
    }
    $check('H2 POST 201 + Location + int id', $s === 201 && is_int($id) && ($h['location'] ?? '') === "/api/courses/$id", "status=$s body=$raw");

    // H3
    [$s, $raw] = callApi('GET', "/api/courses/$id");
    $d = $json($raw)['data'] ?? [];
    $check('H3 GET created 200 consistent', $s === 200 && ($d['code'] ?? null) === $code && ($d['credits'] ?? null) === 5 && ($d['id'] ?? null) === $id, "status=$s");

    // H4
    [$s, $raw] = callApi('POST', '/api/courses', json_encode(['code' => 'HTT0001', 'title' => 'X', 'credits' => 16]));
    $d = $json($raw);
    [, $rawAfter] = callApi('GET', '/api/courses?limit=100');
    $leaked = array_filter($json($rawAfter)['data'] ?? [], fn($c) => $c['code'] === 'HTT0001');
    $check('H4 POST credits=16 -> 422 field error, no record', $s === 422 && isset($d['error']['fields']['credits']) && $leaked === [], "status=$s");

    // H5
    [$s, $raw] = callApi('POST', '/api/courses', '{"code":');
    $check('H5 broken JSON -> 400 invalid_json', $s === 400 && ($json($raw)['error']['code'] ?? '') === 'invalid_json', "status=$s");

    // H6
    [$s] = callApi('POST', '/api/courses', 'code=X', 'text/plain');
    $check('H6 text/plain -> 415', $s === 415, "status=$s");

    // extra contract checks: 409 / 405
    [$s, $raw] = callApi('POST', '/api/courses', json_encode(['code' => $code, 'title' => 'Дубль', 'credits' => 3]));
    $check('X1 duplicate code -> 409', $s === 409, "status=$s");
    [$s, , $h] = callApi('PATCH', '/api/courses');
    $check('X2 unsupported method -> 405 + Allow', $s === 405 && isset($h['allow']), "status=$s");

    // H7 / H8
    [$s, $raw] = callApi('DELETE', "/api/courses/$id");
    if ($s === 204) {
        $created = array_diff($created, [$id]);
    }
    $check('H7 DELETE 204 empty body', $s === 204 && $raw === '', "status=$s");
    [$s, $raw] = callApi('GET', "/api/courses/$id");
    $check('H8 GET deleted -> 404 w/o internals', $s === 404 && !preg_match('/PDO|SQLSTATE|\.php|Stack trace/i', $raw), "status=$s");

    // Final smoke
    [$s, $raw, $h] = callApi('GET', '/api/unknown');
    $check('S1 unknown path -> 404 JSON + X-Request-Id', $s === 404 && $isJson($h) && isset($h['x-request-id']), "status=$s");
    [, $raw] = callApi('GET', '/api/courses?limit=3');
    $check('S2 no secrets / stack traces in responses', !preg_match('/password|DB_DSN|SQLSTATE|Stack trace|\.php/i', $raw));
} catch (Throwable $e) {
    $failures[] = 'EXCEPTION';
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
} finally {
    foreach ($created as $cid) {
        try {
            callApi('DELETE', "/api/courses/$cid");
        } catch (Throwable $cleanup) {
            fwrite(STDERR, "WARN: cleanup of $cid failed: " . $cleanup->getMessage() . PHP_EOL);
        }
    }
}

echo $failures === [] ? "\nSMOKE OK\n" : "\nFAILED: " . implode(', ', $failures) . "\n";
exit($failures === [] ? 0 : 1);
