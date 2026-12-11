
<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

/* ==========================
   FUNGSI OUTPUT
========================== */
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* ==========================
   TAMBAH GURU
========================== */
if (isset($_POST['tambah'])) {

    $nip       = mysqli_real_escape_string($conn, trim($_POST['nip']));
    $nama_guru = mysqli_real_escape_string($conn, trim($_POST['nama_guru']));
    $jk        = mysqli_real_escape_string($conn, $_POST['jk']);
    $alamat    = mysqli_real_escape_string($conn, trim($_POST['alamat']));
    $no_hp     = mysqli_real_escape_string($conn, trim($_POST['no_hp']));
    $id_kelas  = (int) $_POST['id_kelas'];

    $simpan = mysqli_query($conn, "
        INSERT INTO guru
        (nip, nama_guru, jk, alamat, no_hp, id_kelas)
        VALUES
        ('$nip', '$nama_guru', '$jk', '$alamat', '$no_hp', '$id_kelas')
    ");

    if ($simpan) {
        $id_baru = mysqli_insert_id($conn);

        mysqli_query($conn, "
            UPDATE guru
            SET id_guru = '$id_baru'
            WHERE id = '$id_baru'
        ");

        echo "<script>
            alert('Data guru berhasil ditambahkan');
            window.location='guru.php';
        </script>";
    } else {
        echo "<script>
            alert('Gagal menambahkan data guru: " . e(mysqli_error($conn)) . "');
            window.location='guru.php';
        </script>";
    }
    exit();
}

/* ==========================
   EDIT GURU
========================== */
if (isset($_POST['edit'])) {

    $id        = (int) $_POST['id'];
    $nip       = mysqli_real_escape_string($conn, trim($_POST['nip']));
    $nama_guru = mysqli_real_escape_string($conn, trim($_POST['nama_guru']));
    $jk        = mysqli_real_escape_string($conn, $_POST['jk']);
    $alamat    = mysqli_real_escape_string($conn, trim($_POST['alamat']));
    $no_hp     = mysqli_real_escape_string($conn, trim($_POST['no_hp']));
    $id_kelas  = (int) $_POST['id_kelas'];

    $ubah = mysqli_query($conn, "
        UPDATE guru SET
            nip = '$nip',
            nama_guru = '$nama_guru',
            jk = '$jk',
            alamat = '$alamat',
            no_hp = '$no_hp',
            id_kelas = '$id_kelas'
        WHERE id = '$id'
    ");

    if ($ubah) {
        echo "<script>
            alert('Data guru berhasil diubah');
            window.location='guru.php';
        </script>";
    } else {
        echo "<script>
            alert('Gagal mengubah data guru');
            window.location='guru.php';
        </script>";
    }
    exit();
}

/* ==========================
   HAPUS GURU
========================== */
if (isset($_POST['hapus'])) {

    $id = (int) $_POST['id'];

    $hapus = mysqli_query($conn, "
        DELETE FROM guru WHERE id = '$id'
    ");

    if ($hapus) {
        echo "<script>
            alert('Data guru berhasil dihapus');
            window.location='guru.php';
        </script>";
    } else {
        echo "<script>
            alert('Data guru gagal dihapus. Periksa apakah data masih digunakan oleh pengguna atau absensi.');
            window.location='guru.php';
        </script>";
    }
    exit();
}

/* ==========================
   DATA KELAS
========================== */
$data_kelas = mysqli_query($conn, "
    SELECT * FROM kelas ORDER BY nama_kelas ASC
");

/* ==========================
   DATA GURU
========================== */
$data_guru = mysqli_query($conn, "
    SELECT g.*, k.nama_kelas
    FROM guru g
    LEFT JOIN kelas k ON g.id_kelas = k.id
    ORDER BY g.id DESC
");

$total_guru = mysqli_num_rows($data_guru);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Data Guru | SMPN 01 Teriak</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<style>
    body {
        background: #f4f7fb;
        font-family: Arial, sans-serif;
        color: #263445;
    }

    .main-container {
        max-width: 1500px;
        margin: auto;
        padding: 25px;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 22px;
    }

    .page-title {
        font-size: 25px;
        font-weight: 700;
        margin: 0;
        color: #173b70;
    }

    .page-subtitle {
        color: #718096;
        font-size: 14px;
        margin-top: 5px;
    }

    .header-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .card {
        border: none;
        border-radius: 13px;
        box-shadow: 0 3px 15px rgba(0,0,0,.05);
    }

    .card-body {
        padding: 22px;
    }

    .info-card {
        background: linear-gradient(135deg, #1769aa, #164e8a);
        color: white;
        border-radius: 13px;
        padding: 18px 22px;
        margin-bottom: 20px;
    }

    .info-card h3 {
        font-size: 27px;
        font-weight: bold;
        margin: 0;
    }

    .info-card p {
        margin: 4px 0 0;
        font-size: 14px;
        opacity: .9;
    }

    .table th {
        background: #edf3fa;
        color: #28466b;
        white-space: nowrap;
        vertical-align: middle;
        font-size: 13px;
    }

    .table td {
        vertical-align: middle;
        font-size: 13px;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .btn {
        border-radius: 7px;
    }

    .action-buttons {
        display: flex;
        gap: 5px;
        flex-wrap: nowrap;
        justify-content: center;
    }

    .modal-content {
        border: none;
        border-radius: 13px;
        overflow: hidden;
    }

    .modal-header {
        background: #f1f6fc;
        color: #173b70;
    }

    .modal-title {
        font-weight: 700;
    }

    .form-label {
        font-weight: 600;
        font-size: 14px;
    }

    .form-control, .form-select {
        border-radius: 8px;
        padding: 10px 12px;
    }

    .dataTables_wrapper .dataTables_filter input,
    .dataTables_wrapper .dataTables_length select {
        border: 1px solid #ced4da;
        border-radius: 6px;
        padding: 5px 8px;
    }

    @media (max-width: 768px) {
        .main-container {
            padding: 14px;
        }

        .page-header {
            align-items: stretch;
        }

        .page-title {
            font-size: 21px;
        }

        .header-actions {
            width: 100%;
        }

        .header-actions .btn {
            flex: 1;
        }

        .card-body {
            padding: 13px;
        }

        .info-card {
            padding: 15px;
        }

        .info-card h3 {
            font-size: 23px;
        }

        .modal-dialog {
            margin: 0;
        }

        .modal-fullscreen-sm-down {
            width: 100%;
            height: 100%;
            margin: 0;
        }

        .modal-fullscreen-sm-down .modal-content {
            height: 100%;
            border-radius: 0;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter {
            text-align: left !important;
            margin-bottom: 12px;
        }

        .dataTables_wrapper .dataTables_filter input {
            width: 100%;
            margin-left: 0;
        }

        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            text-align: center !important;
            margin-top: 10px;
        }
    }

    @media (max-width: 420px) {
        .main-container {
            padding: 10px;
        }

        .page-title {
            font-size: 19px;
        }

        .header-actions .btn {
            font-size: 12px;
            padding: 8px 9px;
        }

        .card-body {
            padding: 10px;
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
                <i class="fa-solid fa-chalkboard-user me-2"></i>
                Data Guru
            </h3>
            <div class="page-subtitle">
                Pengelolaan data guru SMPN 01 Teriak
            </div>
        </div>

        <div class="header-actions">

            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fa fa-home me-1"></i>
                Dashboard
            </a>

            <a href="../logout.php" class="btn btn-danger">
                <i class="fa fa-sign-out-alt me-1"></i>
                Logout
            </a>

        </div>

    </div>

    <!-- TOMBOL TAMBAH -->
    <div class="mb-3">
        <button
            class="btn btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#modalTambah">

            <i class="fa fa-plus me-1"></i>
            Tambah Guru

        </button>
    </div>

    <!-- TABEL GURU -->
    <div class="card">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h5 class="fw-bold mb-0">
                    <i class="fa fa-list me-2 text-primary"></i>
                    Daftar Guru
                </h5>

                <span class="badge bg-primary">
                    <?= $total_guru ?> Data
                </span>
            </div>

            <div class="table-responsive">

                <table id="tabelGuru" class="table table-bordered table-striped table-hover w-100">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIP</th>
                            <th>Nama Guru</th>
                            <th>Jenis Kelamin</th>
                            <th>Kelas</th>
                            <th>ID Guru</th>
                            <th>No HP</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    while ($d = mysqli_fetch_assoc($data_guru)) {
                    ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td><?= e($d['nip']) ?></td>

                            <td class="fw-semibold">
                                <?= e($d['nama_guru']) ?>
                            </td>

                            <td>
                                <?php if ($d['jk'] == 'L') { ?>
                                    <span class="badge bg-primary">Laki-laki</span>
                                <?php } else { ?>
                                    <span class="badge bg-info text-dark">Perempuan</span>
                                <?php } ?>
                            </td>

                            <td><?= e($d['nama_kelas'] ?? '-') ?></td>

                            <td><?= e($d['id_guru']) ?></td>

                            <td><?= e($d['no_hp']) ?></td>

                            <td>
                                <div class="action-buttons">

                                    <button
                                        type="button"
                                        class="btn btn-warning btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#edit<?= (int)$d['id'] ?>"
                                        title="Edit">

                                        <i class="fa fa-edit"></i>

                                    </button>

                                    <form method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus data guru ini?')">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$d['id'] ?>">

                                        <button
                                            type="submit"
                                            name="hapus"
                                            class="btn btn-danger btn-sm"
                                            title="Hapus">

                                            <i class="fa fa-trash"></i>

                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                        <!-- MODAL EDIT -->
                        <div
                            class="modal fade"
                            id="edit<?= (int)$d['id'] ?>"
                            tabindex="-1">

                            <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">

                                <div class="modal-content">

                                    <form method="POST">

                                        <div class="modal-header">

                                            <h5 class="modal-title">
                                                <i class="fa fa-edit me-2"></i>
                                                Edit Data Guru
                                            </h5>

                                            <button
                                                type="button"
                                                class="btn-close"
                                                data-bs-dismiss="modal">
                                            </button>

                                        </div>

                                        <div class="modal-body">

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$d['id'] ?>">

                                            <div class="mb-3">
                                                <label class="form-label">NIP</label>
                                                <input
                                                    type="text"
                                                    name="nip"
                                                    class="form-control"
                                                    value="<?= e($d['nip']) ?>"
                                                    required>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Nama Guru</label>
                                                <input
                                                    type="text"
                                                    name="nama_guru"
                                                    class="form-control"
                                                    value="<?= e($d['nama_guru']) ?>"
                                                    required>
                                            </div>

                                            <div class="mb-3">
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

                                            <div class="mb-3">
                                                <label class="form-label">Alamat</label>
                                                <textarea
                                                    name="alamat"
                                                    class="form-control"
                                                    rows="3"><?= e($d['alamat']) ?></textarea>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">No HP</label>
                                                <input
                                                    type="text"
                                                    name="no_hp"
                                                    class="form-control"
                                                    value="<?= e($d['no_hp']) ?>">
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Kelas</label>

                                                <select
                                                    name="id_kelas"
                                                    class="form-select"
                                                    required>

                                                    <option value="">Pilih Kelas</option>

                                                    <?php
                                                    $kelas_edit = mysqli_query(
                                                        $conn,
                                                        "SELECT * FROM kelas ORDER BY nama_kelas ASC"
                                                    );

                                                    while ($k2 = mysqli_fetch_assoc($kelas_edit)) {
                                                    ?>

                                                        <option
                                                            value="<?= (int)$k2['id'] ?>"
                                                            <?= ($k2['id'] == $d['id_kelas']) ? 'selected' : '' ?>>

                                                            <?= e($k2['nama_kelas']) ?>

                                                        </option>

                                                    <?php } ?>

                                                </select>
                                            </div>

                                        </div>

                                        <div class="modal-footer">

                                            <button
                                                type="button"
                                                class="btn btn-secondary"
                                                data-bs-dismiss="modal">

                                                Batal

                                            </button>

                                            <button
                                                type="submit"
                                                name="edit"
                                                class="btn btn-primary">

                                                <i class="fa fa-save me-1"></i>
                                                Simpan Perubahan

                                            </button>

                                        </div>

                                    </form>

                                </div>

                            </div>

                        </div>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<!-- MODAL TAMBAH -->
<div class="modal fade" id="modalTambah" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">

        <div class="modal-content">

            <form method="POST">

                <div class="modal-header">

                    <h5 class="modal-title">
                        <i class="fa fa-user-plus me-2"></i>
                        Tambah Guru
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">NIP</label>

                        <input
                            type="text"
                            name="nip"
                            class="form-control"
                            placeholder="Masukkan NIP"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nama Guru</label>

                        <input
                            type="text"
                            name="nama_guru"
                            class="form-control"
                            placeholder="Masukkan nama guru"
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jenis Kelamin</label>

                        <select
                            name="jk"
                            class="form-select"
                            required>

                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>

                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Alamat</label>

                        <textarea
                            name="alamat"
                            class="form-control"
                            rows="3"
                            placeholder="Masukkan alamat guru"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">No HP</label>

                        <input
                            type="text"
                            name="no_hp"
                            class="form-control"
                            placeholder="Masukkan nomor HP">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Kelas</label>

                        <select
                            name="id_kelas"
                            class="form-select"
                            required>

                            <option value="">Pilih Kelas</option>

                            <?php
                            $kelas_tambah = mysqli_query(
                                $conn,
                                "SELECT * FROM kelas ORDER BY nama_kelas ASC"
                            );

                            while ($k = mysqli_fetch_assoc($kelas_tambah)) {
                            ?>

                                <option value="<?= (int)$k['id'] ?>">
                                    <?= e($k['nama_kelas']) ?>
                                </option>

                            <?php } ?>

                        </select>
                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Batal

                    </button>

                    <button
                        type="submit"
                        name="tambah"
                        class="btn btn-primary">

                        <i class="fa fa-save me-1"></i>
                        Simpan Guru

                    </button>

                </div>

            </form>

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

    $('#tabelGuru').DataTable({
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
            zeroRecords: "Data tidak ditemukan",
            emptyTable: "Belum ada data guru",
            paginate: {
                first: "Awal",
                last: "Akhir",
                next: "Berikutnya",
                previous: "Sebelumnya"
            }
        }
    });

});
</script>

</body>
</html>
