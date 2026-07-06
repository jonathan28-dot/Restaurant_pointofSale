<?php
require_once '../config/db.php';
if(!isSuperAdmin()) exit();

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    $result = mysqli_query($conn, "SELECT * FROM suppliers WHERE id=$id");
    echo json_encode(mysqli_fetch_assoc($result));
}
?>