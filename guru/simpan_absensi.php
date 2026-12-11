<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/koneksi.php';
date_default_timezone_set('Asia/Jakarta');

/*
|--------------------------------------------------------------------------
| CEK LOGIN GURU
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    http_response_code(403);
    exit("<div class='alert alert-danger'>Akses ditolak. Silakan login sebagai guru.</div>");
}

/*
|--------------------------------------------------------------------------
| CEK METODE POST DAN NIS
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['nis'])) {
    http_response_code(400);
    exit("<div class='alert alert-danger'>Data QR Code tidak diterima.</div>");
}

$nis = trim($_POST['nis']);

if ($nis === '') {
    exit("<div class='alert alert-danger'>NIS tidak boleh kosong.</div>");
}

$tanggal = date('Y-m-d');
$jam = date('H:i:s');
$hari = (int) date('N'); // 1=Senin, 5=Jumat

/*
|--------------------------------------------------------------------------
| AMBIL PENGATURAN JAM DARI DASHBOARD ADMIN
|--------------------------------------------------------------------------
*/
$pengaturanDefault = [
    'mulai_masuk' => '06:30:00',
    'batas_terlambat' => '07:00:00',
    'pulang_senin_kamis' => '13:00:00',
    'pulang_jumat' => '11:00:00'
];

$cekTabel = mysqli_query(
    $conn,
    "SHOW TABLES LIKE 'pengaturan_absensi'"
);

if (!$cekTabel || mysqli_num_rows($cekTabel) === 0) {
    http_response_code(500);
    exit("<div class='alert alert-danger'>Tabel pengaturan_absensi belum tersedia. Periksa dashboard admin.</div>");
}

$qPengaturan = mysqli_query(
    $conn,
    "SELECT mulai_masuk, batas_terlambat,
            pulang_senin_kamis, pulang_jumat
     FROM pengaturan_absensi
     WHERE id = 1
     LIMIT 1"
);

if (!$qPengaturan || mysqli_num_rows($qPengaturan) === 0) {
    http_response_code(500);
    exit("<div class='alert alert-danger'>Pengaturan jam absensi belum tersedia.</div>");
}

$pengaturan = array_merge(
    $pengaturanDefault,
    mysqli_fetch_assoc($qPengaturan)
);

$mulaiMasuk = $pengaturan['mulai_masuk'];
$batasTerlambat = $pengaturan['batas_terlambat'];

$jamPulang = ($hari === 5)
    ? $pengaturan['pulang_jumat']
    : $pengaturan['pulang_senin_kamis'];

/*
|--------------------------------------------------------------------------
| CEK HARI SEKOLAH
|--------------------------------------------------------------------------
*/
if ($hari === 6 || $hari === 7) {
    exit("<div class='alert alert-warning'>Absensi tidak dapat dilakukan pada hari Sabtu atau Minggu.</div>");
}

/*
|--------------------------------------------------------------------------
| CEK SISWA
|--------------------------------------------------------------------------
*/
$stmtSiswa = mysqli_prepare(
    $conn,
    "SELECT id, nis, nama_siswa, id_kelas
     FROM siswa
     WHERE nis = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmtSiswa, "s", $nis);
mysqli_stmt_execute($stmtSiswa);
$resultSiswa = mysqli_stmt_get_result($stmtSiswa);
$siswa = mysqli_fetch_assoc($resultSiswa);
mysqli_stmt_close($stmtSiswa);

if (!$siswa) {
    exit("<div class='alert alert-danger'>Siswa tidak ditemukan. Pastikan QR Code berisi NIS yang benar.</div>");
}

$idSiswa = (int) $siswa['id'];
$idKelas = (int) $siswa['id_kelas'];

/*
|--------------------------------------------------------------------------
| CEK ABSENSI SISWA HARI INI
|--------------------------------------------------------------------------
*/
$stmtAbsen = mysqli_prepare(
    $conn,
    "SELECT id, jam_masuk, jam_pulang, status
     FROM absensi
     WHERE id_siswa = ? AND tanggal = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmtAbsen, "is", $idSiswa, $tanggal);
mysqli_stmt_execute($stmtAbsen);
$resultAbsen = mysqli_stmt_get_result($stmtAbsen);
$absen = mysqli_fetch_assoc($resultAbsen);
mysqli_stmt_close($stmtAbsen);

/*
|--------------------------------------------------------------------------
| ABSEN MASUK
|--------------------------------------------------------------------------
*/
if (!$absen) {
    if ($jam < $mulaiMasuk) {
        exit(
            "<div class='alert alert-warning'>
                <h5>Belum Waktunya Absen</h5>
                Absensi masuk dimulai pukul <b>" .
                htmlspecialchars(substr($mulaiMasuk, 0, 5), ENT_QUOTES, 'UTF-8') .
            "</b>.
            </div>"
        );
    }

    $status = ($jam > $batasTerlambat)
        ? 'Terlambat'
        : 'Hadir';

    $stmtInsert = mysqli_prepare(
        $conn,
        "INSERT INTO absensi
            (id_siswa, id_kelas, tanggal, jam_masuk, status)
         VALUES (?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmtInsert,
        "iisss",
        $idSiswa,
        $idKelas,
        $tanggal,
        $jam,
        $status
    );

    if (!mysqli_stmt_execute($stmtInsert)) {
        $error = mysqli_stmt_error($stmtInsert);
        mysqli_stmt_close($stmtInsert);

        error_log("Gagal menyimpan absensi masuk: " . $error);
        exit("<div class='alert alert-danger'>Absensi masuk gagal disimpan. Silakan periksa kembali.</div>");
    }

    mysqli_stmt_close($stmtInsert);

    $warna = ($status === 'Terlambat') ? 'warning' : 'success';

    echo "<div class='alert alert-" . $warna . "'>
        <h4>ABSEN MASUK BERHASIL</h4>
        <hr>
        Nama: <b>" . htmlspecialchars($siswa['nama_siswa'], ENT_QUOTES, 'UTF-8') . "</b><br>
        NIS: <b>" . htmlspecialchars($siswa['nis'], ENT_QUOTES, 'UTF-8') . "</b><br>
        Jam Masuk: <b>" . htmlspecialchars($jam, ENT_QUOTES, 'UTF-8') . "</b><br>
        Status: <b>" . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . "</b>
    </div>";

    exit;
}

/*
|--------------------------------------------------------------------------
| ABSEN PULANG
|--------------------------------------------------------------------------
*/
if (empty($absen['jam_pulang'])) {
    // Pulang hanya dapat dicatat mulai dari jadwal pulang yang ditetapkan.
    if ($jam < $jamPulang) {
        exit(
            "<div class='alert alert-warning'>
                <h5>Belum Waktunya Absen Pulang</h5>
                Absensi pulang dimulai pukul <b>" .
                htmlspecialchars(substr($jamPulang, 0, 5), ENT_QUOTES, 'UTF-8') .
            "</b>.
            </div>"
        );
    }

    $idAbsensi = (int) $absen['id'];

    $stmtPulang = mysqli_prepare(
        $conn,
        "UPDATE absensi
         SET jam_pulang = ?
         WHERE id = ?
           AND id_siswa = ?
           AND tanggal = ?
           AND jam_pulang IS NULL"
    );

    mysqli_stmt_bind_param(
        $stmtPulang,
        "siis",
        $jam,
        $idAbsensi,
        $idSiswa,
        $tanggal
    );

    if (!mysqli_stmt_execute($stmtPulang)) {
        $error = mysqli_stmt_error($stmtPulang);
        mysqli_stmt_close($stmtPulang);

        error_log("Gagal menyimpan absensi pulang: " . $error);
        exit("<div class='alert alert-danger'>Absensi pulang gagal disimpan.</div>");
    }

    $berhasil = mysqli_stmt_affected_rows($stmtPulang);
    mysqli_stmt_close($stmtPulang);

    if ($berhasil !== 1) {
        exit("<div class='alert alert-warning'>Absensi pulang sudah tercatat atau data telah berubah. Silakan periksa laporan absensi.</div>");
    }

    echo "<div class='alert alert-primary'>
        <h4>ABSEN PULANG BERHASIL</h4>
        <hr>
        Nama: <b>" . htmlspecialchars($siswa['nama_siswa'], ENT_QUOTES, 'UTF-8') . "</b><br>
        NIS: <b>" . htmlspecialchars($siswa['nis'], ENT_QUOTES, 'UTF-8') . "</b><br>
        Jam Pulang: <b>" . htmlspecialchars($jam, ENT_QUOTES, 'UTF-8') . "</b>
    </div>";

    exit;
}

/*
|--------------------------------------------------------------------------
| ABSENSI SUDAH LENGKAP
|--------------------------------------------------------------------------
*/
echo "<div class='alert alert-warning'>
    <h5>Absensi Sudah Lengkap</h5>
    Siswa <b>" . htmlspecialchars($siswa['nama_siswa'], ENT_QUOTES, 'UTF-8') . "</b>
    sudah melakukan absensi masuk dan pulang hari ini.
</div>";
?>