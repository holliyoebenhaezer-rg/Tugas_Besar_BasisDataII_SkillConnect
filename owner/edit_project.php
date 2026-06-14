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
    header("Location: projects.php");
    exit;
}

$id = $_GET['id'];

$project = $db->projects->findOne([
    "_id" => new ObjectId($id)
]);

if(!$project)
{
    die("Project tidak ditemukan");
}

if(isset($_POST['update']))
{

    $db->projects->updateOne(

        [
            "_id" => new ObjectId($id)
        ],

        [
            '$set' => [

                "judul" => $_POST['judul'],

                "deskripsi" => $_POST['deskripsi'],

                "skill" => $_POST['skill'],

                "pendidikan" => $_POST['pendidikan'],

                "umur_min" => (int)$_POST['umur_min'],

                "umur_max" => (int)$_POST['umur_max'],

                "pengalaman" => (int)$_POST['pengalaman'],

                "gender" => $_POST['gender'],

                "lokasi" => $_POST['lokasi']

            ]
        ]
    );

    header("Location: projects.php");
    exit;
}

?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">

<title>Edit Project</title>

<link rel="stylesheet"
href="../assets/css/dashboard.css">

</head>

<body>

<div class="wrapper">

<?php include "../includes/owner_sidebar.php"; ?>

<div class="main">

<div class="navbar">

<h3>✏ Edit Project</h3>

</div>

<div class="content">

<div class="page-container">

<div class="form-card">

<h2>Edit Informasi Project</h2>

<p>
Perbarui kebutuhan dan persyaratan talent.
</p>

<br>

<form method="POST">

<div class="form-group">

<label>Judul Project</label>

<input
type="text"
name="judul"
value="<?= $project->judul ?>"
required>

</div>

<div class="form-group">

<label>Deskripsi Project</label>

<textarea
name="deskripsi"
required><?= $project->deskripsi ?></textarea>

</div>

<div class="form-group">

<label>Skill Dibutuhkan</label>

<input
type="text"
name="skill"
value="<?= $project->skill ?>"
required>

</div>

<hr style="margin:25px 0;">

<h2>Persyaratan Talent</h2>

<br>

<div class="form-group">

<label>Pendidikan Minimal</label>

<select name="pendidikan">

<option
value="SMA/SMK"
<?= ($project->pendidikan ?? '')=="SMA/SMK" ? "selected" : "" ?>>
SMA / SMK
</option>

<option
value="D3"
<?= ($project->pendidikan ?? '')=="D3" ? "selected" : "" ?>>
D3
</option>

<option
value="S1"
<?= ($project->pendidikan ?? '')=="S1" ? "selected" : "" ?>>
S1
</option>

<option
value="S2"
<?= ($project->pendidikan ?? '')=="S2" ? "selected" : "" ?>>
S2
</option>

</select>

</div>

<div class="form-group">

<label>Umur Minimal</label>

<input
type="number"
name="umur_min"
value="<?= $project->umur_min ?? '' ?>"
required>

</div>

<div class="form-group">

<label>Umur Maksimal</label>

<input
type="number"
name="umur_max"
value="<?= $project->umur_max ?? '' ?>"
required>

</div>

<div class="form-group">

<label>Pengalaman Minimal (Tahun)</label>

<input
type="number"
name="pengalaman"
value="<?= $project->pengalaman ?? '' ?>"
required>

</div>

<div class="form-group">

<label>Jenis Kelamin</label>

<select name="gender">

<option
value="Bebas"
<?= ($project->gender ?? '')=="Bebas" ? "selected" : "" ?>>
Bebas
</option>

<option
value="Laki-laki"
<?= ($project->gender ?? '')=="Laki-laki" ? "selected" : "" ?>>
Laki-laki
</option>

<option
value="Perempuan"
<?= ($project->gender ?? '')=="Perempuan" ? "selected" : "" ?>>
Perempuan
</option>

</select>

</div>

<div class="form-group">

<label>Lokasi </label>

<input
type="text"
name="lokasi"
value="<?= $project->lokasi ?? '' ?>">

</div>

<br>

<button
type="submit"
name="update"
class="btn btn-primary">

💾 Update Project

</button>

<a
href="projects.php"
class="btn">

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