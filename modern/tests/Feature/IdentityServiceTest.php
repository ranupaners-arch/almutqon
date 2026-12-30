<?php

namespace Tests\Feature;

use App\Domain\Identity\IdentityService;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

final class IdentityServiceTest extends TestCase
{
    private function requireDisposableDatabase(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('almutqon_migration_test', DB::connection()->getDatabaseName(),
            'Identity tests must never write to a non-disposable database.');
    }

    public function test_allocation_requires_a_transaction(): void
    {
        $this->requireDisposableDatabase();
        $this->expectException(LogicException::class);
        app(IdentityService::class)->allocateEnrollmentId(2026, 'offline');
    }

    public function test_existing_id_contract_and_transaction_rollback(): void
    {
        $this->requireDisposableDatabase();
        $service = app(IdentityService::class);
        $scope = 'enrollment:97:01:99';
        $before = DB::table('identity_sequences')->where('scope', $scope)->value('current_value');
        DB::beginTransaction();
        try {
            $member = $service->allocateMemberId();
            $this->assertMatchesRegularExpression('/^[0-9]{10}$/', $member);
            $one = $service->allocateEnrollmentId(2097, 'offline', '99');
            $two = $service->allocateEnrollmentId(2097, 'offline', '99');
            $this->assertMatchesRegularExpression('/^970199[0-9]{4}$/', $one);
            $this->assertSame((int) substr($one, 6) + 1, (int) substr($two, 6));
            $this->assertMatchesRegularExpression('/^9790[0-9]{6}$/', $service->allocateStaffId(2097));

            $id = DB::table('users')->insertGetId([
                'name' => 'Migration test',
                'email' => 'migration-'.bin2hex(random_bytes(8)).'@example.test',
            ]);
            $assigned = $service->ensureMemberId((int) $id);
            $this->assertSame($assigned, $service->ensureMemberId((int) $id));
            $this->assertSame($assigned, DB::table('users')->where('id', $id)->value('member_id'));
        } finally {
            DB::rollBack();
        }
        $this->assertSame($before, DB::table('identity_sequences')->where('scope', $scope)->value('current_value'));
    }
}
