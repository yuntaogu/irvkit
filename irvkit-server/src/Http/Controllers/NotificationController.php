<?php // src/Http/Controllers/NotificationController.php
declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;

final class NotificationController
{
    public function __construct(private array $svc) {}
    public function stream()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $since = (int)($_GET['since_id'] ?? 0);
        $limit = (int)($_GET['limit'] ?? 50);
        $cats = isset($_GET['categories']) && $_GET['categories'] !== '' ? explode(',', $_GET['categories']) : null;
        HttpJson::ok($this->svc['notifications']->stream($uid, $since, $limit, $cats));
    }
    public function ack()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        $this->svc['notifications']->ack($uid, array_map('intval', $in['event_ids'] ?? []));
        HttpJson::ok();
    }
}
