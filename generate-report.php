<?php
require_once 'config/db.php';
if(!isLoggedIn()) redirect('login.php');

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$type = $_GET['type'] ?? 'daily';
$date = $_GET['date'] ?? date('Y-m-d');
$month = $_GET['month'] ?? date('Y-m');
$download = isset($_GET['download']);

// Get report data based on type
if($type == 'daily') {
    $report_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
        DATE(created_at) as date,
        COUNT(*) as total_transactions,
        SUM(total) as total_revenue,
        SUM(discount) as total_discount,
        SUM(payable) as net_revenue,
        SUM(CASE WHEN payment_method = 'cash' THEN payable ELSE 0 END) as cash_sales,
        SUM(CASE WHEN payment_method = 'mpesa' THEN payable ELSE 0 END) as mpesa_sales
        FROM sales 
        WHERE user_id = $user_id AND DATE(created_at) = '$date'
        GROUP BY DATE(created_at)"));
    
    $items = mysqli_query($conn, "SELECT s.id as sale_id, s.invoice_no, s.created_at, s.total, s.discount, s.payable, s.paid, s.balance, s.payment_method, 
                                         si.product_id, si.quantity, si.price, p.name as product_name
                                  FROM sales s 
                                  JOIN sale_items si ON s.id = si.sale_id
                                  JOIN products p ON si.product_id = p.id
                                  WHERE s.user_id = $user_id AND DATE(s.created_at) = '$date'
                                  ORDER BY s.created_at DESC");
    
    $title = "Daily Sales Report - " . date('F j, Y', strtotime($date));
} else {
    $report_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as total_transactions,
        SUM(total) as total_revenue,
        SUM(discount) as total_discount,
        SUM(payable) as net_revenue,
        SUM(CASE WHEN payment_method = 'cash' THEN payable ELSE 0 END) as cash_sales,
        SUM(CASE WHEN payment_method = 'mpesa' THEN payable ELSE 0 END) as mpesa_sales
        FROM sales 
        WHERE user_id = $user_id AND DATE_FORMAT(created_at, '%Y-%m') = '$month'
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')"));
    
    $items = mysqli_query($conn, "SELECT s.id as sale_id, s.invoice_no, s.created_at, s.total, s.discount, s.payable, s.paid, s.balance, s.payment_method, 
                                         si.product_id, si.quantity, si.price, p.name as product_name
                                  FROM sales s 
                                  JOIN sale_items si ON s.id = si.sale_id
                                  JOIN products p ON si.product_id = p.id
                                  WHERE s.user_id = $user_id AND DATE_FORMAT(s.created_at, '%Y-%m') = '$month'
                                  ORDER BY s.created_at DESC");
    
    $title = "Monthly Sales Report - " . date('F Y', strtotime($month . '-01'));
}

// If download is requested, generate report
if($download) {
    generateReport($title, $report_data, $items, $type, $date, $month);
    exit();
}

include 'includes/header.php';
?>

<style>
/* Report Page Styles - Restaurant Theme */
:root {
    --primary: #e67e22;
    --primary-dark: #d35400;
    --primary-light: #fdf2e9;
    --success: #27ae60;
    --danger: #e74c3c;
    --warning: #f59e0b;
    --dark: #2c3e50;
    --gray: #7f8c8d;
    --light: #fdfbf7;
    --border: #e8e8e8;
}

.report-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 24px;
}

.report-header {
    background: white;
    border-radius: 20px;
    padding: 24px;
    margin-bottom: 24px;
    border: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.report-header h2 {
    font-size: 24px;
    font-weight: 700;
    color: var(--dark);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.report-header h2 i {
    color: var(--primary);
}

.back-button {
    background: var(--light);
    border: none;
    padding: 10px 20px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--gray);
    text-decoration: none;
}

.back-button:hover {
    background: var(--border);
    transform: translateX(-3px);
}

.download-button {
    background: linear-gradient(135deg, var(--success), #219a52);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.download-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
}

/* Summary Cards */
.summary-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.summary-card {
    background: white;
    border-radius: 20px;
    padding: 20px;
    border: 1px solid var(--border);
    transition: all 0.3s;
}

.summary-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.05);
}

.summary-icon {
    width: 38px;
    height: 38px;
    background: var(--primary-light);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
}

.summary-icon i {
    font-size: 20px;
    color: var(--primary);
}

.summary-value {
    font-size: 18px;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 5px;
}

.summary-label {
    font-size: 13px;
    color: var(--gray);
}

/* Table Styles */
.table-container {
    background: white;
    border-radius: 20px;
    border: 1px solid var(--border);
    overflow: hidden;
    margin-bottom: 24px;
}

.table-header {
    padding: 20px 24px;
    border-bottom: 1px solid var(--border);
    background: var(--light);
}

.table-header h3 {
    font-size: 18px;
    font-weight: 600;
    color: var(--dark);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.table-header h3 i {
    color: var(--primary);
}

.table-responsive {
    overflow-x: auto;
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
    color: var(--gray);
    background: var(--light);
    border-bottom: 1px solid var(--border);
}

.report-table td {
    padding: 12px 16px;
    font-size: 13px;
    color: var(--dark);
    border-bottom: 1px solid var(--border);
}

.report-table tr:hover {
    background: var(--light);
}

/* Items Table */
.items-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.items-table th {
    padding: 8px 12px;
    text-align: left;
    font-size: 11px;
    background: #f3f4f6;
    color: var(--gray);
}

.items-table td {
    padding: 8px 12px;
    font-size: 11px;
    border-bottom: 1px solid var(--border);
}

/* Badge */
.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
}

.badge-cash {
    background: #d1fae5;
    color: var(--success);
}

.badge-mpesa {
    background: #fef3c7;
    color: var(--warning);
}

/* Details Summary */
details summary {
    cursor: pointer;
    color: var(--primary);
    font-weight: 500;
}

details summary:hover {
    color: var(--primary-dark);
}

/* View Receipt Button */
.btn-view-receipt {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
    border: none;
    padding: 5px 12px;
    border-radius: 8px;
    font-size: 11px;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    text-decoration: none;
}

.btn-view-receipt:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
}

/* Receipt Modal */
.receipt-modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    backdrop-filter: blur(8px);
    z-index: 10000;
    justify-content: center;
    align-items: center;
}

.receipt-modal-content {
    background: white;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    border-radius: 24px;
    overflow: hidden;
    animation: modalSlideIn 0.2s ease-out;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.receipt-modal-header {
    padding: 20px;
    background: linear-gradient(135deg, #e67e22, #d35400);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.receipt-modal-header h4 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.receipt-modal-close {
    background: rgba(255,255,255,0.2);
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 20px;
    color: white;
}

.receipt-modal-body {
    padding: 20px;
    max-height: 70vh;
    overflow-y: auto;
}

.receipt-content {
    font-family: 'Courier New', monospace;
    font-size: 12px;
    line-height: 1.5;
}

.receipt-line {
    margin-bottom: 5px;
}

.receipt-divider {
    border-top: 1px dashed #ccc;
    margin: 10px 0;
}

/* Responsive */
@media (max-width: 768px) {
    .report-container {
        padding: 16px;
    }
    
    .report-header {
        flex-direction: column;
        text-align: center;
    }
    
    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .summary-value {
        font-size: 20px;
    }
}
</style>

<div class="report-container">
    <div class="report-header">
        <h2>
            <i class="fas fa-file-alt"></i>
            <?php echo $title; ?>
        </h2>
        <div style="display: flex; gap: 12px;">
            <a href="profile.php?tab=reports" class="back-button">
                <i class="fas fa-arrow-left"></i> Back to Reports
            </a>
            <a href="?type=<?php echo $type; ?>&<?php echo $type == 'daily' ? 'date=' . $date : 'month=' . $month; ?>&download=pdf" class="download-button">
                <i class="fas fa-download"></i> Download Report
            </a>
        </div>
    </div>

    <?php if($report_data && $report_data['total_transactions'] > 0): ?>
        <!-- Summary Cards -->
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="summary-value"><?php echo number_format($report_data['total_transactions']); ?></div>
                <div class="summary-label">Total Orders</div>
            </div>
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="summary-value">KES <?php echo number_format($report_data['total_revenue'], 2); ?></div>
                <div class="summary-label">Total Revenue</div>
            </div>
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-gift"></i>
                </div>
                <div class="summary-value">KES <?php echo number_format($report_data['total_discount'], 2); ?></div>
                <div class="summary-label">Total Discount</div>
            </div>
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="summary-value">KES <?php echo number_format($report_data['net_revenue'], 2); ?></div>
                <div class="summary-label">Net Revenue</div>
            </div>
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-money-bill"></i>
                </div>
                <div class="summary-value">KES <?php echo number_format($report_data['cash_sales'] ?? 0, 2); ?></div>
                <div class="summary-label">Cash Sales</div>
            </div>
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <div class="summary-value">KES <?php echo number_format($report_data['mpesa_sales'] ?? 0, 2); ?></div>
                <div class="summary-label">M-Pesa Sales</div>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="table-container">
            <div class="table-header">
                <h3><i class="fas fa-receipt"></i> Order Details</h3>
            </div>
            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Date & Time</th>
                            <th>Total</th>
                            <th>Discount</th>
                            <th>Payable</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Payment</th>
                            <th>Items</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        mysqli_data_seek($items, 0);
                        $items_by_invoice = [];
                        while($item = mysqli_fetch_assoc($items)) {
                            $items_by_invoice[$item['invoice_no']][] = $item;
                        }
                        
                        foreach($items_by_invoice as $invoice_no => $invoice_items):
                            $sale = $invoice_items[0];
                        ?>
                        <tr>
                            <td><strong><?php echo $invoice_no; ?></strong></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($sale['created_at'])); ?></td>
                            <td>KES <?php echo number_format($sale['total'], 2); ?></td>
                            <td>KES <?php echo number_format($sale['discount'], 2); ?></td>
                            <td><strong>KES <?php echo number_format($sale['payable'], 2); ?></strong></td>
                            <td>KES <?php echo number_format($sale['paid'], 2); ?></td>
                            <td>KES <?php echo number_format($sale['balance'], 2); ?></td>
                            <td>
                                <span class="badge <?php echo $sale['payment_method'] == 'cash' ? 'badge-cash' : 'badge-mpesa'; ?>">
                                    <i class="fas <?php echo $sale['payment_method'] == 'cash' ? 'fa-money-bill' : 'fa-mobile-alt'; ?>"></i>
                                    <?php echo ucfirst($sale['payment_method']); ?>
                                </span>
                            </td>
                            <td>
                                <details>
                                    <summary>
                                        <i class="fas fa-list"></i> <?php echo count($invoice_items); ?> item(s)
                                    </summary>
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
                                            <?php foreach($invoice_items as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                                <td class="text-end">KES <?php echo number_format($item['price'], 2); ?></td>
                                                <td class="text-end">KES <?php echo number_format($item['quantity'] * $item['price'], 2); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </details>
                            </td>
                            <td>
                                <button class="btn-view-receipt" onclick="viewReceipt(<?php echo $sale['sale_id']; ?>)">
                                    <i class="fas fa-eye"></i> View Receipt
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Footer -->
        <div style="text-align: center; padding: 20px; color: var(--gray); font-size: 12px;">
            <p><i class="far fa-calendar-alt"></i> Generated on <?php echo date('F j, Y g:i A'); ?></p>
            <p>© <?php echo date('Y'); ?> Restaurant Manager - Sales Report</p>
        </div>
        
    <?php else: ?>
        <div class="table-container">
            <div class="table-header">
                <h3><i class="fas fa-info-circle"></i> No Data Available</h3>
            </div>
            <div style="padding: 60px 20px; text-align: center;">
                <i class="fas fa-chart-line" style="font-size: 64px; color: #e5e7eb; margin-bottom: 16px;"></i>
                <h4 style="color: var(--gray);">No sales data found for this period</h4>
                <p style="color: #9ca3af; margin-top: 8px;">There are no transactions to display for the selected <?php echo $type; ?> report.</p>
                <a href="profile.php?tab=reports" class="back-button" style="display: inline-block; margin-top: 20px;">
                    <i class="fas fa-arrow-left"></i> Back to Reports
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Receipt Modal -->
<div id="receiptModal" class="receipt-modal-overlay">
    <div class="receipt-modal-content">
        <div class="receipt-modal-header">
            <h4><i class="fas fa-receipt"></i> Order Receipt</h4>
            <button class="receipt-modal-close" onclick="closeReceiptModal()">&times;</button>
        </div>
        <div class="receipt-modal-body" id="receiptModalBody">
            <div class="text-center py-4">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>Loading receipt...</p>
            </div>
        </div>
    </div>
</div>

<script>
function viewReceipt(saleId) {
    const modal = document.getElementById('receiptModal');
    const modalBody = document.getElementById('receiptModalBody');
    
    modal.style.display = 'flex';
    document.body.classList.add('modal-open');
    
    // Fetch receipt data
    fetch('get-receipt-data.php?sale_id=' + saleId)
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                let receiptHtml = `
                    <div class="receipt-content">
                        <div style="text-align: center;">
                            <h3 style="color: #e67e22; margin-bottom: 5px;">🍽️ LA CASSEROLE</h3>
                            <p style="font-size: 10px; color: #7f8c8d;">FINE DINING</p>
                            <p style="font-size: 9px; color: #7f8c8d;">123 Gourmet Street, Nairobi</p>
                            <div class="receipt-divider"></div>
                        </div>
                        
                        <div class="receipt-line">
                            <strong>Order #:</strong> ${data.sale.invoice_no}
                        </div>
                        <div class="receipt-line">
                            <strong>Cashier:</strong> ${data.sale.cashier}
                        </div>
                        <div class="receipt-line">
                            <strong>Date:</strong> ${data.sale.created_at}
                        </div>
                        
                        <div class="receipt-divider"></div>
                        
                        <table style="width: 100%; font-size: 11px;">
                            <thead>
                                <tr><th>Item</th><th>Qty</th><th>Amount</th></tr>
                            </thead>
                            <tbody>`;
                
                data.items.forEach(item => {
                    receiptHtml += `
                        <tr>
                            <td>${item.name}</td>
                            <td style="text-align: center;">${item.quantity}</td>
                            <td style="text-align: right;">KES ${parseFloat(item.price * item.quantity).toLocaleString('en-KE', {minimumFractionDigits: 2})}</td>
                        </tr>`;
                });
                
                receiptHtml += `
                            </tbody>
                        </table>
                        
                        <div class="receipt-divider"></div>
                        
                        <div class="receipt-line">
                            <strong>Subtotal:</strong> <span style="float: right;">KES ${parseFloat(data.sale.total).toLocaleString('en-KE', {minimumFractionDigits: 2})}</span>
                        </div>`;
                
                if(data.sale.discount > 0) {
                    receiptHtml += `
                        <div class="receipt-line" style="color: #27ae60;">
                            <strong>Discount:</strong> <span style="float: right;">- KES ${parseFloat(data.sale.discount).toLocaleString('en-KE', {minimumFractionDigits: 2})}</span>
                        </div>`;
                }
                
                receiptHtml += `
                        <div class="receipt-line" style="font-size: 14px; font-weight: bold; margin-top: 10px; padding-top: 10px; border-top: 2px solid #e67e22;">
                            <strong>TOTAL TO PAY:</strong> <span style="float: right;">KES ${parseFloat(data.sale.payable).toLocaleString('en-KE', {minimumFractionDigits: 2})}</span>
                        </div>
                        
                        <div class="receipt-divider"></div>
                        
                        <div style="text-align: center; margin-top: 15px;">
                            <p style="font-size: 10px;">Pay with M-Pesa Till: <strong>123456</strong></p>
                            <p style="font-size: 9px;">Thank you for dining with us!</p>
                        </div>
                    </div>
                `;
                
                modalBody.innerHTML = receiptHtml;
            } else {
                modalBody.innerHTML = `
                    <div class="text-center py-4">
                        <i class="fas fa-exclamation-triangle fa-2x mb-2" style="color: #e74c3c;"></i>
                        <p>Error loading receipt</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            modalBody.innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-exclamation-triangle fa-2x mb-2" style="color: #e74c3c;"></i>
                    <p>Error loading receipt</p>
                </div>
            `;
        });
}

function closeReceiptModal() {
    document.getElementById('receiptModal').style.display = 'none';
    document.body.classList.remove('modal-open');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('receiptModal');
    if (event.target === modal) {
        closeReceiptModal();
    }
}

// Close with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeReceiptModal();
    }
});
</script>

<?php include 'includes/footer.php'; ?>

<?php
// Report Generation Function for Download
function generateReport($title, $report_data, $items, $type, $date, $month) {
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $title) . '.html"');
    
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>' . $title . '</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 40px;
                color: #333;
            }
            .header {
                text-align: center;
                margin-bottom: 30px;
                border-bottom: 2px solid #e67e22;
                padding-bottom: 20px;
            }
            .header h1 {
                color: #e67e22;
                margin: 0;
                font-size: 24px;
            }
            .header p {
                color: #666;
                margin: 5px 0 0;
            }
            .summary-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 20px;
                margin-bottom: 30px;
            }
            .summary-card {
                border: 1px solid #ddd;
                border-radius: 10px;
                padding: 15px;
                text-align: center;
            }
            .summary-value {
                font-size: 24px;
                font-weight: bold;
                color: #e67e22;
                margin: 10px 0;
            }
            .summary-label {
                color: #666;
                font-size: 12px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 30px;
            }
            th, td {
                border: 1px solid #ddd;
                padding: 10px;
                text-align: left;
                font-size: 12px;
            }
            th {
                background: #f5f5f5;
                font-weight: bold;
            }
            .text-center {
                text-align: center;
            }
            .text-end {
                text-align: right;
            }
            .footer {
                text-align: center;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #ddd;
                font-size: 10px;
                color: #999;
            }
            .badge {
                display: inline-block;
                padding: 2px 8px;
                border-radius: 4px;
                font-size: 10px;
            }
            .badge-cash { background: #d1fae5; color: #27ae60; }
            .badge-mpesa { background: #fef3c7; color: #f59e0b; }
            details summary {
                cursor: pointer;
                color: #e67e22;
            }
            .items-table {
                width: 90%;
                margin: 10px auto;
                border-collapse: collapse;
            }
            .items-table th, .items-table td {
                padding: 5px;
                font-size: 10px;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Restaurant Manager</h1>
            <p>' . $title . '</p>
            <p>Generated on: ' . date('F j, Y g:i A') . '</p>
        </div>';
        
        if($report_data && $report_data['total_transactions'] > 0):
            echo '
        <div class="summary-grid">
            <div class="summary-card">
                <div>📊</div>
                <div class="summary-value">' . number_format($report_data['total_transactions']) . '</div>
                <div class="summary-label">Total Orders</div>
            </div>
            <div class="summary-card">
                <div>💰</div>
                <div class="summary-value">KES ' . number_format($report_data['total_revenue'], 2) . '</div>
                <div class="summary-label">Total Revenue</div>
            </div>
            <div class="summary-card">
                <div>🎁</div>
                <div class="summary-value">KES ' . number_format($report_data['total_discount'], 2) . '</div>
                <div class="summary-label">Total Discount</div>
            </div>
            <div class="summary-card">
                <div>💵</div>
                <div class="summary-value">KES ' . number_format($report_data['net_revenue'], 2) . '</div>
                <div class="summary-label">Net Revenue</div>
            </div>
            <div class="summary-card">
                <div>💳</div>
                <div class="summary-value">KES ' . number_format($report_data['cash_sales'] ?? 0, 2) . '</div>
                <div class="summary-label">Cash Sales</div>
            </div>
            <div class="summary-card">
                <div>📱</div>
                <div class="summary-value">KES ' . number_format($report_data['mpesa_sales'] ?? 0, 2) . '</div>
                <div class="summary-label">M-Pesa Sales</div>
            </div>
        </div>';
        
        // Group items by invoice
        mysqli_data_seek($items, 0);
        $items_by_invoice = [];
        while($item = mysqli_fetch_assoc($items)) {
            $items_by_invoice[$item['invoice_no']][] = $item;
        }
        
        echo '<h3>Order Details</h3>
        <table>
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Date & Time</th>
                    <th>Total</th>
                    <th>Discount</th>
                    <th>Payable</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Payment</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach($items_by_invoice as $invoice_no => $invoice_items):
            $sale = $invoice_items[0];
            echo '<tr>
                <td>' . $invoice_no . '</td>
                <td>' . date('Y-m-d H:i', strtotime($sale['created_at'])) . '</td>
                <td>KES ' . number_format($sale['total'], 2) . '</td>
                <td>KES ' . number_format($sale['discount'], 2) . '</td>
                <td><strong>KES ' . number_format($sale['payable'], 2) . '</strong></td>
                <td>KES ' . number_format($sale['paid'], 2) . '</td>
                <td>KES ' . number_format($sale['balance'], 2) . '</td>
                <td><span class="badge badge-' . $sale['payment_method'] . '">' . ucfirst($sale['payment_method']) . '</span></td>
            </tr>';
            
            // Add items sub-table
            echo '<tr><td colspan="8" style="background: #f9f9f9;">
                <details open>
                    <summary>Items (' . count($invoice_items) . ')</summary>
                    <table class="items-table">
                        <thead>
                            <tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Subtotal</th></tr>
                        </thead>
                        <tbody>';
            foreach($invoice_items as $item) {
                echo '<tr>
                    <td>' . htmlspecialchars($item['product_name']) . '</td>
                    <td class="text-center">' . $item['quantity'] . '</td>
                    <td class="text-end">KES ' . number_format($item['price'], 2) . '</td>
                    <td class="text-end">KES ' . number_format($item['quantity'] * $item['price'], 2) . '</td>
                </tr>';
            }
            echo '</tbody></table>
                </details>
            </td>
            </tr>';
        endforeach;
        
        echo '</tbody></table>';
        else:
            echo '<p style="text-align: center;">No sales data found for this period.</p>';
        endif;
        
        echo '<div class="footer">
            <p>© ' . date('Y') . ' Restaurant Manager - All Rights Reserved</p>
            <p>This is a computer-generated document. No signature required.</p>
        </div>
    </body>
    </html>';
    exit();
}
?>