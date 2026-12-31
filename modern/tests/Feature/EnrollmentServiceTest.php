<?php
namespace Tests\Feature;

use App\Domain\Enrollment\EnrollmentService;
use App\Domain\Enrollment\EnrollmentRepository;
use App\Domain\Enrollment\PricingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class EnrollmentServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', app()->environment());
        $this->assertSame('almutqon_migration_test', DB::connection()->getDatabaseName());
        DB::beginTransaction();
    }
    protected function tearDown(): void
    {
        if (DB::transactionLevel() > 0) DB::rollBack();
        parent::tearDown();
    }
    private function account(): int
    {
        return (int) DB::table('users')->insertGetId([
            'name'=>'Enrollment test','email'=>bin2hex(random_bytes(8)).'@example.test',
        ]);
    }
    private function form(string $code = ''): array
    {
        return ['program'=>'offline','metode'=>'Privat','nama'=>'Test Student',
            'jenis_kelamin'=>'Laki-laki','usia'=>20,'whatsapp'=>'0800000000',
            'jumlah_peserta'=>1,'metode_bayar'=>'qris','kode_diskon'=>$code];
    }
    public function test_pricing_parity_and_disabled_catalog(): void
    {
        $service = app(PricingService::class);
        $GLOBALS['pdo'] = DB::connection()->getPdo();
        require_once dirname(base_path()).'/config/pembayaran.php';
        foreach ([['offline','Privat',1],['offline','Non-Privat',5],['online','Privat',1],
            ['online','Non-Privat',1],['dauroh','Offline',40],['dauroh','Online',45]] as [$program,$method,$count]) {
            $this->assertSame(\hitung_biaya_kursus($program,$method,$count)['biaya'],
                $service->quote($program,$method,$count)['biaya']);
        }
        unset($GLOBALS['pdo']);
        DB::table('program_prices')->where('program','offline')->where('metode','Privat')->update(['aktif'=>0]);
        $this->expectException(ValidationException::class);
        $service->quote('offline','Privat',1);
    }
    public function test_registration_uses_server_price_and_discount_once(): void
    {
        config(['integrations.notifications.whatsapp_enabled' => true]);
        $user = $this->account();
        $code = 'TEST'.strtoupper(bin2hex(random_bytes(5)));
        $discount = DB::table('program_discounts')->insertGetId([
            'kode'=>$code,'nama'=>'Test','tipe'=>'persen','nilai'=>25,'batas_penggunaan'=>1,
        ]);
        $service = app(EnrollmentService::class);
        $result = $service->register($user, $this->form($code) + ['biaya'=>1]);
        $row = DB::table('pendaftar')->find($result['id']);
        $this->assertSame(477000,(int)$row->biaya);
        $this->assertSame(159000,(int)$row->diskon_nominal);
        $this->assertSame('belum',$row->status_pembayaran);
        $this->assertSame(1, DB::table('whatsapp_outbox')->where('event_key', 'registration:'.$result['id'])->count());
        $this->assertSame('', $row->no_invoice);
        $this->assertMatchesRegularExpression('/^[0-9]{10}$/',$row->enrollment_id);
        $this->assertSame(1,(int)DB::table('program_discounts')->where('id',$discount)->value('terpakai'));
        $this->expectException(ValidationException::class);
        $service->register($user,$this->form($code));
    }
    public function test_legacy_email_fallback_cannot_override_another_owner(): void
    {
        $user = $this->account();
        $other = $this->account();
        $email = DB::table('users')->where('id',$user)->value('email');
        $service = app(EnrollmentService::class);
        $own = $service->register($user,$this->form())['id'];
        $foreign = $service->register($other,$this->form())['id'];
        DB::table('pendaftar')->where('id',$foreign)->update(['user_email'=>$email]);
        $legacy = DB::table('pendaftar')->insertGetId([
            'program'=>'online','nama'=>'Legacy','whatsapp'=>'0800000000','user_email'=>$email,
        ]);
        $ids = app(EnrollmentRepository::class)->ownedBy($user,$email)->pluck('id')->map(fn($id)=>(int)$id)->all();
        $this->assertContains($own,$ids);
        $this->assertContains($legacy,$ids);
        $this->assertNotContains($foreign,$ids);
    }
}
