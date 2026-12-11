
<?php
session_start();
include '../config/koneksi.php';

/* ==========================================================
   CEK LOGIN GURU
========================================================== */
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

/* ==========================================================
   AMBIL DATA GURU
========================================================== */
$id_guru = $_SESSION['id_guru'] ?? 0;

$queryGuru = mysqli_query(
    $conn,
    "SELECT g.*, k.nama_kelas
     FROM guru g
     LEFT JOIN kelas k ON g.id_kelas = k.id
     WHERE g.id_guru='$id_guru'
     LIMIT 1"
);

$guru = mysqli_fetch_assoc($queryGuru);

if (!$guru) {
    die("Data guru tidak ditemukan. ID Guru Session: " . htmlspecialchars((string)$id_guru));
}

$id_kelas = (int) $guru['id_kelas'];
$tanggal = date('Y-m-d');

/* ==========================================================
   TOTAL SISWA DALAM KELAS
========================================================== */
$queryTotal = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM siswa
     WHERE id_kelas='$id_kelas'"
);

$dataTotal = mysqli_fetch_assoc($queryTotal);
$total_siswa = (int) ($dataTotal['total'] ?? 0);

/* ==========================================================
   STATISTIK ABSENSI HARI INI
========================================================== */
$queryStatistik = mysqli_query(
    $conn,
    "SELECT
        COUNT(DISTINCT CASE
            WHEN status='Hadir' THEN id_siswa
        END) AS hadir,

        COUNT(DISTINCT CASE
            WHEN status='Terlambat' THEN id_siswa
        END) AS terlambat,

        COUNT(DISTINCT CASE
            WHEN status='Izin' THEN id_siswa
        END) AS izin,

        COUNT(DISTINCT CASE
            WHEN status='Sakit' THEN id_siswa
        END) AS sakit,

        COUNT(DISTINCT CASE
            WHEN status='Alpa' THEN id_siswa
        END) AS alpa

     FROM absensi
     WHERE id_kelas='$id_kelas'
     AND tanggal='$tanggal'"
);

if (!$queryStatistik) {
    die("Gagal mengambil statistik: " . mysqli_error($conn));
}

$dataStatistik = mysqli_fetch_assoc($queryStatistik);

$hadir     = (int) ($dataStatistik['hadir'] ?? 0);
$terlambat = (int) ($dataStatistik['terlambat'] ?? 0);
$izin      = (int) ($dataStatistik['izin'] ?? 0);
$sakit     = (int) ($dataStatistik['sakit'] ?? 0);
$alpa      = (int) ($dataStatistik['alpa'] ?? 0);

/* ==========================================================
   ABSENSI TERBARU
========================================================== */
$absensi_terbaru = mysqli_query(
    $conn,
    "SELECT a.*, s.nama_siswa
     FROM absensi a
     LEFT JOIN siswa s ON a.id_siswa = s.id
     WHERE a.id_kelas='$id_kelas'
     ORDER BY a.id DESC
     LIMIT 10"
);

if (!$absensi_terbaru) {
    die("Gagal mengambil absensi terbaru: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Dashboard Guru</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    background: #f4f6f9;
    margin: 0;
    padding: 0;
    overflow-x: hidden;
}

/* NAVBAR */
.navbar {
    padding: 12px 18px;
}

.navbar-brand {
    font-weight: 600;
    font-size: 19px;
}

/* CONTAINER */
.main-container {
    width: 100%;
    padding: 0 20px;
    margin: 25px auto;
}

/* INFORMASI GURU */
.alert-primary {
    border: none;
    border-radius: 12px;
    padding: 20px;
}

.alert-primary h4 {
    font-weight: 600;
    margin-bottom: 8px;
}

/* KARTU STATISTIK */
.card-stat {
    border: none;
    border-radius: 15px;
    transition: 0.2s;
    height: 100%;
    overflow: hidden;
}

.card-stat:hover {
    transform: translateY(-3px);
}

.card-stat .card-body {
    padding: 20px 10px;
}

.icon-box {
    font-size: 35px;
    margin-bottom: 8px;
}

.card-stat h3 {
    font-weight: bold;
    font-size: 28px;
    margin-bottom: 5px;
}

/* MENU */
.menu-utama {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.menu-utama .btn {
    padding: 12px 18px;
    font-weight: 500;
    border-radius: 8px;
}

/* TABEL */
.card {
    border: none;
    border-radius: 12px;
    overflow: hidden;
}

.card-header {
    padding: 15px 20px;
}

.card-body {
    padding: 20px;
}

.table-responsive {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.table {
    margin-bottom: 0;
    min-width: 750px;
}

.table th,
.table td {
    vertical-align: middle;
    white-space: nowrap;
    padding: 11px 12px;
}

.table thead th {
    font-weight: 600;
}

/* TABLET */
@media (max-width: 991.98px) {

    .main-container {
        padding: 0 15px;
        margin-top: 20px;
    }

    .card-stat .card-body {
        padding: 17px 8px;
    }

    .icon-box {
        font-size: 30px;
    }

    .card-stat h3 {
        font-size: 25px;
    }

    .menu-utama .btn {
        font-size: 14px;
    }
}

/* HP */
@media (max-width: 767.98px) {

    .navbar {
        padding: 11px 12px;
    }

    .navbar-brand {
        font-size: 16px;
    }

    .navbar .btn {
        font-size: 12px;
        padding: 6px 10px;
    }

    .main-container {
        padding: 0 12px;
        margin-top: 15px;
    }

    .alert-primary {
        padding: 15px;
        margin-bottom: 15px;
    }

    .alert-primary h4 {
        font-size: 18px;
        line-height: 1.5;
    }

    .alert-primary p {
        font-size: 14px;
    }

    .card-stat {
        border-radius: 12px;
    }

    .card-stat .card-body {
        padding: 15px 5px;
    }

    .icon-box {
        font-size: 25px;
        margin-bottom: 5px;
    }

    .card-stat h3 {
        font-size: 23px;
    }

    .card-stat .card-body {
        font-size: 13px;
    }

    .menu-utama {
        display: flex;
        flex-direction: column;
        width: 100%;
        gap: 9px;
    }

    .menu-utama .btn {
        width: 100%;
        text-align: left;
        font-size: 14px;
        padding: 12px 14px;
    }

    .card-header {
        padding: 13px 14px;
    }

    .card-header h5 {
        font-size: 16px;
    }

    .card-body {
        padding: 12px;
    }

    .table th,
    .table td {
        font-size: 12px;
        padding: 9px 10px;
    }

    hr.my-4 {
        margin-top: 20px !important;
        margin-bottom: 20px !important;
    }
}

/* HP KECIL */
@media (max-width: 380px) {

    .navbar-brand {
        font-size: 14px;
    }

    .navbar-brand i {
        margin-right: 3px;
    }

    .main-container {
        padding: 0 9px;
    }

    .card-stat h3 {
        font-size: 21px;
    }

    .icon-box {
        font-size: 23px;
    }

    .card-stat .card-body {
        font-size: 12px;
    }
}
</style>

</head>

<body>

<!-- ======================================================
     NAVBAR
====================================================== -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">

    <div class="container-fluid">

        <a class="navbar-brand" href="#">
            <i class="fas fa-school"></i>
            SMPN 01 TERIAK
        </a>

        <div class="d-flex">
            <a href="../logout.php" class="btn btn-danger btn-sm">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>

    </div>

</nav>

<div class="main-container">

    <!-- ==================================================
         INFORMASI GURU
    =================================================== -->
    <div class="row mb-4">

        <div class="col-12">

            <div class="alert alert-primary">

                <h4>
                    Selamat Datang,
                    <?= htmlspecialchars($guru['nama_guru'] ?? '-') ?>
                </h4>

                <p class="mb-0">
                    Wali/Pengajar Kelas:
                    <b><?= htmlspecialchars($guru['nama_kelas'] ?? '-') ?></b>
                </p>

            </div>

        </div>

    </div>

    <!-- ==================================================
         KARTU STATISTIK
    =================================================== -->
    <div class="row g-3">

        <!-- TOTAL SISWA -->
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card bg-primary text-white card-stat">
                <div class="card-body text-center">

                    <div class="icon-box">
                        <i class="fas fa-users"></i>
                    </div>

                    <h3><?= $total_siswa ?></h3>
                    Total Siswa

                </div>
            </div>
        </div>

        <!-- HADIR -->
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card bg-success text-white card-stat">
                <div class="card-body text-center">

                    <div class="icon-box">
                        <i class="fas fa-check-circle"></i>
                    </div>

                    <h3><?= $hadir ?></h3>
                    Hadir

                </div>
            </div>
        </div>

        <!-- TERLAMBAT -->
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card bg-warning text-dark card-stat">
                <div class="card-body text-center">

                    <div class="icon-box">
                        <i class="fas fa-clock"></i>
                    </div>

                    <h3><?= $terlambat ?></h3>
                    Terlambat

                </div>
            </div>
        </div>

        <!-- IZIN -->
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card bg-info text-white card-stat">
                <div class="card-body text-center">

                    <div class="icon-box">
                        <i class="fas fa-file-medical"></i>
                    </div>

                    <h3><?= $izin ?></h3>
                    Izin

                </div>
            </div>
        </div>

        <!-- SAKIT -->
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card bg-secondary text-white card-stat">
                <div class="card-body text-center">

                    <div class="icon-box">
                        <i class="fas fa-notes-medical"></i>
                    </div>

                    <h3><?= $sakit ?></h3>
                    Sakit

                </div>
            </div>
        </div>

        <!-- ALPA -->
        <div class="col-xl-2 col-md-4 col-6">
            <div class="card bg-danger text-white card-stat">
                <div class="card-body text-center">

                    <div class="icon-box">
                        <i class="fas fa-user-times"></i>
                    </div>

                    <h3><?= $alpa ?></h3>
                    Alpa

                </div>
            </div>
        </div>

    </div>

    <hr class="my-4">

    <!-- ==================================================
         MENU UTAMA
    =================================================== -->
    <div class="row mb-4">

        <div class="col-12">

            <div class="menu-utama">

                <a href="scan.php" class="btn btn-success btn-lg">
                    <i class="fas fa-qrcode"></i>
                    Scan QR Absensi
                </a>

                <a href="absensi.php" class="btn btn-warning btn-lg">
                    <i class="fas fa-clipboard-check"></i>
                    Pencatatan Ketidakhadiran
                </a>

                <a href="laporan.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-file-alt"></i>
                    Laporan Absensi
                </a>

            </div>

        </div>

    </div>

    <!-- ==================================================
         ABSENSI TERBARU
    =================================================== -->
    <div class="card shadow-sm">

        <div class="card-header bg-dark text-white">

            <h5 class="mb-0">
                <i class="fas fa-history"></i>
                Absensi Terbaru
            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-light">

                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Hari</th>
                            <th>Tanggal</th>
                            <th>Jam Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    $hari = [
                        'Sunday'    => 'Minggu',
                        'Monday'    => 'Senin',
                        'Tuesday'   => 'Selasa',
                        'Wednesday' => 'Rabu',
                        'Thursday'  => 'Kamis',
                        'Friday'    => 'Jumat',
                        'Saturday'  => 'Sabtu'
                    ];

                    if (mysqli_num_rows($absensi_terbaru) > 0) {

                        while ($row = mysqli_fetch_assoc($absensi_terbaru)) {

                            $namaHari = $hari[date('l', strtotime($row['tanggal']))] ?? '-';

                            $status = $row['status'];
                    ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>
                                <?= htmlspecialchars($row['nama_siswa'] ?? '-') ?>
                            </td>

                            <td><?= $namaHari ?></td>

                            <td>
                                <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['jam_masuk'] ?? '-') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['jam_pulang'] ?? '-') ?>
                            </td>

                            <td>

                                <?php
                                if ($status == 'Hadir') {
                                    echo "<span class='badge bg-success'>Hadir</span>";
                                } elseif ($status == 'Terlambat') {
                                    echo "<span class='badge bg-warning text-dark'>Terlambat</span>";
                                } elseif ($status == 'Izin') {
                                    echo "<span class='badge bg-info'>Izin</span>";
                                } elseif ($status == 'Sakit') {
                                    echo "<span class='badge bg-secondary'>Sakit</span>";
                                } elseif ($status == 'Alpa') {
                                    echo "<span class='badge bg-danger'>Alpa</span>";
                                } else {
                                    echo "<span class='badge bg-dark'>Tidak Diketahui</span>";
                                }
                                ?>

                            </td>

                        </tr>

                    <?php
                        }

                    } else {
                    ?>

                        <tr>
                            <td colspan="7" class="text-center">
                                Belum ada data absensi.
                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>
