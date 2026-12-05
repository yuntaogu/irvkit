<?php // src/Infra/Repository/MySqlMessageRepository.php
declare(strict_types=1);

namespace Nova\Infra\Repository;

use PDO;

final class MySqlMessageRepository
{
    public function __construct(private PDO $pdo) {}

    public function send(int $convId, ?int $senderId, string $type, string $body, ?array $meta): int
    {
        $st = $this->pdo->prepare('INSERT INTO messages(conversation_id,sender_id,msg_type,body,meta) VALUES(?,?,?,?,?)');
        $st->execute([$convId, $senderId, $type, $body, $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null]);
        return (int)$this->pdo->lastInsertId();
    }

    public function list(int $convId, int $limit, int $cursor = 0, string $direction = 'backward'): array
    {
        if ($direction === 'forward' && $cursor > 0) {
            $st = $this->pdo->prepare('SELECT * FROM messages WHERE conversation_id=? AND id>? ORDER BY id ASC LIMIT ?');
            $st->execute([$convId, $cursor, $limit]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($cursor > 0) {
            $st = $this->pdo->prepare('SELECT * FROM messages WHERE conversation_id=? AND id<? ORDER BY id DESC LIMIT ?');
            $st->execute([$convId, $cursor, $limit]);
        } else {
            $st = $this->pdo->prepare('SELECT * FROM messages WHERE conversation_id=? ORDER BY id DESC LIMIT ?');
            $st->execute([$convId, $limit]);
        }
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        return $direction === 'forward' ? $rows : array_reverse($rows);
    }
}
