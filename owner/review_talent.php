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

if(!isset($_GET['id']))
{
    header("Location: applications.php");
    exit;
}

$user = $db->users->findOne([
    "_id" => new ObjectId($_GET['id'])
]);

if(!$user)
{
    die("Data talent tidak ditemukan");
}

?>

<!DOCTYPE html>
<html>

<head>
<meta charset="UTF-8">
<title>Review Talent</title>
<link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<div class="wrapper">

<?php include "../includes/owner_sidebar.php"; ?>

<div class="main">

<div class="navbar">
    <h3>👨‍💻 Review Talent</h3>
</div>

<div class="content">

<div class="page-container">

<div class="profile-header">
<div class="profile-avatar">
<?php
if(
isset($user->photo)
&&
$user->photo != "default.png"
)
{
?>
<img src="../assets/uploads/<?= $user->photo ?>" style="width:120px; height:120px; border-radius:50%; object-fit:cover;">
<?php
}
else
{
?>
👤
<?php
}
?>
</div>

<div class="profile-info">
<h2><?= htmlspecialchars((string)($user->nama ?? "Nama Talent")) ?></h2>
<p><?= htmlspecialchars((string)($user->headline ?? "Belum ada headline")) ?></p>
</div>
</div>

<div class="info-card">
<h3>📝 Tentang Talent</h3>
<br>
<p><?= htmlspecialchars((string)($user->bio ?? "-")) ?></p>
</div>

<div class="info-card">
<h3>📌 Informasi Dasar</h3>
<br>

<p>
<b>Umur :</b> <?= htmlspecialchars((string)($user->age ?? "-")) ?> Tahun
</p>
<br>

<p>
<b>Pendidikan :</b> <?= htmlspecialchars((string)($user->education ?? "-")) ?>
</p>
<br>

<p>
<b>Nomor HP :</b> <?= htmlspecialchars((string)($user->phone ?? "-")) ?>
</p>
<br>

<p>
<b>Lokasi :</b> <?= htmlspecialchars((string)($user->location ?? "-")) ?>
</p>
</div>

<div class="info-card">
<h3>🚀 Skill</h3>
<br>
<?php
if(
isset($user->skills)
&&
count((array)$user->skills) > 0
)
{
foreach($user->skills as $skill)
{
?>
<span class="skill-tag"><?= htmlspecialchars((string)$skill) ?></span>
<?php
}
}
else
{
echo "Belum ada skill";
}
?>
</div>

<div class="info-card">
<h3>💼 Pengalaman</h3>
<br>
<p><?= htmlspecialchars((string)($user->experience ?? "-")) ?></p>
</div>

<div class="info-card">
<h3>🌐 Portfolio & Sosial Media</h3>
<br>

<p>
<b>Portfolio :</b>
<br>
<?= htmlspecialchars((string)($user->portfolio ?? "-")) ?>
</p>
<br>

<p>
<b>Github :</b>
<br>
<?= htmlspecialchars((string)($user->github ?? "-")) ?>
</p>
<br>

<p>
<b>LinkedIn :</b>
<br>
<?= htmlspecialchars((string)($user->linkedin ?? "-")) ?>
</p>
</div>

<br>
<a href="applications.php" class="btn btn-primary">
← Kembali ke Daftar Pelamar
</a>

</div>

</div>

</div>

</div>

</body>
</html>