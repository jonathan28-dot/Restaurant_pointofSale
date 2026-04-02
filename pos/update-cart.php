<?php
require_once '../config/db.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity'];
    
    // Validate quantity
    if($quantity < 1) {
        echo json_encode(['success' => false, 'message' => 'Quantity must be at least 1']);
        exit();
    }
    
    // Check if cart exists and item is in cart
    if(!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty']);
        exit();
    }
    
    $found = false;
    foreach($_SESSION['cart'] as $key => &$item) {
        if($item['id'] == $item_id) {
            $found = true;
            
            // Get product details (for restaurant, no stock check needed)
            $product_query = mysqli_query($conn, "SELECT * FROM products WHERE id = $item_id");
            
            if($product_query && mysqli_num_rows($product_query) > 0) {
                $product = mysqli_fetch_assoc($product_query);
                
                // Update quantity
                $item['quantity'] = $quantity;
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Cart updated successfully',
                    'quantity' => $quantity,
                    'item_total' => $product['price'] * $quantity
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Product not found']);
            }
            break;
        }
    }
    
    if(!$found) {
        echo json_encode(['success' => false, 'message' => 'Item not found in cart']);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>