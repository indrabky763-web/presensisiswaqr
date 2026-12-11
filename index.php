
<?php
session_start();

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: admin/dashboard.php");
            exit();

        case 'guru':
            header("Location: guru/dashboard.php");
            exit();

        case 'kepsek':
            header("Location: kepsek/dashboard.php");
            exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Siswa | SMPN 01 Teriak</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #1455a3;
            --secondary: #0b2f5b;
            --light: #f3f7fc;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: var(--light);
            color: #263445;
        }

        .navbar {
            background: #fff;
            box-shadow: 0 2px 15px rgba(0,0,0,.06);
        }

        .navbar-brand {
            font-weight: 800;
            color: var(--primary);
        }

        .logo {
            width: 45px;
            height: 45px;
            object-fit: contain;
            margin-right: 10px;
        }

        .hero {
            background: linear-gradient(120deg, #0b2f5b, #1768bd);
            color: white;
            padding: 90px 0;
            overflow: hidden;
        }

        .hero h1 {
            font-size: clamp(32px, 5vw, 48px);
            font-weight: 800;
            line-height: 1.2;
        }

        .hero p {
            color: #e1edff;
            font-size: 17px;
            line-height: 1.8;
        }

        .hero-icon {
            font-size: 150px;
            color: rgba(255,255,255,.9);
        }

        .btn-login {
            background: #fff;
            color: var(--primary);
            border-radius: 9px;
            padding: 13px 25px;
            font-weight: 700;
            text-decoration: none;
            display: inline-block;
        }

        .btn-login:hover {
            background: #eaf2ff;
            color: var(--secondary);
        }

        .btn-outline-light {
            border-radius: 9px;
            padding: 12px 22px;
        }

        .section-title {
            font-weight: 800;
            color: var(--secondary);
        }

        .feature-card {
            background: white;
            padding: 30px 22px;
            border-radius: 15px;
            height: 100%;
            box-shadow: 0 5px 25px rgba(0,0,0,.05);
            transition: .3s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
        }

        .feature-icon {
            width: 65px;
            height: 65px;
            background: #e7f1ff;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            font-size: 27px;
            margin-bottom: 20px;
        }

        .step-number {
            width: 45px;
            height: 45px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin: auto auto 15px;
        }

        .login-section {
            background: #e8f1fc;
            padding: 65px 0;
        }

        .login-box {
            background: white;
            border-radius: 18px;
            padding: 35px;
            box-shadow: 0 8px 30px rgba(0,0,0,.06);
        }

        footer {
            background: var(--secondary);
            color: #dce9fa;
            padding: 25px 0;
        }

        @media(max-width: 768px) {
            .hero {
                padding: 60px 0;
                text-align: center;
            }

            .hero-icon {
                font-size: 100px;
                margin-top: 35px;
            }

            .login-box {
                padding: 25px 20px;
            }
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="assets/logo-smp.jpeg" class="logo"
                 onerror="this.style.display='none'" alt="Logo Sekolah">
            <span>SMPN 01 TERIAK</span>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                <li class="nav-item">
                    <a class="nav-link" href="#beranda">Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#fitur">Fitur</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#cara-kerja">Cara Kerja</a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-primary px-4 mt-2 mt-lg-0"
                       href="login.php">
                        <i class="fas fa-sign-in-alt me-2"></i>Login
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- HERO -->
<section class="hero" id="beranda">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="badge bg-light text-primary mb-3 px-3 py-2">
                    SISTEM INFORMASI SEKOLAH
                </span>

                <h1>
                    Sistem Informasi<br>
                    Absensi Siswa<br>
                    Berbasis QR Code
                </h1>

                <p class="mt-4">
                    Selamat datang di sistem informasi absensi siswa
                    SMPN 01 Teriak. Sistem ini membantu proses pencatatan,
                    pengelolaan, dan pemantauan kehadiran siswa secara
                    digital menggunakan teknologi QR Code.
                </p>

                <div class="d-flex gap-3 flex-wrap justify-content-center justify-content-lg-start mt-4">
                    <a href="login.php" class="btn-login">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Masuk ke Sistem
                    </a>

                    <a href="#fitur" class="btn btn-outline-light">
                        Pelajari Sistem
                    </a>
                </div>
            </div>

            <div class="col-lg-5 text-center">
                <i class="fas fa-qrcode hero-icon"></i>
                <h5 class="mt-3 fw-bold">Smart Attendance System</h5>
                <p class="small">Absensi lebih mudah dan terkomputerisasi</p>
            </div>
        </div>
    </div>
</section>

<!-- FITUR -->
<section class="py-5" id="fitur">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="section-title">Fitur Sistem</h2>
            <p class="text-muted">
                Fasilitas yang tersedia dalam sistem absensi siswa.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <h5 class="fw-bold">Scan QR Code</h5>
                    <p class="text-muted mb-0">
                        Pencatatan kehadiran siswa melalui pemindaian
                        QR Code menggunakan kamera perangkat.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h5 class="fw-bold">Manajemen Data</h5>
                    <p class="text-muted mb-0">
                        Pengelolaan data siswa, guru, kelas, dan
                        pengguna secara terstruktur.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h5 class="fw-bold">Laporan Absensi</h5>
                    <p class="text-muted mb-0">
                        Melihat rekapitulasi kehadiran siswa berdasarkan
                        kelas dan periode tertentu.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CARA KERJA -->
<section class="py-5 bg-white" id="cara-kerja">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="section-title">Cara Kerja Sistem</h2>
            <p class="text-muted">
                Proses pencatatan kehadiran siswa menggunakan QR Code.
            </p>
        </div>

        <div class="row g-4 text-center">
            <div class="col-md-3">
                <div class="step-number">1</div>
                <h6 class="fw-bold">Login Guru</h6>
                <p class="text-muted small">
                    Guru masuk ke sistem menggunakan akun yang telah
                    terdaftar.
                </p>
            </div>

            <div class="col-md-3">
                <div class="step-number">2</div>
                <h6 class="fw-bold">Buka Scan QR</h6>
                <p class="text-muted small">
                    Guru membuka menu pemindaian QR Code.
                </p>
            </div>

            <div class="col-md-3">
                <div class="step-number">3</div>
                <h6 class="fw-bold">Scan QR Siswa</h6>
                <p class="text-muted small">
                    QR Code siswa dipindai menggunakan kamera
                    handphone atau laptop.
                </p>
            </div>

            <div class="col-md-3">
                <div class="step-number">4</div>
                <h6 class="fw-bold">Absensi Tersimpan</h6>
                <p class="text-muted small">
                    Data kehadiran tersimpan dan dapat dilihat
                    melalui laporan absensi.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- LOGIN -->
<section class="login-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="login-box text-center">
                    <div class="feature-icon mx-auto">
                        <i class="fas fa-user-lock"></i>
                    </div>

                    <h3 class="section-title">Akses Sistem Absensi</h3>

                    <p class="text-muted mt-3">
                        Silakan login menggunakan akun yang telah
                        diberikan oleh administrator sekolah.
                    </p>

                    <a href="login.php" class="btn btn-primary btn-lg px-5 mt-2">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Login Sekarang
                    </a>

                    <div class="mt-4 text-muted small">
                        <i class="fas fa-shield-alt me-1"></i>
                        Akses tersedia untuk Admin, Guru, dan Kepala Sekolah.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer>
    <div class="container text-center">
        <h6 class="fw-bold mb-2">SMPN 01 TERIAK</h6>
        <p class="small mb-2">
            Sistem Informasi Absensi Siswa Berbasis Website Menggunakan QR Code
        </p>
        <p class="small mb-0">
            &copy; <?php echo date('Y'); ?> SMPN 01 Teriak. All Rights Reserved.
        </p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
