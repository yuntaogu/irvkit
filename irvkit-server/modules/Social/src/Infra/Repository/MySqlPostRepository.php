<?php

declare(strict_types=1);

namespace Modules\Social\src\Infra\Repository;

use PDO;
use Modules\Social\src\Domain\Repository\PostRepository;

final class MySqlPostRepository implements PostRepository
{
    private PDO $pdo;

    /** 只接收 PDO，不在仓储里创建连接 */
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getFeed(int $limit = 20, int $offset = 0): array
    {
        $limit  = max(1, min(100, (int)$limit));
        $offset = max(0, (int)$offset);

        $sql = "SELECT
              p.id,
              p.user_id,
              p.content,
              COALESCE(p.likes, 0)          AS likes,
              COALESCE(p.reposts, 0)        AS reposts,
              p.status,
              p.replies_count,
              p.created_at,
              u.handle                       AS author_handle,
              u.display_name                 AS author_display_name,
              u.avatar                       AS author_avatar
            FROM social_posts p
            /* 用 LEFT JOIN，保证帖子都能出来；如需只要正常用户，把 u.status=1 放到 ON 里 */
            LEFT JOIN users u
              ON u.id = p.user_id
              AND u.status = 1  -- 如需过滤仅正常用户，放在 ON，而不是 WHERE */
            WHERE p.status = 1               -- 视业务决定是否保留
            ORDER BY p.id DESC
            LIMIT :limit OFFSET :offset";

        $st = $this->pdo->prepare($sql);
        $st->bindValue(':limit',  $limit,  \PDO::PARAM_INT);
        $st->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $st->execute();

        $rows = $st->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        $items = array_map(static function (array $r): array {
            // 兜底：当用户行缺失时 handle/display_name 可能为 null
            return [
                'id'            => (int)$r['id'],
                'user_id'       => (int)$r['user_id'],
                'content'       => (string)$r['content'],
                'likes'         => (int)$r['likes'],
                'reposts'       => (int)$r['reposts'],
                'status'        => (int)$r['status'],
                'replies_count' => (int)$r['replies_count'],
                'created_at'    => (string)$r['created_at'],
                'author' => [
                    'id'           => (int)$r['user_id'],
                    'handle'       => (string)($r['author_handle'] ?? ''),       
                    'display_name' => $r['author_display_name'] ?? null,
                    'avatar'       => $r['author_avatar'] ?? null,
                ],
            ];
        }, $rows);

        return $items;
    }

    public function create(int $userId, string $content): array
    {
        $stmt = $this->pdo->prepare('INSERT INTO social_posts (user_id, content) VALUES (?, ?)');
        $stmt->execute([$userId, $content]);
        $id = (int)$this->pdo->lastInsertId();
        return ['id' => $id, 'user_id' => $userId, 'content' => $content, 'likes' => 0];
    }

    public function like(int $id): array
    {
        $this->pdo->prepare('UPDATE social_posts SET likes = likes + 1 WHERE id = ?')->execute([$id]);
        $stmt = $this->pdo->prepare('SELECT * FROM social_posts WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function updateStatus(int $id, int $status): bool
    {
        $stmt = $this->pdo->prepare('UPDATE social_posts SET status=? WHERE id=?');
        return $stmt->execute([$status, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM social_posts WHERE id=?');
        return $stmt->execute([$id]);
    }

    public function exists(int $postId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM social_posts WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $postId]);
        return (bool) $stmt->fetchColumn();
    }

    public function incReplies(int $postId, int $delta): bool
    {
        // 限制增减幅度，防止误操作
        if ($postId <= 0 || $delta === 0) {
            return false;
        }

        // 防止数量被减成负数：只允许结果 >= 0
        // 如果数据库支持 CHECK，可以省略这里逻辑
        $sql = "UPDATE social_posts
               SET replies_count = GREATEST(replies_count + :delta, 0)
             WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':delta', $delta, \PDO::PARAM_INT);
        $stmt->bindValue(':id', $postId, \PDO::PARAM_INT);

        return $stmt->execute();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, user_id, content, created_at, likes, reposts, replies_count, status
           FROM social_posts
          WHERE id = :id
          LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * 读取一个帖子的详情（主贴+作者，评论懒加载，不统计总数）
     *
     * @param int         $postId  帖子ID
     * @param int         $limit   返回多少条评论（建议 20，最大 100）
     * @param string|null $cursor  上一次返回的游标（opaque 字符串）；首次加载传 null
     * @return array|null
     *
     * 返回：
     * [
     *   'post' => [..., 'author'=>[...] ],
     *   'comments' => [ [ ..., 'user'=>[...]], ... ],
     *   'next_cursor' => 'opaque-string-or-null',
     *   'has_more' => bool
     * ]
     */
    public function getPostDetail(int $postId, int $limit = 20, ?string $cursor = null): ?array
    {
        $limit  = max(1, min(100, $limit));
        $need   = $limit + 1; // 多取1条用于判断 has_more

        // --- 1) 主贴 + 作者信息（仅可见） ---
        $sqlPost = <<<SQL
            SELECT 
                p.id, p.user_id, p.content, p.likes, p.created_at, p.reposts, p.replies_count, p.status,
                u.id   AS author_id, u.handle AS author_handle, u.display_name AS author_display_name, u.avatar AS author_avatar
            FROM social_posts p
            JOIN users u ON u.id = p.user_id
            WHERE p.id = :id AND p.status = 1
            LIMIT 1
            SQL;
        $stmt = $this->pdo->prepare($sqlPost);
        $stmt->execute([':id' => $postId]);
        $post = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$post) return null;

        // --- 2) 解析游标（格式：base64("ts|id")）---
        $curTs = null;
        $curId = null;
        if ($cursor) {
            $decoded = base64_decode(strtr($cursor, '-_', '+/'), true);
            if ($decoded !== false) {
                [$curTs, $curId] = array_pad(explode('|', $decoded, 2), 2, null);
                if ($curTs !== null && $curId !== null) {
                    // 合法性简单校验
                    $dt = \DateTime::createFromFormat('Y-m-d H:i:s', $curTs);
                    if (!$dt || !ctype_digit($curId)) {
                        $curTs = $curId = null;
                    }
                } else {
                    $curTs = $curId = null;
                }
            }
        }

        // --- 3) 构建评论查询（正序：从旧到新），懒加载 > (ts, id) ---
        $whereCursor = '';
        $params = [':pid' => $postId];
        if ($curTs !== null && $curId !== null) {
            $whereCursor = 'AND (c.created_at > :cts OR (c.created_at = :cts AND c.id > :cid))';
            $params[':cts'] = $curTs;
            $params[':cid'] = (int)$curId;
        }

        $sqlComments = <<<SQL
            SELECT 
                c.id, c.post_id, c.user_id, c.content, c.created_at, c.status,
                u.id AS u_id, u.handle, u.display_name, u.avatar
            FROM social_comments c
            JOIN users u ON u.id = c.user_id
            WHERE c.post_id = :pid AND c.status = 1
            {$whereCursor}
            ORDER BY c.created_at ASC, c.id ASC
            LIMIT {$need}
            SQL;

        $stmt = $this->pdo->prepare($sqlComments);
        foreach ($params as $k => $v) {
            $type = is_int($v) ? \PDO::PARAM_INT : \PDO::PARAM_STR;
            $stmt->bindValue($k, $v, $type);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $hasMore = false;
        if (count($rows) > $limit) {
            $hasMore = true;
            array_pop($rows); // 去掉多取的那条
        }

        $comments = [];
        foreach ($rows as $r) {
            $comments[] = [
                'id'         => (int)$r['id'],
                'post_id'    => (int)$r['post_id'],
                'user_id'    => (int)$r['user_id'],
                'content'    => $r['content'],
                'created_at' => $r['created_at'],
                'status'     => (int)$r['status'],
                'user'       => [
                    'id'           => (int)$r['u_id'],
                    'handle'       => $r['handle'],
                    'display_name' => $r['display_name'],
                    'avatar'       => $r['avatar'],
                ],
            ];
        }

        // --- 4) 生成下一个游标 ---
        $nextCursor = null;
        if ($hasMore && !empty($comments)) {
            $last = end($comments);
            $cts  = $last['created_at'];      // 'Y-m-d H:i:s'
            $cid  = (string)$last['id'];
            $nextCursor = rtrim(strtr(base64_encode($cts . '|' . $cid), '+/', '-_'), '='); // URL-safe
        }

        return [
            'post' => [
                'id'            => (int)$post['id'],
                'user_id'       => (int)$post['user_id'],
                'content'       => $post['content'],
                'likes'         => (int)$post['likes'],
                'created_at'    => $post['created_at'],
                'reposts'       => (int)$post['reposts'],
                'replies_count' => (int)$post['replies_count'],
                'status'        => (int)$post['status'],
                'author'        => [
                    'id'           => (int)$post['author_id'],
                    'handle'       => $post['author_handle'],
                    'display_name' => $post['author_display_name'],
                    'avatar'       => $post['author_avatar'],
                ],
            ],
            'comments'   => $comments,
            'next_cursor' => $nextCursor,
            'has_more'   => $hasMore,
        ];
    }
}
