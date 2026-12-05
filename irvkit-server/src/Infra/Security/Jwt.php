<?php

declare(strict_types=1);

namespace Nova\Infra\Security;

use Firebase\JWT\JWT as FJWT;
use Firebase\JWT\Key;

final class Jwt
{
    public static function signAccess(array $claims): string
    {
        $now = time();
        $payload = $claims + [
            'iss' => $_ENV['JWT_ISS'],
            'aud' => $_ENV['JWT_AUD'],
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + (int)$_ENV['JWT_ACCESS_TTL']
        ];
        return FJWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');
    }
    public static function signRefresh(array $claims): string
    {
        $now = time();
        $payload = $claims + [
            'iss' => $_ENV['JWT_ISS'],
            'aud' => $_ENV['JWT_AUD'],
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + (int)$_ENV['JWT_REFRESH_TTL'],
            'typ' => 'refresh'
        ];
        return FJWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');
    }
    public static function verifyAccess(string $jwt)
    {
        try {
            return (array)FJWT::decode($jwt, new Key($_ENV['JWT_SECRET'], 'HS256'));
        } catch (\Throwable $e) {
            return null;
        }
    }
}
