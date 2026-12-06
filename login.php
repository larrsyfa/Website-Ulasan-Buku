<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';

if (is_logged_in()) { // Jika pengguna sudah login, arahkan ke halaman yang sesuai
    $role = $_SESSION['role'] ?? 'user';
    if ($role === 'admin') {
        header('Location: /reviewbuku/admin/books.php');
        exit;
    }
    if (empty($_SESSION['onboarding_done'])) {
        header('Location: /reviewbuku/onboarding.php'); 
        exit;
    }
    header('Location: /reviewbuku/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Memproses form login
    $email = trim($_POST['email'] ?? ''); // Mengambil email dari form, jika tidak ada maka default ke string kosong
    $password = $_POST['password'] ?? '';

    // Validasi input
    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare( // untuk cetak biru query sql sblm nilai dimasukkan agar aman dari sql injection
            'SELECT id, nama, email, password, role, onboarding_done
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) { // Jika pengguna ditemukan dan password cocok
            session_regenerate_id(true); // Mengamankan sesi dengan membuat ID sesi baru
            $_SESSION['user_id'] = (int) $user['id']; // Menyimpan ID pengguna 
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'] ?? 'user';
            $_SESSION['onboarding_done'] = (int) ($user['onboarding_done'] ?? 0); // Menyimpan status onboarding pengguna

            if ($_SESSION['role'] === 'admin') {
                header('Location: /reviewbuku/admin/books.php'); // Jika pengguna adalah admin, arahkan ke halaman admin
                exit;
            }

            if ($_SESSION['onboarding_done'] === 0) {
                header('Location: /reviewbuku/onboarding.php'); // Jika pengguna belum menyelesaikan onboarding, arahkan ke halaman onboarding
                exit;
            }

            header('Location: /reviewbuku/index.php'); // Jika pengguna adalah user biasa dan sudah menyelesaikan onboarding, arahkan ke halaman utama
            exit;
        } else {
            $error = 'Email atau password tidak sesuai.'; // Jika pengguna tidak ditemukan atau password tidak cocok, tampilkan pesan error
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Readora</title>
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

        .login-wrap {
            max-width: 460px;
            margin: 36px auto 56px;
            padding: 0 18px;
        }

        .login-card {
            background: linear-gradient(160deg, #FFF5F8 0%, #FFE6EE 100%);
            border: 1.5px solid var(--border-rose);
            border-radius: 22px;
            padding: 28px 26px;
            box-shadow: 0 22px 44px -22px rgba(190, 24, 93, 0.28);
        }

        .login-title {
            margin: 4px 0 8px;
            font-size: 1.65rem;
            line-height: 1.25;
            color: var(--cocoa-text);
        }

        .login-desc {
            margin: 0 0 20px;
            font-size: 0.94rem;
            line-height: 1.55;
            color: var(--muted-text);
        }

        .login-alert {
            background: #FEF2F2;
            color: #B91C1C;
            border: 1px solid #FECACA;
            border-left: 4px solid #B91C1C;
            padding: 11px 14px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 0.9rem;
        }

        .login-label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
            font-size: 0.88rem;
            color: var(--cocoa-text);
        }

        .login-input {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid var(--border-rose);
            border-radius: 12px;
            background-color: #FFFFFF;
            color: var(--cocoa-text);
            font: inherit;
            font-size: 0.95rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .login-input::placeholder {
            color: #BDAFB5;
        }

        .login-input:focus {
            outline: none;
            background-color: #FFFFFF;
            border-color: var(--rose-pink);
            box-shadow: 0 0 0 4px rgba(219, 39, 119, 0.12);
        }

        /* Menjaga kotak input tetap putih saat autofill browser aktif */
        .login-input:-webkit-autofill,
        .login-input:-webkit-autofill:hover,
        .login-input:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--cocoa-text);
            -webkit-box-shadow: 0 0 0 1000px #FFFFFF inset;
            transition: background-color 5000s ease-in-out 0s;
        }

        .password-row {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-bottom: 18px;
        }

        .login-eye-btn {
            white-space: nowrap;
            border: 1px solid #C6DBC9;
            background: var(--olive-soft);
            color: var(--olive-sage);
            border-radius: 12px;
            padding: 11px 14px;
            font: inherit;
            font-size: 0.86rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s ease, color 0.2s ease;
        }

        .login-eye-btn:hover {
            background: var(--olive-sage);
            color: #FFFFFF;
        }

        .login-submit-btn {
            width: 100%;
            padding: 13px 16px;
            border: none;
            border-radius: 999px;
            background: linear-gradient(135deg, var(--rose-pink), var(--rose-dark));
            color: #FFFFFF;
            font: inherit;
            font-weight: bold;
            font-size: 0.98rem;
            cursor: pointer;
            box-shadow: 0 10px 20px -8px rgba(219, 39, 119, 0.55);
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.2s ease;
        }

        .login-submit-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 24px -8px rgba(219, 39, 119, 0.6);
        }

        .login-submit-btn:disabled {
            opacity: 0.7;
            cursor: wait;
            transform: none;
        }

        .login-footer-text {
            margin: 18px 0 0;
            text-align: center;
            font-size: 0.92rem;
            color: var(--muted-text);
        }

        .login-footer-text a {
            color: var(--olive-sage);
            font-weight: bold;
            text-decoration: none;
        }

        .login-footer-text a:hover {
            text-decoration: underline;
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
                <a href="/reviewbuku/register.php" class="btn-primary">Daftar</a>
            </nav>
        </div>
    </header>

    <main class="login-wrap">
        <article class="login-card">
            <h1 class="login-title">Selamat Datang Kembali</h1>
            <p class="login-desc">
                Masuk untuk menulis ulasan, memberi suka, mengumpulkan poin, dan mengelola profil bacamu.
            </p>

            <?php if ($error !== ''): ?>
                <div class="login-alert" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="/reviewbuku/login.php" id="loginForm">
                <label for="email" class="login-label">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="login-input"
                    placeholder="nama@email.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    autocomplete="email"
                    required
                    autofocus
                    style="margin-bottom: 14px;"
                >

                <label for="password" class="login-label">Password</label>
                <div class="password-row">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="login-input"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >
                    <button type="button" id="togglePassword" class="login-eye-btn">
                        Lihat
                    </button>
                </div>

                <button type="submit" id="submitLoginBtn" class="login-submit-btn">
                    Login
                </button>
            </form>

            <p class="login-footer-text">
                Belum punya akun? <a href="/reviewbuku/register.php">Daftar di sini</a>
            </p>
        </article>
    </main>

    <script>
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitLoginBtn');

        toggleBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleBtn.textContent = isHidden ? 'Sembunyikan' : 'Lihat';
        });

        loginForm.addEventListener('submit', () => {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses...';
        });
    </script>
</body>
</html>