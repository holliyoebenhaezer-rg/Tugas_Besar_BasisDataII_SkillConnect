<?php

session_start();

require_once "../config/database.php";

use MongoDB\BSON\ObjectId;

if(
    !isset($_SESSION['user_id'])
    ||
    $_SESSION['role'] != "admin"
){
    header("Location: ../auth/login.php");
    exit;
}

// PROSES AKSI: Blokir atau Aktifkan Akun + Sembunyikan Project
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $statusBaru = ($_GET['action'] == 'block') ? 'Nonaktif' : 'Aktif';

    // 1. Update status akun user
    $db->users->updateOne(
        ["_id" => new ObjectId($id)],
        ['$set' => ["status_akun" => $statusBaru]]
    );

    // 2. REVISI: Jika yang diblokir Owner, otomatis update semua status project miliknya
    if ($_GET['action'] == 'block') {
        $db->projects->updateMany(
            ["owner_id" => $id], 
            ['$set' => ["status" => "Nonaktif"]] 
        );
    } else {
        // Jika diaktifkan kembali, pulihkan project-nya menjadi Aktif lagi
        $db->projects->updateMany(
            ["owner_id" => $id],
            ['$set' => ["status" => "Aktif"]]
        );
    }

    header("Location: users.php?status=success");
    exit;
}

// Mengambil seluruh data pengguna (Kecuali Admin itu sendiri)
$users = $db->users->find([
    "role" => ['$ne' => "admin"]
]);

?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Manajemen Pengguna</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<div class="wrapper">

    <?php include "../includes/admin_sidebar.php"; ?>

    <div class="main">

        <div class="navbar">
            <h3>👥 Manajemen Pengguna (Users)</h3>
        </div>

        <div class="content">
            <div class="page-container">

                <div class="form-card">
                    <h2>Daftar Pengguna Platform</h2>
                    <p>Pantau, verifikasi, dan kelola hak akses akun Owner maupun Talent secara berkala.</p>
                </div>

                <div class="project-card" style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left;">
                        <thead>
                            <tr style="background: #f1f5f9; border-bottom: 2px solid #e2e8f0;">
                                <th style="padding: 12px 10px;">Nama Pengguna</th>
                                <th style="padding: 12px 10px;">Email</th>
                                <th style="padding: 12px 10px;">Role</th>
                                <th style="padding: 12px 10px;">Status Akun</th>
                                <th style="padding: 12px 10px; text-align: center;">Tindakan Keamanan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($users as $user): 
                                $statusAkun = $user->status_akun ?? "Aktif";
                            ?>
                            <tr style="border-bottom: 1px solid #edf2f7;">
                                <td style="padding: 15px 10px;"><b><?= $user->nama ?></b></td>
                                <td style="padding: 15px 10px;"><?= $user->email ?></td>
                                <td style="padding: 15px 10px;">
                                    <span class="badge <?= $user->role == 'owner' ? 'badge-success' : 'badge-warning' ?>">
                                        <?= ucfirst($user->role) ?>
                                    </span>
                                </td>
                                <td style="padding: 15px 10px;">
                                    <span class="badge <?= $statusAkun == 'Aktif' ? 'badge-success' : 'badge-danger' ?>">
                                        <?= $statusAkun ?>
                                    </span>
                                </td>
                                <td style="padding: 15px 10px; text-align: center;">
                                    <?php if($statusAkun == 'Aktif'): ?>
                                        <a href="users.php?action=block&id=<?= (string)$user->_id ?>" 
                                           class="btn" 
                                           style="background: #dc2626; color: white; padding: 6px 12px; text-decoration: none; font-size: 13px; border-radius: 4px;"
                                           onclick="return confirm('Apakah Anda yakin ingin memblokir akun ini beserta seluruh project miliknya?')">
                                            🛑 Blokir Akun
                                        </a>
                                    <?php else: ?>
                                        <a href="users.php?action=unblock&id=<?= (string)$user->_id ?>" 
                                           class="btn btn-primary" 
                                           style="padding: 6px 12px; text-decoration: none; font-size: 13px; border-radius: 4px;">
                                            ✔️ Aktifkan Kembali
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

    </div>
</div>

</body>
</html>