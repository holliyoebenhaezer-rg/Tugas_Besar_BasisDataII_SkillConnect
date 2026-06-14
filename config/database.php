<?php

require_once __DIR__ . '/../vendor/autoload.php';

try {

    $mongo = new MongoDB\Client(
        "mongodb://localhost:27017"
    );

    $db = $mongo->skillconnect;

} catch (Exception $e) {

    die("Koneksi MongoDB gagal : " . $e->getMessage());

}