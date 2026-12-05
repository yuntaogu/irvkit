<?php // src/Service/MessageService.php
declare(strict_types=1);
namespace Nova\Service;

final class MessageService {
  public function __construct(
    private $convs,      // MySqlConversationRepository
    private $messages,   // MySqlMessageRepository
    private $notifs      // MySqlNotificationRepository
  ){}

  public function sendToUser(int $fromUid, int $toUid, string $body, string $type='text', ?array $meta=null): array {
    if ($fromUid === $toUid) throw new \InvalidArgumentException('Cannot message yourself');
    $convId = $this->convs->ensureDmConversation($fromUid, $toUid);
    $msgId  = $this->messages->send($convId, $fromUid, $type, trim($body), $meta);
    $this->notifs->emit($toUid, 'message', 'conversation', $convId, null, mb_substr($body,0,120), ['message_id'=>$msgId,'from'=>$fromUid]);
    return ['conversation_id'=>$convId,'message_id'=>$msgId];
  }

  public function sendInConversation(int $fromUid, int $convId, string $body, string $type='text', ?array $meta=null): int {
    if(!$this->convs->isParticipant($convId,$fromUid)) throw new \RuntimeException('Forbidden');
    $msgId = $this->messages->send($convId, $fromUid, $type, trim($body), $meta);
    
    return $msgId;
  }

  public function listConversations(int $userId, int $limit, int $cursor=0): array {
    return $this->convs->listByUser($userId,$limit,$cursor);
  }

  public function listMessages(int $userId, int $convId, int $limit, int $cursor=0, string $direction='backward'): array {
    if(!$this->convs->isParticipant($convId,$userId)) throw new \RuntimeException('Forbidden');
    return $this->messages->list($convId,$limit,$cursor,$direction);
  }

  public function markRead(int $userId, int $convId, int $lastMsgId): void {
    if(!$this->convs->isParticipant($convId,$userId)) throw new \RuntimeException('Forbidden');
    $this->convs->updateLastRead($convId,$userId,$lastMsgId);
  }
}