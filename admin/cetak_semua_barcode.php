
<?php
session_start();
include '../config/koneksi.php';

/* =========================================
   CEK HAK AKSES
========================================= */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

/* =========================================
   FUNGSI KEAMANAN OUTPUT
========================================= */
function e($value) {
    return htmlspecialchars((string)($value ?? '-'), ENT_QUOTES, 'UTF-8');
}

/* =========================================
   VALIDASI NAMA FILE
========================================= */
function namaFile($file) {
    $file = basename((string)$file);

    // Hanya izinkan nama file yang aman
    if ($file === '' || $file === '.' || $file === '..') {
        return '';
    }

    return rawurlencode($file);
}

/* =========================================
   AMBIL SELURUH DATA SISWA
========================================= */
$query = mysqli_query(
    $conn,
    "SELECT siswa.*, kelas.nama_kelas
     FROM siswa
     LEFT JOIN kelas ON siswa.id_kelas = kelas.id
     ORDER BY kelas.nama_kelas ASC, siswa.nama_siswa ASC"
);

if (!$query) {
    die("Gagal mengambil data siswa: " . e(mysqli_error($conn)));
}

$siswaSemua = [];

while ($d = mysqli_fetch_assoc($query)) {
    $siswaSemua[] = $d;
}

if (empty($siswaSemua)) {
    die("
        <div style='font-family:Arial;text-align:center;margin-top:50px;'>
            <h3>Belum ada data siswa untuk dicetak.</h3>
            <a href='barcode.php'>Kembali</a>
        </div>
    ");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Cetak Semua Kartu Pelajar - SMPN 01 Teriak</title>

<style>

/* =========================================
   RESET
========================================= */
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;
    font-family: Arial, sans-serif;
    background: #e9edf2;
    color: #222;
}

/* =========================================
   TOOLBAR
========================================= */
.toolbar {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
}

.toolbar button,
.toolbar a {
    background: #0d6efd;
    color: white;
    border: none;
    padding: 12px 22px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 14px;
    text-decoration: none;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    min-height: 42px;
    transition: .2s;
}

.toolbar button:hover {
    background: #084298;
}

.toolbar a {
    background: #6c757d;
}

.toolbar a:hover {
    background: #565e64;
}

/* =========================================
   JUMLAH SISWA
========================================= */
.jumlah-siswa {
    text-align: center;
    margin-bottom: 20px;
    color: #555;
    font-size: 14px;
}

/* =========================================
   CONTAINER KARTU
========================================= */
.kartu-container {
    display: grid;
    grid-template-columns: repeat(3, 60mm);
    justify-content: center;
    align-items: start;
    gap: 5mm;
}

/* =========================================
   KARTU
========================================= */
.kartu {
    width: 60mm;
    height: 86mm;
    border: 1px solid #173b70;
    border-radius: 4mm;
    background: white;
    padding: 2mm;
    text-align: center;
    position: relative;
    overflow: hidden;
    break-inside: avoid;
    page-break-inside: avoid;
    box-shadow: 0 3px 10px rgba(0,0,0,.10);
}

/* =========================================
   HEADER BIRU
========================================= */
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
    min-width: 0;
    text-align: center;
    color: white;
}

.header-text h3 {
    font-size: 8pt;
    margin: 0 0 1mm;
}

.header-text p {
    font-size: 6pt;
    margin: .5mm 0;
}

/* =========================================
   KOP KARTU
========================================= */
.kop {
    border-bottom: 1.5px solid #173b70;
    padding-bottom: 1mm;
    margin-bottom: 1mm;
}

.judul {
    font-size: 8pt;
    font-weight: bold;
    margin: .5mm 0;
    color: #173b70;
}

/* =========================================
   FOTO SISWA
========================================= */
.foto {
    width: 13mm;
    height: 15mm;
    object-fit: cover;
    border: 1px solid #ccc;
    margin: 0 auto .5mm;
    display: block;
}

.foto-kosong {
    width: 13mm;
    height: 15mm;
    border: 1px solid #ccc;
    margin: 0 auto .5mm;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 5pt;
    color: #777;
}

/* =========================================
   NAMA SISWA
========================================= */
.nama {
    font-size: 7.5pt;
    font-weight: bold;
    min-height: 3.5mm;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow-wrap: anywhere;
    margin-bottom: .5mm;
    line-height: 1.15;
}

/* =========================================
   IDENTITAS SISWA
========================================= */
.identitas {
    font-size: 6.2pt;
    line-height: 1.25;
    text-align: left;
    margin-top: 0;
}

.identitas div {
    display: flex;
    gap: 1mm;
    margin-bottom: .2mm;
}

.identitas strong {
    width: 18mm;
    flex-shrink: 0;
}

.identitas span {
    flex: 1;
    min-width: 0;
    overflow-wrap: anywhere;
}

/* =========================================
   QR CODE
========================================= */
.qr {
    display: block;
    width: 22mm;
    height: 22mm;
    object-fit: contain;
    margin: .5mm auto 0;
}

/* =========================================
   FOOTER KARTU
========================================= */
.footer {
    font-size: 5.5pt;
    line-height: 1.2;
    margin: .5mm auto 0;
    color: #555;
    text-align: center;
    width: 100%;
    padding-bottom: 1mm;
}

.qr-kosong {
    color: #dc3545;
}

/* =========================================
   RESPONSIVE LAPTOP / TABLET
========================================= */
@media screen and (max-width: 1000px) {
    .kartu-container {
        grid-template-columns: repeat(2, 60mm);
        gap: 5mm;
    }
}

@media screen and (max-width: 600px) {
    body {
        padding: 12px;
    }

    .toolbar {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .toolbar button,
    .toolbar a {
        width: 100%;
        padding: 11px 8px;
        font-size: 13px;
    }

    .jumlah-siswa {
        font-size: 13px;
        margin-bottom: 15px;
    }

    .kartu-container {
        grid-template-columns: 1fr;
        justify-items: center;
        gap: 15px;
    }

    .kartu {
        max-width: 100%;
    }
}

/* =========================================
   PENGATURAN CETAK A4
========================================= */
@page {
    size: A4 portrait;
    margin: 10mm;
}

@media print {

    html,
    body {
        padding: 0 !important;
        margin: 0 !important;
        background: white !important;
    }

    .toolbar,
    .jumlah-siswa {
        display: none !important;
    }

    .kartu-container {
        display: grid !important;
        grid-template-columns: repeat(3, 60mm) !important;
        justify-content: center !important;
        align-items: start !important;
        gap: 5mm !important;
    }

    .kartu {
        width: 60mm !important;
        height: 86mm !important;
        padding: 2mm !important;
        margin: 0 !important;
        box-shadow: none !important;
        overflow: hidden !important;
        break-inside: avoid !important;
        page-break-inside: avoid !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .header {
        background: #0d6efd !important;
        color: white !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .logo,
    .foto,
    .qr {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}

</style>
</head>

<body>

<!-- =========================================
     TOMBOL CETAK
========================================= -->
<div class="toolbar">

    <button type="button" onclick="window.print()">
        Cetak Semua Kartu
    </button>

    <a href="barcode.php">
        Kembali
    </a>

</div>

<!-- =========================================
     JUMLAH SISWA
========================================= -->
<div class="jumlah-siswa">
    Total kartu siswa:
    <strong><?= count($siswaSemua); ?> siswa</strong>
</div>

<!-- =========================================
     SEMUA KARTU SISWA
========================================= -->
<div class="kartu-container">

<?php foreach ($siswaSemua as $siswa) { ?>

    <?php
    $foto = namaFile($siswa['foto'] ?? '');
    $barcode = namaFile($siswa['barcode'] ?? '');
    ?>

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

        <!-- FOTO SISWA -->
        <?php if ($foto !== '') { ?>

            <img
                src="../uploads/siswa/<?= e($foto); ?>"
                class="foto"
                alt="Foto Siswa"
                onerror="this.style.display='none';"
            >

        <?php } else { ?>

            <div class="foto-kosong">
                FOTO SISWA
            </div>

        <?php } ?>

        <!-- NAMA SISWA -->
        <div class="nama">
            <?= e($siswa['nama_siswa'] ?? '-'); ?>
        </div>

        <!-- IDENTITAS -->
        <div class="identitas">

            <div>
                <strong>NIS</strong>
                <span>: <?= e($siswa['nis'] ?? '-'); ?></span>
            </div>

            <div>
                <strong>Alamat</strong>
                <span>: <?= e($siswa['alamat'] ?? '-'); ?></span>
            </div>

            <div>
                <strong>Kelas</strong>
                <span>: <?= e($siswa['nama_kelas'] ?? '-'); ?></span>
            </div>

            <div>
                <strong>Jenis Kelamin</strong>
                <span>: <?= e($siswa['jk'] ?? '-'); ?></span>
            </div>

        </div>

        <!-- QR CODE -->
        <?php if ($barcode !== '') { ?>

            <img
                src="../uploads/barcode/<?= e($barcode); ?>"
                class="qr"
                alt="QR Code Siswa"
                onerror="this.style.display='none';"
            >

            <div class="footer">
                Pindai kode ini untuk absensi siswa
            </div>

        <?php } else { ?>

            <div class="footer qr-kosong">
                QR Code belum tersedia
            </div>

        <?php } ?>

    </div>

<?php } ?>

</div>

</body>
</html>
