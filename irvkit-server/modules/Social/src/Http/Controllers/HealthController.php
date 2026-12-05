<?php
declare(strict_types=1);

namespace Modules\Social\src\Http\Controllers;

final class HealthController
{
    public function ping(): void
    {
        $this->json(['ok' => true, 'message' => 'Social module is active']);
    }

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}