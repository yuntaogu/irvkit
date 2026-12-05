<?php
// AuthController.php
declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;
use Nova\Service\ValidationException;

final class AuthController
{
    public function __construct(private array $svc) {}

    public function register()
    {
        $in = json_decode(file_get_contents('php://input'), true) ?? [];

        try {
            // Call: AuthService::register()
            $user = $this->svc['auth']->register(
                $in['email'] ?? '',
                $in['handle'] ?? '',
                $in['password'] ?? ''
            ); 

            // Success
            HttpJson::ok(['user' => $user]);
        } catch (ValidationException $e) {
            // Get some duplicate error
            HttpJson::error(409, 'DUPLICATE_FIELD', $in['email'] ?? $in['handle'] . ' already in use', [
                'fields' => $e->fields
            ]);
        } catch (\InvalidArgumentException $e) {
            // 
            HttpJson::error(422, 'INVALID_INPUT', $e->getMessage());
        } catch (\Throwable $e) {
            // Unknown error
            HttpJson::error(500, 'INTERNAL_ERROR', 'Unexpected error: ' . $e->getMessage());
        }
    }

    public function login()
    {
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        try {
            $res = $this->svc['auth']->login($in['email_or_handle'] ?? '', $in['password'] ?? '');
            HttpJson::ok($res);
        } catch (\Throwable $e) {
            HttpJson::error(401, 'UNAUTHORIZED', 'Invalid credentials');
        }
    }

    public function refresh()
    {
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        try {
            HttpJson::ok($this->svc['auth']->refresh($in['refresh_token'] ?? ''));
        } catch (\Throwable $e) {
            HttpJson::error(401, 'UNAUTHORIZED', 'Refresh token failed. Please Login.');
        }
    }

    public function logout()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        $this->svc['auth']->logout($uid, function_exists('getallheaders') ? getallheaders() : []);
        HttpJson::ok();
    }

    public function changePassword()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);

        // Get parameters from input
        $input = json_decode(file_get_contents('php://input'), true);
        $oldPassword = $input['oldPassword'] ?? '';
        $newPassword = $input['newPassword'] ?? '';

        if (!$uid || !$oldPassword || !$newPassword) {
            return HttpJson::error(400, 'invalid_params', 'Missing parameters' . "\n" . 'AUTH=' . $_SERVER['HTTP_AUTHORIZATION']);
        }

        try {
            $this->svc['auth']->changePassword($uid, $oldPassword, $newPassword);
            return HttpJson::ok(['message' => 'Success']);
        } catch (\Exception $e) {
            return HttpJson::error(400, 'modify_failed', $e->getMessage());
        }
    }

    public function deleteAccount()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        if (!$uid) return HttpJson::error(401, 'UNAUTHORIZED', 'Login required');

        // Optional
        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        if (!($in['confirm'] ?? false)) {
            return HttpJson::error(400, 'CONFIRM_REQUIRED', 'Please confirm delete');
        }

        try {
            // 1) Soft delete user
            $this->svc['users']->deleteAccount($uid);

            // 2) Logout
            $this->svc['auth']->logout($uid, function_exists('getallheaders') ? getallheaders() : []);

            HttpJson::ok(['message' => 'Account deleted']);
        } catch (\Throwable $e) {
            HttpJson::error(500, 'DELETE_FAILED', $e->getMessage());
        }
    }
}
