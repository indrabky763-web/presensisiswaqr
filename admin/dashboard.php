
<?php
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

/* ========================= FUNGSI BANTU ========================= */

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function jam_input($value)
{
    return e(substr((string) $value, 0, 5));
}

function ambil_total($conn, $sql)
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int) ($row['total'] ?? 0);
}

/* ========================= TABEL PENGATURAN ========================= */

$sql_tabel = "
    CREATE TABLE IF NOT EXISTS pengaturan_absensi (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        mulai_masuk TIME NOT NULL DEFAULT '06:30:00',
        batas_terlambat TIME NOT NULL DEFAULT '07:00:00',
        pulang_senin_kamis TIME NOT NULL DEFAULT '13:00:00',
        pulang_jumat TIME NOT NULL DEFAULT '11:00:00',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
";

if (!mysqli_query($conn, $sql_tabel)) {
    die("Gagal membuat tabel pengaturan: " . e(mysqli_error($conn)));
}

mysqli_query($conn, "INSERT IGNORE INTO pengaturan_absensi (id) VALUES (1)");

/* ========================= SIMPAN PENGATURAN JAM ========================= */

$pesan_jam = '';
$jenis_pesan = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pengaturan'])) {

    $mulai = trim($_POST['mulai_masuk'] ?? '');
    $batas = trim($_POST['batas_terlambat'] ?? '');
    $pulang_sk = trim($_POST['pulang_senin_kamis'] ?? '');
    $pulang_jumat = trim($_POST['pulang_jumat'] ?? '');

    $valid_jam = function ($jam) {
        return is_string($jam)
            && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $jam);
    };

    if (
        !$valid_jam($mulai) ||
        !$valid_jam($batas) ||
        !$valid_jam($pulang_sk) ||
        !$valid_jam($pulang_jumat)
    ) {
        $pesan_jam = 'Format jam tidak valid. Periksa kembali pengaturan Anda.';
        $jenis_pesan = 'danger';

    } elseif (
        $mulai >= $batas ||
        $batas >= $pulang_sk ||
        $batas >= $pulang_jumat
    ) {
        $pesan_jam = 'Urutan jam tidak valid. Jam mulai harus lebih awal dari batas terlambat dan batas terlambat harus lebih awal dari jam pulang.';
        $jenis_pesan = 'danger';

    } else {

        $mulai_db = $mulai . ':00';
        $batas_db = $batas . ':00';
        $pulang_sk_db = $pulang_sk . ':00';
        $pulang_jumat_db = $pulang_jumat . ':00';

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pengaturan_absensi
             SET mulai_masuk = ?,
                 batas_terlambat = ?,
                 pulang_senin_kamis = ?,
                 pulang_jumat = ?
             WHERE id = 1"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                'ssss',
                $mulai_db,
                $batas_db,
                $pulang_sk_db,
                $pulang_jumat_db
            );

            if (mysqli_stmt_execute($stmt)) {
                $pesan_jam = 'Pengaturan jam berhasil disimpan.';
                $jenis_pesan = 'success';
            } else {
                $pesan_jam = 'Gagal menyimpan pengaturan: ' . mysqli_stmt_error($stmt);
                $jenis_pesan = 'danger';
            }

            mysqli_stmt_close($stmt);

        } else {
            $pesan_jam = 'Query pengaturan gagal disiapkan: ' . mysqli_error($conn);
            $jenis_pesan = 'danger';
        }
    }
}

/* ========================= AMBIL PENGATURAN ========================= */

$pengaturan = [
    'mulai_masuk' => '06:30:00',
    'batas_terlambat' => '07:00:00',
    'pulang_senin_kamis' => '13:00:00',
    'pulang_jumat' => '11:00:00'
];

$q_pengaturan = mysqli_query(
    $conn,
    "SELECT mulai_masuk, batas_terlambat,
            pulang_senin_kamis, pulang_jumat
     FROM pengaturan_absensi
     WHERE id = 1 LIMIT 1"
);

if ($q_pengaturan && mysqli_num_rows($q_pengaturan) > 0) {
    $data_pengaturan = mysqli_fetch_assoc($q_pengaturan);

    foreach ($pengaturan as $key => $value) {
        if (!empty($data_pengaturan[$key])) {
            $pengaturan[$key] = $data_pengaturan[$key];
        }
    }
}

/* ========================= TANGGAL DAN HARI ========================= */

$tanggal_hari_ini = date('Y-m-d');

$nama_hari_indonesia = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu'
];

$hari_ini = $nama_hari_indonesia[date('l')] ?? date('l');

/* ========================= STATISTIK UMUM ========================= */

$total_siswa = ambil_total($conn, "SELECT COUNT(*) AS total FROM siswa");
$total_guru = ambil_total($conn, "SELECT COUNT(*) AS total FROM guru");
$total_kelas = ambil_total($conn, "SELECT COUNT(*) AS total FROM kelas");

/* ========================= STATISTIK ABSENSI ========================= */

$total_hadir = 0;
$total_terlambat = 0;
$total_izin = 0;
$total_sakit = 0;
$total_alpa = 0;

$stmt_statistik = mysqli_prepare(
    $conn,
    "SELECT status, COUNT(*) AS total
     FROM absensi
     WHERE tanggal = ?
     GROUP BY status"
);

if ($stmt_statistik) {

    mysqli_stmt_bind_param($stmt_statistik, 's', $tanggal_hari_ini);
    mysqli_stmt_execute($stmt_statistik);

    $hasil_statistik = mysqli_stmt_get_result($stmt_statistik);

    if ($hasil_statistik) {
        while ($row = mysqli_fetch_assoc($hasil_statistik)) {

            switch ($row['status']) {
                case 'Hadir':
                    $total_hadir = (int) $row['total'];
                    break;

                case 'Terlambat':
                    $total_terlambat = (int) $row['total'];
                    break;

                case 'Izin':
                    $total_izin = (int) $row['total'];
                    break;

                case 'Sakit':
                    $total_sakit = (int) $row['total'];
                    break;

                case 'Alpa':
                    $total_alpa = (int) $row['total'];
                    break;
            }
        }
    }

    mysqli_stmt_close($stmt_statistik);
}

/* ========================= DATA GRAFIK ========================= */

$label_grafik = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'];

$data_grafik = [
    $total_hadir,
    $total_terlambat,
    $total_izin,
    $total_sakit,
    $total_alpa
];

$nama_admin = $_SESSION['nama'] ?? 'Administrator';
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Admin - SMPN 01 Teriak</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root {
    --primary: #0d6efd;
    --sidebar-width: 250px;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #f4f6f9;
    font-family: Arial, sans-serif;
    color: #343a40;
    overflow-x: hidden;
}

/* SIDEBAR */

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    width: var(--sidebar-width);
    padding: 22px 15px;
    background: #0d6efd;
    color: white;
    overflow-y: auto;
    z-index: 1050;
    transition: transform .3s ease;
}

.sidebar h5 {
    text-align: center;
    font-weight: bold;
    margin-bottom: 5px;
}

.sidebar .subjudul {
    display: block;
    text-align: center;
    font-size: 12px;
    color: #dbeafe;
    margin-bottom: 28px;
}

.sidebar a {
    display: flex;
    align-items: center;
    color: #e2e8f0;
    text-decoration: none;
    padding: 12px 14px;
    margin-bottom: 5px;
    border-radius: 8px;
    transition: .2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: rgba(255,255,255,.20);
    color: #fff;
}

.sidebar a i {
    width: 27px;
    font-size: 17px;
}

.sidebar hr {
    border-color: rgba(255,255,255,.3);
}

/* OVERLAY HP */

.sidebar-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.45);
    z-index: 1040;
}

.sidebar-overlay.show {
    display: block;
}

/* KONTEN */

.main-content {
    margin-left: var(--sidebar-width);
    padding: 25px;
    min-height: 100vh;
    transition: margin .3s ease;
}

/* TOPBAR */

.topbar {
    background: white;
    padding: 18px 22px;
    border-radius: 12px;
    margin-bottom: 24px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.topbar h4 {
    margin: 0;
    font-weight: bold;
}

.topbar small {
    line-height: 1.6;
}

.menu-toggle {
    display: none;
    width: 42px;
    height: 42px;
    border: 0;
    border-radius: 8px;
    color: white;
    background: var(--primary);
    font-size: 21px;
}

/* KARTU STATISTIK */

.stat-card {
    border: 0;
    border-radius: 12px;
    color: white;
    min-height: 125px;
    height: 100%;
    box-shadow: 0 4px 12px rgba(0,0,0,.06);
}

.stat-card .angka {
    font-size: 30px;
    font-weight: bold;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

.stat-card .ikon {
    font-size: 35px;
    opacity: .8;
}

/* PANEL */

.panel {
    background: white;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 24px;
    box-shadow: 0 2px 10px rgba(0,0,0,.04);
}

.panel h5 {
    font-weight: bold;
    margin-bottom: 15px;
}

.panel p {
    line-height: 1.6;
}

.form-label {
    font-weight: 600;
}

.form-control {
    min-height: 44px;
}

.btn-simpan {
    min-height: 44px;
    font-weight: 600;
}

/* INFO JAM */

.info-jam {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px;
    height: 100%;
}

.info-jam .jam {
    font-size: 19px;
    font-weight: bold;
    color: var(--primary);
    overflow-wrap: anywhere;
}

/* GRAFIK */

.grafik-container {
    position: relative;
    width: 100%;
    height: 350px;
}

/* RESPONSIVE TABLET */

@media (max-width: 991.98px) {
    .sidebar {
        transform: translateX(-100%);
    }

    .sidebar.show {
        transform: translateX(0);
    }

    .main-content {
        margin-left: 0;
        padding: 20px;
    }

    .menu-toggle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
}

/* RESPONSIVE HP */

@media (max-width: 575.98px) {
    .main-content {
        padding: 12px;
    }

    .topbar {
        padding: 15px;
        margin-bottom: 16px;
        align-items: flex-start;
    }

    .topbar h4 {
        font-size: 18px;
    }

    .topbar .tanggal {
        width: 100%;
        text-align: left !important;
        padding-left: 56px;
    }

    .stat-card {
        min-height: 105px;
    }

    .stat-card .angka {
        font-size: 25px;
    }

    .stat-card .ikon {
        font-size: 28px;
    }

    .panel {
        padding: 16px;
        margin-bottom: 16px;
        border-radius: 10px;
    }

    .panel h5 {
        font-size: 17px;
    }

    .info-jam {
        padding: 11px;
    }

    .info-jam .jam {
        font-size: 17px;
    }

    .grafik-container {
        height: 280px;
    }

    .btn-simpan {
        width: 100%;
    }
}

/* PRINT */

@media print {
    .sidebar,
    .sidebar-overlay,
    .no-print,
    .menu-toggle {
        display: none !important;
    }

    .main-content {
        margin: 0;
        padding: 0;
    }

    body {
        background: white;
    }

    .panel,
    .stat-card,
    .topbar {
        box-shadow: none;
    }
}
</style>

</head>

<body>

<!-- OVERLAY SIDEBAR HP -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="tutupSidebar()"></div>

<!-- SIDEBAR -->
<div class="sidebar no-print" id="sidebar">

    <h5>SMPN 01 TERIAK</h5>
    <span class="subjudul">Sistem Informasi Absensi Siswa QR Code</span>

    <a href="dashboard.php" class="active">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>

    <a href="user.php">
        <i class="bi bi-people"></i> Data User
    </a>

    <a href="siswa.php">
        <i class="bi bi-person-vcard"></i> Data Siswa
    </a>

    <a href="guru.php">
        <i class="bi bi-person-workspace"></i> Data Guru
    </a>

    <a href="kelas.php">
        <i class="bi bi-building"></i> Data Kelas
    </a>

    <a href="barcode.php">
        <i class="bi bi-qr-code"></i> Barcode / QR Code
    </a>

    <a href="laporan.php">
        <i class="bi bi-file-earmark-bar-graph"></i> Laporan Absensi
    </a>

    <hr>

    <a href="../logout.php"
       onclick="return confirm('Apakah Anda yakin ingin keluar?');">
        <i class="bi bi-box-arrow-right"></i> Logout
    </a>

</div>

<!-- KONTEN UTAMA -->
<div class="main-content">

    <!-- TOPBAR -->
    <div class="topbar">

        <div class="d-flex align-items-center gap-3">

            <button type="button"
                    class="menu-toggle"
                    onclick="toggleSidebar()"
                    aria-label="Buka menu navigasi">
                <i class="bi bi-list"></i>
            </button>

            <div>
                <h4>Dashboard Administrator</h4>
                <small class="text-muted">
                    Selamat datang, <?= e($nama_admin); ?>
                </small>
            </div>

        </div>

        <div class="text-end tanggal">
            <div class="fw-bold">
                <i class="bi bi-calendar-event"></i>
                <?= e($hari_ini); ?>, <?= date('d-m-Y'); ?>
            </div>

            <small class="text-muted">
                <i class="bi bi-clock"></i>
                <span id="jam-sekarang"><?= date('H:i:s'); ?></span> WIB
            </small>
        </div>

    </div>

    <!-- STATISTIK UMUM -->
    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-4">
            <div class="card stat-card bg-primary">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div>Total Siswa</div>
                        <div class="angka"><?= $total_siswa; ?></div>
                    </div>
                    <i class="bi bi-people-fill ikon"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-4">
            <div class="card stat-card bg-success">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div>Total Guru</div>
                        <div class="angka"><?= $total_guru; ?></div>
                    </div>
                    <i class="bi bi-person-workspace ikon"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-4">
            <div class="card stat-card bg-info">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div>Total Kelas</div>
                        <div class="angka"><?= $total_kelas; ?></div>
                    </div>
                    <i class="bi bi-building ikon"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- STATISTIK ABSENSI -->
    <h5 class="mb-3 fw-bold">Statistik Absensi Hari Ini</h5>

    <div class="row g-3 mb-4">

        <div class="col-6 col-lg">
            <div class="card stat-card bg-success">
                <div class="card-body">
                    <div>Hadir</div>
                    <div class="angka"><?= $total_hadir; ?></div>
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card stat-card bg-warning text-dark">
                <div class="card-body">
                    <div>Terlambat</div>
                    <div class="angka"><?= $total_terlambat; ?></div>
                    <i class="bi bi-clock-history"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card stat-card bg-info">
                <div class="card-body">
                    <div>Izin</div>
                    <div class="angka"><?= $total_izin; ?></div>
                    <i class="bi bi-envelope-paper"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card stat-card bg-secondary">
                <div class="card-body">
                    <div>Sakit</div>
                    <div class="angka"><?= $total_sakit; ?></div>
                    <i class="bi bi-heart-pulse"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg">
            <div class="card stat-card bg-danger">
                <div class="card-body">
                    <div>Alpa</div>
                    <div class="angka"><?= $total_alpa; ?></div>
                    <i class="bi bi-x-circle-fill"></i>
                </div>
            </div>
        </div>

    </div>

    <!-- PENGATURAN JAM -->
    <div class="panel" id="pengaturan-jam">

        <h5>
            <i class="bi bi-clock-fill text-primary"></i>
            Pengaturan Jam Absensi
        </h5>

        <p class="text-muted">
            Atur jadwal masuk, batas terlambat, dan jam pulang siswa.
        </p>

        <?php if ($pesan_jam !== ''): ?>
            <div class="alert alert-<?= e($jenis_pesan); ?> alert-dismissible fade show">
                <?= e($pesan_jam); ?>
                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="dashboard.php#pengaturan-jam">

            <div class="row g-3">

                <div class="col-12 col-md-6">
                    <label for="mulai_masuk" class="form-label">
                        Jam Mulai Masuk
                    </label>
                    <input type="time"
                           class="form-control"
                           id="mulai_masuk"
                           name="mulai_masuk"
                           value="<?= jam_input($pengaturan['mulai_masuk']); ?>"
                           required>
                </div>

                <div class="col-12 col-md-6">
                    <label for="batas_terlambat" class="form-label">
                        Batas Jam Terlambat
                    </label>
                    <input type="time"
                           class="form-control"
                           id="batas_terlambat"
                           name="batas_terlambat"
                           value="<?= jam_input($pengaturan['batas_terlambat']); ?>"
                           required>
                </div>

                <div class="col-12 col-md-6">
                    <label for="pulang_senin_kamis" class="form-label">
                        Jam Pulang Senin–Kamis
                    </label>
                    <input type="time"
                           class="form-control"
                           id="pulang_senin_kamis"
                           name="pulang_senin_kamis"
                           value="<?= jam_input($pengaturan['pulang_senin_kamis']); ?>"
                           required>
                </div>

                <div class="col-12 col-md-6">
                    <label for="pulang_jumat" class="form-label">
                        Jam Pulang Jumat
                    </label>
                    <input type="time"
                           class="form-control"
                           id="pulang_jumat"
                           name="pulang_jumat"
                           value="<?= jam_input($pengaturan['pulang_jumat']); ?>"
                           required>
                </div>

                <div class="col-12">
                    <button type="submit"
                            name="simpan_pengaturan"
                            value="1"
                            class="btn btn-primary btn-simpan">
                        <i class="bi bi-save"></i>
                        Simpan Pengaturan Jam
                    </button>
                </div>

            </div>
        </form>

        <hr class="my-4">

        <h6 class="fw-bold mb-3">Pengaturan Jam Tersimpan</h6>

        <div class="row g-3">

            <div class="col-6 col-lg-3">
                <div class="info-jam">
                    <small class="text-muted">Mulai Masuk</small>
                    <div class="jam"><?= jam_input($pengaturan['mulai_masuk']); ?></div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="info-jam">
                    <small class="text-muted">Batas Terlambat</small>
                    <div class="jam"><?= jam_input($pengaturan['batas_terlambat']); ?></div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="info-jam">
                    <small class="text-muted">Pulang Senin–Kamis</small>
                    <div class="jam"><?= jam_input($pengaturan['pulang_senin_kamis']); ?></div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="info-jam">
                    <small class="text-muted">Pulang Jumat</small>
                    <div class="jam"><?= jam_input($pengaturan['pulang_jumat']); ?></div>
                </div>
            </div>

        </div>

    </div>

    <!-- GRAFIK -->
    <div class="panel">

        <h5>
            <i class="bi bi-bar-chart-line text-primary"></i>
            Grafik Absensi Hari Ini
        </h5>

        <p class="text-muted">
            Rekap jumlah siswa berdasarkan status absensi tanggal
            <?= date('d-m-Y'); ?>.
        </p>

        <div class="grafik-container">
            <canvas id="grafikAbsensi"></canvas>
        </div>

    </div>

    <div class="text-center text-muted py-3">
        <small>
            &copy; <?= date('Y'); ?> SMPN 01 Teriak -
            Sistem Informasi Absensi Siswa QR Code
        </small>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

/* ========================= SIDEBAR RESPONSIVE ========================= */

const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');

function toggleSidebar() {
    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
}

function tutupSidebar() {
    sidebar.classList.remove('show');
    overlay.classList.remove('show');
}

/* Tutup menu setelah memilih halaman di HP */
document.querySelectorAll('.sidebar a').forEach(function(link) {
    link.addEventListener('click', function() {
        if (window.innerWidth < 992) {
            tutupSidebar();
        }
    });
});

/* ========================= JAM DIGITAL ========================= */

function perbaruiJam() {
    const sekarang = new Date();

    const jam = sekarang.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
        timeZone: 'Asia/Jakarta'
    });

    document.getElementById('jam-sekarang').textContent = jam;
}

perbaruiJam();
setInterval(perbaruiJam, 1000);

/* ========================= GRAFIK ABSENSI ========================= */

const canvasGrafik = document.getElementById('grafikAbsensi');

const labelGrafik = <?= json_encode(
    $label_grafik,
    JSON_UNESCAPED_UNICODE
); ?>;

const nilaiGrafik = <?= json_encode(
    $data_grafik,
    JSON_NUMERIC_CHECK
); ?>;

if (canvasGrafik) {

    new Chart(canvasGrafik, {
        type: 'bar',

        data: {
            labels: labelGrafik,

            datasets: [{
                label: 'Jumlah Siswa',
                data: nilaiGrafik,

                backgroundColor: [
                    '#198754',
                    '#ffc107',
                    '#0dcaf0',
                    '#6c757d',
                    '#dc3545'
                ],

                borderColor: [
                    '#146c43',
                    '#d39e00',
                    '#087990',
                    '#565e64',
                    '#b02a37'
                ],

                borderWidth: 1,
                borderRadius: 6,
                maxBarThickness: 75
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            interaction: {
                intersect: false,
                mode: 'index'
            },

            plugins: {
                title: {
                    display: true,
                    text: 'Jumlah Absensi Siswa Hari Ini'
                },

                legend: {
                    display: false
                },

                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y + ' siswa';
                        }
                    }
                }
            },

            scales: {
                y: {
                    beginAtZero: true,

                    ticks: {
                        precision: 0,
                        stepSize: 1
                    },

                    title: {
                        display: true,
                        text: 'Jumlah Siswa'
                    }
                },

                x: {
                    title: {
                        display: true,
                        text: 'Status Absensi'
                    }
                }
            }
        }
    });
}

</script>

</body>
</html>
