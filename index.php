<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/covers.php';

$searchQuery = trim($_GET['q'] ?? '');

// Ambil semua buku untuk menyusun kartu koleksi per genre dan cek kecocokan pencarian
$allBooksStmt = $pdo->query('SELECT id, judul, penulis, genre, cover FROM books ORDER BY id DESC');
$allBooks = $allBooksStmt->fetchAll();

// Kumpulkan daftar genre unik
$genreNames = [];
foreach ($allBooks as $b) {
    $g = trim((string) ($b['genre'] ?? '')); // Ambil genre dari setiap buku, jika kosong maka dianggap "Umum"
    if ($g === '') {
        $g = 'Umum';
    }
    $genreNames[$g] = $g;
}

if ($searchQuery !== '') { //mengecek apakah ada query pencarian
    $qLower = mb_strtolower($searchQuery);

    // Cek apakah kata kunci persis atau jelas merujuk ke nama genre
    $matchedGenre = null;
    foreach ($genreNames as $g) {
        if (mb_strtolower($g) === $qLower) {
            $matchedGenre = $g;
            break;
        }
    }
    if ($matchedGenre === null) { // Jika tidak ada kecocokan persis, coba cek apakah ada genre yang mengandung kata kunci
        foreach ($genreNames as $g) {
            if (mb_stripos($g, $searchQuery) !== false) {
                $matchedGenre = $g;
                break;
            }
        }
    }

    // Jika bukan pencarian genre, arahkan langsung ke katalog / detail buku
    if ($matchedGenre === null) {
        $exactTitleMatches = [];
        foreach ($allBooks as $b) { 
            if (mb_strtolower(trim((string) ($b['judul'] ?? ''))) === $qLower) { 
                $exactTitleMatches[] = $b;
            }
        }

        if (count($exactTitleMatches) === 1) { // Jika ada satu judul buku yang persis cocok, langsung arahkan ke halaman detail buku tersebut
            header('Location: /reviewbuku/books.php?book_id=' . (int) $exactTitleMatches[0]['id']);
            exit;
        }

        header('Location: /reviewbuku/books.php?' . http_build_query(['q' => $searchQuery]));
        exit;
    }
}

// Susun grup genre (hanya dipakai saat tidak redirect atau saat mencari genre)
$booksForCards = $allBooks;
if ($searchQuery !== '') {
    $booksForCards = array_values(array_filter($allBooks, function ($b) use ($searchQuery) { // Filter buku yang cocok dengan kata kunci pencarian di judul, penulis, atau genre
        $judul = (string) ($b['judul'] ?? '');
        $penulis = (string) ($b['penulis'] ?? '');
        $genre = (string) ($b['genre'] ?? '');
        return mb_stripos($judul, $searchQuery) !== false //mengecek apakah kata kunci ada 
            || mb_stripos($penulis, $searchQuery) !== false
            || mb_stripos($genre, $searchQuery) !== false;
    }));
}

$genreGroups = []; // Susun buku per genre untuk ditampilkan di halaman beranda
foreach ($allBooks as $b) {
    $genreName = trim((string) ($b['genre'] ?? ''));
    if ($genreName === '') {
        $genreName = 'Umum';
    }
    if (!isset($genreGroups[$genreName])) { // Jika genre belum ada di array, buat entri baru
        $genreGroups[$genreName] = [ //menyimpan nama genre dan daftar buku preview
            'name' => $genreName,
            'previews' => [],
        ];
    }
}

foreach ($booksForCards as $b) { // Ambil buku yang cocok dengan pencarian untuk ditampilkan di kartu genre
    $genreName = trim((string) ($b['genre'] ?? ''));
    if ($genreName === '') {
        $genreName = 'Umum';
    }
    if (isset($genreGroups[$genreName]) && count($genreGroups[$genreName]['previews']) < 3) { // Batasi hanya 3 buku preview per genre
        $genreGroups[$genreName]['previews'][] = $b;
    }
}

ksort($genreGroups, SORT_NATURAL | SORT_FLAG_CASE); // Urutkan genre secara alfabetis, kecuali jika ada genre favorit user yang login, maka genre favorit akan ditampilkan di atas

// Prioritaskan genre favorit user jika login dan tabel user_genres tersedia
$favGenres = [];
if (is_logged_in()) {
    try {
        $favStmt = $pdo->prepare('SELECT genre FROM user_genres WHERE user_id = :uid');
        $favStmt->execute(['uid' => (int) $_SESSION['user_id']]);
        $favGenres = $favStmt->fetchAll(PDO::FETCH_COLUMN); // Ambil genre favorit user dari tabel user_genres
    } catch (Throwable $e) {
        $favGenres = [];
    }
}

if (!empty($favGenres) && !empty($genreGroups)) { // Jika ada genre favorit user, urutkan genreGroups sehingga genre favorit muncul di atas
    $favSet = array_map('mb_strtolower', array_map('trim', $favGenres));
    uksort($genreGroups, function ($a, $b) use ($favSet) {
        $aFav = in_array(mb_strtolower(trim((string) $a)), $favSet, true) ? 0 : 1; //mengecek apakah genre $a ada di daftar genre favorit user
        $bFav = in_array(mb_strtolower(trim((string) $b)), $favSet, true) ? 0 : 1;
        if ($aFav !== $bFav) {
            return $aFav <=> $bFav;
        }
        return strnatcasecmp((string) $a, (string) $b);
    });
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - Readora</title>
    <link rel="stylesheet" href="/reviewbuku/assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            background:
                radial-gradient(860px 460px at 10% -6%, #FAD2E1 0%, transparent 62%),
                radial-gradient(820px 460px at 92% 106%, #FBCFE8 0%, transparent 62%),
                #FFF0F5;
            background-attachment: fixed;
            color: var(--cocoa-text);
        }

        .home-top-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
            margin: 18px 0 24px;
        }

        .search-pill-form {
            display: flex;
            flex: 1 1 340px;
            max-width: 540px;
            background: var(--card-white);
            border: 1.5px solid var(--border-rose);
            border-radius: 999px;
            padding: 6px 8px 6px 16px;
            gap: 8px;
            align-items: center;
            box-shadow: 0 8px 20px -12px rgba(190, 24, 93, 0.2);
        }

        .search-pill-form:focus-within {
            border-color: var(--rose-pink);
            box-shadow: 0 0 0 4px rgba(219, 39, 119, 0.12);
        }

        .search-pill-input {
            flex: 1;
            border: none;
            outline: none;
            background: transparent;
            font-family: inherit;
            font-size: 0.95rem;
            color: var(--cocoa-text);
        }

        .search-pill-input::placeholder {
            color: #BDAFB5;
        }

        /* Tab / kartu genre tetap 2 kolom */
        .genre-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            margin-bottom: 32px;
        }

        .genre-collection-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: var(--card-white);
            border: 1.5px solid var(--border-rose);
            border-radius: 20px;
            padding: 20px 22px;
            text-decoration: none;
            color: var(--cocoa-text);
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .genre-collection-card:hover {
            transform: translateY(-3px);
            border-color: var(--rose-pink);
            box-shadow: 0 16px 32px -16px rgba(190, 24, 93, 0.24);
        }

        .genre-card-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 4px;
        }

        .genre-card-title {
            margin: 0;
            font-size: 1.18rem;
            color: var(--cocoa-text);
        }

        .genre-card-sub {
            margin: 0 0 16px;
            font-size: 0.88rem;
            color: var(--muted-text);
        }

        /* Kotak cover buku bergaya kartu cover register (murni cover saja) */
        .genre-cover-stack {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            align-items: stretch;
        }

        .genre-cover-slot {
            aspect-ratio: 2 / 3;
            width: 100%;
            border-radius: 14px;
            overflow: hidden;
            position: relative;
            background: linear-gradient(155deg, #FFF5F8 0%, #FCE7F3 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 12px 22px -10px rgba(65, 9, 34, 0.28);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .genre-cover-slot::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(
                125deg,
                rgba(255, 255, 255, 0.22) 0%,
                rgba(255, 255, 255, 0) 48%,
                rgba(0, 0, 0, 0.12) 100%
            );
            pointer-events: none;
        }

        .genre-collection-card:hover .genre-cover-slot.slot-left {
            transform: translateY(-2px) rotate(-2deg);
        }

        .genre-collection-card:hover .genre-cover-slot.slot-center {
            transform: translateY(-4px);
            box-shadow: 0 16px 26px -10px rgba(65, 9, 34, 0.34);
        }

        .genre-collection-card:hover .genre-cover-slot.slot-right {
            transform: translateY(-2px) rotate(2deg);
        }

        .genre-cover-slot img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        @media (max-width: 768px) {
            .genre-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a href="/reviewbuku/index.php" class="brand-logo">Readora</a>
            <nav class="nav-links">
                <a href="/reviewbuku/index.php" class="nav-link">Beranda</a>
                <a href="/reviewbuku/books.php" class="nav-link">Semua Buku</a>
                <?php if (is_logged_in()): ?>
                    <a href="/reviewbuku/profile.php?user_id=<?= (int) $_SESSION['user_id'] ?>" class="nav-link">Profil</a>
                    <?php if (current_user_role() === 'admin'): ?>
                        <a href="/reviewbuku/admin/books.php" class="btn-secondary">Kelola Buku (Admin)</a>
                    <?php endif; ?>
                    <a href="/reviewbuku/logout.php" class="nav-link">Logout</a>
                <?php else: ?>
                    <a href="/reviewbuku/login.php" class="nav-link">Login</a>
                    <a href="/reviewbuku/register.php" class="btn-primary">Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="home-top-bar">
            <div>
                <h1 class="hero-title" style="margin: 0;">Pilihan Bacaan Untukmu!</h1>
            </div>

            <form method="GET" action="/reviewbuku/index.php" class="search-pill-form">
                <input
                    type="text"
                    name="q"
                    class="search-pill-input"
                    value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Cari judul buku atau penulis..."
                >
                <button type="submit" class="btn-primary" style="padding: 7px 16px;">Cari</button>
                <?php if ($searchQuery !== ''): ?>
                    <a href="/reviewbuku/index.php" class="btn-secondary" style="padding: 7px 12px;">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($genreGroups)): ?>
            <div class="empty-state">
                <p>Belum ada data buku atau genre di database.</p>
            </div>
        <?php else: ?>
            <section class="genre-grid" aria-label="Koleksi per Genre">
                <?php foreach ($genreGroups as $gName => $gData): ?>
                    <?php
                    if ($searchQuery !== '' && empty($gData['previews']) && stripos($gName, $searchQuery) === false) {
                        continue;
                    }
                    $cardUrl = '/reviewbuku/books.php?' . http_build_query(array_filter([
                        'genre' => $gName,
                        'q' => $searchQuery !== '' ? $searchQuery : null,
                    ]));
                    $slotClasses = ['slot-left', 'slot-center', 'slot-right'];
                    ?>
                    <a href="<?= htmlspecialchars($cardUrl, ENT_QUOTES, 'UTF-8') ?>"
                       class="genre-collection-card">
                        <div>
                            <div class="genre-card-head">
                                <h2 class="genre-card-title"><?= htmlspecialchars($gName, ENT_QUOTES, 'UTF-8') ?></h2>
                            </div>
                            <p class="genre-card-sub">Lihat semua pilihan buku di genre <?= htmlspecialchars($gName, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>

                        <div class="genre-cover-stack" aria-hidden="true">
                            <?php for ($i = 0; $i < 3; $i++): ?>
                                <?php
                                $previewBook = $gData['previews'][$i] ?? null;
                                $coverUrl = $previewBook ? resolve_book_cover_url($previewBook) : '';
                                ?>
                                <div class="genre-cover-slot <?= $slotClasses[$i] ?>">
                                    <?php if ($coverUrl !== ''): ?>
                                        <img
                                            src="<?= htmlspecialchars($coverUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            alt=""
                                            loading="lazy"
                                            onerror="this.remove();"
                                        >
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>