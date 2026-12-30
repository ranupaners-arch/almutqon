<?php
declare(strict_types=1);
namespace App\Domain\Academic;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class PrivateFiles
{
    private const MIME=['pdf'=>'application/pdf','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];

    public function resolve(string $type,string $path): ?string
    {
        if(!in_array($type,['materi','jurnal'],true)) return null;
        $name=basename(str_replace('\\','/',$path));
        if(!in_array(strtolower(pathinfo($name,PATHINFO_EXTENSION)),array_keys(self::MIME),true)) return null;
        foreach([config('portal.storage_root'),config('portal.legacy_assets_root')] as $root){
            $base=realpath($root.'/'.$type);
            if($base===false) continue;
            $file=realpath($base.'/'.$name);
            if($file!==false && is_file($file) && str_starts_with($file,$base.DIRECTORY_SEPARATOR)) return $file;
        }
        return null;
    }

    public function storeMaterial(UploadedFile $file): array
    {
        $ext=strtolower($file->getClientOriginalExtension());
        if(!$file->isValid() || $file->getSize()>10*1024*1024 || !isset(self::MIME[$ext]) || $file->getMimeType()!==self::MIME[$ext]){
            throw ValidationException::withMessages(['file_materi'=>'File harus PDF, DOC atau DOCX yang valid, maksimal 10 MB.']);
        }
        $dir=config('portal.storage_root').'/materi';
        if(!is_dir($dir) && !mkdir($dir,0750,true) && !is_dir($dir)) throw new RuntimeException('Storage tidak tersedia.');
        $name='materi_'.bin2hex(random_bytes(16)).'.'.$ext;
        $file->move($dir,$name);
        return ['full'=>$dir.'/'.$name,'path'=>'storage/materi/'.$name];
    }

    public function storeJournal(UploadedFile $file): array
    {
        $ext=strtolower($file->getClientOriginalExtension());
        if(!$file->isValid() || $file->getSize()>5*1024*1024 || !isset(self::MIME[$ext]) || $file->getMimeType()!==self::MIME[$ext]){
            throw ValidationException::withMessages(['file_jurnal'=>'File harus PDF, DOC atau DOCX yang valid, maksimal 5 MB.']);
        }
        $dir=config('portal.storage_root').'/jurnal';
        if(!is_dir($dir) && !mkdir($dir,0750,true) && !is_dir($dir)) throw new RuntimeException('Storage tidak tersedia.');
        $name='jurnal_'.bin2hex(random_bytes(16)).'.'.$ext;
        $file->move($dir,$name);
        return ['full'=>$dir.'/'.$name,'path'=>'storage/jurnal/'.$name];
    }

    public function mime(string $path): string
    {
        return self::MIME[strtolower(pathinfo($path,PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }
}
