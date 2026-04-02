<?php
require_once 'config/db.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    
    $query = "UPDATE notifications SET is_read = 1 WHERE user_id = $user_id AND is_read = 0";
    $result = mysqli_query($conn, $query);
    
    echo json_encode(['success' => $result]);
}
?>