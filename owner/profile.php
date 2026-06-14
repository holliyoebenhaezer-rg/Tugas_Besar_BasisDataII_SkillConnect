<?php

session_start();

require_once "../config/database.php";

use MongoDB\BSON\ObjectId;

if(
    !isset($_SESSION['user_id'])
    ||
    $_SESSION['role'] != "owner"
){
    header("Location: ../auth/login.php");
    exit;
}

$user = $db->users->findOne([
    "_id" => new ObjectId(
        $_SESSION['user_id']
    )
]);

// PERBAIKAN UTAMA: Memastikan form simpan diproses dengan aman
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan']))
{
    $id_user = $_SESSION['user_id'];
    $photo_name = isset($user->photo) ? (string)$user->photo : "default.png";

    if(isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
        $file_name = $_FILES['photo']['name'];
        $file_tmp = $_FILES['photo']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_ext = ["jpg", "jpeg", "png"];
        
        if(in_array($file_ext, $allowed_ext)) {
            $photo_name = "owner_" . $id_user . "_" . time() . "." . $file_ext;
            $upload_path = "../assets/uploads/" . $photo_name;
            
            move_uploaded_file($file_tmp, $upload_path);
        }
    }

    $db->users->updateOne(
        [
            "_id" => new ObjectId(
                $_SESSION['user_id']
            )
        ],
        [
            '$set' => [
                "headline" => $_POST['headline'],
                "bio" => $_POST['bio'],
                "phone" => $_POST['phone'],
                "location" => $_POST['location'],
                "website" => $_POST['website'],
                "photo" => $photo_name 
            ]
        ]
    );

    // Bersihkan seluruh data POST dari memori server sebelum berpindah halaman
    unset($_POST);
    
    // Alihkan halaman ke dirinya sendiri dengan metode GET murni agar putaran loop berhenti total
    header("Location: profile.php?status=success");
    exit;
}

$current_photo = (isset($user->photo) && !empty($user->photo)) ? (string)$user->photo : "default.png";

?>

<!DOCTYPE html>
<html>

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profil Owner</title>
<link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<div class="wrapper">

<?php include "../includes/owner_sidebar.php"; ?>

<div class="main">

<div class="navbar">
    <h3>👤 Profil Owner</h3>
</div>

<div class="content">

<div class="page-container">

    <?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div style="background: #f0fdf4; border-left: 4px solid #10b981; padding: 12px; margin-bottom: 20px; color: #15803d; border-radius: 4px; font-weight: bold; font-size: 14px;">
            ✓ Perubahan profil dan foto berhasil disimpan!
        </div>
    <?php endif; ?>

    <div class="card">

    <div class="profile-header" style="display: flex; align-items: center; gap: 20px;">

    <div class="profile-avatar-container">
        <img src="../assets/uploads/<?= $current_photo ?>" 
             alt="Profil" 
             style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid #3b82f6;"
             onerror="this.src='../assets/uploads/default.png';">
    </div>

    <div>
    <h2><?= htmlspecialchars((string)($user->nama ?? "Owner")) ?></h2>
    <p style="margin-top:10px;color:#64748b;">
        <?= htmlspecialchars((string)($user->headline ?? "Belum menambahkan headline")) ?>
    </p>
    </div>

    </div>

    <hr style="margin:25px 0;">

    <h3>Tentang Saya</h3>
    <br>
    <p><?= htmlspecialchars((string)($user->bio ?? "Belum ada deskripsi.")) ?></p>
    <br><br>

    <div class="cards">

    <div class="stat-card">
        <h3>📍 Lokasi</h3>
        <p style="font-size:15px; font-weight: normal; color: #334155;">
            <?= htmlspecialchars((string)($user->location ?? "-")) ?>
        </p>
    </div>

    <div class="stat-card">
        <h3>📞 No HP</h3>
        <p style="font-size:15px; font-weight: normal; color: #334155;">
            <?= htmlspecialchars((string)($user->phone ?? "-")) ?>
        </p>
    </div>

    <div class="stat-card">
        <h3>🌐 Website</h3>
        <p style="font-size:15px; font-weight: normal; color: #334155;">
            <?= htmlspecialchars((string)($user->website ?? "-")) ?>
        </p>
    </div>

    </div>

    </div>

    <div class="form-card">

    <h2>Edit Profil</h2>
    <br>

    <form method="POST" enctype="multipart/form-data">

    <div class="form-group" style="margin-bottom: 15px;">
        <label style="font-weight: bold; display: block; margin-bottom: 5px;">Foto Profil</label>
        <input type="file" name="photo" style="border: none; padding: 0;">
    </div>

    <div class="form-group">
    <label>Headline</label>
    <input type="text" name="headline" value="<?= htmlspecialchars((string)($user->headline ?? '')) ?>" placeholder="Founder SkillConnect, Project Owner, dll">
    </div>

    <div class="form-group">
    <label>Tentang Saya</label>
    <textarea name="bio"><?= htmlspecialchars((string)($user->bio ?? '')) ?></textarea>
    </div>

    <div class="form-group">
    <label>Nomor HP</label>
    <input type="text" name="phone" value="<?= htmlspecialchars((string)($user->phone ?? '')) ?>">
    </div>

    <div class="form-group">
    <label>Lokasi</label>
    <input type="text" name="location" value="<?= htmlspecialchars((string)($user->location ?? '')) ?>">
    </div>

    <div class="form-group">
    <label>Website</label>
    <input type="text" name="website" value="<?= htmlspecialchars((string)($user->website ?? '')) ?>">
    </div>

    <br>
    <button type="submit" name="simpan" class="btn btn-primary">
        💾 Simpan Profil
    </button>

    </form>

    </div>

</div>

</div>

</div>

</div>

</body>
</html>