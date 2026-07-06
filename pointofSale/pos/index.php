<?php
require_once '../config/db.php';
if(!isLoggedIn()) redirect('../login.php');

// Initialize cart session
if(!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Get categories
$categories = mysqli_query($conn, "SELECT c.*, COUNT(p.id) as product_count 
                                   FROM categories c 
                                   LEFT JOIN products p ON c.id = p.category_id 
                                   GROUP BY c.id");

// Get active discount
$discount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM discounts WHERE active=1 ORDER BY updated_at DESC LIMIT 1"));

// Calculate cart total
$total = 0;
$cart_items = [];
if(!empty($_SESSION['cart'])) {
    foreach($_SESSION['cart'] as $item) {
        $product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM products WHERE id={$item['id']}"));
        if($product) {
            $subtotal = $product['price'] * $item['quantity'];
            $total += $subtotal;
            $cart_items[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $item['quantity'],
                'subtotal' => $subtotal,
                'image' => $product['image'] ?? null
            ];
        }
    }
}

$discount_amount = 0;
$payable = $total;
if($discount && $total > 0) {
    $discount_amount = $discount['type'] == 'percentage' ? ($total * $discount['value'] / 100) : $discount['value'];
    $payable = $total - $discount_amount;
}

include '../includes/header.php';
?>

<style>
/* POS Styles - Restaurant Theme (keep existing styles) */
:root {
    --primary: #e67e22;
    --primary-dark: #d35400;
    --primary-light: #f39c12;
    --success: #27ae60;
    --danger: #e74c3c;
    --warning: #f1c40f;
    --dark: #2c3e50;
    --gray: #7f8c8d;
    --light: #fdf2e9;
    --border: #e8e8e8;
    --white: #ffffff;
}

.pos-main {
    min-height: calc(100vh - 72px);
    background: linear-gradient(135deg, #fdfbf7 0%, #f5f0e8 100%);
    padding: 22px;
    position: relative;
}

.pos-main::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: url('../uploads/menu/12.jpg');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    opacity: 2;
    pointer-events: none;
}

.pos-dashboard {
    max-width: 1600px;
    margin: 0 auto;
    display: flex;
    gap: 14px;
    position: relative;
    z-index: 1;
}

/* Products Area */
.products-area {
    flex: 1;
    background: rgba(255, 255, 255, 0.51);
    backdrop-filter: blur(0px);
    border-radius: 24px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
    overflow: hidden;
    border: 1px solid rgba(230, 126, 34, 0.2);
}

.area-header {
    padding: 13px 24px;
    background: linear-gradient(135deg, #e67d22b9 0%, #d35400 100%);
    color: white;
}

.area-header h2 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.search-row {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.search-field {
    flex: 2;
    position: relative;
}

.search-field i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #5d5a58;
}

.search-field input {
    width: 100%;
    padding: 12px 12px 12px 42px;
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 12px;
    font-size: 14px;
    background: rgba(255,255,255,0.2);
    color: white;
}

.filter-field select {
    width: 100%;
    padding: 12px;
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 12px;
    font-size: 14px;
    background: rgba(255,255,255,0.2);
    color: #544e4e;
    cursor: pointer;
}

/* Product Grid */
.products-grid-container {
    padding: 18px;
    max-height: calc(100vh - 220px);
    overflow-y: auto;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 15px;
}

.product-card {
    background: #ffffffec;
    border-radius: 16px;
    padding: 14px;
    cursor: pointer;
    text-align: center;
    border: 1px solid var(--border);
    transition: all 0.2s;
}

.product-card:hover {
    border-color: var(--primary);
    transform: translateY(-3px);
    box-shadow: 0 5px 20px rgba(230, 126, 34, 0.15);
}

.product-card:active {
    transform: scale(0.98);
}

.product-image {
    width: 120px;
    height: 105px;
    border-radius: 12px;
    object-fit: cover;
    margin: 0 auto 10px;
    background: #f8f9fa;
    border: 2px solid #f0f0f0;
    transition: all 0.2s;
}

.product-title {
    font-weight: 600;
    font-size: 15px;
    margin-bottom: 5px;
    color: var(--dark);
}

.product-category {
    font-size: 10px;
    color: var(--gray);
    margin-bottom: 8px;
    background: #f8f9fa;
    display: inline-block;
    padding: 2px 8px;
    border-radius: 20px;
}

.product-price {
    font-size: 16px;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 5px;
}

/* Cart Sidebar */
.cart-sidebar {
    width: 380px;
    background: #ffffffcc;
    border-radius: 24px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;
    position: sticky;
    top: 90px;
    height: calc(100vh - 120px);
    overflow: hidden;
    border: 1px solid rgba(230, 126, 34, 0.2);
}

.cart-header {
    padding: 20px;
    background: linear-gradient(135deg, #e67d22c3 0%, #d35400 100%);
    color: white;
}

.cart-header h3 {
    font-size: 18px;
    font-weight: 600;
    margin: 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.cart-header p {
    font-size: 12px;
    opacity: 0.9;
    margin-top: 8px;
}

.cart-close-icon {
    cursor: pointer;
    font-size: 18px;
    transition: all 0.2s;
    padding: 5px;
}

.cart-items-container {
    flex: 1;
    overflow-y: auto;
    padding: 16px;
}

.cart-item {
    display: flex;
    gap: 12px;
    background: var(--light);
    border-radius: 16px;
    padding: 12px;
    margin-bottom: 12px;
    border: 1px solid var(--border);
}

.cart-item-image {
    width: 60px;
    height: 60px;
    border-radius: 10px;
    object-fit: cover;
    background: #f8f9fa;
}

.cart-item-details {
    flex: 1;
}

.cart-item-name {
    font-weight: 600;
    font-size: 14px;
    color: var(--dark);
    margin-bottom: 4px;
}

.cart-item-price {
    font-size: 11px;
    color: var(--gray);
    margin-bottom: 8px;
}

.cart-item-controls {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.qty-control {
    display: flex;
    align-items: center;
    gap: 8px;
    background: white;
    padding: 4px 8px;
    border-radius: 30px;
    border: 1px solid var(--border);
}

.qty-btn {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    border: none;
    background: #f0f0f0;
    cursor: pointer;
    font-weight: bold;
    transition: all 0.1s;
}

.qty-btn:active {
    transform: scale(0.95);
}

.qty-input {
    width: 35px;
    text-align: center;
    border: none;
    background: transparent;
    font-size: 12px;
    font-weight: 600;
}

.item-total {
    font-weight: 600;
    color: var(--primary);
    font-size: 13px;
}

.remove-item {
    color: var(--danger);
    cursor: pointer;
    padding: 5px;
}

.cart-footer {
    padding: 20px;
    border-top: 1px solid var(--border);
    background: white;
}

.cart-summary {
    margin-bottom: 16px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 13px;
    color: var(--gray);
}

.total-row {
    font-size: 18px;
    font-weight: 700;
    color: var(--dark);
    padding-top: 10px;
    border-top: 2px solid var(--border);
    margin-top: 5px;
}

.discount-row {
    color: var(--success);
}

.cart-buttons {
    display: flex;
    gap: 10px;
}

.btn-checkout {
    flex: 2;
    padding: 12px;
    background: linear-gradient(135deg, #27ae60 0%, #219a52 100%);
    color: white;
    border: none;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-checkout:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
}

.btn-clear {
    flex: 1;
    padding: 12px;
    background: var(--gray);
    color: white;
    border: none;
    border-radius: 12px;
    cursor: pointer;
}

.empty-cart {
    text-align: center;
    padding: 50px 20px;
    color: var(--gray);
}

.empty-cart i {
    font-size: 48px;
    margin-bottom: 12px;
    opacity: 0.5;
}

/* Toast Notification */
.toast-notification {
    position: fixed;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    background: var(--dark);
    color: white;
    padding: 10px 20px;
    border-radius: 40px;
    display: flex;
    align-items: center;
    gap: 8px;
    z-index: 10000;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    animation: slideUp 0.2s ease-out;
    font-size: 13px;
    font-weight: 500;
}

.toast-notification.success {
    background: var(--success);
}

.toast-notification.error {
    background: var(--danger);
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateX(-50%) translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
    }
}

/* Loading Overlay */
.loading-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.7);
    backdrop-filter: blur(4px);
    z-index: 100001;
    justify-content: center;
    align-items: center;
    flex-direction: column;
}

.loading-spinner {
    width: 50px;
    height: 50px;
    border: 3px solid rgba(255,255,255,0.3);
    border-top: 3px solid var(--primary);
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
    margin-bottom: 15px;
}

.loading-text {
    color: white;
    font-size: 14px;
    font-weight: 500;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Floating Cart Button (Mobile) */
.floating-cart {
    position: fixed;
    bottom: 20px;
    right: 20px;
    width: 55px;
    height: 55px;
    background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
    border-radius: 50%;
    display: none;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 22px;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(230, 126, 34, 0.4);
    z-index: 100;
}

.floating-cart span {
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--danger);
    border-radius: 50%;
    width: 22px;
    height: 22px;
    font-size: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Checkout Modal - Fixed Amount Not Editable */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.6);
    backdrop-filter: blur(4px);
    z-index: 100000;
    justify-content: center;
    align-items: center;
}

.modal-container {
    background: white;
    width: 90%;
    max-width: 450px;
    border-radius: 24px;
    overflow: hidden;
    animation: modalFadeIn 0.2s ease-out;
}

@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.modal-header {
    padding: 20px;
    background: linear-gradient(135deg, #27ae60 0%, #219a52 100%);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h4 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
}

.modal-close {
    background: rgba(255,255,255,0.2);
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 18px;
    color: white;
}

.modal-body {
    padding: 20px;
    max-height: 60vh;
    overflow-y: auto;
}

.modal-footer {
    padding: 16px 20px;
    background: var(--light);
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    border-top: 1px solid var(--border);
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    font-size: 13px;
    color: var(--dark);
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 10px;
    font-size: 14px;
    background: var(--light);
}

.form-group input:focus {
    outline: none;
    border-color: var(--primary);
    background: white;
}

.form-group input[readonly] {
    background: #f0f0f0;
    cursor: not-allowed;
}

.summary-box {
    background: #ecfdf5;
    padding: 12px;
    border-radius: 12px;
    margin-bottom: 16px;
}

.summary-line {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 13px;
}

.summary-line.total {
    padding-top: 8px;
    border-top: 1px solid #a7f3d0;
    font-weight: bold;
    font-size: 16px;
}

/* Scrollbar */
.products-grid-container::-webkit-scrollbar,
.cart-items-container::-webkit-scrollbar {
    width: 4px;
}

.products-grid-container::-webkit-scrollbar-track,
.cart-items-container::-webkit-scrollbar-track {
    background: var(--border);
}

.products-grid-container::-webkit-scrollbar-thumb,
.cart-items-container::-webkit-scrollbar-thumb {
    background: var(--primary);
    border-radius: 4px;
}

/* Responsive */
@media (max-width: 900px) {
    .pos-dashboard {
        flex-direction: column;
    }
    
    .cart-sidebar {
        position: fixed;
        top: 70px;
        right: -100%;
        width: 100%;
        max-width: 380px;
        height: calc(100vh - 70px);
        z-index: 1000;
        border-radius: 0;
        transition: right 0.3s ease;
    }
    
    .cart-sidebar.open {
        right: 0;
    }
    
    .floating-cart {
        display: flex;
    }
}

@media (max-width: 600px) {
    .pos-main {
        padding: 16px;
    }
    
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 12px;
    }
    
    .search-row {
        flex-direction: column;
    }
}
</style>

<div class="pos-main">
    <div id="toastContainer"></div>
    
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-spinner"></div>
        <div class="loading-text" id="loadingText">Processing...</div>
    </div>

    <div class="floating-cart" id="floatingCart" onclick="toggleCart()">
        <i class="fas fa-shopping-cart"></i>
        <span id="floatingBadge"><?php echo count($_SESSION['cart']); ?></span>
    </div>

    <div class="pos-dashboard">
        <!-- Products Section -->
        <div class="products-area">
            <div class="area-header">
                <h2><i class="fas fa-utensils"></i> Our Menu</h2>
                <div class="search-row">
                    <div class="search-field">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search menu items..." onkeyup="searchProducts()">
                    </div>
                    <div class="filter-field">
                        <select id="categoryFilter" onchange="filterByCategory(this.value)">
                            <option value="">All Categories</option>
                            <?php 
                            mysqli_data_seek($categories, 0);
                            while($cat = mysqli_fetch_assoc($categories)): 
                            ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?> (<?php echo $cat['product_count']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="products-grid-container">
                <div class="products-grid" id="productList">
                    <?php
                    $products = mysqli_query($conn, "SELECT p.*, c.name as category_name 
                                                    FROM products p 
                                                    LEFT JOIN categories c ON p.category_id = c.id 
                                                    ORDER BY p.name ASC");
                    while($product = mysqli_fetch_assoc($products)):
                    ?>
                    <div class="product-card" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>', event)">
                        <?php if($product['image'] && file_exists("../uploads/menu/" . $product['image'])): ?>
                            <img src="../uploads/menu/<?php echo $product['image']; ?>" class="product-image" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div class="product-image" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa;">
                                <i class="fas fa-utensils" style="font-size: 40px; color: #ccc;"></i>
                            </div>
                        <?php endif; ?>
                        <div class="product-title"><?php echo htmlspecialchars($product['name']); ?></div>
                        <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                        <div class="product-price">KES <?php echo number_format($product['price'], 2); ?></div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        
        <!-- Cart Section -->
        <div class="cart-sidebar" id="cartSidebar">
            <div class="cart-header">
                <h3>
                    <span><i class="fas fa-shopping-cart"></i> Your Order</span>
                    <i class="fas fa-times cart-close-icon" onclick="toggleCart()"></i>
                </h3>
                <p id="cartCount"><?php echo count($_SESSION['cart']); ?> item(s)</p>
            </div>
            
            <div class="cart-items-container" id="cartItemsContainer">
                <?php if(empty($cart_items)): ?>
                    <div class="empty-cart">
                        <i class="fas fa-shopping-cart"></i>
                        <p>Your order is empty</p>
                        <small>Tap on menu items to add</small>
                    </div>
                <?php else: ?>
                    <?php foreach($cart_items as $item): ?>
                    <div class="cart-item" id="cart-item-<?php echo $item['id']; ?>">
                        <?php if($item['image'] && file_exists("../uploads/menu/" . $item['image'])): ?>
                            <img src="../uploads/menu/<?php echo $item['image']; ?>" class="cart-item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <?php else: ?>
                            <div class="cart-item-image" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa;">
                                <i class="fas fa-utensils" style="font-size: 24px; color: #ccc;"></i>
                            </div>
                        <?php endif; ?>
                        <div class="cart-item-details">
                            <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div class="cart-item-price">KES <?php echo number_format($item['price'], 2); ?> each</div>
                            <div class="cart-item-controls">
                                <div class="qty-control">
                                    <button class="qty-btn" onclick="updateCartQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] - 1; ?>, '<?php echo addslashes($item['name']); ?>')">-</button>
                                    <span class="qty-input"><?php echo $item['quantity']; ?></span>
                                    <button class="qty-btn" onclick="updateCartQuantity(<?php echo $item['id']; ?>, <?php echo $item['quantity'] + 1; ?>, '<?php echo addslashes($item['name']); ?>')">+</button>
                                </div>
                                <div class="item-total">KES <?php echo number_format($item['subtotal'], 2); ?></div>
                                <div class="remove-item" onclick="removeFromCart(<?php echo $item['id']; ?>, '<?php echo addslashes($item['name']); ?>')">
                                    <i class="fas fa-trash-alt"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="cart-footer">
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span id="subtotal">KES <?php echo number_format($total, 2); ?></span>
                    </div>
                    <?php if($discount && $total > 0): ?>
                    <div class="summary-row discount-row">
                        <span>Discount (<?php echo $discount['value']; ?>%):</span>
                        <span id="discountAmount">- KES <?php echo number_format($discount_amount, 2); ?></span>
                    </div>
                    <div class="summary-row total-row">
                        <span>Total Payable:</span>
                        <span id="totalPayable">KES <?php echo number_format($payable, 2); ?></span>
                    </div>
                    <?php else: ?>
                    <div class="summary-row total-row">
                        <span>Total:</span>
                        <span id="totalAmount">KES <?php echo number_format($total, 2); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if(!empty($cart_items)): ?>
                <div class="cart-buttons">
                    <button class="btn-checkout" onclick="openCheckoutModal()">
                        <i class="fas fa-credit-card"></i> Place Order
                    </button>
                    <button class="btn-clear" onclick="clearCart()">
                        <i class="fas fa-trash-alt"></i> Clear
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Checkout Modal - Amount NOT editable -->
<div id="checkoutModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <h4><i class="fas fa-check-circle"></i> Complete Order</h4>
            <button class="modal-close" onclick="closeCheckoutModal()">&times;</button>
        </div>
        <form id="checkoutForm" method="POST" action="checkout.php">
            <div class="modal-body">
                <div class="summary-box">
                    <div class="summary-line">
                        <span>Total Amount:</span>
                        <strong id="modalTotal">KES <?php echo number_format($total, 2); ?></strong>
                    </div>
                    <?php if($discount && $total > 0): ?>
                    <div class="summary-line" style="color: #27ae60;">
                        <span>Discount (<?php echo $discount['value']; ?>%):</span>
                        <strong id="modalDiscount">- KES <?php echo number_format($discount_amount, 2); ?></strong>
                    </div>
                    <div class="summary-line total">
                        <span>Payable Amount:</span>
                        <strong id="modalPayable" style="font-size: 18px;">KES <?php echo number_format($payable, 2); ?></strong>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-credit-card"></i> Payment Method</label>
                    <select name="payment_method" id="paymentMethod" required>
                        <option value="cash">💵 Cash</option>
                        <option value="mpesa">📱 M-Pesa</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-money-bill"></i> Amount Paid</label>
                    <input type="number" name="paid" id="amountPaid" required step="0.01" 
                           value="<?php echo $payable > 0 ? $payable : $total; ?>" readonly
                           style="background: #f0f0f0; cursor: not-allowed;">
                    <small class="text-muted">Amount is fixed to payable amount</small>
                </div>
                
                <?php if($discount): ?>
                    <input type="hidden" name="discount" value="<?php echo $discount_amount; ?>">
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-clear" onclick="closeCheckoutModal()">Cancel</button>
                <button type="submit" class="btn-checkout" id="submitCheckout">Confirm Order</button>
            </div>
        </form>
    </div>
</div>

<script>
// Show toast notification (faster)
function showToast(message, type = 'success', duration = 2000) {
    const toastContainer = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast-notification ${type}`;
    
    let icon = type === 'success' ? '✓' : '⚠️';
    toast.innerHTML = `${icon} ${message}`;
    toastContainer.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 200);
    }, duration);
}

// Show/hide loading (faster)
function showLoading(message = 'Processing...') {
    document.getElementById('loadingText').textContent = message;
    document.getElementById('loadingOverlay').style.display = 'flex';
}

function hideLoading() {
    document.getElementById('loadingOverlay').style.display = 'none';
}

// Add to cart (optimized - no page reload)
function addToCart(productId, productName, event) {
    if(event) event.stopPropagation();
    
    showLoading('Adding...');
    
    fetch('add-to-cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'product_id=' + productId
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if(data.success) {
            showToast(`${productName} added!`, 'success', 1200);
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.message || 'Error', 'error', 2000);
        }
    })
    .catch(() => {
        hideLoading();
        showToast('Connection error', 'error', 2000);
    });
}

// Update cart quantity (optimized)
function updateCart(itemId, quantity, productName) {
    if(quantity < 1) {
        removeFromCart(itemId, productName);
        return;
    }
    
    showLoading('Updating...');
    
    fetch('update-cart.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `item_id=${itemId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if(data.success) {
            showToast(`${productName} x${quantity}`, 'success', 1000);
            setTimeout(() => location.reload(), 600);
        } else {
            showToast(data.message || 'Error', 'error', 2000);
        }
    });
}

function updateCartQuantity(itemId, quantity, productName) {
    updateCart(itemId, quantity, productName);
}

// Remove from cart
function removeFromCart(itemId, productName) {
    if(confirm(`Remove ${productName}?`)) {
        showLoading('Removing...');
        
        fetch('remove-from-cart.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'item_id=' + itemId
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if(data.success) {
                showToast(`${productName} removed`, 'info', 1000);
                setTimeout(() => location.reload(), 600);
            }
        });
    }
}

// Clear cart
function clearCart() {
    if(confirm('Clear entire order?')) {
        showLoading('Clearing...');
        
        fetch('clear-cart.php', {method: 'POST'})
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if(data.success) {
                showToast('Order cleared', 'info', 1000);
                setTimeout(() => location.reload(), 600);
            }
        });
    }
}

// Open checkout modal
function openCheckoutModal() {
    document.getElementById('checkoutModal').style.display = 'flex';
    document.body.classList.add('modal-open');
}

function closeCheckoutModal() {
    document.getElementById('checkoutModal').style.display = 'none';
    document.body.classList.remove('modal-open');
}

// Form submission
document.getElementById('checkoutForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    closeCheckoutModal();
    showLoading('Processing order...');
    setTimeout(() => this.submit(), 500);
});

function toggleCart() {
    document.getElementById('cartSidebar').classList.toggle('open');
}

// Search and filter with debounce
let searchTimeout;
function searchProducts() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        let search = document.getElementById('searchInput').value;
        let category = document.getElementById('categoryFilter').value;
        let url = 'search-products.php?search=' + encodeURIComponent(search);
        if(category) url += '&category_id=' + category;
        
        fetch(url).then(response => response.text()).then(data => {
            document.getElementById('productList').innerHTML = data;
        });
    }, 200);
}

function filterByCategory(categoryId) {
    let search = document.getElementById('searchInput').value;
    let url = 'search-products.php?search=' + encodeURIComponent(search);
    if(categoryId) url += '&category_id=' + categoryId;
    
    fetch(url).then(response => response.text()).then(data => {
        document.getElementById('productList').innerHTML = data;
    });
}

// Close modal on outside click
window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) closeCheckoutModal();
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') closeCheckoutModal();
});
</script>

<?php include '../includes/footer.php'; ?>