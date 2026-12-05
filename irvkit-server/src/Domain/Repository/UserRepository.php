<?php

declare(strict_types=1);

namespace Nova\Domain\Repository;
use Nova\Domain\UserStatus;

interface UserRepository
{
    public function create(string $email, string $handle, string $hash): int;
    public function findByEmailOrHandle(string $x): ?array;
    public function storeRefresh(int $uid, string $tokenHash): void;
    public function validateRefresh(string $hash): ?array;
    public function revokeRefreshByUser(int $uid, ?string $ua): void;
    public function changePassword(int $uid, string $oldPassword, string $newPassword): void;
    public function findById(int $uid): ?array;
    public function updateById(int $uid, array $fields): bool;
    public function findByHandle(string $handle): ?array;
    public function setAvatar(int $uid, string $filename): void;
}
