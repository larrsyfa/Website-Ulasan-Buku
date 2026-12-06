<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';

if (is_logged_in()) { // Jika pengguna sudah login, arahkan ke halaman yang sesuai
    header('Location: /reviewbuku/index.php'); 
    exit;
}

// Token CSRF sederhana
if (empty($_SESSION['csrf_register'])) {
    $_SESSION['csrf_register'] = bin2hex(random_bytes(32)); // Token CSRF untuk formulir pendaftaran
}

function is_strong_password(string $password): bool // Fungsi untuk memeriksa kekuatan password
{
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/\d/', $password) === 1
        && preg_match('/[^A-Za-z0-9]/', $password) === 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
    $nama = trim($_POST['nama'] ?? ''); //agar nama tidak memiliki spasi di awal atau akhir
    $email = strtolower(trim($_POST['email'] ?? '')); //untuk email, agar tidak ada spasi di awal atau akhir dan semua huruf menjadi huruf kecil
    $password = $_POST['password'] ?? ''; //password tidak di-trim karena spasi bisa menjadi bagian dari password
    $passwordConfirm = $_POST['password_confirm'] ?? ''; // konfirmasi password juga tidak di-trim karena spasi bisa menjadi bagian dari password
    $token = $_POST['csrf'] ?? '';

    if (!hash_equals($_SESSION['csrf_register'], $token)) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($nama === '' || $email === '' || $password === '' || $passwordConfirm === '') {
        $error = 'Nama, email, password, dan konfirmasi password wajib diisi.';
    } elseif (mb_strlen($nama) < 2 || mb_strlen($nama) > 50) {
        $error = 'Nama harus 2 sampai 50 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif (!is_strong_password($password)) {
        $error = 'Password harus mengandung huruf besar, huruf kecil, angka, dan simbol.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $checkStmt->execute(['email' => $email]);

        if ($checkStmt->fetch()) {
            $error = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
        } else {
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT); // Hash password sebelum disimpan ke database
                $insertStmt = $pdo->prepare( // Menyimpan data pengguna baru ke database
                    'INSERT INTO users (nama, email, password, role, onboarding_done) 
                     VALUES (:nama, :email, :password, :role, 0)'
                );
                $insertStmt->execute([ 
                    'nama' => $nama,
                    'email' => $email,
                    'password' => $hashedPassword,
                    'role' => 'user',
                ]);

                $newUserId = (int) $pdo->lastInsertId(); // Mendapatkan ID pengguna baru yang baru saja dibuat

                session_regenerate_id(true); 
                unset($_SESSION['csrf_register']); //

                // Set session login agar user baru bisa langsung masuk ke alur onboarding
                $_SESSION['user_id'] = $newUserId; 
                $_SESSION['user_nama'] = $nama;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'user'; 
                $_SESSION['onboarding_done'] = 0; // menandai bahwa pengguna baru belum menyelesaikan onboarding

                header('Location: /reviewbuku/onboarding.php');
                exit;
            } catch (PDOException $e) {
                // Kode 23000 = duplikat (email didaftarkan bersamaan)
                $error = ($e->getCode() === '23000')
                    ? 'Email sudah terdaftar. Silakan gunakan email lain atau login.'
                    : 'Terjadi kesalahan saat mendaftar. Coba lagi sebentar lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Readora</title>
    <link rel="stylesheet" href="/reviewbuku/assets/css/style.css">
    <style>
        /* Memakai variabel warna dari style.css (rose, sage, blush) */
        body {
            min-height: 100vh;
            background:
                radial-gradient(860px 460px at 10% -6%, #FAD2E1 0%, transparent 62%),
                radial-gradient(820px 460px at 92% 106%, #FBCFE8 0%, transparent 62%),
                #FFF0F5;
            background-attachment: fixed;
        }

        .shell {
            width: calc(100% - 36px);
            max-width: 1020px;
            margin: 28px auto 56px;
            display: grid;
            grid-template-columns: 1fr 1.05fr;
            background: var(--card-white);
            border: 1px solid var(--border-rose);
            border-radius: 26px;
            overflow: hidden;
            box-shadow: 0 28px 56px -22px rgba(190, 24, 93, .28);
        }

        /* ---------- Panel kiri ---------- */
        .promo {
            position: relative;
            padding: 36px 32px;
            color: #FFF1F5;
            background:
                radial-gradient(400px 300px at 0% 0%, rgba(255,255,255,.18), transparent 60%),
                linear-gradient(155deg, var(--rose-pink) 0%, var(--rose-dark) 55%, #9D174D 100%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 20px;
            overflow: hidden;
        }
        .promo-top { position: relative; z-index: 2; }
        .promo h2 {
            font-size: 1.75rem;
            line-height: 1.25;
            margin: 0 0 10px;
        }
        .promo .lead { margin: 0; opacity: .92; font-size: .95rem; line-height: 1.5; }

        /* UI 3 Cover Buku melengkung & gerak pelan */
        .book-showcase {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 176px;
            margin: 2px 0;
        }

        .book-ui-card {
            width: 108px;
            height: 158px;
            border-radius: 14px;
            background-color: #FFFDF8;
            background-size: cover;
            background-position: center;
            box-shadow: 0 18px 30px -10px rgba(65, 9, 34, 0.48);
            border: 1.5px solid rgba(255, 255, 255, 0.85);
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        .book-ui-card::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(
                125deg,
                rgba(255, 255, 255, 0.22) 0%,
                rgba(255, 255, 255, 0) 45%,
                rgba(0, 0, 0, 0.14) 100%
            );
            pointer-events: none;
        }

        .book-ui-card.book-left {
            background-image: url('https://m.media-amazon.com/images/I/712cDO7d73L._AC_UF1000,1000_QL80_.jpg');
            transform: translateX(24px) translateY(8px) rotate(-11deg);
            animation: driftBookLeft 6s ease-in-out infinite;
            z-index: 1;
        }

        .book-ui-card.book-center {
            background-image: url('https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1764703833i/54493401.jpg');
            transform: translateY(-4px) rotate(0deg);
            animation: driftBookCenter 6.8s ease-in-out infinite;
            z-index: 3;
        }

        .book-ui-card.book-right {
            background-image: url('https://cdn.gramedia.com/uploads/items/img20220905_11493451.jpg');
            transform: translateX(-24px) translateY(8px) rotate(11deg);
            animation: driftBookRight 6.4s ease-in-out infinite;
            z-index: 2;
        }

        @keyframes driftBookLeft {
            0%, 100% {
                transform: translateX(24px) translateY(8px) rotate(-11deg);
            }
            50% {
                transform: translateX(21px) translateY(1px) rotate(-8.5deg);
            }
        }

        @keyframes driftBookCenter {
            0%, 100% {
                transform: translateY(-4px) rotate(0deg);
            }
            50% {
                transform: translateY(-10px) rotate(1.5deg);
            }
        }

        @keyframes driftBookRight {
            0%, 100% {
                transform: translateX(-24px) translateY(8px) rotate(11deg);
            }
            50% {
                transform: translateX(-21px) translateY(1px) rotate(8.5deg);
            }
        }

        .perks {
            position: relative;
            z-index: 2;
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 10px;
        }
        .perks li {
            display: flex; gap: 10px; align-items: center;
            background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.22);
            padding: 10px 12px;
            border-radius: 14px;
            font-size: .88rem;
            line-height: 1.4;
        }
        .perks .ic {
            flex: 0 0 30px; height: 30px;
            display: grid; place-items: center;
            border-radius: 10px;
            background: rgba(255,255,255,.2);
            font-size: .95rem;
        }

        /* ---------- Panel kanan ---------- */
        .form-side { padding: 40px 38px; }
        .form-side h1 { font-size: 1.85rem; margin: 0 0 6px; }
        .sub { color: var(--muted-text); margin: 0 0 22px; font-size: .94rem; }

        .alert-box {
            background: #FEF2F2;
            color: #B91C1C;
            border: 1px solid #FECACA;
            border-left: 4px solid #B91C1C;
            padding: 12px 14px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: .92rem;
            animation: shake .4s;
        }
        @keyframes shake {
            0%,100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .field { margin-bottom: 15px; }
        .field label { display: block; font-weight: bold; font-size: .88rem; margin-bottom: 6px; }
        .control { position: relative; display: flex; align-items: center; }
        .control .lead-ic {
            position: absolute; left: 14px;
            font-size: 1rem; opacity: .6;
            pointer-events: none;
        }
        .control input {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border: 1.5px solid var(--border-rose);
            border-radius: 12px;
            background: #fff;
            font: inherit;
            font-size: .95rem;
            color: var(--cocoa-text);
            transition: border-color .2s, box-shadow .2s;
        }
        .control input::placeholder { color: #BDAFB5; }
        .control input:focus {
            outline: none;
            border-color: var(--rose-pink);
            box-shadow: 0 0 0 4px rgba(219, 39, 119, .12);
        }
        .control input.is-bad { border-color: #DC2626; }
        .control input.is-good { border-color: var(--olive-sage); }

        .eye {
            position: absolute; right: 8px;
            border: none; background: transparent;
            color: var(--muted-text);
            font: inherit; font-size: .82rem; font-weight: bold;
            padding: 6px 10px;
            border-radius: 8px;
            cursor: pointer;
        }
        .eye:hover { background: var(--rose-soft); color: var(--rose-dark); }
        .control.has-eye input { padding-right: 100px; }

        .meter { display: flex; gap: 5px; margin-top: 10px; }
        .meter i {
            flex: 1; height: 5px; border-radius: 99px;
            background: #F1E4E7;
            transition: background .25s;
        }
        .meter-text { font-size: .8rem; color: var(--muted-text); margin: 6px 0 0; line-height: 1.45; }
        .meter-text strong { color: var(--cocoa-text); }
        .match-text { font-size: .8rem; margin: 6px 0 0; min-height: 1em; }
        .match-text.ok { color: var(--olive-sage); }
        .match-text.bad { color: #B91C1C; }

        .btn-main {
            width: 100%;
            margin-top: 8px;
            padding: 14px;
            border: none;
            border-radius: 999px;
            background: linear-gradient(135deg, var(--rose-pink), var(--rose-dark));
            color: #fff;
            font: inherit;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            box-shadow: 0 10px 20px -8px rgba(219, 39, 119, .55);
            transition: transform .15s, box-shadow .15s, opacity .2s;
        }
        .btn-main:hover { transform: translateY(-1px); box-shadow: 0 14px 24px -8px rgba(219, 39, 119, .6); }
        .btn-main:active { transform: translateY(0); }
        .btn-main:disabled { opacity: .7; cursor: wait; transform: none; }

        .login-line { text-align: center; margin: 20px 0 0; color: var(--muted-text); font-size: .92rem; }
        .login-line a { color: var(--olive-sage); font-weight: bold; text-decoration: none; }
        .login-line a:hover { text-decoration: underline; }

        @media (max-width: 820px) {
            .shell { grid-template-columns: 1fr; border-radius: 22px; margin-top: 18px; }
            .promo { padding: 26px 22px; }
            .promo h2 { font-size: 1.45rem; }
            .book-showcase { height: 154px; }
            .book-ui-card { width: 96px; height: 140px; }
            .perks { display: none; }
            .form-side { padding: 28px 22px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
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
                <a href="/reviewbuku/login.php" class="btn-secondary">Login</a>
            </nav>
        </div>
    </header>

    <main class="shell">
        <section class="promo">
            <div class="promo-top">
                <h2>Mulai petualangan bacamu hari ini.</h2>
                <p class="lead">Catat bacaan, temukan buku yang cocok denganmu, dan bagikan pendapatmu ke sesama pembaca.</p>
            </div>

            <div class="book-showcase" aria-hidden="true">
                <div class="book-ui-card book-left"></div>
                <div class="book-ui-card book-center"></div>
                <div class="book-ui-card book-right"></div>
            </div>

            <ul class="perks">
                <li><span class="ic">&#127919;</span><span>Atur target bacaan dan pantau progresmu.</span></li>
                <li><span class="ic">&#127912;</span><span>Pilih genre favorit supaya rekomendasi lebih pas.</span></li>
                <li><span class="ic">&#11088;</span><span>Tulis ulasan dan dapatkan <strong>+10 poin</strong> tiap ulasan.</span></li>
            </ul>
        </section>

        <section class="form-side">
            <h1>Buat Akun</h1>
            <p class="sub">Gratis dan cuma butuh satu menit.</p>

            <?php if ($error !== ''): ?>
                <div class="alert-box" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="/reviewbuku/register.php" id="registerForm" novalidate>
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_register'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="field">
                    <label for="nama">Nama</label>
                    <div class="control">
                        <span class="lead-ic" aria-hidden="true">&#128100;</span>
                        <input type="text" id="nama" name="nama" placeholder="Contoh: Larra Syifa"
                               maxlength="50" autocomplete="name" autofocus required
                               value="<?= htmlspecialchars($_POST['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <div class="control">
                        <span class="lead-ic" aria-hidden="true">&#9993;</span>
                        <input type="email" id="email" name="email" placeholder="nama@email.com"
                               autocomplete="email" required
                               value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="control has-eye">
                        <span class="lead-ic" aria-hidden="true">&#128274;</span>
                        <input type="password" id="password" name="password" placeholder="Min. 8 karakter (A-Z, a-z, 0-9, simbol)"
                               minlength="8" autocomplete="new-password" required>
                        <button type="button" class="eye" data-target="password">Lihat</button>
                    </div>
                    <div class="meter" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                    <p class="meter-text" id="meterText" aria-live="polite">Kekuatan password: <strong>Belum diisi</strong></p>
                </div>

                <div class="field">
                    <label for="password_confirm">Konfirmasi Password</label>
                    <div class="control has-eye">
                        <span class="lead-ic" aria-hidden="true">&#128273;</span>
                        <input type="password" id="password_confirm" name="password_confirm" placeholder="Ulangi password"
                               minlength="8" autocomplete="new-password" required>
                        <button type="button" class="eye" data-target="password_confirm">Lihat</button>
                    </div>
                    <p class="match-text" id="matchText" aria-live="polite"></p>
                </div>

                <button type="submit" id="submitBtn" class="btn-main">Daftar Sekarang</button>
            </form>

            <p class="login-line">Sudah punya akun? <a href="/reviewbuku/login.php">Login di sini</a></p>
        </section>
    </main>

    <script>
        const form = document.getElementById('registerForm');
        const nama = document.getElementById('nama');
        const email = document.getElementById('email');
        const pass = document.getElementById('password');
        const confirmPass = document.getElementById('password_confirm');
        const meterBars = document.querySelectorAll('.meter i');
        const meterText = document.getElementById('meterText');
        const matchText = document.getElementById('matchText');
        const submitBtn = document.getElementById('submitBtn');

        document.querySelectorAll('.eye').forEach(btn => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.target);
                const hidden = input.type === 'password';
                input.type = hidden ? 'text' : 'password';
                btn.textContent = hidden ? 'Sembunyikan' : 'Lihat';
            });
        });

        const levels = [
            { label: 'Belum diisi',  color: '#F1E4E7' },
            { label: 'Terlalu pendek', color: '#DC2626' },
            { label: 'Lemah',        color: '#F59E0B' },
            { label: 'Cukup kuat',   color: '#8FB996' },
            { label: 'Kuat',         color: '#4D7C5B' }
        ];

        function analyze(v) {
            const hasMinLen = v.length >= 8;
            const hasUpper = /[A-Z]/.test(v);
            const hasLower = /[a-z]/.test(v);
            const hasDigit = /\d/.test(v);
            const hasSymbol = /[^A-Za-z0-9]/.test(v);

            const criteriaCount = Number(hasMinLen) + Number(hasUpper) + Number(hasLower) + Number(hasDigit) + Number(hasSymbol);

            let level = 0;
            if (v.length === 0) level = 0;
            else if (!hasMinLen) level = 1;
            else if (criteriaCount === 5) level = 4;
            else if (criteriaCount >= 3) level = 3;
            else level = 2;

            const missing = [];
            if (!hasMinLen) missing.push('minimal 8 karakter');
            if (!hasUpper) missing.push('huruf besar');
            if (!hasLower) missing.push('huruf kecil');
            if (!hasDigit) missing.push('angka');
            if (!hasSymbol) missing.push('simbol');

            return { level, missing };
        }

        function updateMeter() {
            const v = pass.value;
            const { level, missing } = analyze(v);

            meterBars.forEach((bar, i) => {
                bar.style.background = i < level ? levels[level].color : '#F1E4E7';
            });

            let html = 'Kekuatan password: <strong>' + levels[level].label + '</strong>';
            if (v.length > 0 && v.length < 8) {
                html += ' (' + v.length + '/8 karakter)';
            }
            if (level > 0 && level < 4 && missing.length) {
                html += ' &middot; Perlu: ' + missing.join(', ');
            }
            meterText.innerHTML = html;

            pass.classList.toggle('is-bad', v.length > 0 && level < 4);
            pass.classList.toggle('is-good', level === 4);
        }

        function updateMatch() {
            const a = pass.value, b = confirmPass.value;
            confirmPass.classList.remove('is-bad', 'is-good');
            matchText.className = 'match-text';
            if (b === '') { matchText.textContent = ''; return; }
            if (a === b) {
                matchText.textContent = 'Password cocok.';
                matchText.classList.add('ok');
                confirmPass.classList.add('is-good');
            } else {
                matchText.textContent = 'Password belum sama.';
                matchText.classList.add('bad');
                confirmPass.classList.add('is-bad');
            }
        }

        pass.addEventListener('input', () => { updateMeter(); updateMatch(); });
        confirmPass.addEventListener('input', updateMatch);

        email.addEventListener('blur', () => {
            if (email.value.trim() === '') { email.classList.remove('is-bad', 'is-good'); return; }
            const ok = email.checkValidity();
            email.classList.toggle('is-bad', !ok);
            email.classList.toggle('is-good', ok);
        });

        form.addEventListener('submit', (e) => {
            let problem = '';
            const { level, missing } = analyze(pass.value);

            if (nama.value.trim().length < 2) problem = 'Nama minimal 2 karakter.';
            else if (!email.checkValidity()) problem = 'Format email tidak valid.';
            else if (pass.value.length < 8) problem = 'Password minimal 8 karakter.';
            else if (level < 4) problem = 'Password harus mengandung ' + missing.join(', ') + '.';
            else if (pass.value !== confirmPass.value) problem = 'Konfirmasi password tidak cocok.';

            if (problem) {
                e.preventDefault();
                matchText.className = 'match-text bad';
                matchText.textContent = problem;
                return;
            }
            submitBtn.disabled = true;
            submitBtn.textContent = 'Mendaftarkan...';
        });

        updateMeter();
    </script>
</body>
</html>