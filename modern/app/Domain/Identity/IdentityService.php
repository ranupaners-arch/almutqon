<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use Illuminate\Support\Facades\DB;
use LogicException;
use PDO;

/**
 * Transitional adapter: one source of truth for existing business IDs.
 * The caller owns the Laravel transaction and persists allocated IDs within it.
 * No endpoint exposes identity allocation during the migration pilot.
 */
final class IdentityService
{
    private function transactionPdo(): PDO
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        if ($connection->transactionLevel() < 1 || !$pdo->inTransaction()) {
            throw new LogicException('Identity allocation requires an active Laravel transaction.');
        }

        require_once dirname(base_path()).'/config/identity.php';

        return $pdo;
    }

    public function allocateMemberId(): string
    {
        $pdo = $this->transactionPdo();
        return \generate_member_id($pdo);
    }

    public function ensureMemberId(int $userId): string
    {
        $pdo = $this->transactionPdo();
        return \ensure_user_member_id($pdo, $userId);
    }

    public function allocateEnrollmentId(int|string $year, string $program, string|int $batch = '01'): string
    {
        $pdo = $this->transactionPdo();
        return \generate_enrollment_id($pdo, $year, $program, $batch);
    }

    public function allocateStaffId(int|string $year): string
    {
        $pdo = $this->transactionPdo();
        return \generate_staff_id($pdo, $year);
    }
}
