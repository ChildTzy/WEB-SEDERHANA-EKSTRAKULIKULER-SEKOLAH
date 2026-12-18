<?php 
session_start();
require_once 'config.php';

$selectedCategory = $_GET['kategori'] ?? 'Semua';
$allowedCategories = ['Semua', 'Olahraga', 'Seni & Musik', 'Akademik & Sains', 'Keagamaan', 'Kepemimpinan'];
if (!in_array($selectedCategory, $allowedCategories, true)) {
    $selectedCategory = 'Semua';
}

$stmtAll = $pdo->query("SELECT * FROM ekstrakurikuler ORDER BY id ASC");
$allEkskul = $stmtAll->fetchAll();

if ($selectedCategory === 'Semua') {
    $filteredEkskul = array_slice($allEkskul, 0, 8);
} else {
    $stmtFilter = $pdo->prepare("SELECT * FROM ekstrakurikuler WHERE kategori = :kategori ORDER BY id ASC");
    $stmtFilter->execute([':kategori' => $selectedCategory]);
    $filteredEkskul = $stmtFilter->fetchAll();
}

$totalEkskul = count($allEkskul);
$totalPendaftar = (int) $pdo->query("SELECT COUNT(*) FROM pendaftaran")->fetchColumn();

$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$scheduleByDay = array_fill_keys($days, []);
foreach ($allEkskul as $item) {
    $scheduleByDay[$item['jadwal_hari']][] = $item;
}

function ekskulSlug(string $name): string {
    $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
    return $slug;
}

// Gambar ekskul: 1) kolom "gambar" di database (jika ada), 2) file asset/img/ekskul/{slug}.(jpg|jpeg|png|webp|svg)
function ekskulImage(array $ekskul): string {
    if (!empty($ekskul['gambar'])) {
        return $ekskul['gambar'];
    }
    $slug = ekskulSlug($ekskul['nama']);
    foreach (['jpg', 'jpeg', 'png', 'webp', 'svg'] as $ext) {
        $path = 'asset/img/' . $slug . '.' . $ext;
        if (file_exists(__DIR__ . '/' . $path)) {
            return $path;
        }
    }
    return 'asset/img/ekskul/default.svg';
}

function categoryBadgeClass(string $category): string {
    return match ($category) {
        'Olahraga' => 'cat-olahraga',
        'Seni & Musik' => 'cat-seni',
        'Akademik & Sains' => 'cat-akademik',
        'Kepemimpinan' => 'cat-kepemimpinan',
        'Keagamaan' => 'cat-keagamaan',
        default => '',
    };
}

$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Informasi Ekstrakurikuler Sekolah — MAN 21 JAKARTA</title>
    <link rel="stylesheet" href="asset/style.css">
</head>
<body>

    <!-- Navbar -->
    <header class="navbar">
        <div class="container navbar-inner">
            <a href="index.php" class="brand">
                <div class="brand-icon">&#127891;</div>
                <div>
                    <div class="brand-title">SISTEM INFORMASI EKSTRAKURIKULER SEKOLAH</div>
                    <div class="brand-sub">Portal Kegiatan Siswa</div>
                </div>
            </a>

            <nav class="nav-links">
                <a href="#beranda">Beranda</a>
                <a href="#daftar-ekskul">Daftar Ekskul</a>
                <a href="#jadwal">Jadwal</a>
                <a href="#cara-daftar">Cara Daftar</a>
                <a href="#galeri">Galeri</a>
                <a href="#faq">Kontak</a>
            </nav>

            <div class="nav-actions">
                <?php if ($isLoggedIn): ?>
                    <a href="<?= $userRole === 'admin' ? 'admin.php' : 'dashboard_siswa.php' ?>" class="btn btn-outline btn-sm">
                        Dashboard
                    </a>
                    <a href="logout.php" class="btn btn-danger btn-sm">Keluar</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline btn-sm">Masuk</a>
                    <a href="daftar.php" class="btn btn-orange btn-sm">Daftar Sekarang</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Hero -->
    <section id="beranda" class="hero">
        <div class="container hero-grid">
            <div>
                <div class="badge-pill">Pendaftaran Semester Genap 2026/2027 Dibuka</div>
                <h1>Temukan Bakat dan Minatmu Lewat Ekstrakurikuler</h1>
                <p>
                    Daftar kegiatan ekstrakurikuler MAN 21 JAKARTA secara daring dalam hitungan menit.
                    Cek jadwal latihan, pantau sisa kuota secara langsung, dan raih prestasi bersama teman sebaya.
                </p>

                <div class="hero-cta">
                    <a href="daftar.php" class="btn btn-orange">Daftar Sekarang &rarr;</a>
                    <a href="#daftar-ekskul" class="btn btn-primary">Lihat Daftar Ekskul</a>
                </div>

                <div class="hero-stats">
                    <div>
                        <div class="stat-value"><?= $totalEkskul ?>+</div>
                        <div class="stat-label">Pilihan Ekskul</div>
                    </div>
                    <div>
                        <div class="stat-value dark"><?= 1200 + $totalPendaftar ?>+</div>
                        <div class="stat-label">Siswa Aktif</div>
                    </div>
                    <div>
                        <div class="stat-value dark">30</div>
                        <div class="stat-label">Pembina &amp; Pelatih</div>
                    </div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="visual-box-main">
                    <span class="cat-badge cat-akademik" style="width:fit-content;">Kegiatan Unggulan MAN 21</span>
                    <strong>Pembinaan Karakter, Kreativitas &amp; Prestasi Siswa</strong>
                </div>
            </div>
        </div> 
    </section>

    <!-- Daftar Ekstrakurikuler Unggulan -->
    <section id="daftar-ekskul" class="section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Daftar Ekstrakurikuler Unggulan</h2>
                <p class="section-subtitle">Pilih bidang yang paling kamu minati dan perhatikan sisa kuota sebelum mendaftar.</p>

                <div class="filter-bar">
                    <?php foreach ($allowedCategories as $cat): ?>
                        <?php $activeClass = ($selectedCategory === $cat) ? 'active' : ''; ?>
                        <a href="?kategori=<?= urlencode($cat) ?>#daftar-ekskul" class="filter-chip <?= $activeClass ?>">
                            <?= htmlspecialchars($cat) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($filteredEkskul)): ?>
                <div class="card-panel">
                    <p>Belum ada data ekstrakurikuler untuk kategori <strong><?= htmlspecialchars($selectedCategory) ?></strong>.</p>
                </div>
            <?php else: ?>
                <div class="ekskul-grid">
                    <?php foreach ($filteredEkskul as $ekskul): ?>
                        <article class="ekskul-card">
                            <div class="ekskul-thumb">
                                <img src="<?= htmlspecialchars(ekskulImage($ekskul)) ?>" alt="Ekskul <?= htmlspecialchars($ekskul['nama']) ?>" loading="lazy" onerror="this.onerror=null;this.src='asset/img/ekskul/default.svg';">
                            </div>

                            <div class="ekskul-info">
                                <span class="cat-badge <?= categoryBadgeClass($ekskul['kategori']) ?>">
                                    <?= htmlspecialchars($ekskul['kategori']) ?>
                                </span>
                                <h3 class="ekskul-name"><?= htmlspecialchars($ekskul['nama']) ?></h3>
                                <div class="ekskul-meta">&#128100; <?= htmlspecialchars($ekskul['pembina']) ?></div>
                                <div class="ekskul-meta">
                                    &#128197; <?= htmlspecialchars($ekskul['jadwal_hari']) ?>, <?= htmlspecialchars($ekskul['jadwal_jam']) ?>
                                </div>
                            </div>

                            <div class="ekskul-action">
                                <a href="daftar.php?ekskul_id=<?= (int) $ekskul['id'] ?>" class="btn btn-primary btn-sm" style="width:100%;">
                                    Daftar
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Cara Daftar Mudah dalam 4 Langkah -->
    <section id="cara-daftar" class="section">
        <div class="container">
            <div class="section-header center">
                <h2 class="section-title">Cara Daftar Mudah dalam 4 Langkah</h2>
                <p class="section-subtitle">Tidak perlu lagi antre formulir kertas di ruang OSIS. Semua proses tercatat rapi secara daring.</p>
            </div>

            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-top">
                        <div class="step-icon">&#128100;</div>
                        <span class="step-num">1</span>
                    </div>
                    <h3>Buat Akun</h3>
                    <p>Masuk menggunakan NIS dan email aktif siswa untuk memulai pendaftaran.</p>
                </div>
                <div class="step-card">
                    <div class="step-top">
                        <div class="step-icon">&#128203;</div>
                        <span class="step-num">2</span>
                    </div>
                    <h3>Pilih Ekskul</h3>
                    <p>Tentukan maksimal 2 ekstrakurikuler yang sesuai minat dan jadwalmu.</p>
                </div>
                <div class="step-card">
                    <div class="step-top">
                        <div class="step-icon">&#9997;</div>
                        <span class="step-num">3</span>
                    </div>
                    <h3>Isi Formulir</h3>
                    <p>Lengkapi data diri, alasan bergabung, dan unggah surat izin orang tua.</p>
                </div>
                <div class="step-card">
                    <div class="step-top">
                        <div class="step-icon">&#10004;</div>
                        <span class="step-num">4</span>
                    </div>
                    <h3>Tunggu Konfirmasi</h3>
                    <p>Pembina memverifikasi pendaftaran dan hasilnya muncul di Dashboard Siswa.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Jadwal Mingguan Kegiatan -->
    <section id="jadwal" class="section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Jadwal Mingguan Kegiatan</h2>
                <p class="section-subtitle">Pastikan jadwal latihan tidak bentrok jika kamu memilih dua ekstrakurikuler.</p>
            </div>

            <div class="schedule-grid">
                <?php foreach ($days as $day): ?>
                    <div class="day-column">
                        <div class="day-title"><?= htmlspecialchars($day) ?></div>
                        <?php if (empty($scheduleByDay[$day])): ?>
                            <p class="ekskul-meta">Belum ada jadwal</p>
                        <?php else: ?>
                            <?php foreach ($scheduleByDay[$day] as $sch): ?>
                                <?php
                                    $itemClass = match ($sch['kategori']) {
                                        'Olahraga' => 'olahraga',
                                        'Kepemimpinan' => 'kepemimpinan',
                                        'Keagamaan' => 'keagamaan',
                                        default => '',
                                    };
                                ?>
                                <div class="schedule-item <?= $itemClass ?>">
                                    <strong><?= htmlspecialchars($sch['nama']) ?></strong>
                                    <div><?= htmlspecialchars($sch['jadwal_jam']) ?></div>
                                    <div><?= htmlspecialchars($sch['lokasi']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Prestasi Terbaru Siswa -->
    <section class="section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Prestasi Terbaru Siswa</h2>
                <p class="section-subtitle">Dedikasi latihan rutin membuahkan penghargaan di tingkat kota hingga nasional.</p>
            </div>

            <div class="three-col">
                <div class="info-card">
                    <div class="trophy-badge">&#127942;</div>
                    <div class="info-meta">Oktober 2026 &bull; Robotik</div>
                    <h3>Juara 1 Lomba Robotik Tingkat Provinsi</h3>
                    <p>Tim Robotik MAN 21 JAKARTA meraih medali emas kategori line follower otonom mengalahkan 42 sekolah.</p>
                </div>
                <div class="info-card">
                    <div class="trophy-badge">&#127942;</div>
                    <div class="info-meta">September 2026 &bull; Basket</div>
                    <h3>Juara 2 Liga Basket Pelajar Se-Jabodetabek</h3>
                    <p>Skuad basket putra tampil solid hingga babak final dan membawa pulang penghargaan MVP turnamen.</p>
                </div>
                <div class="info-card">
                    <div class="trophy-badge">&#127942;</div>
                    <div class="info-meta">Agustus 2026 &bull; Paduan Suara</div>
                    <h3>Gold Medal Festival Paduan Suara Nasional</h3>
                    <p>Membawakan aransemen lagu daerah Nusantara dengan harmoni 4 suara di Gedung Kesenian Jakarta.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Kata Mereka Tentang Ekskul -->
    <section class="section">
        <div class="container">
            <div class="section-header center">
                <h2 class="section-title">Kata Mereka Tentang Ekskul</h2>
                <p class="section-subtitle">Cerita seru dari siswa yang menemukan komunitas dan kepercayaan diri di sekolah.</p>
            </div>

            <div class="three-col">
                <div class="info-card">
                    <p class="quote-text">"Awalnya aku pemalu, tapi ikut Paduan Suara bikin aku punya banyak teman baru dan berani tampil di panggung pentas seni sekolah."</p>
                    <div class="author-name">Nadia Kusuma</div>
                    <div class="author-sub">Kelas XI IPA 2 &bull; Paduan Suara</div>
                </div>
                <div class="info-card">
                    <p class="quote-text">"Di ekskul Robotik kami belajar coding mikrokontroler dari nol. Daftar online juga gampang banget, tinggal cek kuota dan langsung daftar."</p>
                    <div class="author-name">Bagas Pratama</div>
                    <div class="author-sub">Kelas XII IPA 1 &bull; Robotik</div>
                </div>
                <div class="info-card">
                    <p class="quote-text">"Gabung PMR melatih ketenangan dan kerja sama tim saat bertugas di acara sekolah. Materinya sangat bermanfaat untuk kehidupan sehari-hari."</p>
                    <div class="author-name">Aulia Rahma</div>
                    <div class="author-sub">Kelas X IPS 3 &bull; PMR</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Galeri Kegiatan -->
    <section id="galeri" class="section">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Galeri Kegiatan</h2>
                <p class="section-subtitle">Momen kebersamaan, latihan, dan pentas karya siswa MAN 21 JAKARTA.</p>
            </div>

            <div class="gallery-grid">
                <div class="gallery-box gallery-main">Dokumentasi Latihan &amp; Pentas Utama Siswa</div>
                <div class="gallery-box">Latihan Rutin Olahraga</div>
                <div class="gallery-box">Workshop Sains &amp; Robotik</div>
                <div class="gallery-box">Penampilan Seni &amp; Budaya</div>
                <div class="gallery-box">Kegiatan Sosial &amp; Kepramukaan</div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="section">
        <div class="container">
            <div class="section-header center">
                <h2 class="section-title">Pertanyaan yang Sering Diajukan</h2>
                <p class="section-subtitle">Informasi lengkap seputar aturan pendaftaran dan pelaksanaan kegiatan.</p>
            </div>

            <div class="faq-list">
                <details class="faq-item" open>
                    <summary>Berapa ekstrakurikuler yang boleh diikuti oleh setiap siswa?</summary>
                    <p>Setiap siswa diperbolehkan memilih maksimal 2 ekstrakurikuler (1 pilihan utama dan 1 pilihan kedua) agar kegiatan belajar di kelas tetap seimbang dan jadwal latihan tidak bentrok.</p>
                </details>
                <details class="faq-item">
                    <summary>Apakah ada biaya pendaftaran untuk mengikuti ekstrakurikuler?</summary>
                    <p>Tidak ada biaya pendaftaran. Seluruh kegiatan ekstrakurikuler difasilitasi oleh pihak sekolah.</p>
                </details>
                <details class="faq-item">
                    <summary>Bagaimana jika kuota ekstrakurikuler yang saya inginkan sudah penuh?</summary>
                    <p>Kamu dapat memilih ekstrakurikuler lain yang kuotanya masih tersedia atau menghubungi pembina terkait pada sesi informasi awal semester.</p>
                </details>
                <details class="faq-item">
                    <summary>Apakah siswa bisa pindah ekstrakurikuler di tengah semester?</summary>
                    <p>Perpindahan ekstrakurikuler umumnya dilakukan pada pergantian semester dengan persetujuan pembina dan bagian kesiswaan.</p>
                </details>
                <details class="faq-item">
                    <summary>Siapa yang dapat dihubungi jika mengalami kendala saat mendaftar?</summary>
                    <p>Kamu dapat menghubungi tim kesiswaan MAN 21 JAKARTA melalui email kesiswaan@man21jakarta.sch.id atau datang langsung ke ruang kesiswaan.</p>
                </details>
            </div>

            <!-- CTA Banner -->
            <div class="cta-banner">
                <div>
                    <span class="badge-pill" style="margin-bottom:10px;">Batas Akhir Pendaftaran</span>
                    <h2>Siap Bergabung? Pendaftaran Dibuka Sampai 15 Desember 2026</h2>
                    <p>Amankan kursimu sekarang sebelum kuota ekskul favoritmu terpenuhi.</p>
                </div>

                <div style="display:flex; flex-direction:column; align-items:flex-end; gap:14px;">
                    <div class="countdown-box">
                        <div class="time-cell"><strong>16</strong><span>Hari</span></div>
                        <div class="time-cell"><strong>08</strong><span>Jam</span></div>
                        <div class="time-cell"><strong>42</strong><span>Menit</span></div>
                        <div class="time-cell"><strong>18</strong><span>Detik</span></div>
                    </div>
                    <a href="daftar.php" class="btn btn-orange">Daftar Ekskul Sekarang &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <h4>Ekskul MAN 21 JAKARTA</h4>
                    <p style="font-size:13px; margin-bottom:10px;">Jl. Pendidikan Merdeka No. 45, Kebayoran Baru, Jakarta Selatan 12160</p>
                    <p style="font-size:13px;">(021) 720-4589 &bull; kesiswaan@man21jakarta.sch.id</p>
                </div>
                <div>
                    <h4>Tautan Cepat</h4>
                    <ul>
                        <li><a href="#daftar-ekskul">Daftar Ekskul</a></li>
                        <li><a href="#jadwal">Jadwal Mingguan</a></li>
                        <li><a href="daftar.php">Formulir Pendaftaran</a></li>
                        <li><a href="login.php?role=admin">Portal Pembina / CRUD</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Ikuti Kegiatan Kami</h4>
                    <p style="font-size:13px;">Dapatkan kabar terbaru seputar lomba, jadwal latihan, dan prestasi siswa.</p>
                </div>
            </div>
            <div class="footer-bottom">
                <span>&copy; 2026 MAN 21 JAKARTA. Seluruh hak cipta dilindungi.</span>
                <span>Sistem Registrasi Ekstrakurikuler Sekolah</span>
            </div>
        </div>
    </footer>

</body>
</html>