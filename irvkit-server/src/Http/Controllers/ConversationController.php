<?php // src/Http/Controllers/ConversationController.php
declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;

final class ConversationController
{
    public function __construct(private array $svc) {}
    public function list()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $limit = (int)($_GET['limit'] ?? 20);
        $cursor = (int)($_GET['cursor'] ?? 0);
        HttpJson::ok(['items' => $this->svc['messages']->listConversations($uid, $limit, $cursor)]);
    }
    public function messages($m)
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $limit = (int)($_GET['limit'] ?? 50);
        $cursor = (int)($_GET['cursor'] ?? 0);
        $dir = (string)($_GET['direction'] ?? 'backward');
        HttpJson::ok(['items' => $this->svc['messages']->listMessages($uid, (int)$m['id'], $limit, $cursor, $dir)]);
    }
    public function markRead($m)
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        $this->svc['messages']->markRead($uid, (int)$m['id'], (int)($in['last_read_message_id'] ?? 0));
        HttpJson::ok();
    }
}
