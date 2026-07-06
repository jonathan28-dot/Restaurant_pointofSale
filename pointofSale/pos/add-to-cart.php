<?php
require_once '../config/db.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    // Check if product exists
    $product_query = mysqli_query($conn, "SELECT * FROM products WHERE id = $product_id");
    
    if(!$product_query || mysqli_num_rows($product_query) == 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit();
    }
    
    $product = mysqli_fetch_assoc($product_query);
    
    // Initialize cart if not exists
    if(!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    $found = false;
    foreach($_SESSION['cart'] as &$item) {
        if($item['id'] == $product_id) {
            $item['quantity'] += $quantity;
            $found = true;
            break;
        }
    }
    
    if(!$found) {
        $_SESSION['cart'][] = [
            'id' => $product_id, 
            'quantity' => $quantity,
            'name' => $product['name'],
            'price' => $product['price']
        ];
    }
    
    echo json_encode([
        'success' => true, 
        'message' => $product['name'] . ' added to cart',
        'cart_count' => count($_SESSION['cart'])
    ]);
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>