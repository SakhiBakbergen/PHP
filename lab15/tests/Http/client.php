<?php
declare(strict_types=1);

/** @return array{0:int,1:string,2:array<string,string>} [status, body, headers(lowercase)] */
function callApi(string $method, string $path, ?string $body = null, string $contentType = 'application/json'): array
{
    $base = getenv('API_BASE') ?: 'http://127.0.0.1:8081';
    $ch = curl_init($base . $path);
    $headers = [];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_HTTPHEADER => $body !== null ? ['Content-Type: ' . $contentType] : [],
        CURLOPT_HEADERFUNCTION => function ($c, string $h) use (&$headers): int {
            if (str_contains($h, ':')) {
                [$k, $v] = explode(':', $h, 2);
                $headers[strtolower(trim($k))] = trim($v);
            }
            return strlen($h);
        },
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('HTTP error: ' . $err);
    }
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$status, (string) $raw, $headers];
}
