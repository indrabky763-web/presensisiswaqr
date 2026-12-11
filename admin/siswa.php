<?php
include '../config/koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

/* ==================================================
   FUNGSI BANTU
================================================== */
function kembali($pesan)
{
    $_SESSION['pesan_siswa'] = $pesan;
    header("Location: siswa.php");
    exit;
}

function e($nilai)
{
    return htmlspecialchars((string)($nilai ?? ''), ENT_QUOTES, 'UTF-8');
}

function ukuranIniKeByte($nilai)
{
    $nilai = trim((string)$nilai);
    $angka = (float)$nilai;
    $satuan = strtolower(substr($nilai, -1));

    switch ($satuan) {
        case 'g':
            $angka *= 1024;
        case 'm':
            $angka *= 1024;
        case 'k':
            $angka *= 1024;
    }

    return (int)$angka;
}

/* ==================================================
   DETEKSI POST MELEBIHI post_max_size
================================================== */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    empty($_POST) &&
    empty($_FILES) &&
    isset($_SERVER['CONTENT_LENGTH'])
) {
    $contentLength = (int)$_SERVER['CONTENT_LENGTH'];
    $batasPost = ukuranIniKeByte(ini_get('post_max_size'));

    if ($batasPost > 0 && $contentLength > $batasPost) {
        kembali('Upload gagal karena ukuran file melebihi batas post_max_size PHP. Tingkatkan pengaturan php.ini.');
    }
}

/* ==================================================
   DOWNLOAD TEMPLATE CSV
================================================== */
if (isset($_GET['template'])) {

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="template_import_siswa.csv"');

    $output = fopen('php://output', 'w');

    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($output, ['NIS', 'Nama Siswa', 'Kelas', 'JK', 'Alamat'], ';');
    fputcsv($output, ['12345', 'Andi Saputra', 'VII A', 'L', 'Teriak'], ';');
    fputcsv($output, ['12346', 'Siti Aminah', 'VII A', 'P', 'Teriak'], ';');

    fclose($output);
    exit;
}

/* ==================================================
   IMPORT DATA SISWA
================================================== */
if (isset($_POST['import'])) {

    if (!isset($_FILES['file_excel'])) {
        kembali('File tidak diterima PHP. Periksa post_max_size pada php.ini.');
    }

    $file = $_FILES['file_excel'];

    $pesanErrorUpload = [
        UPLOAD_ERR_INI_SIZE    => 'File melebihi upload_max_filesize pada php.ini.',
        UPLOAD_ERR_FORM_SIZE   => 'File melebihi batas ukuran form.',
        UPLOAD_ERR_PARTIAL     => 'Upload file terpotong. Silakan upload ulang.',
        UPLOAD_ERR_NO_FILE    => 'Anda belum memilih file.',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary PHP tidak ditemukan.',
        UPLOAD_ERR_CANT_WRITE => 'PHP gagal menulis file ke server.',
        UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh ekstensi PHP.'
    ];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        kembali($pesanErrorUpload[$file['error']] ?? 'Terjadi kesalahan upload file.');
    }

    $namaFile = $file['name'];
    $tmpFile  = $file['tmp_name'];
    $ukuran   = (int)$file['size'];
    $ext      = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));

    if (!is_uploaded_file($tmpFile)) {
        kembali('File upload tidak valid.');
    }

    if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
        kembali('Format file harus XLSX, XLS, atau CSV.');
    }

    if ($ukuran > 20 * 1024 * 1024) {
        kembali('Ukuran file maksimal 20 MB.');
    }

    if (!file_exists('../vendor/autoload.php')) {
        kembali('PhpSpreadsheet belum terpasang. Jalankan composer require phpoffice/phpspreadsheet.');
    }

    require_once '../vendor/autoload.php';

    try {

        $rows = [];

        /* =========================================
           MEMBACA CSV
        ========================================= */
        if ($ext === 'csv') {

            $handle = fopen($tmpFile, 'r');

            if (!$handle) {
                kembali('File CSV tidak dapat dibuka.');
            }

            $barisPertama = fgets($handle);

            if ($barisPertama === false) {
                fclose($handle);
                kembali('File CSV kosong.');
            }

            $jumlahKoma  = substr_count($barisPertama, ',');
            $jumlahTitik  = substr_count($barisPertama, ';');
            $jumlahTab    = substr_count($barisPertama, "\t");

            if ($jumlahTitik >= $jumlahKoma && $jumlahTitik >= $jumlahTab) {
                $delimiter = ';';
            } elseif ($jumlahTab >= $jumlahKoma) {
                $delimiter = "\t";
            } else {
                $delimiter = ',';
            }

            rewind($handle);

            $nomorBaris = 0;

            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {

                $nomorBaris++;

                if ($nomorBaris === 1) {
                    continue;
                }

                $data = array_pad($data, 5, '');

                $rows[] = [
                    trim((string)$data[0]),
                    trim((string)$data[1]),
                    trim((string)$data[2]),
                    trim((string)$data[3]),
                    trim((string)$data[4])
                ];
            }

            fclose($handle);

        } else {

            /* =====================================
               MEMBACA XLSX / XLS
            ===================================== */
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($tmpFile);
            $reader->setReadDataOnly(true);

            $spreadsheet = $reader->load($tmpFile);
            $sheet = $spreadsheet->getActiveSheet();
            $barisTerakhir = $sheet->getHighestDataRow();

            for ($i = 2; $i <= $barisTerakhir; $i++) {

                $rows[] = [
                    trim((string)$sheet->getCell('A' . $i)->getFormattedValue()),
                    trim((string)$sheet->getCell('B' . $i)->getFormattedValue()),
                    trim((string)$sheet->getCell('C' . $i)->getFormattedValue()),
                    trim((string)$sheet->getCell('D' . $i)->getFormattedValue()),
                    trim((string)$sheet->getCell('E' . $i)->getFormattedValue())
                ];
            }

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }

        if (empty($rows)) {
            kembali('File tidak memiliki data siswa.');
        }

        /* =========================================
           DATA KELAS
        ========================================= */
        $daftarKelasImport = [];

        $queryKelas = mysqli_query(
            $conn,
            "SELECT id, nama_kelas FROM kelas"
        );

        if (!$queryKelas) {
            kembali('Gagal mengambil data kelas: ' . mysqli_error($conn));
        }

        while ($kelas = mysqli_fetch_assoc($queryKelas)) {

            $key = strtolower(trim($kelas['nama_kelas']));
            $key = preg_replace('/\s+/', ' ', $key);

            $daftarKelasImport[$key] = (int)$kelas['id'];
        }

        /* =========================================
           PERSIAPAN QUERY
        ========================================= */
        $berhasil = 0;
        $dilewati = 0;
        $daftarGagal = [];
        $nisDalamFile = [];

        $cekNis = mysqli_prepare(
            $conn,
            "SELECT id FROM siswa WHERE nis = ? LIMIT 1"
        );

        $insertSiswa = mysqli_prepare(
            $conn,
            "INSERT INTO siswa
            (nis, nama_siswa, jk, alamat, id_kelas, foto)
            VALUES (?, ?, ?, ?, ?, '')"
        );

        if (!$cekNis || !$insertSiswa) {
            kembali('Gagal menyiapkan query import: ' . mysqli_error($conn));
        }

        mysqli_begin_transaction($conn);

        try {

            foreach ($rows as $index => $row) {

                $nomorBaris = $index + 2;

                $nis       = trim((string)$row[0]);
                $nama      = trim((string)$row[1]);
                $namaKelas = trim((string)$row[2]);
                $jk        = strtoupper(trim((string)$row[3]));
                $alamat    = trim((string)$row[4]);

                $nis = preg_replace('/^\xEF\xBB\xBF/', '', $nis);

                if (
                    $nis === '' &&
                    $nama === '' &&
                    $namaKelas === '' &&
                    $jk === '' &&
                    $alamat === ''
                ) {
                    continue;
                }

                if ($nis === '' || $nama === '' || $namaKelas === '') {

                    $dilewati++;
                    $daftarGagal[] = "Baris $nomorBaris: NIS, nama, atau kelas kosong.";
                    continue;
                }

                if (!in_array($jk, ['L', 'P'], true)) {

                    $dilewati++;
                    $daftarGagal[] = "Baris $nomorBaris: JK harus L atau P.";
                    continue;
                }

                $keyKelas = strtolower(trim($namaKelas));
                $keyKelas = preg_replace('/\s+/', ' ', $keyKelas);

                if (!isset($daftarKelasImport[$keyKelas])) {

                    $dilewati++;
                    $daftarGagal[] = "Baris $nomorBaris: Kelas '$namaKelas' tidak ditemukan.";
                    continue;
                }

                $idKelas = $daftarKelasImport[$keyKelas];

                if (isset($nisDalamFile[$nis])) {

                    $dilewati++;
                    $daftarGagal[] = "Baris $nomorBaris: NIS $nis duplikat dalam file.";
                    continue;
                }

                $nisDalamFile[$nis] = true;

                mysqli_stmt_bind_param($cekNis, "s", $nis);

                if (!mysqli_stmt_execute($cekNis)) {
                    throw new Exception(
                        "Gagal memeriksa NIS $nis: " .
                        mysqli_stmt_error($cekNis)
                    );
                }

                mysqli_stmt_store_result($cekNis);

                if (mysqli_stmt_num_rows($cekNis) > 0) {

                    $dilewati++;
                    $daftarGagal[] = "Baris $nomorBaris: NIS $nis sudah terdaftar.";
                    mysqli_stmt_free_result($cekNis);
                    continue;
                }

                mysqli_stmt_free_result($cekNis);

                mysqli_stmt_bind_param(
                    $insertSiswa,
                    "ssssi",
                    $nis,
                    $nama,
                    $jk,
                    $alamat,
                    $idKelas
                );

                if (mysqli_stmt_execute($insertSiswa)) {

                    $berhasil++;

                } else {

                    $dilewati++;
                    $daftarGagal[] =
                        "Baris $nomorBaris: Gagal menyimpan NIS $nis. " .
                        "Penyebab: " . mysqli_stmt_error($insertSiswa);
                }
            }

            mysqli_commit($conn);

        } catch (Throwable $ex) {

            mysqli_rollback($conn);
            throw $ex;
        }

        mysqli_stmt_close($cekNis);
        mysqli_stmt_close($insertSiswa);

        $pesan = "IMPORT SELESAI\n";
        $pesan .= "Berhasil: $berhasil siswa\n";
        $pesan .= "Dilewati: $dilewati siswa";

        if (!empty($daftarGagal)) {

            $pesan .= "\n\nDETAIL DATA YANG DILEWATI:\n";
            $pesan .= implode("\n", array_slice($daftarGagal, 0, 20));

            if (count($daftarGagal) > 20) {
                $pesan .= "\nDan " . (count($daftarGagal) - 20) . " data lainnya.";
            }
        }

        kembali($pesan);

    } catch (Throwable $ex) {

        kembali('Gagal memproses file: ' . $ex->getMessage());
    }
}

/* ==================================================
   TAMBAH SISWA
================================================== */
if (isset($_POST['tambah'])) {

    $nis = mysqli_real_escape_string($conn, trim($_POST['nis'] ?? ''));
    $nama_siswa = mysqli_real_escape_string($conn, trim($_POST['nama_siswa'] ?? ''));
    $jk = mysqli_real_escape_string($conn, $_POST['jk'] ?? '');
    $alamat = mysqli_real_escape_string($conn, trim($_POST['alamat'] ?? ''));
    $id_kelas = (int)($_POST['id_kelas'] ?? 0);

    $foto = '';

    if (!empty($_FILES['foto']['name'])) {

        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {

            if (!is_dir('../uploads/siswa/')) {
                mkdir('../uploads/siswa/', 0777, true);
            }

            $foto = uniqid('siswa_', true) . '.' . $ext;

            if (!move_uploaded_file($_FILES['foto']['tmp_name'], "../uploads/siswa/" . $foto)) {
                $foto = '';
            }
        }
    }

    $cek = mysqli_query($conn, "SELECT id FROM siswa WHERE nis='$nis' LIMIT 1");

    if (mysqli_num_rows($cek) > 0) {
        kembali('NIS sudah terdaftar.');
    }

    $simpan = mysqli_query(
        $conn,
        "INSERT INTO siswa
        (nis, nama_siswa, jk, alamat, id_kelas, foto)
        VALUES
        ('$nis', '$nama_siswa', '$jk', '$alamat', '$id_kelas', '$foto')"
    );

    if (!$simpan) {
        kembali('Gagal menambahkan siswa: ' . mysqli_error($conn));
    }

    kembali('Data siswa berhasil ditambahkan.');
}

/* ==================================================
   EDIT SISWA - FIX FORM SUBMIT
================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {

    $id       = (int)($_POST['id'] ?? 0);
    $nis      = trim($_POST['nis'] ?? '');
    $nama     = trim($_POST['nama_siswa'] ?? '');
    $jk      = trim($_POST['jk'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');
    $id_kelas = (int)($_POST['id_kelas'] ?? 0);

    if ($id <= 0 || $nis === '' || $nama === '' || $id_kelas <= 0) {
        kembali('Data edit tidak lengkap atau tidak valid.');
    }

    if (!in_array($jk, ['L', 'P'], true)) {
        kembali('Jenis kelamin tidak valid.');
    }

    // Pastikan siswa ada
    $cekData = mysqli_prepare($conn, "SELECT id FROM siswa WHERE id=? LIMIT 1");
    mysqli_stmt_bind_param($cekData, "i", $id);
    mysqli_stmt_execute($cekData);
    mysqli_stmt_store_result($cekData);

    if (mysqli_stmt_num_rows($cekData) === 0) {
        mysqli_stmt_close($cekData);
        kembali('Data siswa tidak ditemukan.');
    }
    mysqli_stmt_close($cekData);

    // Cek NIS duplikat siswa lain
    $cekNis = mysqli_prepare(
        $conn,
        "SELECT id FROM siswa WHERE nis=? AND id<>? LIMIT 1"
    );

    mysqli_stmt_bind_param($cekNis, "si", $nis, $id);
    mysqli_stmt_execute($cekNis);
    mysqli_stmt_store_result($cekNis);

    if (mysqli_stmt_num_rows($cekNis) > 0) {
        mysqli_stmt_close($cekNis);
        kembali('NIS sudah digunakan oleh siswa lain.');
    }
    mysqli_stmt_close($cekNis);

    // Validasi kelas
    $cekKelas = mysqli_prepare($conn, "SELECT id FROM kelas WHERE id=? LIMIT 1");
    mysqli_stmt_bind_param($cekKelas, "i", $id_kelas);
    mysqli_stmt_execute($cekKelas);
    mysqli_stmt_store_result($cekKelas);

    if (mysqli_stmt_num_rows($cekKelas) === 0) {
        mysqli_stmt_close($cekKelas);
        kembali('Kelas yang dipilih tidak ditemukan.');
    }
    mysqli_stmt_close($cekKelas);

    // Ambil foto lama
    $fotoLama = '';

    $stmtFoto = mysqli_prepare($conn, "SELECT foto FROM siswa WHERE id=?");
    mysqli_stmt_bind_param($stmtFoto, "i", $id);
    mysqli_stmt_execute($stmtFoto);
    mysqli_stmt_bind_result($stmtFoto, $fotoLama);
    mysqli_stmt_fetch($stmtFoto);
    mysqli_stmt_close($stmtFoto);

    // Upload foto baru bila ada
    $fotoBaru = '';
    $adaFotoBaru = false;

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            kembali('Upload foto gagal. Kode error: ' . $_FILES['foto']['error']);
        }

        if ($_FILES['foto']['size'] > 5 * 1024 * 1024) {
            kembali('Ukuran foto maksimal 5 MB.');
        }

        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            kembali('Foto harus berformat JPG, JPEG, PNG, atau WEBP.');
        }

        $infoGambar = @getimagesize($_FILES['foto']['tmp_name']);

        if ($infoGambar === false) {
            kembali('File yang diupload bukan gambar yang valid.');
        }

        if (!is_dir('../uploads/siswa/')) {
            if (!mkdir('../uploads/siswa/', 0777, true)) {
                kembali('Folder upload foto gagal dibuat.');
            }
        }

        $fotoBaru = uniqid('siswa_', true) . '.' . $ext;

        if (!move_uploaded_file($_FILES['foto']['tmp_name'], '../uploads/siswa/' . $fotoBaru)) {
            kembali('Foto gagal disimpan.');
        }

        $adaFotoBaru = true;
    }

    // UPDATE database
    if ($adaFotoBaru) {

        $update = mysqli_prepare(
            $conn,
            "UPDATE siswa
             SET nis=?, nama_siswa=?, jk=?, alamat=?, id_kelas=?, foto=?
             WHERE id=?"
        );

        mysqli_stmt_bind_param(
            $update,
            "ssssisi",
            $nis,
            $nama,
            $jk,
            $alamat,
            $id_kelas,
            $fotoBaru,
            $id
        );

    } else {

        $update = mysqli_prepare(
            $conn,
            "UPDATE siswa
             SET nis=?, nama_siswa=?, jk=?, alamat=?, id_kelas=?
             WHERE id=?"
        );

        mysqli_stmt_bind_param(
            $update,
            "ssssii",
            $nis,
            $nama,
            $jk,
            $alamat,
            $id_kelas,
            $id
        );
    }

    if (!$update) {
        if ($adaFotoBaru && file_exists('../uploads/siswa/' . $fotoBaru)) {
            @unlink('../uploads/siswa/' . $fotoBaru);
        }
        kembali('Gagal menyiapkan update: ' . mysqli_error($conn));
    }

    if (!mysqli_stmt_execute($update)) {

        $errorUpdate = mysqli_stmt_error($update);
        mysqli_stmt_close($update);

        if ($adaFotoBaru && file_exists('../uploads/siswa/' . $fotoBaru)) {
            @unlink('../uploads/siswa/' . $fotoBaru);
        }

        kembali('Gagal mengubah data siswa: ' . $errorUpdate);
    }

    mysqli_stmt_close($update);

    // Hapus foto lama jika berhasil mengganti foto
    if ($adaFotoBaru && !empty($fotoLama)) {

        $fileFotoLama = '../uploads/siswa/' . basename($fotoLama);

        if (file_exists($fileFotoLama)) {
            @unlink($fileFotoLama);
        }
    }

    kembali('Data siswa berhasil diubah.');
}

/* ==================================================
   HAPUS SISWA
================================================== */
if (isset($_GET['hapus'])) {

    $id = (int)$_GET['hapus'];

    $cek = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT foto FROM siswa WHERE id='$id'")
    );

    if ($cek && !empty($cek['foto'])) {
        @unlink("../uploads/siswa/" . basename($cek['foto']));
    }

    mysqli_query($conn, "DELETE FROM siswa WHERE id='$id'");

    kembali('Data siswa berhasil dihapus.');
}

/* ==================================================
   AMBIL DATA KELAS
================================================== */
$daftarKelas = mysqli_query(
    $conn,
    "SELECT * FROM kelas ORDER BY nama_kelas ASC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Data Siswa - SMPN 01 Teriak</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
* { box-sizing: border-box; }

body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
    color: #343a40;
    overflow-x: hidden;
}

.main-container {
    width: 100%;
    padding: 24px;
}

.page-header {
    background: #fff;
    padding: 20px 22px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,.05);
    margin-bottom: 22px;
}

.page-header h3 {
    font-weight: 700;
    font-size: 23px;
}

.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,.06);
}

.card-body { padding: 20px; }

.foto {
    width: 55px;
    height: 55px;
    object-fit: cover;
    border-radius: 50%;
    border: 2px solid #e9ecef;
}

.foto-default {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    background: #eaf1fb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #0d6efd;
    font-size: 25px;
}

.table {
    vertical-align: middle;
    margin-bottom: 0;
}

.table th {
    background: #eaf1fb;
    white-space: nowrap;
    font-size: 14px;
    padding: 13px 10px;
}

.table td {
    padding: 10px;
    font-size: 14px;
}

.btn { border-radius: 7px; }

.action-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 18px;
}

.action-buttons .btn { min-height: 40px; }

.import-info {
    background: #eef6ff;
    border: 1px solid #cfe2ff;
    border-radius: 8px;
    padding: 14px;
}

.form-label {
    font-weight: 600;
    margin-bottom: 6px;
}

.form-control,
.form-select {
    min-height: 43px;
}

.modal-content {
    border: 0;
    border-radius: 12px;
    overflow: hidden;
}

.modal-header,
.modal-footer {
    padding: 16px 20px;
}

.modal-body { padding: 20px; }

.dataTables_wrapper .dataTables_filter input,
.dataTables_wrapper .dataTables_length select {
    min-height: 36px;
    border: 1px solid #ced4da;
    border-radius: 6px;
    padding: 5px 9px;
}

.dataTables_wrapper .dataTables_filter input { margin-left: 5px; }
.dataTables_wrapper .dataTables_length select { margin: 0 5px; }
.dataTables_wrapper .dataTables_info { padding-top: 14px; }
.dataTables_wrapper .dataTables_paginate { padding-top: 10px; }

.table-responsive { border-radius: 8px; }

/* MODAL IMPORT */
#modalImport {
    overflow-y: auto !important;
}

#modalImport .modal-dialog {
    width: calc(100% - 30px);
    max-width: 850px;
    height: calc(100vh - 30px);
    height: calc(100dvh - 30px);
    margin: 15px auto;
    display: flex;
    align-items: stretch;
}

#modalImport .modal-content {
    width: 100%;
    height: 100%;
    max-height: 100%;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

#modalImport form {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
    overflow: hidden;
}

#modalImport .modal-header {
    flex: 0 0 auto;
    padding: 15px 20px;
}

#modalImport .modal-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 20px;
    -webkit-overflow-scrolling: touch;
}

#modalImport .modal-footer {
    flex: 0 0 auto;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    padding: 12px 16px;
    background: #fff;
    border-top: 1px solid #dee2e6;
    position: relative;
    z-index: 10;
}

#modalImport .modal-footer .btn {
    min-height: 42px;
    white-space: nowrap;
}

#modalImport input[type="file"] {
    display: block;
    width: 100%;
    max-width: 100%;
}

#modalImport .table-responsive {
    width: 100%;
    overflow-x: auto;
}

#modalImport .table {
    min-width: 500px;
}

/* MODAL EDIT */
.modal[id^="edit"] {
    z-index: 1060;
}

.modal[id^="edit"] .modal-dialog {
    max-width: 850px;
}

/* TABLET */
@media (max-width: 991.98px) {
    .main-container { padding: 18px; }
    .page-header h3 { font-size: 21px; }
    .card-body { padding: 16px; }
}

/* HP */
@media (max-width: 575.98px) {
    .main-container { padding: 12px; }

    .page-header {
        padding: 15px;
        margin-bottom: 15px;
    }

    .page-header h3 { font-size: 19px; }

    .header-actions {
        display: grid !important;
        grid-template-columns: 1fr 1fr;
        width: 100%;
        gap: 8px;
    }

    .header-actions .btn {
        width: 100%;
        font-size: 13px;
        padding: 9px 6px;
    }

    .action-buttons {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .action-buttons .btn {
        width: 100%;
        font-size: 13px;
        padding: 10px 6px;
    }

    .card-body { padding: 12px; }

    .foto,
    .foto-default {
        width: 42px;
        height: 42px;
    }

    .foto-default { font-size: 20px; }

    .table th,
    .table td {
        font-size: 12px;
        padding: 9px 8px;
    }

    #modalImport .modal-dialog {
        width: calc(100% - 16px);
        max-width: none;
        height: calc(100vh - 16px);
        height: calc(100dvh - 16px);
        margin: 8px auto;
    }

    #modalImport .modal-content {
        border-radius: 10px;
    }

    #modalImport .modal-header { padding: 12px; }

    #modalImport .modal-title {
        font-size: 16px;
        line-height: 1.4;
    }

    #modalImport .modal-body { padding: 12px; }

    #modalImport .import-info {
        padding: 10px;
        font-size: 13px;
    }

    #modalImport .form-text { font-size: 12px; }

    #modalImport .modal-footer {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        padding: 10px;
    }

    #modalImport .modal-footer .btn {
        width: 100%;
        margin: 0;
        font-size: 13px;
        padding: 10px 6px;
    }

    #modalImport .modal-footer a {
        grid-column: 1 / -1;
    }

    .modal-dialog {
        margin: 10px;
        max-width: none;
    }

    .modal-body { padding: 15px; }

    .modal-header,
    .modal-footer {
        padding: 13px 15px;
    }

    .modal-title { font-size: 17px; }

    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_length {
        width: 100%;
        text-align: left !important;
        margin-bottom: 12px;
    }

    .dataTables_wrapper .dataTables_filter input {
        width: calc(100% - 55px);
        margin-left: 4px;
    }

    .dataTables_wrapper .dataTables_length select { width: auto; }

    .dataTables_wrapper .dataTables_info {
        text-align: left;
        font-size: 12px;
    }

    .dataTables_wrapper .dataTables_paginate {
        text-align: center;
        font-size: 12px;
    }
}

/* LAPTOP TINGGI PENDEK */
@media (max-height: 600px) {
    #modalImport .modal-dialog {
        height: calc(100vh - 16px);
        height: calc(100dvh - 16px);
        margin-top: 8px;
        margin-bottom: 8px;
    }

    #modalImport .modal-header { padding: 8px 15px; }
    #modalImport .modal-body { padding: 12px 15px; }
    #modalImport .modal-footer { padding: 8px 12px; }
}
/* Perbaikan modal Edit agar tampil di laptop dan HP */
.modal {
    z-index: 1060 !important;
}

.modal-backdrop {
    z-index: 1050 !important;
}

.modal-dialog {
    margin: 1.75rem auto;
    max-width: 600px;
    width: calc(100% - 30px);
}

.modal-content {
    position: relative;
    z-index: 1061;
    border-radius: 12px;
}

.modal-body {
    max-height: 70vh;
    overflow-y: auto;
}

.modal-footer {
    display: flex !important;
    visibility: visible !important;
    opacity: 1 !important;
    position: relative;
    z-index: 2;
}

.modal-footer button {
    display: inline-block !important;
    visibility: visible !important;
    opacity: 1 !important;
}

/* Tampilan laptop */
@media (min-width: 768px) {
    .modal-dialog {
        max-width: 650px;
    }

    .modal-body {
        max-height: 65vh;
    }
}

/* Tampilan HP */
@media (max-width: 767px) {
    .modal-dialog {
        margin: 10px auto;
        width: calc(100% - 20px);
    }

    .modal-body {
        max-height: 65vh;
    }
}
</style>
</head>

<body>

<div class="main-container">

    <!-- HEADER -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <h3 class="mb-0">
                <i class="fa fa-user-graduate text-primary"></i>
                Data Siswa
            </h3>

            <div class="header-actions d-flex gap-2">
                <a href="dashboard.php" class="btn btn-secondary">
                <i class="fa fa-home me-1"></i>
                Dashboard
                </a>

                <a href="../logout.php" class="btn btn-danger"
                   onclick="return confirm('Apakah Anda yakin ingin keluar?')">
                    <i class="fa fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <!-- PESAN -->
    <?php if (isset($_SESSION['pesan_siswa'])) { ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="fa fa-info-circle"></i>
            <span style="white-space:pre-line"><?= e($_SESSION['pesan_siswa']) ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php unset($_SESSION['pesan_siswa']); } ?>

    <!-- TOMBOL AKSI -->
    <div class="action-buttons">
        <button type="button" class="btn btn-primary"
                data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="fa fa-plus"></i> Tambah Siswa
        </button>

        <button type="button" class="btn btn-success"
                data-bs-toggle="modal" data-bs-target="#modalImport">
            <i class="fa fa-file-excel"></i> Import Excel
        </button>

        <a href="?template=1" class="btn btn-outline-success">
            <i class="fa fa-download"></i> Download Template
        </a>
    </div>

    <!-- TABEL SISWA -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tabelSiswa" class="table table-bordered table-striped table-hover align-middle w-100">
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Foto</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>JK</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php
                    $no = 1;
                    $data = mysqli_query(
                        $conn,
                        "SELECT siswa.*, kelas.nama_kelas
                         FROM siswa
                         LEFT JOIN kelas ON siswa.id_kelas = kelas.id
                         ORDER BY siswa.id DESC"
                    );

                    while ($d = mysqli_fetch_assoc($data)) {
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>

                        <td class="text-center">
                            <?php if (!empty($d['foto'])) { ?>
                                <img src="../uploads/siswa/<?= e($d['foto']) ?>"
                                     class="foto" alt="Foto <?= e($d['nama_siswa']) ?>">
                            <?php } else { ?>
                                <span class="foto-default"><i class="fa fa-user"></i></span>
                            <?php } ?>
                        </td>

                        <td><?= e($d['nis']) ?></td>
                        <td><?= e($d['nama_siswa']) ?></td>
                        <td><?= e($d['nama_kelas']) ?></td>
                        <td><?= e($d['jk']) ?></td>

                        <td class="text-nowrap">
                            <button type="button" class="btn btn-warning btn-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#edit<?= (int)$d['id'] ?>"
                                title="Edit siswa">
                                <i class="fa fa-edit"></i> Edit
                            </button>

                            <a href="?hapus=<?= (int)$d['id'] ?>"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Yakin ingin menghapus data siswa ini?')"
                                title="Hapus siswa">
                                <i class="fa fa-trash"></i> Hapus
                            </a>
                        </td>
                    </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ==================================================
     MODAL IMPORT EXCEL
================================================== -->
<div class="modal fade" id="modalImport"
     tabindex="-1"
     aria-labelledby="modalImportLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-import-dialog">
        <div class="modal-content">

            <form method="POST" action="siswa.php"
                  enctype="multipart/form-data" id="formImport">

                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="modalImportLabel">
                        <i class="fa fa-file-excel me-2"></i>
                        Import Data Siswa dari Excel
                    </h5>

                    <button type="button" class="btn-close btn-close-white"
                            data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">

                    <div class="import-info mb-3">
                        <strong>
                            <i class="fa fa-info-circle"></i> Petunjuk Import
                        </strong>

                        <ol class="mt-2 mb-0 ps-3">
                            <li>Download template terlebih dahulu.</li>
                            <li>Isi data siswa mulai baris kedua.</li>
                            <li>Nama kelas harus sesuai kelas di sistem.</li>
                            <li>Jenis kelamin diisi <strong>L</strong> atau <strong>P</strong>.</li>
                            <li>NIS yang sudah terdaftar akan dilewati.</li>
                            <li>Foto siswa dapat ditambahkan setelah import.</li>
                        </ol>
                    </div>

                    <div class="mb-3">
                        <label for="file_excel" class="form-label fw-bold">
                            Pilih File Excel
                        </label>

                        <input type="file" name="file_excel" id="file_excel"
                               class="form-control" accept=".xlsx,.xls,.csv" required>

                        <div class="form-text">
                            Format XLSX, XLS, atau CSV. Maksimal 20 MB.
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>NIS</th>
                                    <th>Nama Siswa</th>
                                    <th>Kelas</th>
                                    <th>JK</th>
                                    <th>Alamat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>12345</td>
                                    <td>Andi Saputra</td>
                                    <td>VII A</td>
                                    <td>L</td>
                                    <td>Teriak</td>
                                </tr>
                                <tr>
                                    <td>12346</td>
                                    <td>Siti Aminah</td>
                                    <td>VII A</td>
                                    <td>P</td>
                                    <td>Teriak</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </div>

                <div class="modal-footer">

                    <input type="hidden" name="import" value="1">

                    <a href="siswa.php?template=1" class="btn btn-outline-success">
                        <i class="fa fa-download"></i> Download Template
                    </a>

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa fa-times"></i> Batal
                    </button>

                    <button type="submit" class="btn btn-success" id="btnImport">
                        <i class="fa fa-upload"></i> Upload Excel
                    </button>

                </div>

            </form>
        </div>
    </div>
</div>

<!-- ==================================================
     MODAL TAMBAH SISWA
================================================== -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <form method="POST" action="siswa.php" enctype="multipart/form-data">

                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fa fa-user-plus text-primary"></i> Tambah Siswa
                    </h5>

                    <button type="button" class="btn-close"
                        data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">

                        <div class="col-12 col-md-6">
                            <label class="form-label">NIS</label>
                            <input type="text" name="nis" class="form-control" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Nama Siswa</label>
                            <input type="text" name="nama_siswa" class="form-control" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Kelas</label>
                            <select name="id_kelas" class="form-select" required>
                                <option value="">Pilih Kelas</option>
                                <?php
                                mysqli_data_seek($daftarKelas, 0);
                                while ($k = mysqli_fetch_assoc($daftarKelas)) {
                                ?>
                                    <option value="<?= (int)$k['id'] ?>">
                                        <?= e($k['nama_kelas']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Jenis Kelamin</label>
                            <select name="jk" class="form-select" required>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Foto Siswa</label>
                            <input type="file" name="foto" class="form-control"
                                   accept=".jpg,.jpeg,.png,.webp">
                            <div class="form-text">Format JPG, JPEG, PNG, atau WEBP.</div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" name="tambah" value="1" class="btn btn-primary">
                        <i class="fa fa-save"></i> Simpan
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- ==================================================
     MODAL EDIT SISWA
================================================== -->
<?php
$dataEdit = mysqli_query($conn, "SELECT * FROM siswa ORDER BY id DESC");

while ($d = mysqli_fetch_assoc($dataEdit)) {
?>
<div class="modal fade" id="edit<?= (int)$d['id'] ?>" tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <form method="POST" action="siswa.php" enctype="multipart/form-data">

                <!-- PENANDA EDIT: PENTING -->
                <input type="hidden" name="edit" value="1">
                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">

                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fa fa-edit text-warning"></i> Edit Data Siswa
                    </h5>

                    <button type="button" class="btn-close"
                        data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">

                        <div class="col-12 col-md-6">
                            <label class="form-label">NIS</label>
                            <input type="text" name="nis" value="<?= e($d['nis']) ?>"
                                   class="form-control" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Nama Siswa</label>
                            <input type="text" name="nama_siswa"
                                   value="<?= e($d['nama_siswa']) ?>"
                                   class="form-control" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Kelas</label>
                            <select name="id_kelas" class="form-select" required>
                                <?php
                                $kelasEdit = mysqli_query(
                                    $conn,
                                    "SELECT * FROM kelas ORDER BY nama_kelas"
                                );

                                while ($k = mysqli_fetch_assoc($kelasEdit)) {
                                ?>
                                    <option value="<?= (int)$k['id'] ?>"
                                        <?= ((int)$k['id'] === (int)$d['id_kelas']) ? 'selected' : '' ?>>
                                        <?= e($k['nama_kelas']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Jenis Kelamin</label>
                            <select name="jk" class="form-select" required>
                                <option value="L" <?= ($d['jk'] == 'L') ? 'selected' : '' ?>>
                                    Laki-laki
                                </option>
                                <option value="P" <?= ($d['jk'] == 'P') ? 'selected' : '' ?>>
                                    Perempuan
                                </option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control"
                                      rows="3"><?= e($d['alamat']) ?></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Foto Baru</label>
                            <input type="file" name="foto" class="form-control"
                                   accept=".jpg,.jpeg,.png,.webp">

                            <div class="form-text">
                                Kosongkan jika tidak ingin mengganti foto.
                            </div>

                            <?php if (!empty($d['foto'])) { ?>
                                <div class="mt-2">
                                    <img src="../uploads/siswa/<?= e($d['foto']) ?>"
                                         alt="Foto siswa"
                                         style="width:75px;height:75px;object-fit:cover;border-radius:10px">
                                </div>
                            <?php } ?>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Batal
                    </button>

                    <!-- BUTTON SUBMIT TANPA NAME EDIT -->
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan Perubahan
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
<?php } ?>

<!-- ==================================================
     JAVASCRIPT
================================================== -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function() {

    $('#tabelSiswa').DataTable({
        pageLength: 10,
        ordering: true,
        autoWidth: false,
        scrollX: true,
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data",
            zeroRecords: "Data tidak ditemukan",
            emptyTable: "Belum ada data siswa",
            paginate: {
                first: "Awal",
                last: "Akhir",
                next: "Berikutnya",
                previous: "Sebelumnya"
            }
        }
    });

});

/* ==================================================
   VALIDASI FORM IMPORT
================================================== */
document.getElementById('formImport').addEventListener('submit', function(e) {

    const fileInput = document.getElementById('file_excel');

    if (!fileInput.files.length) {
        e.preventDefault();
        alert('Silakan pilih file Excel terlebih dahulu.');
        return false;
    }

    const file = fileInput.files[0];
    const ekstensi = file.name.split('.').pop().toLowerCase();

    if (!['xlsx', 'xls', 'csv'].includes(ekstensi)) {
        e.preventDefault();
        alert('Format file harus XLSX, XLS, atau CSV.');
        return false;
    }

    if (file.size > 20 * 1024 * 1024) {
        e.preventDefault();
        alert('Ukuran file maksimal 20 MB.');
        return false;
    }

    if (!confirm('Apakah Anda yakin ingin mengimpor data siswa?')) {
        e.preventDefault();
        return false;
    }

    const tombol = document.getElementById('btnImport');

    tombol.disabled = true;
    tombol.innerHTML =
        '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
});

/* ==================================================
   PENGAMAN FORM EDIT
================================================== */
document.querySelectorAll('.modal[id^="edit"] form').forEach(function(form) {

    form.addEventListener('submit', function(e) {

        const nis = this.querySelector('[name="nis"]');
        const nama = this.querySelector('[name="nama_siswa"]');
        const kelas = this.querySelector('[name="id_kelas"]');

        if (!nis || !nama || !kelas) {
            e.preventDefault();
            alert('Form edit tidak lengkap.');
            return;
        }

        if (nis.value.trim() === '' ||
            nama.value.trim() === '' ||
            kelas.value === '') {

            e.preventDefault();
            alert('NIS, nama siswa, dan kelas wajib diisi.');
            return;
        }
    });
});
</script>

</body>
</html>