<?php
declare(strict_types=1);
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

final class User extends Authenticatable
{
    protected $table = 'users';
    protected $guarded = ['*'];
    protected $hidden = ['password', 'google_id', 'verif_staff_id'];
    protected function casts(): array
    {
        return ['aktif' => 'integer'];
    }
    public const STAFF_ROLES = ['pengajar', 'koor_mubtadi', 'koor_mutawassith', 'koor_mahir', 'koor_mutafawwiq', 'direktur', 'admin'];
}
