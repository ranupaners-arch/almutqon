<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class AccountProfileController
{
    public function show(Request $request)
    {
        $account=$request->user();$confirmation=$request->session()->get('google_link_confirmed');
        $ready=is_array($confirmation)&&(int)($confirmation['user_id']??0)===(int)$account->id
            &&is_int($confirmation['confirmed_at']??null)&&now()->timestamp-(int)$confirmation['confirmed_at']>=0
            &&now()->timestamp-(int)$confirmation['confirmed_at']<=300
            &&is_string($confirmation['email']??null)&&hash_equals(strtolower(trim((string)$account->email)),$confirmation['email']);
        return view('portal.profile',['account'=>$account,'googleLinkReady'=>$ready]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data=$request->validate(['name'=>['required','string','max:255'],'avatar'=>['nullable','file','max:1024']]);
        $user=$request->user();$oldAvatar=$user->avatar;$newPath=$oldAvatar;$newFile=null;
        if($request->hasFile('avatar')){
            $file=$request->file('avatar');$mime=$file->getMimeType();
            $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            if(!$file->isValid()||$file->getSize()>1024*1024||!isset($types[$mime]))
                throw ValidationException::withMessages(['avatar'=>'Format avatar harus JPG, PNG, atau WebP dan maksimal 1 MB.']);
            $dir=config('portal.avatar_root',public_path('assets/avatars'));
            if(!is_dir($dir)&&!mkdir($dir,0750,true)&&!is_dir($dir))
                throw ValidationException::withMessages(['avatar'=>'Penyimpanan avatar tidak tersedia.']);
            $filename='avt_'.bin2hex(random_bytes(16)).'.'.$types[$mime];
            $file->move($dir,$filename);$newFile=$dir.'/'.$filename;$newPath='assets/avatars/'.$filename;
        }
        try{
            DB::transaction(fn()=>DB::table('users')->where('id',$user->id)->update(['name'=>trim($data['name']),'avatar'=>$newPath]));
        }catch(Throwable $e){if($newFile!==null)@unlink($newFile);throw $e;}
        if($newFile!==null)$this->deleteAvatar($oldAvatar);
        $user->name=trim($data['name']);$user->avatar=$newPath;
        return back()->with('success','Profil berhasil diperbarui.');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $data=$request->validate(['email'=>['required','string','max:150','email'],'password_saat_ini'=>['nullable','string','max:1024']]);
        $user=$request->user();$email=strtolower(trim($data['email']));
        if(strcasecmp((string)$user->email,$email)===0)
            throw ValidationException::withMessages(['email'=>'Email baru sama dengan email saat ini.']);
        if(!empty($user->password)&&!password_verify($data['password_saat_ini']??'',(string)$user->password))
            throw ValidationException::withMessages(['password_saat_ini'=>'Password saat ini salah.']);
        if(DB::table('users')->whereRaw('LOWER(email) = ?',[$email])->where('id','<>',$user->id)->exists())
            throw ValidationException::withMessages(['email'=>'Email tersebut sudah digunakan akun lain.']);
        try{
            DB::transaction(fn()=>DB::table('users')->where('id',$user->id)->update(['email'=>$email]));
        }catch(\Illuminate\Database\QueryException $e){
            throw ValidationException::withMessages(['email'=>'Email tersebut sudah digunakan akun lain.']);
        }
        $user->email=$email;
        return back()->with('success','Email berhasil diperbarui.');
    }

    private function deleteAvatar(?string $path):void
    {
        if(!$path)return;
        $dir=config('portal.avatar_root',public_path('assets/avatars'));$base=realpath($dir);
        if($base===false)return;
        $file=realpath($base.'/'.basename(str_replace('\\','/',$path)));
        if($file!==false&&is_file($file)&&str_starts_with($file,$base.DIRECTORY_SEPARATOR)
            &&preg_match('/^avt_[a-f0-9]{32}\.(?:jpg|png|webp)$/',basename($file)))@unlink($file);
    }
}
