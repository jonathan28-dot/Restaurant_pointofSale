<?php
require_once '../config/db.php';

if(!isset($_GET['sale_id'])) {
    header("Location: index.php");
    exit();
}

$sale_id = (int)$_GET['sale_id'];
$sale = mysqli_fetch_assoc(mysqli_query($conn, "SELECT s.*, u.name as cashier FROM sales s JOIN users u ON s.user_id = u.id WHERE s.id=$sale_id"));
if(!$sale) {
    header("Location: index.php");
    exit();
}

$items = mysqli_query($conn, "SELECT si.*, p.name, p.image FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id=$sale_id");

// Restaurant settings
$restaurant_name = "LA CASSEROLE";
$restaurant_tagline = "FINE DINING";
$restaurant_address = "123 Gourmet Street, Nairobi";
$restaurant_phone = "+254 700 000000";
$restaurant_email = "info@lacasserole.com";
$mpesa_till_number = "123456"; // M-Pesa Till Number (Buy Goods)
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?php echo $sale['invoice_no']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', 'Courier New', monospace;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .receipt-container {
            max-width: 450px;
            margin: 0 auto;
        }
        
        .receipt {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            font-family: 'Courier New', monospace;
            position: relative;
            overflow: hidden;
        }
        
        .receipt::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%23e67e22" opacity="0.03"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 4c1.1 0 2 .9 2 2s-.9 2-2 2-2-.9-2-2 .9-2 2-2zm0 13c-2.33 0-4.31-1.46-5.11-3.5h10.22c-.8 2.04-2.78 3.5-5.11 3.5z"/></svg>');
            background-repeat: repeat;
            opacity: 0.3;
            pointer-events: none;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .receipt {
                box-shadow: none;
                border-radius: 0;
                padding: 15px;
            }
            .no-print {
                display: none !important;
            }
            .receipt::before {
                display: none;
            }
        }
        
        /* Receipt Header */
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #e67e22;
            padding-bottom: 15px;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }
        
        .restaurant-name {
            font-size: 24px;
            font-weight: 700;
            color: #e67e22;
            margin-bottom: 5px;
            letter-spacing: 2px;
        }
        
        .restaurant-tagline {
            font-size: 10px;
            color: #7f8c8d;
            letter-spacing: 3px;
        }
        
        .restaurant-address {
            font-size: 10px;
            color: #7f8c8d;
            margin-top: 8px;
            line-height: 1.4;
        }
        
        .invoice-title {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        /* Receipt Info */
        .receipt-info {
            background: #fdf2e9;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 11px;
        }
        
        .info-label {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .info-value {
            color: #7f8c8d;
        }
        
        /* Items Table */
        .receipt-table {
            width: 100%;
            margin: 15px 0;
            position: relative;
            z-index: 1;
        }
        
        .receipt-table th {
            font-size: 11px;
            color: #7f8c8d;
            font-weight: 600;
            padding-bottom: 8px;
            border-bottom: 1px dashed #e0e0e0;
        }
        
        .receipt-table td {
            padding: 6px 0;
            font-size: 11px;
        }
        
        .item-name {
            color: #2c3e50;
            font-weight: 500;
        }
        
        .item-price {
            color: #7f8c8d;
        }
        
        /* Total Section */
        .total-section {
            border-top: 2px dashed #e67e22;
            padding-top: 12px;
            margin-top: 10px;
            position: relative;
            z-index: 1;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 12px;
        }
        
        .total-label {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .total-amount {
            font-weight: 700;
            color: #2c3e50;
        }
        
        .discount-row {
            color: #27ae60;
        }
        
        .amount-due-row {
            font-size: 18px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 2px solid #e67e22;
            background: #fef3c7;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        
        .amount-due-label {
            font-weight: 800;
            color: #d35400;
        }
        
        .amount-due-value {
            font-weight: 800;
            color: #d35400;
            font-size: 20px;
        }
        
        /* M-Pesa Payment Section */
        .mpesa-payment {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 15px;
            margin: 15px 0;
            text-align: center;
        }
        
        .mpesa-payment h4 {
            font-size: 14px;
            font-weight: 700;
            color: #166534;
            margin-bottom: 10px;
        }
        
        .mpesa-payment .till-number {
            font-size: 28px;
            font-weight: 800;
            color: #e67e22;
            letter-spacing: 2px;
            margin: 10px 0;
            background: white;
            padding: 8px;
            border-radius: 10px;
        }
        
        .mpesa-payment .amount {
            font-size: 20px;
            font-weight: 700;
            color: #d35400;
            margin: 10px 0;
        }
        
        .mpesa-payment .instruction-text {
            font-size: 11px;
            color: #4b5563;
            line-height: 1.6;
            text-align: left;
            margin-top: 10px;
        }
        
        .mpesa-payment i {
            color: #27ae60;
        }
        
        /* Footer */
        .receipt-footer {
            text-align: center;
            border-top: 2px dashed #e67e22;
            padding-top: 15px;
            margin-top: 15px;
            position: relative;
            z-index: 1;
        }
        
        .thankyou {
            font-size: 14px;
            font-weight: 600;
            color: #e67e22;
            margin-bottom: 5px;
        }
        
        .footer-note {
            font-size: 9px;
            color: #7f8c8d;
        }
        
        /* Buttons */
        .action-buttons {
            position: fixed;
            bottom: 20px;
            left: 0;
            right: 0;
            display: flex;
            justify-content: center;
            gap: 15px;
            z-index: 1000;
        }
        
        .btn-custom {
            padding: 12px 24px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-print {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            color: white;
        }
        
        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(230, 126, 34, 0.4);
        }
        
        .btn-new {
            background: #27ae60;
            color: white;
        }
        
        .btn-new:hover {
            background: #219a52;
            transform: translateY(-2px);
        }
        
        /* QR Code */
        .qr-code {
            text-align: center;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px dashed #e0e0e0;
        }
        
        .qr-code i {
            font-size: 40px;
            color: #e67e22;
            opacity: 0.5;
        }
        
        .qr-code p {
            font-size: 8px;
            color: #95a5a6;
            margin-top: 5px;
        }
        
        @media (max-width: 480px) {
            .receipt {
                padding: 20px;
            }
            
            .action-buttons {
                bottom: 10px;
                gap: 10px;
            }
            
            .btn-custom {
                padding: 10px 20px;
                font-size: 12px;
            }
            
            .mpesa-payment .till-number {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt">
            <!-- Header -->
            <div class="receipt-header">
                <div class="restaurant-name">🍽️ <?php echo $restaurant_name; ?></div>
                <div class="restaurant-tagline"><?php echo $restaurant_tagline; ?></div>
                <div class="restaurant-address">
                    <?php echo $restaurant_address; ?><br>
                    Tel: <?php echo $restaurant_phone; ?> | Email: <?php echo $restaurant_email; ?>
                </div>
                <div class="invoice-title">
                    <i class="fas fa-receipt"></i> ORDER RECEIPT
                </div>
            </div>
            
            <!-- Receipt Info -->
            <div class="receipt-info">
                <div class="info-row">
                    <span class="info-label">Order #:</span>
                    <span class="info-value"><?php echo $sale['invoice_no']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Cashier:</span>
                    <span class="info-value"><?php echo htmlspecialchars($sale['cashier']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Date & Time:</span>
                    <span class="info-value"><?php echo date('d/m/Y h:i A', strtotime($sale['created_at'])); ?></span>
                </div>
            </div>
            
            <!-- Items Table -->
            <table class="receipt-table">
                <thead>
                    <tr>
                        <th style="text-align:left;">ITEM</th>
                        <th style="text-align:center;">QTY</th>
                        <th style="text-align:right;">AMOUNT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = mysqli_fetch_assoc($items)): ?>
                    <tr>
                        <td style="text-align:left;">
                            <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div class="item-price">KES <?php echo number_format($item['price'], 2); ?> each</div>
                        </td>
                        <td style="text-align:center;"><?php echo $item['quantity']; ?></td>
                        <td style="text-align:right;">KES <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <!-- Total Section -->
            <div class="total-section">
                <div class="total-row">
                    <span class="total-label">Subtotal:</span>
                    <span class="total-amount">KES <?php echo number_format($sale['total'], 2); ?></span>
                </div>
                <?php if($sale['discount'] > 0): ?>
                <div class="total-row discount-row">
                    <span class="total-label">Discount:</span>
                    <span>- KES <?php echo number_format($sale['discount'], 2); ?></span>
                </div>
                <?php endif; ?>
                
                <!-- Amount Due (To be paid) -->
                <div class="amount-due-row">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="amount-due-label"><i class="fas fa-money-bill-wave"></i> TOTAL TO PAY:</span>
                        <span class="amount-due-value">KES <?php echo number_format($sale['payable'], 2); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- M-Pesa Payment Section - Pay with M-Pesa -->
            <div class="mpesa-payment">
                <h4><i class="fas fa-mobile-alt"></i> Pay with M-Pesa</h4>
                <div class="till-number">
                    Till Number: <strong><?php echo $mpesa_till_number; ?></strong>
                </div>
            <!-- QR Code -->
                    <div class="qr-code">
                        <i class="fas fa-qrcode"></i>
                        <p>Scan for digital receipt | Order #: <?php echo $sale['invoice_no']; ?></p>
                    </div>
            
            <!-- Footer -->
                    <div class="receipt-footer">
                        <div class="thankyou">Thank you for dining with us!</div>
                        <div class="footer-note">
                            * Food safety guaranteed * No refunds on prepared items *<br>
                            Follow us on social media @lacasserole
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="action-buttons no-print">
        <button class="btn-custom btn-print" onclick="printReceipt()">
            <i class="fas fa-print"></i> Print Receipt
        </button>
        <a href="index.php" class="btn-custom btn-new">
            <i class="fas fa-plus"></i> New Order
        </a>
    </div>

    <script>
        function printReceipt() {
            const buttons = document.querySelector('.action-buttons');
            buttons.style.display = 'none';
            window.print();
            setTimeout(() => {
                buttons.style.display = 'flex';
            }, 1000);
        }
    </script>
</body>
</html>