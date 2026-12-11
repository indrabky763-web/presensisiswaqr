<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'guru') {
    header("Location: ../login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Scan QR Absensi</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<script src="https://unpkg.com/html5-qrcode"></script>

<style>
#reader {
    width: 100%;
}

.card-scan {
    max-width: 700px;
    margin: auto;
}

.btn-kembali {
    margin-bottom: 15px;
}
</style>
</head>

<body>

<div class="container mt-4">

    <!-- Tombol Kembali -->
    <div class="card-scan btn-kembali">
        <a href="dashboard.php" class="btn btn-secondary">
            &larr; Kembali
        </a>
    </div>

    <div class="card card-scan">

        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">
                Scan QR Absensi Siswa
            </h4>
        </div>

        <div class="card-body">

            <div id="reader"></div>

            <hr>

            <div id="hasil"></div>

        </div>

    </div>

</div>

<script>
function suksesScan(decodedText) {

    html5QrcodeScanner.clear();

    fetch('simpan_absensi.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'nis=' + encodeURIComponent(decodedText)
    })
    .then(response => response.text())
    .then(data => {
        document.getElementById('hasil').innerHTML = data;

        setTimeout(function() {
            location.reload();
        }, 3000);
    })
    .catch(error => {
        document.getElementById('hasil').innerHTML =
            '<div class="alert alert-danger">Gagal menyimpan absensi. Silakan coba lagi.</div>';
    });
}

let html5QrcodeScanner = new Html5QrcodeScanner(
    "reader",
    {
        fps: 10,
        qrbox: 250
    }
);

html5QrcodeScanner.render(suksesScan);
</script>

</body>
</html>
