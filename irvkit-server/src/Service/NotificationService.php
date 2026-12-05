<?php // src/Service/NotificationService.php
declare(strict_types=1);

namespace Nova\Service;

final class NotificationService
{
    public function __construct(private $notifs) {}

    public function stream(int $userId, int $sinceId, int $limit, ?array $categories): array
    {
        $items = $this->notifs->stream($userId, $sinceId, $limit, $categories);
        $nextSince = $sinceId;
        foreach ($items as $it) {
            $nextSince = max($nextSince, (int)$it['id']);
        }
        $counters = $this->notifs->unreadCounters($userId);
        return ['items' => $items, 'next_since_id' => $nextSince, 'unread_counters' => $counters];
    }

    public function ack(int $userId, array $eventIds): void
    {
        $this->notifs->markRead($userId, $eventIds);
    }
}
