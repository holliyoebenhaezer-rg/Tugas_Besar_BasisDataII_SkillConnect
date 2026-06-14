<?php

session_start();

require_once "../config/database.php";

use MongoDB\BSON\ObjectId;

// Proteksi halaman
if(!isset($_SESSION['user_id'])){
    header("Location: ../auth/login.php");
    exit;
}

$photo = "";

if(
isset($_FILES['photo'])
&&
$_FILES['photo']['name'] != ""
)
{
    // Mengambil ekstensi file asli
    $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
    
    // REVISI 1: Penamaan file yang unik menggunakan ID user dan format pemindahan tepat ke folder assets/uploads/
    $namaFile = "talent_" . $_SESSION['user_id'] . "_" . time() . "." . $file_ext;

    move_uploaded_file(
        $_FILES['photo']['tmp_name'],
        "../assets/uploads/" . $namaFile
    );

    // REVISI 2: Yang disimpan ke MongoDB CUKUP nama filenya saja (string), bukan jalurnya!
    $photo = $namaFile;
}

$data = [

    "headline" =>
    $_POST['headline'],

    "bio" =>
    $_POST['bio'],

    "skills" =>
    array_map(
        'trim',
        explode(
            ",",
            $_POST['skills']
        )
    ),

    "experience" =>
    $_POST['experience'],

    "education" =>
    $_POST['education'],

    "portfolio" =>
    $_POST['portfolio'],

    "github" =>
    $_POST['github'],

    "linkedin" =>
    $_POST['linkedin']

];

if($photo!="")
{
    $data["photo"] = $photo;
}

$db->users->updateOne(

[
"_id" =>
new ObjectId(
$_SESSION['user_id']
)
],

[
'$set' => $data
]

);

header(
"Location: profile.php"
);
exit;