<?php
session_start();

require_once "../config/database.php";

if(isset($_POST['register']))
{
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $db->users->insertOne([
        "nama" => $nama,
        "email" => $email,
        "password" => $password,
        "role" => $role,
        "headline" => "",
        "bio" => "",
        "skills" => [],
        "experience" => "",
        "education" => "",
        "portfolio" => "",
        "github" => "",
        "linkedin" => "",
        "photo" => "default.png",
        "created_at" => date("Y-m-d H:i:s")
    ]);

    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

<div class="auth-container">

    <div class="auth-left">
        <div class="auth-box-wrapper">
            <div class="auth-box">
                <h2>Register</h2>
                <p class="subtitle">Bergabunglah dan mulai temukan kolaborasi terbaik Anda</p>

                <form method="POST">
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" placeholder="Masukkan nama lengkap Anda" required>
                    </div>

                    <div class="form-group">
                        <label>Alamat Email</label>
                        <input type="email" name="email" placeholder="Contoh: nama@email.com" required>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Buat password minimal 3 karakter" required>
                    </div>

                    <div class="form-group">
                        <label>Mendaftar Sebagai</label>
                        <select name="role" required>
                            <option value="owner">Owner Project </option>
                            <option value="talent">Talent </option>
                        </select>
                    </div>

                    <button type="submit" name="register" class="btn btn-primary">
                        Mulai Mendaftar
                    </button>
                </form>

                <div class="auth-footer">
                    Sudah punya akun? <a href="login.php">Login di sini</a>
                </div>
            </div>
        </div>
    </div>

    <div class="auth-right"></div>

</div>

</body>
</html>