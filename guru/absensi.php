
<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header('Location: ../login.php');
    exit;
}

$conn = isset($conn) ? $conn : (isset($koneksi) ? $koneksi : null);

if (!$conn) {
    die('Koneksi database tidak ditemukan. Periksa config/koneksi.php.');
}

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* Format tanggal menjadi DD-MM-YYYY */
function formatTanggal($tanggal) {
    if (empty($tanggal) || $tanggal === '0000-00-00') {
        return '-';
    }

    $timestamp = strtotime($tanggal);

    return $timestamp !== false ? date('d-m-Y', $timestamp) : '-';
}

$id_guru = (int)($_SESSION['id_guru'] ?? 0);
$nama_guru = $_SESSION['nama'] ?? 'Guru';

/* ==========================================================
   AMBIL DATA GURU DAN KELAS
========================================================== */

$stmt = $conn->prepare(
    "SELECT id, nama_guru, id_kelas
     FROM guru
     WHERE id_guru = ? OR id = ?
     LIMIT 1"
);
$stmt->bind_param('ii', $id_guru, $id_guru);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$guru) {
    die('Data guru tidak ditemukan. Periksa hubungan akun login dengan tabel guru.');
}

$id_kelas = (int)($guru['id_kelas'] ?? 0);

if ($id_kelas <= 0) {
    die('Guru belum memiliki kelas. Silakan periksa data kelas guru.');
}

$nama_kelas = 'Kelas ' . $id_kelas;

$stmt = $conn->prepare(
    "SELECT nama_kelas FROM kelas WHERE id = ? LIMIT 1"
);
$stmt->bind_param('i', $id_kelas);
$stmt->execute();
$data_kelas = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($data_kelas && !empty($data_kelas['nama_kelas'])) {
    $nama_kelas = $data_kelas['nama_kelas'];
}

/* ==========================================================
   TANGGAL ABSENSI
   Format database tetap YYYY-MM-DD
========================================================== */

$tanggal = $_GET['tanggal'] ?? $_POST['tanggal'] ?? date('Y-m-d');

$format_tanggal = DateTime::createFromFormat('!Y-m-d', $tanggal);

if (
    !$format_tanggal ||
    $format_tanggal->format('Y-m-d') !== $tanggal
) {
    $tanggal = date('Y-m-d');
}

$pesan = '';
$jenis_pesan = 'success';

/* ==========================================================
   SIMPAN ABSENSI MANUAL
========================================================== */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['simpan_manual'])
) {
    $status_input = $_POST['status'] ?? [];
    $keterangan_input = $_POST['keterangan'] ?? [];

    $berhasil = 0;
    $dilewati = 0;
    $gagal = 0;

    $conn->begin_transaction();

    try {
        foreach ($status_input as $id_siswa_raw => $status) {
            $id_siswa = (int)$id_siswa_raw;

            if (
                $id_siswa <= 0 ||
                !in_array($status, ['Izin', 'Sakit', 'Alpa'], true)
            ) {
                continue;
            }

            $keterangan = trim(
                (string)($keterangan_input[$id_siswa] ?? '')
            );

            /* Pastikan siswa berada di kelas guru */
            $cek_siswa = $conn->prepare(
                "SELECT id
                 FROM siswa
                 WHERE id = ? AND id_kelas = ?
                 LIMIT 1"
            );

            $cek_siswa->bind_param('ii', $id_siswa, $id_kelas);
            $cek_siswa->execute();

            $siswa_valid = $cek_siswa->get_result()->fetch_assoc();
            $cek_siswa->close();

            if (!$siswa_valid) {
                $gagal++;
                continue;
            }

            /* Periksa absensi pada tanggal yang dipilih */
            $cek_absen = $conn->prepare(
                "SELECT id, jam_masuk
                 FROM absensi
                 WHERE id_siswa = ?
                   AND id_kelas = ?
                   AND tanggal = ?
                 LIMIT 1"
            );

            $cek_absen->bind_param(
                'iis',
                $id_siswa,
                $id_kelas,
                $tanggal
            );

            $cek_absen->execute();
            $absen = $cek_absen->get_result()->fetch_assoc();
            $cek_absen->close();

            if ($absen) {
                /* Jangan timpa absensi QR yang sudah scan */
                $jam_masuk = $absen['jam_masuk'];

                if (
                    $jam_masuk !== null &&
                    $jam_masuk !== '' &&
                    $jam_masuk !== '00:00:00'
                ) {
                    $dilewati++;
                    continue;
                }

                /* Perbarui status manual yang sudah ada */
                $update = $conn->prepare(
                    "UPDATE absensi
                     SET status = ?, keterangan = ?
                     WHERE id = ?"
                );

                $id_absensi = (int)$absen['id'];

                $update->bind_param(
                    'ssi',
                    $status,
                    $keterangan,
                    $id_absensi
                );

                $update->execute();

                if ($update->errno) {
                    $gagal++;
                } else {
                    $berhasil++;
                }

                $update->close();

            } else {
                /* Buat catatan manual tanpa jam scan */
                $insert = $conn->prepare(
                    "INSERT INTO absensi
                     (id_siswa, id_kelas, tanggal, jam_masuk,
                      jam_pulang, status, keterangan)
                     VALUES (?, ?, ?, NULL, NULL, ?, ?)"
                );

                $insert->bind_param(
                    'iisss',
                    $id_siswa,
                    $id_kelas,
                    $tanggal,
                    $status,
                    $keterangan
                );

                $insert->execute();

                if ($insert->errno) {
                    $gagal++;
                } else {
                    $berhasil++;
                }

                $insert->close();
            }
        }

        $conn->commit();

        $pesan = "Absensi manual selesai. Berhasil: $berhasil, "
               . "dilewati karena sudah scan QR: $dilewati, "
               . "gagal: $gagal.";

        $jenis_pesan = $gagal > 0 ? 'warning' : 'success';

    } catch (Throwable $e) {
        $conn->rollback();

        $pesan = 'Gagal menyimpan absensi: ' . $e->getMessage();
        $jenis_pesan = 'danger';
    }
}

/* ==========================================================
   AMBIL DAFTAR SISWA DAN ABSENSI
========================================================== */

$stmt = $conn->prepare(
    "SELECT
        s.id,
        s.nis,
        s.nama_siswa,
        a.id AS id_absensi,
        a.jam_masuk,
        a.status AS status_absensi,
        a.keterangan
     FROM siswa s
     LEFT JOIN absensi a
       ON a.id_siswa = s.id
      AND a.id_kelas = s.id_kelas
      AND a.tanggal = ?
     WHERE s.id_kelas = ?
     ORDER BY s.nama_siswa ASC"
);

$stmt->bind_param('si', $tanggal, $id_kelas);
$stmt->execute();

$result = $stmt->get_result();

$daftar_siswa = [];

while ($row = $result->fetch_assoc()) {
    $daftar_siswa[] = $row;
}

$stmt->close();

/* ==========================================================
   HITUNG STATISTIK
========================================================== */

$statistik = [
    'Hadir'     => 0,
    'Terlambat' => 0,
    'Izin'      => 0,
    'Sakit'     => 0,
    'Alpa'      => 0
];

$total_siswa = count($daftar_siswa);
$belum_absen = 0;

foreach ($daftar_siswa as $siswa) {
    $status = trim((string)($siswa['status_absensi'] ?? ''));

    if ($status === '') {
        $belum_absen++;
        continue;
    }

    if (isset($statistik[$status])) {
        $statistik[$status]++;
    }
}

/*
 * Kartu Alpa mencakup siswa yang belum memiliki catatan absensi.
 * Ini hanya perhitungan tampilan, bukan penyimpanan status Alpa.
 */
$jumlah_alpa = $statistik['Alpa'] + $belum_absen;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Absensi Siswa QR Code- SMPN 01 Teriak</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    
<style>
    * {
        box-sizing: border-box;
    }

    body {
        background: #f4f7fb;
        font-family: Arial, sans-serif;
        overflow-x: hidden;
    }

    .container-fluid {
        width: 100%;
        max-width: 100%;
    }

    /* HEADER */
    .header {
        background: #4134f7;
        color: white;
        padding: 22px;
        border-radius: 12px;
        margin-bottom: 22px;
    }

    .header h3 {
        font-size: 24px;
        font-weight: 600;
    }

    /* PANEL */
    .panel {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 3px 12px #0000000d;
        overflow: hidden;
    }

    /* KARTU STATISTIK */
    .stat-card {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 3px 12px #0000000d;
        height: 100%;
        color: white;
        overflow: hidden;
    }

    .stat-card .card-body {
        padding: 18px 12px;
    }

    .stat-card h3 {
        font-size: 27px;
        font-weight: bold;
    }

    .stat-card .fs-2 {
        font-size: 30px !important;
        flex-shrink: 0;
    }

    /* TABEL */
    .table-responsive {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .table {
        margin-bottom: 0;
        min-width: 700px;
    }

    .table th {
        background: #edf2f8;
        white-space: nowrap;
        vertical-align: middle;
    }

    .table td {
        vertical-align: middle;
    }

    .table th,
    .table td {
        padding: 10px;
    }

    /* FORM */
    .form-control,
    .form-select {
        min-height: 38px;
    }

    .card-header {
        padding: 13px 16px;
    }

    .card-body {
        padding: 18px;
    }

    /* TOMBOL */
    .btn {
        white-space: normal;
    }

    /* TABLET */
    @media (max-width: 991.98px) {

        .header {
            padding: 18px;
        }

        .header h3 {
            font-size: 21px;
        }

        .stat-card .card-body {
            padding: 15px 10px;
        }

        .stat-card h3 {
            font-size: 24px;
        }

        .stat-card .fs-2 {
            font-size: 26px !important;
        }
    }

    /* HP */
    @media (max-width: 767.98px) {

        .container-fluid {
            padding: 12px !important;
        }

        .header {
            padding: 16px;
            margin-bottom: 16px;
        }

        .header h3 {
            font-size: 18px;
            line-height: 1.4;
        }

        .header div {
            font-size: 13px;
        }

        .header .btn {
            width: 100%;
            font-size: 13px;
            padding: 9px;
        }

        /* Kartu statistik */
        .stat-card {
            border-radius: 10px;
        }

        .stat-card .card-body {
            padding: 13px 9px;
            gap: 9px !important;
        }

        .stat-card .fs-2 {
            font-size: 22px !important;
        }

        .stat-card h3 {
            font-size: 21px;
            margin-bottom: 2px;
        }

        .stat-card .card-body div {
            font-size: 12px;
        }

        /* Panel */
        .card-body {
            padding: 12px;
        }

        .card-header {
            padding: 12px;
            font-size: 14px;
        }

        /* Tombol input manual */
        #form-manual .card-body > .d-flex {
            align-items: stretch !important;
        }

        #form-manual .btn {
            width: 100%;
            font-size: 13px;
        }

        /* Filter tanggal */
        form .col-md-4,
        form .col-auto {
            width: 100%;
        }

        form .col-auto .btn {
            width: 100%;
        }

        /* Form absensi */
        #form-manual .form-select,
        #form-manual .form-control {
            min-width: 130px;
            font-size: 13px;
        }

        /* Tabel */
        .table {
            min-width: 700px;
            font-size: 12px;
        }

        .table th,
        .table td {
            padding: 8px;
        }

        .badge {
            font-size: 11px;
        }

        .btn {
            font-size: 13px;
        }

        .alert {
            font-size: 13px;
        }
    }

    /* HP KECIL */
    @media (max-width: 380px) {

        .container-fluid {
            padding: 9px !important;
        }

        .header {
            padding: 13px;
        }

        .header h3 {
            font-size: 16px;
        }

        .stat-card .card-body {
            padding: 11px 7px;
            gap: 7px !important;
        }

        .stat-card .fs-2 {
            font-size: 19px !important;
        }

        .stat-card h3 {
            font-size: 19px;
        }

        .stat-card .card-body div {
            font-size: 11px;
        }
    }

    /* CETAK */
    @media print {

        .no-print {
            display: none !important;
        }

        body {
            background: white !important;
            overflow: visible;
        }

        .container-fluid {
            padding: 0 !important;
        }

        .header {
            background: white !important;
            color: black !important;
            border: 1px solid #ccc;
            padding: 12px;
        }

        .panel,
        .stat-card {
            box-shadow: none !important;
        }

        .table-responsive {
            overflow: visible !important;
        }

        .table {
            min-width: 100% !important;
            font-size: 11px;
        }

        .table th,
        .table td {
            padding: 6px;
        }
    }
</style>

</head>

<body>
<div class="container-fluid p-3 p-md-4">

    <!-- HEADER -->
    <div class="header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
         <div>
             <h3 class="mb-1">Sistem Absensi Siswa QR Code</h3>
                <div>SMPN 01 Teriak</div>

                <div class="mt-1">
                    Tanggal: <?= h(formatTanggal($tanggal)) ?>
                </div>
            </div>

            <a href="dashboard.php" class="btn btn-light no-print">
                <i class="fas fa-arrow-left me-2"></i>
                Kembali ke Dashboard
            </a>
        </div>
    </div>


    <!-- PESAN -->
    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= h($jenis_pesan) ?> alert-dismissible fade show">
            <?= h($pesan) ?>

            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- TOMBOL ABSENSI MANUAL -->
    <div class="card panel mb-4 no-print">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="mb-1">Pencatatan Ketidakhadiran</h5>
                <p class="text-muted mb-0">
                    Tandai siswa yang belum scan QR Code sebagai Izin, Sakit, atau Alpa.
                </p>
            </div>

            <a href="#form-manual" class="btn btn-warning btn-lg">
                <i class="fas fa-pen-to-square me-1"></i>
                Input Izin, Sakit & Alpha
            </a>
        </div>
    </div>

    <!-- FILTER TANGGAL -->
    <div class="card panel mb-4 no-print">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="tanggal" class="form-label">
                        Tanggal Absensi
                    </label>

                    <input type="date"
                           id="tanggal"
                           name="tanggal"
                           class="form-control"
                           value="<?= h($tanggal) ?>"
                           required>

                    <div class="form-text">
                        Tanggal dipilih:
                        <?= h(formatTanggal($tanggal)) ?>
                    </div>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i>
                        Tampilkan
                    </button>
                </div>

                <div class="col-auto">
                    <button type="button"
                            onclick="window.print()"
                            class="btn btn-secondary">
                        <i class="fas fa-print me-1"></i>
                        Cetak Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- KARTU STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card" style="background:#2874d8;">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="fas fa-users fs-2"></i>
                    <div>
                        <h3 class="fw-bold mb-0"><?= (int)$total_siswa ?></h3>
                        <div>Total Siswa</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card" style="background:#27ae60;">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="fas fa-check-circle fs-2"></i>
                    <div>
                        <h3 class="fw-bold mb-0">
                            <?= (int)$statistik['Hadir'] ?>
                        </h3>
                        <div>Hadir</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card" style="background:#ffc533; color:#333;">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="fas fa-clock fs-2"></i>
                    <div>
                        <h3 class="fw-bold mb-0">
                            <?= (int)$statistik['Terlambat'] ?>
                        </h3>
                        <div>Terlambat</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card" style="background:#36b5e5;">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="fas fa-file-medical fs-2"></i>
                    <div>
                        <h3 class="fw-bold mb-0">
                            <?= (int)$statistik['Izin'] ?>
                        </h3>
                        <div>Izin</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card" style="background:#7a8da3;">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="fas fa-notes-medical fs-2"></i>
                    <div>
                        <h3 class="fw-bold mb-0">
                            <?= (int)$statistik['Sakit'] ?>
                        </h3>
                        <div>Sakit</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card" style="background:#ef4d5a;">
                <div class="card-body d-flex align-items-center gap-3">
                    <i class="fas fa-user-times fs-2"></i>
                    <div>
                        <h3 class="fw-bold mb-0">
                            <?= (int)$jumlah_alpa ?>
                        </h3>
                        <div>Alpa</div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- FORM ABSENSI MANUAL -->
    <div class="card panel mb-4 no-print" id="form-manual">
        <div class="card-header bg-warning">
            <strong>Form Input: Izin, Sakit, dan Alpa</strong>
        </div>

        <div class="card-body">
            <?php if (empty($daftar_siswa)): ?>
                <div class="alert alert-info mb-0">
                    Belum ada data siswa di kelas ini. Periksa data siswa
                    dan pastikan kelas siswa sama dengan kelas guru.
                </div>
            <?php else: ?>
                <form method="post" action="absensi.php">
                    <input type="hidden"
                           name="tanggal"
                           value="<?= h($tanggal) ?>">

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                            <tr>
                                <th style="width:50px">No.</th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Status Saat Ini</th>
                                <th style="min-width:150px">Status Manual</th>
                                <th>Keterangan</th>
                            </tr>
                            </thead>

                            <tbody>
                            <?php foreach ($daftar_siswa as $i => $siswa): ?>
                                <?php
                                $sudah_scan =
                                    !empty($siswa['jam_masuk']) &&
                                    $siswa['jam_masuk'] !== '00:00:00';

                                $status_sekarang =
                                    $siswa['status_absensi'] ?? '';
                                ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>

                                    <td><?= h($siswa['nis'] ?? '-') ?></td>

                                    <td><?= h($siswa['nama_siswa']) ?></td>

                                    <td>
                                        <?php if ($sudah_scan): ?>
                                            <span class="badge bg-success">
                                                <?= h($status_sekarang ?: 'Hadir') ?>
                                                - Sudah Scan
                                            </span>
                                        <?php elseif ($status_sekarang !== ''): ?>
                                            <span class="badge bg-info text-dark">
                                                <?= h($status_sekarang) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                Belum Absen
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($sudah_scan): ?>
                                            <span class="text-success">
                                                Absensi QR tersimpan
                                            </span>
                                        <?php else: ?>
                                            <select
                                                name="status[<?= (int)$siswa['id'] ?>]"
                                                class="form-select">

                                                <option value="">-- Pilih --</option>

                                                <option value="Izin"
                                                    <?= $status_sekarang === 'Izin' ? 'selected' : '' ?>>
                                                    Izin
                                                </option>

                                                <option value="Sakit"
                                                    <?= $status_sekarang === 'Sakit' ? 'selected' : '' ?>>
                                                    Sakit
                                                </option>

                                                <option value="Alpa"
                                                    <?= $status_sekarang === 'Alpa' ? 'selected' : '' ?>>
                                                    Alpa
                                                </option>
                                            </select>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if (!$sudah_scan): ?>
                                            <input type="text"
                                                   name="keterangan[<?= (int)$siswa['id'] ?>]"
                                                   class="form-control"
                                                   placeholder="Opsional"
                                                   value="<?= h($siswa['keterangan'] ?? '') ?>">
                                        <?php else: ?>
                                            <?= h($siswa['keterangan'] ?? '-') ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <button type="submit"
                            name="simpan_manual"
                            value="1"
                            class="btn btn-success">
                        <i class="fas fa-save me-1"></i>
                        Simpan Pencatatan Ketidakhadiran
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- LAPORAN ABSENSI -->
    <div class="card panel">
        <div class="card-header">
            <strong>
                Daftar Absensi Siswa -
                <?= h(formatTanggal($tanggal)) ?>
            </strong>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead>
                    <tr>
                        <th>No.</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Jam Masuk</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if (empty($daftar_siswa)): ?>
                        <tr>
                            <td colspan="6" class="text-center">
                                Belum ada data siswa.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftar_siswa as $i => $siswa): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= h($siswa['nis'] ?? '-') ?></td>
                                <td><?= h($siswa['nama_siswa']) ?></td>
                                <td><?= h($siswa['jam_masuk'] ?? '-') ?></td>
                                <td>
                                    <?php if (!empty($siswa['status_absensi'])): ?>
                                        <?= h($siswa['status_absensi']) ?>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            Belum Absen
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= h($siswa['keterangan'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
