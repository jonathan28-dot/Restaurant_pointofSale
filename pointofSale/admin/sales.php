<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Set default timezone
date_default_timezone_set('Africa/Nairobi');

// Get date filters (default to current month)
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$payment_filter = $_GET['payment_filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query for all sales
$where_conditions = [];
$where_conditions[] = "DATE(s.created_at) BETWEEN '$start_date' AND '$end_date'";

if($payment_filter != 'all') {
    $where_conditions[] = "s.payment_method = '$payment_filter'";
}

if($search != '') {
    $search = mysqli_real_escape_string($conn, $search);
    $where_conditions[] = "(s.invoice_no LIKE '%$search%' OR u.name LIKE '%$search%')";
}

$where_clause = implode(" AND ", $where_conditions);

// Get today's sales
$today = date('Y-m-d');
$today_sales = mysqli_query($conn, "SELECT s.*, u.name as cashier_name 
                                     FROM sales s 
                                     JOIN users u ON s.user_id = u.id 
                                     WHERE DATE(s.created_at) = '$today' 
                                     ORDER BY s.created_at DESC");

// Get all sales with filters
$sales = mysqli_query($conn, "SELECT s.*, u.name as cashier_name 
                              FROM sales s 
                              JOIN users u ON s.user_id = u.id 
                              WHERE $where_clause 
                              ORDER BY s.created_at DESC");

// Get today's sales summary
$today_summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    COUNT(*) as total_sales,
    SUM(total) as total_revenue,
    SUM(discount) as total_discount,
    SUM(payable) as net_revenue,
    SUM(CASE WHEN payment_method = 'cash' THEN payable ELSE 0 END) as cash_sales,
    SUM(CASE WHEN payment_method = 'mpesa' THEN payable ELSE 0 END) as mpesa_sales
FROM sales s 
WHERE DATE(s.created_at) = '$today'"));

// Get all sales summary
$summary = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    COUNT(*) as total_sales,
    SUM(total) as total_revenue,
    SUM(discount) as total_discount,
    SUM(payable) as net_revenue,
    SUM(CASE WHEN payment_method = 'cash' THEN payable ELSE 0 END) as cash_sales,
    SUM(CASE WHEN payment_method = 'mpesa' THEN payable ELSE 0 END) as mpesa_sales
FROM sales s 
WHERE DATE(s.created_at) BETWEEN '$start_date' AND '$end_date'"));

include '../includes/header.php';
include 'sidebar.php';
?>

<style>
/* Sales Page Styles */
.sales-stats {
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 16px;
    padding: 5px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: transform 0.3s, box-shadow 0.3s;
    height: 100%;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

.stat-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 15px;
}

.stat-icon i {
    font-size: 18px;
    color: white;
}

.stat-value {
    font-size: 16px;
    font-weight: 700;
    margin: 10px 0 5px;
    color: #333;
}

.stat-label {
    color: #666;
    margin: 0;
    font-size: 12px;
    font-weight: 500;
}

/* Section Headers */
.section-header {
    margin: 30px 0 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.section-header h3 {
    font-size: 18px;
    font-weight: 700;
    color: #333;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.section-header h3 i {
    color: #d35400;
}

/* Quick Stats Row */
.quick-stats {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.quick-stat {
    flex: 1;
    background: white;
    border-radius: 12px;
    padding: 12px 15px;
    text-align: center;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    border: 1px solid #e9ecef;
}

.quick-stat-value {
    font-size: 14px;
    font-weight: 700;
    color: #d35400;
}

.quick-stat-label {
    font-size: 10px;
    color: #666;
    margin-top: 5px;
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
}

.filter-group {
    flex: 1;
    min-width: 150px;
}

.filter-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 12px;
    color: #333;
}

.filter-group input,
.filter-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e1e5e9;
    border-radius: 10px;
    font-size: 13px;
    transition: all 0.2s;
}

.filter-group input:focus,
.filter-group select:focus {
    outline: none;
    border-color: #d35400;
    box-shadow: 0 0 0 3px rgba(211,84,0,0.1);
}

.filter-buttons {
    display: flex;
    gap: 10px;
}

.btn-filter {
    padding: 10px 20px;
    border-radius: 10px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
    font-size: 13px;
}

.btn-filter-primary {
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    color: white;
}

.btn-filter-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(211,84,0,0.4);
}

.btn-filter-secondary {
    background: #6c757d;
    color: white;
}

.btn-filter-secondary:hover {
    background: #5a6268;
}

/* Sales Table */
.sales-table-container {
    max-height: 550px;
    overflow-y: auto;
    overflow-x: auto;
    border-radius: 16px;
    border: 1px solid #e9ecef;
    background: white;
}

.sales-table {
    width: 100%;
    min-width: 1000px;
    border-collapse: collapse;
}

.sales-table thead {
    position: sticky;
    top: 0;
    background: #f8f9fa;
    z-index: 10;
}

.sales-table thead th {
    padding: 14px 16px;
    text-align: left;
    font-weight: 600;
    font-size: 12px;
    color: #495057;
    border-bottom: 2px solid #dee2e6;
    background: #f8f9fa;
    white-space: nowrap;
}

.sales-table tbody td {
    padding: 12px 16px;
    border-bottom: 1px solid #e9ecef;
    font-size: 13px;
    vertical-align: middle;
}

.sales-table tbody tr:hover {
    background: #f8f9fa;
    cursor: pointer;
}

/* Badge Styles */
.badge-payment {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
    display: inline-block;
}

.badge-cash {
    background: #28a745;
    color: white;
}

.badge-mpesa {
    background: #17a2b8;
    color: white;
}

.text-end {
    text-align: right;
}

.text-success {
    color: #28a745;
}

/* Responsive */
@media (max-width: 768px) {
    .filter-form {
        flex-direction: column;
    }
    
    .filter-group {
        width: 100%;
    }
    
    .filter-buttons {
        width: 100%;
    }
    
    .btn-filter {
        flex: 1;
        text-align: center;
    }
    
    .stat-value {
        font-size: 18px;
    }
    
    .quick-stats {
        flex-direction: column;
    }
    
    .section-header {
        flex-direction: column;
        align-items: flex-start;
    }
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

.btn-print {
    background: #6c757d;
    color: white;
}

.btn-print:hover {
    background: #5a6268;
}

.btn-secondary-custom {
    background: #6c757d;
    color: white;
}

.btn-secondary-custom:hover {
    background: #5a6268;
}

/* Sale Details */
.sale-details {
    padding: 10px;
}

.sale-info {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 12px;
    margin-bottom: 20px;
}

.sale-info-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #e9ecef;
}

.sale-info-row:last-child {
    border-bottom: none;
}

.sale-info-label {
    font-weight: 600;
    color: #555;
}

.sale-info-value {
    color: #333;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
}

.items-table th {
    background: #f8f9fa;
    padding: 10px;
    text-align: left;
    font-size: 12px;
    font-weight: 600;
}

.items-table td {
    padding: 8px 10px;
    border-bottom: 1px solid #e9ecef;
    font-size: 12px;
}

.text-center {
    text-align: center;
}

body.modal-open .top-header,
body.modal-open .admin-sidebar,
body.modal-open .with-sidebar {
    filter: blur(4px);
    opacity: 0.5;
    pointer-events: none;
    transition: all 0.3s ease;
}

body.modal-open {
    overflow: hidden;
}
</style>

<div class="with-sidebar">
    <div class="container-fluid">
        <!-- Page Title -->
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="fas fa-chart-line"></i> Sales Report</h2>
                <p class="text-muted">View and manage all sales transactions</p>
            </div>
        </div>
        
        <!-- Today's Sales Section -->
        <div class="section-header">
            <h3><i class="fas fa-calendar-day"></i> Today's Sales - <?php echo date('F j, Y'); ?></h3>
            <div class="quick-stats">
                <div class="quick-stat">
                    <div class="quick-stat-value"><?php echo number_format($today_summary['total_sales'] ?? 0); ?></div>
                    <div class="quick-stat-label">Transactions</div>
                </div>
                <div class="quick-stat">
                    <div class="quick-stat-value">KES <?php echo number_format($today_summary['total_revenue'] ?? 0, 2); ?></div>
                    <div class="quick-stat-label">Revenue</div>
                </div>
                <div class="quick-stat">
                    <div class="quick-stat-value">KES <?php echo number_format($today_summary['net_revenue'] ?? 0, 2); ?></div>
                    <div class="quick-stat-label">Net Revenue</div>
                </div>
            </div>
        </div>
        
        <div class="sales-table-container">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Cashier</th>
                        <th>Time</th>
                        <th>Total</th>
                        <th>Discount</th>
                        <th>Payable</th>
                        <th>Paid</th>
                        <th>Payment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($today_sales) > 0): ?>
                        <?php while($sale = mysqli_fetch_assoc($today_sales)): ?>
                            <tr onclick="viewSaleDetails(<?php echo $sale['id']; ?>)" style="cursor: pointer;">
                                <td><strong><?php echo $sale['invoice_no']; ?></strong></td>
                                <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                                <td><?php echo date('H:i:s', strtotime($sale['created_at'])); ?></td>
                                <td class="text-end">KES <?php echo number_format($sale['total'], 2); ?></td>
                                <td class="text-end text-success">KES <?php echo number_format($sale['discount'], 2); ?></td>
                                <td class="text-end"><strong>KES <?php echo number_format($sale['payable'], 2); ?></strong></td>
                                <td class="text-end">KES <?php echo number_format($sale['paid'], 2); ?></td>
                                <td>
                                    <span class="badge-payment <?php echo $sale['payment_method'] == 'cash' ? 'badge-cash' : 'badge-mpesa'; ?>">
                                        <i class="fas <?php echo $sale['payment_method'] == 'cash' ? 'fa-money-bill' : 'fa-mobile-alt'; ?>"></i>
                                        <?php echo ucfirst($sale['payment_method']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-shopping-cart fa-2x mb-2" style="color: #ddd;"></i>
                                <p class="mb-0">No sales recorded today</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <?php if(mysqli_num_rows($today_sales) > 0): ?>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: 600;">
                        <td colspan="3" class="text-end">Today's Totals:</td>
                        <td class="text-end">KES <?php echo number_format($today_summary['total_revenue'] ?? 0, 2); ?></td>
                        <td class="text-end">KES <?php echo number_format($today_summary['total_discount'] ?? 0, 2); ?></td>
                        <td class="text-end">KES <?php echo number_format($today_summary['net_revenue'] ?? 0, 2); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
        
        <!-- All Sales Section -->
        <div class="section-header">
            <h3><i class="fas fa-history"></i> All Sales History</h3>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row sales-stats">
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stat-value"><?php echo number_format($summary['total_sales'] ?? 0); ?></div>
                    <div class="stat-label">Total Transactions</div>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-gift"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($summary['total_discount'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Discount</div>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($summary['net_revenue'] ?? 0, 2); ?></div>
                    <div class="stat-label">Net Revenue</div>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #28a745;">
                        <i class="fas fa-money-bill"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($summary['cash_sales'] ?? 0, 2); ?></div>
                    <div class="stat-label">Cash Sales</div>
                </div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #17a2b8;">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <div class="stat-value">KES <?php echo number_format($summary['mpesa_sales'] ?? 0, 2); ?></div>
                    <div class="stat-label">M-Pesa Sales</div>
                </div>
            </div>
        </div>
        
        
        
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar-alt"></i> End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-credit-card"></i> Payment Method</label>
                    <select name="payment_filter">
                        <option value="all" <?php echo $payment_filter == 'all' ? 'selected' : ''; ?>>All Payments</option>
                        <option value="cash" <?php echo $payment_filter == 'cash' ? 'selected' : ''; ?>>Cash</option>
                        <option value="mpesa" <?php echo $payment_filter == 'mpesa' ? 'selected' : ''; ?>>M-Pesa</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-search"></i> Search</label>
                    <input type="text" name="search" placeholder="Invoice # or Cashier..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="btn-filter btn-filter-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="sales.php" class="btn-filter btn-filter-secondary">
                        <i class="fas fa-sync-alt"></i> Reset
                    </a>
                </div>
            </form>
        </div>
        
        <!-- All Sales Table -->
        <div class="sales-table-container">
            <table class="sales-table">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Cashier</th>
                        <th>Date & Time</th>
                        <th>Total</th>
                        <th>Discount</th>
                        <th>Payable</th>
                        <th>Paid</th>
                        <th>Payment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($sales) > 0): ?>
                        <?php while($sale = mysqli_fetch_assoc($sales)): ?>
                            <tr onclick="viewSaleDetails(<?php echo $sale['id']; ?>)" style="cursor: pointer;">
                                <td><strong><?php echo $sale['invoice_no']; ?></strong></td>
                                <td><?php echo htmlspecialchars($sale['cashier_name']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($sale['created_at'])); ?></td>
                                <td class="text-end">KES <?php echo number_format($sale['total'], 2); ?></td>
                                <td class="text-end text-success">KES <?php echo number_format($sale['discount'], 2); ?></td>
                                <td class="text-end"><strong>KES <?php echo number_format($sale['payable'], 2); ?></strong></td>
                                <td class="text-end">KES <?php echo number_format($sale['paid'], 2); ?></td>
                                <td>
                                    <span class="badge-payment <?php echo $sale['payment_method'] == 'cash' ? 'badge-cash' : 'badge-mpesa'; ?>">
                                        <i class="fas <?php echo $sale['payment_method'] == 'cash' ? 'fa-money-bill' : 'fa-mobile-alt'; ?>"></i>
                                        <?php echo ucfirst($sale['payment_method']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="fas fa-receipt fa-3x mb-3" style="color: #ddd;"></i>
                                <p class="mb-0">No sales found for the selected period</p>
                                <small class="text-muted">Try changing your filter criteria</small>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <?php if(mysqli_num_rows($sales) > 0): ?>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: 600;">
                        <td colspan="3" class="text-end">Totals:</td>
                        <td class="text-end">KES <?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></td>
                        <td class="text-end">KES <?php echo number_format($summary['total_discount'] ?? 0, 2); ?></td>
                        <td class="text-end">KES <?php echo number_format($summary['net_revenue'] ?? 0, 2); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
        
        <!-- Export Section -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="filter-section">
                    <div class="section-header" style="margin: 0 0 15px 0;">
                        <h3><i class="fas fa-download"></i> Export Reports</h3>
                    </div>
                    <div class="filter-form" style="justify-content: flex-start;">
                        <a href="export-sales.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&payment_filter=<?php echo $payment_filter; ?>&format=excel" class="btn-filter btn-filter-primary" style="text-decoration: none;">
                            <i class="fas fa-file-excel"></i> Export to Excel
                        </a>
                        <a href="export-sales.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&payment_filter=<?php echo $payment_filter; ?>&format=pdf" class="btn-filter btn-filter-primary" style="text-decoration: none;">
                            <i class="fas fa-file-pdf"></i> Export to PDF
                        </a>
                        <a href="sales-summary.php" class="btn-filter btn-filter-primary" style="text-decoration: none; font-size: 17px;">
                            <i class="fas fa-calendar-alt"></i> View Monthly Summary
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sale Details Modal -->
<div id="saleDetailsModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header">
            <h5><i class="fas fa-receipt"></i> Sale Details</h5>
            <button class="modal-close" onclick="closeModal('saleDetailsModal')">&times;</button>
        </div>
        <div class="modal-body" id="saleDetailsContent">
            <div class="text-center py-4">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>Loading...</p>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-custom btn-print" onclick="printReceipt()">
                <i class="fas fa-print"></i> Print Receipt
            </button>
            <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('saleDetailsModal')">Close</button>
        </div>
    </div>
</div>

<script>
function viewSaleDetails(saleId) {
    document.getElementById('saleDetailsModal').style.display = 'block';
    document.body.classList.add('modal-open');
    
    fetch(`get-sale-details.php?id=${saleId}`)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                const sale = data.sale;
                const items = data.items;
                
                let itemsHtml = '';
                items.forEach(item => {
                    itemsHtml += `
                        <tr>
                            <td>${escapeHtml(item.name)}</td>
                            <td class="text-center">${item.quantity}</td>
                            <td class="text-end">KES ${formatNumber(item.price)}</td>
                            <td class="text-end">KES ${formatNumber(item.price * item.quantity)}</td>
                        </tr>
                    `;
                });
                
                document.getElementById('saleDetailsContent').innerHTML = `
                    <div class="sale-details">
                        <div class="sale-info">
                            <div class="sale-info-row">
                                <span class="sale-info-label">Invoice Number:</span>
                                <span class="sale-info-value"><strong>${escapeHtml(sale.invoice_no)}</strong></span>
                            </div>
                            <div class="sale-info-row">
                                <span class="sale-info-label">Cashier:</span>
                                <span class="sale-info-value">${escapeHtml(sale.cashier_name)}</span>
                            </div>
                            <div class="sale-info-row">
                                <span class="sale-info-label">Date & Time:</span>
                                <span class="sale-info-value">${sale.created_at}</span>
                            </div>
                            <div class="sale-info-row">
                                <span class="sale-info-label">Payment Method:</span>
                                <span class="sale-info-value">
                                    <span class="badge-payment ${sale.payment_method == 'cash' ? 'badge-cash' : 'badge-mpesa'}">
                                        ${sale.payment_method.toUpperCase()}
                                    </span>
                                </span>
                            </div>
                        </div>
                        
                        <h6 class="mb-3"><i class="fas fa-boxes"></i> Items Sold</h6>
                        <div class="table-responsive">
                            <table class="items-table">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${itemsHtml}
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                        <td class="text-end"><strong>KES ${formatNumber(sale.total)}</strong></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end">Discount:</td>
                                        <td class="text-end text-success">- KES ${formatNumber(sale.discount)}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Payable:</strong></td>
                                        <td class="text-end"><strong>KES ${formatNumber(sale.payable)}</strong></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end">Amount Paid:</td>
                                        <td class="text-end">KES ${formatNumber(sale.paid)}</td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end">Balance:</td>
                                        <td class="text-end">KES ${formatNumber(sale.balance)}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                `;
            } else {
                document.getElementById('saleDetailsContent').innerHTML = `
                    <div class="text-center py-4">
                        <i class="fas fa-exclamation-triangle fa-3x mb-3" style="color: #dc3545;"></i>
                        <p>Error loading sale details</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            document.getElementById('saleDetailsContent').innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-exclamation-triangle fa-3x mb-3" style="color: #dc3545;"></i>
                    <p>Error loading sale details</p>
                </div>
            `;
        });
}

function printReceipt() {
    const receiptContent = document.getElementById('saleDetailsContent').innerHTML;
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Receipt</title>
            <style>
                body { font-family: monospace; padding: 20px; margin: 0; }
                .receipt { max-width: 300px; margin: 0 auto; }
                .text-center { text-align: center; }
                .text-end { text-align: right; }
                table { width: 100%; border-collapse: collapse; }
                td, th { padding: 5px; }
                hr { margin: 10px 0; }
                .badge-payment { padding: 2px 6px; border-radius: 4px; font-size: 10px; }
                .badge-cash { background: #28a745; color: white; }
                .badge-mpesa { background: #17a2b8; color: white; }
            </style>
        </head>
        <body>
            <div class="receipt">
                ${receiptContent}
            </div>
            <script>
                window.print();
                window.onafterprint = function() { window.close(); };
            <\/script>
        </body>
        </html>
    `);
    printWindow.document.close();
}

function formatNumber(num) {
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