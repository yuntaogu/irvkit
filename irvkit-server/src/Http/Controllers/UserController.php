<?php
// UserController.php
declare(strict_types=1);

namespace Nova\Http\Controllers;

use Nova\Util\HttpJson;
use Nova\Util\Image;

final class UserController
{
    public function __construct(private array $svc) {}

    public function getByHandle($m)
    {
        HttpJson::ok(['handle' => $m['handle'] ?? null]);
    }
    public function getById($m)
    {
        HttpJson::ok(['id' => (int)($m['id'] ?? 0)]);
    }

    /**
     * GET /api/v1/me
     * 返回当前登录用户的基本资料（display_name / bio）
     */
    public function me()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        if (!$uid) return HttpJson::error(401, 'UNAUTHORIZED', 'Login required');

        try {
            $u = $this->svc['users']->getMe($uid); // id, handle, display_name, bio, avatar ...
            if (!$u) return HttpJson::error(404, 'NOT_FOUND', 'User not found');

            // ==== 关键：构造 avatar_url ====
            $avatarUrl = null;
            if (!empty($u['avatar'])) {
                // 如果数据库里存的是完整 URL（http/https），就直接返回它
                if (preg_match('#^https?://#i', $u['avatar'])) {
                    $avatarUrl = $u['avatar'];
                } else {
                    // 否则走已经实现的动态头像接口（匿名可读）
                    // 例如固定给 256 尺寸：
                    $origin = $this->getOrigin(); // 已有的取站点 origin 的工具
                    $avatarUrl = $origin . "/users/{$u['id']}/avatar";
                    // 可选：带个版本号，避免缓存
                    // $avatarUrl .= "&v=" . time();
                }
            }

            HttpJson::ok([
                'id'            => (int)$u['id'],
                'handle'        => $u['handle'],
                'display_name'  => $u['display_name'] ?? null,
                'bio'           => $u['bio'] ?? null,
                'avatar_url'    => $avatarUrl,  // <<< 必须给出
            ]);
        } catch (\Throwable $e) {
            HttpJson::error(500, 'SERVER_ERROR', $e->getMessage());
        }
    }

    // public function me()
    // {
    //     $uid = (int)($_SERVER['auth_user_id'] ?? 0);
    //     if (!$uid) return HttpJson::error(401, 'UNAUTHORIZED', 'Login required');

    //     try {
    //         $u = $this->svc['users']->getMe($uid);
    //         if (!$u) return HttpJson::error(404, 'NOT_FOUND', 'User not found');

    //         $avatarUrl = null;
    //         if (!empty($u['avatar'])) {
    //             // $avatarUrl = $this->absoluteUrl("/api/v1/users/{$u['id']}/avatar");
    //             // 只是返回入口地址；要 256/128 交给客户端加 ?size= 即可
    //         }

    //         HttpJson::ok([
    //             'id'           => (int)$u['id'],
    //             'handle'       => $u['handle'],
    //             'display_name' => $u['display_name'] ?? null,
    //             'bio'          => $u['bio'] ?? null,
    //             'avatar_url'   => $avatarUrl,
    //         ]);
    //     } catch (\Throwable $e) {
    //         HttpJson::error(500, 'SERVER_ERROR', $e->getMessage());
    //     }
    // }

    /** 组装当前请求的 origin (http(s)://host[:port]) */
    private function getOrigin(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
        return $scheme . '://' . $host;
    }

    public function updateMe()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        if (!$uid) return HttpJson::error(401, 'UNAUTHORIZED', 'Login required');

        $in = json_decode(file_get_contents('php://input'), true) ?? [];
        $fields = [];

        if (array_key_exists('display_name', $in)) {
            $name = trim((string)$in['display_name']);
            if ($name === '') return HttpJson::error(400, 'INVALID_NAME', 'Display name required');
            if (mb_strlen($name) > 80) return HttpJson::error(400, 'INVALID_NAME', 'Too long');
            $fields['display_name'] = $name;
        }
        if (array_key_exists('bio', $in)) {
            $bio = trim((string)$in['bio']);
            if (mb_strlen($bio) > 280) return HttpJson::error(400, 'INVALID_BIO', 'Too long');
            $fields['bio'] = $bio;
        }

        if (!$fields) return HttpJson::error(400, 'EMPTY_UPDATE', 'No data to update');

        try {
            $this->svc['users']->updateFields($uid, $fields);
            HttpJson::ok(['ok' => true, 'updated' => array_keys($fields)]);
        } catch (\Throwable $e) {
            HttpJson::error(500, 'UPDATE_FAILED', $e->getMessage());
        }
    }

    /** POST /api/v1/users/avatar */
    public function avatar()
    {
        $uid = (int)($_SERVER['auth_user_id'] ?? 0);
        if (!$uid) return HttpJson::error(401, 'UNAUTHORIZED', 'Login required');

        $debug = true;
        $log = [];

        // Read configs
        $cfg      = $this->svc['config']['uploads'] ?? [];
        $baseDir  = rtrim($cfg['avatar_dir'] ?? (__DIR__ . '/../../../storage/avatars'), '/');
        $maxSize  = $cfg['max_size'] ?? (5 * 1024 * 1024);
        $allowed  = $cfg['allowed_mime'] ?? ['image/jpeg', 'image/png', 'image/webp'];
        $sizes    = $cfg['sizes'] ?? [512, 256, 128, 64];
        $forceWebp = (bool)($cfg['force_webp'] ?? true);
        $keepOrig = (bool)($cfg['keep_original'] ?? true); // Keep uploaded files or not.

        if (!isset($_FILES['file'])) {
            return HttpJson::error(400, 'NO_FILE', 'Missing "file" field', $debug ? ['_FILES' => $_FILES] : null);
        }
        $f = $_FILES['file'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return HttpJson::error(400, 'UPLOAD_ERROR', 'code ' . $f['error'], $debug ? ['file' => $f] : null);
        }
        $tmp = $f['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            return HttpJson::error(400, 'INVALID_UPLOAD', 'Not an uploaded file', $debug ? ['tmp' => $tmp] : null);
        }

        // MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $tmp);
        finfo_close($finfo);
        $size  = (int)$f['size'];
        $log['mime'] = $mime;
        $log['size'] = $size;

        if ($size <= 0 || $size > $maxSize) return HttpJson::error(400, 'FILE_TOO_LARGE', "size=$size > $maxSize", $debug ? $log : null);
        if (!in_array($mime, $allowed, true)) return HttpJson::error(400, 'UNSUPPORTED_TYPE', "got: $mime", $debug ? $log : null);

        // User dir
        $userDir = $baseDir . '/' . $uid;
        if (!is_dir($userDir) && !@mkdir($userDir, 0777, true)) {
            $err = error_get_last()['message'] ?? 'unknown';
            return HttpJson::error(500, 'MKDIR_FAIL', "mkdir($userDir) $err", $debug ? $log : null);
        }
        if (!is_writable($userDir)) {
            return HttpJson::error(500, 'NOT_WRITABLE', "$userDir not writable", $debug ? $log : null);
        }

        // === Move to a folder ===
        $hash = bin2hex(random_bytes(8));
        $ext  = (str_contains($mime, 'png') ? 'png' : (str_contains($mime, 'webp') ? 'webp' : 'jpg'));
        $origUpload = $userDir . '/' . $hash . "_orig_src.$ext";

        if (!@move_uploaded_file($tmp, $origUpload)) {
            $err = error_get_last()['message'] ?? 'unknown';
            return HttpJson::error(500, 'MOVE_FAILED', "move_uploaded_file failed: $err", $debug ? ['dest' => $origUpload] + $log : null);
        }


        $src = Image::load($origUpload, $mime);
        if (!$src) return HttpJson::error(400, 'DECODE_FAIL', 'Cannot decode image', $debug ? ['orig' => $origUpload] + $log : null);

        // Create multi-size webp
        $savedAny = false;
        if ($forceWebp) {
            $std = Image::resizeToMax($src, max($sizes));
            if (!Image::saveWebp($std, $userDir . '/' . $hash . '_orig.webp', 85)) {
                $log['save_orig_webp'] = 'failed: ' . (error_get_last()['message'] ?? 'unknown');
            } else {
                $log['save_orig_webp'] = 'ok';
                $savedAny = true;
            }
            imagedestroy($std);
        }

        foreach ($sizes as $sz) {
            $im = Image::resizeToMax($src, $sz);
            $path = $userDir . '/' . $hash . "_{$sz}.webp";
            if (!Image::saveWebp($im, $path, 85)) {
                $log["save_$sz"] = 'failed: ' . (error_get_last()['message'] ?? 'unknown');
            } else {
                $log["save_$sz"] = 'ok';
                $savedAny = true;
            }
            imagedestroy($im);
        }
        imagedestroy($src);

        if (!$savedAny) {
            return HttpJson::error(500, 'SAVE_FAIL', 'all webp saves failed', $debug ? $log : null);
        }

    
        $mainSize = in_array(256, $sizes, true) ? 256 : $sizes[0];
        $mainKey  = $hash . "_{$mainSize}.webp";
        $this->svc['users']->setAvatar($uid, $mainKey);

        if (!$keepOrig && file_exists($origUpload)) {
            @unlink($origUpload);
            $log['orig_deleted'] = true;
        } else {
            $log['orig_kept'] = basename($origUpload);
        }

        return HttpJson::ok([
            'avatar' => [
                'main'     => $mainKey,
                'variants' => array_map(fn($s) => $hash . "_{$s}.webp", $sizes),
            ],
            'debug' => $debug ? array_merge($log, [
                'disk_dir'  => $userDir,
                'gd_webp'   => function_exists('imagewebp'),
            ]) : null,
        ]);
    }

    public function avatarById($m)
    {
        $uid = (int)($m['id'] ?? 0);
        if ($uid <= 0) {
            http_response_code(400);
            return;
        }

        $user = $this->svc['users']->findById($uid);
        if (!$user) {
            http_response_code(404);
            return;
        }

        $avatar = $user['avatar'] ?? '';
        if (!$avatar) {
            http_response_code(404);
            return;
        }

        // Redirect 302 if the url is completed.
        if (preg_match('#^https?://#i', $avatar)) {
            header('Location: ' . $avatar, true, 302);
            return;
        }

        // Configs and folders
        $cfg   = $this->svc['config']['uploads'] ?? [];
        $dir   = rtrim($cfg['avatar_dir'] ?? dirname(__DIR__, 3) . '/storage/avatars/', '/') . "/{$uid}/";
        $sizes = $cfg['sizes'] ?? [512, 256, 128, 64];

        // file names and hash extends
        $stored = basename($avatar);                                  
        $ext    = strtolower(pathinfo($stored, PATHINFO_EXTENSION));
        if (preg_match('/^([a-f0-9]{16})_[0-9]+\.[^.]+$/i', $stored, $mm)) {
            $hash = $mm[1];
        } else {
            $hash = preg_replace('/(_[0-9]+)?\.[^.]+$/', '', $stored);
        }

        // size list
        $qSize = isset($_GET['size']) ? (int)$_GET['size'] : 0;
        $want  = [];
        if ($qSize > 0 && in_array($qSize, $sizes, true)) $want[] = $qSize;
        if (preg_match('/_([0-9]+)\.[^.]+$/', $stored, $m2)) {
            $dbSize = (int)$m2[1];
            if ($dbSize > 0) $want[] = $dbSize;
        }
        foreach ($sizes as $s) $want[] = $s;
        $want = array_values(array_unique($want));

        // List
        $candidates = [$stored];
        foreach ($want as $s) $candidates[] = "{$hash}_{$s}.{$ext}";
        $candidates = array_values(array_unique($candidates));

        $file = null;
        foreach ($candidates as $name) {
            $p1 = $dir . $name;
            if (is_file($p1)) {
                $file = $p1;
                break;
            }
            $p2 = realpath($p1);
            if ($p2 && is_file($p2)) {
                $file = $p2;
                break;
            }
        }
        if (!$file) {
            http_response_code(404);
            return;
        }

        // ETag / 304
        $etag = '"' . md5_file($file) . '"';
        header('Cache-Control: public, max-age=31536000, immutable');
        header('ETag: ' . $etag);
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
            http_response_code(304);
            return;
        }

        // MIME
        $mime = match ($ext) {
            'webp'        => 'image/webp',
            'jpg', 'jpeg'  => 'image/jpeg',
            'png'         => 'image/png',
            default       => (function () use ($file) {
                $fi = @finfo_open(FILEINFO_MIME_TYPE);
                $m  = $fi ? finfo_file($fi, $file) : 'application/octet-stream';
                if ($fi) finfo_close($fi);
                return $m ?: 'application/octet-stream';
            })(),
        };

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($file));
        readfile($file);
    }

    private static function isAbsPath(string $p): bool
    {
        return str_starts_with($p, '/')
            || preg_match('/^[A-Za-z]:[\/\\\\]/', $p) === 1; // Windows disk
    }

    public function avatarByHandle($m)
    {
        $handle = (string)($m['handle'] ?? '');
        if ($handle === '') {
            http_response_code(400);
            echo 'Bad handle';
            return;
        }

        $u = $this->svc['users']->findByHandle($handle);
        if (!$u) {
            http_response_code(404);
            return;
        }

        // Reuse byId
        $this->avatarById(['id' => $u['id']]);
    }
}
