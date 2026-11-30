<?php
declare(strict_types=1);

namespace App\Http;

use App\Http\Json\ApiException;
use App\Http\Json\JsonReader;
use App\Http\Json\Validator;
use App\Repository\CourseRepositoryInterface;
use App\Repository\DuplicateCodeException;

final class CourseController
{
    public function __construct(private CourseRepositoryInterface $repo) {}

    public function index(): Response
    {
        $limit = $this->intQuery('limit', 20, 1, 100, 'invalid_limit');
        $offset = $this->intQuery('offset', 0, 0, 1000000, 'invalid_offset');
        return Response::json(['data' => $this->repo->all($limit, $offset)]);
    }

    public function show(string $id): Response
    {
        return Response::json(['data' => $this->findOrFail((int)$id)]);
    }

    public function store(): Response
    {
        $input = JsonReader::read();
        [$data, $errors] = Validator::validate($input);
        if ($errors !== []) {
            throw new ApiException(422, 'validation_failed', $errors);
        }
        try {
            $course = $this->repo->create($data);
        } catch (DuplicateCodeException) {
            throw new ApiException(409, 'duplicate_code', ['code' => ['Такой code уже существует']]);
        }
        return Response::json(['data' => $course], 201, ['Location' => '/api/courses/' . $course['id']]);
    }

    public function update(string $id): Response
    {
        $id = (int)$id;
        $input = JsonReader::read();
        $this->findOrFail($id);
        [$data, $errors] = Validator::validate($input, true);
        if ($errors !== []) {
            throw new ApiException(422, 'validation_failed', $errors);
        }
        try {
            $course = $this->repo->update($id, $data);
        } catch (DuplicateCodeException) {
            throw new ApiException(409, 'duplicate_code', ['code' => ['Такой code уже существует']]);
        }
        return Response::json(['data' => $course]);
    }

    public function destroy(string $id): Response
    {
        $id = (int)$id;
        $this->findOrFail($id);
        $this->repo->delete($id);
        return Response::noContent();
    }

    private function findOrFail(int $id): array
    {
        return $this->repo->find($id) ?? throw new ApiException(404, 'course_not_found');
    }

    private function intQuery(string $name, int $default, int $min, int $max, string $code): int
    {
        if (!isset($_GET[$name])) {
            return $default;
        }
        $v = $_GET[$name];
        if (!is_string($v) || !ctype_digit($v) || strlen($v) > 7 || (int)$v < $min || (int)$v > $max) {
            throw new ApiException(400, $code, [$name => ["Ожидается целое от $min до $max"]]);
        }
        return (int)$v;
    }
}
