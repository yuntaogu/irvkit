<?php // src/Infra/Repository/MySqlNotificationRepository.php
declare(strict_types=1);

namespace Nova\Infra\Repository;

use PDO;

final class MySqlNotificationRepository
{
    public function __construct(private PDO $pdo) {}

    public function emit(int $userId, string $category, string $refType, ?int $refId, ?string $title, ?string $body, ?array $meta): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO notification_events(user_id,category,ref_type,ref_id,title,body,meta) VALUES(?,?,?,?,?,?,?)'
        );
        $st->execute([$userId, $category, $refType, $refId, $title, $body, $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null]);
        return (int)$this->pdo->lastInsertId();
    }

    public function stream(int $userId, int $sinceId, int $limit, ?array $categories = null): array
    {
        $sql = 'SELECT * FROM notification_events WHERE user_id=? AND id>?';
        $params = [$userId, $sinceId];
        if ($categories && count($categories) > 0) {
            $in = implode(',', array_fill(0, count($categories), '?'));
            $sql .= " AND category IN ($in)";
            $params = array_merge($params, $categories);
        }
        $sql .= ' ORDER BY id ASC LIMIT ?';
        $params[] = $limit;
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markRead(int $userId, array $ids): void
    {
        if (empty($ids)) return;
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $this->pdo->prepare("UPDATE notification_events SET is_read=1 WHERE user_id=? AND id IN ($in)");
        $st->execute(array_merge([$userId], $ids));
    }

    public function unreadCounters(int $userId): array
    {
        $st = $this->pdo->prepare("SELECT category, COUNT(*) c FROM notification_events WHERE user_id=? AND is_read=0 GROUP BY category");
        $st->execute([$userId]);
        $byCat = [];
        $total = 0;
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $byCat[$row['category']] = (int)$row['c'];
            $total += (int)$row['c'];
        }
        $byCat['total'] = $total;
        return $byCat;
    }
}
