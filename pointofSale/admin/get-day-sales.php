<?php
error_reporting(E_ALL);
ini_set('display_errors', 0); // Set to 0 for production
header('Content-Type: application/json');

require_once dirname(__DIR__) . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please login.']);
    exit();
}

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format. Use YYYY-MM-DD']);
    exit();
}

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Get sales for the date
$query = "SELECT 
    s.id,
    s.invoice_no,
    s.total,
    s.discount,
    s.payable,
    s.paid,
    s.payment_method,
    DATE_FORMAT(s.created_at, '%H:%i:%s') as time,
    u.name as cashier
FROM sales s
LEFT JOIN users u ON s.user_id = u.id
WHERE DATE(s.created_at) = '$date'
ORDER BY s.created_at DESC";

$result = mysqli_query($conn, $query);

if(!$result) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    exit();
}

$sales = [];
$daily_total = 0;
$daily_discount = 0;
$daily_net = 0;

while($row = mysqli_fetch_assoc($result)) {
    $sale_id = $row['id'];
    $daily_total += floatval($row['total']);
    $daily_discount += floatval($row['discount']);
    $daily_net += floatval($row['payable']);
    
    // Fetch items for this sale
    $items_query = "SELECT 
        si.id,
        si.quantity,
        si.price,
        p.name as product_name
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = $sale_id";
    
    $items_result = mysqli_query($conn, $items_query);
    $items = array();
    
    if($items_result) {
        while($item = mysqli_fetch_assoc($items_result)) {
            $items[] = array(
                'name' => $item['product_name'],
                'quantity' => intval($item['quantity']),
                'price' => floatval($item['price']),
                'subtotal' => floatval($item['quantity'] * $item['price'])
            );
        }
    }
    
    $sales[] = array(
        'id' => $row['id'],
        'invoice_no' => $row['invoice_no'],
        'total' => floatval($row['total']),
        'discount' => floatval($row['discount']),
        'payable' => floatval($row['payable']),
        'paid' => floatval($row['paid']),
        'payment_method' => $row['payment_method'],
        'time' => $row['time'],
        'cashier' => $row['cashier'] ?: 'System',
        'items' => $items,
        'items_count' => count($items)
    );
}

echo json_encode(array(
    'success' => true,
    'sales' => $sales,
    'daily_total' => $daily_total,
    'daily_discount' => $daily_discount,
    'daily_net' => $daily_net,
    'date' => $date,
    'count' => count($sales)
));
?>