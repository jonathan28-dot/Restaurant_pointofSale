<?php
require_once 'config/db.php';
if(!isLoggedIn()) exit();

if(isset($_GET['sale_id'])) {
    $sale_id = (int)$_GET['sale_id'];
    $user_id = $_SESSION['user_id'];
    
    // Get sale details
    $sale_query = mysqli_query($conn, "SELECT s.*, u.name as cashier 
                                       FROM sales s 
                                       JOIN users u ON s.user_id = u.id 
                                       WHERE s.id = $sale_id AND s.user_id = $user_id");
    
    if(mysqli_num_rows($sale_query) > 0) {
        $sale = mysqli_fetch_assoc($sale_query);
        
        // Get sale items
        $items_query = mysqli_query($conn, "SELECT si.*, p.name 
                                           FROM sale_items si 
                                           JOIN products p ON si.product_id = p.id 
                                           WHERE si.sale_id = $sale_id");
        
        $items = [];
        while($item = mysqli_fetch_assoc($items_query)) {
            $items[] = $item;
        }
        
        echo json_encode([
            'success' => true,
            'sale' => $sale,
            'items' => $items
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Sale not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No sale ID provided']);
}
?>