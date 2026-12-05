<?php

declare(strict_types=1);

namespace Nova\Infra\Repository;

use PDO;

final class MySqlFollowRepository
{
    public function __construct(private PDO $pdo) {}

    // 统一列名（根据表结构）
    private const COL_FOLLOWEE = 'followee_id';

    public function add(int $follower, int $followee): void
    {
        // 可选：如果建了唯一索引可用 INSERT IGNORE
        $sql = 'INSERT INTO follows(follower_id, ' . self::COL_FOLLOWEE . ') VALUES(?, ?)';
        $st  = $this->pdo->prepare($sql);
        $st->execute([$follower, $followee]);
    }

    public function remove(int $follower, int $followee): void
    {
        $sql = 'DELETE FROM follows WHERE follower_id = ? AND ' . self::COL_FOLLOWEE . ' = ?';
        $st  = $this->pdo->prepare($sql);
        $st->execute([$follower, $followee]);
    }

    /** 谁关注了我（返回 user_id 列表） */
    public function followers(int $uid): array
    {
        $sql = 'SELECT follower_id FROM follows WHERE ' . self::COL_FOLLOWEE . ' = ?';
        $st  = $this->pdo->prepare($sql);
        $st->execute([$uid]);
        return array_column($st->fetchAll(PDO::FETCH_ASSOC), 'follower_id');
    }

    /** 我关注了谁（返回 user_id 列表） */
    public function following(int $uid): array
    {
        $sql = 'SELECT ' . self::COL_FOLLOWEE . ' AS followee_id FROM follows WHERE follower_id = ?';
        $st  = $this->pdo->prepare($sql);
        $st->execute([$uid]);
        return array_column($st->fetchAll(PDO::FETCH_ASSOC), 'followee_id');
    }

    /** 首页 feed 用：返回“我关注的用户 id 列表” */
    public function followedIds(int $uid): array
    {
        $sql = 'SELECT ' . self::COL_FOLLOWEE . ' AS followee_id FROM follows WHERE follower_id = ?';
        $st  = $this->pdo->prepare($sql);
        $st->execute([$uid]);
        return array_column($st->fetchAll(PDO::FETCH_ASSOC), 'followee_id');
    }
}
