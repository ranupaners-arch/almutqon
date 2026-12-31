<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use App\Domain\Identity\GoogleAccountResolver;
use App\Domain\Identity\GoogleOAuthIdentity;
use App\Domain\Identity\GoogleOAuthProvider;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;
final class GoogleOAuthController
{
    private const LINK_CONFIRMATION='google_link_confirmed';
    private const LINK_PENDING='google_link_pending';
    private const LINK_WINDOW_SECONDS=300;
    public function redirect(GoogleOAuthProvider $provider):RedirectResponse
    {
        abort_unless(config('integrations.google_oauth.enabled'),404);
        try{return $provider->redirect();}catch(Throwable $exception){report($exception);return redirect()->route('login')->withErrors(['identity'=>'Login Google belum dapat dimulai.']);}
    }
    public function confirmLinkPassword(Request $request):RedirectResponse
    {
        abort_unless(config('integrations.google_oauth.enabled'),404);
        $data=$request->validate(['password'=>['required','string','max:1024']]);$user=$request->user();
        if(!$user||$user->aktif!==1||$user->peran!=='user'||!is_string($user->password)||$user->password===''||!Hash::check($data['password'],$user->password))
            return back()->withErrors(['password'=>'Password akun lama tidak valid. Jika lupa, selesaikan pemulihan akun terlebih dahulu.']);
        $request->session()->regenerate();
        $request->session()->put(self::LINK_CONFIRMATION,['user_id'=>(int)$user->id,'email'=>strtolower(trim((string)$user->email)),'confirmed_at'=>now()->timestamp]);
        return back()->with('success','Password terverifikasi. Pilih Hubungkan Google untuk melanjutkan.');
    }
    public function startLink(Request $request,GoogleOAuthProvider $provider):RedirectResponse
    {
        abort_unless(config('integrations.google_oauth.enabled'),404);$user=$request->user();$confirmation=$request->session()->get(self::LINK_CONFIRMATION);
        if(!$user||$user->aktif!==1||$user->peran!=='user'){$request->session()->forget(self::LINK_CONFIRMATION);abort(403);}
        if(is_string($user->google_id)&&trim($user->google_id)!==''){$request->session()->forget(self::LINK_CONFIRMATION);return back()->withErrors(['identity'=>'Akun Google sudah terhubung.']);}
        if(!$this->validConfirmation($confirmation,$user)){$request->session()->forget(self::LINK_CONFIRMATION);return back()->withErrors(['password'=>'Verifikasi password kedaluwarsa. Masukkan password akun lama lagi.']);}
        $request->session()->forget(self::LINK_CONFIRMATION);$request->session()->put(self::LINK_PENDING,$confirmation);
        try{return $provider->redirect();}catch(Throwable $exception){$request->session()->forget(self::LINK_PENDING);report($exception);return back()->withErrors(['identity'=>'Penautan Google belum dapat dimulai.']);}
    }
    public function callback(Request $request,GoogleOAuthProvider $provider,GoogleAccountResolver $accounts):RedirectResponse
    {
        abort_unless(config('integrations.google_oauth.enabled'),404);
        if(Auth::check()){
            if(is_array($request->session()->get(self::LINK_PENDING)))return $this->completeLink($request,$provider);
            return redirect()->route('portal.profile')->withErrors(['identity'=>'Callback Google tidak cocok dengan permintaan penautan yang aktif.']);
        }
        if(is_array($request->session()->get(self::LINK_PENDING))){$request->session()->forget(self::LINK_PENDING);return redirect()->route('login')->withErrors(['identity'=>'Sesi penautan berakhir. Masuk dan mulai lagi.']);}
        try{$user=$accounts->resolve($provider->user());}
        catch(ValidationException){return redirect()->route('login')->withErrors(['identity'=>'Akun Google tidak dapat digunakan.']);}
        catch(Throwable $exception){report($exception);return redirect()->route('login')->withErrors(['identity'=>'Login Google gagal. Silakan coba lagi.']);}
        Auth::login($user,false);$request->session()->regenerate();return redirect()->route('portal');
    }
    private function completeLink(Request $request,GoogleOAuthProvider $provider):RedirectResponse
    {
        $confirmation=$request->session()->get(self::LINK_PENDING);$request->session()->forget(self::LINK_PENDING);
        $userId=(int)$request->user()->getAuthIdentifier();$user=User::query()->find($userId);
        if(!$user||$user->aktif!==1||$user->peran!=='user'){
            Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['identity'=>'Akun tidak aktif atau tidak berhak menggunakan Google.']);
        }
        if(!$this->validConfirmation($confirmation,$user)||$userId!==(int)Auth::id())
            return redirect()->route('portal.profile')->withErrors(['identity'=>'Persetujuan penautan kedaluwarsa atau akun berubah. Verifikasi ulang password.']);
        try{$this->attachIdentity($userId,$confirmation['email'],$provider->user());}
        catch(ValidationException){return redirect()->route('portal.profile')->withErrors(['identity'=>'Identitas Google tidak dapat ditautkan ke akun ini.']);}
        catch(UniqueConstraintViolationException){return redirect()->route('portal.profile')->withErrors(['identity'=>'Identitas Google sudah terhubung ke akun lain.']);}
        catch(Throwable $exception){report($exception);return redirect()->route('portal.profile')->withErrors(['identity'=>'Penautan Google gagal. Mulai lagi dari profil.']);}
        $request->session()->regenerate();return redirect()->route('portal.profile')->with('success','Akun Google berhasil dihubungkan.');
    }
    private function validConfirmation(mixed $confirmation,User $user):bool
    {
        if(!is_array($confirmation)||(int)($confirmation['user_id']??0)!==(int)$user->id||!is_int($confirmation['confirmed_at']??null)||!is_string($confirmation['email']??null))return false;
        $age=now()->timestamp-$confirmation['confirmed_at'];
        return $age>=0&&$age<=self::LINK_WINDOW_SECONDS&&hash_equals(strtolower(trim((string)$user->email)),$confirmation['email']);
    }
    private function attachIdentity(int $userId,string $confirmedEmail,GoogleOAuthIdentity $identity):void
    {
        $subject=trim($identity->subject);$email=strtolower(trim($identity->email));
        if($subject===''||strlen($subject)>255||!$identity->emailVerified||!filter_var($email,FILTER_VALIDATE_EMAIL)||!hash_equals($confirmedEmail,$email))
            throw ValidationException::withMessages(['identity'=>'Google harus mengembalikan email akun yang sama dan terverifikasi.']);
        DB::transaction(function()use($userId,$subject,$confirmedEmail):void{
            $account=User::query()->whereKey($userId)->lockForUpdate()->first();
            if(!$account||$account->aktif!==1||$account->peran!=='user'||!hash_equals($confirmedEmail,strtolower(trim((string)$account->email))))
                throw ValidationException::withMessages(['identity'=>'Akun berubah atau tidak aktif.']);
            $owner=User::query()->where('google_id',$subject)->lockForUpdate()->first();
            if($owner&&(int)$owner->id!==$userId)throw ValidationException::withMessages(['identity'=>'Identitas Google sudah terhubung ke akun lain.']);
            if(is_string($account->google_id)&&trim($account->google_id)!==''&&$account->google_id!==$subject)
                throw ValidationException::withMessages(['identity'=>'Akun sudah memiliki identitas Google lain.']);
            DB::table('users')->where('id',$userId)->update(['google_id'=>$subject]);
        });
    }
}
