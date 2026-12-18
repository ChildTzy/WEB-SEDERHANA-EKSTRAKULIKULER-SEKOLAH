<?php
session_start();
require_once 'config.php';

$nis = trim($_GET['nis'] ?? ($_SESSION['identifier'] ?? ''));
$namaUser = $_SESSION['nama_lengkap'] ?? 'Siswa MAN 21 JAKARTA';

$pendaftaranCols = [];
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM pendaftaran");
    foreach ($colStmt->fetchAll() as $col) {
        $pendaftaranCols[] = $col['Field'];
    }
} catch (PDOException $e) {
    $pendaftaranCols = [];
}

$hasEmailCol = in_array('email_siswa', $pendaftaranCols, true);
$hasNoRegCol = in_array('no_registrasi', $pendaftaranCols, true);

$riwayat = [];
if ($nis !== '') {
    $sql = "
        SELECT p.*, e.nama AS nama_ekskul, e.kategori, e.pembina, e.jadwal_hari, e.jadwal_jam, e.lokasi
        FROM pendaftaran p
        JOIN ekstrakurikuler e ON p.ekskul_id = e.id
        WHERE p.nis = :nis" . ($hasEmailCol ? " OR p.email_siswa = :email" : "") . "
        ORDER BY p.id DESC
    ";
    $stmt = $pdo->prepare($sql);
    $queryParams = [':nis' => $nis];
    if ($hasEmailCol) {
        $queryParams[':email'] = $nis;
    }
    $stmt->execute($queryParams);
    $riwayat = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa — Ekskul MAN 21 JAKARTA</title>
    <link rel="stylesheet" href="asset/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="index.php" class="brand">
                <div class="brand-icon">&#127891;</div>
                <div>
                    <div class="brand-title">SISTEM INFORMASI EKSTRAKURIKULER SEKOLAH</div>
                    <div class="brand-sub">Dashboard Siswa</div>
                </div>
            </a>
            <div class="nav-actions">
                <a href="index.php" class="btn btn-outline btn-sm">Beranda</a>
                <a href="daftar.php" class="btn btn-orange btn-sm">+ Daftar Ekskul</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="logout.php" class="btn btn-danger btn-sm">Keluar</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary btn-sm">Masuk</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="page-wrapper">
        <div class="container">
            <div class="section-header">
                <h1 class="section-title">Halo, <?= htmlspecialchars($namaUser) ?></h1>
                <p class="section-subtitle">
                    Pantau status pendaftaran dan jadwal ekstrakurikuler
                    <?= $nis !== '' ? 'untuk NIS <strong>' . htmlspecialchars($nis) . '</strong>.' : '.' ?>
                </p>
            </div>

            <div class="card-panel">
                <form method="GET" action="dashboard_siswa.php" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
                    <div class="form-group" style="min-width:240px;">
                        <label for="nis">Cari Berdasarkan NIS</label>
                        <input type="text" id="nis" name="nis" class="form-control" value="<?= htmlspecialchars($nis) ?>" placeholder="Masukkan NIS siswa">
                    </div>
                    <button type="submit" class="btn btn-primary">Cek Status</button>
                </form>
            </div>

            <div class="card-panel">
                <h2 style="font-size:18px; margin-bottom:16px;">Riwayat Pendaftaran Ekstrakurikuler (<?= count($riwayat) ?>)</h2>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <?php if ($hasNoRegCol): ?>
                                    <th>No. Registrasi</th>
                                <?php endif; ?>
                                <th>Ekstrakurikuler</th>
                                <th>Kategori</th>
                                <th>Jadwal &amp; Lokasi</th>
                                <th>Pembina</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($riwayat)): ?>
                                <tr>
                                    <td colspan="<?= $hasNoRegCol ? '7' : '6' ?>" style="text-align:center; color:#64748b;">
                                        <?= $nis === '' ? 'Masukkan NIS siswa untuk melihat riwayat pendaftaran.' : 'Belum ada data pendaftaran untuk NIS ini.' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($riwayat as $i => $r): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <?php if ($hasNoRegCol): ?>
                                            <td><strong><?= htmlspecialchars($r['no_registrasi'] ?? '-') ?></strong></td>
                                        <?php endif; ?>
                                        <td><strong><?= htmlspecialchars($r['nama_ekskul']) ?></strong></td>
                                        <td><?= htmlspecialchars($r['kategori']) ?></td>
                                        <td><?= htmlspecialchars($r['jadwal_hari']) ?>, <?= htmlspecialchars($r['jadwal_jam']) ?> (<?= htmlspecialchars($r['lokasi']) ?>)</td>
                                        <td><?= htmlspecialchars($r['pembina']) ?></td>
                                        <td><strong><?= htmlspecialchars($r['status']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>