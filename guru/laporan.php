
<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}

/* ==================================================
   DATA GURU DAN KELAS
================================================== */

$id_guru = (int) ($_SESSION['id_guru'] ?? 0);

$guru = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT * FROM guru WHERE id_guru='$id_guru' LIMIT 1"
    )
);

if (!$guru) {
    die("Data guru tidak ditemukan.");
}

$id_kelas = (int) $guru['id_kelas'];

/* ==================================================
   FILTER TANGGAL, BULAN, TAHUN
================================================== */

$tanggal = $_GET['tanggal'] ?? '';
$bulan   = $_GET['bulan'] ?? '';
$tahun   = $_GET['tahun'] ?? date('Y');

$where = " WHERE a.id_kelas='$id_kelas' ";

if ($tanggal != '') {
    $tanggal_sql = mysqli_real_escape_string($conn, $tanggal);
    $where .= " AND a.tanggal='$tanggal_sql'";
}

if ($bulan != '') {
    $bulan = (int) $bulan;

    if ($bulan >= 1 && $bulan <= 12) {
        $where .= " AND MONTH(a.tanggal)='$bulan'";
    }
}

if ($tahun != '') {
    $tahun = (int) $tahun;
    $where .= " AND YEAR(a.tanggal)='$tahun'";
}

/* ==================================================
   FILTER ABSENSI UNTUK REKAP PER SISWA
================================================== */

$filter_absensi = "";

if ($tanggal != '') {
    $tanggal_sql = mysqli_real_escape_string($conn, $tanggal);
    $filter_absensi .= " AND a.tanggal='$tanggal_sql'";
}

if ($bulan != '' && (int)$bulan >= 1 && (int)$bulan <= 12) {
    $filter_absensi .= " AND MONTH(a.tanggal)='" . (int)$bulan . "'";
}

if ($tahun != '') {
    $filter_absensi .= " AND YEAR(a.tanggal)='" . (int)$tahun . "'";
}

/* ==================================================
   AMBIL DATA LAPORAN ABSENSI
================================================== */

$query = mysqli_query(
    $conn,
    "SELECT
        a.*,
        s.nis,
        s.nama_siswa,
        k.nama_kelas
     FROM absensi a
     LEFT JOIN siswa s ON a.id_siswa=s.id
     LEFT JOIN kelas k ON a.id_kelas=k.id
     $where
     ORDER BY a.tanggal DESC, a.jam_masuk DESC"
);

if (!$query) {
    die("Gagal mengambil data laporan: " . mysqli_error($conn));
}

/* ==================================================
   REKAP ABSENSI KESELURUHAN KELAS
================================================== */

$rekap_query = mysqli_query(
    $conn,
    "SELECT
        SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) AS hadir,
        SUM(CASE WHEN a.status='Terlambat' THEN 1 ELSE 0 END) AS terlambat,
        SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END) AS izin,
        SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END) AS sakit,
        SUM(CASE WHEN a.status='Alpa' THEN 1 ELSE 0 END) AS alpa
     FROM absensi a
     $where"
);

if (!$rekap_query) {
    die("Gagal mengambil rekap: " . mysqli_error($conn));
}

$rekap = mysqli_fetch_assoc($rekap_query);

$hadir     = (int) ($rekap['hadir'] ?? 0);
$terlambat = (int) ($rekap['terlambat'] ?? 0);
$izin      = (int) ($rekap['izin'] ?? 0);
$sakit     = (int) ($rekap['sakit'] ?? 0);
$alpa      = (int) ($rekap['alpa'] ?? 0);

$total_rekap = $hadir + $terlambat + $izin + $sakit + $alpa;

/* ==================================================
   REKAP ABSENSI MASING-MASING SISWA
================================================== */

$rekap_siswa_query = mysqli_query(
    $conn,
    "SELECT
        s.id,
        s.nis,
        s.nama_siswa,
        k.nama_kelas,

        COALESCE(SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END),0) AS hadir,

        COALESCE(SUM(CASE WHEN a.status='Terlambat' THEN 1 ELSE 0 END),0) AS terlambat,

        COALESCE(SUM(CASE WHEN a.status='Izin' THEN 1 ELSE 0 END),0) AS izin,

        COALESCE(SUM(CASE WHEN a.status='Sakit' THEN 1 ELSE 0 END),0) AS sakit,

        COALESCE(SUM(CASE WHEN a.status='Alpa' THEN 1 ELSE 0 END),0) AS alpa,

        COUNT(a.id) AS total

    FROM siswa s

    LEFT JOIN kelas k ON s.id_kelas=k.id

    LEFT JOIN absensi a
        ON a.id_siswa=s.id
        AND a.id_kelas='$id_kelas'
        $filter_absensi

    WHERE s.id_kelas='$id_kelas'

    GROUP BY
        s.id,
        s.nis,
        s.nama_siswa,
        k.nama_kelas

    ORDER BY s.nama_siswa ASC"
);

if (!$rekap_siswa_query) {
    die("Gagal mengambil rekap siswa: " . mysqli_error($conn));
}

/* ==================================================
   SIMPAN DATA REKAP SISWA DAN DATA GRAFIK
================================================== */

$data_siswa = [];

$chart_nama = [];
$chart_hadir = [];
$chart_terlambat = [];
$chart_izin = [];
$chart_sakit = [];
$chart_alpa = [];

$total_siswa = 0;

$total_hadir_siswa = 0;
$total_terlambat_siswa = 0;
$total_izin_siswa = 0;
$total_sakit_siswa = 0;
$total_alpa_siswa = 0;
$total_seluruh_absensi = 0;

while ($rs = mysqli_fetch_assoc($rekap_siswa_query)) {

    $rs['hadir']     = (int)$rs['hadir'];
    $rs['terlambat'] = (int)$rs['terlambat'];
    $rs['izin']      = (int)$rs['izin'];
    $rs['sakit']     = (int)$rs['sakit'];
    $rs['alpa']      = (int)$rs['alpa'];
    $rs['total']     = (int)$rs['total'];

    $total = $rs['total'];

    $persentase = $total > 0
        ? (($rs['hadir'] + $rs['terlambat']) / $total) * 100
        : 0;

    $rs['persentase'] = $persentase;

    $data_siswa[] = $rs;

    $chart_nama[] = $rs['nama_siswa'];
    $chart_hadir[] = $rs['hadir'];
    $chart_terlambat[] = $rs['terlambat'];
    $chart_izin[] = $rs['izin'];
    $chart_sakit[] = $rs['sakit'];
    $chart_alpa[] = $rs['alpa'];

    $total_hadir_siswa += $rs['hadir'];
    $total_terlambat_siswa += $rs['terlambat'];
    $total_izin_siswa += $rs['izin'];
    $total_sakit_siswa += $rs['sakit'];
    $total_alpa_siswa += $rs['alpa'];

    $total_seluruh_absensi += $total;

    $total_siswa++;
}

/* ==================================================
   NAMA BULAN
================================================== */

$namaBulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Laporan Absensi - SMPN 01 Teriak</title>

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet"
href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

/* ==================================================
   TAMPILAN LAYAR
================================================== */

body {
    background: #f5f6fa;
}

#area-print {
    background: white;
}

.card {
    border: none;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,.05);
}

.table th {
    background: #eaf1fb;
    white-space: nowrap;
    vertical-align: middle;
}

.table td {
    vertical-align: middle;
}

/* ==================================================
   GRAFIK FULL WIDTH
================================================== */

.chart-card {
    width: 100%;
}

.chart-container {
    position: relative;
    width: 100%;
    height: 450px;
}

@media (max-width: 768px) {
    .chart-container {
        height: 350px;
    }
}

/* ==================================================
   TAMPILAN CETAK
================================================== */

@media print {

    @page {
        size: landscape;
        margin: 10mm;
    }

    body {
        margin: 0 !important;
        padding: 0 !important;
        background: white !important;
        font-family: Arial, sans-serif;
        font-size: 10px;
    }

    body * {
        visibility: hidden !important;
    }

    #area-print,
    #area-print * {
        visibility: visible !important;
    }

    #area-print {
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        background: white !important;
    }

    #area-print .card,
    #area-print .card-body {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    #area-print h3 {
        text-align: center;
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 4px;
        color: black !important;
    }

    #area-print p {
        color: black !important;
    }

    #area-print .nama-sekolah {
        text-align: center;
        font-size: 12px;
        margin-bottom: 5px;
    }

    #area-print .periode {
        text-align: center;
        font-size: 11px;
        margin-bottom: 15px;
    }

    #area-print table {
        width: 100% !important;
        border-collapse: collapse !important;
        font-size: 9px !important;
    }

    #area-print table th,
    #area-print table td {
        border: 1px solid black !important;
        padding: 5px !important;
        color: black !important;
        background: white !important;
        vertical-align: middle !important;
    }

    #area-print thead {
        display: table-header-group;
    }

    #area-print tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .dataTables_length,
    .dataTables_filter,
    .dataTables_info,
    .dataTables_paginate,
    .dataTables_wrapper .row:first-child,
    .dataTables_wrapper .row:last-child {
        display: none !important;
    }

    #area-print .badge {
        color: black !important;
        background: white !important;
        border: none !important;
        padding: 0 !important;
        font-size: 9px !important;
        font-weight: normal !important;
    }

    .chart-section {
        display: none !important;
    }

    a {
        color: black !important;
        text-decoration: none !important;
    }
}

</style>
</head>

<body>

<div class="container-fluid mt-4 px-4">

    <!-- ==================================================
         HEADER DAN NAVIGASI
    ================================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <h3 class="mb-0">
            <i class="fa fa-file-lines text-primary"></i>
            Laporan Absensi Siswa
        </h3>

        <div>

            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fa fa-home me-1"></i>
                Dashboard
            </a>

            <a href="../logout.php" class="btn btn-danger">
                <i class="fa fa-sign-out-alt"></i>
                Logout
            </a>

        </div>

    </div>

    <!-- ==================================================
         KARTU REKAP ABSENSI KESELURUHAN
    ================================================== -->

    <div class="row mb-3">

        <div class="col-md-2 col-6 mb-2">
            <div class="card text-bg-success">
                <div class="card-body">
                    <h4><?= $hadir ?></h4>
                    <i class="fa fa-check-circle"></i>
                    Hadir
                </div>
            </div>
        </div>

        <div class="col-md-2 col-6 mb-2">
            <div class="card text-bg-warning">
                <div class="card-body">
                    <h4><?= $terlambat ?></h4>
                    <i class="fa fa-clock"></i>
                    Terlambat
                </div>
            </div>
        </div>

        <div class="col-md-2 col-6 mb-2">
            <div class="card text-bg-info">
                <div class="card-body">
                    <h4><?= $izin ?></h4>
                    <i class="fa fa-envelope"></i>
                    Izin
                </div>
            </div>
        </div>

        <div class="col-md-2 col-6 mb-2">
            <div class="card text-bg-primary">
                <div class="card-body">
                    <h4><?= $sakit ?></h4>
                    <i class="fa fa-heart-pulse"></i>
                    Sakit
                </div>
            </div>
        </div>

        <div class="col-md-2 col-6 mb-2">
            <div class="card text-bg-danger">
                <div class="card-body">
                    <h4><?= $alpa ?></h4>
                    <i class="fa fa-times-circle"></i>
                    Alpa
                </div>
            </div>
        </div>

        <div class="col-md-2 col-6 mb-2">
            <div class="card text-bg-dark">
                <div class="card-body">
                    <h4><?= $total_rekap ?></h4>
                    <i class="fa fa-chart-bar"></i>
                    Total
                </div>
            </div>
        </div>

    </div>

    <!-- ==================================================
         FILTER LAPORAN
    ================================================== -->

    <div class="card mb-3">

        <div class="card-body">

            <form method="GET">

                <div class="row align-items-end">

                    <div class="col-md-3 mb-2">

                        <label class="form-label">
                            Tanggal
                        </label>

                        <input
                            type="date"
                            name="tanggal"
                            value="<?= htmlspecialchars($tanggal) ?>"
                            class="form-control">

                    </div>

                    <div class="col-md-2 mb-2">

                        <label class="form-label">
                            Bulan
                        </label>

                        <select name="bulan" class="form-select">

                            <option value="">
                                Semua Bulan
                            </option>

                            <?php foreach ($namaBulan as $nomor => $nama) { ?>

                                <option
                                    value="<?= $nomor ?>"
                                    <?= ((string)$bulan === (string)$nomor) ? 'selected' : '' ?>>

                                    <?= $nama ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>

                    <div class="col-md-2 mb-2">

                        <label class="form-label">
                            Tahun
                        </label>

                        <input
                            type="number"
                            name="tahun"
                            value="<?= htmlspecialchars((string)$tahun) ?>"
                            class="form-control">

                    </div>

                    <div class="col-md-4 mb-2">

                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-filter"></i>
                            Filter
                        </button>

                        <a href="laporan.php" class="btn btn-warning">
                            <i class="fa fa-refresh"></i>
                            Reset
                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- ==================================================
         TOMBOL EXPORT DAN PRINT
    ================================================== -->

    <div class="mb-3">

        <a
            href="export_excel.php?<?= http_build_query([
                'tanggal' => $tanggal,
                'bulan' => $bulan,
                'tahun' => $tahun
            ]) ?>"
            class="btn btn-success">

            <i class="fa fa-file-excel"></i>
            Export Excel

        </a>

        <button
            type="button"
            onclick="window.print()"
            class="btn btn-primary">

            <i class="fa fa-print"></i>
            Print

        </button>

    </div>

    <!-- ==================================================
         AREA LAPORAN YANG DICETAK
    ================================================== -->

    <div id="area-print">

        <h3>
            LAPORAN ABSENSI SISWA
        </h3>

        <p class="nama-sekolah">
            SMP NEGERI 01 TERIAK
        </p>

        <p class="periode">

            <?php if ($tanggal != '') { ?>

                Tanggal:
                <?= date('d-m-Y', strtotime($tanggal)) ?>

            <?php } elseif ($bulan != '' && isset($namaBulan[(int)$bulan])) { ?>

                Periode:
                <?= $namaBulan[(int)$bulan] ?>
                <?= htmlspecialchars((string)$tahun) ?>

            <?php } else { ?>

                Tahun:
                <?= htmlspecialchars((string)$tahun) ?>

            <?php } ?>

        </p>

        <!-- ==================================================
             TABEL LAPORAN
        ================================================== -->

        <div class="card">

            <div class="card-body">

                <div class="table-responsive">

                    <table
                        id="laporan"
                        class="table table-bordered table-striped align-middle">

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>NIS</th>
                                <th>Nama</th>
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

                        while ($d = mysqli_fetch_assoc($query)) {
                        ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <?php
                                    if (!empty($d['tanggal'])) {

                                        $hari = [
                                            'Sunday'    => 'Minggu',
                                            'Monday'    => 'Senin',
                                            'Tuesday'   => 'Selasa',
                                            'Wednesday' => 'Rabu',
                                            'Thursday'  => 'Kamis',
                                            'Friday'    => 'Jumat',
                                            'Saturday'  => 'Sabtu'
                                        ];

                                        $namaHari = $hari[date('l', strtotime($d['tanggal']))];

                                        echo $namaHari . ', ' . date('d-m-Y', strtotime($d['tanggal']));

                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($d['nis'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($d['nama_siswa'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($d['nama_kelas'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($d['jam_masuk'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($d['jam_pulang'] ?? '-') ?>
                                </td>

                                <td>

                                    <?php
                                    $status = $d['status'] ?? '';

                                    if ($status == 'Hadir') {
                                        echo '<span class="badge bg-success">Hadir</span>';
                                    } elseif ($status == 'Terlambat') {
                                        echo '<span class="badge bg-warning">Terlambat</span>';
                                    } elseif ($status == 'Izin') {
                                        echo '<span class="badge bg-info">Izin</span>';
                                    } elseif ($status == 'Sakit') {
                                        echo '<span class="badge bg-primary">Sakit</span>';
                                    } elseif ($status == 'Alpa') {
                                        echo '<span class="badge bg-danger">Alpa</span>';
                                    } else {
                                        echo htmlspecialchars($status ?: '-');
                                    }
                                    ?>

                                </td>

                                <td>
                                    <?= htmlspecialchars($d['keterangan'] ?? '-') ?>
                                </td>

                            </tr>

                        <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        <!-- ==================================================
             REKAP ABSENSI MASING-MASING SISWA
        ================================================== -->

        <div class="card mt-4 rekap-print">

            <div class="card-body">

                <h5 class="fw-bold mb-3">
                    <i class="fa fa-users text-primary"></i>
                    REKAPITULASI ABSENSI MASING-MASING SISWA
                </h5>

                <div class="table-responsive">

                    <table class="table table-bordered table-striped text-center align-middle">

                        <thead>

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
                                <th>Kehadiran (%)</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php
                        $no_siswa = 1;

                        foreach ($data_siswa as $rs) {
                        ?>

                            <tr>

                                <td><?= $no_siswa++ ?></td>

                                <td>
                                    <?= htmlspecialchars($rs['nis'] ?? '-') ?>
                                </td>

                                <td class="text-start">
                                    <?= htmlspecialchars($rs['nama_siswa'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($rs['nama_kelas'] ?? '-') ?>
                                </td>

                                <td><?= $rs['hadir'] ?></td>

                                <td><?= $rs['terlambat'] ?></td>

                                <td><?= $rs['izin'] ?></td>

                                <td><?= $rs['sakit'] ?></td>

                                <td><?= $rs['alpa'] ?></td>

                                <td>
                                    <strong><?= $rs['total'] ?></strong>
                                </td>

                                <td>
                                    <?= number_format($rs['persentase'], 2) ?>%
                                </td>

                            </tr>

                        <?php } ?>

                        <?php if (count($data_siswa) == 0) { ?>

                            <tr>
                                <td colspan="11">
                                    Tidak ada data siswa.
                                </td>
                            </tr>

                        <?php } ?>

                        </tbody>

                        <tfoot>

                            <tr class="table-primary fw-bold">

                                <td colspan="4">
                                    TOTAL KESELURUHAN
                                </td>

                                <td><?= $total_hadir_siswa ?></td>

                                <td><?= $total_terlambat_siswa ?></td>

                                <td><?= $total_izin_siswa ?></td>

                                <td><?= $total_sakit_siswa ?></td>

                                <td><?= $total_alpa_siswa ?></td>

                                <td><?= $total_seluruh_absensi ?></td>

                                <td>
                                    <?php
                                    $persentase_kelas = $total_seluruh_absensi > 0
                                        ? (($total_hadir_siswa + $total_terlambat_siswa) / $total_seluruh_absensi) * 100
                                        : 0;

                                    echo number_format($persentase_kelas, 2) . '%';
                                    ?>
                                </td>

                            </tr>

                        </tfoot>

                    </table>

                </div>

            </div>

        </div>

    </div>

    <!-- AKHIR AREA PRINT -->

</div>

<!-- ==================================================
     JAVASCRIPT
================================================== -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

/* ==================================================
   DATATABLES
================================================== */

$(document).ready(function () {

    $('#laporan').DataTable({

        pageLength: 10,

        order: [],

        language: {

            emptyTable: "Tidak ada data absensi",

            search: "Cari:",

            lengthMenu: "Tampilkan _MENU_ data",

            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",

            infoEmpty: "Tidak ada data",

            zeroRecords: "Data tidak ditemukan",

            paginate: {
                previous: "Sebelumnya",
                next: "Berikutnya"
            }

        }

    });

});

</script>

</body>
</html>
