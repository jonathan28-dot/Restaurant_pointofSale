<?php
require_once '../config/db.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_id = (int)$_POST['item_id'];
    
    if(!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty']);
        exit();
    }
    
    $found = false;
    foreach($_SESSION['cart'] as $key => $item) {
        if($item['id'] == $item_id) {
            unset($_SESSION['cart'][$key]);
            $_SESSION['cart'] = array_values($_SESSION['cart']);
            $found = true;
            break;
        }
    }
    
    if($found) {
        echo json_encode([
            'success' => true, 
            'message' => 'Item removed from cart',
            'cart_count' => count($_SESSION['cart'])
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Item not found in cart']);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>