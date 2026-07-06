<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Set default timezone
date_default_timezone_set('Africa/Nairobi');

// Get active discount for timer - SIMPLIFIED WORKING QUERY
$active_query = mysqli_query($conn, "SELECT * FROM discounts WHERE active = 1 ORDER BY id DESC LIMIT 1");
$active_discount = mysqli_fetch_assoc($active_query);

// Check if discount has expiry
$discount_expiry = false;
$discount_end_time = null;
if($active_discount && !empty($active_discount['end_date']) && $active_discount['end_date'] != '0000-00-00 00:00:00') {
    $discount_expiry = true;
    $discount_end_time = strtotime($active_discount['end_date']);
}

// Get statistics for restaurant
$total_menu_items = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM products"))['count'];
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users"))['count'];
$total_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total) as total FROM sales"))['total'];
$today_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total) as total FROM sales WHERE DATE(created_at) = CURDATE()"))['total'];

// Get total categories
$total_categories = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM categories"))['count'];

// Get today's transactions count
$today_transactions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM sales WHERE DATE(created_at) = CURDATE()"))['count'];

// Get average order value
$avg_order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(total) as avg FROM sales"))['avg'];

// Get total discount given
$total_discount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(discount) as total FROM sales"))['total'];

// Get monthly sales for chart
$monthly_sales = mysqli_query($conn, "SELECT 
    DATE_FORMAT(created_at, '%M') as month,
    SUM(total) as total,
    COUNT(*) as count
FROM sales 
WHERE YEAR(created_at) = YEAR(CURDATE())
GROUP BY MONTH(created_at)
ORDER BY MONTH(created_at) DESC
LIMIT 6");

// Get top selling menu items
$top_items = mysqli_query($conn, "SELECT 
    p.name,
    SUM(si.quantity) as total_sold,
    SUM(si.quantity * si.price) as revenue
FROM sale_items si
JOIN products p ON si.product_id = p.id
GROUP BY si.product_id
ORDER BY total_sold DESC
LIMIT 5");

// Get popular categories
$popular_categories = mysqli_query($conn, "SELECT 
    c.name,
    COUNT(si.id) as times_ordered,
    SUM(si.quantity) as total_items_sold
FROM categories c
JOIN products p ON c.id = p.category_id
JOIN sale_items si ON p.id = si.product_id
JOIN sales s ON si.sale_id = s.id
GROUP BY c.id
ORDER BY total_items_sold DESC
LIMIT 4");

include '../includes/header.php';
include '../admin/sidebar.php';
?>

<style>
/* Dashboard Styles */
.dashboard-stats {
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.stat-icon {
    position: absolute;
    right: 20px;
    top: 20px;
    font-size: 20px;
    opacity: 0.15;
}

.stat-card h3 {
    font-size: 28px;
    font-weight: 700;
    margin: 10px 0 5px;
    color: #333;
}

.stat-card p {
    color: #666;
    margin: 0;
    font-size: 13px;
    font-weight: 500;
}

.stat-card .stat-change {
    font-size: 12px;
    margin-top: 10px;
}

.stat-change.positive {
    color: #28a745;
}

.stat-change.negative {
    color: #dc3545;
}

/* Discount Timer Bar - Simple, no color changes */
.discount-bar {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 12px 20px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    border-left: 4px solid #e67e22;
}

.discount-info {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.discount-badge {
    background: #e67e22;
    color: white;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.discount-text {
    font-size: 14px;
    color: #333;
}

.discount-text strong {
    color: #e67e22;
    font-size: 16px;
}

.timer-display {
    display: flex;
    align-items: center;
    gap: 10px;
    font-family: monospace;
    font-size: 16px;
    font-weight: 600;
    color: #e67e22;
}

.timer-display i {
    color: #999;
    font-size: 14px;
}

/* Chart Container */
.chart-container {
    background: white;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.chart-title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
    color: #333;
}

.chart-bar {
    margin-top: 20px;
}

.bar-item {
    margin-bottom: 15px;
}

.bar-label {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
    font-size: 13px;
    color: #666;
}

.bar-progress {
    height: 20px;
    background: #e9ecef;
    border-radius: 10px;
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #d35400, #764ba2);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding-right: 10px;
    color: white;
    font-size: 12px;
    font-weight: bold;
}

/* Category Card */
.category-card {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 15px;
    text-align: center;
    transition: all 0.3s;
    border: 1px solid #e9ecef;
}

.category-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

.category-card i {
    font-size: 28px;
    margin-bottom: 10px;
    color: #d35400;
}

.category-card h4 {
    font-size: 20px;
    font-weight: 700;
    margin: 5px 0;
    color: #333;
}

.category-card p {
    font-size: 11px;
    color: #666;
    margin: 0;
}

/* Activity Timeline */
.activity-timeline {
    max-height: 400px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
}

.activity-icon.sale {
    background: #d4edda;
    color: #28a745;
}

.activity-icon.user {
    background: #cfe2ff;
    color: #0d6efd;
}

.activity-details {
    flex: 1;
}

.activity-title {
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 3px;
    color: #333;
}

.activity-time {
    font-size: 11px;
    color: #999;
}

/* Responsive */
@media (max-width: 768px) {
    .stat-card h3 {
        font-size: 20px;
    }
    
    .stat-icon {
        font-size: 24px;
        top: 15px;
        right: 15px;
    }
    
    .category-card {
        margin-bottom: 15px;
    }
    
    .discount-bar {
        flex-direction: column;
        text-align: center;
    }
    
    .discount-info {
        justify-content: center;
    }
}
</style>

<div class="with-sidebar">
    <div class="container-fluid">
        <!-- Welcome Section -->
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="fas fa-tachometer-alt"></i> Restaurant Dashboard</h2>
                <p class="text-muted">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! Here's your restaurant performance overview.</p>
            </div>
        </div>
        
        <!-- Discount Timer Bar - Shows only if discount exists -->
        <?php if($active_discount): ?>
        <div class="discount-bar">
            <div class="discount-info">
                <span class="discount-badge">
                    <i class="fas fa-percent"></i> ACTIVE
                </span>
                <span class="discount-text">
                    <?php if($active_discount['type'] == 'percentage'): ?>
                        <strong><?php echo $active_discount['value']; ?>% OFF</strong> on all menu items
                    <?php else: ?>
                        <strong>KES <?php echo number_format($active_discount['value'], 2); ?> OFF</strong> on total bill
                    <?php endif; ?>
                </span>
            </div>
            <?php if($discount_expiry): ?>
            <div class="timer-display">
                <i class="fas fa-hourglass-half"></i>
                <span>Ends in:</span>
                <span id="discountCountdown">--:--:--:--</span>
            </div>
            <?php else: ?>
            <div class="timer-display">
                <i class="fas fa-infinity"></i>
                <span>Permanent discount - No expiry</span>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Stats Cards -->
        <div class="row dashboard-stats">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-utensils"></i>
                    </div>
                    <p>Menu Items</p>
                    <h5><?php echo number_format($total_menu_items); ?></h5>
                    <div class="stat-change positive">
                        <i class="fas fa-plus-circle"></i> Available items
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <p>Staff Users</p>
                    <h5><?php echo number_format($total_users); ?></h5>
                    <div class="stat-change positive">
                        <i class="fas fa-user-check"></i> Active staff
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <p>Total Revenue</p>
                    <h5>KES <?php echo number_format($total_sales ?? 0, 2); ?></h5>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> Lifetime sales
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <p>Today's Sales</p>
                    <h5>KES <?php echo number_format($today_sales ?? 0, 2); ?></h5>
                    <div class="stat-change">
                        <i class="fas fa-receipt"></i> <?php echo $today_transactions; ?> orders
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <p>Categories</p>
                    <h5><?php echo number_format($total_categories); ?></h5>
                    <div class="stat-change positive">
                        <i class="fas fa-folder"></i> Food categories
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-percent"></i>
                    </div>
                    <p>Total Discount</p>
                    <h5>KES <?php echo number_format($total_discount ?? 0, 2); ?></h5>
                    <div class="stat-change negative">
                        <i class="fas fa-gift"></i> Given to customers
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-simple"></i>
                    </div>
                    <p>Avg Order Value</p>
                    <h5>KES <?php echo number_format($avg_order ?? 0, 2); ?></h5>
                    <div class="stat-change positive">
                        <i class="fas fa-shopping-cart"></i> Per transaction
                    </div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <p>Today's Orders</p>
                    <h5><?php echo number_format($today_transactions); ?></h5>
                    <div class="stat-change positive">
                        <i class="fas fa-clock"></i> Served today
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Charts and Top Items Row -->
        <div class="row">
            <div class="col-md-7">
                <div class="chart-container">
                    <div class="chart-title">
                        <i class="fas fa-chart-bar"></i> Monthly Sales Trend
                    </div>
                    <div class="chart-bar">
                        <?php 
                        $max_sale = 0;
                        $monthly_data = [];
                        while($row = mysqli_fetch_assoc($monthly_sales)) {
                            $monthly_data[] = $row;
                            if($row['total'] > $max_sale) $max_sale = $row['total'];
                        }
                        $max_sale = $max_sale > 0 ? $max_sale : 1;
                        
                        if(count($monthly_data) > 0):
                            foreach(array_reverse($monthly_data) as $month):
                                $percentage = ($month['total'] / $max_sale) * 100;
                        ?>
                        <div class="bar-item">
                            <div class="bar-label">
                                <span><?php echo $month['month']; ?></span>
                                <span>KES <?php echo number_format($month['total'], 2); ?> (<?php echo $month['count']; ?> orders)</span>
                            </div>
                            <div class="bar-progress">
                                <div class="bar-fill" style="width: <?php echo $percentage; ?>%">
                                    <?php if($percentage > 15): ?>
                                        <?php echo round($percentage); ?>%
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endforeach;
                        else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-chart-line fa-2x mb-2"></i>
                            <p>No sales data available for this year</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-5">
                <div class="chart-container">
                    <div class="chart-title">
                        <i class="fas fa-trophy"></i> Top Selling Menu Items
                    </div>
                    <?php if(mysqli_num_rows($top_items) > 0): ?>
                        <div class="top-products-list">
                            <?php while($item = mysqli_fetch_assoc($top_items)): ?>
                            <div class="bar-item">
                                <div class="bar-label">
                                    <span><?php echo htmlspecialchars($item['name']); ?></span>
                                    <span><?php echo $item['total_sold']; ?> sold</span>
                                </div>
                                <div class="bar-progress">
                                    <?php 
                                    $first_item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(total_sold) as max FROM (SELECT SUM(quantity) as total_sold FROM sale_items GROUP BY product_id) as t"));
                                    $max_sold = $first_item['max'] ?? 1;
                                    $item_percentage = ($item['total_sold'] / $max_sold) * 100;
                                    ?>
                                    <div class="bar-fill" style="width: <?php echo $item_percentage; ?>%; background: linear-gradient(90deg, #28a745, #20c997);">
                                        <?php if($item_percentage > 15): ?>
                                            <?php echo round($item_percentage); ?>%
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-utensils fa-2x mb-2"></i>
                            <p>No sales data available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Popular Categories and Recent Activity Row -->
        <div class="row">
            <div class="col-md-6">
                <div class="chart-container">
                    <div class="chart-title">
                        <i class="fas fa-chart-pie"></i> Popular Categories
                    </div>
                    <div class="row">
                        <?php if(mysqli_num_rows($popular_categories) > 0): ?>
                            <?php while($category = mysqli_fetch_assoc($popular_categories)): ?>
                            <div class="col-6 mb-3">
                                <div class="category-card">
                                    <i class="fas fa-tag"></i>
                                    <h4><?php echo htmlspecialchars($category['name']); ?></h4>
                                    <p><?php echo number_format($category['total_items_sold']); ?> items sold</p>
                                    <small><?php echo number_format($category['times_ordered']); ?> orders</small>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="text-center py-4 text-muted">
                                    <i class="fas fa-chart-pie fa-2x mb-2"></i>
                                    <p>No category data available</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="chart-container">
                    <div class="chart-title">
                        <i class="fas fa-clock"></i> Recent Activity
                    </div>
                    <div class="activity-timeline">
                        <?php 
                        $activities = mysqli_query($conn, "(SELECT 'sale' as type, invoice_no as reference, total as amount, created_at FROM sales ORDER BY created_at DESC LIMIT 8)
                                                            UNION ALL
                                                            (SELECT 'user' as type, username as reference, NULL as amount, created_at FROM users ORDER BY created_at DESC LIMIT 2)
                                                            ORDER BY created_at DESC LIMIT 10");
                        
                        if(mysqli_num_rows($activities) > 0):
                            while($activity = mysqli_fetch_assoc($activities)):
                        ?>
                        <div class="activity-item">
                            <div class="activity-icon <?php echo $activity['type']; ?>">
                                <i class="fas <?php echo $activity['type'] == 'sale' ? 'fa-receipt' : 'fa-user-plus'; ?>"></i>
                            </div>
                            <div class="activity-details">
                                <div class="activity-title">
                                    <?php if($activity['type'] == 'sale'): ?>
                                        New order - Invoice #<?php echo $activity['reference']; ?>
                                        <span class="float-end text-success">KES <?php echo number_format($activity['amount'], 2); ?></span>
                                    <?php else: ?>
                                        New staff registered - <?php echo $activity['reference']; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-time">
                                    <i class="far fa-clock"></i> <?php echo date('F j, Y g:i A', strtotime($activity['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endwhile;
                        else:
                        ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-history fa-2x mb-2"></i>
                            <p>No recent activity found</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="row">
            <div class="col-md-12">
                <div class="chart-container">
                    <div class="chart-title">
                        <i class="fas fa-bolt"></i> Quick Actions
                    </div>
                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-2">
                            <a href="users.php" class="btn btn-outline-primary w-100 py-3">
                                <i class="fas fa-user-plus fa-2x d-block mb-2"></i>
                                Manage Staff
                            </a>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <a href="products.php" class="btn btn-outline-success w-100 py-3">
                                <i class="fas fa-utensils fa-2x d-block mb-2"></i>
                                Menu Items
                            </a>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <a href="categories.php" class="btn btn-outline-info w-100 py-3">
                                <i class="fas fa-tags fa-2x d-block mb-2"></i>
                                Categories
                            </a>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <a href="../pos/index.php" class="btn btn-outline-warning w-100 py-3">
                                <i class="fas fa-shopping-cart fa-2x d-block mb-2"></i>
                                Take Order
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Stats Footer -->
        <div class="row">
            <div class="col-md-3 col-sm-6">
                <div class="chart-container text-center">
                    <i class="fas fa-money-bill-wave fa-2x text-success mb-2"></i>
                    <h6>Cash Sales</h6>
                    <?php 
                    $cash_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total) as total FROM sales WHERE payment_method = 'cash'"))['total'];
                    ?>
                    <h5>KES <?php echo number_format($cash_total ?? 0, 2); ?></h5>
                    <small>Total cash payments</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="chart-container text-center">
                    <i class="fas fa-mobile-alt fa-2x text-info mb-2"></i>
                    <h6>M-Pesa Sales</h6>
                    <?php 
                    $mpesa_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total) as total FROM sales WHERE payment_method = 'mpesa'"))['total'];
                    ?>
                    <h5>KES <?php echo number_format($mpesa_total ?? 0, 2); ?></h5>
                    <small>Total mobile payments</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="chart-container text-center">
                    <i class="fas fa-chart-line fa-2x text-primary mb-2"></i>
                    <h6>Best Day</h6>
                    <?php 
                    $best_day = mysqli_fetch_assoc(mysqli_query($conn, "SELECT DATE_FORMAT(created_at, '%W') as day, SUM(total) as total FROM sales GROUP BY DAYOFWEEK(created_at) ORDER BY total DESC LIMIT 1"))['day'] ?? 'N/A';
                    ?>
                    <h5><?php echo $best_day; ?></h5>
                    <small>Highest sales day</small>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="chart-container text-center">
                    <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                    <h6>Peak Hour</h6>
                    <?php 
                    $peak_hour = mysqli_fetch_assoc(mysqli_query($conn, "SELECT HOUR(created_at) as hour, COUNT(*) as count FROM sales GROUP BY HOUR(created_at) ORDER BY count DESC LIMIT 1"))['hour'] ?? 'N/A';
                    ?>
                    <h5><?php echo $peak_hour != 'N/A' ? date('g:i A', strtotime("$peak_hour:00")) : 'N/A'; ?></h5>
                    <small>Busiest hour</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Discount countdown timer
<?php if($discount_expiry && $active_discount): ?>
const discountEndTime = new Date("<?php echo date('Y-m-d H:i:s', $discount_end_time); ?>").getTime();

function updateDiscountTimer() {
    const now = new Date().getTime();
    const distance = discountEndTime - now;
    
    if(distance < 0) {
        document.getElementById('discountCountdown').innerHTML = "EXPIRED";
        setTimeout(() => location.reload(), 3000);
        return;
    }
    
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
    let timerText = '';
    if(days > 0) {
        timerText = `${days}d ${hours}h ${minutes}m`;
    } else if(hours > 0) {
        timerText = `${hours}h ${minutes}m ${seconds}s`;
    } else {
        timerText = `${minutes}m ${seconds}s`;
    }
    
    document.getElementById('discountCountdown').innerHTML = timerText;
}

setInterval(updateDiscountTimer, 1000);
updateDiscountTimer();
<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>