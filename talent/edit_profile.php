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
    "_id" => new ObjectId($_SESSION['user_id'])
]);

if(isset($_POST['simpan']))
{
    // Menggunakan foto lama sebagai cadangan default jika tidak upload foto baru
    $photoName = $user->photo ?? "default.png";

    if(
        isset($_FILES['photo'])
        &&
        $_FILES['photo']['name'] != ""
    )
    {
        $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        
        // REVISI 1: Menyeragamkan nama file dan memindahkannya langsung ke folder assets/uploads/
        $photoName = "talent_" . $_SESSION['user_id'] . "_" . time() . "." . $file_ext;

        move_uploaded_file(
            $_FILES['photo']['tmp_name'],
            "../assets/uploads/" . $photoName
        );
    }

    $skills =
    array_map(
        'trim',
        explode(
            ',',
            $_POST['skills']
        )
    );

    $db->users->updateOne(

        [
            "_id" => new ObjectId(
                $_SESSION['user_id']
            )
        ],

        [
            '$set' => [

                "headline" =>
                $_POST['headline'],

                "bio" =>
                $_POST['bio'],

                "phone" => 
                $_POST['phone'],

                "age" =>
                (int)$_POST['age'],

                "education" =>
                $_POST['education'],

                "location" =>
                $_POST['location'],

                "skills" =>
                $skills,

                "experience" =>
                $_POST['experience'],

                "portfolio" =>
                $_POST['portfolio'],

                "github" =>
                $_POST['github'],

                "linkedin" =>
                $_POST['linkedin'],

                "photo" =>
                $photoName // Menyimpan nama file murni hasil revisi

            ]
        ]
    );

    header("Location: profile.php");
    exit;
}

// Mengambil data pendidikan lama untuk penyeleksian otomatis di tag <select>
$current_education = $user->education ?? "";

?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">

<title>Edit Profil</title>

<link rel="stylesheet"
href="../assets/css/dashboard.css">

</head>

<body>

<div class="wrapper">

<?php include "../includes/talent_sidebar.php"; ?>

<div class="main">

<div class="navbar">

<h3>✏ Edit Profil</h3>

</div>

<div class="content">

<div class="page-container">

<div class="form-card">

<h2>Lengkapi Profil Profesional Anda</h2>

<p>
Profil yang lengkap akan meningkatkan peluang diterima owner.
</p>

<br>

<form
method="POST"
enctype="multipart/form-data">

<div class="form-group">

<label>Foto Profil</label>

<input
type="file"
name="photo">

</div>

<div class="form-group">

<label>Headline</label>

<input
type="text"
name="headline"
value="<?= htmlspecialchars((string)($user->headline ?? '')) ?>">

</div>

<div class="form-group">

<label>Tentang Saya</label>

<textarea
name="bio"><?= htmlspecialchars((string)($user->bio ?? '')) ?></textarea>

</div>

<div class="form-group">

<label>Umur</label>

<input
type="number"
name="age"
value="<?= $user->age ?? '' ?>">

</div>

<div class="form-group">
    <label>Nomor HP </label>
    <input 
        type="text" 
        name="phone" 
        value="<?= htmlspecialchars((string)($user->phone ?? '')) ?>" 
        placeholder="Contoh: 085711223344">
</div>

<div class="form-group">

<label>Pendidikan Terakhir</label>

<select name="education">

<option value="SMA/SMK" <?= ($current_education == "SMA/SMK") ? "selected" : "" ?>>
SMA / SMK
</option>

<option value="D3" <?= ($current_education == "D3") ? "selected" : "" ?>>
D3
</option>

<option value="S1" <?= ($current_education == "S1") ? "selected" : "" ?>>
S1
</option>

<option value="S2" <?= ($current_education == "S2") ? "selected" : "" ?>>
S2
</option>

</select>

</div>

<div class="form-group">

<label>Lokasi</label>

<input
type="text"
name="location"
value="<?= htmlspecialchars((string)($user->location ?? '')) ?>">

</div>

<div class="form-group">

<label>Skill</label>

<input
type="text"
name="skills"
value="<?= isset($user->skills) ? htmlspecialchars(implode(', ', (array)$user->skills)) : '' ?>"
placeholder="HTML, CSS, JavaScript">

</div>

<div class="form-group">

<label>Pengalaman</label>

<textarea
name="experience"><?= htmlspecialchars((string)($user->experience ?? '')) ?></textarea>

</div>

<div class="form-group">

<label>Portfolio</label>

<input
type="text"
name="portfolio"
value="<?= htmlspecialchars((string)($user->portfolio ?? '')) ?>">

</div>

<div class="form-group">

<label>Github</label>

<input
type="text"
name="github"
value="<?= htmlspecialchars((string)($user->github ?? '')) ?>">

</div>

<div class="form-group">

<label>LinkedIn</label>

<input
type="text"
name="linkedin"
value="<?= htmlspecialchars((string)($user->linkedin ?? '')) ?>">

</div>

<br>

<button
type="submit"
name="simpan"
class="btn btn-primary">

💾 Simpan Profil

</button>

<a
href="profile.php"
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