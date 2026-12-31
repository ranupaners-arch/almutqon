<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
final class AdminExportController
{
    public function donations():StreamedResponse
    {
        $this->ensureEnabled();
        $rows=DB::table('donasi')->where('status','diterima')->orderByDesc('created_at')->get(['created_at','nama','whatsapp','metode','kanal_pembayaran','jumlah']);
        $data=$rows->map(fn($r)=>[
            Carbon::parse($r->created_at)->format('Y-m-d H:i:s'),(string)$r->nama,(string)$r->whatsapp,
            ['bank'=>'Transfer Bank','qris'=>'QRIS','ewallet'=>'E-Wallet'][$r->metode]??(string)$r->metode,
            $this->channelLabel((string)$r->metode,(string)($r->kanal_pembayaran??''))?:'-',(int)$r->jumlah,
        ])->all();
        return $this->csv('Laporan_Donasi_Diterima_'.now()->format('Ymd').'.csv',['Tanggal','Nama','WhatsApp','Metode','Kanal Pembayaran','Jumlah'],$data);
    }
    public function payments():StreamedResponse
    {
        $this->ensureEnabled();
        $rows=DB::table('pendaftar')->where('status_pembayaran','lunas')->orderByDesc('tanggal_bayar')
            ->get(['enrollment_id','no_invoice','tanggal_bayar','nama','program','metode','metode_pembayaran','kanal_pembayaran','biaya']);
        $data=$rows->map(function($r):array{
            $program=['offline'=>'Offline','online'=>'Online','dauroh'=>'Dauroh'][$r->program]??(string)$r->program;
            if((string)$r->metode!=='')$program.=' '.$r->metode;
            $method=['bank'=>'Bank','qris'=>'QRIS','ewallet'=>'E-Wallet'][$r->metode_pembayaran]??(string)$r->metode_pembayaran;
            $channel=$this->channelLabel((string)$r->metode_pembayaran,(string)($r->kanal_pembayaran??''));if($channel!=='')$method.=' · '.$channel;
            return [trim((string)$r->enrollment_id),(string)$r->no_invoice,$r->tanggal_bayar?Carbon::parse($r->tanggal_bayar)->format('Y-m-d H:i:s'):'',
                (string)$r->nama,$program,$method,(int)$r->biaya];
        })->all();
        return $this->csv('Laporan_Pembayaran_Kursus_'.now()->format('Ymd').'.csv',
            ['Enrollment ID','No Invoice','Tanggal Bayar','Nama','Program (Metode)','Kanal Pembayaran','Biaya'],$data);
    }
    private function ensureEnabled():void{abort_unless(config('portal.admin_exports',false),404);}
    private function channelLabel(string $method,string $channel):string
    {
        $group=$method==='bank'?'bank_channels':($method==='ewallet'?'ewallet_channels':null);if($group===null)return '';
        $entry=config('manual_payments.'.$group.'.'.$channel);
        return is_array($entry)?(string)($entry['label']??''):'';
    }
    private function csv(string $filename,array $headers,array $rows):StreamedResponse
    {
        return response()->streamDownload(static function()use($headers,$rows):void{
            $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,$headers,';','"','');
            foreach($rows as $row)fputcsv($out,$row,';','"','');fclose($out);
        },$filename,['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'no-store, private','Pragma'=>'no-cache','X-Content-Type-Options'=>'nosniff']);
    }
}
