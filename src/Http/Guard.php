<?php
declare(strict_types=1);

namespace Almutqon\Http;

// Satu tempat untuk cek hak akses per area. Memakai sesi yang sudah ada
// ($_SESSION['user'], ['pengajar'], ['admin']) tanpa mengubah cara login.
final class Guard
{
    public const PUBLIC = 'public';
    public const USER = 'user';
    public const PENGAJAR = 'pengajar';
    public const DIREKTUR = 'direktur';
    public const ADMIN = 'admin';

    public static function allows(string $level): bool
    {
        return match ($level) {
            self::PUBLIC => true,
            self::USER => !empty($_SESSION['user']),
            self::PENGAJAR => is_pengajar(),
            self::DIREKTUR => is_direktur(),
            self::ADMIN => is_admin(),
            default => false,
        };
    }

    // Tujuan redirect bila belum login untuk level tersebut.
    public static function loginUrl(string $level): string
    {
        return match ($level) {
            self::PENGAJAR, self::DIREKTUR => '/auth/login-pengajar.php',
            self::ADMIN => '/admin/login.php',
            default => '/auth/login.php',
        };
    }
}
