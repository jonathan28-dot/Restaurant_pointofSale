<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Handle Add/Edit/Delete
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['action'])) {
        if($_POST['action'] == 'add') {
            $staff_id = 'STF' . date('Ymd') . rand(100, 999);
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $email = mysqli_real_escape_string($conn, $_POST['email']);
            $phone = mysqli_real_escape_string($conn, $_POST['phone']);
            $mpesa_number = mysqli_real_escape_string($conn, $_POST['mpesa_number']);
            $position = mysqli_real_escape_string($conn, $_POST['position']);
            $department = mysqli_real_escape_string($conn, $_POST['department']);
            $hire_date = $_POST['hire_date'];
            $salary = $_POST['salary'];
            $payment_type = $_POST['payment_type'];
            $emergency_contact = mysqli_real_escape_string($conn, $_POST['emergency_contact']);
            $emergency_name = mysqli_real_escape_string($conn, $_POST['emergency_name']);
            $address = mysqli_real_escape_string($conn, $_POST['address']);
            $notes = mysqli_real_escape_string($conn, $_POST['notes']);
            
            $query = "INSERT INTO staff (staff_id, name, email, phone, mpesa_number, position, department, hire_date, salary, payment_type, emergency_contact, emergency_name, address, notes) 
                      VALUES ('$staff_id', '$name', '$email', '$phone', '$mpesa_number', '$position', '$department', '$hire_date', '$salary', '$payment_type', '$emergency_contact', '$emergency_name', '$address', '$notes')";
            
            if(mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Staff member added successfully! Staff ID: $staff_id";
            } else {
                $_SESSION['error'] = "Error adding staff: " . mysqli_error($conn);
            }
        } elseif($_POST['action'] == 'edit') {
            $id = $_POST['id'];
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $email = mysqli_real_escape_string($conn, $_POST['email']);
            $phone = mysqli_real_escape_string($conn, $_POST['phone']);
            $mpesa_number = mysqli_real_escape_string($conn, $_POST['mpesa_number']);
            $position = mysqli_real_escape_string($conn, $_POST['position']);
            $department = mysqli_real_escape_string($conn, $_POST['department']);
            $hire_date = $_POST['hire_date'];
            $salary = $_POST['salary'];
            $payment_type = $_POST['payment_type'];
            $emergency_contact = mysqli_real_escape_string($conn, $_POST['emergency_contact']);
            $emergency_name = mysqli_real_escape_string($conn, $_POST['emergency_name']);
            $address = mysqli_real_escape_string($conn, $_POST['address']);
            $status = $_POST['status'];
            $notes = mysqli_real_escape_string($conn, $_POST['notes']);
            
            $query = "UPDATE staff SET name='$name', email='$email', phone='$phone', mpesa_number='$mpesa_number', position='$position', department='$department', hire_date='$hire_date', salary='$salary', payment_type='$payment_type', emergency_contact='$emergency_contact', emergency_name='$emergency_name', address='$address', status='$status', notes='$notes' WHERE id=$id";
            
            if(mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Staff member updated successfully!";
            } else {
                $_SESSION['error'] = "Error updating staff: " . mysqli_error($conn);
            }
        } elseif($_POST['action'] == 'delete') {
            $id = $_POST['id'];
            if(mysqli_query($conn, "DELETE FROM staff WHERE id=$id")) {
                $_SESSION['success'] = "Staff member deleted successfully!";
            } else {
                $_SESSION['error'] = "Error deleting staff!";
            }
        }
        header("Location: staff.php");
        exit();
    }
}

// Handle payment
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['make_payment'])) {
    $staff_id = $_POST['staff_id'];
    $amount = $_POST['amount'];
    $payment_method = $_POST['payment_method'];
    $mpesa_number = $_POST['mpesa_number'] ?? '';
    $mpesa_transaction_id = $_POST['mpesa_transaction_id'] ?? '';
    $payment_for = $_POST['payment_for'];
    $month_year = $_POST['month_year'] ?? '';
    $bonus = $_POST['bonus'] ?? 0;
    $deduction = $_POST['deduction'] ?? 0;
    $net_amount = $amount + $bonus - $deduction;
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $payment_no = 'PAY' . date('Ymd') . rand(1000, 9999);
    
    $query = "INSERT INTO staff_payments (staff_id, payment_no, amount, payment_date, payment_method, mpesa_transaction_id, mpesa_number, payment_for, month_year, bonus, deduction, net_amount, description, status, paid_by) 
              VALUES ($staff_id, '$payment_no', $amount, CURDATE(), '$payment_method', '$mpesa_transaction_id', '$mpesa_number', '$payment_for', '$month_year', $bonus, $deduction, $net_amount, '$description', 'completed', {$_SESSION['user_id']})";
    
    if(mysqli_query($conn, $query)) {
        $_SESSION['success'] = "Payment of KES " . number_format($net_amount, 2) . " recorded successfully!";
    } else {
        $_SESSION['error'] = "Error recording payment: " . mysqli_error($conn);
    }
    header("Location: staff.php");
    exit();
}

// Get search and filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : 'all';

// Build query
$where_conditions = [];
if($search != '') {
    $where_conditions[] = "(name LIKE '%$search%' OR staff_id LIKE '%$search%' OR position LIKE '%$search%' OR phone LIKE '%$search%')";
}
if($status_filter != 'all') {
    $where_conditions[] = "status = '$status_filter'";
}
$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get statistics
$total_staff = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM staff"))['count'];
$active_staff = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM staff WHERE status = 'active'"))['count'];
$total_paid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM staff_payments WHERE status = 'completed'"))['total'];
$this_month_paid = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM staff_payments WHERE status = 'completed' AND MONTH(payment_date) = MONTH(CURDATE())"))['total'];

$staff_list = mysqli_query($conn, "SELECT * FROM staff $where_clause ORDER BY created_at DESC");
$payments = mysqli_query($conn, "SELECT p.*, s.name as staff_name, s.staff_id as staff_code 
                                 FROM staff_payments p 
                                 JOIN staff s ON p.staff_id = s.id 
                                 ORDER BY p.created_at DESC 
                                 LIMIT 50");

include '../includes/header.php';
include 'sidebar.php';
?>

<style>
/* Staff Management Styles */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 20px;
    padding: 20px;
    border: 1px solid #e9ecef;
    transition: all 0.3s;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.05);
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: #eef2ff;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
}

.stat-icon i {
    font-size: 24px;
    color: #e67e22;
}

.stat-value {
    font-size: 28px;
    font-weight: 700;
    color: #1f2937;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 13px;
    color: #6b7280;
}

/* Search and Filter Bar */
.search-filter-bar {
    background: white;
    border-radius: 16px;
    padding: 16px 20px;
    margin-bottom: 20px;
    border: 1px solid #e9ecef;
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    align-items: flex-end;
}

.search-group {
    flex: 2;
    min-width: 200px;
}

.search-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    font-size: 12px;
    color: #6b7280;
}

.search-group input,
.search-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e9ecef;
    border-radius: 10px;
    font-size: 14px;
}

.search-group input:focus,
.search-group select:focus {
    outline: none;
    border-color: #e67e22;
}

.filter-group {
    flex: 1;
    min-width: 150px;
}

.btn-search {
    padding: 10px 24px;
    background: linear-gradient(135deg, #e67e22, #d35400);
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 500;
}

.btn-reset {
    padding: 10px 24px;
    background: #6c757d;
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 500;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}

.btn-reset:hover {
    background: #5a6268;
}

/* Table Styles */
.table-container {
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
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.table-header h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}

.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th {
    padding: 12px 16px;
    text-align: left;
    font-weight: 600;
    font-size: 12px;
    color: #6b7280;
    background: #fafbfc;
    border-bottom: 1px solid #e9ecef;
}

.data-table td {
    padding: 12px 16px;
    font-size: 13px;
    border-bottom: 1px solid #e9ecef;
}

.data-table tr:hover {
    background: #f8f9fa;
}

.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
}

.badge-active { background: #d1fae5; color: #065f46; }
.badge-inactive { background: #fee2e2; color: #991b1b; }
.badge-on_leave { background: #fef3c7; color: #92400e; }

.btn-action {
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 11px;
    cursor: pointer;
    border: none;
    margin: 0 2px;
}

.btn-edit { background: #ffc107; color: #333; }
.btn-pay { background: #10b981; color: white; }
.btn-delete { background: #ef4444; color: white; }

/* Table Footer */
.table-footer {
    padding: 12px 20px;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    font-size: 13px;
    color: #6b7280;
}

/* Modal Styles */
.modal-overlay {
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

.modal-card {
    background: white;
    width: 90%;
    max-width: 600px;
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

.modal-header {
    padding: 20px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-close {
    background: rgba(0,0,0,0.1);
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 20px;
}

.modal-body {
    padding: 24px;
    max-height: 60vh;
    overflow-y: auto;
}

.modal-footer {
    padding: 16px 24px;
    background: #f8f9fa;
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    border-top: 1px solid #e9ecef;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    font-size: 13px;
    color: #333;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #e9ecef;
    border-radius: 10px;
    font-size: 14px;
}

.form-row {
    display: flex;
    gap: 15px;
}

.form-row .form-group {
    flex: 1;
}

.btn-custom {
    padding: 10px 20px;
    border-radius: 10px;
    font-weight: 500;
    cursor: pointer;
    border: none;
    font-size: 14px;
}

.btn-primary {
    background: linear-gradient(135deg, #e67e22, #d35400);
    color: white;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .table-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-filter-bar {
        flex-direction: column;
    }
    
    .search-group, .filter-group {
        width: 100%;
    }
    
    .btn-search, .btn-reset {
        width: 100%;
        text-align: center;
    }
}
</style>

<div class="with-sidebar">
    <div class="container-fluid">
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?php echo $total_staff; ?></div>
                <div class="stat-label">Total Staff</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                <div class="stat-value"><?php echo $active_staff; ?></div>
                <div class="stat-label">Active Staff</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-money-bill"></i></div>
                <div class="stat-value">KES <?php echo number_format($total_paid ?? 0, 2); ?></div>
                <div class="stat-label">Total Paid</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar-month"></i></div>
                <div class="stat-value">KES <?php echo number_format($this_month_paid ?? 0, 2); ?></div>
                <div class="stat-label">This Month</div>
            </div>
        </div>
        
        <!-- Search and Filter Bar -->
        <div class="search-filter-bar">
            <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; width: 100%;">
                <div class="search-group">
                    <label><i class="fas fa-search"></i> Search Staff</label>
                    <input type="text" name="search" placeholder="Search by name, ID, position, phone..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-filter"></i> Status</label>
                    <select name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="on_leave" <?php echo $status_filter == 'on_leave' ? 'selected' : ''; ?>>On Leave</option>
                        <option value="terminated" <?php echo $status_filter == 'terminated' ? 'selected' : ''; ?>>Terminated</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
                </div>
                <div class="filter-group">
                    <label>&nbsp;</label>
                    <a href="staff.php" class="btn-reset"><i class="fas fa-sync-alt"></i> Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Staff Table -->
        <div class="table-container">
            <div class="table-header">
                <h3><i class="fas fa-users"></i> Staff Members</h3>
                <button class="btn-custom btn-primary" onclick="openAddStaffModal()">
                    <i class="fas fa-plus"></i> Add Staff
                </button>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Staff ID</th>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Department</th>
                            <th>Phone</th>
                            <th>M-Pesa</th>
                            <th>Salary</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($staff_list) > 0): ?>
                            <?php while($staff = mysqli_fetch_assoc($staff_list)): ?>
                            <tr>
                                <td><?php echo $staff['staff_id']; ?></td>
                                <td><?php echo htmlspecialchars($staff['name']); ?></td>
                                <td><?php echo htmlspecialchars($staff['position']); ?></td>
                                <td><?php echo htmlspecialchars($staff['department']); ?></td>
                                <td><?php echo $staff['phone']; ?></td>
                                <td><?php echo $staff['mpesa_number'] ?: 'N/A'; ?></td>
                                <td>KES <?php echo number_format($staff['salary'], 2); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $staff['status']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $staff['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn-action btn-edit" onclick='editStaff(<?php echo $staff['id']; ?>, "<?php echo addslashes($staff['name']); ?>", "<?php echo addslashes($staff['email']); ?>", "<?php echo $staff['phone']; ?>", "<?php echo $staff['mpesa_number']; ?>", "<?php echo addslashes($staff['position']); ?>", "<?php echo addslashes($staff['department']); ?>", "<?php echo $staff['hire_date']; ?>", "<?php echo $staff['salary']; ?>", "<?php echo $staff['payment_type']; ?>", "<?php echo $staff['emergency_contact']; ?>", "<?php echo addslashes($staff['emergency_name']); ?>", "<?php echo addslashes($staff['address']); ?>", "<?php echo $staff['status']; ?>", "<?php echo addslashes($staff['notes']); ?>")'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-action btn-pay" onclick='openPaymentModal(<?php echo $staff['id']; ?>, "<?php echo addslashes($staff['name']); ?>", <?php echo $staff['salary']; ?>)'>
                                        <i class="fas fa-money-bill"></i>
                                    </button>
                                    <button class="btn-action btn-delete" onclick="deleteStaff(<?php echo $staff['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <i class="fas fa-users fa-2x mb-2" style="color: #ccc;"></i>
                                    <p>No staff members found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="table-footer">
                <span><i class="fas fa-users"></i> Total: <?php echo mysqli_num_rows($staff_list); ?> staff members</span>
                <span><i class="fas fa-clock"></i> Last updated: <?php echo date('Y-m-d H:i'); ?></span>
            </div>
        </div>
        
        <!-- Payments History Table -->
        <div class="table-container">
            <div class="table-header">
                <h3><i class="fas fa-history"></i> Payment History</h3>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Payment No</th>
                            <th>Staff</th>
                            <th>Amount</th>
                            <th>Bonus</th>
                            <th>Deduction</th>
                            <th>Net Amount</th>
                            <th>Payment Method</th>
                            <th>M-Pesa Number</th>
                            <th>Transaction ID</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($payments) > 0): ?>
                            <?php while($payment = mysqli_fetch_assoc($payments)): ?>
                            <tr>
                                <td><?php echo $payment['payment_no']; ?></td>
                                <td><?php echo htmlspecialchars($payment['staff_name']); ?><br><small><?php echo $payment['staff_code']; ?></small></td>
                                <td>KES <?php echo number_format($payment['amount'], 2); ?></td>
                                <td>KES <?php echo number_format($payment['bonus'], 2); ?></td>
                                <td>KES <?php echo number_format($payment['deduction'], 2); ?></td>
                                <td><strong>KES <?php echo number_format($payment['net_amount'], 2); ?></strong></td>
                                <td><?php echo ucfirst($payment['payment_method']); ?></td>
                                <td><?php echo $payment['mpesa_number'] ?: '-'; ?></td>
                                <td><?php echo $payment['mpesa_transaction_id'] ?: '-'; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($payment['payment_date'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-4">
                                    <i class="fas fa-history fa-2x mb-2" style="color: #ccc;"></i>
                                    <p>No payment records found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ADD STAFF MODAL (keep as is) -->
<div id="addStaffModal" class="modal-overlay">
    <!-- Same as before -->
    <div class="modal-card">
        <div class="modal-header" style="background: linear-gradient(135deg, #e67e22, #d35400); color: white;">
            <h4><i class="fas fa-user-plus"></i> Add Staff Member</h4>
            <button class="modal-close" onclick="closeModal('addStaffModal')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label>M-Pesa Number</label>
                        <input type="tel" name="mpesa_number" placeholder="For salary payments">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Position *</label>
                        <input type="text" name="position" required>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <input type="text" name="department">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Hire Date *</label>
                        <input type="date" name="hire_date" required>
                    </div>
                    <div class="form-group">
                        <label>Salary *</label>
                        <input type="number" name="salary" step="0.01" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Payment Type</label>
                        <select name="payment_type">
                            <option value="monthly">Monthly</option>
                            <option value="weekly">Weekly</option>
                            <option value="daily">Daily</option>
                            <option value="hourly">Hourly</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Emergency Contact</label>
                        <input type="tel" name="emergency_contact">
                    </div>
                    <div class="form-group">
                        <label>Emergency Name</label>
                        <input type="text" name="emergency_name">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-custom btn-secondary" onclick="closeModal('addStaffModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary">Add Staff</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT STAFF MODAL (keep as is) -->
<div id="editStaffModal" class="modal-overlay">
    <!-- Same as before -->
    <div class="modal-card">
        <div class="modal-header" style="background: #ffc107; color: #333;">
            <h4><i class="fas fa-user-edit"></i> Edit Staff Member</h4>
            <button class="modal-close" onclick="closeModal('editStaffModal')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="name" id="edit_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="edit_email">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone" id="edit_phone" required>
                    </div>
                    <div class="form-group">
                        <label>M-Pesa Number</label>
                        <input type="tel" name="mpesa_number" id="edit_mpesa_number">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Position *</label>
                        <input type="text" name="position" id="edit_position" required>
                    </div>
                    <div class="form-group">
                        <label>Department</label>
                        <input type="text" name="department" id="edit_department">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Hire Date *</label>
                        <input type="date" name="hire_date" id="edit_hire_date" required>
                    </div>
                    <div class="form-group">
                        <label>Salary *</label>
                        <input type="number" name="salary" id="edit_salary" step="0.01" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Payment Type</label>
                        <select name="payment_type" id="edit_payment_type">
                            <option value="monthly">Monthly</option>
                            <option value="weekly">Weekly</option>
                            <option value="daily">Daily</option>
                            <option value="hourly">Hourly</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="edit_status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="on_leave">On Leave</option>
                            <option value="terminated">Terminated</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Emergency Contact</label>
                        <input type="tel" name="emergency_contact" id="edit_emergency_contact">
                    </div>
                    <div class="form-group">
                        <label>Emergency Name</label>
                        <input type="text" name="emergency_name" id="edit_emergency_name">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" id="edit_address" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" id="edit_notes" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-custom btn-secondary" onclick="closeModal('editStaffModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary">Update Staff</button>
            </div>
        </form>
    </div>
</div>

<!-- MAKE PAYMENT MODAL (keep as is) -->
<div id="paymentModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header" style="background: linear-gradient(135deg, #10b981, #059669); color: white;">
            <h4><i class="fas fa-money-bill-wave"></i> Make Payment</h4>
            <button class="modal-close" onclick="closeModal('paymentModal')">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="make_payment" value="1">
                <input type="hidden" name="staff_id" id="payment_staff_id">
                
                <div class="form-group">
                    <label>Staff Name</label>
                    <input type="text" id="payment_staff_name" class="form-control" readonly style="background: #f0f0f0;">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Base Amount (KES)</label>
                        <input type="number" name="amount" id="payment_amount" class="form-control" required step="0.01" onchange="calculateNet()">
                    </div>
                    <div class="form-group">
                        <label>Bonus (KES)</label>
                        <input type="number" name="bonus" id="payment_bonus" class="form-control" step="0.01" value="0" onchange="calculateNet()">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Deduction (KES)</label>
                        <input type="number" name="deduction" id="payment_deduction" class="form-control" step="0.01" value="0" onchange="calculateNet()">
                    </div>
                    <div class="form-group">
                        <label>Net Amount</label>
                        <input type="text" id="payment_net" class="form-control" readonly style="background: #e8f5e9; font-weight: bold;">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Payment For</label>
                    <select name="payment_for" class="form-control" required>
                        <option value="salary">Salary</option>
                        <option value="bonus">Bonus</option>
                        <option value="advance">Salary Advance</option>
                        <option value="commission">Commission</option>
                        <option value="reimbursement">Reimbursement</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Month/Year (for salary)</label>
                    <input type="month" name="month_year" class="form-control">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Payment Method</label>
                        <select name="payment_method" id="payment_method" class="form-control" required onchange="toggleMpesaFields()">
                            <option value="cash">💵 Cash</option>
                            <option value="mpesa">📱 M-Pesa</option>
                            <option value="bank">🏦 Bank Transfer</option>
                        </select>
                    </div>
                </div>
                
                <div id="mpesa_fields" style="display: none;">
                    <div class="form-row">
                        <div class="form-group">
                            <label>M-Pesa Number</label>
                            <input type="tel" name="mpesa_number" class="form-control" placeholder="07XXXXXXXX">
                        </div>
                        <div class="form-group">
                            <label>Transaction ID</label>
                            <input type="text" name="mpesa_transaction_id" class="form-control" placeholder="e.g., QWERTY123">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Description / Notes</label>
                    <textarea name="description" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-custom btn-secondary" onclick="closeModal('paymentModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary">Process Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddStaffModal() {
    document.getElementById('addStaffModal').style.display = 'flex';
    document.body.classList.add('modal-open');
}

function editStaff(id, name, email, phone, mpesa_number, position, department, hire_date, salary, payment_type, emergency_contact, emergency_name, address, status, notes) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_email').value = email || '';
    document.getElementById('edit_phone').value = phone;
    document.getElementById('edit_mpesa_number').value = mpesa_number || '';
    document.getElementById('edit_position').value = position;
    document.getElementById('edit_department').value = department || '';
    document.getElementById('edit_hire_date').value = hire_date;
    document.getElementById('edit_salary').value = salary;
    document.getElementById('edit_payment_type').value = payment_type;
    document.getElementById('edit_status').value = status;
    document.getElementById('edit_emergency_contact').value = emergency_contact || '';
    document.getElementById('edit_emergency_name').value = emergency_name || '';
    document.getElementById('edit_address').value = address || '';
    document.getElementById('edit_notes').value = notes || '';
    document.getElementById('editStaffModal').style.display = 'flex';
    document.body.classList.add('modal-open');
}

function openPaymentModal(id, name, salary) {
    document.getElementById('payment_staff_id').value = id;
    document.getElementById('payment_staff_name').value = name;
    document.getElementById('payment_amount').value = salary;
    document.getElementById('payment_bonus').value = 0;
    document.getElementById('payment_deduction').value = 0;
    calculateNet();
    document.getElementById('paymentModal').style.display = 'flex';
    document.body.classList.add('modal-open');
}

function calculateNet() {
    let amount = parseFloat(document.getElementById('payment_amount').value) || 0;
    let bonus = parseFloat(document.getElementById('payment_bonus').value) || 0;
    let deduction = parseFloat(document.getElementById('payment_deduction').value) || 0;
    let net = amount + bonus - deduction;
    document.getElementById('payment_net').value = 'KES ' + net.toFixed(2);
}

function toggleMpesaFields() {
    let method = document.getElementById('payment_method').value;
    let mpesaFields = document.getElementById('mpesa_fields');
    mpesaFields.style.display = method === 'mpesa' ? 'block' : 'none';
}

function deleteStaff(id) {
    if(confirm('Are you sure you want to delete this staff member?')) {
        let form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.classList.remove('modal-open');
}

window.onclick = function(event) {
    if(event.target.classList.contains('modal-overlay')) {
        event.target.style.display = 'none';
        document.body.classList.remove('modal-open');
    }
}
</script>

<?php include '../includes/footer.php'; ?>