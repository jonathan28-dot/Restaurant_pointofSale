<?php
require_once '../config/db.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $_SESSION['cart'] = [];
    echo json_encode([
        'success' => true, 
        'message' => 'Cart cleared successfully',
        'cart_count' => 0
    ]);
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>