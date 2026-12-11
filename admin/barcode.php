
<?php
include '../config/koneksi.php';
require_once '../qrcode/qrlib.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

/* ==================================================
   FOLDER BARCODE
================================================== */
$folderBarcode = "../uploads/barcode/";

if (!is_dir($folderBarcode)) {
    mkdir($folderBarcode, 0775, true);
}

/* ==================================================
   FUNGSI OUTPUT
================================================== */
function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* ==================================================
   FUNGSI NOTIFIKASI
================================================== */
function redirectPesan($pesan) {
    $_SESSION['pesan_barcode'] = $pesan;
    header("Location: barcode.php");
    exit();
}

/* ==================================================
   FUNGSI GENERATE QR
================================================== */
function generateQR($conn, $id, $nis)
{
    global $folderBarcode;

    $id = (int)$id;
    $nis = trim((string)$nis);

    if ($id <= 0 || $nis === '') {
        return false;
    }

    $namaFile = "siswa_" . $id . ".png";
    $path = $folderBarcode . $namaFile;

    try {
        QRcode::png(
            $nis,
            $path,
            QR_ECLEVEL_H,
            8,
            2
        );

        if (!file_exists($path)) {
            return false;
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE siswa SET barcode = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "si", $namaFile, $id);

        $berhasil = mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

        return $berhasil;

    } catch (Throwable $e) {
        return false;
    }
}

/* ==================================================
   GENERATE SATU QR
================================================== */
if (isset($_POST['generate'])) {

    $id = (int)($_POST['id'] ?? 0);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, nis FROM siswa WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $siswa = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($stmt);

    if ($siswa) {

        if (generateQR($conn, $siswa['id'], $siswa['nis'])) {
            redirectPesan("QR Code " . $siswa['nis'] . " berhasil dibuat.");
        }

        redirectPesan("Gagal membuat QR Code siswa.");
    }

    redirectPesan("Data siswa tidak ditemukan.");
}

/* ==================================================
   GENERATE SEMUA QR
================================================== */
if (isset($_POST['generate_semua'])) {

    $dataGenerate = mysqli_query(
        $conn,
        "SELECT id, nis FROM siswa ORDER BY nama_siswa ASC"
    );

    $berhasil = 0;
    $gagal = 0;

    while ($d = mysqli_fetch_assoc($dataGenerate)) {

        if (generateQR($conn, $d['id'], $d['nis'])) {
            $berhasil++;
        } else {
            $gagal++;
        }
    }

    redirectPesan(
        "$berhasil QR Code berhasil dibuat. $gagal gagal dibuat."
    );
}

/* ==================================================
   DATA SISWA
================================================== */
$data = mysqli_query(
    $conn,
    "SELECT siswa.*, kelas.nama_kelas
     FROM siswa
     LEFT JOIN kelas ON siswa.id_kelas = kelas.id
     ORDER BY siswa.nama_siswa ASC"
);

if (!$data) {
    die("Query data siswa gagal: " . h(mysqli_error($conn)));
}

$totalSiswa = mysqli_num_rows($data);

$jumlahQR = 0;
$jumlahBelum = 0;

mysqli_data_seek($data, 0);

while ($row = mysqli_fetch_assoc($data)) {
    if (
        !empty($row['barcode']) &&
        file_exists($folderBarcode . basename($row['barcode']))
    ) {
        $jumlahQR++;
    } else {
        $jumlahBelum++;
    }
}

mysqli_data_seek($data, 0);
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>QR Code Siswa - SMPN 01 Teriak</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<style>

* {
    box-sizing: border-box;
}

body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
    color: #263445;
}

.main-container {
    width: 100%;
    max-width: 1600px;
    margin: auto;
    padding: 25px;
}

/* HEADER */

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.page-title {
    color: #123b70;
    font-size: 25px;
    font-weight: 700;
    margin-bottom: 5px;
}

.page-subtitle {
    color: #718096;
    font-size: 14px;
    margin: 0;
}

.header-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

/* CARD */

.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.06);
}

.card-body {
    padding: 22px;
}

/* STATISTIK */

.stat-card {
    border-radius: 12px;
    padding: 18px;
    color: white;
    min-height: 105px;
}

.stat-card h3 {
    font-size: 26px;
    font-weight: bold;
    margin: 0;
}

.stat-card p {
    font-size: 13px;
    margin: 5px 0 0;
    opacity: .9;
}

.stat-total {
    background: linear-gradient(135deg, #1769aa, #123b70);
}

.stat-berhasil {
    background: linear-gradient(135deg, #198754, #116b42);
}

.stat-belum {
    background: linear-gradient(135deg, #dc3545, #a71d2a);
}

/* BUTTON */

.btn {
    border-radius: 7px;
}

.action-buttons {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}

/* QR */

.qr {
    width: 90px;
    height: 90px;
    object-fit: contain;
    background: white;
    padding: 4px;
    border: 1px solid #e5e7eb;
    border-radius: 7px;
}

/* TABLE */

.table-responsive {
    width: 100%;
    overflow-x: auto;
}

#tabelBarcode {
    width: 100% !important;
    white-space: nowrap;
}

.table thead th {
    background: #eaf1fb;
    color: #123b70;
    vertical-align: middle;
    font-size: 13px;
}

.table tbody td {
    vertical-align: middle;
    font-size: 13px;
}

.qr-cell {
    text-align: center;
}

/* DATATABLES */

.dataTables_wrapper .dataTables_filter input,
.dataTables_wrapper .dataTables_length select {
    border: 1px solid #ced4da;
    border-radius: 6px;
    padding: 6px 9px;
}

/* ALERT */

.alert {
    border-radius: 10px;
}

/* TABLET */

@media (max-width: 991px) {

    .main-container {
        padding: 18px;
    }

    .card-body {
        padding: 17px;
    }

}

/* HP */

@media (max-width: 768px) {

    .main-container {
        padding: 13px;
    }

    .page-header {
        align-items: stretch;
        margin-bottom: 18px;
    }

    .page-title {
        font-size: 21px;
    }

    .header-actions {
        width: 100%;
    }

    .header-actions .btn {
        flex: 1;
        font-size: 13px;
    }

    .card-body {
        padding: 12px;
    }

    .stat-card {
        padding: 14px;
        min-height: 90px;
    }

    .stat-card h3 {
        font-size: 22px;
    }

    .stat-card p {
        font-size: 12px;
    }

    .action-area {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .action-area .btn {
        width: 100%;
    }

    .qr {
        width: 75px;
        height: 75px;
    }

    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter {
        width: 100%;
        text-align: left !important;
        margin-bottom: 12px;
    }

    .dataTables_wrapper .dataTables_filter input {
        width: 100%;
        margin-left: 0;
        margin-top: 5px;
    }

    .dataTables_wrapper .dataTables_info,
    .dataTables_wrapper .dataTables_paginate {
        text-align: center !important;
        margin-top: 10px;
    }

    .dataTables_wrapper .dataTables_paginate .pagination {
        justify-content: center;
        flex-wrap: wrap;
    }

}

/* HP KECIL */

@media (max-width: 420px) {

    .main-container {
        padding: 10px;
    }

    .page-title {
        font-size: 19px;
    }

    .page-subtitle {
        font-size: 12px;
    }

    .header-actions .btn {
        padding: 8px 7px;
        font-size: 12px;
    }

    .card-body {
        padding: 10px;
    }

    .qr {
        width: 65px;
        height: 65px;
    }

}

</style>

</head>

<body>

<div class="main-container">

    <!-- HEADER -->
    <div class="page-header">

        <div>

            <h3 class="page-title">
                <i class="fa fa-qrcode me-2"></i>
                QR Code Siswa
            </h3>

            <p class="page-subtitle">
                Pengelolaan QR Code siswa SMPN 01 TERIAK
            </p>

        </div>

        <div class="header-actions">

            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fa fa-home me-1"></i>
                Dashboard
            </a>

            <a href="../logout.php"
               class="btn btn-danger"
               onclick="return confirm('Yakin ingin logout?')">

                <i class="fa fa-sign-out-alt me-1"></i>
                Logout

            </a>

        </div>

    </div>

    <!-- NOTIFIKASI -->
    <?php if (isset($_SESSION['pesan_barcode'])) { ?>

        <div class="alert alert-success alert-dismissible fade show">

            <i class="fa fa-check-circle me-2"></i>

            <?= h($_SESSION['pesan_barcode']) ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>

        </div>

    <?php
        unset($_SESSION['pesan_barcode']);
    }
    ?>

    <!-- TOMBOL AKSI -->
    <div class="action-area d-flex flex-wrap gap-2 mb-3">

        <form method="POST"
              onsubmit="return confirm('Buat atau perbarui QR Code untuk seluruh siswa?')">

            <button type="submit"
                    name="generate_semua"
                    class="btn btn-success">

                <i class="fa fa-qrcode me-1"></i>
                Buat Semua QR

            </button>

        </form>

        <a href="cetak_semua_barcode.php"
           target="_blank"
           class="btn btn-primary"
           onclick="return confirm('Cetak kartu QR Code seluruh siswa?')">

            <i class="fa fa-print me-1"></i>
            Cetak Semua Kartu

        </a>

    </div>

    <!-- TABEL -->
    <div class="card">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                <h5 class="fw-bold mb-0">

                    <i class="fa fa-list me-2 text-primary"></i>
                    Daftar QR Code Siswa

                </h5>

                <span class="badge bg-primary">
                    <?= $totalSiswa ?> Siswa
                </span>

            </div>

            <div class="table-responsive">

                <table id="tabelBarcode"
                       class="table table-bordered table-striped table-hover align-middle">

                    <thead>

                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>QR Code</th>
                            <th>Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    while ($d = mysqli_fetch_assoc($data)) {
                    ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>
                                <?= h($d['nis']) ?>
                            </td>

                            <td class="fw-semibold">
                                <?= h($d['nama_siswa']) ?>
                            </td>

                            <td>
                                <?= h($d['nama_kelas'] ?? '-') ?>
                            </td>

                            <td class="qr-cell">

                                <?php
                                $fileQR = !empty($d['barcode'])
                                    ? basename($d['barcode'])
                                    : '';

                                $pathQR = $folderBarcode . $fileQR;
                                ?>

                                <?php if ($fileQR !== '' && file_exists($pathQR)) { ?>

                                    <img
                                        src="../uploads/barcode/<?= rawurlencode($fileQR) ?>"
                                        class="qr"
                                        alt="QR Code <?= h($d['nama_siswa']) ?>">

                                    <div class="mt-1">
                                        <span class="badge bg-success">
                                            Sudah Dibuat
                                        </span>
                                    </div>

                                <?php } else { ?>

                                    <span class="badge bg-danger">
                                        Belum Dibuat
                                    </span>

                                <?php } ?>

                            </td>

                            <td>

                                <div class="action-buttons">

                                    <form method="POST">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int)$d['id'] ?>">

                                        <button
                                            type="submit"
                                            name="generate"
                                            class="btn btn-success btn-sm">

                                            <i class="fa fa-qrcode"></i>
                                            Buat

                                        </button>

                                    </form>

                                    <a
                                        href="cetak_barcode.php?id=<?= (int)$d['id'] ?>"
                                        target="_blank"
                                        class="btn btn-primary btn-sm">

                                        <i class="fa fa-print"></i>
                                        Cetak

                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<!-- JAVASCRIPT -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script>

$(document).ready(function() {

    $('#tabelBarcode').DataTable({

        scrollX: true,
        autoWidth: false,
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50, 100],
        order: [],

        language: {

            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            zeroRecords: "Data siswa tidak ditemukan",
            emptyTable: "Belum ada data siswa",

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
