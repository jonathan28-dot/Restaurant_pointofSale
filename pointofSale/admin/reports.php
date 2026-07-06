<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Get report type and period
$report_type = $_GET['report_type'] ?? 'daily';
$period = $_GET['period'] ?? date('Y-m-d');
$download = isset($_GET['download']);

// Set date ranges based on report type
$start_date = '';
$end_date = '';

switch($report_type) {
    case 'daily':
        $start_date = $period;
        $end_date = $period;
        $title = "Daily Sales Report - " . date('F j, Y', strtotime($period));
        break;
    case 'weekly':
        $week_start = date('Y-m-d', strtotime('monday this week', strtotime($period)));
        $week_end = date('Y-m-d', strtotime('sunday this week', strtotime($period)));
        $start_date = $week_start;
        $end_date = $week_end;
        $title = "Weekly Sales Report - " . date('M j', strtotime($week_start)) . " - " . date('M j, Y', strtotime($week_end));
        break;
    case 'monthly':
        $start_date = date('Y-m-01', strtotime($period));
        $end_date = date('Y-m-t', strtotime($period));
        $title = "Monthly Sales Report - " . date('F Y', strtotime($period));
        break;
    case 'yearly':
        $start_date = date('Y-01-01', strtotime($period));
        $end_date = date('Y-12-31', strtotime($period));
        $title = "Yearly Sales Report - " . date('Y', strtotime($period));
        break;
    case 'all':
        $start_date = '2020-01-01';
        $end_date = date('Y-m-d');
        $title = "All Time Sales Report";
        break;
    default:
        $start_date = $period;
        $end_date = $period;
}

// Get previous period data for comparison
$prev_start = '';
$prev_end = '';

if($report_type != 'all') {
    switch($report_type) {
        case 'daily':
            $prev_start = date('Y-m-d', strtotime('-1 day', strtotime($start_date)));
            $prev_end = $prev_start;
            break;
        case 'weekly':
            $prev_start = date('Y-m-d', strtotime('-7 days', strtotime($start_date)));
            $prev_end = date('Y-m-d', strtotime('-7 days', strtotime($end_date)));
            break;
        case 'monthly':
            $prev_start = date('Y-m-01', strtotime('-1 month', strtotime($start_date)));
            $prev_end = date('Y-m-t', strtotime('-1 month', strtotime($end_date)));
            break;
        case 'yearly':
            $prev_start = date('Y-01-01', strtotime('-1 year', strtotime($start_date)));
            $prev_end = date('Y-12-31', strtotime('-1 year', strtotime($end_date)));
            break;
    }
}

// Current period summary
$current_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    COUNT(*) as total_transactions,
    SUM(total) as total_revenue,
    SUM(discount) as total_discount,
    SUM(payable) as net_revenue,
    AVG(payable) as avg_transaction,
    SUM(CASE WHEN payment_method = 'cash' THEN payable ELSE 0 END) as cash_sales,
    SUM(CASE WHEN payment_method = 'mpesa' THEN payable ELSE 0 END) as mpesa_sales
FROM sales WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'"));

// Previous period summary for comparison
$revenue_growth = 0;
$transaction_growth = 0;

if($report_type != 'all') {
    $prev_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
        COUNT(*) as total_transactions,
        SUM(total) as total_revenue
    FROM sales WHERE DATE(created_at) BETWEEN '$prev_start' AND '$prev_end'"));
    
    if($prev_summary && $prev_summary['total_revenue'] > 0) {
        $revenue_growth = (($current_summary['total_revenue'] - $prev_summary['total_revenue']) / $prev_summary['total_revenue']) * 100;
    }
    if($prev_summary && $prev_summary['total_transactions'] > 0) {
        $transaction_growth = (($current_summary['total_transactions'] - $prev_summary['total_transactions']) / $prev_summary['total_transactions']) * 100;
    }
}

// Get daily breakdown
$daily_breakdown = mysqli_query($conn, "SELECT 
    DATE(created_at) as sale_date,
    COUNT(*) as transactions,
    SUM(payable) as revenue
FROM sales 
WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
GROUP BY DATE(created_at)
ORDER BY sale_date ASC");

// Get top menu items
$top_items = mysqli_query($conn, "SELECT 
    p.name,
    p.barcode,
    p.price,
    c.name as category_name,
    SUM(si.quantity) as total_quantity,
    SUM(si.quantity * si.price) as total_amount
FROM sale_items si
JOIN products p ON si.product_id = p.id
LEFT JOIN categories c ON p.category_id = c.id
JOIN sales s ON si.sale_id = s.id
WHERE DATE(s.created_at) BETWEEN '$start_date' AND '$end_date'
GROUP BY si.product_id
ORDER BY total_amount DESC
LIMIT 20");

// Get menu items summary
$menu_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    COUNT(*) as total_items,
    AVG(price) as avg_price,
    COUNT(DISTINCT category_id) as total_categories
FROM products"));

// Get system-wide totals
$system_totals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM categories) as total_categories,
    (SELECT COUNT(*) FROM products) as total_items,
    (SELECT COUNT(*) FROM sales) as total_orders,
    (SELECT SUM(total) FROM sales) as total_revenue_all,
    (SELECT SUM(discount) FROM sales) as total_discount_all,
    (SELECT SUM(payable) FROM sales) as net_revenue_all
FROM DUAL"));

// Get category distribution
$category_distribution = mysqli_query($conn, "SELECT 
    c.name as category_name,
    COUNT(p.id) as item_count,
    SUM(si.quantity) as times_ordered
FROM categories c
LEFT JOIN products p ON c.id = p.category_id
LEFT JOIN sale_items si ON p.id = si.product_id
GROUP BY c.id
ORDER BY times_ordered DESC");

// Get top cashiers
$top_cashiers = mysqli_query($conn, "SELECT 
    u.name,
    COUNT(s.id) as transaction_count,
    SUM(s.payable) as total_sales
FROM sales s
JOIN users u ON s.user_id = u.id
WHERE DATE(s.created_at) BETWEEN '$start_date' AND '$end_date'
GROUP BY s.user_id
ORDER BY total_sales DESC
LIMIT 10");

// If download is requested
if($download) {
    generateReport($title, $current_summary, $daily_breakdown, $top_items, $menu_summary, $system_totals, $category_distribution, $top_cashiers, $report_type, $start_date, $end_date, $revenue_growth, $transaction_growth);
    exit();
}

include '../includes/header.php';
include 'sidebar.php';
?>

<style>
/* Report Page Styles */
.report-container {
    padding: 20px;
}

.report-header {
    background: white;
    border-radius: 20px;
    padding: 18px;
    margin-bottom: 14px;
    border: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.report-header h2 {
    font-size: 24px;
    font-weight: 700;
    color: #070808;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.report-header h2 i {
    color: #667eea;
}

.report-actions {
    display: flex;
    gap: 12px;
}

.btn-download {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    border: none;
    padding: 6px 16px;
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-download:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3);
}

/* Period Selector */
.period-selector {
    background: white;
    border-radius: 20px;
    padding: 20px;
    margin-bottom: 10px;
    border: 1px solid #e9ecef;
}

.period-buttons {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.period-btn {
    padding: 1px 18px;
    border-radius: 12px;
    border: 1px solid #e9ecef;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
    font-weight: 500;
    font-size: 13px;
    text-decoration: none;
    color: #4b5563;
    display: inline-block;
}

.period-btn.active {
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    color: white;
    border-color: transparent;
}

.period-btn:hover:not(.active) {
    background: #f8f9fa;
    border-color: #667eea;
}

.date-inputs {
    display: flex;
    gap: 15px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.date-group {
    flex: 1;
    min-width: 150px;
}

.date-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 10px;
    color: #4b5563;
}

.date-group input,
.date-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e9ecef;
    border-radius: 10px;
    font-size: 10px;
}

.btn-apply {
    padding: 6px 24px;
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 500;
}

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 20px;
    margin-bottom: 14px;
}

.stat-card-report {
    background: white;
    border-radius: 20px;
    padding: 12px;
    border: 1px solid #e9ecef;
    transition: all 0.3s;
}

.stat-card-report:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.05);
}

.stat-icon {
    width: 28px;
    height: 28px;
    background: #eef2ff;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 12px;
}

.stat-icon i {
    font-size: 17px;
    color: #667eea;
}

.stat-value {
    font-size: 16px;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 13px;
    color: #6b7280;
    margin-bottom: 8px;
}

.stat-trend {
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 4px;
}

.trend-up {
    color: #10b981;
}

.trend-down {
    color: #ef4444;
}

/* Chart Container */
.chart-container {
    background: white;
    border-radius: 20px;
    padding: 24px;
    margin-bottom: 24px;
    border: 1px solid #e9ecef;
}

.chart-title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.chart-bars {
    margin-top: 20px;
}

.bar-item {
    margin-bottom: 15px;
}

.bar-label {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
    font-size: 12px;
    color: #6b7280;
}

.bar-progress {
    height: 15px;
    background: #e9ecef;
    border-radius: 8px;
    overflow: hidden;
}

.bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #d35400, #764ba2);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding-right: 10px;
    color: white;
    font-size: 12px;
    font-weight: 500;
}

/* Table Styles */
.report-table-container {
    background: white;
    border-radius: 20px;
    border: 1px solid #e9ecef;
    overflow: hidden;
    margin-bottom: 24px;
}

.table-header {
    padding: 16px 20px;
    border-bottom: 1px solid #e9ecef;
    background: #f8f9fa;
}

.table-header h4 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
}

.report-table th {
    padding: 12px 16px;
    text-align: left;
    font-weight: 600;
    font-size: 12px;
    color: #6b7280;
    border-bottom: 1px solid #e9ecef;
    background: #fafbfc;
}

.report-table td {
    padding: 12px 16px;
    font-size: 13px;
    border-bottom: 1px solid #e9ecef;
}

.text-center {
    text-align: center;
}

.text-end {
    text-align: right;
}

.badge-success {
    background: #d1fae5;
    color: #065f46;
    padding: 2px 8px;
    border-radius: 20px;
    font-size: 11px;
    display: inline-block;
}

/* Responsive */
@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .period-buttons {
        justify-content: center;
    }
    
    .date-inputs {
        flex-direction: column;
    }
    
    .date-group {
        width: 100%;
    }
}
</style>

<div class="with-sidebar">
    <div class="report-container">
        <!-- Report Header -->
        <div class="report-header">
            <h2><i class="fas fa-chart-line"></i> Restaurant Sales Reports</h2>
            <div class="report-actions">
                <a href="?report_type=<?php echo $report_type; ?>&period=<?php echo $period; ?>&download=1" class="btn-download">
                    <i class="fas fa-download"></i> Download Report
                </a>
            </div>
        </div>
        
        <!-- Period Selector -->
        <div class="period-selector">
            <div class="period-buttons">
                <a href="?report_type=daily&period=<?php echo date('Y-m-d'); ?>" class="period-btn <?php echo $report_type == 'daily' ? 'active' : ''; ?>">Daily</a>
                <a href="?report_type=weekly&period=<?php echo date('Y-m-d'); ?>" class="period-btn <?php echo $report_type == 'weekly' ? 'active' : ''; ?>">Weekly</a>
                <a href="?report_type=monthly&period=<?php echo date('Y-m'); ?>" class="period-btn <?php echo $report_type == 'monthly' ? 'active' : ''; ?>">Monthly</a>
                <a href="?report_type=yearly&period=<?php echo date('Y'); ?>" class="period-btn <?php echo $report_type == 'yearly' ? 'active' : ''; ?>">Yearly</a>
                <a href="?report_type=all" class="period-btn <?php echo $report_type == 'all' ? 'active' : ''; ?>">All Time</a>
            </div>
            
            <form method="GET" class="date-inputs">
                <input type="hidden" name="report_type" value="<?php echo $report_type; ?>">
                <div class="date-group">
                    <label>
                        <i class="fas fa-calendar-alt"></i> 
                        <?php 
                        if($report_type == 'daily') echo "Select Date";
                        elseif($report_type == 'weekly') echo "Select Week";
                        elseif($report_type == 'monthly') echo "Select Month";
                        elseif($report_type == 'yearly') echo "Select Year";
                        else echo "All Time";
                        ?>
                    </label>
                    <?php if($report_type == 'daily'): ?>
                        <input type="date" name="period" value="<?php echo $period; ?>">
                    <?php elseif($report_type == 'weekly'): ?>
                        <input type="week" name="period" value="<?php echo date('Y-\WW', strtotime($period)); ?>">
                    <?php elseif($report_type == 'monthly'): ?>
                        <input type="month" name="period" value="<?php echo substr($period, 0, 7); ?>">
                    <?php elseif($report_type == 'yearly'): ?>
                        <input type="number" name="period" value="<?php echo $period; ?>" min="2020" max="2030">
                    <?php endif; ?>
                </div>
                <?php if($report_type != 'all'): ?>
                <div class="date-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn-apply">
                        <i class="fas fa-filter"></i> Apply
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
        
        <!-- System-Wide Totals -->
        <div class="chart-container">
            <div class="chart-title">
                <i class="fas fa-chart-pie"></i> Restaurant Overview
            </div>
            <div class="stats-grid">
                <div class="stat-card-report">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-value"><?php echo number_format($system_totals['total_users'] ?? 0); ?></div>
                    <div class="stat-label">Staff Members</div>
                </div>
                <div class="stat-card-report">
                    <div class="stat-icon"><i class="fas fa-tags"></i></div>
                    <div class="stat-value"><?php echo number_format($system_totals['total_categories'] ?? 0); ?></div>
                    <div class="stat-label">Categories</div>
                </div>
                <div class="stat-card-report">
                    <div class="stat-icon"><i class="fas fa-utensils"></i></div>
                    <div class="stat-value"><?php echo number_format($system_totals['total_items'] ?? 0); ?></div>
                    <div class="stat-label">Menu Items</div>
                </div>
                <div class="stat-card-report">
                    <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                    <div class="stat-value"><?php echo number_format($system_totals['total_orders'] ?? 0); ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
                <div class="stat-card-report">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-value">KES <?php echo number_format($system_totals['total_revenue_all'] ?? 0, 2); ?></div>
                    <div class="stat-label">Lifetime Revenue</div>
                </div>
                <div class="stat-card-report">
                    <div class="stat-icon"><i class="fas fa-gift"></i></div>
                    <div class="stat-value">KES <?php echo number_format($system_totals['total_discount_all'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Discount</div>
                </div>
                <div class="stat-card-report">
                    <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="stat-value">KES <?php echo number_format($system_totals['net_revenue_all'] ?? 0, 2); ?></div>
                    <div class="stat-label">Net Revenue</div>
                </div>
                <div class="stat-card-report">
                    <div class="stat-icon"><i class="fas fa-chart-simple"></i></div>
                    <div class="stat-value">KES <?php echo number_format($current_summary['avg_transaction'] ?? 0, 2); ?></div>
                    <div class="stat-label">Avg Order Value</div>
                </div>
            </div>
        </div>
        
        <!-- Sales Summary Stats -->
        <div class="stats-grid">
            <div class="stat-card-report">
                <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                <div class="stat-value"><?php echo number_format($current_summary['total_transactions'] ?? 0); ?></div>
                <div class="stat-label">Total Orders</div>
                <?php if($report_type != 'all'): ?>
                <div class="stat-trend <?php echo $transaction_growth >= 0 ? 'trend-up' : 'trend-down'; ?>">
                    <i class="fas fa-arrow-<?php echo $transaction_growth >= 0 ? 'up' : 'down'; ?>"></i>
                    <?php echo abs(round($transaction_growth, 1)); ?>% from previous
                </div>
                <?php endif; ?>
            </div>
            <div class="stat-card-report">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-value">KES <?php echo number_format($current_summary['total_revenue'] ?? 0, 2); ?></div>
                <div class="stat-label">Total Revenue</div>
                <?php if($report_type != 'all'): ?>
                <div class="stat-trend <?php echo $revenue_growth >= 0 ? 'trend-up' : 'trend-down'; ?>">
                    <i class="fas fa-arrow-<?php echo $revenue_growth >= 0 ? 'up' : 'down'; ?>"></i>
                    <?php echo abs(round($revenue_growth, 1)); ?>% from previous
                </div>
                <?php endif; ?>
            </div>
            <div class="stat-card-report">
                <div class="stat-icon"><i class="fas fa-gift"></i></div>
                <div class="stat-value">KES <?php echo number_format($current_summary['total_discount'] ?? 0, 2); ?></div>
                <div class="stat-label">Total Discount</div>
            </div>
            <div class="stat-card-report">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-value">KES <?php echo number_format($current_summary['net_revenue'] ?? 0, 2); ?></div>
                <div class="stat-label">Net Revenue</div>
            </div>
        </div>
        
        <!-- Payment Methods -->
        <div class="stats-grid">
            <div class="stat-card-report">
                <div class="stat-icon"><i class="fas fa-money-bill"></i></div>
                <div class="stat-value">KES <?php echo number_format($current_summary['cash_sales'] ?? 0, 2); ?></div>
                <div class="stat-label">Cash Sales</div>
                <div class="stat-trend"><?php echo $current_summary['total_revenue'] > 0 ? round(($current_summary['cash_sales'] / $current_summary['total_revenue']) * 100, 1) : 0; ?>% of total</div>
            </div>
            <div class="stat-card-report">
                <div class="stat-icon"><i class="fas fa-mobile-alt"></i></div>
                <div class="stat-value">KES <?php echo number_format($current_summary['mpesa_sales'] ?? 0, 2); ?></div>
                <div class="stat-label">M-Pesa Sales</div>
                <div class="stat-trend"><?php echo $current_summary['total_revenue'] > 0 ? round(($current_summary['mpesa_sales'] / $current_summary['total_revenue']) * 100, 1) : 0; ?>% of total</div>
            </div>
            <div class="stat-card-report">
                <div class="stat-icon"><i class="fas fa-chart-simple"></i></div>
                <div class="stat-value">KES <?php echo number_format($current_summary['avg_transaction'] ?? 0, 2); ?></div>
                <div class="stat-label">Average Order Value</div>
            </div>
        </div>
        
        <!-- Sales Trend Chart -->
        <div class="chart-container">
            <div class="chart-title">
                <i class="fas fa-chart-bar"></i> Sales Trend
            </div>
            <div class="chart-bars">
                <?php 
                $max_revenue = 0;
                $daily_data = [];
                while($row = mysqli_fetch_assoc($daily_breakdown)) {
                    $daily_data[] = $row;
                    if($row['revenue'] > $max_revenue) $max_revenue = $row['revenue'];
                }
                $max_revenue = $max_revenue > 0 ? $max_revenue : 1;
                
                if(count($daily_data) > 0):
                    foreach($daily_data as $day):
                        $percentage = ($day['revenue'] / $max_revenue) * 100;
                ?>
                <div class="bar-item">
                    <div class="bar-label">
                        <span><?php echo date('D, M j', strtotime($day['sale_date'])); ?></span>
                        <span>KES <?php echo number_format($day['revenue'], 2); ?> (<?php echo $day['transactions']; ?> orders)</span>
                    </div>
                    <div class="bar-progress">
                        <div class="bar-fill" style="width: <?php echo $percentage; ?>%">
                            <?php if($percentage > 15): ?>
                                <?php echo round($percentage); ?>%
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; else: ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-chart-line fa-2x mb-2"></i>
                    <p>No sales data available for this period</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Top Menu Items -->
        <div class="report-table-container">
            <div class="table-header">
                <h4><i class="fas fa-trophy"></i> Top Selling Menu Items</h4>
            </div>
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Barcode</th>
                            <th class="text-center">Qty Sold</th>
                            <th class="text-end">Price</th>
                            <th class="text-end">Total Revenue</th>
                         </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_quantity_sold = 0;
                        $total_amount_sold = 0;
                        if(mysqli_num_rows($top_items) > 0):
                            while($item = mysqli_fetch_assoc($top_items)):
                                $total_quantity_sold += $item['total_quantity'];
                                $total_amount_sold += $item['total_amount'];
                        ?>
                         <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                            <td><?php echo $item['barcode']; ?></td>
                            <td class="text-center"><?php echo number_format($item['total_quantity']); ?></td>
                            <td class="text-end">KES <?php echo number_format($item['price'], 2); ?></td>
                            <td class="text-end">KES <?php echo number_format($item['total_amount'], 2); ?></td>
                         </tr>
                        <?php endwhile; ?>
                        <tr style="background: #f8f9fa; font-weight: bold;">
                            <td colspan="3" class="text-end"><strong>TOTALS:</strong></td>
                            <td class="text-center"><strong><?php echo number_format($total_quantity_sold); ?></strong></td>
                            <td></td>
                            <td class="text-end"><strong>KES <?php echo number_format($total_amount_sold, 2); ?></strong></td>
                         </tr>
                        <?php else: ?>
                         <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No sales data available</td>
                         </tr>
                        <?php endif; ?>
                    </tbody>
                 </table>
            </div>
        </div>
        
        <!-- Menu Summary -->
        <div class="report-table-container">
            <div class="table-header">
                <h4><i class="fas fa-utensils"></i> Menu Summary</h4>
            </div>
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                         <tr>
                            <th>Metric</th>
                            <th class="text-end">Value</th>
                         </tr>
                    </thead>
                    <tbody>
                         <tr>
                            <td>Total Menu Items</td>
                            <td class="text-end"><?php echo number_format($menu_summary['total_items'] ?? 0); ?></td>
                         </tr>
                         <tr>
                            <td>Total Categories</td>
                            <td class="text-end"><?php echo number_format($menu_summary['total_categories'] ?? 0); ?></td>
                         </tr>
                         <tr>
                            <td>Average Item Price</td>
                            <td class="text-end">KES <?php echo number_format($menu_summary['avg_price'] ?? 0, 2); ?></td>
                         </tr>
                    </tbody>
                 </table>
            </div>
        </div>
        
        <!-- Category Performance -->
        <div class="report-table-container">
            <div class="table-header">
                <h4><i class="fas fa-chart-pie"></i> Category Performance</h4>
            </div>
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                         <tr>
                            <th>Category</th>
                            <th class="text-center">Menu Items</th>
                            <th class="text-center">Times Ordered</th>
                         </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $total_category_items = 0;
                        $total_category_orders = 0;
                        while($cat = mysqli_fetch_assoc($category_distribution)):
                            $total_category_items += $cat['item_count'];
                            $total_category_orders += $cat['times_ordered'];
                        ?>
                         <tr>
                            <td><?php echo htmlspecialchars($cat['category_name']); ?></td>
                            <td class="text-center"><?php echo number_format($cat['item_count']); ?></td>
                            <td class="text-center"><?php echo number_format($cat['times_ordered']); ?></td>
                         </tr>
                        <?php endwhile; ?>
                        <tr style="background: #f8f9fa; font-weight: bold;">
                            <td class="text-end"><strong>TOTALS:</strong></td>
                            <td class="text-center"><strong><?php echo number_format($total_category_items); ?></strong></td>
                            <td class="text-center"><strong><?php echo number_format($total_category_orders); ?></strong></td>
                          </tr>
                    </tbody>
                 </table>
            </div>
        </div>
        
        <!-- Top Cashiers -->
        <div class="report-table-container">
            <div class="table-header">
                <h4><i class="fas fa-users"></i> Top Performing Staff</h4>
            </div>
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Staff Name</th>
                            <th class="text-center">Orders Processed</th>
                            <th class="text-end">Total Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($top_cashiers) > 0): ?>
                            <?php while($cashier = mysqli_fetch_assoc($top_cashiers)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cashier['name']); ?></td>
                                <td class="text-center"><?php echo number_format($cashier['transaction_count']); ?></td>
                                <td class="text-end">KES <?php echo number_format($cashier['total_sales'], 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">No staff data available</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<?php
// PDF/HTML Report Generation Function
function generateReport($title, $summary, $daily_breakdown, $top_items, $menu_summary, $system_totals, $category_distribution, $top_cashiers, $report_type, $start_date, $end_date, $revenue_growth, $transaction_growth) {
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $title) . '.html"');
    
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>' . $title . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 40px; color: #333; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #667eea; padding-bottom: 20px; }
            .header h1 { color: #667eea; margin: 0; }
            .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
            .stat-card { border: 1px solid #ddd; border-radius: 10px; padding: 15px; text-align: center; }
            .stat-value { font-size: 24px; font-weight: bold; color: #667eea; margin: 10px 0; }
            .trend-up { color: #28a745; }
            .trend-down { color: #dc3545; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
            th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
            th { background: #f5f5f5; }
            .text-center { text-align: center; }
            .text-end { text-align: right; }
            .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #999; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>ShopBoutique Restaurant</h1>
            <p>' . $title . '</p>
            <p>Generated on: ' . date('F j, Y g:i A') . '</p>
        </div>
        
        <h2>Restaurant Overview</h2>
        <div class="stats-grid">
            <div class="stat-card"><div>👥</div><div class="stat-value">' . number_format($system_totals['total_users'] ?? 0) . '</div><div>Staff Members</div></div>
            <div class="stat-card"><div>🏷️</div><div class="stat-value">' . number_format($system_totals['total_categories'] ?? 0) . '</div><div>Categories</div></div>
            <div class="stat-card"><div>🍽️</div><div class="stat-value">' . number_format($system_totals['total_items'] ?? 0) . '</div><div>Menu Items</div></div>
            <div class="stat-card"><div>📊</div><div class="stat-value">' . number_format($system_totals['total_orders'] ?? 0) . '</div><div>Total Orders</div></div>
            <div class="stat-card"><div>💰</div><div class="stat-value">KES ' . number_format($system_totals['total_revenue_all'] ?? 0, 2) . '</div><div>Lifetime Revenue</div></div>
            <div class="stat-card"><div>🎁</div><div class="stat-value">KES ' . number_format($system_totals['total_discount_all'] ?? 0, 2) . '</div><div>Total Discount</div></div>
            <div class="stat-card"><div>💵</div><div class="stat-value">KES ' . number_format($system_totals['net_revenue_all'] ?? 0, 2) . '</div><div>Net Revenue</div></div>
            <div class="stat-card"><div>📈</div><div class="stat-value">KES ' . number_format($summary['avg_transaction'] ?? 0, 2) . '</div><div>Avg Order Value</div></div>
        </div>
        
        <h2>Sales Summary</h2>
        <div class="stats-grid">
            <div class="stat-card"><div>📊</div><div class="stat-value">' . number_format($summary['total_transactions'] ?? 0) . '</div><div>Orders</div><div class="' . ($transaction_growth >= 0 ? 'trend-up' : 'trend-down') . '">' . ($transaction_growth >= 0 ? '↑' : '↓') . ' ' . abs(round($transaction_growth, 1)) . '%</div></div>
            <div class="stat-card"><div>💰</div><div class="stat-value">KES ' . number_format($summary['total_revenue'] ?? 0, 2) . '</div><div>Revenue</div><div class="' . ($revenue_growth >= 0 ? 'trend-up' : 'trend-down') . '">' . ($revenue_growth >= 0 ? '↑' : '↓') . ' ' . abs(round($revenue_growth, 1)) . '%</div></div>
            <div class="stat-card"><div>🎁</div><div class="stat-value">KES ' . number_format($summary['total_discount'] ?? 0, 2) . '</div><div>Discount</div></div>
            <div class="stat-card"><div>💵</div><div class="stat-value">KES ' . number_format($summary['net_revenue'] ?? 0, 2) . '</div><div>Net Revenue</div></div>
        </div>';
    
    // Daily breakdown
    echo '<h2>Daily Sales Breakdown</h2>
    </table>
        <thead><tr><th>Date</th><th>Orders</th><th>Revenue</th></tr></thead>
        <tbody>';
    mysqli_data_seek($daily_breakdown, 0);
    while($day = mysqli_fetch_assoc($daily_breakdown)) {
        echo '<tr>
            <td>' . date('Y-m-d', strtotime($day['sale_date'])) . '</td>
            <td class="text-center">' . number_format($day['transactions']) . '</td>
            <td class="text-end">KES ' . number_format($day['revenue'], 2) . '</td>
        </tr>';
    }
    echo '</tbody></tr>';
    
    // Top items
    echo '<h2>Top Selling Menu Items</h2>
    <table>
        <thead><tr><th>Item</th><th>Category</th><th>Qty Sold</th><th>Total Revenue</th></tr></thead>
        <tbody>';
    mysqli_data_seek($top_items, 0);
    while($item = mysqli_fetch_assoc($top_items)) {
        echo '<tr>
            <td>' . htmlspecialchars($item['name']) . '</td>
            <td>' . htmlspecialchars($item['category_name']) . '</td>
            <td class="text-center">' . number_format($item['total_quantity']) . '</td>
            <td class="text-end">KES ' . number_format($item['total_amount'], 2) . '</td>
        </tr>';
    }
    echo '</tbody></table>';
    
    // Menu summary
    echo '<h2>Menu Summary</h2>
    <table>
        <tr><th>Total Menu Items</th><td class="text-end">' . number_format($menu_summary['total_items'] ?? 0) . '</td></tr>
        <tr><th>Total Categories</th><td class="text-end">' . number_format($menu_summary['total_categories'] ?? 0) . '</td></tr>
        <tr><th>Average Item Price</th><td class="text-end">KES ' . number_format($menu_summary['avg_price'] ?? 0, 2) . '</td></tr>
    </table>';
    
    echo '<div class="footer">
        <p>© ' . date('Y') . ' ShopBoutique Restaurant - Sales Report</p>
        <p>Period: ' . date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date)) . '</p>
    </div>
    </body>
    </html>';
    exit();
}
?>