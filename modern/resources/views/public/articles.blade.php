@include('legacy.header')
@php
    $cats = [];
    foreach ($categories as $categorySlug => $categoryName) {
        $cats[$categorySlug] = ['name' => $categoryName];
    }
    $categoryCountRows = \Illuminate\Support\Facades\DB::table('articles')
        ->select('kategori', \Illuminate\Support\Facades\DB::raw('COUNT(*) AS total'))
        ->groupBy('kategori')
        ->get();
    $allArticleCount = (int) $categoryCountRows->sum('total');
    $categoryCounts = [];
    foreach ($categoryCountRows as $countRow) {
        $rawCategory = trim((string) ($countRow->kategori ?? ''));
        if ($rawCategory !== '') {
            $categoryCounts[\Illuminate\Support\Str::slug($rawCategory)] = (int) $countRow->total;
        }
    }
    foreach ($cats as $categorySlug => &$categoryData) {
        $categoryData['count'] = $categoryCounts[$categorySlug] ?? 0;
    }
    unset($categoryData);
    $activeKategori = $category;
    $activeSlug = $category !== null ? $slug : null;
    $totalPages = $pages;
@endphp

<!-- HERO (Sama seperti halaman lain) -->
<section class="page-hero">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <ol class="breadcrumbs__list">
                <li class="breadcrumbs__item"><a href="/" class="breadcrumbs__link">Beranda</a></li>
                <li class="breadcrumbs__item"><span class="breadcrumbs__current" aria-current="page">Artikel</span></li>
            </ol>
        </nav>
        <span class="section-label">Artikel & Kabar</span>
        <h1 class="page-hero__title">Catatan Perjalanan Almutqon</h1>
        <p class="page-hero__desc">Dari sebuah gagasan kecil, menuju langkah yang lebih besar.</p>
    </div>
</section>

    <section class="section" style="padding-top: 60px; padding-bottom: 80px;">
        <div class="container">

            <?php if (count($cats) > 0): ?>
            <!-- Filter kategori -->
            <div class="articles__filters" role="group" aria-label="Filter kategori artikel" style="display:flex; flex-wrap:wrap; gap:10px; margin-bottom:32px;">
                <a href="<?= htmlspecialchars(route('legacy.articles.index'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm <?= $activeKategori === null ? 'btn-primary' : 'btn-outline' ?>">
                    Semua (<?= $allArticleCount ?>)
                </a>
                <?php foreach ($cats as $s => $c): ?>
                    <a href="<?= htmlspecialchars(route('legacy.articles.index', ['kategori' => $s]), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm <?= $activeKategori === $c['name'] ? 'btn-primary' : 'btn-outline' ?>">
                        <?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?> (<?= $c['count'] ?>)
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if ($activeKategori !== null): ?>
                <p style="margin-bottom:24px; color:var(--muted); font-size:14px;">
                    Menampilkan kategori <strong style="color:var(--text-dark);"><?= htmlspecialchars($activeKategori) ?></strong>
                    (<?= $total ?> artikel) —
                    <a href="<?= htmlspecialchars(route('legacy.articles.index'), ENT_QUOTES, 'UTF-8') ?>" style="text-decoration:underline;">tampilkan semua</a>
                </p>
            <?php endif; ?>

            <div class="articles__grid">

                <?php if (count($articles) > 0): ?>
                    <?php foreach ($articles as $index => $art): $art = (array) $art; ?>
                        <?php
                        $delay = ($index * 0.1) . 's';
                        $link = route('legacy.articles.show', ['id' => $art['id']]);
                        $shareUrl = $link;
                        $imageValue = trim((string) ($art['gambar'] ?? ''));
                        $imageScheme = strtolower((string) parse_url($imageValue, PHP_URL_SCHEME));
                        $fallbackImage = 'https://images.unsplash.com/photo-1606326608606-aa0b62935f2b?auto=format&fit=crop&w=600&q=80';
                        if ($imageValue === '') {
                            $img = $fallbackImage;
                        } elseif (in_array($imageScheme, ['http', 'https'], true)
                            && preg_match('~^https?://~i', $imageValue)) {
                            $img = $imageValue;
                        } elseif ($imageScheme === '') {
                            $img = asset(ltrim($imageValue, '/'));
                        } else {
                            $img = $fallbackImage;
                        }
                        $category = !empty($art['kategori']) ? htmlspecialchars($art['kategori'], ENT_QUOTES, 'UTF-8') : 'Umum';
                        $date = date('d F Y', strtotime((string) $art['tanggal']));
                        $title = htmlspecialchars((string) $art['judul'], ENT_QUOTES, 'UTF-8');
                        $clean_text = strip_tags((string) $art['konten']);
                        $excerpt = mb_substr($clean_text, 0, 100);
                        if (mb_strlen($clean_text) > 100) {
                            $excerpt .= '...';
                        }
                                                $img = htmlspecialchars($img, ENT_QUOTES, 'UTF-8');
                        $excerpt = htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8');
                        ?>

                        <article class="article-card reveal" style="transition-delay: <?= $delay ?>">
                            <a href="<?= $link ?>" class="article-card__link">
                                <div class="article-card__image">
                                    <img src="<?= $img ?>" alt="<?= $title ?>" loading="lazy">
                                    <span class="article-card__category"><?= $category ?></span>
                                </div>
                                <div class="article-card__body">
                                    <p class="article-card__date"><?= $date ?></p>
                                    <h3 class="article-card__title"><?= $title ?></h3>
                                    <p class="article-card__excerpt"><?= $excerpt ?></p>
                                    <span class="link-arrow">Baca Selengkapnya<span class="material-symbols-rounded">arrow_forward</span></span>
                                </div>
                            </a>
                            <button type="button" class="article-card__share" data-share-url="<?= htmlspecialchars($shareUrl, ENT_QUOTES) ?>" data-share-title="<?= htmlspecialchars($art['judul'] ?? '', ENT_QUOTES) ?>" aria-label="Bagikan artikel" aria-haspopup="true" aria-expanded="false">
                                <span class="material-symbols-rounded" aria-hidden="true">share</span>
                            </button>
                        </article>

                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: var(--muted); grid-column: 1 / -1;">Belum ada artikel yang diterbitkan.</p>
                <?php endif; ?>

            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <nav class="articles__pagination" aria-label="Paginasi artikel" style="display:flex; align-items:center; justify-content:center; gap:8px; margin-top:48px;">
                <?php if ($page > 1): ?>
                    <a href="<?= htmlspecialchars(route('legacy.articles.index', array_filter(['kategori' => $activeSlug, 'page' => $page - 1])), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-sm" aria-label="Halaman sebelumnya">&larr; Sebelumnya</a>
                <?php else: ?>
                    <span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.4; pointer-events:none;">&larr; Sebelumnya</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="btn btn-primary btn-sm" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars(route('legacy.articles.index', array_filter(['kategori' => $activeSlug, 'page' => $i])), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-sm" aria-label="Halaman <?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= htmlspecialchars(route('legacy.articles.index', array_filter(['kategori' => $activeSlug, 'page' => $page + 1])), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-sm" aria-label="Halaman berikutnya">Selanjutnya &rarr;</a>
                <?php else: ?>
                    <span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.4; pointer-events:none;">Selanjutnya &rarr;</span>
                <?php endif; ?>
            </nav>
            <?php endif; ?>

        </div>
    </section>

@include('legacy.footer')