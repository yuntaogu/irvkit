<?php

declare(strict_types=1);

namespace Nova\Infra\Repository;

use Nova\Domain\Repository\UserRepository;
use Nova\Domain\UserStatus;

use PDO;

final class MySqlUserRepository implements UserRepository
{
    public function __construct(private PDO $pdo) {}
    public function create(string $email, string $handle, string $hash): int
    {
        $st = $this->pdo->prepare('INSERT INTO users(email,handle,password_hash) VALUES(?,?,?)');
        $st->execute([$email, $handle, $hash]);
        return (int)$this->pdo->lastInsertId();
    }
    public function findByEmailOrHandle(string $x): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE email=? OR handle=? LIMIT 1');
        $st->execute([$x, $x]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
    public function storeRefresh(int $uid, string $tokenHash): void
    {
        $st = $this->pdo->prepare('INSERT INTO auth_refresh_tokens(user_id, token_hash, issued_at, expires_at) VALUES(?,?,NOW(), DATE_ADD(NOW(), INTERVAL ? SECOND))');
        $st->execute([$uid, $tokenHash, (int)($_ENV['JWT_REFRESH_TTL'] ?? 1209600)]);
    }
    public function validateRefresh(string $hash): ?array
    {
        $st = $this->pdo->prepare('SELECT u.* FROM auth_refresh_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? AND t.revoked_at IS NULL AND t.expires_at>NOW() LIMIT 1');
        $st->execute([$hash]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function revokeRefreshByUser(int $uid, ?string $ua): void
    {
        $this->pdo->prepare('UPDATE auth_refresh_tokens SET revoked_at=NOW() WHERE user_id=?')->execute([$uid]);
    }

    /** @param array<string,mixed> $fields */
    public function updateFields(int $uid, array $fields): void
    {
        if (!$fields) return;

        $sets = [];
        $params = [':id' => $uid];
        foreach ($fields as $k => $v) {
            // 仅允许数据库中存在的列
            if (!in_array($k, ['display_name', 'bio'], true)) continue;
            $sets[] = "`$k` = :$k";
            $params[":$k"] = $v; // null 允许
        }
        if (!$sets) return;

        $sql = "UPDATE `users` SET " . implode(', ', $sets) . " WHERE `id` = :id LIMIT 1";
        $st  = $this->pdo->prepare($sql);
        $st->execute($params);
    }

    /**
     * 校验旧密码并更新为新密码；成功后失效该用户所有 refresh token。
     * 与 login() 风格一致：密码字段为 password_hash。
     */
    public function changePassword(int $uid, string $oldPassword, string $newPassword): void
    {
        // 读当前 hash
        $st = $this->pdo->prepare('SELECT password_hash FROM users WHERE id=? LIMIT 1');
        $st->execute([$uid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row['password_hash'])) {
            throw new \RuntimeException('Invalid credentials');
        }

        // 校验旧密
        if (!password_verify($oldPassword, $row['password_hash'])) {
            throw new \RuntimeException('Invalid credentials');
        }

        // 新旧不可相同
        if (password_verify($newPassword, $row['password_hash'])) {
            throw new \InvalidArgumentException('New password must be different from the old password');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        // 事务：更新密码 + 失效旧 refresh
        try {
            $this->pdo->beginTransaction();

            $up = $this->pdo->prepare('UPDATE users SET password_hash=?, updated_at=NOW() WHERE id=?');
            $up->execute([$newHash, $uid]);

            $rv = $this->pdo->prepare('UPDATE auth_refresh_tokens SET revoked_at=NOW() WHERE user_id=? AND revoked_at IS NULL');
            $rv->execute([$uid]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function findById(int $uid): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
        $st->execute([$uid]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateAvatar(int $userId, string $avatarUrl): void
    {
        $sql = "UPDATE users SET avatar = :avatar, updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':avatar' => $avatarUrl, ':id' => $userId]);
    }

    public function updateById(int $uid, array $fields): bool
    {
        if (empty($fields)) return false;

        $cols = [];
        $params = [];
        foreach ($fields as $k => $v) {
            $cols[] = "`$k` = ?";
            $params[] = $v;
        }
        $params[] = $uid;

        $sql = "UPDATE users SET " . implode(', ', $cols) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /** 软删除 + 匿名化（保留约束不破坏历史引用） */
    public function softDelete(int $userId): void
    {
        // 生成替代字段
        $surrogateHandle = 'deleted_' . $userId;
        $surrogateEmail  = 'deleted+' . $userId . '@example.local';

        $sql = "UPDATE users
            SET status = 0,
                display_name = NULL,
                bio = NULL,
                avatar = NULL,
                handle = :handle,
                email = :email,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':handle' => $surrogateHandle,
            ':email'  => $surrogateEmail,
            ':id'     => $userId
        ]);
    }

    /**
     * 返回 true 表示“该值已存在”（= 会重复），false 表示尚未被占用。
     * 用字段白名单防注入；利用唯一索引做到 O(logN) 查找。
     */
    public function checkDuplicate(string $field, string $value): bool
    {
        // 只能检查有索引/允许的字段
        static $allowed = ['email', 'handle']; // 以后有 phone 再加上 'phone'
        if (!in_array($field, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid field for duplicate check');
        }

        // 规范化（与写库规则保持一致）
        if ($field === 'email')   $value = strtolower(trim($value));
        if ($field === 'handle')  $value = trim($value);

        // 用唯一索引做存在性判断；LIMIT 1 避免多余扫描
        $sql = "SELECT 1 FROM users WHERE {$field} = :v LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':v' => $value]);

        return (bool) $stmt->fetchColumn();
    }

    public function existsBy(string $column, string $value): bool
    {
        static $allowed = ['email', 'handle', 'phone'];
        if (!in_array($column, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid lookup column');
        }

        $sql = "SELECT 1 FROM users WHERE {$column} = :v LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':v' => $value]);
        return (bool)$stmt->fetchColumn();
    }

    public function findByHandle(string $handle): ?array
    {
        $sql = 'SELECT id, handle, email, display_name, bio, avatar FROM users WHERE handle = ? LIMIT 1';
        $st = $this->pdo->prepare($sql);
        $st->execute([$handle]);
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function setAvatar(int $uid, string $filename): void
    {
        $sql = 'UPDATE users SET avatar = ? WHERE id = ?';
        $st = $this->pdo->prepare($sql);
        $st->execute([$filename, $uid]);
    }

    public function countAll(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM users WHERE updated_at IS NULL');
        return (int)$stmt->fetchColumn();
    }

    public function getAll(int $offset, int $limit): array
    {
        $sql = 'SELECT id, handle, display_name, email, status, is_admin, created_at
            FROM users
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit',  $limit,  \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * 这里用like查询效率会很低
     */
    public function countFiltered(string $q = '', string $statusSlug = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE 1=1';
        $params = [];

        if ($q !== '') {
            $sql .= ' AND (handle LIKE :q1 OR email LIKE :q2)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        if (null !== ($code = UserStatus::slugToCode($statusSlug))) {
            $sql .= ' AND status = :status';
            $params[':status'] = $code;
        }

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, $k === ':status' ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function getFiltered(string $q = '', string $statusSlug = '', int $offset = 0, int $limit = 20, string $sort = 'created_at', string $order = 'desc'): array
    {
        $allowedSorts = ['created_at', 'id', 'handle', 'email'];
        if (!in_array($sort, $allowedSorts, true)) $sort = 'created_at';
        $order  = strtolower($order) === 'asc' ? 'ASC' : 'DESC';

        $sql = 'SELECT id, handle, display_name, email, status, is_admin, created_at
            FROM users WHERE 1=1';
        $params = [];

        if ($q !== '') {
            $sql .= ' AND (handle LIKE :q1 OR email LIKE :q2)';
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        if (null !== ($code = UserStatus::slugToCode($statusSlug))) {
            $sql .= ' AND status = :status';
            $params[':status'] = $code;
        }

        $limit  = max(1, (int)$limit);
        $offset = max(0, (int)$offset);
        $sql   .= " ORDER BY {$sort} {$order} LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, $k === ':status' ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function countByStatus(int $status): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE status = :s');
        $stmt->bindValue(':s', $status, \PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function countAdmins(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) FROM users WHERE is_admin = 1');
        return (int)$stmt->fetchColumn();
    }

    public function latestUsers(int $limit = 10): array
    {
        $stmt = $this->pdo->prepare('
        SELECT id, handle, email, display_name, status, is_admin, created_at
        FROM users
        ORDER BY id DESC
        LIMIT :limit
    ');
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
