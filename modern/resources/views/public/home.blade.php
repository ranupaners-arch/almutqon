<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Al-Mutqon Arabic Learning</title>
<link rel="stylesheet" href="{{ asset('build/app.css') }}">@livewireStyles</head>
<body class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
<header class="border-b border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900"><div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-4"><strong class="text-forest-600">AL MUTQON</strong><a href="{{ route('portal') }}" class="rounded-md bg-forest-600 px-4 py-2 text-sm font-semibold text-white">MyAlmutqon</a></div></header>
<main class="mx-auto max-w-6xl space-y-8 px-5 py-10"><section class="max-w-2xl space-y-3">
<p class="text-sm font-semibold uppercase tracking-wide text-forest-600">Arabic Learning · Pilot</p><h1 class="text-3xl font-bold tracking-tight sm:text-5xl">Belajar bahasa Arab secara terstruktur.</h1><p class="text-slate-600 dark:text-slate-300">Pilih program sesuai kebutuhan belajar Anda. Katalog membaca harga aktif dari sistem Al-Mutqon.</p></section>
<livewire:program-catalog />
<p class="text-sm text-slate-500">Lingkungan pengujian. Situs publik lama masih menjadi layanan resmi.</p></main>@livewireScripts</body></html>
