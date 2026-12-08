<?php
declare(strict_types=1);
// php tests/bench.php <label>   (например: before / after). 5 прогревочных + 30 измеряемых запросов.
require __DIR__ . '/Http/client.php';

$label = $argv[1] ?? 'run';
$times = [];
$errors = [];
for ($i = 0; $i < 35; $i++) {
    $start = hrtime(true);
    try {
        [$status, $raw] = callApi('GET', '/api/courses?limit=20');
        $ms = (hrtime(true) - $start) / 1_000_000;
        if ($status !== 200 || !is_array(json_decode($raw, true)['data'] ?? null)) {
            throw new RuntimeException("Unexpected HTTP status $status");
        }
        if ($i >= 5) {
            $times[] = $ms;
        }
    } catch (Throwable $e) {
        if ($i >= 5) {
            $errors[] = ['i' => $i, 'error' => $e->getMessage()];
        }
    }
}
$raw = $times;
sort($times, SORT_NUMERIC);
$n = count($times);
if ($n === 0) {
    fwrite(STDERR, "Нет успешных измерений\n");
    exit(1);
}
$p95 = $times[(int) ceil(0.95 * $n) - 1]; // nearest rank
$median = $n % 2 ? $times[intdiv($n, 2)] : ($times[$n / 2 - 1] + $times[$n / 2]) / 2;
$result = [
    'label' => $label, 'php' => PHP_VERSION, 'base' => getenv('API_BASE') ?: 'http://127.0.0.1:8081',
    'measured' => $n, 'errors' => $errors, 'p50_ms' => round($median, 2), 'p95_ms' => round($p95, 2),
    'durations_ms' => array_map(fn($x) => round($x, 3), $raw), 'commit' => trim((string) @shell_exec('git rev-parse HEAD 2>/dev/null')),
];
@mkdir(__DIR__ . '/../storage/bench', 0750, true);
file_put_contents(__DIR__ . "/../storage/bench/$label.json", json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
printf("[%s] n=%d errors=%d P50 %.2f ms; P95 %.2f ms\n", $label, $n, count($errors), $median, $p95);
exit($errors === [] ? 0 : 1);
