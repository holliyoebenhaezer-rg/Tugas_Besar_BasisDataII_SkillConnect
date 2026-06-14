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

$user = $db->users->findOne([
    "_id" => new ObjectId(
        $_SESSION['user_id']
    )
]);

?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">

<title>Profil Saya</title>

<link rel="stylesheet"
href="../assets/css/dashboard.css">

</head>

<body>

<div class="wrapper">

<?php include "../includes/talent_sidebar.php"; ?>

<div class="main">

<div class="navbar">

<h3>👤 Profil Saya</h3>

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

<img
src="../assets/uploads/<?= $user->photo ?>"
style="
width:120px;
height:120px;
border-radius:50%;
object-fit:cover;
"
onerror="this.src='../assets/uploads/default.png';">

<?php
}
else
{
?>

<img src="../assets/uploads/default.png" style="width:120px; height:120px; border-radius:50%; object-fit:cover;">

<?php
}
?>

</div>

<div class="profile-info">

<h2>

<?= $user->nama ?>

</h2>

<p>

<?= $user->headline ?? "Belum ada headline" ?>

</p>

<br>

<a
href="edit_profile.php"
class="btn btn-primary">

✏ Edit Profil

</a>

</div>

</div>

<div class="info-card">

<h3>📝 Tentang Saya</h3>

<br>

<p>

<?= $user->bio ?? "-" ?>

</p>

</div>

<div class="info-card">

<h3>📌 Informasi Dasar</h3>

<br>

<p>

<b>Umur :</b>

<?= $user->age ?? "-" ?>

Tahun

</p>

<br>

<p>

<b>Nomor HP :</b>

<?= $user->phone ?? "-" ?>

</p>

<br>

<p>

<b>Pendidikan :</b>

<?= $user->education ?? "-" ?>

</p>

<br>

<p>

<b>Lokasi :</b>

<?= $user->location ?? "-" ?>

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

<span class="skill-tag">

<?= $skill ?>

</span>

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

<p>

<?= $user->experience ?? "-" ?>

</p>

</div>

<div class="info-card">

<h3>🌐 Portfolio & Social Media</h3>

<br>

<p>

<b>Portfolio :</b>

<br>

<?= $user->portfolio ?? "-" ?>

</p>

<br>

<p>

<b>Github :</b>

<br>

<?= $user->github ?? "-" ?>

</p>

<br>

<p>

<b>LinkedIn :</b>

<br>

<?= $user->linkedin ?? "-" ?>

</p>

</div>

</div>

</div>

</div>

</div>

</body>

</html>