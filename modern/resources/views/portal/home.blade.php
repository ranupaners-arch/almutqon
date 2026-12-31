@extends($account->peran === 'user' ? 'account-portal' : 'layouts.portal')
@section('title', $account->peran === 'user' ? 'Akun Saya' : 'Portal')
@section('account-active', 'materi')
@section('content')
@if($account->peran === 'user')
    <section class="admin__card">
        <div class="admin__card-title">Selamat datang, {{ $account->name }}</div>
        <p>{{ $account->email }}</p>
        <p>Member ID: {{ $account->member_id ?? '—' }}@if($account->staff_id) · Staff ID: {{ $account->staff_id }}@endif</p>
        <p>Area akun peserta Anda.</p>
        <a class="admin__btn admin__btn--primary" href="{{ route('portal.student') }}">Materi Kursus</a>
        <a class="admin__btn admin__btn--outline" href="{{ route('portal.profile') }}">Profil Saya</a>
        @if(config('portal.finance_pilot'))<a class="admin__btn admin__btn--outline" href="{{ route('portal.enrollments') }}">Pendaftaran Saya</a>@endif
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="admin__btn admin__btn--outline">Keluar</button></form>
    </section>
@else
    <p>Peran: {{ $account->peran }} · Member ID: {{ $account->member_id ?? '—' }}</p>
@if ($account->staff_id)<p>Staff ID: {{ $account->staff_id }}</p>@endif
    <nav aria-label="Area akun">
        @if(in_array($account->peran, \App\Models\User::STAFF_ROLES, true))<a href="{{ route('portal.teacher') }}">Area pengajar</a>@endif
        @if($account->peran === 'direktur')<a href="{{ route('portal.director') }}">Area direktur</a>@endif
        @if($account->peran === 'admin')<a href="{{ route('portal.admin') }}">Area admin</a>@endif
    </nav>
@endif
@endsection
