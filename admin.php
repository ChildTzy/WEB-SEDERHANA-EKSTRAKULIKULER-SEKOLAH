<?php
session_start();
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php?role=admin');
    exit;
}

$flashSuccess = '';
$flashError = '';

$pendaftaranCols = [];
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM pendaftaran");
    foreach ($colStmt->fetchAll() as $col) {
        $pendaftaranCols[] = $col['Field'];
    }
} catch (PDOException $e) {
    $pendaftaranCols = [];
}

$hasNoReg = in_array('no_registrasi', $pendaftaranCols, true);
$hasNoWa = in_array('no_wa', $pendaftaranCols, true);
$hasEmail = in_array('email_siswa', $pendaftaranCols, true);
$hasFileIzin = in_array('file_izin', $pendaftaranCols, true);
$hasKeduaId = in_array('ekskul_kedua_id', $pendaftaranCols, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $pendaftaranId = (int) ($_POST['pendaftaran_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';
        $allowedStatus = ['Menunggu', 'Diterima', 'Ditolak'];

        if ($pendaftaranId <= 0 || !in_array($newStatus, $allowedStatus, true)) {
            $flashError = 'Data status pendaftaran tidak valid.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmtRow = $pdo->prepare("SELECT id, ekskul_id, status FROM pendaftaran WHERE id = :id FOR UPDATE");
                $stmtRow->execute([':id' => $pendaftaranId]);
                $row = $stmtRow->fetch();

                if (!$row) {
                    throw new Exception('Data pendaftaran tidak ditemukan.');
                }

                $oldStatus = $row['status'];
                $ekskulId = (int) $row['ekskul_id'];

                if ($oldStatus !== $newStatus) {
                    $stmtEkskul = $pdo->prepare("SELECT id, nama, kuota_terisi, kuota_total FROM ekstrakurikuler WHERE id = :id FOR UPDATE");
                    $stmtEkskul->execute([':id' => $ekskulId]);
                    $ekskulRow = $stmtEkskul->fetch();

                    if ($ekskulRow) {
                        $terisi = (int) $ekskulRow['kuota_terisi'];
                        $total = (int) $ekskulRow['kuota_total'];

                        if ($oldStatus !== 'Diterima' && $newStatus === 'Diterima') {
                            if ($terisi >= $total) {
                                throw new Exception('Kuota ' . $ekskulRow['nama'] . ' sudah penuh.');
                            }
                            $updK = $pdo->prepare("UPDATE ekstrakurikuler SET kuota_terisi = kuota_terisi + 1 WHERE id = :id");
                            $updK->execute([':id' => $ekskulId]);
                        } elseif ($oldStatus === 'Diterima' && $newStatus !== 'Diterima') {
                            $updK = $pdo->prepare("
                                UPDATE ekstrakurikuler
                                SET kuota_terisi = CASE WHEN kuota_terisi > 0 THEN kuota_terisi - 1 ELSE 0 END
                                WHERE id = :id
                            ");
                            $updK->execute([':id' => $ekskulId]);
                        }
                    }

                    $updP = $pdo->prepare("UPDATE pendaftaran SET status = :status WHERE id = :id");
                    $updP->execute([
                        ':status' => $newStatus,
                        ':id' => $pendaftaranId,
                    ]);
                }

                $pdo->commit();
                $flashSuccess = "Status pendaftaran #{$pendaftaranId} berhasil diperbarui menjadi {$newStatus}.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $flashError = $e->getMessage();
            }
        }
    } elseif ($action === 'add_ekskul') {
        $namaEkskul = trim($_POST['nama'] ?? '');
        $kategoriEkskul = trim($_POST['kategori'] ?? '');
        $pembinaEkskul = trim($_POST['pembina'] ?? '');
        $jadwalHari = trim($_POST['jadwal_hari'] ?? '');
        $jadwalJam = trim($_POST['jadwal_jam'] ?? '');
        $lokasiEkskul = trim($_POST['lokasi'] ?? '');
        $kuotaTotal = (int) ($_POST['kuota_total'] ?? 0);
        $deskripsiEkskul = trim($_POST['deskripsi'] ?? '');

        $allowedKategori = ['Olahraga', 'Seni & Musik', 'Akademik & Sains', 'Keagamaan', 'Kepemimpinan'];
        if (!in_array($kategoriEkskul, $allowedKategori, true)) {
            $kategoriEkskul = 'Akademik & Sains';
        }

        if ($namaEkskul === '' || $pembinaEkskul === '' || $jadwalHari === '' || $jadwalJam === '' || $lokasiEkskul === '' || $kuotaTotal < 1) {
            $flashError = 'Lengkapi nama ekskul, kategori, pembina, jadwal hari/jam, lokasi, dan kuota total (minimal 1).';
        } else {
            try {
                $ekskulCols = [];
                $colEkStmt = $pdo->query("SHOW COLUMNS FROM ekstrakurikuler");
                foreach ($colEkStmt->fetchAll() as $c) {
                    $ekskulCols[] = $c['Field'];
                }

                $hasDeskripsi = in_array('deskripsi', $ekskulCols, true);
                $hasKuotaTerisi = in_array('kuota_terisi', $ekskulCols, true);

                $cols = ['nama', 'kategori', 'pembina', 'jadwal_hari', 'jadwal_jam', 'lokasi'];
                $placeholders = [':nama', ':kategori', ':pembina', ':jadwal_hari', ':jadwal_jam', ':lokasi'];
                $execParams = [
                    ':nama' => $namaEkskul,
                    ':kategori' => $kategoriEkskul,
                    ':pembina' => $pembinaEkskul,
                    ':jadwal_hari' => $jadwalHari,
                    ':jadwal_jam' => $jadwalJam,
                    ':lokasi' => $lokasiEkskul,
                ];

                if ($hasDeskripsi) {
                    $cols[] = 'deskripsi';
                    $placeholders[] = ':deskripsi';
                    $execParams[':deskripsi'] = $deskripsiEkskul !== '' ? $deskripsiEkskul : ('Kegiatan ekstrakurikuler ' . $namaEkskul . ' MAN 21 JAKARTA.');
                }

                if ($hasKuotaTerisi) {
                    $cols[] = 'kuota_terisi';
                    $placeholders[] = '0';
                }

                $cols[] = 'kuota_total';
                $placeholders[] = ':kuota_total';
                $execParams[':kuota_total'] = $kuotaTotal;

                $sqlAdd = "INSERT INTO ekstrakurikuler (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $insEk = $pdo->prepare($sqlAdd);
                $insEk->execute($execParams);

                $flashSuccess = 'Ekstrakurikuler "' . $namaEkskul . '" berhasil ditambahkan.';
            } catch (PDOException $e) {
                $flashError = 'Gagal menambah ekstrakurikuler: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'update_ekskul') {
        $ekskulId = (int) ($_POST['ekskul_id'] ?? 0);
        $jadwalHari = trim($_POST['jadwal_hari'] ?? '');
        $jadwalJam = trim($_POST['jadwal_jam'] ?? '');
        $kuotaTotal = (int) ($_POST['kuota_total'] ?? 0);

        if ($ekskulId <= 0 || $jadwalHari === '' || $jadwalJam === '' || $kuotaTotal < 1) {
            $flashError = 'Pastikan jadwal hari, jam, dan kuota total terisi dengan benar.';
        } else {
            $updE = $pdo->prepare("
                UPDATE ekstrakurikuler
                SET jadwal_hari = :hari, jadwal_jam = :jam, kuota_total = :kuota_total
                WHERE id = :id
            ");
            $updE->execute([
                ':hari' => $jadwalHari,
                ':jam' => $jadwalJam,
                ':kuota_total' => $kuotaTotal,
                ':id' => $ekskulId,
            ]);
            $flashSuccess = 'Jadwal dan kuota ekstrakurikuler berhasil diperbarui.';
        }
    } elseif ($action === 'delete_ekskul') {
        $ekskulId = (int) ($_POST['ekskul_id'] ?? 0);

        if ($ekskulId <= 0) {
            $flashError = 'ID ekstrakurikuler tidak valid.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmtEk = $pdo->prepare("SELECT id, nama FROM ekstrakurikuler WHERE id = :id FOR UPDATE");
                $stmtEk->execute([':id' => $ekskulId]);
                $ekRow = $stmtEk->fetch();

                if (!$ekRow) {
                    throw new Exception('Data ekstrakurikuler tidak ditemukan.');
                }

                $sqlCekPendaftar = "SELECT COUNT(*) FROM pendaftaran WHERE ekskul_id = :id1"
                    . ($hasKeduaId ? " OR ekskul_kedua_id = :id2" : "");
                $stmtCek = $pdo->prepare($sqlCekPendaftar);
                $cekParams = [':id1' => $ekskulId];
                if ($hasKeduaId) {
                    $cekParams[':id2'] = $ekskulId;
                }
                $stmtCek->execute($cekParams);
                $jumlahTerkait = (int) $stmtCek->fetchColumn();

                if ($jumlahTerkait > 0) {
                    throw new Exception(
                        'Ekstrakurikuler "' . $ekRow['nama'] . '" tidak dapat dihapus karena sudah memiliki ' . $jumlahTerkait . ' data pendaftaran.'
                    );
                }

                $delEk = $pdo->prepare("DELETE FROM ekstrakurikuler WHERE id = :id");
                $delEk->execute([':id' => $ekskulId]);

                $pdo->commit();
                $flashSuccess = 'Ekstrakurikuler "' . $ekRow['nama'] . '" berhasil dihapus.';
            } catch (Exception $e) {
                $pdo->rollBack();
                $flashError = $e->getMessage();
            }
        }
    }
}

$filterStatus = $_GET['status'] ?? 'Semua';
$search = trim($_GET['q'] ?? '');

$whereClauses = [];
$params = [];

if (in_array($filterStatus, ['Menunggu', 'Diterima', 'Ditolak'], true)) {
    $whereClauses[] = "p.status = :status";
    $params[':status'] = $filterStatus;
}

if ($search !== '') {
    $searchParts = [
        "p.nama_siswa LIKE :q_nama",
        "p.nis LIKE :q_nis",
        "p.kelas LIKE :q_kelas",
        "e1.nama LIKE :q_ekskul",
    ];
    $params[':q_nama'] = '%' . $search . '%';
    $params[':q_nis'] = '%' . $search . '%';
    $params[':q_kelas'] = '%' . $search . '%';
    $params[':q_ekskul'] = '%' . $search . '%';

    if ($hasNoReg) {
        $searchParts[] = "p.no_registrasi LIKE :q_noreg";
        $params[':q_noreg'] = '%' . $search . '%';
    }

    $whereClauses[] = '(' . implode(' OR ', $searchParts) . ')';
}

$sqlPendaftaran = "
    SELECT p.*, e1.nama AS nama_ekskul_utama, e1.jadwal_hari, e1.jadwal_jam"
    . ($hasKeduaId ? ", e2.nama AS nama_ekskul_kedua" : "") . "
    FROM pendaftaran p
    LEFT JOIN ekstrakurikuler e1 ON p.ekskul_id = e1.id"
    . ($hasKeduaId ? " LEFT JOIN ekstrakurikuler e2 ON p.ekskul_kedua_id = e2.id" : "");

if (!empty($whereClauses)) {
    $sqlPendaftaran .= " WHERE " . implode(' AND ', $whereClauses);
}
$sqlPendaftaran .= " ORDER BY p.id DESC";

$stmtList = $pdo->prepare($sqlPendaftaran);
$stmtList->execute($params);
$pendaftarList = $stmtList->fetchAll();

$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_pendaftar,
        SUM(CASE WHEN status = 'Menunggu' THEN 1 ELSE 0 END) AS total_menunggu,
        SUM(CASE WHEN status = 'Diterima' THEN 1 ELSE 0 END) AS total_diterima,
        SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END) AS total_ditolak
    FROM pendaftaran
")->fetch();

$ekskulAll = $pdo->query("SELECT * FROM ekstrakurikuler ORDER BY nama ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pembina / Admin — MAN 21 JAKARTA</title>
    <link rel="stylesheet" href="asset/style.css">
    <style>
        .admin-topbar { background: #ffffff; border-bottom: 1px solid #e2e8f0; height: 68px; }
        .admin-topbar-inner { height: 100%; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .admin-shell { max-width: 1180px; margin: 0 auto; padding: 28px 16px 64px; }
        .admin-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 22px; }
        .admin-header h1 { font-size: 24px; font-weight: 800; color: #0f172a; margin-bottom: 4px; }
        .admin-header p { font-size: 14px; color: #64748b; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 24px; }
        .stat-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04); }
        .stat-label { font-size: 12px; font-weight: 600; color: #64748b; margin-bottom: 6px; }
        .stat-value { font-size: 26px; font-weight: 800; color: #0f172a; }
        .panel-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 22px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05); }
        .panel-title { font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 14px; }
        .filter-bar { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 18px; align-items: center; }
        .filter-bar .form-control { max-width: 280px; }
        .table-wrap { width: 100%; overflow-x: auto; }
        .admin-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .admin-table th, .admin-table td { padding: 11px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: top; }
        .admin-table th { background: #f8fafc; font-weight: 700; color: #334155; white-space: nowrap; }
        .badge-status { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .badge-menunggu { background: #fef3c7; color: #92400e; }
        .badge-diterima { background: #dcfce7; color: #15803d; }
        .badge-ditolak { background: #fee2e2; color: #b91c1c; }
        .inline-form { display: flex; gap: 6px; align-items: center; }
        .inline-form select, .inline-form input { padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; background: #fff; }
        .btn-sm { padding: 6px 12px; font-size: 12px; border-radius: 8px; }
        @media (max-width: 860px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 520px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="admin-topbar">
        <div class="container admin-topbar-inner">
            <a href="index.php" class="login-brand">
                <span class="login-brand-badge">&#127891;</span>
                <span>Dashboard Pembina — MAN 21 JAKARTA</span>
            </a>

            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:13px; color:#475569; font-weight:600;">
                    <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Pembina / Admin') ?>
                </span>
                <a href="index.php" class="btn btn-outline btn-sm">Beranda</a>
                <a href="logout.php" class="btn btn-primary btn-sm">Keluar</a>
            </div>
        </div>
    </header>

    <main class="admin-shell">
        <div class="admin-header">
            <div>
                <h1>Verifikasi Pendaftaran &amp; Kelola Ekstrakurikuler</h1>
                <p>Kelola pengajuan pendaftaran siswa baru serta pantau kuota dan jadwal latihan tiap ekskul.</p>
            </div>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>

        <?php if ($flashError !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Pendaftar</div>
                <div class="stat-value"><?= (int) ($stats['total_pendaftar'] ?? 0) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Menunggu Verifikasi</div>
                <div class="stat-value"><?= (int) ($stats['total_menunggu'] ?? 0) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Diterima</div>
                <div class="stat-value"><?= (int) ($stats['total_diterima'] ?? 0) ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Ditolak</div>
                <div class="stat-value"><?= (int) ($stats['total_ditolak'] ?? 0) ?></div>
            </div>
        </div>

        <section class="panel-card">
            <h2 class="panel-title">Daftar Pengajuan Siswa</h2>

            <form method="GET" action="admin.php" class="filter-bar">
                <input
                    type="text"
                    name="q"
                    class="form-control"
                    placeholder="Cari nama, NIS, kelas, atau ekskul..."
                    value="<?= htmlspecialchars($search) ?>"
                >
                <select name="status" class="form-control" style="max-width: 190px;">
                    <?php foreach (['Semua', 'Menunggu', 'Diterima', 'Ditolak'] as $st): ?>
                        <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>>
                            Status: <?= $st ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
                <?php if ($search !== '' || $filterStatus !== 'Semua'): ?>
                    <a href="admin.php" class="btn btn-outline btn-sm">Reset</a>
                <?php endif; ?>
            </form>

            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>No. Reg / ID</th>
                            <th>Siswa</th>
                            <th>Kontak</th>
                            <th>Ekstrakurikuler</th>
                            <th>Alasan &amp; Berkas</th>
                            <th>Status</th>
                            <th>Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pendaftarList)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:24px; color:#64748b;">
                                    Belum ada data pendaftaran yang sesuai dengan filter.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pendaftarList as $p): ?>
                                <?php
                                    $stVal = $p['status'] ?? 'Menunggu';
                                    $badgeClass = 'badge-menunggu';
                                    if ($stVal === 'Diterima') {
                                        $badgeClass = 'badge-diterima';
                                    } elseif ($stVal === 'Ditolak') {
                                        $badgeClass = 'badge-ditolak';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars(($hasNoReg && !empty($p['no_registrasi'])) ? $p['no_registrasi'] : ('#' . $p['id'])) ?></strong>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($p['nama_siswa']) ?></strong><br>
                                        <span style="color:#64748b;">NIS: <?= htmlspecialchars($p['nis']) ?> &bull; <?= htmlspecialchars($p['kelas']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($hasNoWa && !empty($p['no_wa'])): ?>
                                            WA: <?= htmlspecialchars($p['no_wa']) ?><br>
                                        <?php endif; ?>
                                        <?php if ($hasEmail && !empty($p['email_siswa'])): ?>
                                            <span style="color:#64748b;"><?= htmlspecialchars($p['email_siswa']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong>Utama:</strong> <?= htmlspecialchars($p['nama_ekskul_utama'] ?? ('ID #' . $p['ekskul_id'])) ?><br>
                                        <?php if (!empty($p['jadwal_hari'])): ?>
                                            <span style="color:#64748b;"><?= htmlspecialchars($p['jadwal_hari']) ?>, <?= htmlspecialchars($p['jadwal_jam'] ?? '') ?></span><br>
                                        <?php endif; ?>
                                        <?php if ($hasKeduaId && !empty($p['nama_ekskul_kedua'])): ?>
                                            <span style="color:#475569;">Kedua: <?= htmlspecialchars($p['nama_ekskul_kedua']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="max-width: 260px;">
                                        <div><?= htmlspecialchars($p['alasan'] ?? '') ?></div>
                                        <?php if ($hasFileIzin && !empty($p['file_izin'])): ?>
                                            <div style="margin-top:4px;">
                                                <a href="unduh_izin.php?id=<?= (int) $p['id'] ?>" target="_blank" style="color:#1d4ed8; font-weight:600;">
                                                    Surat Izin: <?= htmlspecialchars($p['file_izin']) ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge-status <?= $badgeClass ?>"><?= htmlspecialchars($stVal) ?></span>
                                    </td>
                                    <td>
                                        <form method="POST" action="admin.php" class="inline-form">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="pendaftaran_id" value="<?= (int) $p['id'] ?>">
                                            <select name="status">
                                                <?php foreach (['Menunggu', 'Diterima', 'Ditolak'] as $optSt): ?>
                                                    <option value="<?= $optSt ?>" <?= $stVal === $optSt ? 'selected' : '' ?>><?= $optSt ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel-card">
            <h2 class="panel-title">Jadwal &amp; Kuota Ekstrakurikuler</h2>

            <form method="POST" action="admin.php" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px; margin-bottom:20px;">
                <input type="hidden" name="action" value="add_ekskul">
                <div style="font-size:14px; font-weight:700; color:#0f172a; margin-bottom:12px;">+ Tambah Ekstrakurikuler Baru</div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="nama_ekskul">Nama Ekstrakurikuler *</label>
                        <input type="text" id="nama_ekskul" name="nama" class="form-control" required placeholder="Contoh: Karya Ilmiah Remaja">
                    </div>

                    <div class="form-group">
                        <label for="kategori_ekskul">Kategori *</label>
                        <select id="kategori_ekskul" name="kategori" class="form-control" required>
                            <option value="Olahraga">Olahraga</option>
                            <option value="Seni & Musik">Seni &amp; Musik</option>
                            <option value="Akademik & Sains" selected>Akademik &amp; Sains</option>
                            <option value="Keagamaan">Keagamaan</option>
                            <option value="Kepemimpinan">Kepemimpinan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="pembina_ekskul">Nama Pembina / Pelatih *</label>
                        <input type="text" id="pembina_ekskul" name="pembina" class="form-control" required placeholder="Contoh: Drs. Budi Santoso">
                    </div>

                    <div class="form-group">
                        <label for="lokasi_ekskul">Lokasi Latihan *</label>
                        <input type="text" id="lokasi_ekskul" name="lokasi" class="form-control" required placeholder="Contoh: Lab IPA / Lapangan Utama">
                    </div>

                    <div class="form-group">
                        <label for="hari_ekskul">Jadwal Hari *</label>
                        <select id="hari_ekskul" name="jadwal_hari" class="form-control" required>
                            <option value="Senin">Senin</option>
                            <option value="Selasa">Selasa</option>
                            <option value="Rabu">Rabu</option>
                            <option value="Kamis">Kamis</option>
                            <option value="Jumat">Jumat</option>
                            <option value="Sabtu">Sabtu</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="jam_ekskul">Jam Latihan *</label>
                        <input type="text" id="jam_ekskul" name="jadwal_jam" class="form-control" required placeholder="Contoh: 15:30 - 17:00 WIB">
                    </div>

                    <div class="form-group">
                        <label for="kuota_ekskul">Kuota Total *</label>
                        <input type="number" id="kuota_ekskul" name="kuota_total" min="1" value="30" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="deskripsi_ekskul">Deskripsi Singkat (Opsional)</label>
                        <input type="text" id="deskripsi_ekskul" name="deskripsi" class="form-control" placeholder="Ringkasan kegiatan ekskul">
                    </div>
                </div>

                <div style="margin-top:14px; display:flex; justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary btn-sm">+ Simpan Ekstrakurikuler</button>
                </div>
            </form>

            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nama Ekstrakurikuler</th>
                            <th>Kuota Terisi</th>
                            <th>Jadwal Hari</th>
                            <th>Jam Latihan</th>
                            <th>Kuota Total</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ekskulAll as $ek): ?>
                            <?php $formId = 'form-ekskul-' . (int) $ek['id']; ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($ek['nama']) ?></strong>
                                    <form id="<?= $formId ?>" method="POST" action="admin.php" style="display:none;">
                                        <input type="hidden" name="action" value="update_ekskul">
                                        <input type="hidden" name="ekskul_id" value="<?= (int) $ek['id'] ?>">
                                    </form>
                                </td>
                                <td><?= (int) $ek['kuota_terisi'] ?> / <?= (int) $ek['kuota_total'] ?></td>
                                <td>
                                    <input type="text" name="jadwal_hari" form="<?= $formId ?>" class="form-control" style="padding:6px 10px; font-size:12px;"
                                           value="<?= htmlspecialchars($ek['jadwal_hari']) ?>" required>
                                </td>
                                <td>
                                    <input type="text" name="jadwal_jam" form="<?= $formId ?>" class="form-control" style="padding:6px 10px; font-size:12px;"
                                           value="<?= htmlspecialchars($ek['jadwal_jam']) ?>" required>
                                </td>
                                <td>
                                    <input type="number" name="kuota_total" form="<?= $formId ?>" min="1" class="form-control" style="width:85px; padding:6px 10px; font-size:12px;"
                                           value="<?= (int) $ek['kuota_total'] ?>" required>
                                </td>
                                <td>
                                    <div style="display:flex; gap:6px; align-items:center;">
                                        <button type="submit" form="<?= $formId ?>" class="btn btn-outline btn-sm">Update</button>
                                        <form method="POST" action="admin.php" style="margin:0;" onsubmit="return confirm('Yakin ingin menghapus ekstrakurikuler <?= htmlspecialchars(addslashes($ek['nama'])) ?>?');">
                                            <input type="hidden" name="action" value="delete_ekskul">
                                            <input type="hidden" name="ekskul_id" value="<?= (int) $ek['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>