<?php

session_start();

require_once "../config/database.php";

use MongoDB\BSON\ObjectId;

if(
    !isset($_SESSION['user_id'])
    ||
    $_SESSION['role'] != "talent"
){
    header("Location: ../auth/login.php");
    exit;
}

$projectId = $_GET['id'] ?? null;

if(!$projectId){
    header("Location: browse_projects.php");
    exit;
}

try {
    $project = $db->projects->findOne([
        "_id" => new ObjectId($projectId)
    ]);
} catch (Exception $e) {
    die("Format ID Project tidak valid");
}

if(!$project)
{
    die("Project tidak ditemukan");
}

$statusProyek = $project->status ?? "Aktif";
$pendidikan = $project->pendidikan ?? "-";
$umurMin = $project->umur_min ?? "-";
$umurMax = $project->umur_max ?? "-";
$pengalaman = $project->pengalaman ?? "-";
$lokasi = $project->lokasi ?? "-";

?>

<!DOCTYPE html>
<html>

<head>
<meta charset="UTF-8">
<title>Detail Persyaratan Project</title>
<link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<div class="wrapper">

<?php include "../includes/talent_sidebar.php"; ?>

<div class="main">

<div class="navbar">
    <h3>📋 Detail Persyaratan Project</h3>
</div>

<div class="content">
<div class="page-container">

<div class="form-card">
    <h2><?= htmlspecialchars($project->judul) ?></h2>
    <p style="color:#64748b;">Oleh: <?= htmlspecialchars($project->owner_nama) ?></p>
    <br>
    <a href="browse_projects.php" class="btn" style="background: #64748b; color: white; display: inline-block; text-decoration: none; border-radius:4px;">
        ← Kembali ke Bursa Project
    </a>
</div>

<div class="project-card">

    <h3>Deskripsi Ringkas:</h3>
    <p><?= htmlspecialchars($project->deskripsi) ?></p>
    <br>

    <div class="info-card" style="background: #f8fafc; padding: 15px; border-radius: 6px;">
        <p><b>🛠 Skill Dibutuhkan:</b><br><?= htmlspecialchars($project->skill) ?></p><br>
        <p><b>🎓 Pendidikan Minimal:</b><br><?= htmlspecialchars($pendidikan) ?></p><br>
        <p><b>🎂 Batasan Umur:</b><br><?= htmlspecialchars($umurMin) ?> - <?= htmlspecialchars($umurMax) ?> Tahun</p><br>
        <p><b>💼 Pengalaman Minimal:</b><br><?= htmlspecialchars($pengalaman) ?> Tahun</p><br>
        <p><b>📍 Lokasi Penempatan:</b><br><?= htmlspecialchars($lokasi) ?></p>
    </div>

    <br>
    
    <?php if($statusProyek == "Aktif"): ?>
        <a href="apply.php?id=<?= (string)$project->_id ?>" class="btn btn-primary" style="display: inline-block; width: 100%; text-align: center; box-sizing: border-box; text-decoration: none; border-radius: 4px;">
            🚀 Kirim Lamaran (Apply Project)
        </a>
    <?php else: ?>
        <div style="background: #fef2f2; border: 1px solid #fee2e2; color: #991b1b; padding: 15px; text-align: center; font-weight: bold; border-radius: 6px;">
            🔒 Maaf, Pendaftaran Project Ini Sudah Ditutup atau Ditangguhkan oleh Admin.
        </div>
    <?php endif; ?>

</div>

</div>
</div>

</div>
</div>

</body>
</html>