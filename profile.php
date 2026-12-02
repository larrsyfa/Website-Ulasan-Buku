<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/avatars.php';

function get_reviewer_title(int $points): string
{
    if ($points >= 150) {
        return 'Master Review';
    }
    if ($points >= 70) {
        return 'Kutu Buku';
    }
    if ($points >= 30) {
        return 'Reviewer Aktif';
    }
    return 'Pemula';
}

/**
 * Info progres menuju title berikutnya (untuk progress bar).
 * Mengembalikan [nextTitle|null, nextThreshold|null, percent].
 */
function get_title_progress(int $points): array
{
    $tiers = [
        ['Pemula', 0],
        ['Reviewer Aktif', 30],
        ['Kutu Buku', 70],
        ['Master Review', 150],
    ];
    for ($i = count($tiers) - 1; $i >= 0; $i--) {
        if ($points >= $tiers[$i][1]) {
            if (!isset($tiers[$i + 1])) {
                return [null, null, 100];
            }
            $from = $tiers[$i][1];
            $to = $tiers[$i + 1][1];
            $percent = (int) floor((($points - $from) / ($to - $from)) * 100);
            return [$tiers[$i + 1][0], $to, max(0, min(100, $percent))];
        }
    }
    return [null, null, 0];
}

/** Aturan title: 1 ulasan = 10 poin. */
function get_tiers(): array
{
    return [
        ['title' => 'Pemula', 'min' => 0, 'max' => 29, 'reviews' => '0-2 ulasan',
         'msg' => 'Semua pembaca hebat juga pernah mulai dari sini. Yuk, lanjutkan ulasan pertamamu!'],

        ['title' => 'Reviewer Aktif', 'min' => 30, 'max' => 69, 'reviews' => '3-6 ulasan',
         'msg' => 'Wah, mulai rajin berbagi cerita! Sudah ada beberapa buku yang kamu ulas, nih.'],

        ['title' => 'Kutu Buku', 'min' => 70, 'max' => 149, 'reviews' => '7-14 ulasan',
         'msg' => 'Sepertinya membaca sudah jadi bagian dari keseharianmu. Ulasanmu makin banyak, keren!'],

        ['title' => 'Master Review', 'min' => 150, 'max' => null, 'reviews' => '15+ ulasan',
         'msg' => 'Bukan kaleng-kaleng! Sudah banyak cerita yang kamu bagikan. Gelar ini memang pantas buatmu!'],
    ];
}

function get_title_message(string $title): string
{
    foreach (get_tiers() as $tier) {
        if ($tier['title'] === $title) {
            return $tier['msg'];
        }
    }
    return '';
}

$targetUserId = (int) ($_GET['user_id'] ?? ($_SESSION['user_id'] ?? 0));
if ($targetUserId <= 0) {
    header('Location: /reviewbuku/login.php');
    exit;
}

$error = '';
$success = '';

$userStmt = $pdo->prepare('SELECT id, nama, email, role, bio, avatar FROM users WHERE id = :id LIMIT 1');
$userStmt->execute(['id' => $targetUserId]);
$profileUser = $userStmt->fetch();

if (!$profileUser) {
    header('Location: /reviewbuku/books.php');
    exit;
}

$isAdminProfile = (($profileUser['role'] ?? 'user') === 'admin');

// Update bio (khusus user non-admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_bio') {
    require_login();
    if ($isAdminProfile || (int) $_SESSION['user_id'] !== $targetUserId) {
        $error = 'Bio tidak tersedia untuk akun ini.';
    } else {
        $bioInput = trim($_POST['bio'] ?? '');
        $bioValue = $bioInput === '' ? null : $bioInput;

        $updateStmt = $pdo->prepare('UPDATE users SET bio = :bio WHERE id = :id');
        $updateStmt->execute([
            'bio' => $bioValue,
            'id' => $targetUserId,
        ]);
        $profileUser['bio'] = $bioValue;
        $success = 'Bio profil berhasil diperbarui.';
    }
}

// Update avatar jika pemilik profil mengirim form ganti avatar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_avatar') {
    require_login();
    if ((int) $_SESSION['user_id'] !== $targetUserId) {
        $error = 'Kamu hanya dapat mengubah avatar pada profilmu sendiri.';
    } else {
        $chosenAvatar = get_avatar_by_id($_POST['avatar'] ?? '')['id'];
        $avatarStmt = $pdo->prepare('UPDATE users SET avatar = :avatar WHERE id = :id');
        $avatarStmt->execute([
            'avatar' => $chosenAvatar,
            'id' => $targetUserId,
        ]);
        $_SESSION['user_avatar'] = $chosenAvatar;
        $profileUser['avatar'] = $chosenAvatar;
        $success = 'Avatar profil berhasil diperbarui.';
    }
}

$userReviews = [];
$totalReviews = 0;
$totalPoints = 0;
$reviewerTitle = 'Pemula';
$nextTitle = null;
$tierMessage = '';
$reviewsLeft = 0;
$nextThreshold = null;
$titlePercent = 0;

if (!$isAdminProfile) {
    $revStmt = $pdo->prepare(
        'SELECT r.id, r.book_id, r.rating, r.ulasan, r.tanggal,
                b.judul AS judul_buku, b.penulis AS penulis_buku, b.genre,
                COUNT(rl.id) AS like_count
         FROM reviews r
         JOIN books b ON b.id = r.book_id
         LEFT JOIN review_likes rl ON rl.review_id = r.id
         WHERE r.user_id = :user_id
         GROUP BY r.id
         ORDER BY r.tanggal DESC, r.id DESC'
    );
    $revStmt->execute(['user_id' => $targetUserId]);
    $userReviews = $revStmt->fetchAll();

    $totalReviews = count($userReviews);
    $totalPoints = $totalReviews * 10;
    $reviewerTitle = get_reviewer_title($totalPoints);
    [$nextTitle, $nextThreshold, $titlePercent] = get_title_progress($totalPoints);
    $tierMessage = get_title_message($reviewerTitle);
    $reviewsLeft = $nextThreshold !== null ? (int) ceil(($nextThreshold - $totalPoints) / 10) : 0;
}

$isOwnProfile = is_logged_in() && (int) $_SESSION['user_id'] === $targetUserId;
$currentAvatarData = get_avatar_by_id($profileUser['avatar'] ?? 'avatar-01');

// Panel edit langsung terbuka jika baru saja submit (agar pesan hasil terlihat konteksnya)
$openEditPanel = ($_SERVER['REQUEST_METHOD'] === 'POST');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - <?= htmlspecialchars($profileUser['nama'], ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/reviewbuku/assets/css/style.css">

    <style>
        .pf-fade { transition: opacity .25s ease, transform .25s ease; }
        .pf-hidden { display: none !important; }

        /* Kartu profil terpusat */
        .pf-hero-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 8px;
            margin-bottom: 18px;
        }
        .pf-bio-center {
            margin: 2px auto 6px;
            max-width: 480px;
        }
        .pf-title-section {
            max-width: 520px;
            margin: 0 auto;
        }
        .pf-stats-row {
            display: flex;
            justify-content: center;
            margin-bottom: 10px;
        }

        /* Tombol aksi kecil: mewarisi warna teks, hanya garis tepi tipis */
        .pf-ghost {
            font: inherit;
            color: inherit;
            background: transparent;
            border: 1px solid color-mix(in srgb, currentColor 35%, transparent);
            border-radius: 8px;
            padding: 6px 12px;
            cursor: pointer;
            transition: background-color .15s ease, border-color .15s ease;
        }
        .pf-ghost:hover { background: color-mix(in srgb, currentColor 8%, transparent); border-color: currentColor; }
        .pf-ghost:focus-visible,
        .pf-field:focus-visible,
        .pf-toggle:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }

        /* Progres menuju title berikutnya */
        .pf-progress { margin: 6px auto 12px; max-width: 520px; }
        .pf-progress-track {
            height: 8px; border-radius: 999px; overflow: hidden;
            background: color-mix(in srgb, currentColor 14%, transparent);
        }
        .pf-progress-bar {
            height: 100%; width: 0; border-radius: inherit;
            background: currentColor;
            transition: width .9s cubic-bezier(.2,.7,.2,1);
        }

        /* Panel edit yang bisa dibuka-tutup */
        .pf-panel {
            display: grid; grid-template-rows: 0fr;
            transition: grid-template-rows .3s ease;
            max-width: 640px;
            margin: 0 auto;
        }
        .pf-panel.is-open { grid-template-rows: 1fr; }
        .pf-panel > .pf-panel-inner { overflow: hidden; min-height: 0; }

        .pf-tabs { display: flex; justify-content: center; gap: 8px; margin: 16px 0 0; flex-wrap: wrap; }
        .pf-toggle {
            font: inherit; color: inherit; background: transparent; cursor: pointer;
            border: 1px solid color-mix(in srgb, currentColor 30%, transparent);
            border-radius: 999px; padding: 6px 14px;
            transition: background-color .15s ease, border-color .15s ease;
        }
        .pf-toggle[aria-selected="true"] { border-color: currentColor; font-weight: bold; background: color-mix(in srgb, currentColor 10%, transparent); }
        .pf-tabpane { padding-top: 12px; }

        .pf-counter { font-size: .8rem; opacity: .75; margin: -4px 0 10px; text-align: right; }
        .pf-counter.is-long { font-weight: bold; opacity: 1; }
        .pf-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .pf-dirty-note { font-size: .85rem; opacity: .8; }
        button[disabled] { opacity: .55; cursor: not-allowed; }
        .is-loading { position: relative; pointer-events: none; }
        .is-loading::after {
            content: ""; display: inline-block; width: .9em; height: .9em; margin-left: 8px; vertical-align: -2px;
            border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%;
            animation: pf-spin .7s linear infinite;
        }
        @keyframes pf-spin { to { transform: rotate(360deg); } }

        /* Alert yang bisa ditutup */
        .pf-alert { position: relative; padding-right: 44px !important; }
        .pf-alert-close {
            position: absolute; top: 50%; right: 10px; transform: translateY(-50%);
            font: inherit; font-size: 1.2rem; line-height: 1; color: inherit;
            background: transparent; border: 0; cursor: pointer; padding: 4px 8px; border-radius: 6px;
        }
        .pf-alert-close:hover { background: color-mix(in srgb, currentColor 12%, transparent); }
        .pf-alert.is-leaving { opacity: 0; transform: translateY(-6px); }

        /* Toolbar ulasan */
        .pf-toolbar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; align-items: center; }
        .pf-field {
            font: inherit; color: inherit; background: transparent;
            border: 1px solid color-mix(in srgb, currentColor 30%, transparent);
            border-radius: 8px; padding: 8px 10px;
        }
        .pf-field:hover { border-color: color-mix(in srgb, currentColor 60%, transparent); }
        .pf-search { flex: 1 1 200px; min-width: 160px; }
        .pf-result-info { font-size: .85rem; opacity: .8; margin: 0 0 10px; }
        .pf-empty { padding: 18px 0; opacity: .85; }

        /* Ulasan: sembunyikan/tampilkan seluruh teks */
        .review-item .pf-review-text { position: relative; }
        .review-item .pf-review-text.is-clamped {
            display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
        }
        .pf-more { margin-top: 6px; padding: 2px 0; border: 0; background: transparent; font: inherit; color: inherit; text-decoration: underline; cursor: pointer; }
        .pf-mark { background: transparent; color: inherit; font-weight: bold; text-decoration: underline; text-underline-offset: 3px; }
        .review-item { transition: opacity .2s ease, transform .2s ease; }
        .review-item.is-filtering { opacity: 0; transform: translateY(4px); }

        /* Tombol seragam: Simpan, Reset, Tutup edit */
        .pf-actions .btn-primary,
        .pf-actions .btn-secondary,
        .pf-btn {
            box-sizing: border-box;
            display: inline-flex; align-items: center; justify-content: center;
            height: 44px; min-width: 132px; padding: 0 22px;
            font: inherit; font-size: 1rem; line-height: 1;
            border-radius: 999px;
            cursor: pointer;
        }
        .pf-btn-outline {
            color: inherit; background: transparent;
            border: 1px solid color-mix(in srgb, currentColor 35%, transparent);
            transition: background-color .15s ease, border-color .15s ease, transform .15s ease;
        }
        .pf-btn-outline:hover { background: color-mix(in srgb, currentColor 8%, transparent); border-color: currentColor; }
        .pf-btn-danger {
            color: #b03a4c; background: #fdf0f2; border: 1px solid #f0b8c0;
            transition: background-color .15s ease, border-color .15s ease, transform .15s ease;
        }
        .pf-btn-danger:hover { background: #fbe1e5; border-color: #e598a3; }
        .pf-btn:active { transform: translateY(1px); }
        .pf-btn:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }

        /* Avatar 3D */
        .pf-avatar3d { position: relative; flex: none; perspective: 600px; margin-bottom: 12px; }
        .pf-avatar3d::before {
            content: ""; position: absolute; left: 14%; right: 14%; bottom: -16px; height: 14px;
            border-radius: 50%;
            background: radial-gradient(closest-side, rgba(0,0,0,.30), rgba(0,0,0,0));
            filter: blur(2px);
            transition: transform .25s ease-out, opacity .25s ease-out;
        }
        .pf-avatar3d:hover::before { transform: scale(.88); opacity: .75; }
        .pf-avatar3d-inner {
            position: relative; display: inline-block; line-height: 0; border-radius: 50%;
            transform-style: preserve-3d; will-change: transform;
            transition: transform .18s ease-out;
            box-shadow:
                0 0 0 5px rgba(255,255,255,.95),
                0 0 0 6px color-mix(in srgb, var(--pf-accent, currentColor) 30%, transparent),
                0 16px 24px -10px color-mix(in srgb, var(--pf-accent, currentColor) 55%, transparent),
                0 6px 10px -4px rgba(0,0,0,.28);
        }
        .pf-avatar3d-inner::after {
            content: ""; position: absolute; inset: 0; border-radius: 50%; pointer-events: none;
            background:
                radial-gradient(circle at 30% 20%, rgba(255,255,255,.60), rgba(255,255,255,0) 42%),
                radial-gradient(circle at 72% 88%, rgba(0,0,0,.24), rgba(0,0,0,0) 55%);
            box-shadow: inset 0 -7px 12px rgba(0,0,0,.20), inset 0 5px 9px rgba(255,255,255,.50);
        }
        .pf-avatar3d.is-pop .pf-avatar3d-inner { animation: pf-pop .4s cubic-bezier(.3,1.6,.5,1); }
        @keyframes pf-pop { 0% { transform: scale(.88); } 100% { transform: scale(1); } }

        #pane-avatar label { transition: transform .18s ease, filter .18s ease; }
        #pane-avatar label:hover { transform: translateY(-3px) scale(1.04); filter: drop-shadow(0 8px 6px rgba(0,0,0,.18)); }
        #pane-avatar label:has(input:checked) { transform: translateY(-3px) scale(1.06); filter: drop-shadow(0 8px 8px color-mix(in srgb, var(--pf-accent, currentColor) 55%, transparent)); }

        /* Title, pesan, aturan poin */
        .pf-tier-msg {
            margin: 0 0 12px; padding: 8px 12px; width: 100%; font-size: .95rem;
            border-left: 3px solid var(--pf-accent, currentColor); border-radius: 0 10px 10px 0;
            background: color-mix(in srgb, var(--pf-accent, currentColor) 8%, transparent);
        }
        .pf-rules { margin: 0 0 8px; font-size: .9rem; width: 100%; }
        .pf-rules summary { cursor: pointer; width: fit-content; opacity: .9; }
        .pf-rules summary:hover { opacity: 1; text-decoration: underline; }
        .pf-rules ul { list-style: none; margin: 8px 0 0; padding: 0; display: grid; gap: 6px; }
        .pf-rules li {
            display: flex; justify-content: space-between; gap: 12px; padding: 6px 10px; border-radius: 10px;
            border: 1px solid color-mix(in srgb, currentColor 16%, transparent);
        }
        .pf-rules li.is-current {
            font-weight: bold; border-color: var(--pf-accent, currentColor);
            background: color-mix(in srgb, var(--pf-accent, currentColor) 8%, transparent);
        }
        .pf-progress-bar { background: linear-gradient(90deg, color-mix(in srgb, var(--pf-accent, currentColor) 65%, white), var(--pf-accent, currentColor)) !important; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a href="/reviewbuku/index.php" class="brand-logo">Review Buku</a>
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
        <?php if ($error !== ''): ?>
            <div class="alert-error pf-alert pf-fade" role="alert" data-autohide="0">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="pf-alert-close" aria-label="Tutup pesan">&times;</button>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert-success pf-alert pf-fade" role="status" data-autohide="5000">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="pf-alert-close" aria-label="Tutup pesan">&times;</button>
            </div>
        <?php endif; ?>

        <section class="hero-box">
            <div class="pf-hero-center">
                <div class="pf-avatar3d" id="pfAvatar">
                    <div class="pf-avatar3d-inner">
                        <?= render_avatar_badge($currentAvatarData['id'], 96, 'profileAvatarPreview') ?>
                    </div>
                </div>

                <h1 class="hero-title" style="margin: 0;"><?= htmlspecialchars($profileUser['nama'], ENT_QUOTES, 'UTF-8') ?></h1>

                <?php if (!$isAdminProfile): ?>
                    <p class="hero-subtitle pf-bio-center" id="bioText">
                        <?= !empty($profileUser['bio'])
                            ? nl2br(htmlspecialchars($profileUser['bio'], ENT_QUOTES, 'UTF-8'))
                            : 'Belum menambahkan bio.' ?>
                    </p>
                <?php endif; ?>

                <?php if ($isOwnProfile): ?>
                    <button type="button" class="pf-btn pf-btn-outline" id="editToggle" aria-expanded="<?= $openEditPanel ? 'true' : 'false' ?>" aria-controls="editPanel">
                        <?= $openEditPanel ? 'Tutup edit' : 'Edit profil' ?>
                    </button>
                <?php endif; ?>
            </div>

            <?php if (!$isAdminProfile): ?>
                <div class="pf-title-section">
                    <div class="pf-stats-row">
                        <div class="book-meta" style="display: inline-block; margin: 0;">
                            <strong data-count-to="<?= $totalReviews ?>"><?= $totalReviews ?></strong> Ulasan •
                            <strong data-count-to="<?= $totalPoints ?>"><?= $totalPoints ?></strong> Poin •
                            Title: <strong><?= htmlspecialchars($reviewerTitle, ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </div>

                    <?php if ($tierMessage !== ''): ?>
                        <p class="pf-tier-msg"><?= htmlspecialchars($tierMessage, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>

                    <div class="pf-progress">
                        <div class="pf-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $titlePercent ?>" aria-label="Progres menuju title berikutnya">
                            <div class="pf-progress-bar" data-percent="<?= $titlePercent ?>"></div>
                        </div>
                    </div>

                    <details class="pf-rules">
                        <summary>Lihat title</summary>
                        <ul>
                            <?php foreach (get_tiers() as $tier): ?>
                                <li class="<?= $tier['title'] === $reviewerTitle ? 'is-current' : '' ?>">
                                    <span><?= htmlspecialchars($tier['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span>
                                        <?= $tier['max'] === null ? $tier['min'] . '+ poin' : $tier['min'] . '–' . $tier['max'] . ' poin' ?>
                                        (<?= $tier['reviews'] ?>)
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                </div>
            <?php endif; ?>

            <?php if ($isOwnProfile): ?>
                <div class="pf-panel<?= $openEditPanel ? ' is-open' : '' ?>" id="editPanel">
                    <div class="pf-panel-inner">
                        <div class="pf-tabs" role="tablist" aria-label="Pengaturan profil">
                            <button type="button" class="pf-toggle" role="tab" id="tab-avatar" aria-selected="true" aria-controls="pane-avatar" data-tab="avatar">Avatar</button>
                            <?php if (!$isAdminProfile): ?>
                                <button type="button" class="pf-toggle" role="tab" id="tab-bio" aria-selected="false" aria-controls="pane-bio" data-tab="bio">Bio</button>
                            <?php endif; ?>
                        </div>

                        <div class="pf-tabpane" role="tabpanel" id="pane-avatar" aria-labelledby="tab-avatar">
                            <div class="review-form-box" style="margin-top: 4px;">
                                <form method="POST" action="/reviewbuku/profile.php?user_id=<?= $targetUserId ?>" data-guard>
                                    <input type="hidden" name="action" value="update_avatar">
                                    <?= render_avatar_picker($currentAvatarData['id'], 'avatar', 'profileAvatarPreview') ?>
                                    <div class="pf-actions" style="margin-top: 14px;">
                                        <button type="submit" class="btn-primary" data-submit>Simpan avatar</button>
                                        <span class="pf-dirty-note pf-hidden" data-dirty-note>Ada perubahan yang belum disimpan.</span>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <?php if (!$isAdminProfile): ?>
                            <div class="pf-tabpane pf-hidden" role="tabpanel" id="pane-bio" aria-labelledby="tab-bio">
                                <div class="review-form-box" style="margin-top: 4px;">
                                    <form method="POST" action="/reviewbuku/profile.php?user_id=<?= $targetUserId ?>" data-guard>
                                        <input type="hidden" name="action" value="update_bio">
                                        <label for="bioInput" style="display: block; margin-bottom: 6px; font-weight: bold;">Edit bio:</label>
                                        <textarea id="bioInput" name="bio" rows="3" class="form-control" placeholder="Ceritakan genre favorit atau gaya baca kamu..." style="margin-bottom: 6px;"><?= htmlspecialchars($profileUser['bio'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                        <div class="pf-counter" id="bioCounter" aria-live="polite">0 karakter</div>
                                        <div class="pf-actions">
                                            <button type="submit" class="btn-secondary" data-submit>Simpan bio</button>
                                            <button type="button" class="pf-btn pf-btn-danger" id="bioReset">Reset</button>
                                            <span class="pf-dirty-note pf-hidden" data-dirty-note>Ada perubahan yang belum disimpan.</span>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <?php if (!$isAdminProfile): ?>
            <section class="detail-card">
                <h2 class="book-title" style="font-size: 1.25rem; margin-bottom: 12px;">Riwayat Ulasan (<span id="reviewTotal"><?= $totalReviews ?></span>)</h2>

                <?php if (empty($userReviews)): ?>
                    <p class="book-sinopsis">Belum ada ulasan yang ditulis oleh reviewer ini.</p>
                <?php else: ?>
                    <div class="pf-toolbar" role="search">
                        <input type="search" id="reviewSearch" class="pf-field pf-search" placeholder="Cari judul, penulis, atau isi ulasan" aria-label="Cari ulasan">
                        <select id="reviewRating" class="pf-field" aria-label="Filter rating">
                            <option value="0">Semua</option>
                            <option value="5">5</option>
                            <option value="4">4</option>
                            <option value="3">3</option>
                            <option value="2">2</option>
                            <option value="1">1</option>
                        </select>
                        <select id="reviewSort" class="pf-field" aria-label="Urutkan ulasan">
                            <option value="newest">Terbaru</option>
                            <option value="oldest">Terlama</option>
                            <option value="likes">Paling disukai</option>
                            <option value="rating-high">Rating tertinggi</option>
                            <option value="rating-low">Rating terendah</option>
                        </select>
                        <button type="button" class="pf-ghost pf-hidden" id="reviewClear">Reset filter</button>
                    </div>
                    <p class="pf-result-info" id="reviewInfo" aria-live="polite"></p>

                    <ul class="review-list" id="reviewList">
                        <?php foreach ($userReviews as $i => $rev): ?>
                            <li class="review-item"
                                data-index="<?= $i ?>"
                                data-rating="<?= (int) $rev['rating'] ?>"
                                data-likes="<?= (int) $rev['like_count'] ?>"
                                data-date="<?= htmlspecialchars($rev['tanggal'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="review-header">
                                    <div>
                                        <a href="/reviewbuku/books.php?book_id=<?= (int) $rev['book_id'] ?>" class="reviewer-link" data-hl>
                                            <?= htmlspecialchars($rev['judul_buku'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <span data-hl>(<?= htmlspecialchars($rev['penulis_buku'], ENT_QUOTES, 'UTF-8') ?>)</span>
                                        <span class="title-badge">Rating <?= (int) $rev['rating'] ?>/5</span>
                                    </div>
                                    <span class="like-btn liked">♥ <?= (int) $rev['like_count'] ?> Suka • <?= htmlspecialchars($rev['tanggal'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="pf-review-text" data-hl><?= nl2br(htmlspecialchars($rev['ulasan'], ENT_QUOTES, 'UTF-8')) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="pf-empty pf-hidden" id="reviewEmpty">Tidak ada ulasan yang cocok. Coba ubah kata kunci atau reset filter.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>

    <script>
    (function () {
        'use strict';
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var $ = function (s, r) { return (r || document).querySelector(s); };
        var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

        /* ---------- 1. Hitung naik statistik + isi progress bar (sekali saat load) ---------- */
        $$('[data-count-to]').forEach(function (el) {
            var target = parseInt(el.getAttribute('data-count-to'), 10) || 0;
            if (reduceMotion || target === 0) { return; }
            var start = null, dur = 800;
            el.textContent = '0';
            function step(ts) {
                if (start === null) { start = ts; }
                var p = Math.min((ts - start) / dur, 1);
                el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
                if (p < 1) { requestAnimationFrame(step); } else { el.textContent = target; }
            }
            requestAnimationFrame(step);
        });
        $$('.pf-progress-bar').forEach(function (bar) {
            var pct = bar.getAttribute('data-percent') || '0';
            requestAnimationFrame(function () { requestAnimationFrame(function () { bar.style.width = pct + '%'; }); });
        });

        /* ---------- 1b. Avatar 3D: ikut warna aksen situs, miring mengikuti kursor ---------- */
        var brand = $('.brand-logo');
        if (brand) { document.documentElement.style.setProperty('--pf-accent', getComputedStyle(brand).color); }
        var av = $('#pfAvatar');
        if (av && !reduceMotion) {
            var inner = $('.pf-avatar3d-inner', av);
            av.addEventListener('pointermove', function (e) {
                var r = av.getBoundingClientRect();
                var x = (e.clientX - r.left) / r.width - 0.5;
                var y = (e.clientY - r.top) / r.height - 0.5;
                inner.style.transform = 'rotateY(' + (x * 28) + 'deg) rotateX(' + (-y * 28) + 'deg) scale(1.06)';
            });
            av.addEventListener('pointerleave', function () { inner.style.transform = ''; });
        }
        function popAvatar() {
            if (!av) { return; }
            av.classList.remove('is-pop'); void av.offsetWidth; av.classList.add('is-pop');
        }

        /* ---------- 2. Alert: bisa ditutup + hilang otomatis ---------- */
        $$('.pf-alert').forEach(function (box) {
            function close() {
                box.classList.add('is-leaving');
                setTimeout(function () { box.remove(); }, reduceMotion ? 0 : 260);
            }
            $('.pf-alert-close', box).addEventListener('click', close);
            var ms = parseInt(box.getAttribute('data-autohide'), 10);
            if (ms > 0) { setTimeout(close, ms); }
        });

        /* ---------- 3. Panel edit + tab ---------- */
        var toggle = $('#editToggle'), panel = $('#editPanel');
        if (toggle && panel) {
            toggle.addEventListener('click', function () {
                var open = panel.classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.textContent = open ? 'Tutup edit' : 'Edit profil';
            });

            var tabs = $$('.pf-toggle', panel);
            function selectTab(name) {
                tabs.forEach(function (t) {
                    var on = t.getAttribute('data-tab') === name;
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    t.tabIndex = on ? 0 : -1;
                    var pane = document.getElementById('pane-' + t.getAttribute('data-tab'));
                    if (pane) { pane.classList.toggle('pf-hidden', !on); }
                });
            }
            tabs.forEach(function (t, i) {
                t.addEventListener('click', function () { selectTab(t.getAttribute('data-tab')); });
                t.addEventListener('keydown', function (e) {
                    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') { return; }
                    var n = tabs[(i + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
                    n.focus(); selectTab(n.getAttribute('data-tab'));
                });
            });
            <?php if ($openEditPanel && ($_POST['action'] ?? '') === 'update_bio'): ?>
            selectTab('bio');
            <?php endif; ?>
        }

        /* ---------- 4. Form: deteksi perubahan, tombol disabled, loading ---------- */
        var anyDirty = false;
        $$('form[data-guard]').forEach(function (form) {
            var submit = $('[data-submit]', form), note = $('[data-dirty-note]', form);
            var initial = new URLSearchParams(new FormData(form)).toString();
            function check() {
                var now = new URLSearchParams(new FormData(form)).toString();
                var dirty = now !== initial;
                form.dataset.dirty = dirty ? '1' : '';
                if (submit) { submit.disabled = !dirty; }
                if (note) { note.classList.toggle('pf-hidden', !dirty); }
                anyDirty = $$('form[data-guard]').some(function (f) { return f.dataset.dirty === '1'; });
            }
            form.addEventListener('input', check);
            form.addEventListener('change', check);
            form.addEventListener('click', function () { setTimeout(check, 0); if (form.querySelector('input[name="avatar"]')) { setTimeout(popAvatar, 0); } });
            form.addEventListener('reset', function () { setTimeout(check, 0); });
            form.addEventListener('submit', function () {
                anyDirty = false;
                if (submit) { submit.classList.add('is-loading'); }
            });
            check();
        });
        window.addEventListener('beforeunload', function (e) {
            if (anyDirty) { e.preventDefault(); e.returnValue = ''; }
        });

        /* ---------- 5. Bio: penghitung karakter + kembalikan ---------- */
        var bioInput = $('#bioInput'), bioCounter = $('#bioCounter'), bioReset = $('#bioReset');
        if (bioInput && bioCounter) {
            var original = bioInput.value;
            function count() {
                var n = bioInput.value.length;
                bioCounter.textContent = n + ' karakter';
                bioCounter.classList.toggle('is-long', n > 300);
            }
            bioInput.addEventListener('input', count);
            count();
            if (bioReset) {
                bioReset.addEventListener('click', function () {
                    bioInput.value = original;
                    count();
                    bioInput.dispatchEvent(new Event('input', { bubbles: true }));
                    bioInput.focus();
                });
            }
        }

        /* ---------- 6. Ulasan: cari, filter rating, urutkan, lipat teks panjang ---------- */
        var list = $('#reviewList');
        if (list) {
            var items = $$('.review-item', list);
            var qEl = $('#reviewSearch'), rEl = $('#reviewRating'), sEl = $('#reviewSort');
            var clearBtn = $('#reviewClear'), info = $('#reviewInfo'), empty = $('#reviewEmpty');
            var total = items.length;

            items.forEach(function (li) {
                $$('[data-hl]', li).forEach(function (el) { el.dataset.orig = el.innerHTML; });
            });

            items.forEach(function (li) {
                var text = $('.pf-review-text', li);
                if (!text) { return; }
                if (text.textContent.trim().length > 220) {
                    text.classList.add('is-clamped');
                    var btn = document.createElement('button');
                    btn.type = 'button'; btn.className = 'pf-more'; btn.textContent = 'Baca selengkapnya';
                    btn.setAttribute('aria-expanded', 'false');
                    btn.addEventListener('click', function () {
                        var clamped = text.classList.toggle('is-clamped');
                        btn.textContent = clamped ? 'Baca selengkapnya' : 'Ringkas';
                        btn.setAttribute('aria-expanded', clamped ? 'false' : 'true');
                    });
                    text.parentNode.appendChild(btn);
                }
            });

            function escRe(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }

            function highlight(el, q) {
                el.innerHTML = el.dataset.orig;
                if (!q) { return; }
                var re = new RegExp('(' + escRe(q) + ')', 'ig');
                var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
                var nodes = [], n;
                while ((n = walker.nextNode())) { if (re.test(n.nodeValue)) { nodes.push(n); } re.lastIndex = 0; }
                nodes.forEach(function (node) {
                    var frag = document.createDocumentFragment();
                    node.nodeValue.split(re).forEach(function (part, idx) {
                        if (idx % 2 === 1) {
                            var m = document.createElement('mark'); m.className = 'pf-mark'; m.textContent = part; frag.appendChild(m);
                        } else { frag.appendChild(document.createTextNode(part)); }
                    });
                    node.parentNode.replaceChild(frag, node);
                });
            }

            function sorter(mode) {
                return function (a, b) {
                    var ra = +a.dataset.rating, rb = +b.dataset.rating;
                    var la = +a.dataset.likes, lb = +b.dataset.likes;
                    var ia = +a.dataset.index, ib = +b.dataset.index;
                    switch (mode) {
                        case 'oldest': return ib - ia;
                        case 'likes': return (lb - la) || (ia - ib);
                        case 'rating-high': return (rb - ra) || (ia - ib);
                        case 'rating-low': return (ra - rb) || (ia - ib);
                        default: return ia - ib;
                    }
                };
            }

            function apply() {
                var q = (qEl.value || '').trim();
                var rating = parseInt(rEl.value, 10) || 0;
                var mode = sEl.value;
                var needle = q.toLowerCase();
                var shown = 0;

                items.slice().sort(sorter(mode)).forEach(function (li) {
                    list.appendChild(li);
                    var hay = li.textContent.toLowerCase();
                    var ok = (!needle || hay.indexOf(needle) !== -1) && (!rating || +li.dataset.rating === rating);
                    li.classList.toggle('pf-hidden', !ok);
                    if (ok) {
                        shown++;
                        $$('[data-hl]', li).forEach(function (el) { highlight(el, q); });
                        if (q && $('.pf-mark', $('.pf-review-text', li))) {
                            var t = $('.pf-review-text', li), b = $('.pf-more', li);
                            if (t.classList.contains('is-clamped') && b) { b.click(); }
                        }
                    }
                });

                clearBtn.classList.toggle('pf-hidden', !(q || rating || mode !== 'newest'));
                empty.classList.toggle('pf-hidden', shown !== 0);
                info.textContent = (q || rating)
                    ? 'Menampilkan ' + shown + ' dari ' + total + ' ulasan'
                    : '';
                $('#reviewTotal').textContent = total;
            }

            var timer;
            qEl.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(apply, 150); });
            rEl.addEventListener('change', apply);
            sEl.addEventListener('change', apply);
            clearBtn.addEventListener('click', function () {
                qEl.value = ''; rEl.value = '0'; sEl.value = 'newest'; apply(); qEl.focus();
            });
            document.addEventListener('keydown', function (e) {
                var tag = (document.activeElement && document.activeElement.tagName) || '';
                if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(tag)) { e.preventDefault(); qEl.focus(); }
            });
        }
    })();
    </script>
</body>
</html>