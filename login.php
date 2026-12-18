<?php
session_start();
require_once 'config.php';

$errorMsg = '';
$activeRole = $_POST['role'] ?? ($_GET['role'] ?? ($_COOKIE['remember_role'] ?? 'siswa'));
if (!in_array($activeRole, ['siswa', 'admin'], true)) {
    $activeRole = 'siswa';
}

$defaultIdentifier = $activeRole === 'admin' ? '198504122010011004' : '20261042';
$identifierValue = trim($_POST['identifier'] ?? ($_COOKIE['remember_identifier'] ?? $defaultIdentifier));
$rememberChecked = isset($_POST['remember']) || isset($_COOKIE['remember_identifier']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? 'siswa';
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (!in_array($role, ['siswa', 'admin'], true)) {
        $role = 'siswa';
    }

    if ($identifier === '' || $password === '') {
        $errorMsg = 'Silakan isi identitas akun dan kata sandi terlebih dahulu.';
    } else {
        $stmt = $pdo->prepare("
            SELECT id, role, nama_lengkap, identifier, kelas, email, password_hash
            FROM users
            WHERE role = :role AND (identifier = :id_exact OR email = :email_exact)
            LIMIT 1
        ");
        $stmt->execute([
            ':role' => $role,
            ':id_exact' => $identifier,
            ':email_exact' => $identifier,
        ]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['identifier'] = $user['identifier'];
            $_SESSION['kelas'] = $user['kelas'] ?? '';

            if ($remember) {
                setcookie('remember_identifier', $identifier, time() + (86400 * 30), '/');
                setcookie('remember_role', $role, time() + (86400 * 30), '/');
            } else {
                setcookie('remember_identifier', '', time() - 3600, '/');
                setcookie('remember_role', '', time() - 3600, '/');
            }

            if ($user['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: dashboard_siswa.php');
            }
            exit;
        } else {
            $errorMsg = 'Akun tidak ditemukan atau kata sandi tidak sesuai untuk peran ' . ($role === 'admin' ? 'Pembina / Admin' : 'Siswa') . '.';
        }
    }
    
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk ke Akun — Ekskul MAN 21 JAKARTA</title>
    <link rel="stylesheet" href="asset/style.css">
</head>
<body>
    <header class="login-topbar">
        <div class="container login-topbar-inner">
            <a href="index.php" class="back-link">
                <span>&larr;</span>
                <span>Kembali ke Beranda</span>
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
                <h1>Masuk ke Akun</h1>
                <p>Akses Dashboard Siswa atau Portal Pembina MAN 21 JAKARTA.</p>
            </div>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm">
                <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($activeRole) ?>">

                <div class="role-switch" role="tablist" aria-label="Pilih Peran Akun">
                    <button
                        type="button"
                        class="role-btn <?= $activeRole === 'siswa' ? 'active' : '' ?>"
                        data-role="siswa"
                        onclick="switchRole('siswa')"
                    >
                        Siswa
                    </button>
                    <button
                        type="button"
                        class="role-btn <?= $activeRole === 'admin' ? 'active' : '' ?>"
                        data-role="admin"
                        onclick="switchRole('admin')"
                    >
                        Pembina / Admin
                    </button>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label for="identifier" id="identifierLabel">
                        <?= $activeRole === 'admin' ? 'NIP atau Email Pembina' : 'NIS atau Email Siswa' ?>
                    </label>
                    <div class="input-icon-wrap">
                        <span class="input-icon-left">&#128100;</span>
                        <input
                            type="text"
                            id="identifier"
                            name="identifier"
                            class="input-with-icon"
                            required
                            value="<?= htmlspecialchars($identifierValue) ?>"
                            placeholder="<?= $activeRole === 'admin' ? 'Masukkan NIP atau Email Pembina' : 'Masukkan NIS atau Email Siswa' ?>"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <div class="label-row">
                        <label for="password">Kata Sandi</label>
                        <a href="#" class="forgot-link" onclick="alert('Silakan hubungi bagian Kesiswaan / Admin MAN 21 JAKARTA untuk reset kata sandi.'); return false;">
                            Lupa kata sandi?
                        </a>
                    </div>
                    <div class="input-icon-wrap">
                        <span class="input-icon-left">&#128274;</span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="input-with-icon"
                            required
                            value="123456"
                            placeholder="Masukkan kata sandi"
                        >
                        <button type="button" class="eye-btn" id="togglePassword" aria-label="Tampilkan atau sembunyikan kata sandi" onclick="togglePasswordVisibility()">
                            &#128065;
                        </button>
                    </div>
                </div>

                <label class="remember-row">
                    <input type="checkbox" name="remember" <?= $rememberChecked ? 'checked' : '' ?>>
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button type="submit" class="btn btn-primary login-submit">
                    Masuk Sekarang &rarr;
                </button>
            </form>

            <div class="login-footer-note">
                Belum mendaftar ekstrakurikuler? <a href="daftar.php">Daftar Sekarang</a>
            </div>
            <div class="login-footer-note">
                Belum mendaftar ekstrakurikuler? <a href="daftar.php">Daftar Siswa</a><br>
            &bull; Pembina baru? <a href="daftar_admin.php">Daftar Admin</a>
</div>
        </div>
    </main>

    <script>
        function switchRole(role) {
            document.getElementById('roleInput').value = role;

            document.querySelectorAll('.role-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.role === role);
            });

            const label = document.getElementById('identifierLabel');
            const input = document.getElementById('identifier');

            if (role === 'admin') {
                label.textContent = 'NIP atau Email Pembina';
                input.placeholder = 'Masukkan NIP atau Email Pembina';
                if (input.value === '20261042' || input.value === '') {
                    input.value = '198504122010011004';
                }
            } else {
                label.textContent = 'NIS atau Email Siswa';
                input.placeholder = 'Masukkan NIS atau Email Siswa';
                if (input.value === '198504122010011004' || input.value === '') {
                    input.value = '20261042';
                }
            }
        }

        function togglePasswordVisibility() {
            const pwdInput = document.getElementById('password');
            pwdInput.type = pwdInput.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>