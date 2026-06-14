<?php
session_start();
require_once "../config/database.php";
use MongoDB\BSON\ObjectId;

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != "talent"){
    header("Location: ../auth/login.php");
    exit;
}

// Pastikan ada parameter ID Lamaran yang dikirim
if(!isset($_GET['app_id'])) {
    header("Location: my_applications.php");
    exit;
}

// Cari data lamaran terkait di collection applications
$application = $db->applications->findOne([
    "_id" => new ObjectId($_GET['app_id']),
    "talent_id" => $_SESSION['user_id'] // Pengaman agar tidak bisa mengisi ulasan milik orang lain
]);

if(!$application) {
    echo "Data lamaran tidak ditemukan.";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Beri Rating Proyek</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<div class="wrapper">
    <?php include "../includes/talent_sidebar.php"; ?>
    
    <div class="main">
        <div class="navbar">
            <h3>⭐ Beri Rating & Ulasan Proyek</h3>
        </div>
        
        <div class="content">
            <div class="page-container">
                <div class="form-card">
                    <h2>Bagaimana pengalaman Anda bekerja di proyek ini?</h2>
                    <p style="color: #64748b; margin-bottom: 20px;">
                        Ulasan Anda akan membantu rekan Talent lainnya untuk mengetahui reputasi proyek ini.
                    </p>
                    
                    <table class="table" style="margin-bottom: 25px; max-width: 500px;">
                        <tr>
                            <th>Proyek</th>
                            <td><strong><?= htmlspecialchars($application->project_judul) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Owner </th>
                            <td><?= htmlspecialchars($application->owner_nama) ?></td>
                        </tr>
                    </table>

                    <form action="proses_review.php" method="POST">
                        <input type="hidden" name="application_id" value="<?= $application->_id ?>">
                        <input type="hidden" name="project_id" value="<?= $application->project_id ?>">
                        <input type="hidden" name="project_judul" value="<?= htmlspecialchars($application->project_judul) ?>">
                        <input type="hidden" name="owner_id" value="<?= $application->owner_id ?>">
                        <input type="hidden" name="owner_nama" value="<?= htmlspecialchars($application->owner_nama) ?>">

                        <div class="form-group">
                            <label style="font-weight: bold; display:block; margin-bottom: 8px;">Nilai Rating (Bintang)</label>
                            <select name="rating" required style="max-width: 200px;">
                                <option value="5">⭐⭐⭐⭐⭐ (5 - Sangat Memuaskan)</option>
                                <option value="4">⭐⭐⭐⭐ (4 - Bagus)</option>
                                <option value="3">⭐⭐⭐ (3 - Cukup Baik)</option>
                                <option value="2">⭐⭐ (2 - Kurang Puas)</option>
                                <option value="1">⭐ (1 - Buruk / Kecewa)</option>
                            </select>
                        </div>

                        <div class="form-group" style="margin-top: 15px;">
                            <label style="font-weight: bold; display:block; margin-bottom: 8px;">Tulis Ulasan / Testimoni</label>
                            <textarea name="ulasan" placeholder="Ceritakan kepuasan Anda, kejelasan brief kerja, atau keramahan owner..." required></textarea>
                        </div>

                        <br>
                        <button type="submit" name="kirim_review" class="btn btn-primary">
                             Kirim Ulasan 
                        </button>
                        <a href="my_applications.php" class="btn" style="background: #e2e8f0; color: #1e293b; margin-left: 10px;">
                            Batal
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>