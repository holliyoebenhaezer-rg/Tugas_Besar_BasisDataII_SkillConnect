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

$db->projects->deleteOne([

    "_id" => new ObjectId($id),

    "owner_id" => $_SESSION['user_id']

]);

header("Location: projects.php");
exit;