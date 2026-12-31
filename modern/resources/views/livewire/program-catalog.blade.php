<section class="space-y-4">
<label class="block text-sm font-medium">Jenis program
<select wire:model.live="program" class="ml-2 rounded-md border border-slate-300 p-2 dark:bg-slate-800">
<option value="all">Semua program</option><option value="offline">Offline</option><option value="online">Online</option><option value="dauroh">Dauroh</option>
</select></label>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
@forelse($rows as $row)
<article wire:key="{{ $row['program'].'-'.$row['metode'] }}" class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900">
<p class="text-xs font-semibold uppercase tracking-wide text-forest-600">{{ $row['program'] }}</p>
<h2 class="mt-2 text-lg font-semibold">{{ $row['metode'] }}</h2>
<p class="mt-4 text-2xl font-bold">Rp{{ number_format($row['harga'],0,',','.') }}</p>
<p class="mt-2 text-sm text-slate-500">{{ $row['program']==='dauroh'?'per orang · minimum '.$row['min_peserta'].' peserta':(str_starts_with(strtolower(trim($row['durasi_label'])),'per sesi')?$row['durasi_label']:'per sesi · '.$row['durasi_label']) }}</p>
</article>
@empty<p>Program belum tersedia.</p>@endforelse
</div></section>
