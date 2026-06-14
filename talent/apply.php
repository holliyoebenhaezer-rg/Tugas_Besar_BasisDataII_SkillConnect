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

if(!isset($_GET['id']))
{
    header("Location: browse_projects.php");
    exit;
}

$projectId = $_GET['id'];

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

/* Cek Duplikasi Apply */
$cekApply = $db->applications->findOne([
    "project_id" => (string)$projectId,
    "talent_id" => $_SESSION['user_id']
]);

if($cekApply)
{
    echo "
    <script>
    alert('Anda sudah pernah melamar project ini');
    window.location='my_applications.php';
    </script>
    ";
    exit;
}

/* Simpan Lamaran Baru */
$db->applications->insertOne([
    "project_id" => (string)$projectId,
    "project_judul" => $project->judul,
    "owner_id" => $project->owner_id,
    "owner_nama" => $project->owner_nama,
    "talent_id" => $_SESSION['user_id'],
    "talent_nama" => $_SESSION['nama'] ?? "Talent",
    "status" => "Pending",
    "komentar" => "", 
    "applied_at" => date("Y-m-d H:i:s"),
    "created_at" => date("Y-m-d H:i:s")
]);

echo "
<script>
alert('Lamaran berhasil dikirim');
window.location='my_applications.php';
</script>
";
exit;
?>