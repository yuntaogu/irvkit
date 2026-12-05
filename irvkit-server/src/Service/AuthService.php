<?php

declare(strict_types=1);

namespace Nova\Service;

use Nova\Domain\Repository\UserRepository;
use Nova\Infra\Security\Jwt;
use Nova\Domain\UserStatus;

final class AuthService
{
	public function __construct(private UserRepository $users, private $cfg) {}

	// public function register(string $email, string $handle, string $pass): array
	// {
	// 	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Invalid email');
	// 	if (!preg_match('/^[A-Za-z0-9_\.]{3,30}$/', $handle)) throw new \InvalidArgumentException('Invalid handle');
	// 	if (strlen($pass) < 8) throw new \InvalidArgumentException('Password too short');
	// 	$hash = password_hash($pass, PASSWORD_DEFAULT);
	// 	$id = $this->users->create($email, $handle, $hash);
	// 	return ['id' => $id, 'handle' => $handle, 'display_name' => null];
	// }
	public function register(string $email, string $handle, string $pass): array
	{
		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			throw new \InvalidArgumentException('Invalid email');
		}
		if (!preg_match('/^[A-Za-z0-9_\.]{3,30}$/', $handle)) {
			throw new \InvalidArgumentException('Invalid handle');
		}
		if (strlen($pass) < 8) {
			throw new \InvalidArgumentException('Password too short');
		}

		// 检查重复邮箱 / 用户名
		$this->assertUnique([
			'email'  => $email,
			'handle' => $handle
		]);

		$hash = password_hash($pass, PASSWORD_DEFAULT);
		$id = $this->users->create($email, $handle, $hash);

		return [
			'id' => $id,
			'handle' => $handle,
			'display_name' => null
		];
	}

	private function assertUnique(array $fields): void
	{
		foreach ($fields as $field => $value) {
			if ($value === '') continue; // 跳过空字段
			if ($this->users->checkDuplicate($field, $value)) {
				// 抛出统一的 ValidationException
				throw new \Nova\Service\ValidationException(
					[$field => ucfirst($field) . ' already exists.'],
					'Duplicate field detected'
				);
			}
		}
	}

	public function authenticate(string $idOrHandle, string $pass): ?array
	{
		$u = $this->users->findByEmailOrHandle($idOrHandle);
		if (!$u) return null;

		if (!password_verify($pass, $u['password_hash'] ?? '')) {
			return null;
		}
		// 按项目的状态约束，示例：已删除/禁用不允许登录
		// if (($u['status'] ?? '') === 'deleted') return null;
		// 状态校验：仅允许 ACTIVE 登录
		$status = (int)($u['status'] ?? UserStatus::ACTIVE);

		switch ($status) {
			case UserStatus::BANNED:
			case UserStatus::SUSPENDED:
				// 被封禁或暂停
				return null;

			case UserStatus::DELETED:
				// 已删除账户
				return null;

			case UserStatus::PENDING:
				// 未激活或待审核
				return null;

			case UserStatus::ACTIVE:
			default:
				// 允许登录
				break;
		}

		return $this->sanitizeUser($u);
	}

	private function sanitizeUser(array $u): array
	{
		return [
			'id'           => (int)$u['id'],
			'handle'       => $u['handle'],
			'display_name' => $u['display_name'] ?? null,
			'is_admin'     => (int)($u['is_admin'] ?? 0),
			'status'       => $u['status'] ?? null,
		];
	}

	/** 仅签发一对 token（和 refresh 存储），供任何场景复用 */
	public function issueTokens(int $uid): array
	{
		$access  = Jwt::signAccess(['sub' => $uid]);
		$refresh = Jwt::signRefresh(['sub' => $uid]);
		$this->users->storeRefresh($uid, hash('sha256', $refresh));

		return [
			'access_token'        => $access,
			'access_expires_in'   => (int)($_ENV['JWT_ACCESS_TTL']  ?? 900),
			'refresh_token'       => $refresh,
			'refresh_expires_in'  => (int)($_ENV['JWT_REFRESH_TTL'] ?? 1209600),
		];
	}

	public function login(string $idOrHandle, string $pass): array
	{
		$user = $this->authenticate($idOrHandle, $pass);
		if (!$user) {
			throw new \RuntimeException('Invalid credentials');
		}
		$tokens = $this->issueTokens($user['id']);

		return [
			'user' => $user,
		] + $tokens;
	}

	public function refresh(string $refresh): array
	{
		$hash = hash('sha256', $refresh);
		$u = $this->users->validateRefresh($hash);
		if (!$u) throw new \RuntimeException('Invalid refresh token');
		$access = Jwt::signAccess(['sub' => $u['id']]);
		return ['access_token' => $access, 'access_expires_in' => (int)($_ENV['JWT_ACCESS_TTL'] ?? 900)];
	}

	public function logout(int $uid, array $headers): void
	{
		$this->users->revokeRefreshByUser($uid, $headers['User-Agent'] ?? null);
	}

	public function changePassword(int $uid, string $oldPassword, string $newPassword): array
	{
		$this->users->changePassword($uid, $oldPassword, $newPassword);

		// 复用统一的签发逻辑（消除之前的重复）
		$tokens = $this->issueTokens($uid);

		$u = $this->users->findById($uid); // 可选：仅用于返回展示
		$user = $this->sanitizeUser($u ?? ['id' => $uid, 'handle' => null, 'display_name' => null, 'is_admin' => 0]);

		return [
			'user' => $user,
		] + $tokens;
	}

	// public function changePassword(int $uid, string $oldPassword, string $newPassword): array
	// {
	// 	// 委托仓储层做所有 DB 级操作
	// 	$this->users->changePassword($uid, $oldPassword, $newPassword);

	// 	// 旋转 token（与 login() 保持一致）
	// 	$access  = Jwt::signAccess(['sub' => $uid]);
	// 	$refresh = Jwt::signRefresh(['sub' => $uid]);
	// 	$this->users->storeRefresh($uid, hash('sha256', $refresh));

	// 	// 取回 user 基本信息用于返回（若不需要，可只返回 token）
	// 	$u = $this->users->findById($uid);

	// 	return [
	// 		'user' => [
	// 			'id'           => $u['id'] ?? $uid,
	// 			'handle'       => $u['handle']       ?? null,
	// 			'display_name' => $u['display_name'] ?? null,
	// 		],
	// 		'access_token'       => $access,
	// 		'access_expires_in'  => (int)($_ENV['JWT_ACCESS_TTL']  ?? 900),
	// 		'refresh_token'      => $refresh,
	// 		'refresh_expires_in' => (int)($_ENV['JWT_REFRESH_TTL'] ?? 1209600),
	// 	];
	// }
}
