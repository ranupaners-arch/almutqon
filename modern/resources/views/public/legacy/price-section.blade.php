@php
    $activePrices = app(\App\Domain\Programs\ProgramCatalog::class)->activePrices();

    $findPrice = static function (string $method) use ($activePrices, $program): ?array {
        foreach ($activePrices as $row) {
            if ($row['program'] === $program && strcasecmp(trim($row['metode']), $method) === 0) {
                return $row;
            }
        }
        return null;
    };

    $definitions = match ($program) {
        'offline' => [
            ['method' => 'Privat', 'icon' => 'person', 'title' => 'Kelas Privat', 'unit' => '/ sesi',
             'fallback' => 'Paket biaya per sesi',
             'points' => ['One-on-one dengan pengajar', 'Materi 100% disesuaikan', 'Bebas tentukan jadwal']],
            ['method' => 'Non-Privat', 'icon' => 'group', 'title' => 'Kelas Non-Privat', 'unit' => '/ sesi',
             'fallback' => 'Paket biaya per sesi',
             'points' => ['Kelompok kecil (3-5 orang)', 'Biaya lebih terjangkau', 'Kurikulum standar']],
        ],
        'online' => [
            ['method' => 'Privat', 'icon' => 'person', 'title' => 'Kelas Privat', 'unit' => '/ sesi',
             'fallback' => 'Paket biaya per sesi',
             'points' => ['One-on-one via video call', 'Materi 100% disesuaikan', 'Bebas tentukan jadwal']],
            ['method' => 'Non-Privat', 'icon' => 'group', 'title' => 'Kelas Non-Privat', 'unit' => '/ sesi',
             'fallback' => 'Paket biaya per sesi',
             'points' => ['Kelompok kecil via video call', 'Interaksi dengan sesama peserta', 'Kurikulum standar']],
        ],
        'dauroh' => [
            ['method' => 'Offline', 'icon' => 'home_work', 'title' => 'Dauroh Offline', 'unit' => '/ orang',
             'fallback' => 'Durasi menyesuaikan',
             'points' => ['Tatap muka tempat Anda/kami', 'Tema bisa di-request', 'Sesi 1-3 hari intensif']],
            ['method' => 'Online', 'icon' => 'videocam', 'title' => 'Dauroh Online', 'unit' => '/ orang',
             'fallback' => 'Durasi menyesuaikan',
             'points' => ['Via video call / Zoom', 'Tema bisa di-request', 'Fleksibel dari mana saja']],
        ],
        default => [],
    };

    $items = [];
    foreach ($definitions as $definition) {
        $row = $findPrice($definition['method']);
        $definition['price'] = $row && (int) $row['harga'] > 0 ? (int) $row['harga'] : null;
        $definition['duration'] = $row && trim((string) $row['durasi_label']) !== ''
            ? (string) $row['durasi_label']
            : $definition['fallback'];
        $definition['minimum'] = $row && (int) $row['min_peserta'] > 0
            ? (int) $row['min_peserta']
            : null;
        $items[] = $definition;
    }

    $ctaLabel = match ($program) {
        'offline' => 'Ajukan Konsultasi Offline',
        'online' => 'Ajukan Konsultasi Online',
        'dauroh' => 'Ajukan Dauroh Sekarang',
        default => 'Daftar Sekarang',
    };
    $canEnroll = auth()->check()
        && config('portal.finance_pilot')
        && (int) auth()->user()->aktif === 1
        && auth()->user()->peran === 'user';

    $manualConfig = config('manual_payments', []);
    $bankLabels = collect($manualConfig['bank_channels'] ?? [])->pluck('label')->filter()->values()->all();
    $walletLabels = collect($manualConfig['ewallet_channels'] ?? [])->pluck('label')->filter()->values()->all();
@endphp

<section class="section section--surface" id="biaya">
    <div class="container">
        <div class="section__head reveal" style="margin: 0 auto; text-align: center;">
            <span class="section-label">Biaya Kursus</span>
            <h2 class="section-title">Daftar Harga</h2>
            @if(config('portal.finance_pilot'))
                <p class="section-subtitle" style="max-width: 640px; margin: 0 auto;">Harga transparan sesuai pilihan Anda. Nominal total tampil langsung di formulir pendaftaran, lalu Anda menerima halaman status dengan waktu bayar 24 jam.</p>
            @endif
        </div>

        <div class="feature-grid">
            @foreach($items as $i => $item)
                <div class="feature-card reveal" {{ $i ? 'style=transition-delay:.1s' : '' }}>
                    <div class="feature-card__icon"><span class="material-symbols-rounded">{{ $item['icon'] }}</span></div>
                    <h4>{{ $item['title'] }}</h4>
                    <div class="price-tag">
                        @if($item['price'] !== null)Rp{{ number_format($item['price'], 0, ',', '.') }}@endif
                        <span class="price-tag__unit">{{ $item['unit'] }}</span>
                    </div>
                    <p class="price-tag__ket">
                        @if($program === 'dauroh' && $item['minimum'] !== null)
                            Minimal {{ $item['minimum'] }} peserta · {{ $item['duration'] }}
                        @else
                            {{ $item['duration'] }}
                        @endif
                    </p>
                    <ul class="curriculum-list">
                        @foreach($item['points'] as $point)
                            <li><span class="material-symbols-rounded">check_circle</span> {{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        @if(config('portal.finance_pilot') && config('manual_payments.enabled') && ($bankLabels || $walletLabels))
            <div class="reveal" style="text-align: center; margin-top: 32px;">
                <p class="section-subtitle" style="margin: 0 auto 24px auto;">
                    Pembayaran via
                    @if($bankLabels)<strong>Transfer Bank ({{ implode('/', $bankLabels) }})</strong>@endif
                    @if($bankLabels && $walletLabels) atau @endif
                    @if($walletLabels)<strong>E-Wallet ({{ implode('/', $walletLabels) }})</strong>@endif
                    — detail pembayaran tampil pada halaman status setelah pendaftaran.
                </p>
            </div>
        @endif

        <div class="reveal" style="text-align: center; margin-top: 32px;">
            @if($canEnroll)
                <a class="btn btn-primary" href="{{ route('portal.enroll', ['program' => $program]) }}" style="font-size: 15px; padding: 14px 28px;">
                    {{ $ctaLabel }}
                    <span class="material-symbols-rounded btn__icon">arrow_forward</span>
                </a>
            @elseif(auth()->guest())
                <button type="button" class="btn btn-primary" onclick="document.getElementById('navLoginBtn')?.click()" style="font-size: 15px; padding: 14px 28px;">
                    {{ $ctaLabel }}
                    <span class="material-symbols-rounded btn__icon">arrow_forward</span>
                </button>
            @else
                <button type="button" class="btn btn-primary" onclick="window.alert('Pendaftaran program belum tersedia untuk akun ini.')" style="font-size: 15px; padding: 14px 28px;">
                    {{ $ctaLabel }}
                    <span class="material-symbols-rounded btn__icon">arrow_forward</span>
                </button>
            @endif
        </div>
    </div>
</section>
