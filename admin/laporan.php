
<?php
session_start();
include '../config/koneksi.php';

/* ==========================================================
   CEK LOGIN ADMIN
========================================================== */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

/* ==========================================================
   FUNGSI OUTPUT
========================================================== */
function e($value) {
    return htmlspecialchars((string)($value ?? '-'), ENT_QUOTES, 'UTF-8');
}

/* ==========================================================
   FILTER LAPORAN
========================================================== */
$tanggal = trim($_GET['tanggal'] ?? '');
$id_kelas = trim($_GET['kelas'] ?? '');
$bulan = trim($_GET['bulan'] ?? date('m'));
$tahun = trim($_GET['tahun'] ?? date('Y'));

// Validasi tanggal
if ($tanggal !== '') {
    $dateObj = DateTime::createFromFormat('Y-m-d', $tanggal);

    if (!$dateObj || $dateObj->format('Y-m-d') !== $tanggal) {
        $tanggal = '';
    }
}

// Validasi kelas
if ($id_kelas !== '' && !ctype_digit($id_kelas)) {
    $id_kelas = '';
}

// Validasi bulan
if (!preg_match('/^(0[1-9]|1[0-2])$/', $bulan)) {
    $bulan = date('m');
}

// Validasi tahun
if (!preg_match('/^\d{4}$/', $tahun)) {
    $tahun = date('Y');
}

$filterBulan = (int)$bulan;
$filterTahun = (int)$tahun;
$filterKelas = ($id_kelas !== '') ? (int)$id_kelas : 0;

/* ==========================================================
   KONDISI FILTER LAPORAN HARIAN
========================================================== */
$where = "";
if ($tanggal !== '') {
    $tanggalSQL = mysqli_real_escape_string($conn, $tanggal);
    $where .= " AND a.tanggal = '$tanggalSQL'";
}

if ($filterKelas > 0) {
    $where .= " AND a.id_kelas = $filterKelas";
}

/* ==========================================================
   DATA LAPORAN HARIAN
========================================================== */
$query = mysqli_query($conn, "
    SELECT
        a.*,
        s.nis,
        s.nama_siswa,
        k.nama_kelas
    FROM absensi a
    LEFT JOIN siswa s ON a.id_siswa = s.id
    LEFT JOIN kelas k ON a.id_kelas = k.id
    WHERE 1=1 $where
    ORDER BY a.tanggal DESC, s.nama_siswa ASC
");

if (!$query) {
    die("Gagal mengambil laporan: " . e(mysqli_error($conn)));
}

/* ==========================================================
   KONDISI FILTER REKAP BULANAN
========================================================== */
$whereRekap = "
    MONTH(a.tanggal) = $filterBulan
    AND YEAR(a.tanggal) = $filterTahun
";

/* ==========================================================
   REKAP ABSENSI PER SISWA PER BULAN
========================================================== */
$sqlRekap = "
    SELECT
        s.id,
        s.nis,
        s.nama_siswa,
        k.nama_kelas,

        COUNT(DISTINCT CASE
            WHEN a.status = 'Hadir' THEN a.tanggal
        END) AS hadir,

        COUNT(DISTINCT CASE
            WHEN a.status = 'Terlambat' THEN a.tanggal
        END) AS terlambat,

        COUNT(DISTINCT CASE
            WHEN a.status = 'Izin' THEN a.tanggal
        END) AS izin,

        COUNT(DISTINCT CASE
            WHEN a.status = 'Sakit' THEN a.tanggal
        END) AS sakit,

        COUNT(DISTINCT CASE
            WHEN a.status = 'Alpa' THEN a.tanggal
        END) AS alpa

    FROM siswa s

    LEFT JOIN kelas k ON s.id_kelas = k.id

    LEFT JOIN absensi a
        ON a.id_siswa = s.id
        AND MONTH(a.tanggal) = $filterBulan
        AND YEAR(a.tanggal) = $filterTahun

    " . ($filterKelas > 0 ? "WHERE s.id_kelas = $filterKelas" : "") . "

    GROUP BY
        s.id,
        s.nis,
        s.nama_siswa,
        k.nama_kelas

    ORDER BY k.nama_kelas ASC, s.nama_siswa ASC
";

$queryRekap = mysqli_query($conn, $sqlRekap);

if (!$queryRekap) {
    die("Gagal mengambil rekap bulanan: " . e(mysqli_error($conn)));
}

/* ==========================================================
   TOTAL REKAP BULANAN
========================================================== */
$totalHadir = 0;
$totalTerlambat = 0;
$totalIzin = 0;
$totalSakit = 0;
$totalAlpa = 0;

$dataRekap = [];

while ($r = mysqli_fetch_assoc($queryRekap)) {
    $totalHadir += (int)$r['hadir'];
    $totalTerlambat += (int)$r['terlambat'];
    $totalIzin += (int)$r['izin'];
    $totalSakit += (int)$r['sakit'];
    $totalAlpa += (int)$r['alpa'];

    $dataRekap[] = $r;
}

/* ==========================================================
   NAMA BULAN
========================================================== */
$namaBulan = [
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
];

/* ==========================================================
   DATA KELAS
========================================================== */
$kelasQuery = mysqli_query(
    $conn,
    "SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC"
);

if (!$kelasQuery) {
    die("Gagal mengambil data kelas: " . e(mysqli_error($conn)));
}

$dataKelas = [];
while ($k = mysqli_fetch_assoc($kelasQuery)) {
    $dataKelas[] = $k;
}

/* ==========================================================
   TOTAL KESELURUHAN
========================================================== */
$totalSeluruh =
    $totalHadir +
    $totalTerlambat +
    $totalIzin +
    $totalSakit +
    $totalAlpa;

?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Laporan Absensi Siswa - SMPN 01 Teriak</title>

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet"
href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

/* ==========================================================
   DASAR
========================================================== */
body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
    color: #333;
}

.container-fluid {
    padding-left: 24px;
    padding-right: 24px;
}

.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.05);
    overflow: hidden;
}

.card-header {
    padding: 15px 18px;
}

.table th,
.table td {
    vertical-align: middle;
    white-space: nowrap;
}

.table thead th {
    font-size: 13px;
}

.table tbody td {
    font-size: 13px;
}

/* ==========================================================
   HEADER
========================================================== */
.header-page {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.header-page h3 {
    font-weight: 700;
    margin: 0;
    color: #173b70;
}

.header-action {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

/* ==========================================================
   FILTER
========================================================== */
.filter-card .card-body {
    padding: 20px;
}

.form-label {
    font-weight: 600;
    font-size: 13px;
}

.form-control,
.form-select {
    min-height: 42px;
    font-size: 14px;
}

/* ==========================================================
   TOMBOL
========================================================== */
.btn {
    border-radius: 7px;
}

.btn-action {
    min-height: 40px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

/* ==========================================================
   KARTU STATISTIK
========================================================== */
.stat-card {
    border-radius: 10px;
    color: white;
    min-height: 105px;
}

.stat-card .card-body {
    padding: 15px;
}

.stat-card h3 {
    font-size: 25px;
    font-weight: bold;
    margin-bottom: 3px;
}

.stat-card p {
    font-size: 13px;
    margin: 0;
}

.stat-icon {
    font-size: 25px;
    opacity: .8;
}

/* ==========================================================
   TABEL
========================================================== */
.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

#laporan,
#tabel-rekap {
    width: 100% !important;
}

.judul-print {
    display: none;
}

/* ==========================================================
   RESPONSIVE TABLET
========================================================== */
@media (max-width: 992px) {

    .container-fluid {
        padding-left: 16px;
        padding-right: 16px;
    }

    .stat-card h3 {
        font-size: 22px;
    }
}

/* ==========================================================
   RESPONSIVE HP
========================================================== */
@media (max-width: 576px) {

    body {
        font-size: 13px;
    }

    .container-fluid {
        padding: 12px;
        margin-top: 10px !important;
    }

    .header-page {
        align-items: stretch;
    }

    .header-page h3 {
        font-size: 20px;
    }

    .header-action {
        display: grid;
        grid-template-columns: 1fr 1fr;
        width: 100%;
    }

    .header-action .btn {
        width: 100%;
        font-size: 12px;
        padding: 9px 5px;
    }

    .filter-card .card-body {
        padding: 14px;
    }

    .filter-card .card-header {
        font-size: 14px;
    }

    .filter-actions {
        display: grid !important;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .filter-actions .btn {
        width: 100%;
        margin: 0 !important;
    }

    .stat-card {
        min-height: 85px;
    }

    .stat-card .card-body {
        padding: 10px;
    }

    .stat-card h3 {
        font-size: 20px;
    }

    .stat-card p {
        font-size: 11px;
    }

    .stat-icon {
        font-size: 19px;
    }

    .card-header h5 {
        font-size: 15px;
    }

    .table th,
    .table td {
        font-size: 12px;
        padding: 7px;
    }

    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_length {
        text-align: left !important;
        margin-bottom: 10px;
    }

    .dataTables_wrapper .dataTables_filter input {
        width: 100%;
        margin-left: 0 !important;
    }

    .dataTables_wrapper .dataTables_filter label {
        display: block;
    }
}

/* ==========================================================
   CETAK
========================================================== */
@media print {

    @page {
        size: A4 landscape;
        margin: 10mm;
    }

    body {
        background: white !important;
        color: black !important;
        font-family: Arial, sans-serif;
    }

    .container-fluid {
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .no-print,
    .dataTables_length,
    .dataTables_filter,
    .dataTables_info,
    .dataTables_paginate {
        display: none !important;
    }

    .card {
        box-shadow: none !important;
        border: none !important;
        overflow: visible !important;
    }

    .card-header {
        background: white !important;
        color: black !important;
        border-bottom: 1px solid #333 !important;
        padding: 8px 0 !important;
    }

    .card-header h5 {
        font-size: 14px !important;
        font-weight: bold;
    }

    .card-body {
        padding: 8px 0 !important;
    }

    .judul-print {
        display: block !important;
    }

    .table-responsive {
        overflow: visible !important;
    }

    .table {
        width: 100% !important;
        font-size: 9px !important;
        border-collapse: collapse !important;
    }

    .table th,
    .table td {
        font-size: 9px !important;
        padding: 4px !important;
        white-space: normal !important;
        color: black !important;
        border: 1px solid #777 !important;
    }

    .table thead th {
        background: #e9ecef !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .badge {
        border: none !important;
        color: black !important;
        background: transparent !important;
        font-weight: normal !important;
    }

    #rekap-bulanan {
        page-break-after: always;
    }

    #laporan-harian {
        page-break-before: always;
    }

    .stat-card {
        min-height: auto !important;
        border: 1px solid #777 !important;
        color: black !important;
        background: white !important;
    }

    .stat-card h3,
    .stat-card p {
        color: black !important;
    }

    .stat-icon {
        display: none !important;
    }

    tr {
        break-inside: avoid !important;
        page-break-inside: avoid !important;
    }
}

</style>

</head>

<body>

<div class="container-fluid mt-4">

<!-- ======================================================
     HEADER
====================================================== -->
<div class="header-page mb-4 no-print">

    <h3>
        <i class="fa fa-file-alt text-primary"></i>
        Laporan Absensi Siswa
    </h3>

    <div class="header-action">

        <a href="dashboard.php" class="btn btn-secondary btn-action">
            <i class="fas fa-home"></i>
            Dashboard
        </a>

        <a href="../logout.php" class="btn btn-danger btn-action">
            <i class="fas fa-sign-out-alt"></i>
            Logout
        </a>

    </div>

</div>

<!-- ======================================================
     FILTER LAPORAN
====================================================== -->
<div class="card mb-4 no-print filter-card">

    <div class="card-header bg-primary text-white">
        <i class="fas fa-filter"></i>
        Filter Laporan
    </div>

    <div class="card-body">

        <form method="GET">

            <div class="row g-3">

                <div class="col-12 col-sm-6 col-lg-3">

                    <label class="form-label">Tanggal Harian</label>

                    <input
                        type="date"
                        name="tanggal"
                        value="<?= e($tanggal) ?>"
                        class="form-control"
                    >

                    <small class="text-muted">
                        Kosongkan untuk semua tanggal.
                    </small>

                </div>

                <div class="col-12 col-sm-6 col-lg-2">

                    <label class="form-label">Bulan Rekap</label>

                    <select name="bulan" class="form-select">

                        <?php foreach ($namaBulan as $nomor => $nama): ?>

                            <option
                                value="<?= e($nomor) ?>"
                                <?= ($bulan == $nomor) ? 'selected' : '' ?>
                            >
                                <?= e($nama) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-12 col-sm-6 col-lg-2">

                    <label class="form-label">Tahun Rekap</label>

                    <select name="tahun" class="form-select">

                        <?php
                        $tahunSekarang = (int)date('Y');

                        for ($i = $tahunSekarang - 5; $i <= $tahunSekarang + 1; $i++):
                        ?>

                            <option
                                value="<?= $i ?>"
                                <?= ((int)$tahun === $i) ? 'selected' : '' ?>
                            >
                                <?= $i ?>
                            </option>

                        <?php endfor; ?>

                    </select>

                </div>

                <div class="col-12 col-sm-6 col-lg-2">

                    <label class="form-label">Kelas</label>

                    <select name="kelas" class="form-select">

                        <option value="">Semua Kelas</option>

                        <?php foreach ($dataKelas as $k): ?>

                            <option
                                value="<?= (int)$k['id'] ?>"
                                <?= ($id_kelas == $k['id']) ? 'selected' : '' ?>
                            >
                                <?= e($k['nama_kelas']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-12 col-lg-3 d-flex align-items-end">

                    <div class="filter-actions d-flex gap-2 w-100">

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            Filter
                        </button>

                        <a href="laporan.php" class="btn btn-warning">
                            <i class="fas fa-sync-alt"></i>
                            Reset
                        </a>

                    </div>

                </div>

            </div>

        </form>

    </div>

</div>

<!-- ======================================================
     TOMBOL EXPORT DAN PRINT
====================================================== -->
<div class="mb-3 no-print d-flex flex-wrap gap-2">

    <a
        href="export_excel.php?tanggal=<?= urlencode($tanggal) ?>&kelas=<?= urlencode($id_kelas) ?>"
        class="btn btn-success btn-action"
    >
        <i class="fa fa-file-excel"></i>
        Export Excel Harian
    </a>

    <button
        type="button"
        onclick="window.print()"
        class="btn btn-primary btn-action"
    >
        <i class="fa fa-print"></i>
        Print Laporan
    </button>

</div>

<!-- ======================================================
     REKAP BULANAN
====================================================== -->
<div class="card mb-4" id="rekap-bulanan">

    <div class="card-header bg-dark text-white">

        <h5 class="mb-0">
            <i class="fas fa-calendar-alt"></i>
            Rekap Absensi Bulanan
        </h5>

    </div>

    <div class="card-body">

        <div class="text-center mb-3">

            <h5 class="fw-bold judul-print">
                SMPN 01 TERIAK
            </h5>

            <h5 class="fw-bold">
                REKAP ABSENSI SISWA
            </h5>

            <h6>
                Bulan <?= e($namaBulan[$bulan]) ?> <?= e($tahun) ?>
            </h6>

            <?php if ($filterKelas > 0): ?>
                <?php
                $namaKelasFilter = '-';
                foreach ($dataKelas as $k) {
                    if ((int)$k['id'] === $filterKelas) {
                        $namaKelasFilter = $k['nama_kelas'];
                        break;
                    }
                }
                ?>
                <div>
                    Kelas: <?= e($namaKelasFilter) ?>
                </div>
            <?php else: ?>
                <div>Semua Kelas</div>
            <?php endif; ?>

        </div>

        <!-- KARTU TOTAL -->
        <div class="row g-2 mb-4">

            <div class="col-6 col-md-4 col-xl">
                <div class="card stat-card bg-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3><?= $totalHadir ?></h3>
                                <p>Hadir</p>
                            </div>
                            <i class="fas fa-check-circle stat-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl">
                <div class="card stat-card bg-warning text-dark">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3><?= $totalTerlambat ?></h3>
                                <p>Terlambat</p>
                            </div>
                            <i class="fas fa-clock stat-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl">
                <div class="card stat-card bg-info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3><?= $totalIzin ?></h3>
                                <p>Izin</p>
                            </div>
                            <i class="fas fa-envelope stat-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl">
                <div class="card stat-card bg-secondary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3><?= $totalSakit ?></h3>
                                <p>Sakit</p>
                            </div>
                            <i class="fas fa-medkit stat-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl">
                <div class="card stat-card bg-danger">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h3><?= $totalAlpa ?></h3>
                                <p>Alpa</p>
                            </div>
                            <i class="fas fa-times-circle stat-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- TABEL REKAP -->
        <div class="table-responsive">

            <table id="tabel-rekap" class="table table-bordered table-striped">

                <thead class="table-primary text-center">

                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Kelas</th>
                        <th>Hadir</th>
                        <th>Terlambat</th>
                        <th>Izin</th>
                        <th>Sakit</th>
                        <th>Alpa</th>
                        <th>Total</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($dataRekap) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($dataRekap as $r): ?>

                        <?php
                        $totalSiswa =
                            (int)$r['hadir'] +
                            (int)$r['terlambat'] +
                            (int)$r['izin'] +
                            (int)$r['sakit'] +
                            (int)$r['alpa'];
                        ?>

                        <tr>

                            <td class="text-center"><?= $no++ ?></td>

                            <td><?= e($r['nis']) ?></td>

                            <td><?= e($r['nama_siswa']) ?></td>

                            <td class="text-center"><?= e($r['nama_kelas']) ?></td>

                            <td class="text-center"><?= (int)$r['hadir'] ?></td>

                            <td class="text-center"><?= (int)$r['terlambat'] ?></td>

                            <td class="text-center"><?= (int)$r['izin'] ?></td>

                            <td class="text-center"><?= (int)$r['sakit'] ?></td>

                            <td class="text-center"><?= (int)$r['alpa'] ?></td>

                            <td class="text-center fw-bold"><?= $totalSiswa ?></td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="text-center">
                            Tidak ada data siswa.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

                <tfoot class="table-secondary fw-bold">

                    <tr>
                        <td colspan="4" class="text-center">TOTAL</td>
                        <td class="text-center"><?= $totalHadir ?></td>
                        <td class="text-center"><?= $totalTerlambat ?></td>
                        <td class="text-center"><?= $totalIzin ?></td>
                        <td class="text-center"><?= $totalSakit ?></td>
                        <td class="text-center"><?= $totalAlpa ?></td>
                        <td class="text-center"><?= $totalSeluruh ?></td>
                    </tr>

                </tfoot>

            </table>

        </div>

        <small class="text-muted">
            Rekap dihitung berdasarkan catatan absensi yang tersimpan pada bulan dan tahun yang dipilih.
        </small>

    </div>

</div>

<!-- ======================================================
     LAPORAN ABSENSI HARIAN
====================================================== -->
<div class="card mb-4" id="laporan-harian">

    <div class="card-header bg-primary text-white">

        <h5 class="mb-0">
            <i class="fas fa-list"></i>
            Detail Laporan Absensi Harian
        </h5>

    </div>

    <div class="card-body">

        <div class="text-center mb-3 judul-print">
            <h5 class="fw-bold">SMPN 01 TERIAK</h5>
            <h6>DETAIL LAPORAN ABSENSI SISWA</h6>

            <?php if ($tanggal !== ''): ?>
                <p>Tanggal: <?= date('d-m-Y', strtotime($tanggal)) ?></p>
            <?php else: ?>
                <p>Seluruh Tanggal</p>
            <?php endif; ?>
        </div>

        <div class="table-responsive">

            <table id="laporan" class="table table-bordered table-striped">

                <thead class="table-primary">

                    <tr>
                        <th>No</th>
                        <th>Hari</th>
                        <th>Tanggal</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Kelas</th>
                        <th>Jam Masuk</th>
                        <th>Jam Pulang</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>

                </thead>

                <tbody>

                <?php
                $no = 1;

                $hari = [
                    'Sunday' => 'Minggu',
                    'Monday' => 'Senin',
                    'Tuesday' => 'Selasa',
                    'Wednesday' => 'Rabu',
                    'Thursday' => 'Kamis',
                    'Friday' => 'Jumat',
                    'Saturday' => 'Sabtu'
                ];

                while ($d = mysqli_fetch_assoc($query)):
                    $tanggalAbsensi = $d['tanggal'] ?? '';
                    $hariAbsensi = $tanggalAbsensi
                        ? ($hari[date('l', strtotime($tanggalAbsensi))] ?? '-')
                        : '-';
                ?>

                    <tr>

                        <td><?= $no++ ?></td>

                        <td><?= e($hariAbsensi) ?></td>

                        <td>
                            <?= $tanggalAbsensi
                                ? date('d-m-Y', strtotime($tanggalAbsensi))
                                : '-' ?>
                        </td>

                        <td><?= e($d['nis']) ?></td>

                        <td><?= e($d['nama_siswa']) ?></td>

                        <td><?= e($d['nama_kelas']) ?></td>

                        <td><?= e($d['jam_masuk']) ?></td>

                        <td><?= e($d['jam_pulang']) ?></td>

                        <td>

                            <?php
                            $status = $d['status'] ?? '';

                            $badgeClass = 'bg-dark';

                            if ($status === 'Hadir') {
                                $badgeClass = 'bg-success';
                            } elseif ($status === 'Terlambat') {
                                $badgeClass = 'bg-warning text-dark';
                            } elseif ($status === 'Izin') {
                                $badgeClass = 'bg-info';
                            } elseif ($status === 'Sakit') {
                                $badgeClass = 'bg-secondary';
                            } elseif ($status === 'Alpa') {
                                $badgeClass = 'bg-danger';
                            }
                            ?>

                            <span class="badge <?= $badgeClass ?>">
                                <?= e($status) ?>
                            </span>

                        </td>

                        <td><?= e($d['keterangan']) ?></td>

                    </tr>

                <?php endwhile; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</div>

<!-- ======================================================
     JAVASCRIPT
====================================================== -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {

    $('#laporan').DataTable({
        pageLength: 10,
        order: [[2, 'desc']],
        scrollX: true,
        autoWidth: false,
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            zeroRecords: "Data tidak ditemukan",
            emptyTable: "Belum ada data absensi",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"
            }
        }
    });

});
</script>

</body>
</html>
