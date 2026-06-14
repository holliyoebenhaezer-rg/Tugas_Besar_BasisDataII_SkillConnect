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

// Menangkap data dari form POST maupun fallback GET (agar tidak merusak link lama jika ada)
$id = $_POST['id'] ?? $_GET['id'] ?? null;
$status = $_POST['status'] ?? $_GET['status'] ?? null;
$komentar = $_POST['komentar'] ?? "";

if ($id && $status) {
    $db->applications->updateOne(
        [
            "_id" => new ObjectId($id)
        ],
        [
            '$set' => [
                "status" => $status,
                "komentar" => $komentar
            ]
        ]
    );
}

header("Location: applications.php");
exit;