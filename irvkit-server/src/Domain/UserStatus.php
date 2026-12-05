<?php
declare(strict_types=1);

namespace Nova\Domain;

final class UserStatus
{
    // Correspond to users.status
    public const BANNED    = 0;
    public const ACTIVE    = 1;
    public const DELETED   = 2;
    public const PENDING   = 3;
    public const SUSPENDED = 4;

    /** Posts */
    public static function labels(): array
    {
        return [
            (string)self::BANNED    => 'Banned',
            (string)self::ACTIVE    => 'Active',
            (string)self::DELETED   => 'Deleted',
            (string)self::PENDING   => 'Pending',
            (string)self::SUSPENDED => 'Suspended',
        ];
    }

    /** Optional: colors for front end. */
    public static function colors(): array
    {
        return [
            (string)self::BANNED    => '#dc2626', // red-600
            (string)self::ACTIVE    => '#16a34a', // green-600
            (string)self::DELETED   => '#9ca3af', // gray-400
            (string)self::PENDING   => '#d97706', // amber-600
            (string)self::SUSPENDED => '#f97316', // orange-500
        ];
    }

    /** Map the query string to code ('' indicates no filtering) */
    public static function slugToCode(?string $slug): ?int
    {
        $map = [
            ''          => null,
            'banned'    => self::BANNED,
            'active'    => self::ACTIVE,
            'deleted'   => self::DELETED,
            'pending'   => self::PENDING,
            'suspended' => self::SUSPENDED,
        ];
        return $map[$slug ?? ''] ?? null;
    }
}