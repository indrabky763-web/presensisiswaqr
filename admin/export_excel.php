
<?php
session_start();
include '../config/koneksi.php';

/* ==========================================================
   CEK LOGIN ADMIN
========================================================== */
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

/* ==========================================================
   AMBIL FILTER
========================================================== */
$tanggal = trim($_GET['tanggal'] ?? '');
$id_kelas = trim($_GET['kelas'] ?? '');
$bulan = trim($_GET['bulan'] ?? date('m'));
$tahun = trim($_GET['tahun'] ?? date('Y'));

/* Validasi bulan dan tahun */
if (!preg_match('/^(0[1-9]|1[0-2])$/', $bulan)) {
    $bulan = date('m');
}

if (!preg_match('/^\d{4}$/', $tahun)) {
    $tahun = date('Y');
}

$filterBulan = (int)$bulan;
$filterTahun = (int)$tahun;
$id_kelas = ($id_kelas !== '') ? (int)$id_kelas : '';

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
   FILTER KELAS
========================================================== */
$filterKelas = '';

if ($id_kelas !== '') {
    $filterKelas = " AND s.id_kelas='$id_kelas'";
}

/* ==========================================================
   REKAP ABSENSI BULANAN PER SISWA
========================================================== */
$queryRekap = mysqli_query($conn, "
    SELECT
        s.id,
        s.nis,
        s.nama_siswa,
        k.nama_kelas,

        COUNT(DISTINCT CASE
            WHEN a.status='Hadir' THEN a.tanggal
        END) AS hadir,

        COUNT(DISTINCT CASE
            WHEN a.status='Terlambat' THEN a.tanggal
        END) AS terlambat,

        COUNT(DISTINCT CASE
            WHEN a.status='Izin' THEN a.tanggal
        END) AS izin,

        COUNT(DISTINCT CASE
            WHEN a.status='Sakit' THEN a.tanggal
        END) AS sakit,

        COUNT(DISTINCT CASE
            WHEN a.status='Alpa' THEN a.tanggal
        END) AS alpa

    FROM siswa s

    LEFT JOIN kelas k ON s.id_kelas=k.id

    LEFT JOIN absensi a
        ON a.id_siswa=s.id
        AND MONTH(a.tanggal)='$filterBulan'
        AND YEAR(a.tanggal)='$filterTahun'

    WHERE 1=1 $filterKelas

    GROUP BY
        s.id,
        s.nis,
        s.nama_siswa,
        k.nama_kelas

    ORDER BY k.nama_kelas ASC, s.nama_siswa ASC
");

if (!$queryRekap) {
    die("Gagal mengambil rekap bulanan: " . mysqli_error($conn));
}

/* ==========================================================
   SIMPAN DATA REKAP
========================================================== */
$dataRekap = [];

$totalHadir = 0;
$totalTerlambat = 0;
$totalIzin = 0;
$totalSakit = 0;
$totalAlpa = 0;

while ($r = mysqli_fetch_assoc($queryRekap)) {

    $totalHadir += (int)$r['hadir'];
    $totalTerlambat += (int)$r['terlambat'];
    $totalIzin += (int)$r['izin'];
    $totalSakit += (int)$r['sakit'];
    $totalAlpa += (int)$r['alpa'];

    $dataRekap[] = $r;
}

/* ==========================================================
   FILTER LAPORAN DETAIL HARIAN
========================================================== */
$whereDetail = "WHERE 1=1";

if ($tanggal !== '') {
    $tanggal = mysqli_real_escape_string($conn, $tanggal);
    $whereDetail .= " AND a.tanggal='$tanggal'";
}

if ($id_kelas !== '') {
    $whereDetail .= " AND a.id_kelas='$id_kelas'";
}

/* ==========================================================
   DATA DETAIL ABSENSI
========================================================== */
$queryDetail = mysqli_query($conn, "
    SELECT
        a.*,
        s.nis,
        s.nama_siswa,
        k.nama_kelas

    FROM absensi a

    LEFT JOIN siswa s ON a.id_siswa=s.id

    LEFT JOIN kelas k ON a.id_kelas=k.id

    $whereDetail

    ORDER BY a.tanggal DESC, k.nama_kelas ASC, s.nama_siswa ASC
");

if (!$queryDetail) {
    die("Gagal mengambil detail absensi: " . mysqli_error($conn));
}

$dataDetail = [];

while ($d = mysqli_fetch_assoc($queryDetail)) {
    $dataDetail[] = $d;
}

/* ==========================================================
   NAMA KELAS UNTUK HEADER
========================================================== */
$namaKelas = 'Semua Kelas';

if ($id_kelas !== '') {

    $queryKelas = mysqli_query(
        $conn,
        "SELECT nama_kelas FROM kelas WHERE id='$id_kelas' LIMIT 1"
    );

    if ($queryKelas && mysqli_num_rows($queryKelas) > 0) {
        $dataKelas = mysqli_fetch_assoc($queryKelas);
        $namaKelas = $dataKelas['nama_kelas'];
    }
}

/* ==========================================================
   NAMA FILE EXCEL
========================================================== */
$namaFile = 'Rekap_Absensi_' . $bulan . '_' . $tahun . '.xls';

/* ==========================================================
   HEADER EXCEL
========================================================== */
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$namaFile\"");
header("Pragma: no-cache");
header("Expires: 0");

/* Nama hari Indonesia */
$hari = [
    'Sunday' => 'Minggu',
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu'
];

?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">

<style>
    table {
        border-collapse: collapse;
        width: 100%;
    }

    th, td {
        border: 1px solid black;
        padding: 6px;
    }

    th {
        background-color: #d9eaf7;
        font-weight: bold;
        text-align: center;
    }

    .judul {
        font-size: 16px;
        font-weight: bold;
        text-align: center;
    }

    .subjudul {
        font-weight: bold;
        text-align: center;
    }

    .rekap {
        background-color: #e2f0d9;
        font-weight: bold;
    }

    .center {
        text-align: center;
    }

    .total {
        background-color: #d9eaf7;
        font-weight: bold;
    }
</style>

</head>

<body>

<!-- ======================================================
     IDENTITAS LAPORAN
====================================================== -->
<table>

    <tr>
        <td colspan="10" class="judul">
            SMPN 01 TERIAK
        </td>
    </tr>

    <tr>
        <td colspan="10" class="judul">
            LAPORAN ABSENSI SISWA
        </td>
    </tr>

    <tr>
        <td colspan="10" class="center">
            REKAP BULAN <?= strtoupper($namaBulan[$bulan]) ?>
            <?= htmlspecialchars($tahun) ?>
        </td>
    </tr>

    <tr>
        <td colspan="10">
            Kelas: <?= htmlspecialchars($namaKelas) ?>
        </td>
    </tr>

    <tr>
        <td colspan="10">
            Tanggal Cetak: <?= date('d-m-Y H:i:s') ?>
        </td>
    </tr>

    <tr>
        <td colspan="10"></td>
    </tr>

</table>

<!-- ======================================================
     REKAP ABSENSI BULANAN
====================================================== -->
<table>

    <tr>
        <th colspan="10">REKAP ABSENSI BULANAN PER SISWA</th>
    </tr>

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

                <td class="center"><?= $no++ ?></td>

                <td class="center">
                    <?= htmlspecialchars($r['nis'] ?? '-') ?>
                </td>

                <td>
                    <?= htmlspecialchars($r['nama_siswa'] ?? '-') ?>
                </td>

                <td class="center">
                    <?= htmlspecialchars($r['nama_kelas'] ?? '-') ?>
                </td>

                <td class="center"><?= $r['hadir'] ?></td>

                <td class="center"><?= $r['terlambat'] ?></td>

                <td class="center"><?= $r['izin'] ?></td>

                <td class="center"><?= $r['sakit'] ?></td>

                <td class="center"><?= $r['alpa'] ?></td>

                <td class="center"><?= $totalSiswa ?></td>

            </tr>

        <?php endforeach; ?>

    <?php else: ?>

        <tr>
            <td colspan="10" class="center">
                Tidak ada data siswa.
            </td>
        </tr>

    <?php endif; ?>

    <tr class="total">

        <td colspan="4" class="center">TOTAL</td>

        <td class="center"><?= $totalHadir ?></td>

        <td class="center"><?= $totalTerlambat ?></td>

        <td class="center"><?= $totalIzin ?></td>

        <td class="center"><?= $totalSakit ?></td>

        <td class="center"><?= $totalAlpa ?></td>

        <td class="center">
            <?= $totalHadir + $totalTerlambat + $totalIzin + $totalSakit + $totalAlpa ?>
        </td>

    </tr>

</table>

<br>

<!-- ======================================================
     DETAIL ABSENSI HARIAN
====================================================== -->
<table>

    <tr>
        <th colspan="10">DETAIL ABSENSI HARIAN</th>
    </tr>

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

    <?php if (count($dataDetail) > 0): ?>

        <?php $no = 1; ?>

        <?php foreach ($dataDetail as $d): ?>

            <tr>

                <td class="center"><?= $no++ ?></td>

                <td class="center">
                    <?= !empty($d['tanggal'])
                        ? $hari[date('l', strtotime($d['tanggal']))]
                        : '-' ?>
                </td>

                <td class="center">
                    <?= !empty($d['tanggal'])
                        ? date('d-m-Y', strtotime($d['tanggal']))
                        : '-' ?>
                </td>

                <td class="center">
                    <?= htmlspecialchars($d['nis'] ?? '-') ?>
                </td>

                <td>
                    <?= htmlspecialchars($d['nama_siswa'] ?? '-') ?>
                </td>

                <td class="center">
                    <?= htmlspecialchars($d['nama_kelas'] ?? '-') ?>
                </td>

                <td class="center">
                    <?= htmlspecialchars($d['jam_masuk'] ?? '-') ?>
                </td>

                <td class="center">
                    <?= htmlspecialchars($d['jam_pulang'] ?? '-') ?>
                </td>

                <td class="center">
                    <?= htmlspecialchars($d['status'] ?? '-') ?>
                </td>

                <td>
                    <?= htmlspecialchars($d['keterangan'] ?? '-') ?>
                </td>

            </tr>

        <?php endforeach; ?>

    <?php else: ?>

        <tr>
            <td colspan="10" class="center">
                Tidak ada data absensi.
            </td>
        </tr>

    <?php endif; ?>

</table>

</body>
</html>
