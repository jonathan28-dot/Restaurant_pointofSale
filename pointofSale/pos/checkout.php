<?php
require_once '../config/db.php';
// Remove session_start() - it's already started in db.php
// session_start(); ← DELETE THIS LINE

if($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_SESSION['cart'])) {
    $user_id = $_SESSION['user_id'];
    $paid = (float)$_POST['paid'];
    $discount = (float)($_POST['discount'] ?? 0);
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    
    // Optional M-Pesa fields
    $mpesa_number = isset($_POST['mpesa_number']) ? mysqli_real_escape_string($conn, $_POST['mpesa_number']) : null;
    $mpesa_code = isset($_POST['mpesa_code']) ? mysqli_real_escape_string($conn, $_POST['mpesa_code']) : null;
    
    // Calculate totals
    $total = 0;
    $items = [];
    foreach($_SESSION['cart'] as $cart_item) {
        $product_query = mysqli_query($conn, "SELECT * FROM products WHERE id={$cart_item['id']}");
        $product = mysqli_fetch_assoc($product_query);
        if($product) {
            $subtotal = $product['price'] * $cart_item['quantity'];
            $total += $subtotal;
            $items[] = ['product' => $product, 'quantity' => $cart_item['quantity']];
        }
    }
    
    $payable = $total - $discount;
    $balance = $paid - $payable;
    
    if($balance < 0) {
        $_SESSION['error'] = 'Insufficient payment amount!';
        header("Location: index.php");
        exit();
    }
    
    // Generate invoice number
    $invoice_no = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
    
    // Insert sale
    $query = "INSERT INTO sales (user_id, invoice_no, total, discount, payable, paid, balance, payment_method) 
              VALUES ($user_id, '$invoice_no', $total, $discount, $payable, $paid, $balance, '$payment_method')";
    
    if(mysqli_query($conn, $query)) {
        $sale_id = mysqli_insert_id($conn);
        
        // Insert sale items and update stock
        foreach($items as $item) {
            $product = $item['product'];
            $quantity = $item['quantity'];
            
            mysqli_query($conn, "INSERT INTO sale_items (sale_id, product_id, quantity, price) 
                                VALUES ($sale_id, {$product['id']}, $quantity, {$product['price']})");
            mysqli_query($conn, "UPDATE products SET stock = stock - $quantity WHERE id = {$product['id']}");
        }
        
        // Clear cart
        $_SESSION['cart'] = [];
        
        // Redirect to receipt
        header("Location: receipt.php?sale_id=$sale_id");
        exit();
    } else {
        $_SESSION['error'] = 'Error processing sale: ' . mysqli_error($conn);
        header("Location: index.php");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>