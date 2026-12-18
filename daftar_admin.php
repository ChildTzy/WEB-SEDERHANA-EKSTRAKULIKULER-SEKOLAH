<?php
session_start();
require_once 'config.php';

$adminInviteCode = 'MAN21-ADMIN-2026';

$errorMsg = '';
$successMsg = '';

$namaLengkap = trim($_POST['nama_lengkap'] ?? '');
$identifier = trim($_POST['identifier'] ?? '');
$email = trim($_POST['email'] ?? '');
$kodeAkses = trim($_POST['kode_akses'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

    if ($namaLengkap === '' || $identifier === '' || $email === '' || $password === '' || $kodeAkses === '') {
        $errorMsg = 'Mohon lengkapi seluruh kolom pendaftaran pembina / admin.';
    } elseif (!hash_equals($adminInviteCode, $kodeAkses)) {
        $errorMsg = 'Kode akses pembina / admin tidak valid.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Format email belum valid.';
    } elseif (mb_strlen($password) < 6) {
        $errorMsg = 'Kata sandi minimal 6 karakter.';
    } elseif ($password !== $konfirmasiPassword) {
        $errorMsg = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        try {
            $cekStmt = $pdo->prepare("
                SELECT id FROM users
                WHERE identifier = :identifier OR email = :email
                LIMIT 1
            ");
            $cekStmt->execute([
                ':identifier' => $identifier,
                ':email' => $email,
            ]);

            if ($cekStmt->fetch()) {
                $errorMsg = 'NIP atau Email tersebut sudah terdaftar di sistem.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $insStmt = $pdo->prepare("
                    INSERT INTO users (role, nama_lengkap, identifier, kelas, email, password_hash)
                    VALUES ('admin', :nama_lengkap, :identifier, NULL, :email, :password_hash)
                ");
                $insStmt->execute([
                    ':nama_lengkap' => $namaLengkap,
                    ':identifier' => $identifier,
                    ':email' => $email,
                    ':password_hash' => $passwordHash,
                ]);

                $successMsg = 'Akun Pembina / Admin berhasil didaftarkan. Silakan masuk menggunakan NIP atau Email Anda.';
                $namaLengkap = '';
                $identifier = '';
                $email = '';
                $kodeAkses = '';
            }
        } catch (PDOException $e) {
            $errorMsg = 'Terjadi kesalahan saat menyimpan akun admin: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Pembina / Admin — Ekskul MAN 21 JAKARTA</title>
    <link rel="stylesheet" href="asset/style.css">
</head>
<body>
    <header class="login-topbar">
        <div class="container login-topbar-inner">
            <a href="login.php?role=admin" class="back-link">
                <span>&larr;</span>
                <span>Kembali ke Login Admin</span>
            </a>

            <a href="index.php" class="login-brand">
                <span class="login-brand-badge">&#127891;</span>
                <span>Ekskul MAN 21 JAKARTA</span>
            </a>
        </div>
    </header>

    <main class="login-main">
        <div class="login-card">
            <div class="login-header">
                <h1>Daftar Akun Pembina / Admin</h1>
                <p>Registrasi akun pengelola pendaftaran dan jadwal ekstrakurikuler MAN 21 JAKARTA.</p>
            </div>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>

            <?php if ($successMsg !== ''): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($successMsg) ?>
                    <div style="margin-top: 10px;">
                        <a href="login.php?role=admin" class="btn btn-primary btn-sm">Masuk ke Portal Admin &rarr;</a>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="daftar_admin.php">
                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="nama_lengkap">Nama Lengkap Pembina / Admin *</label>
                    <input
                        type="text"
                        id="nama_lengkap"
                        name="nama_lengkap"
                        class="form-control"
                        required
                        value="<?= htmlspecialchars($namaLengkap) ?>"
                        placeholder="Contoh: Drs. Ahmad Fauzi, M.Pd."
                    >
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="identifier">NIP / ID Pembina *</label>
                    <input
                        type="text"
                        id="identifier"
                        name="identifier"
                        class="form-control"
                        required
                        value="<?= htmlspecialchars($identifier) ?>"
                        placeholder="Masukkan NIP atau ID unik pembina"
                    >
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="email">Email Resmi / Aktif *</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        required
                        value="<?= htmlspecialchars($email) ?>"
                        placeholder="contoh: pembina@man21jakarta.sch.id"
                    >
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="password">Kata Sandi *</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        minlength="6"
                        required
                        placeholder="Minimal 6 karakter"
                    >
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="konfirmasi_password">Konfirmasi Kata Sandi *</label>
                    <input
                        type="password"
                        id="konfirmasi_password"
                        name="konfirmasi_password"
                        class="form-control"
                        minlength="6"
                        required
                        placeholder="Ulangi kata sandi"
                    >
                </div>

                <div class="form-group" style="margin-bottom: 18px;">
                    <label for="kode_akses">Kode Akses Admin *</label>
                    <input
                        type="password"
                        id="kode_akses"
                        name="kode_akses"
                        class="form-control"
                        required
                        value="<?= htmlspecialchars($kodeAkses) ?>"
                        placeholder="Masukkan kode akses pendaftaran admin"
                    >
                    <span class="field-hint">Hubungi kesiswaan / pengelola sistem untuk kode akses admin.</span>
                </div>

                <button type="submit" class="btn btn-primary login-submit">
                    Daftarkan Akun Admin &rarr;
                </button>
            </form>

            <div class="login-footer-note">
                Sudah memiliki akun pembina? <a href="login.php?role=admin">Masuk di sini</a>
            </div>
        </div>
    </main>
</body>
</html>