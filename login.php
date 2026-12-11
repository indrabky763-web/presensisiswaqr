<?php
include 'config/koneksi.php';

if (isset($_POST['login'])) {

    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

     $query = mysqli_query($conn,
        "SELECT * FROM users WHERE username='$username'"
    );

    if(mysqli_num_rows($query) > 0){

        $user = mysqli_fetch_assoc($query);

        if(password_verify($password, $user['password'])){

            $_SESSION['id_user'] = $user['id'];
            $_SESSION['id_guru'] = $user['id_guru'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];

            if($user['role']=='admin'){
                header("Location: admin/dashboard.php");
            }

            elseif($user['role']=='guru'){
                header("Location: guru/dashboard.php");
            }

            elseif($user['role']=='kepsek'){
                header("Location: kepsek/dashboard.php");
            }

            exit;
        }

        else{
            $error = "Password Salah!";
        }
    }

    else{
        $error = "Username Tidak Ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Login Sistem Absensi Siswa</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

<style>

body{
    background:
    linear-gradient(
    135deg,
    #0d6efd,
    #6610f2
    );

    min-height:100vh;

    display:flex;
    justify-content:center;
    align-items:center;
}

.card-login{

    border:none;
    border-radius:20px;

    box-shadow:
    0 10px 30px rgba(0,0,0,.2);

    overflow:hidden;
}

.left-side{

    background:
    linear-gradient(
    135deg,
    #198754,
    #20c997
    );

    color:white;

    padding:40px;

    height:100%;
}

.logo{
    font-size:70px;
}

.form-control{
    border-radius:12px;
}

.btn-login{
    border-radius:12px;
    padding:12px;
    font-weight:bold;
}

</style>

</head>
<body>

<div class="container">

<div class="row justify-content-center">

<div class="col-lg-9">

<div class="card card-login">

<div class="row g-0">

<div class="col-md-5">

<div class="left-side d-flex flex-column justify-content-center align-items-center">

<i class="fa-solid fa-school logo"></i>

<h3 class="mt-3 text-center">
SMPN 01 TERIAK
</h3>

<p class="text-center">
Sistem Absensi Siswa Berbasis QR Code
</p>

</div>

</div>

<div class="col-md-7">

<div class="card-body p-5">

<h3 class="mb-4 text-center">
Login Sistem
</h3>

<?php if(isset($error)){ ?>

<div class="alert alert-danger">
<?= $error ?>
</div>

<?php } ?>

<form method="POST">

<div class="mb-3">

<label>Username</label>

<input
type="text"
name="username"
class="form-control"
required>

</div>

<div class="mb-3">

<label>Password</label>

<input
type="password"
name="password"
class="form-control"
required>

</div>

<button
type="submit"
name="login"
class="btn btn-primary btn-login w-100">

<i class="fa fa-sign-in-alt"></i>

Login

</button>

</form>

</div>

</div>

</div>

</div>

</div>

</div>

</div>

</body>
</html>