<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$error = '';
$success = '';

$allowedGenres = [
    'Fantasy',
    'Science Fiction',
    'Dystopian',
    'Action & Adventure',
    'Romance',
    'Mystery & Thriller',
    'Horror',
    'Historical Fiction',
];

// Hapus buku
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM books WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $success = 'Buku berhasil dihapus.';
    }
}

// Tambah atau edit buku
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['create', 'update'], true)) {
    $action = $_POST['action'];
    $id = (int) ($_POST['id'] ?? 0);
    $judul = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $tahunTerbitRaw = trim($_POST['tahun_terbit'] ?? '');
    $jumlahHalamanRaw = trim($_POST['jumlah_halaman'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');
    $sinopsis = trim($_POST['sinopsis'] ?? '');
    $cover = trim($_POST['cover'] ?? '');

    $tahunTerbit = $tahunTerbitRaw !== '' ? (int) $tahunTerbitRaw : null;
    $jumlahHalaman = $jumlahHalamanRaw !== '' ? (int) $jumlahHalamanRaw : null;

    if ($judul === '' || $penulis === '') {
        $error = 'Judul dan penulis wajib diisi.';
    } elseif ($tahunTerbit !== null && ($tahunTerbit < 1000 || $tahunTerbit > 2100)) {
        $error = 'Tahun terbit tidak valid.';
    } elseif ($jumlahHalaman !== null && $jumlahHalaman <= 0) {
        $error = 'Jumlah halaman harus lebih dari 0.';
    } else {
        if ($action === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO books (judul, penulis, genre, tahun_terbit, jumlah_halaman, penerbit, sinopsis, cover)
                 VALUES (:judul, :penulis, :genre, :tahun_terbit, :jumlah_halaman, :penerbit, :sinopsis, :cover)'
            );
            $stmt->execute([
                'judul' => $judul,
                'penulis' => $penulis,
                'genre' => $genre !== '' ? $genre : null,
                'tahun_terbit' => $tahunTerbit,
                'jumlah_halaman' => $jumlahHalaman,
                'penerbit' => $penerbit !== '' ? $penerbit : null,
                'sinopsis' => $sinopsis !== '' ? $sinopsis : null,
                'cover' => $cover !== '' ? $cover : null,
            ]);
            $success = 'Buku baru berhasil ditambahkan.';
        } elseif ($action === 'update' && $id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE books
                 SET judul = :judul,
                     penulis = :penulis,
                     genre = :genre,
                     tahun_terbit = :tahun_terbit,
                     jumlah_halaman = :jumlah_halaman,
                     penerbit = :penerbit,
                     sinopsis = :sinopsis,
                     cover = :cover
                 WHERE id = :id'
            );
            $stmt->execute([
                'id' => $id,
                'judul' => $judul,
                'penulis' => $penulis,
                'genre' => $genre !== '' ? $genre : null,
                'tahun_terbit' => $tahunTerbit,
                'jumlah_halaman' => $jumlahHalaman,
                'penerbit' => $penerbit !== '' ? $penerbit : null,
                'sinopsis' => $sinopsis !== '' ? $sinopsis : null,
                'cover' => $cover !== '' ? $cover : null,
            ]);
            $success = 'Data buku berhasil diperbarui.';
        }
    }
}

// Ambil data buku untuk mode edit jika ada ?edit=ID
$editBook = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM books WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $editId]);
        $editBook = $stmt->fetch();
    }
}

// Ambil seluruh daftar buku
$books = $pdo->query('SELECT * FROM books ORDER BY id DESC')->fetchAll();
$selectedGenre = $editBook['genre'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku (Admin) - Review Buku</title>
    <style>
        :root {
            --bg-page: #fdf4f6;
            --bg-card: #ffffff;
            --bg-soft: #fae8ed;
            --text-main: #2d2327;
            --text-muted: #6e5c63;
            --pink-main: #d83a78;
            --pink-dark: #b82b62;
            --sage-bg: #e4efe6;
            --sage-text: #35583c;
            --sage-border: #bfd6c3;
            --danger-bg: #fdebec;
            --danger-text: #a62639;
            --danger-border: #f3c2c7;
            --border-soft: #edd6dd;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: "Segoe UI", Arial, sans-serif;
            background-color: var(--bg-page);
            color: var(--text-main);
            line-height: 1.5;
        }

        .topbar {
            background-color: var(--bg-card);
            border-bottom: 1px solid var(--border-soft);
            padding: 14px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .brand-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .brand {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 22px;
            font-weight: bold;
            color: var(--pink-main);
            text-decoration: none;
        }

        .role-badge {
            background-color: var(--sage-bg);
            color: var(--sage-text);
            border: 1px solid var(--sage-border);
            font-size: 12px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 14px;
        }

        .user-info {
            color: var(--text-muted);
        }

        .nav-link {
            color: var(--text-main);
            text-decoration: none;
            font-weight: 500;
            padding: 6px 12px;
            border-radius: 8px;
        }

        .nav-link:hover {
            background-color: var(--bg-soft);
        }

        .btn-logout {
            background-color: var(--sage-bg);
            color: var(--sage-text);
            border: 1px solid var(--sage-border);
            text-decoration: none;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 13px;
        }

        .btn-logout:hover {
            filter: brightness(0.97);
        }

        .container {
            width: 100%;
            max-width: 1180px;
            margin: 28px auto 48px;
            padding: 0 20px;
            display: flex;
            flex-direction: column;
            gap: 22px;
            flex: 1;
        }

        .card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            padding: 24px 28px;
            box-shadow: 0 6px 20px rgba(216, 58, 120, 0.05);
        }

        .page-title {
            margin: 0 0 4px;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 26px;
            color: var(--text-main);
        }

        .page-subtitle {
            margin: 0;
            color: var(--text-muted);
            font-size: 14px;
        }

        .section-title {
            margin: 0 0 16px;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 20px;
            color: var(--text-main);
        }

        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-error {
            background-color: var(--danger-bg);
            color: var(--danger-text);
            border: 1px solid var(--danger-border);
        }

        .alert-success {
            background-color: var(--sage-bg);
            color: var(--sage-text);
            border: 1px solid var(--sage-border);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group-full {
            grid-column: 1 / -1;
        }

        label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-main);
        }

        input[type="text"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #e2c6cf;
            border-radius: 10px;
            font-family: inherit;
            font-size: 14px;
            color: var(--text-main);
            background-color: #fffdfd;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: var(--pink-main);
            box-shadow: 0 0 0 3px rgba(216, 58, 120, 0.12);
        }

        textarea {
            resize: vertical;
            min-height: 96px;
        }

        .form-actions {
            margin-top: 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn-primary {
            background-color: var(--pink-main);
            color: #ffffff;
            border: none;
            padding: 10px 20px;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-primary:hover {
            background-color: var(--pink-dark);
        }

        .btn-secondary {
            background-color: var(--sage-bg);
            color: var(--sage-text);
            border: 1px solid var(--sage-border);
            text-decoration: none;
            padding: 9px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid var(--border-soft);
            border-radius: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            background-color: var(--bg-card);
        }

        th {
            background-color: var(--bg-soft);
            color: var(--text-main);
            font-weight: 700;
            text-align: left;
            padding: 12px 14px;
            border-bottom: 1px solid var(--border-soft);
            white-space: nowrap;
        }

        td {
            padding: 12px 14px;
            border-bottom: 1px solid #f4e4e9;
            vertical-align: top;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background-color: #fff8fa;
        }

        .synopsis-cell {
            max-width: 280px;
            color: var(--text-muted);
        }

        .action-group {
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .btn-edit {
            background-color: var(--sage-bg);
            color: var(--sage-text);
            border: 1px solid var(--sage-border);
            text-decoration: none;
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-delete {
            background-color: var(--danger-bg);
            color: var(--danger-text);
            border: 1px solid var(--danger-border);
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .empty-state {
            text-align: center;
            color: var(--text-muted);
            padding: 24px 14px !important;
        }

        .footer {
            background-color: var(--bg-card);
            border-top: 1px solid var(--border-soft);
            padding: 18px 32px;
        }

        .footer-inner {
            max-width: 1180px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 13px;
            color: var(--text-muted);
        }

        .footer-links {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .footer-links a {
            color: var(--pink-main);
            text-decoration: none;
            font-weight: 600;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        @media (max-width: 720px) {
            .topbar,
            .footer {
                padding: 14px 18px;
            }

            .card {
                padding: 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand-group">
            <a href="/reviewbuku/index.php" class="brand">Readora</a>
            <span class="role-badge">Panel Admin</span>
        </div>

        <div class="nav-actions">
            <span class="user-info"><strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?></strong></span>
            <a href="/reviewbuku/index.php" class="nav-link">Beranda</a>
            <a href="/reviewbuku/logout.php" class="btn-logout">Logout</a>
        </div>
    </header>

    <main class="container">
        <section class="card">
            <h1 class="page-title">Kelola Buku</h1>
            <p class="page-subtitle">Tambah, perbarui, atau hapus data buku yang tampil pada katalog.</p>
        </section>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="card">
            <h2 class="section-title"><?= $editBook ? 'Edit Buku #' . (int) $editBook['id'] : 'Tambah Buku Baru' ?></h2>
            <form method="POST" action="/reviewbuku/admin/books.php">
                <input type="hidden" name="action" value="<?= $editBook ? 'update' : 'create' ?>">
                <?php if ($editBook): ?>
                    <input type="hidden" name="id" value="<?= (int) $editBook['id'] ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="judul">Judul</label>
                        <input id="judul" type="text" name="judul" value="<?= htmlspecialchars($editBook['judul'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="penulis">Penulis</label>
                        <input id="penulis" type="text" name="penulis" value="<?= htmlspecialchars($editBook['penulis'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="genre">Genre</label>
                        <select id="genre" name="genre">
                            <option value="">-- Pilih Genre --</option>
                            <?php foreach ($allowedGenres as $genreOption): ?>
                                <option value="<?= htmlspecialchars($genreOption, ENT_QUOTES, 'UTF-8') ?>" <?= $selectedGenre === $genreOption ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($genreOption, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                            <?php if ($selectedGenre !== '' && !in_array($selectedGenre, $allowedGenres, true)): ?>
                                <option value="<?= htmlspecialchars($selectedGenre, ENT_QUOTES, 'UTF-8') ?>" selected>
                                    <?= htmlspecialchars($selectedGenre, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="penerbit">Penerbit</label>
                        <input id="penerbit" type="text" name="penerbit" value="<?= htmlspecialchars($editBook['penerbit'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="form-group">
                        <label for="tahun_terbit">Tahun Terbit</label>
                        <input id="tahun_terbit" type="number" name="tahun_terbit" min="1000" max="2100" value="<?= htmlspecialchars(isset($editBook['tahun_terbit']) && $editBook['tahun_terbit'] !== null ? (string) $editBook['tahun_terbit'] : '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="form-group">
                        <label for="jumlah_halaman">Jumlah Halaman</label>
                        <input id="jumlah_halaman" type="number" name="jumlah_halaman" min="1" value="<?= htmlspecialchars(isset($editBook['jumlah_halaman']) && $editBook['jumlah_halaman'] !== null ? (string) $editBook['jumlah_halaman'] : '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="form-group form-group-full">
                        <label for="cover">Cover (link URL)</label>
                        <input id="cover" type="text" name="cover" value="<?= htmlspecialchars($editBook['cover'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="form-group form-group-full">
                        <label for="sinopsis">Sinopsis</label>
                        <textarea id="sinopsis" name="sinopsis" rows="4"><?= htmlspecialchars($editBook['sinopsis'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary"><?= $editBook ? 'Simpan Perubahan' : 'Tambah Buku' ?></button>
                    <?php if ($editBook): ?>
                        <a href="/reviewbuku/admin/books.php" class="btn-secondary">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <h2 class="section-title">Daftar Buku</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul</th>
                            <th>Penulis</th>
                            <th>Genre</th>
                            <th>Tahun</th>
                            <th>Hal.</th>
                            <th>Penerbit</th>
                            <th>Sinopsis</th>
                            <th>Cover</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($books)): ?>
                            <tr>
                                <td colspan="10" class="empty-state">Belum ada data buku.</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; ?>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars($book['penulis'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($book['genre'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(isset($book['tahun_terbit']) && $book['tahun_terbit'] !== null ? (string) $book['tahun_terbit'] : '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars(isset($book['jumlah_halaman']) && $book['jumlah_halaman'] !== null ? (string) $book['jumlah_halaman'] : '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($book['penerbit'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="synopsis-cell"><?= htmlspecialchars($book['sinopsis'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($book['cover'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <div class="action-group">
                                            <a href="/reviewbuku/admin/books.php?edit=<?= (int) $book['id'] ?>" class="btn-edit">Edit</a>
                                            <form method="POST" action="/reviewbuku/admin/books.php" onsubmit="return confirm('Yakin ingin menghapus buku ini?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                                                <button type="submit" class="btn-delete">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>