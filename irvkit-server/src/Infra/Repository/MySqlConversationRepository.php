<?php // src/Infra/Repository/MySqlConversationRepository.php
declare(strict_types=1);

namespace Nova\Infra\Repository;

use PDO;

final class MySqlConversationRepository
{
    public function __construct(private PDO $pdo) {}

    // src/Infra/Repository/MySqlConversationRepository.php
    public function ensureDmConversation(int $u1, int $u2): int
    {
        // 先查是否已有 1v1 会话
        $sql = "SELECT c.id
                FROM conversations c
                JOIN conversation_participants p1 ON c.id=p1.conversation_id AND p1.user_id=?
                JOIN conversation_participants p2 ON c.id=p2.conversation_id AND p2.user_id=?
                WHERE c.kind='dm' LIMIT 1";
        $st = $this->pdo->prepare($sql);
        $st->execute([$u1, $u2]);
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        if ($row) return (int)$row['id'];

        // 没有则新建
        $this->pdo->prepare("INSERT INTO conversations(kind) VALUES('dm')")->execute();
        $cid = (int)$this->pdo->lastInsertId();
        $this->addParticipant($cid, $u1);
        $this->addParticipant($cid, $u2);
        return $cid;
    }

    public function addParticipant(int $convId, int $userId): void
    {
        $this->pdo->prepare(
            "INSERT IGNORE INTO conversation_participants(conversation_id,user_id) VALUES(?,?)"
        )->execute([$convId, $userId]);
    }

    public function listByUser(int $userId, int $limit, int $cursor = 0): array
    {
        // 根据最近一条 message 的 id/created_at 倒序；join participants
        return [];
    }

    public function isParticipant(int $convId, int $userId): bool
    {
        /* SELECT 1 FROM conversation_participants ... */
        return true;
    }

    public function updateLastRead(int $convId, int $userId, int $lastMsgId): void
    { /* UPDATE conversation_participants ... */
    }
}
