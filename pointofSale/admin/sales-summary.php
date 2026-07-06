<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Set default timezone
date_default_timezone_set('Africa/Nairobi');

// Get selected month and year
$selected_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$selected_year = isset($_GET['year']) ? $_GET['year'] : date('Y');

// Get available years for dropdown
$years_query = mysqli_query($conn, "SELECT DISTINCT YEAR(created_at) as year FROM sales ORDER BY year DESC");
$available_years = [];
while($row = mysqli_fetch_assoc($years_query)) {
    $available_years[] = $row['year'];
}

// Get summary data for selected month
$month_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    COUNT(*) as total_transactions,
    SUM(total) as total_revenue,
    SUM(discount) as total_discount,
    SUM(payable) as net_revenue,
    SUM(CASE WHEN payment_method = 'cash' THEN payable ELSE 0 END) as cash_sales,
    SUM(CASE WHEN payment_method = 'mpesa' THEN payable ELSE 0 END) as mpesa_sales,
    AVG(payable) as avg_order_value
FROM sales 
WHERE MONTH(created_at) = $selected_month AND YEAR(created_at) = $selected_year"));

// Get daily sales for the selected month
$daily_sales = mysqli_query($conn, "SELECT 
    DATE(created_at) as sale_date,
    DAY(created_at) as day,
    COUNT(*) as transaction_count,
    SUM(total) as total_revenue,
    SUM(discount) as total_discount,
    SUM(payable) as net_revenue,
    GROUP_CONCAT(DISTINCT payment_method) as payment_methods
FROM sales 
WHERE MONTH(created_at) = $selected_month AND YEAR(created_at) = $selected_year
GROUP BY DATE(created_at)
ORDER BY sale_date ASC");

// Get current month name
$month_names = [
    '01' => 'January', '02' => 'February', '03' => 'March', '04' => 'April',
    '05' => 'May', '06' => 'June', '07' => 'July', '08' => 'August',
    '09' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
];
// Ensure selected_month has leading zero for array key
$month_key = str_pad($selected_month, 2, '0', STR_PAD_LEFT);
$current_month_name = isset($month_names[$month_key]) ? $month_names[$month_key] : 'January';
// Get number of days in month
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $selected_month, $selected_year);

// Create array of all days in month
$all_days = [];
for($i = 1; $i <= $days_in_month; $i++) {
    $all_days[$i] = [
        'date' => "$selected_year-$selected_month-" . str_pad($i, 2, '0', STR_PAD_LEFT),
        'day' => $i,
        'has_sales' => false,
        'transaction_count' => 0,
        'total_revenue' => 0,
        'total_discount' => 0,
        'net_revenue' => 0,
        'payment_methods' => ''
    ];
}

// Fill in sales data
while($sale = mysqli_fetch_assoc($daily_sales)) {
    $day = (int)$sale['day'];
    $all_days[$day]['has_sales'] = true;
    $all_days[$day]['transaction_count'] = $sale['transaction_count'];
    $all_days[$day]['total_revenue'] = $sale['total_revenue'];
    $all_days[$day]['total_discount'] = $sale['total_discount'];
    $all_days[$day]['net_revenue'] = $sale['net_revenue'];
    $all_days[$day]['payment_methods'] = $sale['payment_methods'];
}

// Get previous month sales comparison
$prev_month = $selected_month - 1;
$prev_year = $selected_year;
if($prev_month < 1) {
    $prev_month = 12;
    $prev_year = $selected_year - 1;
}

$prev_month_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    SUM(payable) as net_revenue,
    COUNT(*) as total_transactions
FROM sales 
WHERE MONTH(created_at) = $prev_month AND YEAR(created_at) = $prev_year"));

$revenue_change = 0;
$transaction_change = 0;
if($prev_month_summary['net_revenue'] > 0) {
    $revenue_change = (($month_summary['net_revenue'] - $prev_month_summary['net_revenue']) / $prev_month_summary['net_revenue']) * 100;
    $transaction_change = (($month_summary['total_transactions'] - $prev_month_summary['total_transactions']) / $prev_month_summary['total_transactions']) * 100;
}

include '../includes/header.php';
include 'sidebar.php';
?>

<style>
/* Sales Summary Styles */
.summary-header {
    margin-bottom: 18px;
}

.summary-stats {
    margin-bottom: 5px;
}

.stat-card {
    background: white;
    border-radius: 16px;
    padding: 13px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: all 0.3s;
    height: 100%;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.stat-icon {
    width: 30px;
    height: 30px;
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
}

.stat-icon i {
    font-size: 16px;
    color: white;
}

.stat-value {
    font-size: 15px;
    font-weight: 700;
    color: #333;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 11px;
    color: #666;
    margin-bottom: 10px;
}

.stat-change {
    font-size: 12px;
    padding: 4px 8px;
    border-radius: 20px;
    display: inline-block;
}

.stat-change.positive {
    background: #d4edda;
    color: #28a745;
}

.stat-change.negative {
    background: #f8d7da;
    color: #dc3545;
}

/* Filter Section */
.filter-section {
    background: white;
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.filter-form {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: flex-end;
    justify-content: center;
}

.filter-group {
    min-width: 150px;
}

.filter-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 13px;
    color: #333;
}

.filter-group select {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid #e1e5e9;
    border-radius: 10px;
    font-size: 14px;
    cursor: pointer;
}

.filter-group select:focus {
    outline: none;
    border-color: #d35400;
}

.btn-filter {
    padding: 10px 25px;
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-filter:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(211, 84, 0, 0.3);
}

/* Calendar View */
.calendar-container {
    background: white;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    overflow-x: auto;
}

.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 15px;
}

.calendar-title {
    font-size: 17px;
    font-weight: 700;
    color: #333;
}

.calendar-title i {
    color: #d35400;
    margin-right: 10px;
}

.calendar-nav {
    display: flex;
    gap: 10px;
}

.calendar-nav-btn {
    padding: 4px 10px;
    background: #f8f9fa;
    border: 1px solid #e1e5e9;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    color: #333;
}

.calendar-nav-btn:hover {
    background: #d35400;
    color: white;
    border-color: #d35400;
}

.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 7px;
}

.weekday-header {
    text-align: center;
    padding: 5px;
    font-weight: 600;
    background: #f8f9fa;
    border-radius: 10px;
    color: #d35400c7;
    font-size: 14px;
}

.calendar-day {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 12px;
    min-height: 10px;
    transition: all 0.2s;
    cursor: pointer;
    position: relative;
}

.calendar-day:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px #d3540068;
}

.calendar-day.empty {
    background: transparent;
    cursor: default;
}

.calendar-day.has-sales {
    background: linear-gradient(135deg, #fff3e6 0%, #ffe8d9 100%);
    border-left: 3px solid #d35400;
}

.calendar-day.today {
    border: 2px solid #d35400;
    background: #fff3e6;
}

.day-number {
    font-weight: 700;
    font-size: 16px;
    color: #333;
    margin-bottom: 8px;
}

.day-sales {
    font-size: 11px;
    color: #666;
}

.day-sales .amount {
    font-weight: 600;
    color: #28a745;
}

.day-sales .count {
    color: #d35400;
}

.day-sales i {
    font-size: 10px;
    margin-right: 3px;
}

/* Modal Styles */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(8px);
    z-index: 10000;
    overflow-y: auto;
}

.modal-card {
    position: relative;
    width: 90%;
    max-width: 800px;
    margin: 60px auto;
    background: white;
    border-radius: 24px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
    overflow: hidden;
    animation: modalSlideIn 0.3s ease-out;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(-30px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.modal-header {
    padding: 20px 24px;
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h5 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.modal-close {
    background: rgba(255,255,255,0.2);
    border: none;
    font-size: 24px;
    cursor: pointer;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    color: white;
    transition: all 0.2s;
}

.modal-close:hover {
    background: rgba(255,255,255,0.3);
    transform: scale(1.1);
}

.modal-body {
    padding: 24px;
    max-height: 65vh;
    overflow-y: auto;
}

.modal-footer {
    padding: 16px 24px;
    background: #f8f9fa;
    border-top: 1px solid #eef2f6;
    display: flex;
    justify-content: flex-end;
    gap: 12px;
}

.btn-custom {
    padding: 10px 24px;
    border-radius: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
    font-size: 14px;
}

.btn-secondary-custom {
    background: #6c757d;
    color: white;
}

.btn-secondary-custom:hover {
    background: #5a6268;
}

/* Accordion Styles */
.accordion-item {
    margin-bottom: 15px;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    overflow: hidden;
    background: white;
}

.accordion-header {
    cursor: pointer;
    transition: all 0.2s;
}

.accordion-header:hover {
    background: #f8f9fa;
}

.accordion-collapse {
    padding: 15px;
    background: white;
    border-top: 1px solid #e9ecef;
}

/* Items Table */
.items-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.items-table th {
    background: #f8f9fa;
    padding: 8px;
    text-align: left;
    font-size: 12px;
    font-weight: 600;
    color: #555;
    border-bottom: 2px solid #e9ecef;
}

.items-table td {
    padding: 8px;
    border-bottom: 1px solid #e9ecef;
    font-size: 12px;
}

.items-table tr:hover {
    background: #f8f9fa;
}

/* Badge styles */
.badge-payment {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
    text-align: center;
    min-width: 70px;
}

.badge-cash {
    background: #28a745;
    color: white;
}

.badge-mpesa {
    background: #17a2b8;
    color: white;
}

/* Table responsive wrapper */
.table-responsive {
    overflow-x: auto;
    margin-top: 10px;
}

/* Modal body table container */
.modal-body .table-responsive {
    max-height: 450px;
    overflow-y: auto;
}

/* Text alignment */
.text-end {
    text-align: right;
}

.text-center {
    text-align: center;
}

.text-success {
    color: #28a745;
}

/* Responsive */
@media (max-width: 768px) {
    .calendar-grid {
        gap: 5px;
    }
    
    .calendar-day {
        padding: 8px;
        min-height: 70px;
    }
    
    .day-number {
        font-size: 12px;
    }
    
    .day-sales {
        font-size: 9px;
    }
    
    .stat-value {
        font-size: 20px;
    }
    
    .filter-form {
        flex-direction: column;
    }
    
    .filter-group {
        width: 100%;
    }
    
    .btn-filter {
        width: 100%;
    }
    
    .accordion-collapse {
        padding: 10px;
    }
    
    .items-table th,
    .items-table td {
        padding: 6px;
        font-size: 10px;
    }
}

body.modal-open .top-header,
body.modal-open .admin-sidebar,
body.modal-open .with-sidebar {
    filter: blur(4px);
    opacity: 0.5;
    pointer-events: none;
}

body.modal-open {
    overflow: hidden;
}
</style>

<div class="with-sidebar">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="summary-header">
            <div class="row">
                <div class="col-12">
                    <h4><i class="fas fa-calendar-alt"></i> Daily Sales Summary</h4>
                    <p class="text-muted">View daily sales performance by month</p>
                </div>
            </div>
        </div>
        
        <!-- Monthly Summary Stats -->
        <div class="row summary-stats">
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($month_summary['total_transactions'] ?? 0); ?></div>
                    <div class="stat-label">Total Transactions</div>
                    <?php if($transaction_change != 0): ?>
                        <div class="stat-change <?php echo $transaction_change >= 0 ? 'positive' : 'negative'; ?>">
                            <i class="fas <?php echo $transaction_change >= 0 ? 'fa-arrow-up' : 'fa-arrow-down'; ?>"></i>
                            <?php echo abs(round($transaction_change, 1)); ?>% vs last month
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($month_summary['total_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>
            
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($month_summary['net_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-label">Net Revenue</div>
                    <?php if($revenue_change != 0): ?>
                        <div class="stat-change <?php echo $revenue_change >= 0 ? 'positive' : 'negative'; ?>">
                            <i class="fas <?php echo $revenue_change >= 0 ? 'fa-arrow-up' : 'fa-arrow-down'; ?>"></i>
                            <?php echo abs(round($revenue_change, 1)); ?>% vs last month
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-simple"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($month_summary['avg_order_value'] ?? 0, 2); ?></div>
                    <div class="stat-label">Avg Order Value</div>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #28a745;">
                        <i class="fas fa-money-bill"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($month_summary['cash_sales'] ?? 0, 2); ?></div>
                    <div class="stat-label">Cash Sales</div>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #17a2b8;">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($month_summary['mpesa_sales'] ?? 0, 2); ?></div>
                    <div class="stat-label">M-Pesa Sales</div>
                </div>
            </div>
        </div>
        
        <!-- Month Filter -->
        <div class="filter-section">
            <form method="GET" class="filter-form" id="monthFilterForm">
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> Select Month</label>
                    <select name="month" onchange="document.getElementById('monthFilterForm').submit()">
                        <?php foreach($month_names as $num => $name): ?>
                            <option value="<?php echo $num; ?>" <?php echo $selected_month == $num ? 'selected' : ''; ?>>
                                <?php echo $name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar-year"></i> Select Year</label>
                    <select name="year" onchange="document.getElementById('monthFilterForm').submit()">
                        <?php 
                        // Get min and max years from sales data
                        $year_range = mysqli_query($conn, "SELECT MIN(YEAR(created_at)) as min_year, MAX(YEAR(created_at)) as max_year FROM sales");
                        $years_data = mysqli_fetch_assoc($year_range);
                        
                        $min_year = $years_data['min_year'] ?? date('Y') - 2;
                        $max_year = $years_data['max_year'] ?? date('Y') + 1;
                        
                        // Also include current year + 1 for future planning
                        $current_year = date('Y');
                        $end_year = max($max_year, $current_year + 1);
                        $start_year = min($min_year, $current_year - 2);
                        
                        for($y = $start_year; $y <= $end_year; $y++): 
                        ?>
                            <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-search"></i> View Summary
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Calendar View -->
        <div class="calendar-container">
            <div class="calendar-header">
                <div class="calendar-title">
                    <i class="fas fa-calendar-alt"></i> <?php echo $current_month_name; ?> <?php echo $selected_year; ?>
                </div>
                <div class="calendar-nav">
                    <a href="?month=<?php echo $selected_month == 1 ? 12 : $selected_month - 1; ?>&year=<?php echo $selected_month == 1 ? $selected_year - 1 : $selected_year; ?>" class="calendar-nav-btn">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                    <a href="?month=<?php echo date('m'); ?>&year=<?php echo date('Y'); ?>" class="calendar-nav-btn">
                        <i class="fas fa-calendar-day"></i> Current
                    </a>
                    <a href="?month=<?php echo $selected_month == 12 ? 1 : $selected_month + 1; ?>&year=<?php echo $selected_month == 12 ? $selected_year + 1 : $selected_year; ?>" class="calendar-nav-btn">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                </div>
            </div>
            
            <div class="calendar-grid">
                <div class="weekday-header">Sun</div>
                <div class="weekday-header">Mon</div>
                <div class="weekday-header">Tue</div>
                <div class="weekday-header">Wed</div>
                <div class="weekday-header">Thu</div>
                <div class="weekday-header">Fri</div>
                <div class="weekday-header">Sat</div>
                
                <?php
                // Get first day of month (0 = Sunday, 1 = Monday, etc.)
                $first_day = date('w', strtotime("$selected_year-$selected_month-01"));
                $today = date('Y-m-d');
                
                // Empty cells for days before month starts
                for($i = 0; $i < $first_day; $i++) {
                    echo '<div class="calendar-day empty"></div>';
                }
                
                // Display each day of the month
                foreach($all_days as $day_num => $day_data):
                    $is_today = ($day_data['date'] == $today);
                    $has_sales_class = $day_data['has_sales'] ? 'has-sales' : '';
                    $today_class = $is_today ? 'today' : '';
                ?>
                    <div class="calendar-day <?php echo $has_sales_class; ?> <?php echo $today_class; ?>" onclick="viewDayDetails('<?php echo $day_data['date']; ?>')">
                        <div class="day-number"><?php echo $day_num; ?></div>
                        <?php if($day_data['has_sales']): ?>
                            <div class="day-sales">
                                <div><i class="fas fa-chart-line"></i> <span class="amount">KES <?php echo number_format($day_data['net_revenue'], 2); ?></span></div>
                                <div><i class="fas fa-receipt"></i> <span class="count"><?php echo $day_data['transaction_count']; ?></span> orders</div>
                            </div>
                        <?php else: ?>
                            <div class="day-sales">
                                <small style="color: #ccc;">No sales</small>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Summary Footer -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="calendar-container">
                    <div class="calendar-header">
                        <div class="calendar-title">
                            <i class="fas fa-chart-bar"></i> Monthly Performance
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="stat-card text-center">
                                <div class="stat-value"><?php echo number_format($month_summary['total_transactions'] ?? 0); ?></div>
                                <div class="stat-label">Total Orders</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card text-center">
                                <?php 
                                $days_without_sales = 0;
                                foreach($all_days as $day) {
                                    if(!$day['has_sales']) $days_without_sales++;
                                }
                                ?>
                                <div class="stat-value"><?php echo number_format($days_without_sales); ?></div>
                                <div class="stat-label">Days with No Sales</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card text-center">
                                <div class="stat-value">KES <?php echo number_format($month_summary['total_discount'] ?? 0, 2); ?></div>
                                <div class="stat-label">Total Discount Given</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daily Sales Details Modal -->
<div id="dayDetailsModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header">
            <h5><i class="fas fa-calendar-day"></i> Sales Details - <span id="modalDate"></span></h5>
            <button class="modal-close" onclick="closeModal('dayDetailsModal')">&times;</button>
        </div>
        <div class="modal-body" id="dayDetailsContent">
            <div class="text-center py-4">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>Loading...</p>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('dayDetailsModal')">Close</button>
        </div>
    </div>
</div>

<script>
function toggleAccordion(collapseId) {
    const element = document.getElementById(collapseId);
    if(element.style.display === 'none') {
        element.style.display = 'block';
    } else {
        element.style.display = 'none';
    }
}

function viewDayDetails(date) {
    console.log("Loading details for date:", date);
    
    const modal = document.getElementById('dayDetailsModal');
    const modalContent = document.getElementById('dayDetailsContent');
    const modalDate = document.getElementById('modalDate');
    
    modal.style.display = 'block';
    document.body.classList.add('modal-open');
    modalDate.innerHTML = date;
    modalContent.innerHTML = `
        <div class="text-center py-4">
            <i class="fas fa-spinner fa-spin fa-2x"></i>
            <p>Loading sales data...</p>
        </div>
    `;
    
    fetch(`get-day-sales.php?date=${date}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log("Received data:", data);
            
            if(data.success && data.sales && data.sales.length > 0) {
                let salesHtml = `<div class="accordion" id="salesAccordion">`;
                
                data.sales.forEach((sale, index) => {
                    const collapseId = `collapse-${sale.id}`;
                    const isFirst = index === 0;
                    
                    // Build items table
                    let itemsHtml = '';
                    if(sale.items && sale.items.length > 0) {
                        itemsHtml = `
                            <table class="items-table">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th class="text-center" style="width: 60px;">Qty</th>
                                        <th class="text-end" style="width: 100px;">Price</th>
                                        <th class="text-end" style="width: 100px;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                        `;
                        sale.items.forEach(item => {
                            itemsHtml += `
                                <tr>
                                    <td>${escapeHtml(item.name)}</td>
                                    <td class="text-center">${item.quantity}</td>
                                    <td class="text-end">KES ${formatNumber(item.price)}</td>
                                    <td class="text-end">KES ${formatNumber(item.subtotal)}</td>
                                </tr>
                            `;
                        });
                        itemsHtml += `
                                </tbody>
                            </table>
                        `;
                    } else {
                        itemsHtml = '<p class="text-muted text-center mt-2" style="font-size: 12px;">No items found</p>';
                    }
                    
                    salesHtml += `
                        <div class="accordion-item">
                            <div class="accordion-header" onclick="toggleAccordion('${collapseId}')">
                                <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px; background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);">
                                    <div>
                                        <strong style="font-size: 14px;"><i class="fas fa-receipt"></i> Invoice: ${escapeHtml(sale.invoice_no)}</strong>
                                        <div style="font-size: 11px; color: #666; margin-top: 4px;">
                                            <i class="fas fa-clock"></i> ${sale.time} &nbsp;|&nbsp;
                                            <i class="fas fa-user"></i> ${escapeHtml(sale.cashier)}
                                        </div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-weight: 700; font-size: 16px; color: #28a745;">KES ${formatNumber(sale.payable)}</div>
                                        <div style="font-size: 11px; color: #666;">${sale.items_count} items</div>
                                    </div>
                                </div>
                            </div>
                            <div id="${collapseId}" class="accordion-collapse" style="display: ${isFirst ? 'block' : 'none'};">
                                <div style="margin-bottom: 15px;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px;">
                                        <span>Subtotal:</span>
                                        <span>KES ${formatNumber(sale.total)}</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; color: #28a745;">
                                        <span>Discount:</span>
                                        <span>- KES ${formatNumber(sale.discount)}</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; font-weight: 600; font-size: 15px; padding-top: 10px; border-top: 1px dashed #e9ecef;">
                                        <span>Total Payable:</span>
                                        <span>KES ${formatNumber(sale.payable)}</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px;">
                                        <span>Amount Paid:</span>
                                        <span>KES ${formatNumber(sale.paid)}</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px;">
                                        <span>Payment Method:</span>
                                        <span>
                                            <span class="badge-payment ${sale.payment_method == 'cash' ? 'badge-cash' : 'badge-mpesa'}">
                                                ${sale.payment_method ? sale.payment_method.toUpperCase() : 'N/A'}
                                            </span>
                                        </span>
                                    </div>
                                </div>
                                <div style="margin-top: 15px;">
                                    <div style="font-weight: 600; margin-bottom: 10px; font-size: 13px;"><i class="fas fa-boxes"></i> Items Sold:</div>
                                    ${itemsHtml}
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                salesHtml += `
                        </div>
                        <div style="margin-top: 20px; padding: 15px; background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%); border-radius: 12px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                <strong>Daily Summary:</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span>Total Transactions:</span>
                                <span><strong>${data.sales.length}</strong></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                <span>Total Revenue (Gross):</span>
                                <span>KES ${formatNumber(data.daily_total)}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 8px; color: #28a745;">
                                <span>Total Discount:</span>
                                <span>- KES ${formatNumber(data.daily_discount)}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 16px; padding-top: 10px; border-top: 2px solid #e9ecef;">
                                <span>Net Revenue:</span>
                                <span>KES ${formatNumber(data.daily_net)}</span>
                            </div>
                        </div>
                    </div>
                `;
                
                modalContent.innerHTML = salesHtml;
            } else {
                modalContent.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-3x mb-3" style="color: #ddd;"></i>
                        <p>No sales recorded on ${date}</p>
                        <small class="text-muted">Try selecting a different date</small>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error("Error fetching sales:", error);
            modalContent.innerHTML = `
                <div class="text-center py-5">
                    <i class="fas fa-exclamation-triangle fa-3x mb-3" style="color: #dc3545;"></i>
                    <p>Error loading sales data</p>
                    <small class="text-muted">Please check your connection and try again</small>
                    <br><br>
                    <button onclick="viewDayDetails('${date}')" class="btn-filter btn-filter-primary" style="margin-top: 10px;">
                        <i class="fas fa-sync-alt"></i> Retry
                    </button>
                </div>
            `;
        });
}

function formatNumber(num) {
    if(!num) return '0.00';
    return parseFloat(num).toLocaleString('en-KE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function escapeHtml(text) {
    if(!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.classList.remove('modal-open');
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) {
        event.target.style.display = 'none';
        document.body.classList.remove('modal-open');
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            if (modal.style.display === 'block') {
                modal.style.display = 'none';
                document.body.classList.remove('modal-open');
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>