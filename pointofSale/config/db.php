<?php
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'shop_management';

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'super_admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}
?>