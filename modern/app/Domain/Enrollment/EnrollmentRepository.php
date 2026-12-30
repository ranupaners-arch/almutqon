<?php
declare(strict_types=1);
namespace App\Domain\Enrollment;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

final class EnrollmentRepository
{
    public function ownedBy(int $userId, string $email): Collection
    {
        return DB::table('pendaftar')->where(function ($query) use ($userId, $email): void {
            $query->where('user_id', $userId);
            if ($email !== '') {
                $query->orWhere(fn ($q) => $q->whereNull('user_id')->where('user_email', $email));
            }
        })->orderByDesc('id')->get([
            'id','enrollment_id','program','metode','biaya','status_pembayaran',
            'no_invoice','batas_bayar','created_at',
        ]);
    }
}
