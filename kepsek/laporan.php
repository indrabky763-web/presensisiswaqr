
<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'kepsek') {
    header("Location: ../login.php");
    exit();
}

$tanggal  = $_GET['tanggal'] ?? '';
$bulan    = $_GET['bulan'] ?? '';
$tahun    = $_GET['tahun'] ?? date('Y');
$id_kelas = $_GET['id_kelas'] ?? '';

$where = " WHERE 1=1 ";

if ($tanggal != '') {
    $tanggal_aman = mysqli_real_escape_string($conn, $tanggal);
    $where .= " AND a.tanggal='$tanggal_aman'";
}

if ($bulan != '') {
    $bulan_aman = (int) $bulan;
    $where .= " AND MONTH(a.tanggal)='$bulan_aman'";
}

if ($tahun != '') {
    $tahun_aman = (int) $tahun;
    $where .= " AND YEAR(a.tanggal)='$tahun_aman'";
}

if ($id_kelas != '') {
    $kelas_aman = (int) $id_kelas;
    $where .= " AND a.id_kelas='$kelas_aman'";
}

/* ==========================================================
   QUERY DATA LAPORAN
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
    $where
    ORDER BY a.tanggal DESC
");

if (!$query) {
    die("Gagal mengambil data absensi: " . mysqli_error($conn));
}

/* ==========================================================
   REKAP STATUS ABSENSI
========================================================== */
$hadir = mysqli_num_rows(mysqli_query($conn, "
    SELECT a.id FROM absensi a
    $where
    AND a.status='Hadir'
"));

$izin = mysqli_num_rows(mysqli_query($conn, "
    SELECT a.id FROM absensi a
    $where
    AND a.status='Izin'
"));

$sakit = mysqli_num_rows(mysqli_query($conn, "
    SELECT a.id FROM absensi a
    $where
    AND a.status='Sakit'
"));

$terlambat = mysqli_num_rows(mysqli_query($conn, "
    SELECT a.id FROM absensi a
    $where
    AND a.status='Terlambat'
"));

$alpa = mysqli_num_rows(mysqli_query($conn, "
    SELECT a.id FROM absensi a
    $where
    AND a.status='Alpa'
"));

/* ==========================================================
   KETERANGAN FILTER UNTUK JUDUL CETAK
========================================================== */
$judul_filter = "Semua Data";

if ($tanggal != '') {
    $judul_filter = "Tanggal " . date('d-m-Y', strtotime($tanggal));
} elseif ($bulan != '' && $tahun != '') {
    $nama_bulan = [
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

    $judul_filter = ($nama_bulan[(int)$bulan] ?? $bulan) . " " . $tahun;
} elseif ($bulan != '') {
    $nama_bulan = [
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

    $judul_filter = "Bulan " . ($nama_bulan[(int)$bulan] ?? $bulan);
} elseif ($tahun != '') {
    $judul_filter = "Tahun " . $tahun;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Laporan Absensi Siswa</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
}

.card-stat {
    border: none;
    border-radius: 15px;
}

/* ==========================================================
   PENGATURAN CETAK
   Hanya bagian Data Laporan Absensi yang dicetak
========================================================== */
@media print {

    @page {
        size: A4 landscape;
        margin: 12mm;
    }

    html,
    body {
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
        font-family: Arial, sans-serif;
        font-size: 11px;
    }

    /* Sembunyikan semua elemen halaman */
    body * {
        visibility: hidden !important;
    }

    /* Tampilkan hanya kartu laporan */
    #area-laporan,
    #area-laporan * {
        visibility: visible !important;
    }

    #area-laporan {
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background: #fff !important;
    }

    /* Tombol cetak tidak ikut tercetak */
    #area-laporan .no-print {
        display: none !important;
    }

    #area-laporan .card-header {
        background: #fff !important;
        color: #000 !important;
        border: none !important;
        border-bottom: 1px solid #000 !important;
        padding: 0 0 10px 0 !important;
        margin-bottom: 8px !important;
    }

    #area-laporan .card-body {
        padding: 0 !important;
        margin: 0 !important;
    }

    #area-laporan .table-responsive {
        overflow: visible !important;
    }

    #area-laporan table {
        width: 100% !important;
        margin: 0 !important;
        border-collapse: collapse !important;
        font-size: 10px !important;
    }

    #area-laporan thead {
        display: table-header-group;
    }

    #area-laporan tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    #area-laporan th,
    #area-laporan td {
        border: 1px solid #000 !important;
        color: #000 !important;
        background: #fff !important;
        padding: 6px !important;
        vertical-align: middle !important;
    }

    #area-laporan th {
        font-weight: bold !important;
    }

    #area-laporan .badge {
        color: #000 !important;
        background: #fff !important;
        border: none !important;
        padding: 0 !important;
        font-size: 10px !important;
        font-weight: normal !important;
    }
}
</style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">

        <a class="navbar-brand" href="dashboard.php">
            SMPN 01 TERIAK
        </a>

        <div>
            <a href="dashboard.php" class="btn btn-light btn-sm">
                Dashboard
            </a>

            <a href="../logout.php" class="btn btn-danger btn-sm">
                Logout
            </a>
        </div>

    </div>
</nav>

<div class="container-fluid mt-4">

    <!-- FILTER LAPORAN -->
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Laporan Absensi Siswa</h5>
        </div>

        <div class="card-body">
            <form method="GET">
                <div class="row">

                    <div class="col-md-3 mb-2">
                        <label>Tanggal</label>
                        <input type="date"
                               name="tanggal"
                               class="form-control"
                               value="<?= htmlspecialchars($tanggal) ?>">
                    </div>

                    <div class="col-md-2 mb-2">
                        <label>Bulan</label>
                        <select name="bulan" class="form-control">
                            <option value="">Semua</option>

                            <?php
                            for ($i = 1; $i <= 12; $i++) {
                                $selected = ($bulan == $i) ? 'selected' : '';
                                echo "<option value='$i' $selected>$i</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-2 mb-2">
                        <label>Tahun</label>
                        <input type="number"
                               name="tahun"
                               class="form-control"
                               value="<?= htmlspecialchars($tahun) ?>">
                    </div>

                    <div class="col-md-3 mb-2">
                        <label>Kelas</label>
                        <select name="id_kelas" class="form-control">
                            <option value="">Semua Kelas</option>

                            <?php
                            $kelas = mysqli_query($conn, "SELECT * FROM kelas");

                            while ($k = mysqli_fetch_assoc($kelas)) {
                            ?>
                                <option value="<?= $k['id'] ?>"
                                    <?= ($id_kelas == $k['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['nama_kelas']) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-2 d-grid mb-2">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-search"></i> Filter
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>

    <br>

    <!-- KARTU REKAP ABSENSI -->
    <div class="row">

        <div class="col-md-2 mb-2">
            <div class="card bg-success text-white card-stat">
                <div class="card-body text-center">
                    <h3><?= $hadir ?></h3>
                    Hadir
                </div>
            </div>
        </div>

        <div class="col-md-2 mb-2">
            <div class="card bg-info text-white card-stat">
                <div class="card-body text-center">
                    <h3><?= $izin ?></h3>
                    Izin
                </div>
            </div>
        </div>

        <div class="col-md-2 mb-2">
            <div class="card bg-secondary text-white card-stat">
                <div class="card-body text-center">
                    <h3><?= $sakit ?></h3>
                    Sakit
                </div>
            </div>
        </div>

        <div class="col-md-2 mb-2">
            <div class="card bg-warning card-stat">
                <div class="card-body text-center">
                    <h3><?= $terlambat ?></h3>
                    Terlambat
                </div>
            </div>
        </div>

        <div class="col-md-2 mb-2">
            <div class="card bg-danger text-white card-stat">
                <div class="card-body text-center">
                    <h3><?= $alpa ?></h3>
                    Alpa
                </div>
            </div>
        </div>

    </div>

    <br>

    <!-- =====================================================
         AREA CETAK: BAGIAN INI SAJA YANG AKAN DICETAK
    ====================================================== -->
    <div class="card shadow" id="area-laporan">

        <div class="card-header bg-dark text-white">
            <div class="d-flex justify-content-between align-items-center">

                <div>
                    <h5 class="mb-1">Data Laporan Absensi</h5>
                    <small class="d-block">
                        SMPN 01 TERIAK — <?= htmlspecialchars($judul_filter) ?>
                    </small>
                </div>

                <button type="button"
                        onclick="window.print()"
                        class="btn btn-sm btn-light no-print">
                    <i class="fa fa-print"></i>
                    Cetak
                </button>

            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Tanggal</th>
                            <th>Jam Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $no = 1;

                        if (mysqli_num_rows($query) > 0) {
                            while ($d = mysqli_fetch_assoc($query)) {
                        ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($d['nis'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($d['nama_siswa'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($d['nama_kelas'] ?? '-') ?></td>
                                <td>
                                    <?= !empty($d['tanggal'])
                                        ? date('d-m-Y', strtotime($d['tanggal']))
                                        : '-' ?>
                                </td>
                                <td><?= htmlspecialchars($d['jam_masuk'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($d['jam_pulang'] ?? '-') ?></td>
                                <td>
                                    <?php
                                    if ($d['status'] == 'Hadir') {
                                        echo "<span class='badge bg-success'>Hadir</span>";
                                    } elseif ($d['status'] == 'Izin') {
                                        echo "<span class='badge bg-info'>Izin</span>";
                                    } elseif ($d['status'] == 'Sakit') {
                                        echo "<span class='badge bg-secondary'>Sakit</span>";
                                    } elseif ($d['status'] == 'Terlambat') {
                                        echo "<span class='badge bg-warning text-dark'>Terlambat</span>";
                                    } else {
                                        echo "<span class='badge bg-danger'>Alpa</span>";
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr>
                                <td colspan="8" class="text-center">
                                    Tidak ada data absensi.
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>

                </table>

            </div>
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
