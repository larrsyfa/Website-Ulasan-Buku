<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool 
{
    return isset($_SESSION['user_id']); // Mengecek apakah pengguna sudah login (berdasarkan data user_id di sesi)
}

function current_user_role(): string
{
    return $_SESSION['role'] ?? 'guest'; // Mengambil role/peran pengguna saat ini (default 'guest' jika belum login)
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /reviewbuku/login.php'); // jika pengguna belum login, dialihkan ke halaman login
        exit;
    }
}

function require_admin(): void // Membatasi akses khusus admin; jika bukan admin, tampilkan error 403
{
    require_login();
    if (current_user_role() !== 'admin') {
        http_response_code(403);
        echo "Akses ditolak: halaman ini khusus admin.";
        exit;
    }
}