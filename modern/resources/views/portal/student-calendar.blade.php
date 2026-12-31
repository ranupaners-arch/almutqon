@extends('account-portal')
@section('account-active', 'kalender')
@section('title','Kalender Agenda')
@section('content')
<p><a href="{{ route('portal.student') }}">Kembali ke dashboard peserta</a></p>
<section class="admin__card">
    <div class="admin__card-title">Agenda terdekat</div>
    @forelse($upcoming as $row)
        <article style="padding:12px 0;border-bottom:1px solid var(--line)">
            <strong>{{ \Illuminate\Support\Carbon::parse($row->tanggal)->format('d M Y') }}</strong>
            @if($row->jam_mulai)
                · {{ substr((string)$row->jam_mulai,0,5) }}{{ $row->jam_selesai ? '–'.substr((string)$row->jam_selesai,0,5) : ' WIB' }}
            @endif
            <div><strong>{{ $row->judul }}</strong> · {{ ['global'=>'Global','offline'=>'Offline','online'=>'Online','dauroh'=>'Dauroh'][$row->cakupan] ?? $row->cakupan }}</div>
            @if($row->lokasi)<div class="muted">{{ $row->lokasi }}</div>@endif
            @if($row->deskripsi)<div class="muted">{{ \Illuminate\Support\Str::limit($row->deskripsi,120) }}</div>@endif
        </article>
    @empty
        <p>Belum ada agenda mendatang.</p>
    @endforelse
</section>
<section class="admin__card" aria-labelledby="calendar-title">
    <div class="admin__card-title" id="calendar-title">Kalender agenda</div>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin:12px 0">
        <button type="button" class="admin__btn admin__btn--outline admin__btn--sm" id="kalPrev" aria-label="Bulan sebelumnya">‹</button>
        <strong id="kalJudul" aria-live="polite"></strong>
        <button type="button" class="admin__btn admin__btn--outline admin__btn--sm" id="kalNext" aria-label="Bulan berikutnya">›</button>
    </div>
    <div class="admin__table-wrap"><table class="admin__table" id="kalGrid" aria-label="Kalender agenda bulanan">
        <thead><tr><th scope="col">Min</th><th scope="col">Sen</th><th scope="col">Sel</th><th scope="col">Rab</th><th scope="col">Kam</th><th scope="col">Jum</th><th scope="col">Sab</th></tr></thead>
        <tbody id="kalBody"></tbody>
    </table></div>
    <div id="kalDetail" style="margin-top:12px" aria-live="polite"></div>
</section>
<script>
(() => {
    const events = {{ \Illuminate\Support\Js::from($events) }};
    const colors = {global:'#2563EB',offline:'#16a34a',online:'#D97706',dauroh:'#DC2626'};
    const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const byDate = new Map();
    for (const event of events) {
        if (!byDate.has(event.date)) byDate.set(event.date, []);
        byDate.get(event.date).push(event);
    }
    const body = document.getElementById('kalBody');
    const title = document.getElementById('kalJudul');
    const detail = document.getElementById('kalDetail');
    const today = new Date();
    let year = today.getFullYear(), month = today.getMonth();
    const pad = n => String(n).padStart(2,'0');
    const keyFor = d => year+'-'+pad(month+1)+'-'+pad(d);
    function showDetails(key) {
        detail.replaceChildren();
        const heading=document.createElement('strong');
        heading.textContent=key.split('-').reverse().join('-');
        detail.append(heading);
        const list=byDate.get(key)||[];
        if(!list.length){const p=document.createElement('p');p.className='muted';p.textContent='Tidak ada agenda pada tanggal ini.';detail.append(p);return;}
        const ul=document.createElement('ul');
        for(const event of list){const li=document.createElement('li');li.textContent=event.title+(event.time?' · '+event.time.slice(0,5):'')+(event.location?' · '+event.location:'');ul.append(li);}
        detail.append(ul);
    }
    function render(){
        title.textContent=months[month]+' '+year;
        body.replaceChildren();
        const firstDay=new Date(year,month,1).getDay();
        const days=new Date(year,month+1,0).getDate();
        let row=document.createElement('tr');
        for(let i=0;i<firstDay;i++)row.append(document.createElement('td'));
        for(let day=1;day<=days;day++){
            if((firstDay+day-1)%7===0&&day!==1){body.append(row);row=document.createElement('tr');}
            const cell=document.createElement('td');
            const button=document.createElement('button');
            button.type='button';button.textContent=String(day);button.setAttribute('aria-label',keyFor(day));
            if(keyFor(day)===today.getFullYear()+'-'+pad(today.getMonth()+1)+'-'+pad(today.getDate()))button.setAttribute('aria-current','date');
            const matches=byDate.get(keyFor(day))||[];
            if(matches.length){button.setAttribute('aria-describedby','kalDetail');for(const event of matches.slice(0,3)){const dot=document.createElement('span');dot.setAttribute('aria-hidden','true');dot.style.cssText='display:inline-block;width:7px;height:7px;border-radius:50%;margin-left:3px;background:'+(colors[event.scope]||'#64748B');button.append(dot);}}
            button.addEventListener('click',()=>showDetails(keyFor(day)));
            cell.append(button);row.append(cell);
        }
        body.append(row);
        showDetails(today.getFullYear()===year&&today.getMonth()===month?today.getFullYear()+'-'+pad(month+1)+'-'+pad(today.getDate()):year+'-'+pad(month+1)+'-01');
    }
    document.getElementById('kalPrev').addEventListener('click',()=>{month--;if(month<0){month=11;year--;}render();});
    document.getElementById('kalNext').addEventListener('click',()=>{month++;if(month>11){month=0;year++;}render();});
    render();
})();
</script>

<style>
/* calendar-mobile-fit: batasi aturan hanya pada kalender agenda */
@media (max-width: 480px) {
  #kalGrid { width: 100%; min-width: 0; table-layout: fixed; }
  #kalGrid th, #kalGrid td { min-width: 0 !important; padding: 3px 1px !important; text-align: center; }
}
</style>


<style>
/* calendar-button-style */
#kalGrid button {
    appearance: none;
    background: transparent;
    border: 0;
    border-radius: 50%;
    color: inherit;
    font: inherit;
    font-weight: 700;
    line-height: 1;
    padding: 4px 0;
    cursor: pointer;
}
#kalGrid button[aria-current="date"] {
    width: 28px;
    height: 28px;
    padding: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #166534;
    color: #fff;
}
#kalGrid button:focus-visible {
    outline: 2px solid #166534;
    outline-offset: 2px;
}
</style>

@endsection
