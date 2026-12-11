
<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$query = mysqli_query(
    $conn,
    "SELECT siswa.*, kelas.nama_kelas
     FROM siswa
     LEFT JOIN kelas ON siswa.id_kelas = kelas.id
     WHERE siswa.id = '$id'"
);

if (!$query) {
    die("Gagal mengambil data siswa: " . mysqli_error($conn));
}

$siswa = mysqli_fetch_assoc($query);

if (!$siswa) {
    die("Data siswa tidak ditemukan");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Cetak Kartu Siswa</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;
    background: #e9edf2;
    font-family: Arial, sans-serif;
    color: #222;
}

/* =================================
   TOMBOL
================================= */

.toolbar {
    text-align: center;
    margin-bottom: 20px;
}

button,
.btn-kembali {
    display: inline-block;
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    color: white;
    background: #0d6efd;
    text-decoration: none;
    font-size: 14px;
    cursor: pointer;
    margin: 4px;
}

button:hover {
    background: #084298;
}

.btn-kembali {
    background: #6c757d;
}

/* =================================
   KARTU
================================= */

.kartu {
    width: 60mm;
    height: 86mm;
    margin: 20px auto;
    background: white;
    border: 1px solid #173b70;
    border-radius: 4mm;
    padding: 2mm;
    text-align: center;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0,0,0,.15);
}

/* =================================
   HEADER BIRU
================================= */

.header {
    background: #0d6efd;
    color: white;
    margin: -2mm -2mm 1.5mm;
    padding: 1.8mm 2mm;
    border-radius: 3mm 3mm 0 0;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.header-logos {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1.5mm;
}

.logo {
    width: 10mm;
    height: 10mm;
    flex-shrink: 0;
    object-fit: contain;
    background: white;
    border-radius: 2mm;
    padding: 1mm;
}

.header-text {
    flex: 1;
    text-align: center;
    color: white;
}

.header-text h3 {
    font-size: 8pt;
    margin: 0 0 1mm;
}

.header-text p {
    font-size: 6pt;
    margin: 0.5mm 0;
}

/* =================================
   KOP KARTU
================================= */

.kop {
    border-bottom: 1.5px solid #173b70;
    padding-bottom: 1mm;
    margin-bottom: 1mm;
}

.judul {
    font-size: 8pt;
    font-weight: bold;
    color: #173b70;
}

/* =================================
   ISI KARTU
================================= */

.isi {
    text-align: center;
}

/* =================================
   FOTO SISWA
================================= */

.foto {
    display: block;
    width: 13mm;
    height: 15mm;
    object-fit: cover;
    border: 1px solid #ccc;
    margin: 0 auto 0.5mm;
}

.foto-kosong {
    width: 13mm;
    height: 15mm;
    border: 1px solid #ccc;
    margin: 0 auto 0.5mm;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 5pt;
    color: #777;
}

/* =================================
   NAMA SISWA
================================= */

.nama {
    font-size: 7.5pt;
    font-weight: bold;
    min-height: 3.5mm;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow-wrap: anywhere;
    margin-bottom: 0.5mm;
}

/* =================================
   IDENTITAS
================================= */

.identitas {
    font-size: 6.2pt;
    line-height: 1.25;
    text-align: left;
    margin-top: 0;
}

.identitas div {
    display: flex;
    gap: 1mm;
    margin-bottom: 0.2mm;
}

.identitas strong {
    width: 18mm;
    flex-shrink: 0;
}

.identitas span {
    flex: 1;
    overflow-wrap: anywhere;
}

/* =================================
   QR CODE
================================= */

.qr {
    display: block;
    width: 23mm;
    height: 23mm;
    object-fit: contain;
    margin: 0.5mm auto 0;
}

/* =================================
   TEKS DI BAWAH QR CODE
================================= */

.keterangan {
    font-size: 5.5pt;
    line-height: 1.2;
    margin: 0.5mm auto 0;
    color: #555;
    text-align: center;
    width: 100%;
    padding-bottom: 1mm;
}

/* =================================
   CETAK
================================= */

@page {
    size: A4 portrait;
    margin: 10mm;
}

@media print {

    body {
        padding: 0;
        margin: 0;
        background: white;
    }

    .toolbar {
        display: none !important;
    }

    .kartu {
        width: 60mm;
        height: 86mm;
        margin: 0 auto;
        padding: 2mm;
        overflow: hidden;
        box-shadow: none;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .header {
        background: #0d6efd !important;
        color: white !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

}

</style>

</head>

<body>

<!-- =================================
     TOMBOL CETAK
================================= -->

<div class="toolbar">

    <button onclick="window.print()">
        Cetak Kartu
    </button>

    <a href="barcode.php" class="btn-kembali">
        Kembali
    </a>

</div>

<!-- =================================
     KARTU SISWA
================================= -->

<div class="kartu">

    <!-- HEADER -->

    <div class="header">

        <div class="header-logos">

            <img
                src="../assets/logo-smp.jpeg"
                class="logo"
                alt="Logo Sekolah"
                onerror="this.style.visibility='hidden';"
            >

            <div class="header-text">

                <h3>KARTU ABSENSI</h3>

                <p>SMP NEGERI 01 TERIAK</p>

                <p>KABUPATEN BENGKAYANG</p>

            </div>

            <img
                src="../assets/tut-wuri-handayani.webp"
                class="logo"
                alt="Logo Tut Wuri Handayani"
                onerror="this.style.visibility='hidden';"
            >

        </div>

    </div>

    <!-- KOP KARTU -->

    <div class="kop">

        <div class="judul">
            IDENTITAS SISWA
        </div>

    </div>

    <div class="isi">

        <!-- FOTO SISWA -->

        <?php if (!empty($siswa['foto'])) { ?>

            <img
                src="../uploads/siswa/<?= htmlspecialchars($siswa['foto']); ?>"
                class="foto"
                alt="Foto Siswa"
            >

        <?php } else { ?>

            <div class="foto-kosong">
                FOTO SISWA
            </div>

        <?php } ?>

        <!-- NAMA SISWA -->

        <div class="nama">

            <?= htmlspecialchars($siswa['nama_siswa'] ?? '-'); ?>

        </div>

        <!-- IDENTITAS SISWA -->

        <div class="identitas">

            <div>
                <strong>NIS</strong>
                <span>: <?= htmlspecialchars($siswa['nis'] ?? '-'); ?></span>
            </div>

            <div>
                <strong>Alamat</strong>
                <span>: <?= htmlspecialchars($siswa['alamat'] ?? '-'); ?></span>
            </div>

            <div>
                <strong>Kelas</strong>
                <span>: <?= htmlspecialchars($siswa['nama_kelas'] ?? '-'); ?></span>
            </div>

            <div>
                <strong>Jenis Kelamin</strong>
                <span>: <?= htmlspecialchars($siswa['jk'] ?? '-'); ?></span>
            </div>

        </div>

        <!-- QR CODE -->

        <?php if (!empty($siswa['barcode'])) { ?>

            <img
                src="../uploads/barcode/<?= htmlspecialchars($siswa['barcode']); ?>"
                class="qr"
                alt="QR Code Siswa"
            >

            <div class="keterangan">
                Pindai kode ini untuk absensi siswa
            </div>

        <?php } else { ?>

            <div class="keterangan" style="color:red;">
                QR Code belum tersedia
            </div>

        <?php } ?>

    </div>

</div>

</body>
</html>
