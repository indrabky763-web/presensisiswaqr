
<?php
session_start();
require_once '../config/koneksi.php';

/* ==================================================
   CEK LOGIN GURU
================================================== */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit();
}

/* ==================================================
   FUNGSI QUERY PREPARED STATEMENT
================================================== */
function ambilData($conn, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Query gagal: " . mysqli_error($conn));
    }

    if (!empty($types) && !empty($params)) {
        $bindParams = [];
        $bindParams[] = $types;

        foreach ($params as $key => &$value) {
            $bindParams[] = &$value;
        }

        call_user_func_array(
            [$stmt, 'bind_param'],
            $bindParams
        );
    }

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        die("Gagal mengambil data: " . mysqli_stmt_error($stmt));
    }

    $data = mysqli_fetch_all($result, MYSQLI_ASSOC);

    mysqli_stmt_close($stmt);

    return $data;
}

/* ==================================================
   FUNGSI FORMAT TANGGAL DAN HARI
================================================== */
function formatTanggalIndonesia($tanggal)
{
    $hari = [
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu'
    ];

    $namaHari = $hari[date('l', strtotime($tanggal))];

    return $namaHari . ', ' . date('d-m-Y', strtotime($tanggal));
}

/* ==================================================
   DATA GURU DAN KELAS
================================================== */
$id_guru = (int) ($_SESSION['id_guru'] ?? 0);

if ($id_guru <= 0) {
    die("ID guru tidak ditemukan. Silakan login kembali.");
}

$sqlGuru = "
    SELECT
        g.id,
        g.id_guru,
        g.nama_guru,
        g.id_kelas,
        k.nama_kelas
    FROM guru g
    LEFT JOIN kelas k ON g.id_kelas = k.id
    WHERE g.id_guru = ?
    LIMIT 1
";

$dataGuru = ambilData($conn, $sqlGuru, "i", [$id_guru]);

if (empty($dataGuru)) {
    die("Data guru tidak ditemukan.");
}

$guru = $dataGuru[0];

$id_kelas   = (int) $guru['id_kelas'];
$nama_guru  = $guru['nama_guru'];
$nama_kelas = $guru['nama_kelas'] ?? '-';

if ($id_kelas <= 0) {
    die("Guru belum memiliki kelas.");
}

/* ==================================================
   FILTER LAPORAN
================================================== */
$tanggal = $_GET['tanggal'] ?? '';
$bulan   = $_GET['bulan'] ?? '';
$tahun   = $_GET['tahun'] ?? '';

$where = " WHERE a.id_kelas = ? ";
$params = [$id_kelas];
$types  = "i";

if ($tanggal !== '') {
    $where .= " AND a.tanggal = ? ";
    $params[] = $tanggal;
    $types .= "s";
}

if ($bulan !== '') {
    $where .= " AND MONTH(a.tanggal) = ? ";
    $params[] = (int) $bulan;
    $types .= "i";
}

if ($tahun !== '') {
    $where .= " AND YEAR(a.tanggal) = ? ";
    $params[] = (int) $tahun;
    $types .= "i";
}

/* ==================================================
   DATA LAPORAN ABSENSI HARIAN
================================================== */
$sqlLaporan = "
    SELECT
        a.id,
        a.tanggal,
        a.jam_masuk,
        a.jam_pulang,
        a.status,
        a.keterangan,
        s.nis,
        s.nama_siswa,
        k.nama_kelas
    FROM absensi a
    INNER JOIN siswa s ON a.id_siswa = s.id
    LEFT JOIN kelas k ON a.id_kelas = k.id
    $where
    ORDER BY a.tanggal DESC, s.nama_siswa ASC
";

$dataLaporan = ambilData(
    $conn,
    $sqlLaporan,
    $types,
    $params
);

/* ==================================================
   REKAP ABSENSI MASING-MASING SISWA

   LEFT JOIN digunakan agar siswa yang belum
   memiliki catatan absensi tetap ditampilkan.
================================================== */
$sqlRekap = "
    SELECT
        s.id,
        s.nis,
        s.nama_siswa,
        k.nama_kelas,

        SUM(
            CASE WHEN a.status = 'Hadir'
            THEN 1 ELSE 0 END
        ) AS hadir,

        SUM(
            CASE WHEN a.status = 'Terlambat'
            THEN 1 ELSE 0 END
        ) AS terlambat,

        SUM(
            CASE WHEN a.status = 'Izin'
            THEN 1 ELSE 0 END
        ) AS izin,

        SUM(
            CASE WHEN a.status = 'Sakit'
            THEN 1 ELSE 0 END
        ) AS sakit,

        SUM(
            CASE WHEN a.status = 'Alpa'
            THEN 1 ELSE 0 END
        ) AS alpa,

        COUNT(a.id) AS total

    FROM siswa s

    LEFT JOIN kelas k
        ON s.id_kelas = k.id

    LEFT JOIN absensi a
        ON a.id_siswa = s.id
        AND a.id_kelas = s.id_kelas
        AND (
            (? = '' OR a.tanggal = ?)
            AND (? = '' OR MONTH(a.tanggal) = ?)
            AND (? = '' OR YEAR(a.tanggal) = ?)
        )

    WHERE s.id_kelas = ?

    GROUP BY
        s.id,
        s.nis,
        s.nama_siswa,
        k.nama_kelas

    ORDER BY s.nama_siswa ASC
";

/*
   Parameter filter pada LEFT JOIN:
   tanggal, tanggal,
   bulan, bulan,
   tahun, tahun,
   id_kelas
*/
$bulanInt = ($bulan !== '') ? (int) $bulan : 0;
$tahunInt = ($tahun !== '') ? (int) $tahun : 0;

$paramsRekap = [
    $tanggal,
    $tanggal,
    $bulan,
    $bulanInt,
    $tahun,
    $tahunInt,
    $id_kelas
];

$typesRekap = "sssisis";

$dataRekap = ambilData(
    $conn,
    $sqlRekap,
    $typesRekap,
    $paramsRekap
);

/* ==================================================
   HITUNG TOTAL SELURUH SISWA
================================================== */
$totalHadir     = 0;
$totalTerlambat = 0;
$totalIzin      = 0;
$totalSakit     = 0;
$totalAlpa      = 0;
$totalAbsensi   = 0;

foreach ($dataRekap as $r) {
    $totalHadir     += (int) $r['hadir'];
    $totalTerlambat += (int) $r['terlambat'];
    $totalIzin      += (int) $r['izin'];
    $totalSakit     += (int) $r['sakit'];
    $totalAlpa      += (int) $r['alpa'];
    $totalAbsensi   += (int) $r['total'];
}

/* ==================================================
   NAMA PERIODE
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

$periode = 'Semua Periode';

if ($tanggal !== '') {
    $periode = formatTanggalIndonesia($tanggal);
} elseif ($bulan !== '' && $tahun !== '') {
    $periode = $namaBulan[(int) $bulan] . ' ' . $tahun;
} elseif ($bulan !== '') {
    $periode = $namaBulan[(int) $bulan];
} elseif ($tahun !== '') {
    $periode = 'Tahun ' . $tahun;
}

/* ==================================================
   EXPORT EXCEL
================================================== */
$namaFile = "Laporan_Absensi_" . date('Ymd_His') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$namaFile\"");
header("Pragma: no-cache");
header("Expires: 0");

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Absensi Siswa</title>
</head>

<body>

<table border="1" cellpadding="5" cellspacing="0" width="100%">

    <tr>
        <th colspan="10" style="font-size:16px;">
            SMPN 01 TERIAK
        </th>
    </tr>

    <tr>
        <th colspan="10">
            LAPORAN ABSENSI SISWA
        </th>
    </tr>

    <tr>
        <td colspan="10">
            Nama Guru: <?= htmlspecialchars($nama_guru) ?>
        </td>
    </tr>

    <tr>
        <td colspan="10">
            Kelas: <?= htmlspecialchars($nama_kelas) ?>
        </td>
    </tr>

    <tr>
        <td colspan="10">
            Periode: <?= htmlspecialchars($periode) ?>
        </td>
    </tr>

</table>

<br>

<!-- ==================================================
     LAPORAN ABSENSI HARIAN
================================================== -->

<table border="1" cellpadding="5" cellspacing="0" width="100%">

    <tr>
        <th colspan="10" style="background-color:#D9EAF7;">
            LAPORAN ABSENSI HARIAN
        </th>
    </tr>

    <tr style="background-color:#D9EAF7;">
        <th>No</th>
        <th>Tanggal</th>
        <th>NIS</th>
        <th>Nama Siswa</th>
        <th>Kelas</th>
        <th>Jam Masuk</th>
        <th>Jam Pulang</th>
        <th>Status</th>
        <th>Keterangan</th>
    </tr>

    <?php if (!empty($dataLaporan)): ?>

        <?php $no = 1; ?>

        <?php foreach ($dataLaporan as $d): ?>

            <tr>
                <td><?= $no++ ?></td>

                <td>
                    <?= htmlspecialchars(formatTanggalIndonesia($d['tanggal'])) ?>
                </td>

                <td>
                    <?= htmlspecialchars($d['nis']) ?>
                </td>

                <td>
                    <?= htmlspecialchars($d['nama_siswa']) ?>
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
                    <?= htmlspecialchars($d['status'] ?? '-') ?>
                </td>

                <td>
                    <?= htmlspecialchars($d['keterangan'] ?? '-') ?>
                </td>
            </tr>

        <?php endforeach; ?>

    <?php else: ?>

        <tr>
            <td colspan="9" align="center">
                Tidak ada data absensi pada periode ini.
            </td>
        </tr>

    <?php endif; ?>

</table>

<br><br>

<!-- ==================================================
     REKAP ABSENSI PER SISWA
================================================== -->

<table border="1" cellpadding="5" cellspacing="0" width="100%">

    <tr>
        <th colspan="11" style="background-color:#D9EAF7;">
            REKAP ABSENSI MASING-MASING SISWA
        </th>
    </tr>

    <tr>
        <td colspan="11">
            Periode: <?= htmlspecialchars($periode) ?>
        </td>
    </tr>

    <tr style="background-color:#D9EAF7;">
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

    <?php if (!empty($dataRekap)): ?>

        <?php $no = 1; ?>

        <?php foreach ($dataRekap as $r): ?>

            <?php
                $hadir     = (int) $r['hadir'];
                $terlambat = (int) $r['terlambat'];
                $izin      = (int) $r['izin'];
                $sakit     = (int) $r['sakit'];
                $alpa      = (int) $r['alpa'];
                $total     = (int) $r['total'];

                $persentase = $total > 0
                    ? (($hadir + $terlambat) / $total) * 100
                    : 0;
            ?>

            <tr>
                <td><?= $no++ ?></td>

                <td>
                    <?= htmlspecialchars($r['nis']) ?>
                </td>

                <td>
                    <?= htmlspecialchars($r['nama_siswa']) ?>
                </td>

                <td>
                    <?= htmlspecialchars($r['nama_kelas'] ?? '-') ?>
                </td>

                <td align="center"><?= $hadir ?></td>
                <td align="center"><?= $terlambat ?></td>
                <td align="center"><?= $izin ?></td>
                <td align="center"><?= $sakit ?></td>
                <td align="center"><?= $alpa ?></td>
                <td align="center"><?= $total ?></td>

                <td align="center">
                    <?= number_format($persentase, 2, ',', '.') ?>%
                </td>
            </tr>

        <?php endforeach; ?>

        <tr style="background-color:#E8F1F8;font-weight:bold;">
            <td colspan="4" align="center">
                TOTAL SELURUH SISWA
            </td>

            <td align="center"><?= $totalHadir ?></td>
            <td align="center"><?= $totalTerlambat ?></td>
            <td align="center"><?= $totalIzin ?></td>
            <td align="center"><?= $totalSakit ?></td>
            <td align="center"><?= $totalAlpa ?></td>
            <td align="center"><?= $totalAbsensi ?></td>
            <td align="center">-</td>
        </tr>

    <?php else: ?>

        <tr>
            <td colspan="11" align="center">
                Belum ada data siswa pada kelas ini.
            </td>
        </tr>

    <?php endif; ?>

</table>

<br><br>

<table width="100%">
    <tr>
        <td width="65%"></td>
        <td align="center">
            Teriak, <?= date('d-m-Y') ?>
            <br>
            Wali Kelas,
            <br><br><br><br>
            <b><u><?= htmlspecialchars($nama_guru) ?></u></b>
        </td>
    </tr>
</table>

</body>
</html>
