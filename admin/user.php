<?php
session_start();
include '../config/koneksi.php';

/* =====================================================
   CEK HAK AKSES
===================================================== */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

/* =====================================================
   FUNGSI BANTU
===================================================== */
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function alertRedirect($pesan, $tipe = 'success') {
    $_SESSION['flash'] = [
        'pesan' => $pesan,
        'tipe' => $tipe
    ];

    header("Location: user.php");
    exit();
}

/* =====================================================
   TAMBAH USER
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {

    $nama = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
    $username = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    $id_guru = (int)($_POST['id_guru'] ?? 0);
    $id_kelas = (int)($_POST['id_kelas'] ?? 0);

    if ($nama === '' || $username === '' || $password === '') {
        alertRedirect('Semua data wajib diisi!', 'danger');
    }

    if (strlen($password) < 6) {
        alertRedirect('Password minimal 6 karakter!', 'danger');
    }

    if (!in_array($role, ['admin', 'guru', 'kepsek'], true)) {
        alertRedirect('Role tidak valid!', 'danger');
    }

    if ($role === 'guru' && ($id_guru <= 0 || $id_kelas <= 0)) {
        alertRedirect('Pilih guru dan kelas terlebih dahulu!', 'danger');
    }

    if ($role !== 'guru') {
        $id_guru = 0;
        $id_kelas = 0;
    }

    $cek = mysqli_query($conn, "
        SELECT id FROM users WHERE username='$username'
    ");

    if (!$cek) {
        alertRedirect('Gagal memeriksa username: ' . mysqli_error($conn), 'danger');
    }

    if (mysqli_num_rows($cek) > 0) {
        alertRedirect('Username sudah digunakan!', 'danger');
    }

    $password_hash = mysqli_real_escape_string($conn, password_hash($password, PASSWORD_DEFAULT));

    $sql = mysqli_query($conn, "
        INSERT INTO users
        (nama, username, password, role, id_guru, id_kelas)
        VALUES
        ('$nama', '$username', '$password_hash', '$role', '$id_guru', '$id_kelas')
    ");

    if ($sql) {
        alertRedirect('Pengguna berhasil ditambahkan!');
    } else {
        alertRedirect('Gagal menambahkan pengguna: ' . mysqli_error($conn), 'danger');
    }
}

/* =====================================================
   EDIT USER
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit'])) {

    $id = (int)($_POST['id'] ?? 0);
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
    $username = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    $role = $_POST['role'] ?? '';

    $id_guru = (int)($_POST['id_guru'] ?? 0);
    $id_kelas = (int)($_POST['id_kelas'] ?? 0);

    if ($id <= 0 || $nama === '' || $username === '') {
        alertRedirect('Data edit tidak lengkap!', 'danger');
    }

    if (!in_array($role, ['admin', 'guru', 'kepsek'], true)) {
        alertRedirect('Role tidak valid!', 'danger');
    }

    if ($role === 'guru' && ($id_guru <= 0 || $id_kelas <= 0)) {
        alertRedirect('Pilih guru dan kelas terlebih dahulu!', 'danger');
    }

    if ($role !== 'guru') {
        $id_guru = 0;
        $id_kelas = 0;
    }

    $cek_id = mysqli_query($conn, "
        SELECT id FROM users WHERE id=$id
    ");

    if (!$cek_id || mysqli_num_rows($cek_id) === 0) {
        alertRedirect('Data pengguna tidak ditemukan!', 'danger');
    }

    $cek_username = mysqli_query($conn, "
        SELECT id FROM users
        WHERE username='$username' AND id!=$id
    ");

    if (!$cek_username) {
        alertRedirect('Gagal memeriksa username: ' . mysqli_error($conn), 'danger');
    }

    if (mysqli_num_rows($cek_username) > 0) {
        alertRedirect('Username sudah digunakan pengguna lain!', 'danger');
    }

    $sql = mysqli_query($conn, "
        UPDATE users SET
            nama='$nama',
            username='$username',
            role='$role',
            id_guru='$id_guru',
            id_kelas='$id_kelas'
        WHERE id=$id
    ");

    if ($sql) {
        alertRedirect('Perubahan pengguna berhasil disimpan!');
    } else {
        alertRedirect('Gagal menyimpan perubahan: ' . mysqli_error($conn), 'danger');
    }
}

/* =====================================================
   RESET PASSWORD KE 123456
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {

    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
        alertRedirect('ID pengguna tidak valid!', 'danger');
    }

    $cek = mysqli_query($conn, "SELECT id FROM users WHERE id=$id");

    if (!$cek || mysqli_num_rows($cek) === 0) {
        alertRedirect('Pengguna tidak ditemukan!', 'danger');
    }

    $password_hash = mysqli_real_escape_string($conn, password_hash('123456', PASSWORD_DEFAULT));

    $sql = mysqli_query($conn, "
        UPDATE users SET password='$password_hash'
        WHERE id=$id
    ");

    if ($sql) {
        alertRedirect('Password berhasil direset menjadi 123456!');
    } else {
        alertRedirect('Gagal mereset password: ' . mysqli_error($conn), 'danger');
    }
}

/* =====================================================
   GANTI PASSWORD
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ganti_password'])) {

    $id = (int)($_POST['id'] ?? 0);
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    if ($id <= 0) {
        alertRedirect('ID pengguna tidak valid!', 'danger');
    }

    if (strlen($password_baru) < 6) {
        alertRedirect('Password minimal 6 karakter!', 'danger');
    }

    if ($password_baru !== $konfirmasi_password) {
        alertRedirect('Konfirmasi password tidak sama!', 'danger');
    }

    $cek = mysqli_query($conn, "SELECT id FROM users WHERE id=$id");

    if (!$cek || mysqli_num_rows($cek) === 0) {
        alertRedirect('Pengguna tidak ditemukan!', 'danger');
    }

    $password_hash = mysqli_real_escape_string($conn, password_hash($password_baru, PASSWORD_DEFAULT));

    $sql = mysqli_query($conn, "
        UPDATE users SET password='$password_hash'
        WHERE id=$id
    ");

    if ($sql) {
        alertRedirect('Password berhasil diganti!');
    } else {
        alertRedirect('Gagal mengganti password: ' . mysqli_error($conn), 'danger');
    }
}

/* =====================================================
   HAPUS USER
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {

    $id = (int)($_POST['id'] ?? 0);
    $id_user_login = (int)($_SESSION['id_user'] ?? 0);

    if ($id <= 0) {
        alertRedirect('ID pengguna tidak valid!', 'danger');
    }

    if ($id === $id_user_login) {
        alertRedirect('Akun yang sedang digunakan tidak dapat dihapus!', 'danger');
    }

    $sql = mysqli_query($conn, "DELETE FROM users WHERE id=$id");

    if ($sql) {
        alertRedirect('Pengguna berhasil dihapus!');
    } else {
        alertRedirect('Gagal menghapus pengguna: ' . mysqli_error($conn), 'danger');
    }
}

/* =====================================================
   NOTIFIKASI
===================================================== */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/* =====================================================
   DATA USER
===================================================== */
$data_user = mysqli_query($conn, "
    SELECT * FROM users ORDER BY id DESC
");

/* =====================================================
   DATA GURU
===================================================== */
$data_guru = mysqli_query($conn, "
    SELECT id_guru, nama_guru
    FROM guru
    ORDER BY nama_guru ASC
");

/* =====================================================
   DATA KELAS
===================================================== */
$data_kelas = mysqli_query($conn, "
    SELECT id, nama_kelas
    FROM kelas
    ORDER BY nama_kelas ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kelola Pengguna | SMPN 01 TERIAK</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">

<style>
body {
    background: #f4f7fb;
    font-family: Arial, sans-serif;
}

.main-container {
    padding: 25px;
}

.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,.06);
}

.page-title {
    font-weight: 700;
    color: #173b67;
}

.table thead th {
    background: #173b67;
    color: white;
    white-space: nowrap;
}

.table td {
    vertical-align: middle;
}

.form-label {
    font-weight: 600;
}

/* =====================================================
   PERBAIKAN MODAL
===================================================== */
.modal {
    z-index: 1055;
}

.modal-backdrop {
    z-index: 1050;
}

.modal-dialog,
.modal-content {
    pointer-events: auto;
}

.modal-content {
    background: #fff;
}

/* Modal edit: footer tetap terlihat dan body dapat digulir */
#modalEdit .modal-dialog {
    max-width: 550px;
    width: calc(100% - 30px);
}

#modalEdit .modal-content {
    display: flex;
    flex-direction: column;
    max-height: calc(100vh - 40px);
    overflow: hidden;
}

#modalEdit #formEdit {
    display: flex;
    flex-direction: column;
    min-height: 0;
    max-height: calc(100vh - 40px);
}

#modalEdit .modal-header {
    flex-shrink: 0;
}

#modalEdit .modal-body {
    overflow-y: auto;
    flex: 1 1 auto;
    min-height: 0;
    padding: 20px;
}

#modalEdit .modal-footer {
    display: flex !important;
    flex-shrink: 0;
    position: relative;
    z-index: 10;
    visibility: visible !important;
    opacity: 1 !important;
    background: #fff;
    border-top: 1px solid #dee2e6;
    padding: 15px 20px;
}

#modalEdit #btnSimpanEdit {
    display: inline-block !important;
    visibility: visible !important;
    opacity: 1 !important;
    position: relative;
    z-index: 20;
    pointer-events: auto !important;
    cursor: pointer;
}

.modal-footer {
    position: relative;
    z-index: 2;
}

.modal-footer button {
    cursor: pointer;
}

/* =====================================================
   RESPONSIVE
===================================================== */
@media (max-width: 768px) {
    .main-container {
        padding: 12px;
    }

    .page-title {
        font-size: 20px;
    }

    .card-body {
        padding: 12px;
    }

    .table {
        font-size: 13px;
    }
}

@media (max-width: 576px) {
    .d-flex.flex-wrap.gap-2 {
        width: 100%;
    }

    .d-flex.flex-wrap.gap-2 .btn {
        flex: 1;
    }

    #modalEdit .modal-dialog {
        width: calc(100% - 20px);
        margin: 10px auto;
    }

    #modalEdit .modal-content,
    #modalEdit #formEdit {
        max-height: calc(100vh - 20px);
    }

    #modalEdit .modal-footer {
        gap: 8px;
    }

    #modalEdit .modal-footer button {
        flex: 1;
    }
}
</style>
</head>

<body>

<div class="main-container">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 w-100">

            <div>
                <h3 class="page-title mb-1">
                    <i class="fas fa-users me-2"></i>Kelola Pengguna
                </h3>
                <small class="text-muted">
                    Manajemen akun pengguna SMPN 01 TERIAK
                </small>
            </div>

            <div class="d-flex flex-wrap gap-2">

                <a href="dashboard.php" class="btn btn-secondary">
                <i class="fa fa-home me-1"></i>
                Dashboard
                </a>

                <a href="../logout.php"
                   class="btn btn-danger"
                   onclick="return confirm('Apakah Anda yakin ingin logout?')">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>

            </div>

        </div>

        <button type="button"
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#modalTambah">
            <i class="fas fa-plus me-1"></i> Tambah Pengguna
        </button>

    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['tipe']) ?> alert-dismissible fade show">
            <?= e($flash['pesan']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">

            <div class="table-responsive">
                <table id="tabelUser" class="table table-bordered table-hover align-middle w-100">

                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Pengguna</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>ID Guru</th>
                        <th>ID Kelas</th>
                        <th width="190">Aksi</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php
                    $no = 1;
                    if ($data_user):
                        while ($row = mysqli_fetch_assoc($data_user)):
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e($row['username']) ?></td>

                        <td>
                            <?php if ($row['role'] === 'admin'): ?>
                                <span class="badge bg-danger">Admin</span>
                            <?php elseif ($row['role'] === 'guru'): ?>
                                <span class="badge bg-primary">Guru</span>
                            <?php else: ?>
                                <span class="badge bg-success">Kepala Sekolah</span>
                            <?php endif; ?>
                        </td>

                        <td><?= (int)($row['id_guru'] ?? 0) ?></td>
                        <td><?= (int)($row['id_kelas'] ?? 0) ?></td>

                        <td>
                            <div class="d-flex flex-wrap gap-1">

                                <button type="button"
                                    class="btn btn-warning btn-sm btn-edit"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-nama="<?= e($row['nama']) ?>"
                                    data-username="<?= e($row['username']) ?>"
                                    data-role="<?= e($row['role']) ?>"
                                    data-idguru="<?= (int)($row['id_guru'] ?? 0) ?>"
                                    data-idkelas="<?= (int)($row['id_kelas'] ?? 0) ?>"
                                    title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>

                                <button type="button"
                                    class="btn btn-info btn-sm btn-reset"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-nama="<?= e($row['nama']) ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalReset"
                                    title="Reset Password">
                                    <i class="fas fa-key"></i>
                                </button>

                                <button type="button"
                                    class="btn btn-success btn-sm btn-ganti-password"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-nama="<?= e($row['nama']) ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalGantiPassword"
                                    title="Ganti Password">
                                    <i class="fas fa-lock"></i>
                                </button>

                                <button type="button"
                                    class="btn btn-danger btn-sm btn-hapus"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-nama="<?= e($row['nama']) ?>"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalHapus"
                                    title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>

                            </div>
                        </td>
                    </tr>
                    <?php
                        endwhile;
                    endif;
                    ?>
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</div>

<!-- =====================================================
     MODAL TAMBAH
===================================================== -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form method="POST" action="user.php">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Tambah Pengguna</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">Nama Pengguna</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" id="tambah_role" class="form-select" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="admin">Admin</option>
                            <option value="guru">Guru</option>
                            <option value="kepsek">Kepala Sekolah</option>
                        </select>
                    </div>

                    <div class="mb-3" id="tambahGuruBox" style="display:none">
                        <label class="form-label">Pilih Guru</label>
                        <select name="id_guru" id="tambah_idguru" class="form-select">
                            <option value="">-- Pilih Guru --</option>
                            <?php
                            if ($data_guru) {
                                mysqli_data_seek($data_guru, 0);
                                while ($g = mysqli_fetch_assoc($data_guru)):
                            ?>
                                <option value="<?= (int)$g['id_guru'] ?>"><?= e($g['nama_guru']) ?></option>
                            <?php
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3" id="tambahKelasBox" style="display:none">
                        <label class="form-label">Pilih Kelas</label>
                        <select name="id_kelas" id="tambah_idkelas" class="form-select">
                            <option value="">-- Pilih Kelas --</option>
                            <?php
                            if ($data_kelas) {
                                mysqli_data_seek($data_kelas, 0);
                                while ($k = mysqli_fetch_assoc($data_kelas)):
                            ?>
                                <option value="<?= (int)$k['id'] ?>"><?= e($k['nama_kelas']) ?></option>
                            <?php
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" value="1" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> Simpan
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- =====================================================
     MODAL EDIT
===================================================== -->
<div class="modal fade" id="modalEdit" tabindex="-1"
     aria-labelledby="judulModalEdit" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <form method="POST" action="user.php" id="formEdit">

                <input type="hidden" name="edit" value="1">
                <input type="hidden" name="id" id="edit_id">

                <div class="modal-header bg-warning">
                    <h5 class="modal-title" id="judulModalEdit">
                        <i class="fas fa-edit me-2"></i>Edit Pengguna
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">Nama Pengguna</label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" id="edit_role" class="form-select" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="admin">Admin</option>
                            <option value="guru">Guru</option>
                            <option value="kepsek">Kepala Sekolah</option>
                        </select>
                    </div>

                    <div class="mb-3" id="editGuruBox" style="display:none">
                        <label class="form-label">Pilih Guru</label>
                        <select name="id_guru" id="edit_idguru" class="form-select">
                            <option value="">-- Pilih Guru --</option>
                            <?php
                            if ($data_guru) {
                                mysqli_data_seek($data_guru, 0);
                                while ($g = mysqli_fetch_assoc($data_guru)):
                            ?>
                                <option value="<?= (int)$g['id_guru'] ?>"><?= e($g['nama_guru']) ?></option>
                            <?php
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>

                    <div class="mb-3" id="editKelasBox" style="display:none">
                        <label class="form-label">Pilih Kelas</label>
                        <select name="id_kelas" id="edit_idkelas" class="form-select">
                            <option value="">-- Pilih Kelas --</option>
                            <?php
                            if ($data_kelas) {
                                mysqli_data_seek($data_kelas, 0);
                                while ($k = mysqli_fetch_assoc($data_kelas)):
                            ?>
                                <option value="<?= (int)$k['id'] ?>"><?= e($k['nama_kelas']) ?></option>
                            <?php
                                endwhile;
                            }
                            ?>
                        </select>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-success" id="btnSimpanEdit">
                        <i class="fas fa-save me-1"></i> Simpan Perubahan
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- =====================================================
     MODAL RESET PASSWORD
===================================================== -->
<div class="modal fade" id="modalReset" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form method="POST" action="user.php">

                <input type="hidden" name="reset" value="1">
                <input type="hidden" name="id" id="reset_id">

                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Reset Password</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    Reset password pengguna <strong id="reset_nama"></strong>
                    menjadi <strong>123456</strong>?
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info text-white">Reset Password</button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- =====================================================
     MODAL GANTI PASSWORD
===================================================== -->
<div class="modal fade" id="modalGantiPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form method="POST" action="user.php" id="formGantiPassword">

                <input type="hidden" name="ganti_password" value="1">
                <input type="hidden" name="id" id="ganti_password_id">

                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-lock me-2"></i>Ganti Password
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="alert alert-info">
                        Mengganti password akun:
                        <strong id="ganti_password_nama"></strong>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <div class="input-group">
                            <input type="password"
                                   name="password_baru"
                                   id="password_baru"
                                   class="form-control"
                                   minlength="6"
                                   required>

                            <button type="button" class="btn btn-outline-secondary"
                                    onclick="togglePassword('password_baru', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <small class="text-muted">Minimal 6 karakter.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <div class="input-group">
                            <input type="password"
                                   name="konfirmasi_password"
                                   id="konfirmasi_password"
                                   class="form-control"
                                   minlength="6"
                                   required>

                            <button type="button" class="btn btn-outline-secondary"
                                    onclick="togglePassword('konfirmasi_password', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div id="pesanPassword" class="small"></div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btnGantiPassword">
                        <i class="fas fa-save me-1"></i> Simpan Password
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- =====================================================
     MODAL HAPUS
===================================================== -->
<div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form method="POST" action="user.php">

                <input type="hidden" name="hapus" value="1">
                <input type="hidden" name="id" id="hapus_id">

                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Pengguna</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    Apakah Anda yakin ingin menghapus pengguna
                    <strong id="hapus_nama"></strong>?
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- =====================================================
     JAVASCRIPT
===================================================== -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function () {

    /* DATATABLES */
    $('#tabelUser').DataTable({
        pageLength: 10,
        autoWidth: false,
        language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ pengguna",
            infoEmpty: "Tidak ada data",
            zeroRecords: "Data tidak ditemukan",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"
            }
        }
    });

    /* ROLE TAMBAH */
    function toggleTambah() {
        let isGuru = $('#tambah_role').val() === 'guru';

        $('#tambahGuruBox, #tambahKelasBox').toggle(isGuru);
        $('#tambah_idguru, #tambah_idkelas').prop('required', isGuru);

        if (!isGuru) {
            $('#tambah_idguru, #tambah_idkelas').val('');
        }
    }

    $('#tambah_role').on('change', toggleTambah);

    /* ROLE EDIT */
    function toggleEdit() {
        let isGuru = $('#edit_role').val() === 'guru';

        $('#editGuruBox, #editKelasBox').toggle(isGuru);
        $('#edit_idguru, #edit_idkelas').prop('required', isGuru);

        if (!isGuru) {
            $('#edit_idguru, #edit_idkelas').val('');
        }
    }

    $('#edit_role').on('change', toggleEdit);

    /* BUKA MODAL EDIT */
    $(document).on('click', '.btn-edit', function () {

        let btn = $(this);

        let id = btn.attr('data-id');
        let nama = btn.attr('data-nama');
        let username = btn.attr('data-username');
        let role = btn.attr('data-role');
        let idguru = btn.attr('data-idguru');
        let idkelas = btn.attr('data-idkelas');

        $('#edit_id').val(id);
        $('#edit_nama').val(nama);
        $('#edit_username').val(username);
        $('#edit_role').val(role);
        $('#edit_idguru').val(idguru);
        $('#edit_idkelas').val(idkelas);

        toggleEdit();

        $('#btnSimpanEdit')
            .prop('disabled', false)
            .html('<i class="fas fa-save me-1"></i> Simpan Perubahan');

        let modalElement = document.getElementById('modalEdit');
        let modal = bootstrap.Modal.getOrCreateInstance(modalElement);
        modal.show();
    });

    /* SUBMIT EDIT */
    $('#formEdit').on('submit', function (event) {

        let id = $('#edit_id').val();

        if (!id || parseInt(id) <= 0) {
            event.preventDefault();
            alert('ID pengguna tidak ditemukan!');
            return false;
        }

        let role = $('#edit_role').val();

        if (role === 'guru') {
            if (!$('#edit_idguru').val() || !$('#edit_idkelas').val()) {
                event.preventDefault();
                alert('Silakan pilih guru dan kelas terlebih dahulu!');
                return false;
            }
        }

        $('#btnSimpanEdit')
            .prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        return true;
    });

    /* RESET PASSWORD */
    $(document).on('click', '.btn-reset', function () {
        $('#reset_id').val($(this).attr('data-id'));
        $('#reset_nama').text($(this).attr('data-nama'));
    });

    /* BUKA GANTI PASSWORD */
    $(document).on('click', '.btn-ganti-password', function () {

        $('#ganti_password_id').val($(this).attr('data-id'));
        $('#ganti_password_nama').text($(this).attr('data-nama'));

        $('#password_baru').val('');
        $('#konfirmasi_password').val('');
        $('#pesanPassword').html('');

        $('#btnGantiPassword')
            .prop('disabled', false)
            .html('<i class="fas fa-save me-1"></i> Simpan Password');
    });

    /* VALIDASI PASSWORD */
    $('#password_baru, #konfirmasi_password').on('input', function () {

        let password = $('#password_baru').val();
        let konfirmasi = $('#konfirmasi_password').val();

        if (konfirmasi === '') {
            $('#pesanPassword').html('');
            return;
        }

        if (password === konfirmasi) {
            $('#pesanPassword').html(
                '<span class="text-success"><i class="fas fa-check-circle"></i> Password cocok</span>'
            );
        } else {
            $('#pesanPassword').html(
                '<span class="text-danger"><i class="fas fa-times-circle"></i> Password tidak cocok</span>'
            );
        }
    });

    /* SUBMIT GANTI PASSWORD */
    $('#formGantiPassword').on('submit', function (event) {

        let password = $('#password_baru').val();
        let konfirmasi = $('#konfirmasi_password').val();

        if (password.length < 6) {
            event.preventDefault();
            alert('Password minimal 6 karakter!');
            return false;
        }

        if (password !== konfirmasi) {
            event.preventDefault();
            alert('Konfirmasi password tidak sama!');
            return false;
        }

        $('#btnGantiPassword')
            .prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        return true;
    });

    /* HAPUS USER */
    $(document).on('click', '.btn-hapus', function () {
        $('#hapus_id').val($(this).attr('data-id'));
        $('#hapus_nama').text($(this).attr('data-nama'));
    });

});

/* TAMPIL / SEMBUNYIKAN PASSWORD */
function togglePassword(id, tombol) {

    let input = document.getElementById(id);
    let icon = tombol.querySelector('i');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>

</body>
</html>
