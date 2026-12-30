<?php
declare(strict_types=1);
namespace App\Domain\Academic;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class EnrollmentAccess
{
    public function paid(User $user): Builder
    {
        return DB::table('pendaftar')->where('status_pembayaran','lunas')
            ->where(fn($q)=>$q->where('user_id',$user->id)
                ->orWhere(fn($legacy)=>$legacy->whereNull('user_id')->where('user_email',$user->email)));
    }

    public function assignedTasks(User $user): Builder
    {
        $q=DB::table('jurnal_peserta');
        if(!in_array($user->peran,['direktur','admin'],true)){
            $q->where(fn($scope)=>$scope->where('pengajar_id',$user->id)->orWhereNull('pengajar_id'));
        }
        return $q;
    }
}
