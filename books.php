<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/covers.php';

$error = '';
$success = '';

// Ambil parameter dari URL
$selectedBookId = (int) ($_GET['book_id'] ?? $_POST['book_id'] ?? 0); 
$selectedGenre = trim($_GET['genre'] ?? ''); 
$searchQuery = trim($_GET['q'] ?? ''); 
$sort = trim($_GET['sort'] ?? 'top'); // Menerima pilihan sort: top, latest, title_asc, rating_desc, rating_asc
$isAdmin = is_logged_in() && current_user_role() === 'admin'; 

// Tittle badge & reward message untuk user login
function get_reviewer_title(int $points): string
{
    if ($points >= 150) {
        return '👑 Master Review';
    }
    if ($points >= 70) {
        return '⭐ Kutu Buku';
    }
    if ($points >= 30) {
        return '🏅 Reviewer Aktif';
    }
    return '📖 Pemula';
}

function get_reward_message(int $points): string
{
    if ($points >= 150) {
        return '15+ ulasan? Wah, sepertinya kamu sudah punya banyak cerita di sini. Master Review unlocked!';
    }
    if ($points >= 70) {
        return 'Keren banget! Jejak bacamu makin kaya dan membantu pembaca lain.';
    }
    if ($points >= 30) {
        return 'Lumayan nih, poinmu mulai banyak. Lanjut terus!';
    }
    return 'Langkah awal yang manis! Satu ulasan baru sudah menambah koleksi poin mu.';
}

function render_star_string(float $rating): string
{
    $filled = (int) round($rating);
    $filled = max(0, min(5, $filled));
    return str_repeat('★', $filled) . str_repeat('☆', 5 - $filled);
}

function get_user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: []; 
    $initials = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        if (mb_strlen($initials) >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : 'U';
}

// Redirect URL builder dengan mempertahankan parameter sort
$redirectUrl = '/reviewbuku/books.php';
$queryParams = [];
if ($selectedBookId > 0) {
    $queryParams['book_id'] = $selectedBookId;
}
if ($selectedGenre !== '') {
    $queryParams['genre'] = $selectedGenre;
}
if ($searchQuery !== '') {
    $queryParams['q'] = $searchQuery;
}
if ($sort !== 'top') {
    $queryParams['sort'] = $sort;
}
if (!empty($queryParams)) {
    $redirectUrl .= '?' . http_build_query($queryParams);
}

// Toggle like / unlike ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_like') {
    require_login();
    if ($isAdmin) {
        $error = 'Akun admin tidak dapat menyukai ulasan.';
    } else {
        $reviewId = (int) ($_POST['review_id'] ?? 0);
        $userId = (int) $_SESSION['user_id'];

        if ($reviewId > 0) {
            $checkStmt = $pdo->prepare(
                'SELECT id FROM review_likes WHERE review_id = :review_id AND user_id = :user_id LIMIT 1'
            );
            $checkStmt->execute([
                'review_id' => $reviewId,
                'user_id' => $userId,
            ]);
            $existingLike = $checkStmt->fetch();

            if ($existingLike) {
                $delLike = $pdo->prepare('DELETE FROM review_likes WHERE id = :id');
                $delLike->execute(['id' => (int) $existingLike['id']]);
            } else {
                $insLike = $pdo->prepare(
                    'INSERT INTO review_likes (review_id, user_id) VALUES (:review_id, :user_id)'
                );
                $insLike->execute([
                    'review_id' => $reviewId,
                    'user_id' => $userId,
                ]);
            }
        }

        header('Location: ' . $redirectUrl);
        exit;
    }
}

// Hapus ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_review') {
    require_login();
    $reviewId = (int) ($_POST['review_id'] ?? 0);
    $userId = (int) $_SESSION['user_id'];

    if ($reviewId > 0) {
        if ($isAdmin) {
            $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = :id');
            $stmt->execute(['id' => $reviewId]);
            $success = 'Ulasan berhasil dihapus (moderasi admin).';
        } else {
            $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = :id AND user_id = :user_id');
            $stmt->execute([
                'id' => $reviewId,
                'user_id' => $userId,
            ]);
            $success = 'Ulasan berhasil dihapus.';
        }
    }
}

// Tambah ulasan baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_review') {
    require_login();
    if ($isAdmin) {
        $error = 'Akun admin tidak dapat menulis ulasan.';
    } else {
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $rating = (int) ($_POST['rating'] ?? 0);
        $ulasan = trim($_POST['ulasan'] ?? '');
        $userId = (int) $_SESSION['user_id'];

        if ($bookId <= 0) {
            $error = 'Buku tidak valid.';
        } elseif ($rating < 1 || $rating > 5) {
            $error = 'Rating harus bernilai 1 sampai 5.';
        } elseif ($ulasan === '') {
            $error = 'Ulasan wajib diisi.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO reviews (user_id, book_id, rating, ulasan) VALUES (:user_id, :book_id, :rating, :ulasan)'
            );
            $stmt->execute([
                'user_id' => $userId,
                'book_id' => $bookId,
                'rating' => $rating,
                'ulasan' => $ulasan,
            ]);

            $countStmt = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = :user_id');
            $countStmt->execute(['user_id' => $userId]);
            $reviewCount = (int) $countStmt->fetchColumn();
            $totalPoints = $reviewCount * 10;
            $title = get_reviewer_title($totalPoints);
            $rewardText = get_reward_message($totalPoints);

            $bookStmt = $pdo->prepare('SELECT judul FROM books WHERE id = :id LIMIT 1');
            $bookStmt->execute(['id' => $bookId]);
            $bookRow = $bookStmt->fetch();

            $_SESSION['review_popup'] = [
                'judul' => $bookRow['judul'] ?? 'buku ini',
                'rating' => $rating,
                'points_earned' => 10,
                'total_points' => $totalPoints,
                'title' => $title,
                'reward_text' => $rewardText,
            ];

            $afterAddParams = ['book_id' => $bookId];
            if ($selectedGenre !== '') {
                $afterAddParams['genre'] = $selectedGenre;
            }
            if ($searchQuery !== '') {
                $afterAddParams['q'] = $searchQuery;
            }
            if ($sort !== 'top') {
                $afterAddParams['sort'] = $sort;
            }
            header('Location: /reviewbuku/books.php?' . http_build_query($afterAddParams));
            exit;
        }
    }
}

// Ambil buku dengan filter genre, search, dan logic Sorting
$whereSql = [];
$bookParams = [];

if ($selectedBookId > 0) {
    $whereSql[] = 'b.id = :id';
    $bookParams['id'] = $selectedBookId;
} else {
    if ($selectedGenre !== '') {
        $whereSql[] = 'LOWER(TRIM(b.genre)) = LOWER(:genre)';
        $bookParams['genre'] = $selectedGenre;
    }
    if ($searchQuery !== '') {
        $whereSql[] = '(b.judul LIKE :q_judul OR b.penulis LIKE :q_penulis OR b.genre LIKE :q_genre)';
        $likeTerm = '%' . $searchQuery . '%';
        $bookParams['q_judul'] = $likeTerm;
        $bookParams['q_penulis'] = $likeTerm;
        $bookParams['q_genre'] = $likeTerm;
    }
}

$whereClause = !empty($whereSql) ? 'WHERE ' . implode(' AND ', $whereSql) : '';

// Tentukan klausa ORDER BY berdasarkan pilihan sorting
switch ($sort) {
    case 'title_asc':
        $orderBySql = 'ORDER BY b.judul ASC';
        break;
    case 'rating_desc':
        $orderBySql = 'ORDER BY avg_rating DESC, b.id DESC';
        break;
    case 'rating_asc':
        $orderBySql = 'ORDER BY avg_rating ASC, b.id DESC';
        break;
    default:
        $orderBySql = 'ORDER BY b.id DESC'; // Default terbaru
        break;
}

$bookQueryStmt = $pdo->prepare(
    "SELECT b.*,
            ROUND(AVG(r.rating), 1) AS avg_rating,
            COUNT(r.id) AS total_reviews
     FROM books b
     LEFT JOIN reviews r ON r.book_id = b.id
     {$whereClause}
     GROUP BY b.id
     {$orderBySql}"
);
$bookQueryStmt->execute($bookParams);
$books = $bookQueryStmt->fetchAll();

$reviewerCounts = [];
foreach ($pdo->query('SELECT user_id, COUNT(*) AS cnt FROM reviews GROUP BY user_id')->fetchAll() as $rc) {
    $reviewerCounts[(int) $rc['user_id']] = (int) $rc['cnt'];
}

$reviewsByBook = [];
$ratingBreakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
if ($selectedBookId > 0) {
    $currentUserId = is_logged_in() ? (int) $_SESSION['user_id'] : 0;
    $orderByReviewSql = $sort === 'latest'
        ? 'ORDER BY r.tanggal DESC, r.id DESC'
        : 'ORDER BY like_count DESC, r.tanggal DESC, r.id DESC';

    $reviewSql = "
        SELECT r.*,
               u.nama AS nama_user,
               COUNT(rl.id) AS like_count,
               MAX(CASE WHEN rl.user_id = :current_user_id THEN 1 ELSE 0 END) AS is_liked
        FROM reviews r
        JOIN users u ON u.id = r.user_id
        LEFT JOIN review_likes rl ON rl.review_id = r.id
        WHERE r.book_id = :book_id
        GROUP BY r.id
        {$orderByReviewSql}
    ";
    $reviewStmt = $pdo->prepare($reviewSql);
    $reviewStmt->execute([
        'current_user_id' => $currentUserId,
        'book_id' => $selectedBookId,
    ]);
    $reviewRows = $reviewStmt->fetchAll();

    foreach ($reviewRows as $row) {
        $reviewsByBook[(int) $row['book_id']][] = $row;
        $starVal = (int) ($row['rating'] ?? 0);
        if (isset($ratingBreakdown[$starVal])) {
            $ratingBreakdown[$starVal]++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $selectedBookId > 0 && !empty($books) ? htmlspecialchars($books[0]['judul'], ENT_QUOTES, 'UTF-8') . ' - ' : '' ?>Katalog &amp; Review Buku - Readora</title>
    <link rel="stylesheet" href="/reviewbuku/assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            background:
                radial-gradient(800px 420px at 8% -5%, #FFE4EC 0%, transparent 60%),
                radial-gradient(700px 420px at 100% 105%, #FDE9D2 0%, transparent 60%),
                var(--bg-blush);
            background-attachment: fixed;
            color: var(--cocoa-text);
        }

        .catalog-top-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .catalog-heading-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .search-pill-form {
            display: flex;
            flex: 1 1 320px;
            max-width: 520px;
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

        .compact-book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .compact-book-card {
            display: flex;
            flex-direction: column;
            background: var(--card-white);
            border: 1.5px solid var(--border-rose);
            border-radius: 18px;
            padding: 12px;
            text-decoration: none;
            color: var(--cocoa-text);
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .compact-book-card:hover {
            transform: translateY(-3px);
            border-color: var(--rose-pink);
            box-shadow: 0 16px 30px -16px rgba(190, 24, 93, 0.24);
        }

        .compact-cover-wrap {
            width: 100%;
            aspect-ratio: 2 / 3;
            border-radius: 14px;
            overflow: hidden;
            position: relative;
            background: linear-gradient(155deg, #FFF5F8 0%, #FCE7F3 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 12px 22px -10px rgba(65, 9, 34, 0.28);
            margin-bottom: 10px;
        }

        .compact-cover-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .compact-book-title {
            margin: 0 0 6px;
            font-size: 1rem;
            line-height: 1.3;
            color: var(--cocoa-text);
        }

        .compact-book-rating {
            margin: auto 0 0;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--rose-dark);
        }

        .compact-book-rating.no-rating {
            font-weight: 400;
            color: var(--muted-text);
        }

        .book-hero-layout {
            display: grid;
            grid-template-columns: 230px minmax(0, 1fr);
            gap: 24px;
            align-items: start;
        }

        .detail-cover-box {
            width: 100%;
            aspect-ratio: 2 / 3;
            border-radius: 14px;
            overflow: hidden;
            position: relative;
            background: linear-gradient(155deg, #FFF5F8 0%, #FCE7F3 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 14px 26px -12px rgba(65, 9, 34, 0.3);
        }

        .detail-cover-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .meta-chip-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 12px 0 16px;
        }

        .meta-chip {
            background: #fdf4f6;
            border: 1px solid #edd6dd;
            border-radius: 999px;
            padding: 5px 12px;
            font-size: 0.84rem;
            color: #4a3940;
        }

        .review-summary-panel {
            display: grid;
            grid-template-columns: 180px minmax(0, 1fr);
            gap: 20px;
            align-items: center;
            background: #fdf6f8;
            border: 1px solid #edd6dd;
            border-radius: 16px;
            padding: 18px 20px;
            margin: 16px 0 22px;
        }

        .rating-score-big {
            font-size: 2.3rem;
            font-weight: 700;
            line-height: 1.1;
            color: var(--rose-dark, #b82b62);
        }

        .rating-bar-row {
            display: grid;
            grid-template-columns: 44px minmax(0, 1fr) 34px;
            gap: 10px;
            align-items: center;
            font-size: 0.82rem;
            margin-bottom: 6px;
        }

        .rating-bar-track {
            height: 8px;
            border-radius: 999px;
            background: #f1dfe5;
            overflow: hidden;
        }

        .rating-bar-fill {
            height: 100%;
            border-radius: 999px;
            background: #3d6b47;
        }

        .interactive-review-card {
            background: #fff9fb;
            border: 1px solid #ebd2da;
            border-radius: 16px;
            padding: 20px;
            margin-top: 22px;
        }

        .star-picker-wrap {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin: 8px 0 14px;
        }

        .star-btn-group {
            display: inline-flex;
            gap: 4px;
        }

        .star-pick-btn {
            background: #ffffff;
            border: 1px solid #e4c5cf;
            color: #cbb2ba;
            font-size: 1.55rem;
            line-height: 1;
            padding: 4px 8px;
            border-radius: 10px;
            cursor: pointer;
            box-shadow: 0 4px 0 #e4c5cf, 0 8px 12px -6px rgba(190, 24, 93, 0.25);
            transition: transform 0.08s ease, box-shadow 0.08s ease, color 0.12s ease;
        }

        .star-pick-btn:hover,
        .star-pick-btn.active {
            color: #d83a78;
            border-color: #d83a78;
            box-shadow: 0 4px 0 #be185d, 0 8px 12px -6px rgba(190, 24, 93, 0.4);
            transform: translateY(-1px);
        }

        .star-caption {
            font-size: 0.88rem;
            font-weight: 600;
            color: #35583c;
            background: #e4efe6;
            border: 1px solid #bfd6c3;
            padding: 4px 12px;
            border-radius: 999px;
        }

        .starter-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-bottom: 10px;
        }

        .starter-chip {
            background: #e4efe6;
            color: #35583c;
            border: 1px solid #bfd6c3;
            border-radius: 999px;
            padding: 5px 11px;
            font-size: 0.8rem;
            cursor: pointer;
        }

        .reviewer-avatar {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            background: #fae8ed;
            color: #b82b62;
            border: 1px solid #e7c6d1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.82rem;
            flex-shrink: 0;
        }

        .reviewer-meta-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .popup-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(65, 9, 34, 0.38);
            backdrop-filter: blur(6px);
        }

        .popup-card {
            position: relative;
            width: min(100%, 440px);
            padding: 34px 32px 28px;
            text-align: center;
            background: var(--card-white);
            border: 1.5px solid var(--border-rose);
            border-radius: 24px;
            box-shadow: 0 30px 60px -20px rgba(65, 9, 34, 0.45);
        }

        .popup-icon {
            width: 64px;
            height: 64px;
            margin: -66px auto 14px;
            display: grid;
            place-items: center;
            font-size: 1.8rem;
            color: #fff;
            background: var(--rose-pink);
            border: 5px solid var(--card-white);
            border-radius: 50%;
            box-shadow: 0 10px 20px -8px rgba(190, 24, 93, 0.55);
        }

        .detail-card {
            padding: 28px;
            border-radius: 24px;
            background: var(--card-white);
            border: 1.5px solid var(--border-rose);
        }

        .review-item {
            padding: 16px 18px;
            background: var(--card-white);
            border: 1.5px solid var(--border-rose);
            border-radius: 16px;
            margin-bottom: 12px;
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
                    <?php if ($isAdmin): ?>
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
        <?php if ($selectedBookId === 0): ?>
            <div class="catalog-top-bar">
                <div class="catalog-heading-group">
                    <div>
                        <a href="/reviewbuku/index.php" class="btn-secondary" style="text-decoration: none; display: inline-block;">
                            ← Kembali
                        </a>
                    </div>
                    <div>
                        <h1 class="hero-title" style="margin: 0 0 4px;">
                            <?= $selectedGenre !== '' ? 'Genre: ' . htmlspecialchars($selectedGenre, ENT_QUOTES, 'UTF-8') : 'Katalog Buku' ?>
                        </h1>
                        <p class="book-meta" style="margin: 0;">
                            Klik cover buku untuk melihat detail lengkap, sinopsis, dan ulasan pembaca.
                        </p>
                    </div>
                </div>

                <!-- FORM PENCARIAN & DROPDOWN SORTING -->
                <form method="GET" action="/reviewbuku/books.php" class="search-pill-form">
                    <?php if ($selectedGenre !== ''): ?>
                        <input type="hidden" name="genre" value="<?= htmlspecialchars($selectedGenre, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>

                    <!-- Dropdown Sorting Baru -->
                    <select name="sort" class="search-pill-input" style="max-width: 140px; border: none; background: transparent; cursor: pointer;" onchange="this.form.submit()">
                        <option value="top" <?= ($sort === 'top') ? 'selected' : '' ?>>Terbaru</option>
                        <option value="title_asc" <?= ($sort === 'title_asc') ? 'selected' : '' ?>>Judul (A-Z)</option>
                        <option value="rating_desc" <?= ($sort === 'rating_desc') ? 'selected' : '' ?>>Rating Tertinggi</option>
                        <option value="rating_asc" <?= ($sort === 'rating_asc') ? 'selected' : '' ?>>Rating Terendah</option>
                    </select>

                    <input
                        type="text"
                        name="q"
                        class="search-pill-input"
                        value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Cari judul buku..."
                    >
                    <button type="submit" class="btn-primary" style="padding: 7px 16px;">Cari</button>
                    <?php if ($searchQuery !== '' || $selectedGenre !== '' || $sort !== 'top'): ?>
                        <a href="/reviewbuku/books.php" class="btn-secondary" style="padding: 7px 12px; text-decoration: none;">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
        <?php else: ?>
            <?php
            $backParams = [];
            if ($selectedGenre !== '') {
                $backParams['genre'] = $selectedGenre;
            }
            if ($searchQuery !== '') {
                $backParams['q'] = $searchQuery;
            }
            if ($sort !== 'top') {
                $backParams['sort'] = $sort;
            }
            $backUrl = '/reviewbuku/books.php' . (!empty($backParams) ? '?' . http_build_query($backParams) : '');
            ?>
            <div class="catalog-top-bar">
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-secondary" style="text-decoration: none;">
                        ← Kembali
                    </a>
                </div>

                <div style="display: flex; gap: 8px; align-items: center;">
                    <span class="book-meta" style="margin: 0;">Urutan ulasan:</span>
                    <?php
                    $topUrl = '/reviewbuku/books.php?' . http_build_query(array_filter([
                        'book_id' => $selectedBookId,
                        'genre' => $selectedGenre !== '' ? $selectedGenre : null,
                        'q' => $searchQuery !== '' ? $searchQuery : null,
                        'sort' => $sort !== 'top' ? $sort : null,
                    ]));
                    $latestUrl = '/reviewbuku/books.php?' . http_build_query(array_filter([
                        'book_id' => $selectedBookId,
                        'genre' => $selectedGenre !== '' ? $selectedGenre : null,
                        'q' => $searchQuery !== '' ? $searchQuery : null,
                        'sort' => 'latest',
                    ]));
                    ?>
                    <a href="<?= htmlspecialchars($topUrl, ENT_QUOTES, 'UTF-8') ?>" class="genre-pill <?= $sort === 'top' ? 'active' : '' ?>">Top Review</a>
                    <a href="<?= htmlspecialchars($latestUrl, ENT_QUOTES, 'UTF-8') ?>" class="genre-pill <?= $sort === 'latest' ? 'active' : '' ?>">Terbaru</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (empty($books)): ?>
            <div class="empty-state">
                <p>Tidak ada buku yang ditemukan.</p>
            </div>
        <?php elseif ($selectedBookId === 0): ?>
            <div class="compact-book-grid">
                <?php foreach ($books as $book): ?>
                    <?php
                    $detailParams = ['book_id' => (int) $book['id']];
                    if ($selectedGenre !== '') {
                        $detailParams['genre'] = $selectedGenre;
                    }
                    if ($searchQuery !== '') {
                        $detailParams['q'] = $searchQuery;
                    }
                    if ($sort !== 'top') {
                        $detailParams['sort'] = $sort;
                    }
                    $detailUrl = '/reviewbuku/books.php?' . http_build_query($detailParams);
                    $hasRating = ($book['avg_rating'] !== null);
                    $coverUrl = resolve_book_cover_url($book);
                    ?>
                    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="compact-book-card">
                        <div class="compact-cover-wrap" aria-hidden="true">
                            <?php if ($coverUrl !== ''): ?>
                                <img
                                    src="<?= htmlspecialchars($coverUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    alt=""
                                    loading="lazy"
                                    onerror="this.remove();"
                                >
                            <?php endif; ?>
                        </div>
                        <h2 class="compact-book-title"><?= htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="compact-book-rating <?= $hasRating ? '' : 'no-rating' ?>">
                            <?= $hasRating
                                ? '★ ' . htmlspecialchars((string) $book['avg_rating'], ENT_QUOTES, 'UTF-8') . '/5'
                                : 'Belum ada rating' ?>
                        </p>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <?php $book = $books[0]; ?>
            <?php $bookReviews = $reviewsByBook[(int) $book['id']] ?? []; ?>
            <?php $totalRevCount = max(1, count($bookReviews)); ?>
            <?php $detailCoverUrl = resolve_book_cover_url($book); ?>
            <article class="detail-card">
                <div class="book-hero-layout">
                    <div class="detail-cover-box" aria-hidden="true">
                        <?php if ($detailCoverUrl !== ''): ?>
                            <img
                                src="<?= htmlspecialchars($detailCoverUrl, ENT_QUOTES, 'UTF-8') ?>"
                                alt=""
                                loading="lazy"
                                onerror="this.remove();"
                            >
                        <?php endif; ?>
                    </div>

                    <div>
                        <span class="book-badge"><?= htmlspecialchars($book['genre'] ?? 'Umum', ENT_QUOTES, 'UTF-8') ?></span>
                        <h1 class="book-title" style="font-size: 1.5rem; margin-top: 6px;">
                            <?= htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8') ?>
                        </h1>
                        <p class="book-author" style="margin-bottom: 10px;">
                            oleh <strong><?= htmlspecialchars($book['penulis'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </p>

                        <div class="meta-chip-row">
                            <span class="meta-chip">
                                <?= $book['avg_rating'] !== null
                                    ? render_star_string((float) $book['avg_rating']) . ' <strong>' . htmlspecialchars((string) $book['avg_rating'], ENT_QUOTES, 'UTF-8') . '/5</strong> (' . (int) $book['total_reviews'] . ' ulasan)'
                                    : 'Belum ada rating' ?>
                            </span>
                            <?php if (!empty($book['tahun_terbit'])): ?>
                                <span class="meta-chip">Tahun: <strong><?= htmlspecialchars((string) $book['tahun_terbit'], ENT_QUOTES, 'UTF-8') ?></strong></span>
                            <?php endif; ?>
                            <?php if (!empty($book['jumlah_halaman'])): ?>
                                <span class="meta-chip"><strong><?= htmlspecialchars((string) $book['jumlah_halaman'], ENT_QUOTES, 'UTF-8') ?></strong> halaman</span>
                            <?php endif; ?>
                        </div>

                        <p class="book-sinopsis" style="-webkit-line-clamp: unset; overflow: visible;">
                            <strong>Sinopsis:</strong><br><?= nl2br(htmlspecialchars($book['sinopsis'] ?? '-', ENT_QUOTES, 'UTF-8')) ?>
                        </p>
                    </div>
                </div>

                <div class="review-summary-panel">
                    <div style="text-align: center;">
                        <div class="rating-score-big">
                            <?= $book['avg_rating'] !== null ? htmlspecialchars((string) $book['avg_rating'], ENT_QUOTES, 'UTF-8') : '0.0' ?><span style="font-size: 1.1rem; opacity: 0.75;">/5</span>
                        </div>
                        <div style="color: #d83a78; font-size: 1.05rem; margin: 4px 0;">
                            <?= $book['avg_rating'] !== null ? render_star_string((float) $book['avg_rating']) : '☆☆☆☆☆' ?>
                        </div>
                        <div class="book-meta" style="margin: 0;"><?= (int) $book['total_reviews'] ?> ulasan pembaca</div>
                    </div>

                    <div>
                        <?php foreach ($ratingBreakdown as $starNum => $starTotal): ?>
                            <?php $pct = count($bookReviews) > 0 ? round(($starTotal / $totalRevCount) * 100) : 0; ?>
                            <div class="rating-bar-row">
                                <span>★ <?= $starNum ?></span>
                                <div class="rating-bar-track">
                                    <div class="rating-bar-fill" style="width: <?= $pct ?>%;"></div>
                                </div>
                                <span style="text-align: right;"><?= $starTotal ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <h2 style="margin: 0 0 10px; font-size: 1.18rem;">Ulasan Pembaca</h2>
                <?php if (empty($bookReviews)): ?>
                    <div class="empty-state" style="padding: 18px;">
                        <p style="margin: 0;">Belum ada ulasan untuk buku ini.</p>
                    </div>
                <?php else: ?>
                    <ul class="review-list">
                        <?php foreach ($bookReviews as $rev): ?>
                            <?php
                            $revUserId = (int) $rev['user_id'];
                            $revPoints = ($reviewerCounts[$revUserId] ?? 0) * 10;
                            $revTitle = get_reviewer_title($revPoints);
                            $isLiked = !empty($rev['is_liked']);
                            $revRating = (int) $rev['rating'];
                            $canDeleteReview = is_logged_in() && ($isAdmin || $revUserId === (int) $_SESSION['user_id']);
                            ?>
                            <li class="review-item">
                                <div class="review-header">
                                    <div class="reviewer-meta-left">
                                        <span class="reviewer-avatar"><?= htmlspecialchars(get_user_initials((string) $rev['nama_user']), ENT_QUOTES, 'UTF-8') ?></span>
                                        <div>
                                            <a href="/reviewbuku/profile.php?user_id=<?= $revUserId ?>" class="reviewer-link">
                                                <?= htmlspecialchars($rev['nama_user'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                            <span class="title-badge"><?= htmlspecialchars($revTitle, ENT_QUOTES, 'UTF-8') ?></span>
                                            <div style="font-size: 0.85rem; margin-top: 2px;">
                                                <span style="color: #d83a78;"><?= render_star_string((float) $revRating) ?></span>
                                                <strong><?= $revRating ?>/5</strong>
                                                <span class="book-sinopsis" style="display: inline;">• <?= htmlspecialchars($rev['tanggal'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div style="display: flex; gap: 6px; align-items: center;">
                                        <?php if (is_logged_in() && !$isAdmin): ?>
                                            <form method="POST" action="<?= htmlspecialchars($redirectUrl, ENT_QUOTES, 'UTF-8') ?>" style="display: inline;">
                                                <input type="hidden" name="action" value="toggle_like">
                                                <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                                <button type="submit" class="like-btn <?= $isLiked ? 'liked' : '' ?>">
                                                    ♥ <?= (int) $rev['like_count'] ?> Suka
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="like-btn">♥ <?= (int) $rev['like_count'] ?> Suka</span>
                                        <?php endif; ?>

                                        <?php if ($canDeleteReview): ?>
                                            <form method="POST" action="<?= htmlspecialchars($redirectUrl, ENT_QUOTES, 'UTF-8') ?>" style="display: inline;" onsubmit="return confirm('Hapus ulasan ini?');">
                                                <input type="hidden" name="action" value="delete_review">
                                                <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                                <button type="submit" class="btn-secondary" style="padding: 5px 10px;">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div style="margin-top: 10px;"><?= nl2br(htmlspecialchars($rev['ulasan'], ENT_QUOTES, 'UTF-8')) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if (is_logged_in() && !$isAdmin): ?>
                    <div class="interactive-review-card">
                        <h3 style="margin: 0 0 4px; font-size: 1.08rem;">Tulis Ulasan</h3>

                        <form method="POST" action="<?= htmlspecialchars($redirectUrl, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="add_review">
                            <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                            <input type="hidden" name="rating" id="ratingInput" value="5">

                            <div class="star-picker-wrap">
                                <div class="star-btn-group" role="group" aria-label="Pilih rating 1 sampai 5">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <button type="button"
                                                class="star-pick-btn <?= $s <= 5 ? 'active' : '' ?>"
                                                data-star="<?= $s ?>"
                                                title="<?= $s ?> bintang">★</button>
                                    <?php endfor; ?>
                                </div>
                                <span id="starCaption" class="star-caption">5/5 - Sangat Bagus</span>
                            </div>

                            <div class="starter-chips" aria-label="Ide kalimat cepat">
                                <button type="button" class="starter-chip" data-snippet="Alurnya rapi dan bikin susah berhenti baca.">+ Alurnya seru</button>
                                <button type="button" class="starter-chip" data-snippet="Karakter dan pengembangan ceritanya terasa hidup.">+ Karakter kuat</button>
                                <button type="button" class="starter-chip" data-snippet="Gaya bahasanya mengalir dan mudah dinikmati.">+ Bahasa enak</button>
                            </div>

                            <textarea id="ulasanTextarea"
                                      name="ulasan"
                                      rows="4"
                                      class="form-control"
                                      placeholder="Bagikan kesan atau alur cerita..."
                                      required
                                      style="width: 100%; padding: 12px; border-radius: 12px; border: 1.5px solid var(--border-rose); margin-bottom: 10px;"></textarea>

                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span id="charCountLabel" class="book-meta">0 karakter</span>
                                <button type="submit" class="btn-primary">Kirim Ulasan</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </article>
        <?php endif; ?>
    </main>

    <script>
        (function () {
            const starBtns = document.querySelectorAll('.star-pick-btn');
            const ratingInput = document.getElementById('ratingInput');
            const starCaption = document.getElementById('starCaption');
            const textarea = document.getElementById('ulasanTextarea');
            const charCountLabel = document.getElementById('charCountLabel');
            const starterChips = document.querySelectorAll('.starter-chip');

            const starLabels = {
                1: '1/5 - Buruk',
                2: '2/5 - Kurang',
                3: '3/5 - Cukup',
                4: '4/5 - Bagus',
                5: '5/5 - Sangat Bagus'
            };

            function setRatingValue(val) {
                if (!ratingInput) return;
                ratingInput.value = String(val);
                starBtns.forEach(function (btn) {
                    const s = Number(btn.getAttribute('data-star'));
                    btn.classList.toggle('active', s <= val);
                });
                if (starCaption && starLabels[val]) {
                    starCaption.textContent = starLabels[val];
                }
            }

            starBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setRatingValue(Number(btn.getAttribute('data-star')));
                });
            });

            starterChips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    if (!textarea) return;
                    const snippet = chip.getAttribute('data-snippet') || '';
                    const current = textarea.value.trim();
                    textarea.value = current === '' ? snippet : current + ' ' + snippet;
                    textarea.focus();
                });
            });

            if (textarea && charCountLabel) {
                textarea.addEventListener('input', function () {
                    charCountLabel.textContent = textarea.value.length + ' karakter';
                });
            }
        })();
    </script>
</body>
</html>