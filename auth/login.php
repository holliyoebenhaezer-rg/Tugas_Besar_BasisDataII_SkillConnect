<?php
session_start();

require_once "../config/database.php";

if(isset($_POST['login']))
{
    $email = $_POST['email'];
    $password = $_POST['password'];

    $user = $db->users->findOne(
        ["email" => $email],
        [
            'typeMap' => [
                'root' => 'object',
                'document' => 'object',
                'array' => 'array'
            ]
        ]
    );

    if($user && password_verify($password, $user->password))
    {
        $statusAkun = isset($user->status_akun) ? trim(strtolower((string)$user->status_akun)) : "aktif";
        
        if ($statusAkun === "nonaktif") {
            $error = "Maaf, akun Anda telah ditangguhkan/diblokir oleh Admin.";
        } 
        else 
        {
            $_SESSION['user_id'] = (string)$user->_id;
            $_SESSION['nama'] = (string)$user->nama;
            $_SESSION['role'] = strtolower(trim((string)$user->role)); 

            // Pengalihan halaman berdasarkan role pengguna
            if($_SESSION['role'] === "admin")
            {
                header("Location: ../admin/dashboard.php");
                exit;
            }
            elseif($_SESSION['role'] === "owner")
            {
                header("Location: ../owner/dashboard.php");
                exit;
            }
            else
            {
                header("Location: ../talent/dashboard.php");
                exit;
            }
        }
    }
    else 
    {
        $error = "Email atau Password Salah";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SkillConnect</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>

<div class="auth-container">

    <div class="auth-left">
        <div class="auth-box-wrapper">
            <div class="auth-box">
                <h2>Selamat Datang Kembali</h2>
                <p class="subtitle">Silakan masuk ke akun SkillConnect Anda</p>

                <?php
                if(isset($error))
                {
                    echo "<p style='color:#ef4444; margin-bottom: 20px; font-weight: 600; font-size: 14px;'>⚠️ $error</p>";
                }
                ?>

                <form method="POST">
                    <div class="form-group">
                        <label>Alamat Email</label>
                        <input type="email" name="email" placeholder="Masukkan email Anda" required>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Masukkan password Anda" required>
                    </div>

                    <button type="submit" name="login" class="btn btn-primary">
                        Masuk Ke Akun
                    </button>
                </form>

                <div class="auth-footer">
                    Belum punya akun? <a href="register.php">Daftar Sekarang</a>
                </div>
            </div>
        </div>
    </div>

    <div class="auth-right"></div>

</div>

</body>
</html>