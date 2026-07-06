<?php
require_once 'config/db.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $notification_id = (int)$_POST['notification_id'];
    $user_id = $_SESSION['user_id'];
    
    $query = "UPDATE notifications SET is_read = 1 WHERE id = $notification_id AND user_id = $user_id";
    $result = mysqli_query($conn, $query);
    
    echo json_encode(['success' => $result]);
}
?>