<?php
session_start();
require_once 'config.php';

$stmt = $pdo->query("SELECT * FROM ekstrakurikuler ORDER BY nama ASC");
$ekskulList = $stmt->fetchAll();

$ekskulMap = [];
foreach ($ekskulList as $ek) {
    $ekskulMap[(int) $ek['id']] = $ek;
}

$pendaftaranCols = [];
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM pendaftaran");
    foreach ($colStmt->fetchAll() as $col) {
        $pendaftaranCols[] = $col['Field'];
    }
} catch (PDOException $e) {
    $pendaftaranCols = [];
}

$hasExtendedCols = in_array('no_registrasi', $pendaftaranCols, true)
    && in_array('jenis_kelamin', $pendaftaranCols, true)
    && in_array('no_wa', $pendaftaranCols, true)
    && in_array('email_siswa', $pendaftaranCols, true)
    && in_array('ekskul_kedua_id', $pendaftaranCols, true)
    && in_array('file_izin', $pendaftaranCols, true);

$hasPasswordCol = in_array('password_hash', $pendaftaranCols, true);

if (!isset($_SESSION['form_pendaftaran'])) {
    $_SESSION['form_pendaftaran'] = [
        'nama_siswa' => ($_SESSION['role'] ?? '') === 'siswa' ? ($_SESSION['nama_lengkap'] ?? '') : '',
        'nis' => ($_SESSION['role'] ?? '') === 'siswa' ? ($_SESSION['identifier'] ?? '') : '',
        'kelas' => ($_SESSION['role'] ?? '') === 'siswa' && !empty($_SESSION['kelas']) ? $_SESSION['kelas'] : 'X IPA 1',
        'jenis_kelamin' => 'Perempuan',
        'no_wa' => '',
        'email_siswa' => '',
        'password_hash' => '',
        'ekskul_utama_id' => 0,
        'ekskul_kedua_id' => 0,
        'alasan' => '',
        'file_izin' => '',
        'setuju' => 0,
    ];
}

if (isset($_GET['ekskul_id']) && isset($ekskulMap[(int) $_GET['ekskul_id']])) {
    $_SESSION['form_pendaftaran']['ekskul_utama_id'] = (int) $_GET['ekskul_id'];
}

$form = &$_SESSION['form_pendaftaran'];
$step = isset($_GET['step']) ? (int) $_GET['step'] : 1;
if ($step < 1 || $step > 4) {
    $step = 1;
}

$errorMsg = '';
$completedRegNumber = '';
$completedNama = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'next';
    $currentStep = (int) ($_POST['current_step'] ?? 1);

    if ($action === 'prev') {
        $target = max(1, $currentStep - 1);
        header("Location: daftar.php?step=$target");
        exit;
    }

    if ($currentStep === 1) {
        $form['nama_siswa'] = trim($_POST['nama_siswa'] ?? '');
        $form['nis'] = trim($_POST['nis'] ?? '');
        $form['kelas'] = trim($_POST['kelas'] ?? '');
        $form['jenis_kelamin'] = in_array($_POST['jenis_kelamin'] ?? '', ['Laki-laki', 'Perempuan'], true)
            ? $_POST['jenis_kelamin'] : 'Perempuan';
        $form['no_wa'] = trim($_POST['no_wa'] ?? '');
        $form['email_siswa'] = trim($_POST['email_siswa'] ?? '');

        $password = $_POST['password'] ?? '';
        $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

        if ($form['nama_siswa'] === '' || $form['nis'] === '' || $form['kelas'] === '' || $form['no_wa'] === '' || $form['email_siswa'] === '') {
            $step = 1;
            $errorMsg = 'Mohon lengkapi seluruh kolom bertanda bintang (*) pada Langkah 1.';
        } elseif (!filter_var($form['email_siswa'], FILTER_VALIDATE_EMAIL)) {
            $step = 1;
            $errorMsg = 'Format email siswa belum valid.';
        } elseif ($password !== '' || $konfirmasiPassword !== '' || empty($form['password_hash'])) {
            if (mb_strlen($password) < 6) {
                $step = 1;
                $errorMsg = 'Kata sandi minimal 6 karakter.';
            } elseif ($password !== $konfirmasiPassword) {
                $step = 1;
                $errorMsg = 'Konfirmasi kata sandi tidak cocok.';
            } else {
                $form['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                header("Location: daftar.php?step=2");
                exit;
            }
        } else {
            header("Location: daftar.php?step=2");
            exit;
        }
    } elseif ($currentStep === 2) {
        $utamaId = (int) ($_POST['ekskul_utama_id'] ?? 0);
        $keduaId = !empty($_POST['ekskul_kedua_id']) ? (int) $_POST['ekskul_kedua_id'] : 0;

        if ($utamaId <= 0 || !isset($ekskulMap[$utamaId])) {
            $step = 2;
            $errorMsg = 'Silakan pilih minimal 1 ekstrakurikuler utama.';
        } elseif ($keduaId > 0 && $keduaId === $utamaId) {
            $step = 2;
            $errorMsg = 'Pilihan kedua tidak boleh sama dengan pilihan utama.';
        } elseif ($keduaId > 0 && isset($ekskulMap[$keduaId])) {
            $utamaHari = trim((string) ($ekskulMap[$utamaId]['jadwal_hari'] ?? ''));
            $keduaHari = trim((string) ($ekskulMap[$keduaId]['jadwal_hari'] ?? ''));
            $sisaKedua = (int) $ekskulMap[$keduaId]['kuota_total'] - (int) $ekskulMap[$keduaId]['kuota_terisi'];

            if ($sisaKedua <= 0) {
                $step = 2;
                $errorMsg = 'Kuota untuk pilihan kedua (' . $ekskulMap[$keduaId]['nama'] . ') sudah penuh.';
            } elseif ($utamaHari !== '' && strcasecmp($utamaHari, $keduaHari) === 0) {
                $step = 2;
                $errorMsg = 'Jadwal pilihan kedua bentrok pada hari ' . $utamaHari . ' dengan pilihan utama.';
            }
        }

        if ($errorMsg === '') {
            $form['ekskul_utama_id'] = $utamaId;
            $form['ekskul_kedua_id'] = $keduaId;
            header("Location: daftar.php?step=3");
            exit;
        }
    } elseif ($currentStep === 3) {
        $alasan = trim($_POST['alasan'] ?? '');
        $setuju = isset($_POST['setuju']) ? 1 : 0;

        if (isset($_FILES['file_izin']) && $_FILES['file_izin']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['file_izin']['error'] !== UPLOAD_ERR_OK) {
                $step = 3;
                $errorMsg = 'Terjadi kendala saat mengunggah berkas surat izin.';
            } else {
                $tmpName = $_FILES['file_izin']['tmp_name'];
                $origName = basename($_FILES['file_izin']['name']);
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                $allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];

                if (!in_array($ext, $allowedExt, true)) {
                    $step = 3;
                    $errorMsg = 'Format berkas harus PDF, JPG, JPEG, atau PNG.';
                } elseif ($_FILES['file_izin']['size'] > 2 * 1024 * 1024) {
                    $step = 3;
                    $errorMsg = 'Ukuran berkas maksimal 2 MB.';
                } else {
                    $uploadDir = __DIR__ . '/uploads/surat_izin';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
                        $step = 3;
                        $errorMsg = 'Folder penyimpanan surat izin tidak dapat dibuat.';
                    } else {
                        $safeName = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $origName);
                        if (move_uploaded_file($tmpName, $uploadDir . '/' . $safeName)) {
                            $form['file_izin'] = $safeName;
                        } else {
                            $step = 3;
                            $errorMsg = 'Gagal menyimpan berkas surat izin ke server.';
                        }
                    }
                }
            }
        }

        if ($errorMsg === '') {
            if (mb_strlen($alasan) < 20) {
                $step = 3;
                $errorMsg = 'Alasan bergabung minimal 20 karakter.';
            } elseif (!$setuju) {
                $step = 3;
                $errorMsg = 'Centang pernyataan kebenaran data dan kesediaan mengikuti tata tertib terlebih dahulu.';
            } else {
                $form['alasan'] = $alasan;
                $form['setuju'] = $setuju;
                header("Location: daftar.php?step=4");
                exit;
            }
        }
    } elseif ($currentStep === 4 && $action === 'submit_final') {
        $utamaId = (int) ($form['ekskul_utama_id'] ?? 0);
        $keduaId = !empty($form['ekskul_kedua_id']) ? (int) $form['ekskul_kedua_id'] : null;

        try {
            $pdo->beginTransaction();

            $dupStmt = $pdo->prepare("
                SELECT id FROM pendaftaran
                WHERE nis = :nis AND ekskul_id = :ekskul_id AND status != 'Ditolak'
                LIMIT 1
            ");
            $dupStmt->execute([
                ':nis' => $form['nis'],
                ':ekskul_id' => $utamaId,
            ]);
            if ($dupStmt->fetch()) {
                throw new Exception('NIS ' . $form['nis'] . ' sudah pernah mendaftar pada ekstrakurikuler utama ini.');
            }

            $cek = $pdo->prepare("SELECT id, nama, kuota_terisi, kuota_total FROM ekstrakurikuler WHERE id = :id FOR UPDATE");
            $cek->execute([':id' => $utamaId]);
            $ekskulUtama = $cek->fetch();

            if (!$ekskulUtama) {
                throw new Exception('Ekstrakurikuler utama tidak ditemukan.');
            }
            if ((int) $ekskulUtama['kuota_terisi'] >= (int) $ekskulUtama['kuota_total']) {
                throw new Exception('Kuota untuk ' . $ekskulUtama['nama'] . ' sudah penuh.');
            }

            $noReg = 'EKS-2026-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

            if ($hasExtendedCols && $hasPasswordCol) {
                $ins = $pdo->prepare("
                    INSERT INTO pendaftaran (
                        no_registrasi, ekskul_id, ekskul_kedua_id, nama_siswa, nis, kelas,
                        jenis_kelamin, no_wa, email_siswa, password_hash, alasan, file_izin, status
                    ) VALUES (
                        :no_reg, :ekskul_id, :ekskul_kedua_id, :nama_siswa, :nis, :kelas,
                        :jenis_kelamin, :no_wa, :email_siswa, :password_hash, :alasan, :file_izin, 'Menunggu'
                    )
                ");
                $ins->execute([
                    ':no_reg' => $noReg,
                    ':ekskul_id' => $utamaId,
                    ':ekskul_kedua_id' => $keduaId,
                    ':nama_siswa' => $form['nama_siswa'],
                    ':nis' => $form['nis'],
                    ':kelas' => $form['kelas'],
                    ':jenis_kelamin' => $form['jenis_kelamin'],
                    ':no_wa' => $form['no_wa'],
                    ':email_siswa' => $form['email_siswa'],
                    ':password_hash' => $form['password_hash'] ?: null,
                    ':alasan' => $form['alasan'],
                    ':file_izin' => $form['file_izin'] ?: null,
                ]);
            } elseif ($hasExtendedCols) {
                $ins = $pdo->prepare("
                    INSERT INTO pendaftaran (
                        no_registrasi, ekskul_id, ekskul_kedua_id, nama_siswa, nis, kelas,
                        jenis_kelamin, no_wa, email_siswa, alasan, file_izin, status
                    ) VALUES (
                        :no_reg, :ekskul_id, :ekskul_kedua_id, :nama_siswa, :nis, :kelas,
                        :jenis_kelamin, :no_wa, :email_siswa, :alasan, :file_izin, 'Menunggu'
                    )
                ");
                $ins->execute([
                    ':no_reg' => $noReg,
                    ':ekskul_id' => $utamaId,
                    ':ekskul_kedua_id' => $keduaId,
                    ':nama_siswa' => $form['nama_siswa'],
                    ':nis' => $form['nis'],
                    ':kelas' => $form['kelas'],
                    ':jenis_kelamin' => $form['jenis_kelamin'],
                    ':no_wa' => $form['no_wa'],
                    ':email_siswa' => $form['email_siswa'],
                    ':alasan' => $form['alasan'],
                    ':file_izin' => $form['file_izin'] ?: null,
                ]);
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO pendaftaran (ekskul_id, nama_siswa, nis, kelas, alasan, status)
                    VALUES (:ekskul_id, :nama_siswa, :nis, :kelas, :alasan, 'Menunggu')
                ");
                $ins->execute([
                    ':ekskul_id' => $utamaId,
                    ':nama_siswa' => $form['nama_siswa'],
                    ':nis' => $form['nis'],
                    ':kelas' => $form['kelas'],
                    ':alasan' => $form['alasan'],
                ]);
            }

            $updKuota = $pdo->prepare("UPDATE ekstrakurikuler SET kuota_terisi = kuota_terisi + 1 WHERE id = :id");
            $updKuota->execute([':id' => $utamaId]);

            if (!empty($form['password_hash'])) {
                $stmtUser = $pdo->prepare("
                    INSERT INTO users (role, nama_lengkap, identifier, kelas, email, password_hash)
                    VALUES ('siswa', :nama, :nis, :kelas, :email, :password_hash)
                    ON DUPLICATE KEY UPDATE
                        nama_lengkap = VALUES(nama_lengkap),
                        kelas = VALUES(kelas),
                        email = VALUES(email),
                        password_hash = VALUES(password_hash)
                ");
                $stmtUser->execute([
                    ':nama' => $form['nama_siswa'],
                    ':nis' => $form['nis'],
                    ':kelas' => $form['kelas'],
                    ':email' => $form['email_siswa'],
                    ':password_hash' => $form['password_hash'],
                ]);
            }

            $pdo->commit();

            $completedRegNumber = $noReg;
            $completedNama = $form['nama_siswa'];
            $step = 5;
            unset($_SESSION['form_pendaftaran']);
        } catch (Exception $e) {
            $pdo->rollBack();
            $step = 4;
            $errorMsg = $e->getMessage();
        }
    }
}

$utamaObj = $ekskulMap[(int) ($form['ekskul_utama_id'] ?? 0)] ?? null;
$keduaObj = !empty($form['ekskul_kedua_id']) ? ($ekskulMap[(int) $form['ekskul_kedua_id']] ?? null) : null;

$stepsMeta = [
    1 => 'Data Siswa',
    2 => 'Pilih Ekskul',
    3 => 'Alasan & Izin',
    4 => 'Ringkasan',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran Ekskul — MAN 21 JAKARTA</title>
    <link rel="stylesheet" href="asset/style.css">
</head>
<body>
    <header class="wizard-topbar">
        <div class="container wizard-topbar-inner">
            <a href="index.php" class="back-link">
                <span>&larr;</span>
                <span>Kembali ke Beranda</span>
            </a>

            <a href="index.php" class="login-brand">
                <span class="login-brand-badge">&#127891;</span>
                <span>Formulir Pendaftaran Ekskul — MAN 21 JAKARTA</span>
            </a>

            <span class="wizard-year">Tahun Ajaran 2026/2027</span>
        </div>
    </header>

    <main class="wizard-shell">
        <?php if ($step >= 1 && $step <= 4): ?>
            <div class="stepper-card">
                <?php foreach ($stepsMeta as $num => $title): ?>
                    <?php
                        $circleClass = '';
                        $labelClass = '';
                        $symbol = (string) $num;

                        if ($num < $step) {
                            $circleClass = 'done';
                            $labelClass = 'done';
                            $symbol = '&#10003;';
                        } elseif ($num === $step) {
                            $circleClass = 'active';
                            $labelClass = 'active';
                        }
                    ?>
                    <div class="step-item">
                        <div class="step-circle <?= $circleClass ?>"><?= $symbol ?></div>
                        <div class="step-label <?= $labelClass ?>"><?= htmlspecialchars($title) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div>
            <?php endif; ?>

            <div class="wizard-card">
                <form method="POST" action="daftar.php?step=<?= $step ?>" enctype="multipart/form-data">
                    <input type="hidden" name="current_step" value="<?= $step ?>">

                    <?php if ($step === 1): ?>
                        <h1>Langkah 1: Data Diri Siswa</h1>
                        <p class="wizard-desc">Pastikan NIS dan nomor Whatsapp aktif agar mudah dihubungi pembina.</p>

                        <div class="form-grid">
                            <div class="form-group full">
                                <label for="nama_siswa">Nama Lengkap Siswa *</label>
                                <input type="text" id="nama_siswa" name="nama_siswa" class="form-control" required
                                       value="<?= htmlspecialchars($form['nama_siswa']) ?>">
                            </div>

                            <div class="form-group">
                                <label for="nis">Nomor Induk Siswa (NIS) *</label>
                                <input type="text" id="nis" name="nis" class="form-control" required
                                       value="<?= htmlspecialchars($form['nis']) ?>">
                                <span class="field-hint">8 digit angka pada kartu pelajar.</span>
                            </div>

                            <div class="form-group">
                                <label for="kelas">Kelas *</label>
                                <select id="kelas" name="kelas" class="form-control" required>
                                    <?php
                                    $kelasOptions = ['X IPA 1', 'X IPA 2', 'X IPS 1', 'X IPS 2', 'XI IPA 1', 'XI IPA 2', 'XI IPS 1', 'XII IPA 1', 'XII IPS 1'];
                                    foreach ($kelasOptions as $k):
                                    ?>
                                        <option value="<?= htmlspecialchars($k) ?>" <?= $form['kelas'] === $k ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($k) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Jenis Kelamin *</label>
                                <div class="radio-group">
                                    <label class="radio-option">
                                        <input type="radio" name="jenis_kelamin" value="Laki-laki" <?= $form['jenis_kelamin'] === 'Laki-laki' ? 'checked' : '' ?>>
                                        <span>Laki-laki</span>
                                    </label>
                                    <label class="radio-option">
                                        <input type="radio" name="jenis_kelamin" value="Perempuan" <?= $form['jenis_kelamin'] === 'Perempuan' ? 'checked' : '' ?>>
                                        <span>Perempuan</span>
                                    </label>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="no_wa">Nomor HP / WhatsApp *</label>
                                <input type="text" id="no_wa" name="no_wa" class="form-control" required
                                       value="<?= htmlspecialchars($form['no_wa']) ?>">
                            </div>

                            <div class="form-group full">
                                <label for="email_siswa">Email Siswa *</label>
                                <input type="email" id="email_siswa" name="email_siswa" class="form-control" required
                                       value="<?= htmlspecialchars($form['email_siswa']) ?>">
                            </div>

                            <div class="form-group">
                                <label for="password">Buat Kata Sandi Akun Siswa *</label>
                                <div class="input-icon-wrap">
                                    <span class="input-icon-left">&#128274;</span>
                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        class="input-with-icon"
                                        minlength="6"
                                        <?= empty($form['password_hash']) ? 'required' : '' ?>
                                        placeholder="Minimal 6 karakter"
                                    >
                                    <button
                                        type="button"
                                        class="eye-btn"
                                        aria-label="Tampilkan atau sembunyikan kata sandi"
                                        onclick="toggleDaftarPassword('password')"
                                    >&#128065;</button>
                                </div>
                                <span class="field-hint">
                                    <?= !empty($form['password_hash']) ? 'Kata sandi sudah tersimpan di sesi ini (isi ulang jika ingin mengganti).' : 'Digunakan untuk masuk ke Dashboard Siswa.' ?>
                                </span>
                            </div>

                            <div class="form-group">
                                <label for="konfirmasi_password">Konfirmasi Kata Sandi *</label>
                                <div class="input-icon-wrap">
                                    <span class="input-icon-left">&#128274;</span>
                                    <input
                                        type="password"
                                        id="konfirmasi_password"
                                        name="konfirmasi_password"
                                        class="input-with-icon"
                                        minlength="6"
                                        <?= empty($form['password_hash']) ? 'required' : '' ?>
                                        placeholder="Ulangi kata sandi"
                                    >
                                    <button
                                        type="button"
                                        class="eye-btn"
                                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                        onclick="toggleDaftarPassword('konfirmasi_password')"
                                    >&#128065;</button>
                                </div>
                            </div>
                        </div>

                        <div class="wizard-actions" style="justify-content: flex-end;">
                            <button type="submit" name="action" value="next" class="btn btn-primary">
                                Lanjut ke Pilih Ekskul &rarr;
                            </button>
                        </div>

                    <?php elseif ($step === 2): ?>
                        <h1>Langkah 2: Pilih Ekstrakurikuler</h1>
                        <p class="wizard-desc">Pilih minimal 1 ekstrakurikuler utama dan maksimal 1 pilihan kedua dengan jadwal yang tidak bentrok.</p>

                        <div class="form-group" style="margin-bottom: 18px;">
                            <label for="ekskul_utama_id">Pilihan Utama *</label>
                            <select id="ekskul_utama_id" name="ekskul_utama_id" class="form-control" required onchange="checkScheduleConflict()">
                                <option value="">-- Pilih Ekstrakurikuler Utama --</option>
                                <?php foreach ($ekskulList as $ek): ?>
                                    <?php $sisa = max(0, (int) $ek['kuota_total'] - (int) $ek['kuota_terisi']); ?>
                                    <option
                                        value="<?= (int) $ek['id'] ?>"
                                        data-nama="<?= htmlspecialchars($ek['nama']) ?>"
                                        data-hari="<?= htmlspecialchars($ek['jadwal_hari']) ?>"
                                        data-jam="<?= htmlspecialchars($ek['jadwal_jam']) ?>"
                                        <?= (int) $form['ekskul_utama_id'] === (int) $ek['id'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($ek['nama']) ?> &mdash; <?= htmlspecialchars($ek['jadwal_hari']) ?> <?= htmlspecialchars($ek['jadwal_jam']) ?> (Sisa <?= $sisa ?> dari <?= (int) $ek['kuota_total'] ?> kursi)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="field-hint">Prioritas utama penempatan anggota baru.</span>
                        </div>

                        <div class="form-group">
                            <label for="ekskul_kedua_id">Pilihan Kedua (Opsional)</label>
                            <select id="ekskul_kedua_id" name="ekskul_kedua_id" class="form-control" onchange="checkScheduleConflict()">
                                <option value="">-- Tidak Memilih Pilihan Kedua --</option>
                                <?php foreach ($ekskulList as $ek): ?>
                                    <?php $sisa = max(0, (int) $ek['kuota_total'] - (int) $ek['kuota_terisi']); ?>
                                    <option
                                        value="<?= (int) $ek['id'] ?>"
                                        data-nama="<?= htmlspecialchars($ek['nama']) ?>"
                                        data-hari="<?= htmlspecialchars($ek['jadwal_hari']) ?>"
                                        data-jam="<?= htmlspecialchars($ek['jadwal_jam']) ?>"
                                        <?= (int) $form['ekskul_kedua_id'] === (int) $ek['id'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($ek['nama']) ?> &mdash; <?= htmlspecialchars($ek['jadwal_hari']) ?> <?= htmlspecialchars($ek['jadwal_jam']) ?> (Sisa <?= $sisa ?> dari <?= (int) $ek['kuota_total'] ?> kursi)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="field-hint">Pastikan jadwal pilihan kedua tidak bentrok dengan pilihan utama.</span>
                        </div>

                        <div id="conflictBox" class="conflict-banner">
                            <span>&#9432;</span>
                            <span id="conflictText">Pilih ekstrakurikuler untuk memeriksa kesesuaian jadwal.</span>
                        </div>

                        <div class="wizard-actions">
                            <button type="submit" name="action" value="prev" class="btn btn-outline" formnovalidate>
                                &larr; Sebelumnya
                            </button>
                            <button type="submit" name="action" value="next" class="btn btn-primary">
                                Lanjut ke Alasan &amp; Izin &rarr;
                            </button>
                        </div>

                    <?php elseif ($step === 3): ?>
                        <h1>Langkah 3: Motivasi &amp; Izin Orang Tua</h1>
                        <p class="wizard-desc">Ceritakan minatmu dan unggah surat izin orang tua bila sudah tersedia.</p>

                        <div class="form-group" style="margin-bottom: 18px;">
                            <label for="alasan">Alasan Bergabung *</label>
                            <textarea id="alasan" name="alasan" rows="4" class="form-control" required><?= htmlspecialchars($form['alasan']) ?></textarea>
                            <span class="field-hint">Minimal 20 karakter untuk membantu pembina mengenal minatmu.</span>
                        </div>

                        <div class="form-group">
                            <label>Unggah Surat Izin Orang Tua (Opsional)</label>
                            <label for="file_izin" class="dropzone-box">
                                <div class="dropzone-icon">&#128196;</div>
                                <div style="font-weight:700; font-size:14px; color:var(--text-dark);">
                                    Klik untuk pilih berkas PDF atau JPG
                                </div>
                                <div class="field-hint">
                                    Maksimal ukuran 2 MB (dapat menyusul setelah diterima)
                                    <?php if (!empty($form['file_izin'])): ?>
                                        <br><strong style="color:#15803d;">Berkas tersimpan: <?= htmlspecialchars($form['file_izin']) ?></strong>
                                    <?php endif; ?>
                                </div>
                            </label>
                            <input type="file" id="file_izin" name="file_izin" accept=".pdf,.jpg,.jpeg,.png" style="display:none;">
                        </div>

                        <label class="agreement-box">
                            <input type="checkbox" name="setuju" value="1" <?= !empty($form['setuju']) ? 'checked' : '' ?> required>
                            <span>Saya menyatakan data yang diisi benar dan bersedia mengikuti jadwal latihan serta tata tertib ekstrakurikuler MAN 21 JAKARTA.</span>
                        </label>

                        <div class="wizard-actions">
                            <button type="submit" name="action" value="prev" class="btn btn-outline" formnovalidate>
                                &larr; Sebelumnya
                            </button>
                            <button type="submit" name="action" value="next" class="btn btn-primary">
                                Lihat Ringkasan &rarr;
                            </button>
                        </div>

                    <?php elseif ($step === 4): ?>
                        <h1>Langkah 4: Ringkasan Pendaftaran</h1>
                        <p class="wizard-desc">Periksa kembali seluruh data sebelum mengirim formulir pendaftaran ke pembina.</p>

                        <div class="summary-box">
                            <div class="summary-grid">
                                <div>
                                    <div class="summary-item-label">Nama Lengkap Siswa</div>
                                    <div class="summary-item-value"><?= htmlspecialchars($form['nama_siswa']) ?></div>
                                </div>
                                <div>
                                    <div class="summary-item-label">NIS &amp; Kelas</div>
                                    <div class="summary-item-value"><?= htmlspecialchars($form['nis']) ?> &bull; <?= htmlspecialchars($form['kelas']) ?></div>
                                </div>
                                <div>
                                    <div class="summary-item-label">No. Whatsapp</div>
                                    <div class="summary-item-value"><?= htmlspecialchars($form['no_wa']) ?></div>
                                </div>
                                <div>
                                    <div class="summary-item-label">Email Siswa</div>
                                    <div class="summary-item-value"><?= htmlspecialchars($form['email_siswa']) ?></div>
                                </div>
                                <div>
                                    <div class="summary-item-label">Pilihan Utama</div>
                                    <div class="summary-item-value link-blue">
                                        <?php if ($utamaObj): ?>
                                            <?= htmlspecialchars($utamaObj['nama']) ?> &mdash; <?= htmlspecialchars($utamaObj['jadwal_hari']) ?> <?= htmlspecialchars($utamaObj['jadwal_jam']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div>
                                    <div class="summary-item-label">Pilihan Kedua</div>
                                    <div class="summary-item-value">
                                        <?php if ($keduaObj): ?>
                                            <?= htmlspecialchars($keduaObj['nama']) ?> &mdash; <?= htmlspecialchars($keduaObj['jadwal_hari']) ?> <?= htmlspecialchars($keduaObj['jadwal_jam']) ?>
                                        <?php else: ?>
                                            Tidak dipilih
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <hr class="summary-divider">

                            <div>
                                <div class="summary-item-label">Alasan Bergabung</div>
                                <div style="font-size:14px; color:var(--text-dark); margin-top:4px;">
                                    <?= nl2br(htmlspecialchars($form['alasan'])) ?>
                                </div>
                            </div>

                            <hr class="summary-divider">

                            <div class="summary-file-row">
                                <span class="summary-item-label" style="margin:0;">Surat Izin Orang Tua</span>
                                <?php if (!empty($form['file_izin'])): ?>
                                    <span class="file-pill">&#10003; <?= htmlspecialchars($form['file_izin']) ?></span>
                                <?php else: ?>
                                    <span style="font-size:13px; color:var(--text-muted);">Belum diunggah (opsional)</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="wizard-actions">
                            <a href="daftar.php?step=1" class="btn btn-outline">&larr; Ubah Data</a>
                            <button type="submit" name="action" value="submit_final" class="btn btn-orange">
                                &#10148; Kirim Pendaftaran
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

        <?php elseif ($step === 5): ?>
            <div class="success-card">
                <div class="success-badge-icon">&#10003;</div>
                <h1>Pendaftaran Berhasil Dikirim!</h1>
                <p>
                    Data pendaftaranmu di <strong>MAN 21 JAKARTA</strong> sudah masuk ke sistem pembina.
                    Pantau status verifikasi secara berkala di Dashboard Siswa.
                </p>

                <div class="reg-box">
                    <div class="reg-label">Nomor Registrasi</div>
                    <div class="reg-code"><?= htmlspecialchars($completedRegNumber) ?></div>
                </div>

                <div class="success-actions">
                    <a href="index.php" class="btn btn-primary">Kembali ke Beranda &rarr;</a>
                    <a href="login.php" class="btn btn-outline">Masuk ke Halaman Login</a>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function toggleDaftarPassword(inputId) {
            const el = document.getElementById(inputId);
            if (!el) return;
            el.type = el.type === 'password' ? 'text' : 'password';
        }

        function checkScheduleConflict() {
            const utamaSelect = document.getElementById('ekskul_utama_id');
            const keduaSelect = document.getElementById('ekskul_kedua_id');
            const box = document.getElementById('conflictBox');
            const text = document.getElementById('conflictText');

            if (!utamaSelect || !keduaSelect || !box || !text) return;

            const uOpt = utamaSelect.options[utamaSelect.selectedIndex];
            const kOpt = keduaSelect.options[keduaSelect.selectedIndex];

            if (!uOpt || !uOpt.value) {
                box.classList.remove('warning');
                text.textContent = 'Pilih ekstrakurikuler utama untuk melanjutkan.';
                return;
            }

            if (!kOpt || !kOpt.value) {
                box.classList.remove('warning');
                text.innerHTML = `Jadwal <strong>${uOpt.dataset.nama}</strong> (${uOpt.dataset.hari}, ${uOpt.dataset.jam}) siap dipilih.`;
                return;
            }

            if (uOpt.dataset.hari === kOpt.dataset.hari) {
                box.classList.add('warning');
                text.innerHTML = `Perhatian: <strong>${uOpt.dataset.nama}</strong> dan <strong>${kOpt.dataset.nama}</strong> sama-sama pada hari <strong>${uOpt.dataset.hari}</strong>. Pastikan jam latihannya tidak bentrok.`;
            } else {
                box.classList.remove('warning');
                text.innerHTML = `Jadwal <strong>${uOpt.dataset.nama}</strong> (${uOpt.dataset.hari}, ${uOpt.dataset.jam}) dan <strong>${kOpt.dataset.nama}</strong> (${kOpt.dataset.hari}, ${kOpt.dataset.jam}) tidak bentrok, sehingga kamu dapat mengikuti keduanya secara bersamaan.`;
            }
        }

        checkScheduleConflict();
    </script>
</body>
</html>