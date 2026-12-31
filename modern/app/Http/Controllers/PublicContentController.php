<?php
declare(strict_types=1);
namespace App\Http\Controllers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

final class PublicContentController
{
    private const PROGRAMS=[
        'offline'=>['title'=>'Al-Mutqon Offline','summary'=>'Belajar bahasa Arab bersama pengajar dalam suasana kelas yang terarah.','features'=>['Interaksi langsung dengan pengajar','Latihan percakapan dan kaidah','Pendampingan belajar']],
        'online'=>['title'=>'Al-Mutqon Online','summary'=>'Belajar bahasa Arab dari mana saja dengan kelas daring yang fleksibel dan terarah.','features'=>['Kelas live dan belajar mandiri','Akses materi digital','Jadwal fleksibel']],
        'dauroh'=>['title'=>'Dauroh Umum','summary'=>'Program intensif bertema khusus untuk pendalaman bahasa Arab.','features'=>['Tema spesifik','Format intensif','Sertifikat keikutsertaan']],
    ];
    public function about(): View { return view('public.institution',['title'=>'Mengenal Lebih Dekat Al-Mutqon','description'=>'Mitra perjalanan belajar bahasa Arab dengan pembelajaran terstruktur, menyenangkan, dan relevan.','sections'=>[['heading'=>'Cerita Kami','body'=>'Al-Mutqon Arabic Learning hadir untuk memperluas akses pembelajaran bahasa Arab yang terstruktur dan relevan. Bahasa Arab membuka jalan memahami ilmu, peradaban, dan wawasan global.'],['heading'=>'Visi dan Misi','body'=>'Kami mendampingi pembelajar agar mampu berkomunikasi dalam bahasa Arab, memahami kaidahnya, dan meneruskan manfaat ilmu.']]]); }
    public function program(string $program): View { abort_unless(isset(self::PROGRAMS[$program]),404); return view('public.program',['program'=>$program,...self::PROGRAMS[$program]]); }
    public function articles(Request $request): View {
        $rows=DB::table('articles')->whereNotNull('kategori')->where('kategori','<>','')->select('kategori',DB::raw('COUNT(*) AS total'))->groupBy('kategori')->orderBy('kategori')->get();
        $categories=[]; foreach($rows as $row) $categories[Str::slug($row->kategori)]=(string)$row->kategori;
        $slug=trim((string)$request->query('kategori','')); $category=$categories[$slug]??null;
        $query=DB::table('articles')->when($category!==null,fn($q)=>$q->where('kategori',$category));
        $total=(clone $query)->count(); $pages=max(1,(int)ceil($total/6)); $page=min(max(1,(int)$request->query('page',1)),$pages);
        $articles=$query->orderByDesc('id')->offset(($page-1)*6)->limit(6)->get();
        return view('public.articles',compact('articles','categories','category','slug','page','pages','total'));
    }
    public function article(int $id): View { $article=DB::table('articles')->where('id',$id)->first(); abort_if(!$article,404,'Artikel tidak ditemukan.'); $safeContent=$this->sanitize((string)$article->konten); return view('public.article',compact('article','safeContent')); }
    public function legacyArticle(Request $request): View { return $this->article(max(1,$request->integer('id',1))); }
    public function adminArticles(Request $request): View { return view('portal.admin-articles',['articles'=>DB::table('articles')->orderByDesc('id')->paginate(20),'account'=>$request->user()]); }
    public function storeArticle(Request $request): RedirectResponse {
        $validator=Validator::make($request->all(),['judul'=>['required','string','max:255'],'author'=>['required','string','max:120'],'kategori'=>['required','string','max:100'],'konten'=>['required','string','max:100000'],'gambar'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:2048']]);
        $validator->after(function($validator) use($request):void { $title=trim((string)$request->input('judul','')); if($title!==''&&DB::table('articles')->whereRaw('LOWER(judul)=LOWER(?)',[$title])->exists()) $validator->errors()->add('judul','Artikel dengan judul ini sudah ada.'); });
        $data=$validator->validate();
        $image=''; if($request->hasFile('gambar')) $image='storage/'.$request->file('gambar')->store('articles','public');
        DB::table('articles')->insert(['judul'=>trim($data['judul']),'author'=>trim($data['author']),'kategori'=>trim($data['kategori']),'gambar'=>$image,'konten'=>$this->sanitize((string)$data['konten']),'tanggal'=>now(),'created_at'=>now()]);
        return redirect()->route('portal.admin.articles')->with('status','Artikel berhasil diterbitkan.');
    }
    public function deleteArticle(int $id): RedirectResponse { abort_unless(DB::table('articles')->where('id',$id)->exists(),404); DB::table('articles')->where('id',$id)->delete(); return redirect()->route('portal.admin.articles')->with('status','Artikel berhasil dihapus.'); }
    private function sanitize(string $html): string {
        if(!class_exists(\DOMDocument::class)||trim($html)==='') return e(strip_tags($html));
        $dom=new \DOMDocument('1.0','UTF-8'); $previous=libxml_use_internal_errors(true); $dom->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><html><body>'.$html.'</body></html>',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING); libxml_clear_errors(); libxml_use_internal_errors($previous);
        $allowed=['p','br','hr','h1','h2','h3','h4','strong','b','em','i','u','s','ul','ol','li','blockquote','pre','code','a','img','span','div']; $body=$dom->getElementsByTagName('body')->item(0); if(!$body)return '';
        $clean=function(\DOMNode $node) use (&$clean,$allowed):void { foreach(iterator_to_array($node->childNodes) as $child) { if($child instanceof \DOMElement) { $tag=strtolower($child->tagName); if(!in_array($tag,$allowed,true)) { if(in_array($tag,['script','style','iframe','object','svg','math'],true)){$node->removeChild($child);continue;} while($child->firstChild)$clean($child); while($child->firstChild)$node->insertBefore($child->firstChild,$child);$node->removeChild($child);continue; } $attrs=[];foreach($child->attributes as $attr)$attrs[]=$attr->name;foreach($attrs as $name){$value=$child->getAttribute($name);if($name==='href'||$name==='src'){$trim=trim($value);$scheme=parse_url($trim,PHP_URL_SCHEME);$ok=!str_starts_with($trim,'//')&&($scheme===null||in_array(strtolower((string)$scheme),['http','https','mailto'],true));if(!$ok||($name==='src'&&$scheme==='mailto'))$child->removeAttribute($name);}elseif(!in_array($name,['alt','title','class'],true))$child->removeAttribute($name);} } $clean($child); } };
        $clean($body);$out='';foreach($body->childNodes as $child)$out.=$dom->saveHTML($child);return $out;
    }
}
