<?php
session_start();
require 'config.php'; // File koneksi database

$swal_script = "";

if(isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // Ambil user berdasarkan kolom 'nama' (username) dan role
    $sql = "SELECT u.*, r.role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.nama = '$username'";
            
    $query = mysqli_query($conn, $sql);
    $user  = mysqli_fetch_assoc($query);

    // Gunakan md5 jika database pakai MD5
    if($user && md5($password) === $user['password']) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role_name']; 

        $swal_script = "
        Swal.fire({
            icon: 'success',
            title: 'Login Berhasil!',
            text: 'Selamat datang, " . $user['nama'] . "',
            timer: 1500,
            showConfirmButton: false
        }).then(() => { window.location='dashboard.php'; });
        ";
    } else {
        $swal_script = "
        Swal.fire({
            icon: 'error',
            title: 'Login Gagal',
            text: 'Username atau password salah!'
        });
        ";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | Kehadiran Asrama</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<style>
:root {
    --primary: #4b7bec;
    --primary-hover: #3867d6;
    --white: #fff;
    --text-gray: #555;
    --bg-light: #f0f2f5;
    --input-bg: #fafafa;
}

* { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: var(--bg-light);
    padding: 20px;
}

.login-card {
    background: var(--white);
    width: 100%;
    max-width: 400px;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.login-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 35px rgba(0,0,0,0.15);
}

.login-header { text-align: center; margin-bottom: 30px; }

.login-header .logo-icon {
    background: var(--primary);
    color: var(--white);
    width: 60px; height: 60px;
    border-radius: 12px;
    display: flex; justify-content: center; align-items: center;
    font-size: 28px; margin: 0 auto 15px;
}

h2 { margin-bottom: 5px; color: #333; }
.login-header p { color: var(--text-gray); font-size: 14px; }

.form-group { margin-bottom: 20px; }
.form-group label { font-size: 13px; font-weight: 600; display: block; margin-bottom: 8px; color: #333; }

.input-wrapper { position: relative; display: flex; align-items: center; }
.input-wrapper i:not(.toggle-password) { position: absolute; left: 15px; color: var(--text-gray); }

.form-group input {
    width: 100%; padding: 12px 45px;
    border-radius: 10px; border: 1px solid #ddd;
    background: var(--input-bg); transition: all 0.3s ease;
    font-size: 14px;
    color: #333;
}

.form-group input:focus {
    border-color: var(--primary);
    outline: none;
    box-shadow: 0 0 5px rgba(75,123,236,0.3);
}

.toggle-password { position: absolute; right: 15px; cursor: pointer; color: var(--text-gray); }

.btn-login {
    width: 100%; padding: 14px;
    background: var(--primary);
    color: var(--white); border: none; border-radius: 10px;
    font-weight: 600; font-size: 15px;
    cursor: pointer; transition: all 0.3s ease;
}

.btn-login:hover {
    background: var(--primary-hover);
    transform: translateY(-2px);
}
</style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <!-- Logo diubah jadi icon user-check untuk kehadiran -->
        <div class="logo-icon"><i class="fas fa-user-check"></i></div>
        <h2>LOGIN</h2>
        <p>Sistem Kehadiran Asrama</p>
    </div>

    <form method="post">
        <div class="form-group">
            <label>Username</label>
            <div class="input-wrapper">
                <i class="fas fa-user"></i>
                <input type="text" name="username" placeholder="Username Anda" required autofocus>
            </div>
        </div>

        <div class="form-group">
            <label>Password</label>
            <div class="input-wrapper">
                <i class="fas fa-lock"></i>
                <input type="password" id="password" name="password" placeholder="Password Anda" required>
                <i class="fas fa-eye toggle-password" id="eyeIcon" onclick="togglePassword()"></i>
            </div>
        </div>

        <button type="submit" name="login" class="btn-login">
            MASUK <i class="fas fa-sign-in-alt"></i>
        </button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    <?= $swal_script ?>

    function togglePassword() {
        const passwordField = document.getElementById("password");
        const eyeIcon = document.getElementById("eyeIcon");
        if(passwordField.type === "password") {
            passwordField.type = "text";
            eyeIcon.classList.replace("fa-eye", "fa-eye-slash");
        } else {
            passwordField.type = "password";
            eyeIcon.classList.replace("fa-eye-slash", "fa-eye");
        }
    }
</script>

</body>
</html>
