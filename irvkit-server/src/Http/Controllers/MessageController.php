<?php // src/Http/Controllers/MessageController.php
declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;

final class MessageController
{
    public function __construct(private array $svc) {}
    public function send()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        try {
            if (isset($in['to_user_id'])) {
                $res = $this->svc['messages']->sendToUser($uid, (int)$in['to_user_id'], (string)($in['body'] ?? ''), (string)($in['msg_type'] ?? 'text'), $in['meta'] ?? null);
                HttpJson::ok($res);
            } else {
                $msgId = $this->svc['messages']->sendInConversation($uid, (int)$in['conversation_id'], (string)($in['body'] ?? ''), (string)($in['msg_type'] ?? 'text'), $in['meta'] ?? null);
                HttpJson::ok(['conversation_id' => (int)$in['conversation_id'], 'message_id' => $msgId]);
            }
        } catch (\Throwable $e) {
            HttpJson::error(400, 'BAD_REQUEST', $e->getMessage());
        }
    }
}
