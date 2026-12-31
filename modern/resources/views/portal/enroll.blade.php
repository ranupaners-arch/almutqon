@extends('account-portal')
@section('title','Pendaftaran program')
@section('content')
<p class="muted">Pilot pengujian. Jangan melakukan transfer; notifikasi dan instruksi pembayaran resmi belum aktif.</p>
<section class="panel">@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('portal.enroll.store') }}">@csrf
<div class="grid">
<label>Program <select name="program">@foreach(['offline','online','dauroh'] as $p)<option @selected(old('program')===$p)>{{ $p }}</option>@endforeach</select></label>
<label>Metode <select name="metode">@foreach(['Privat','Non-Privat','Offline','Online'] as $m)<option @selected(old('metode')===$m)>{{ $m }}</option>@endforeach</select></label>
<label>Nama <input name="nama" required maxlength="120" value="{{ old('nama',$account->name) }}"></label>
<label>Nama panggilan <input name="nama_panggilan" maxlength="100" value="{{ old('nama_panggilan') }}"></label>
<label>Jenis kelamin <select name="jenis_kelamin">@foreach(['Laki-laki','Perempuan','Umum','Banin','Banat'] as $g)<option @selected(old('jenis_kelamin')===$g)>{{ $g }}</option>@endforeach</select></label>
<label>Usia <input name="usia" type="number" min="1" max="120" required value="{{ old('usia') }}"></label>
<label>WhatsApp <input name="whatsapp" required maxlength="30" value="{{ old('whatsapp') }}"></label>
<label>Alamat <input name="alamat" maxlength="255" value="{{ old('alamat') }}"></label>
<label>Instansi <input name="instansi" maxlength="120" value="{{ old('instansi') }}"></label>
<label>Jumlah peserta <input name="jumlah_peserta" type="number" min="1" value="{{ old('jumlah_peserta',1) }}"></label>
<label>Kode diskon <input name="kode_diskon" maxlength="40" value="{{ old('kode_diskon') }}"></label>
<label>Metode pembayaran <select name="metode_bayar"><option value="qris">QRIS</option><option value="bank">Bank</option><option value="ewallet">E-wallet</option></select></label>
<label>Kanal <select name="kanal"><option value="">QRIS / kosong</option>@foreach(['BSI','BRI','KROM','SEABANK','ShopeePay','DANA','GoPay'] as $c)<option>{{ $c }}</option>@endforeach</select></label>
<label>Catatan <textarea name="catatan" maxlength="5000">{{ old('catatan') }}</textarea></label>
</div><button>Simpan pendaftaran pilot</button></form></section>
@endsection
