<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ReceiptSyncTest extends TestCase
{
    public function test_upload_failure_is_not_marked_synced_and_retry_can_complete(): void
    {
        $this->assertSame('testing',app()->environment());
        $this->assertSame('almutqon_migration_test',DB::connection()->getDatabaseName());
        DB::beginTransaction();
        try {
            require_once dirname(base_path()).'/config/verif-client.php';
            $id=DB::table('pendaftar')->insertGetId([
                'program'=>'online','metode'=>'Privat','nama'=>'Test','whatsapp'=>'0',
                'no_invoice'=>'TEST-'.bin2hex(random_bytes(5)),'status_pembayaran'=>'lunas','biaya'=>1000,
            ]);
            $row=(array)DB::table('pendaftar')->find($id);
            $token=str_repeat('a',64);
            $succeed=false;
            $calls=[];
            $api=function(string $action,array $fields,?string $path=null)use($token,&$succeed,&$calls):array{
                $calls[]=$action;
                if($action==='create') return ['ok'=>true,'skipped'=>false,'data'=>[
                    'token'=>$token,'code_6digit'=>'ABC123','verify_url'=>'https://example.test/index.php?token='.$token,'status'=>'active',
                ],'error'=>''];
                $this->assertFileExists($path);
                return ['ok'=>$succeed,'skipped'=>false,'error'=>$succeed?'':'simulated upload failure'];
            };
            $pdo=DB::connection()->getPdo();
            $first=\verif_register_doc($pdo,$id,$row,'Admin','%PDF-1.4',$api);
            $this->assertFalse($first['ok']);
            $this->assertSame('failed',DB::table('pendaftar')->where('id',$id)->value('verif_status'));
            $this->assertSame($token,DB::table('pendaftar')->where('id',$id)->value('verif_token'));
            $this->assertSame(1,DB::table('verif_outbox')->where('kind','doc_register')->where('ref_id',$id)->count());
            $succeed=true;
            $second=\verif_register_doc($pdo,$id,$row,'Admin','%PDF-1.4',$api);
            $this->assertTrue($second['ok']);
            $this->assertSame('synced',DB::table('pendaftar')->where('id',$id)->value('verif_status'));
            $this->assertSame(['create','replace_pdf','create','replace_pdf'],$calls);
        } finally { DB::rollBack(); }
    }
}
