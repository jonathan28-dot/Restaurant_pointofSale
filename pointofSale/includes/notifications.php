<?php
// Notification functions
function sendNotification($user_id, $title, $message, $type = 'info') {
    global $conn;
    $title = mysqli_real_escape_string($conn, $title);
    $message = mysqli_real_escape_string($conn, $message);
    $type = mysqli_real_escape_string($conn, $type);
    
    $query = "INSERT INTO notifications (user_id, title, message, type) 
              VALUES ($user_id, '$title', '$message', '$type')";
    return mysqli_query($conn, $query);
}

function sendNotificationToAllUsers($title, $message, $type = 'info', $exclude_role = null) {
    global $conn;
    $title = mysqli_real_escape_string($conn, $title);
    $message = mysqli_real_escape_string($conn, $message);
    $type = mysqli_real_escape_string($conn, $type);
    
    $query = "SELECT id FROM users";
    if($exclude_role) {
        $query .= " WHERE role != '$exclude_role'";
    }
    
    $users = mysqli_query($conn, $query);
    $success = true;
    
    while($user = mysqli_fetch_assoc($users)) {
        $insert = "INSERT INTO notifications (user_id, title, message, type) 
                   VALUES ({$user['id']}, '$title', '$message', '$type')";
        if(!mysqli_query($conn, $insert)) {
            $success = false;
        }
    }
    
    return $success;
}
?>