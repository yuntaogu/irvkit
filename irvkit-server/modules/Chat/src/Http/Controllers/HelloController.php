<?php
declare(strict_types=1);

namespace Modules\Chat\src\Http\Controllers;

final class HelloController
{
    public function index(): void
    {
        $this->json([
            'message'   => 'Hello from Chat module',
            'module'    => 'chat',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}