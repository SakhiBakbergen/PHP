<?php
declare(strict_types=1);

namespace App;

final class CourseController
{
    public function __construct(private readonly CourseService $service)
    {
    }

    public function index(Request $r): Response
    {
        $limit = $r->intQuery('limit', 20);
        $offset = $r->intQuery('offset', 0);
        return new Response(200, ['data' => $this->service->list($limit, $offset), 'meta' => ['limit' => $limit, 'offset' => $offset]]);
    }

    public function show(Request $r, string $id): Response
    {
        return new Response(200, ['data' => $this->service->get((int) $id)]);
    }

    public function store(Request $r): Response
    {
        $course = $this->service->create($r->json());
        return new Response(201, ['data' => $course], ['Location' => '/api/courses/' . $course['id']]);
    }

    public function update(Request $r, string $id): Response
    {
        return new Response(200, ['data' => $this->service->update((int) $id, $r->json())]);
    }

    public function destroy(Request $r, string $id): Response
    {
        $this->service->delete((int) $id);
        return new Response(204);
    }
}
