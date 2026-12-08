<?php
declare(strict_types=1);

namespace App;

use App\Exception\ValidationException;

/** Единое место правил валидации (используется и API, и любым HTML-контроллером). */
final class CourseValidator
{
    public const CODE_PATTERN = '/^[A-Z]{2,4}[0-9]{3,4}$/';
    public const TITLE_MAX = 120;
    public const DESCRIPTION_MAX = 255;

    /**
     * Строгие типы на JSON-границе: "5", null, 5.0 и массив для credits отклоняются.
     * @param array<string,mixed> $data
     * @return array{code:string,title:string,credits:int}
     */
    public function validate(array $data): array
    {
        $errors = [];

        $code = $data['code'] ?? null;
        if (!is_string($code) || preg_match(self::CODE_PATTERN, $code) !== 1) {
            $errors['code'] = 'Код: 2–4 заглавные латинские буквы и 3–4 цифры, например CS101';
            $code = '';
        }

        $title = $data['title'] ?? null;
        if (!is_string($title)) {
            $errors['title'] = 'Название должно быть строкой';
            $title = '';
        } else {
            $title = trim($title);
            $len = mb_strlen($title);
            if ($len < 1 || $len > self::TITLE_MAX) {
                $errors['title'] = 'Название: от 1 до ' . self::TITLE_MAX . ' символов';
            }
        }

        $credits = $data['credits'] ?? null;
        if (!is_int($credits)) {
            $errors['credits'] = 'credits должно быть целым числом ' . Credits::MIN . '–' . Credits::MAX;
            $credits = 0;
        } else {
            try {
                Credits::validate($credits);
            } catch (\InvalidArgumentException) {
                $errors['credits'] = 'credits должно быть в диапазоне ' . Credits::MIN . '–' . Credits::MAX;
            }
        }

        $result = ['code' => $code, 'title' => $title, 'credits' => $credits];
        $result = $this->extend($data, $result, $errors);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        return $result;
    }

    /**
     * Точка расширения для необязательных полей (релиз B добавляет description).
     * @param array<string,mixed> $data
     * @param array<string,mixed> $result
     * @param array<string,string> $errors
     * @return array<string,mixed>
     */
    protected function extend(array $data, array $result, array &$errors): array
    {
        if (array_key_exists('description', $data) && $data['description'] !== null) {
            $d = $data['description'];
            if (!is_string($d) || mb_strlen($d) > self::DESCRIPTION_MAX) {
                $errors['description'] = 'description: строка до ' . self::DESCRIPTION_MAX . ' символов или null';
            } else {
                $result['description'] = trim($d);
            }
        }
        return $result;
    }
}
