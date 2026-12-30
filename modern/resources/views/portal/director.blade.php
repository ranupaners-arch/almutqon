<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Area direktur · MyAlmutqon</title>
</head>
<body style="font-family:system-ui;color:#17251d;max-width:44rem;margin:2rem auto;padding:1rem">
<main>
    <a href="{{ route('portal') }}">Kembali ke portal</a>
    <h1>Area direktur</h1>
    <h2>Ringkasan pendaftaran</h2>
    <p>Seluruh program sejak awal pencatatan. Satu peserta bisa memiliki beberapa pendaftaran.</p>
    <dl>
        <dt>Total pendaftaran</dt><dd>{{ $summary->total }}</dd>
        <dt>Belum bayar</dt><dd>{{ $summary->unpaid }}</dd>
        <dt>Menunggu konfirmasi</dt><dd>{{ $summary->pending }}</dd>
        <dt>Lunas</dt><dd>{{ $summary->paid }}</dd>
    </dl>
    <a href="{{ route('portal.teacher') }}">Buka dashboard pengajar</a><br>
    <a href="{{ route('portal.staff-performance') }}">SDM &amp; Kinerja</a>
</main>
</body>
</html>
