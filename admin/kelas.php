
<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

/* ==================================================
   FUNGSI KEAMANAN OUTPUT
================================================== */
function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/* ==================================================
   FUNGSI ALERT DAN REDIRECT
================================================== */
function pesan($message) {
    echo "<script>
        alert(" . json_encode($message) . ");
        window.location='kelas.php';
    </script>";
    exit();
}

/* ==================================================
   TAMBAH KELAS
   ID KELAS OTOMATIS DARI DATABASE
================================================== */
if (isset($_POST['tambah'])) {

    $nama_kelas = trim($_POST['nama_kelas'] ?? '');

    if ($nama_kelas == '') {
        pesan('Nama kelas wajib diisi!');
    }

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO kelas (nama_kelas) VALUES (?)"
    );

    mysqli_stmt_bind_param($stmt, "s", $nama_kelas);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        pesan('Data kelas berhasil ditambahkan!');
    } else {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        pesan('Gagal menambahkan kelas: ' . $error);
    }
}

/* ==================================================
   EDIT KELAS
================================================== */
if (isset($_POST['edit'])) {

    $id = (int)($_POST['id'] ?? 0);
    $nama_kelas = trim($_POST['nama_kelas'] ?? '');

    if ($id <= 0 || $nama_kelas == '') {
        pesan('Data kelas tidak valid!');
    }

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE kelas SET nama_kelas = ? WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "si", $nama_kelas, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        pesan('Data kelas berhasil diubah!');
    } else {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        pesan('Gagal mengubah kelas: ' . $error);
    }
}

/* ==================================================
   HAPUS KELAS
================================================== */
if (isset($_POST['hapus'])) {

    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
        pesan('ID kelas tidak valid!');
    }

    /* Periksa penggunaan kelas oleh siswa */
    $cek_siswa = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM siswa WHERE id_kelas = ?"
    );

    mysqli_stmt_bind_param($cek_siswa, "i", $id);
    mysqli_stmt_execute($cek_siswa);

    $hasil_siswa = mysqli_stmt_get_result($cek_siswa);
    $jumlah_siswa = mysqli_fetch_assoc($hasil_siswa)['total'] ?? 0;

    mysqli_stmt_close($cek_siswa);

    /* Periksa penggunaan kelas oleh guru */
    $cek_guru = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total FROM guru WHERE id_kelas = ?"
    );

    mysqli_stmt_bind_param($cek_guru, "i", $id);
    mysqli_stmt_execute($cek_guru);

    $hasil_guru = mysqli_stmt_get_result($cek_guru);
    $jumlah_guru = mysqli_fetch_assoc($hasil_guru)['total'] ?? 0;

    mysqli_stmt_close($cek_guru);

    if ($jumlah_siswa > 0 || $jumlah_guru > 0) {
        pesan('Kelas tidak dapat dihapus karena masih digunakan oleh data siswa atau guru!');
    }

    /* Hapus kelas */
    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM kelas WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        pesan('Data kelas berhasil dihapus!');
    } else {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        pesan('Gagal menghapus kelas: ' . $error);
    }
}

/* ==================================================
   AMBIL DATA KELAS
================================================== */
$data = mysqli_query(
    $conn,
    "SELECT id, nama_kelas FROM kelas ORDER BY id ASC"
);

if (!$data) {
    die("Query data kelas gagal: " . h(mysqli_error($conn)));
}

$total_kelas = mysqli_num_rows($data);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Data Kelas - SMPN 01 TERIAK</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #f4f7fb;
            font-family: Arial, sans-serif;
            color: #263445;
            margin: 0;
        }

        .main-container {
            width: 100%;
            max-width: 1500px;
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
            font-weight: 700;
            font-size: 25px;
            margin-bottom: 5px;
        }

        .page-subtitle {
            color: #718096;
            font-size: 14px;
            margin: 0;
        }

        .header-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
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

        /* INFO KELAS */
        .info-card {
            background: linear-gradient(135deg, #1769aa, #123b70);
            color: white;
            border-radius: 12px;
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

        /* BUTTON */
        .btn {
            border-radius: 7px;
        }

        .btn-tambah {
            padding: 10px 17px;
            font-weight: 600;
        }

        /* TABLE */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        #tabelKelas {
            width: 100% !important;
            white-space: nowrap;
        }

        .table thead th {
            background: #123b70;
            color: white;
            vertical-align: middle;
            font-size: 13px;
        }

        .table tbody td {
            vertical-align: middle;
            font-size: 14px;
        }

        .id-badge {
            display: inline-block;
            background: #e7f0ff;
            color: #123b70;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: bold;
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 5px;
        }

        /* MODAL */
        .modal-content {
            border: none;
            border-radius: 12px;
            overflow: hidden;
        }

        .modal-header {
            background: #f1f6fc;
            color: #123b70;
        }

        .modal-title {
            font-weight: 700;
        }

        .form-label {
            font-size: 14px;
            font-weight: 600;
        }

        .form-control {
            padding: 10px 12px;
            border-radius: 8px;
        }

        /* DATATABLES */
        .dataTables_wrapper .dataTables_filter input,
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #ced4da;
            border-radius: 6px;
            padding: 6px 9px;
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

            .info-card {
                padding: 15px;
            }

            .info-card h3 {
                font-size: 23px;
            }

            .card-body {
                padding: 12px;
            }

            .btn-tambah {
                width: 100%;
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

            .modal-fullscreen-sm-down .modal-body {
                overflow-y: auto;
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

            .info-card h3 {
                font-size: 21px;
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
                <i class="fas fa-school me-2"></i>
                Data Kelas
            </h3>

            <p class="page-subtitle">
                Manajemen data kelas SMPN 01 TERIAK
            </p>
        </div>

        <div class="header-actions">

            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-house me-1"></i>
                Dashboard
            </a>

            <a href="../logout.php"
               class="btn btn-danger"
               onclick="return confirm('Yakin ingin logout?')">

                <i class="fas fa-sign-out-alt me-1"></i>
                Logout

            </a>

        </div>

    </div>

    <!-- TOMBOL TAMBAH -->
    <div class="mb-3">

        <button
            class="btn btn-primary btn-tambah"
            data-bs-toggle="modal"
            data-bs-target="#modalTambah">

            <i class="fas fa-plus me-1"></i>
            Tambah Kelas

        </button>

    </div>

    <!-- TABEL KELAS -->
    <div class="card">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                <h5 class="fw-bold mb-0">
                    <i class="fas fa-list me-2 text-primary"></i>
                    Daftar Kelas
                </h5>

                <span class="badge bg-primary">
                    <?= $total_kelas ?> Data
                </span>

            </div>

            <div class="table-responsive">

                <table id="tabelKelas"
                       class="table table-bordered table-striped table-hover align-middle">

                    <thead>
                        <tr>
                            <th width="60">No</th>
                            <th width="120">ID Kelas</th>
                            <th>Nama Kelas</th>
                            <th width="150" class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    while ($d = mysqli_fetch_assoc($data)):
                    ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>
                                <span class="id-badge">
                                    <?= (int)$d['id'] ?>
                                </span>
                            </td>

                            <td class="fw-semibold">
                                <?= h($d['nama_kelas']) ?>
                            </td>

                            <td>
                                <div class="action-buttons">

                                    <button
                                        type="button"
                                        class="btn btn-warning btn-sm btn-edit"
                                        data-id="<?= (int)$d['id'] ?>"
                                        data-nama="<?= h($d['nama_kelas']) ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEdit"
                                        title="Edit kelas">

                                        <i class="fas fa-edit"></i>
                                        Edit

                                    </button>

                                    <form method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus kelas ini?')">

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int)$d['id'] ?>">

                                        <button
                                            type="submit"
                                            name="hapus"
                                            class="btn btn-danger btn-sm"
                                            title="Hapus kelas">

                                            <i class="fas fa-trash"></i>
                                            Hapus

                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<!-- ==================================================
     MODAL TAMBAH KELAS
================================================== -->
<div class="modal fade" id="modalTambah" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">

        <div class="modal-content">

            <form method="POST">

                <div class="modal-header">

                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>
                        Tambah Kelas
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <div class="mb-3">

                        <label class="form-label">
                            ID Kelas
                        </label>

                        <input type="text"
                               class="form-control"
                               value="Otomatis"
                               readonly>

                        <small class="text-muted">
                            ID kelas dibuat otomatis oleh database.
                        </small>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Nama Kelas
                        </label>

                        <input type="text"
                               name="nama_kelas"
                               class="form-control"
                               placeholder="Contoh: VII A"
                               maxlength="100"
                               required>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                        Batal

                    </button>

                    <button type="submit"
                            name="tambah"
                            class="btn btn-primary">

                        <i class="fas fa-save me-1"></i>
                        Simpan Kelas

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- ==================================================
     MODAL EDIT KELAS
================================================== -->
<div class="modal fade" id="modalEdit" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">

        <div class="modal-content">

            <form method="POST">

                <div class="modal-header">

                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>
                        Edit Kelas
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <input type="hidden" name="id" id="edit_id">

                    <div class="mb-3">

                        <label class="form-label">
                            ID Kelas
                        </label>

                        <input type="text"
                               id="edit_id_tampil"
                               class="form-control"
                               readonly>

                        <small class="text-muted">
                            ID kelas tidak dapat diubah.
                        </small>

                    </div>

                    <div class="mb-3">

                        <label class="form-label">
                            Nama Kelas
                        </label>

                        <input type="text"
                               name="nama_kelas"
                               id="edit_nama_kelas"
                               class="form-control"
                               maxlength="100"
                               required>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                        Batal

                    </button>

                    <button type="submit"
                            name="edit"
                            class="btn btn-success">

                        <i class="fas fa-save me-1"></i>
                        Simpan Perubahan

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

    // DATATABLES
    $('#tabelKelas').DataTable({

        scrollX: true,
        autoWidth: false,
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50, 100],
        order: [],

        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ kelas",
            infoEmpty: "Tidak ada data",
            zeroRecords: "Data kelas tidak ditemukan",
            emptyTable: "Belum ada data kelas",

            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"
            }
        }

    });

    // ISI MODAL EDIT
    $('.btn-edit').on('click', function() {

        let id = $(this).attr('data-id');
        let nama = $(this).attr('data-nama');

        $('#edit_id').val(id);
        $('#edit_id_tampil').val(id);
        $('#edit_nama_kelas').val(nama);

    });

});
</script>

</body>
</html>
