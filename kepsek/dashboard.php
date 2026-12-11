<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'kepsek') {
    header("Location: ../login.php");
    exit();
}

$total_siswa = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM siswa"));
$total_guru = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM guru"));
$total_kelas = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM kelas"));

$hari_ini = date('Y-m-d');
$total_absensi = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM absensi WHERE tanggal='$hari_ini'"));

// Grafik Bulanan
$data_grafik = [];
for($i=1;$i<=12;$i++){
    $bulan = str_pad($i,2,'0',STR_PAD_LEFT);
    $jml = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM absensi WHERE MONTH(tanggal)='$bulan' AND YEAR(tanggal)=YEAR(CURDATE())"));
    $data_grafik[] = $jml;
}

// Absensi Terbaru - Include NIS
$absensi = mysqli_query($conn, "SELECT a.*, s.nis, s.nama_siswa, k.nama_kelas FROM absensi a LEFT JOIN siswa s ON a.id_siswa=s.id LEFT JOIN kelas k ON a.id_kelas=k.id ORDER BY a.id DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Kepala Sekolah</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body{background:#f4f6f9;}
.card-box{border:none;border-radius:15px;}
.icon{font-size:35px;}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
<div class="container-fluid">
<a class="navbar-brand" href="#"><i class="fas fa-school"></i> SMPN 01 TERIAK</a>
<div>
<a href="laporan.php" class="btn btn-warning btn-sm"><i class="fas fa-file"></i> Laporan</a>
<a href="../logout.php" class="btn btn-danger btn-sm"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>
</div>
</nav>

<div class="container-fluid mt-4">
<div class="alert alert-success">
<h4>Selamat Datang Kepala Sekolah</h4>
<p class="mb-0">Dashboard Monitoring Absensi Siswa SMPN 01 Teriak</p>
</div>

<div class="row">
<div class="col-md-3 mb-3">
<div class="card bg-primary text-white card-box">
<div class="card-body text-center">
<div class="icon"><i class="fas fa-user-graduate"></i></div>
<h2><?= $total_siswa ?></h2>Total Siswa
</div>
</div>
</div>
<div class="col-md-3 mb-3">
<div class="card bg-success text-white card-box">
<div class="card-body text-center">
<div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
<h2><?= $total_guru ?></h2>Total Guru
</div>
</div>
</div>
<div class="col-md-3 mb-3">
<div class="card bg-warning text-dark card-box">
<div class="card-body text-center">
<div class="icon"><i class="fas fa-school"></i></div>
<h2><?= $total_kelas ?></h2>Total Kelas
</div>
</div>
</div>
<div class="col-md-3 mb-3">
<div class="card bg-danger text-white card-box">
<div class="card-body text-center">
<div class="icon"><i class="fas fa-calendar-check"></i></div>
<h2><?= $total_absensi ?></h2>Absensi Hari Ini
</div>
</div>
</div>
</div>

<div class="card shadow mb-4">
<div class="card-header bg-dark text-white">Grafik Kehadiran Tahun <?= date('Y') ?></div>
<div class="card-body">
<canvas id="grafikAbsensi"></canvas>
</div>
</div>

<div class="card shadow">
<div class="card-header bg-primary text-white">10 Absensi Terbaru</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-bordered table-striped">
<thead>
<tr>
<th>No</th>
<th>NIS</th>
<th>Nama Siswa</th>
<th>Kelas</th>
<th>Tanggal</th>
<th>Jam Masuk</th>
<th>Jam Pulang</th>
<th>Status</th>
</tr>
</thead>
<tbody>
<?php
$no=1;
while($d=mysqli_fetch_assoc($absensi)){
?>
<tr>
<td><?= $no++ ?></td>
<td><?= htmlspecialchars($d['nis']) ?></td>
<td><?= htmlspecialchars($d['nama_siswa']) ?></td>
<td><?= htmlspecialchars($d['nama_kelas']) ?></td>
<td><?= $d['tanggal'] ?></td>
<td><?= $d['jam_masuk'] ?></td>
<td><?= $d['jam_pulang'] ?: '-' ?></td>
<td>
<?php
if($d['status']=='Hadir'){echo "<span class='badge bg-success'>Hadir</span>";}
elseif($d['status']=='Terlambat'){echo "<span class='badge bg-warning text-dark'>Terlambat</span>";}
elseif($d['status']=='Izin'){echo "<span class='badge bg-info'>Izin</span>";}
elseif($d['status']=='Sakit'){echo "<span class='badge bg-secondary'>Sakit</span>";}
else{echo "<span class='badge bg-danger'>Alpa</span>";}
?>
</td>
</tr>
<?php } ?>
</tbody>
</table>
</div>
</div>
</div>

</div>

<script>
const ctx = document.getElementById('grafikAbsensi');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'],
        datasets: [{
            label: 'Jumlah Absensi',
            data: <?= json_encode($data_grafik) ?>,
            borderWidth: 1
        }]
    },
    options: {
        responsive:true,
        scales:{y:{beginAtZero:true}}
    }
});
</script>
</body>
</html>