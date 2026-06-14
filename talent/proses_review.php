<?php
session_start();
require_once "../config/database.php";
use MongoDB\BSON\ObjectId;

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != "talent"){
    header("Location: ../auth/login.php");
    exit;
}

if(isset($_POST['kirim_review'])) {
    
    // Ambil data user Talent dari sesi login
    $talent_id = $_SESSION['user_id'];
    
    // Ambil data user dari DB untuk memastikan nama ter-update
    $user_talent = $db->users->findOne(["_id" => new ObjectId($talent_id)]);
    $talent_nama = $user_talent ? $user_talent->nama : "Talent";

    // Susun dokumen data sesuai format arsitektur NoSQL MongoDB
    $review_document = [
        "application_id" => new ObjectId($_POST['application_id']),
        "project_id"     => new ObjectId($_POST['project_id']),
        "project_judul"  => $_POST['project_judul'],
        "owner_id"       => new ObjectId($_POST['owner_id']),
        "owner_nama"     => $_POST['owner_nama'],
        "talent_id"      => new ObjectId($talent_id),
        "talent_nama"    => $talent_nama,
        "rating"         => (int)$_POST['rating'], // Simpan sebagai Integer agar bisa dihitung rata-ratanya
        "ulasan"         => $_POST['ulasan'],
        "created_at"     => date("Y-m-d H:i:s")
    ];

    // Eksekusi insert dokumen ke collection baru bernama 'reviews'
    // MongoDB otomatis membuat koleksinya jika belum ada
    $db->reviews->insertOne($review_document);

    // Setelah sukses, arahkan kembali ke daftar lamaran
    header("Location: my_applications.php?pesan=review_sukses");
    exit;
} else {
    header("Location: my_applications.php");
    exit;
}