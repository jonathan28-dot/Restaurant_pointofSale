<?php
require_once '../config/db.php';

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

// Build query
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";

if($search != '') {
    $query .= " AND (p.name LIKE '%$search%' OR p.barcode LIKE '%$search%')";
}

if($category_id > 0) {
    $query .= " AND p.category_id = $category_id";
}

$query .= " ORDER BY p.name ASC LIMIT 50";

$products = mysqli_query($conn, $query);

if($products && mysqli_num_rows($products) > 0):
    while($product = mysqli_fetch_assoc($products)):
?>
<div class="col-md-4 col-lg-3">
    <div class="product-card card" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>', event)">
        <?php if($product['image'] && file_exists("../uploads/menu/" . $product['image'])): ?>
            <img src="../uploads/menu/<?php echo $product['image']; ?>" class="product-image" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100px; height: 100px; object-fit: cover; border-radius: 12px; margin-bottom: 10px;">
        <?php else: ?>
            <div class="product-image" style="width: 100px; height: 100px; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; background: #f8f9fa; border-radius: 12px;">
                <i class="fas fa-utensils" style="font-size: 40px; color: #ccc;"></i>
            </div>
        <?php endif; ?>
        <div class="product-title"><?php echo htmlspecialchars($product['name']); ?></div>
        <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
        <div class="product-price">KES <?php echo number_format($product['price'], 2); ?></div>
    </div>
</div>
<?php 
    endwhile;
else:
?>
<div class="col-12">
    <div class="alert alert-info text-center">
        <i class="fas fa-info-circle"></i> No products found
    </div>
</div>
<?php endif; ?>