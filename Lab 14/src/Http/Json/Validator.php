<?php
declare(strict_types=1);

namespace App\Http\Json;

final class Validator
{
    public const FIELDS = ['code', 'title', 'credits'];

    /** @return array{0: array, 1: array} [data, errors] */
    public static function validate(array $input, bool $partial = false): array
    {
        $errors = [];
        $data = [];

        foreach (array_diff(array_map('strval', array_keys($input)), self::FIELDS) as $key) {
            $errors[$key][] = 'Неизвестное поле';
        }

        foreach (self::FIELDS as $key) {
            if (!array_key_exists($key, $input)) {
                if (!$partial) {
                    $errors[$key][] = 'Обязательное поле';
                }
                continue;
            }
            $v = $input[$key];

            if ($key === 'credits') {
                if (!is_int($v) || $v < 1 || $v > 15) {
                    $errors[$key][] = 'Ожидается integer от 1 до 15';
                } else {
                    $data[$key] = $v;
                }
                continue;
            }

            if (!is_string($v)) {
                $errors[$key][] = 'Ожидается строка';
                continue;
            }
            $v = trim($v);
            $ok = $key === 'code'
                ? preg_match('/^[A-Z]{2,6}[0-9]{2,4}$/', $v) === 1
                : ($v !== '' && mb_strlen($v) <= 150);
            if (!$ok) {
                $errors[$key][] = 'Недопустимое значение';
            } else {
                $data[$key] = $v;
            }
        }

        if ($partial && $input === []) {
            $errors['_body'][] = 'Нет полей для изменения';
        }
        return [$data, $errors];
    }
}
