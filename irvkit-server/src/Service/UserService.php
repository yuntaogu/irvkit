<?php

declare(strict_types=1);

namespace Nova\Service;

use Nova\Infra\Repository\MySqlUserRepository;

final class UserService
{
    public function __construct(
        private MySqlUserRepository $users
    ) {}

    public function getMe(int $uid): ?array
    {
        return $this->users->findById($uid);
    }

    public function findById(int $uid): ?array
    {
        return $this->users->findById($uid);
    }

    public function findByHandle(string $handle): ?array
    {
        // 需要仓库支持（见下面接口 & 实现）
        return $this->users->findByHandle($handle);
    }


    public function setAvatar(int $userId, string $relativeUrl): void
    {
        $this->users->updateAvatar($userId, $relativeUrl);
    }

    public function updateFields(int $uid, array $fields): void
    {
        $ok = $this->users->updateById($uid, $fields);
        if (!$ok) {
            throw new \RuntimeException('Failed to update user fields.');
        }
    }

    /** 软删除：停用账号、清空个人信息与头像、撤销会话 */
    public function deleteAccount(int $userId): void
    {
        // 1) 取出用户，拿到 avatar，先删除文件
        $u = $this->users->findById($userId);
        if ($u && !empty($u['avatar'])) {
            $this->removeAvatarFiles($u['avatar']);
        }

        // 2) 软删除数据（停用 + 匿名化）
        $this->users->softDelete($userId);

        // 3) 撤销登录（如果有 refresh token 存储，这里应连带清理）
        // 交给 AuthService 也可以，这里留接口即可
    }

    private function removeAvatarFiles(string $avatarValue): void
    {
        $baseDir = rtrim($this->config['uploads']['avatar_dir'] ?? '', '/');
        if (!$baseDir || $avatarValue === '') return;

        // 解析出 key（形如 "uid/hash"）
        $key = $this->extractAvatarKey($avatarValue);
        if ($key === null) return;

        $prefix = $baseDir . '/' . $key; // => storage/avatars/{uid}/{hash}
        $sizes  = $this->config['uploads']['sizes'] ?? [512, 256, 128, 64];

        // 删除多尺寸
        foreach ($sizes as $sz) {
            $f = "{$prefix}_{$sz}.webp";
            if (is_file($f)) @unlink($f);
        }
        // 删除原图（可选存在）
        $orig = "{$prefix}_orig.webp";
        if (is_file($orig)) @unlink($orig);

        // 目录清理：如果 {uid} 目录空了，顺带删掉
        $dir = dirname($prefix); // storage/avatars/{uid}
        if (is_dir($dir)) {
            $it = new \FilesystemIterator($dir);
            if (!$it->valid()) @rmdir($dir);
        }
    }

    /** 从存储值中提取 avatar key（"uid/hash"）。无法解析则返回 null。 */
    private function extractAvatarKey(string $stored): ?string
    {
        // 新格式：已经是 key
        if (preg_match('#^\d+/[A-Za-z0-9]+$#', $stored)) {
            return $stored;
        }

        // 常见旧格式 URL（公开或受保护）、或本地路径：
        // .../avatars/{uid}/{hash}_{size|orig}.webp
        if (preg_match('#/avatars/(\d+)/([A-Za-z0-9]+)_(?:\d+|orig)\.webp$#', $stored, $m)) {
            return "{$m[1]}/{$m[2]}";
        }

        return null;
    }

    public function countAll(): int
    {
        return $this->users->countAll();
    }

    public function getAll(int $offset, int $limit): array
    {
        return $this->users->getAll($offset, $limit);
    }

    public function countFiltered(string $q = '', string $status = ''): int
    {
        return $this->users->countFiltered($q, $status);
    }

    public function getFiltered(string $q = '', string $status = '', int $offset = 0, int $limit = 20, string $sort = 'created_at', string $order = 'desc'): array
    {
        return $this->users->getFiltered($q, $status, $offset, $limit, $sort, $order);
    }

    public function countByStatus(int $status): int
    {
        return $this->users->countByStatus($status);
    }
    public function countAdmins(): int
    {
        return $this->users->countAdmins();
    }
    public function latestUsers(int $limit = 10): array
    {
        return $this->users->latestUsers($limit);
    }
}
