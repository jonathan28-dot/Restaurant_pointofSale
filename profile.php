<?php
require_once 'config/db.php';
if(!isLoggedIn()) redirect('login.php');

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id"));

// Handle profile update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $bio = mysqli_real_escape_string($conn, $_POST['bio']);
    
    $query = "UPDATE users SET name='$name', phone='$phone', location='$location', bio='$bio' WHERE id=$user_id";
    if(mysqli_query($conn, $query)) {
        $_SESSION['user_name'] = $name;
        $success = "Profile updated successfully!";
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id"));
    } else {
        $error = "Error updating profile";
    }
}

$tab = $_GET['tab'] ?? 'profile';

include 'includes/header.php';
?>

<style>
/* Profile Page Styles - Restaurant Theme */
:root {
    --primary: #e67e22;
    --primary-dark: #d35400;
    --primary-light: #fdf2e9;
    --success: #27ae60;
    --warning: #f59e0b;
    --danger: #e74c3c;
    --dark: #2c3e50;
    --gray: #7f8c8d;
    --light: #fdfbf7;
    --border: #e8e8e8;
}

.profile-wrapper {
    max-width: 1400px;
    margin: 0 auto;
    padding: 24px;
}

/* Header Navigation */
.profile-nav {
    background: white;
    border-radius: 20px;
    padding: 16px 24px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    border: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.nav-links {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.nav-link-custom {
    padding: 10px 20px;
    border-radius: 12px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: var(--light);
    color: var(--gray);
}

.nav-link-custom:hover {
    background: var(--primary-light);
    color: var(--primary);
}

.nav-link-custom.primary {
    background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
    color: white;
}

.nav-link-custom.primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(230, 126, 34, 0.3);
}

.back-btn {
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
}

.back-btn:hover {
    background: var(--border);
    transform: translateX(-3px);
}

/* Profile Grid */
.profile-grid {
    display: grid;
    grid-template-columns: 320px 1fr;
    gap: 30px;
}

/* Sidebar Card */
.profile-sidebar {
    background: white;
    border-radius: 24px;
    border: 1px solid var(--border);
    overflow: hidden;
    position: sticky;
    top: 90px;
}

.sidebar-cover {
    height: 100px;
    background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
    position: relative;
}

.sidebar-avatar {
    position: relative;
    margin-top: -50px;
    text-align: center;
}

.avatar-circle {
    width: 100px;
    height: 100px;
    background: white;
    border-radius: 50%;
    padding: 4px;
    margin: 0 auto;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.avatar-inner {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 42px;
    color: white;
}

.sidebar-info {
    text-align: center;
    padding: 20px 20px 24px;
}

.sidebar-name {
    font-size: 20px;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 5px;
}

.sidebar-email {
    font-size: 13px;
    color: var(--gray);
    margin-bottom: 12px;
}

.sidebar-badge {
    display: inline-block;
    padding: 5px 14px;
    background: var(--primary-light);
    color: var(--primary);
    border-radius: 30px;
    font-size: 12px;
    font-weight: 600;
}

.sidebar-menu {
    border-top: 1px solid var(--border);
    padding: 8px 0;
}

.menu-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 24px;
    color: var(--gray);
    text-decoration: none;
    transition: all 0.2s;
    font-size: 14px;
    font-weight: 500;
}

.menu-item:hover {
    background: var(--light);
    color: var(--primary);
}

.menu-item.active {
    background: var(--primary-light);
    color: var(--primary);
    border-left: 3px solid var(--primary);
}

.menu-item i {
    width: 20px;
    font-size: 16px;
}

/* Main Content Card */
.content-card {
    background: white;
    border-radius: 24px;
    border: 1px solid var(--border);
    overflow: hidden;
}

.card-header {
    padding: 24px 28px;
    border-bottom: 1px solid var(--border);
}

.card-header h2 {
    font-size: 20px;
    font-weight: 700;
    color: var(--dark);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-header h2 i {
    color: var(--primary);
    font-size: 22px;
}

.card-body {
    padding: 28px;
}

/* Form Styles */
.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.form-group-full {
    grid-column: span 2;
}

.form-label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    font-size: 13px;
    color: var(--dark);
}

.form-label i {
    margin-right: 8px;
    color: var(--primary);
}

.form-control {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid var(--border);
    border-radius: 12px;
    font-size: 14px;
    transition: all 0.2s;
    background: var(--light);
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
    background: white;
    box-shadow: 0 0 0 3px rgba(230, 126, 34, 0.1);
}

.form-control:disabled {
    background: #f3f4f6;
    cursor: not-allowed;
}

textarea.form-control {
    resize: vertical;
    min-height: 80px;
}

.btn-update {
    padding: 12px 28px;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
    color: white;
    margin-top: 10px;
}

.btn-update:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(230, 126, 34, 0.3);
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.stat-card {
    background: var(--light);
    border-radius: 20px;
    padding: 20px;
    transition: all 0.3s;
    border: 1px solid var(--border);
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.05);
}

.stat-icon {
    width: 48px;
    height: 48px;
    background: white;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
}

.stat-icon i {
    font-size: 24px;
    color: var(--primary);
}

.stat-value {
    font-size: 28px;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 5px;
}

.stat-label {
    font-size: 13px;
    color: var(--gray);
}

/* Activity List */
.activity-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.activity-item {
    display: flex;
    gap: 16px;
    padding: 16px;
    background: var(--light);
    border-radius: 16px;
    transition: all 0.2s;
}

.activity-item:hover {
    background: white;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.activity-icon {
    width: 48px;
    height: 48px;
    background: white;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.activity-icon i {
    font-size: 22px;
    color: var(--primary);
}

.activity-content {
    flex: 1;
}

.activity-title {
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 5px;
}

.activity-detail {
    font-size: 13px;
    color: var(--gray);
    margin-bottom: 5px;
}

.activity-time {
    font-size: 11px;
    color: #9ca3af;
}

/* Report Styles */
.report-card {
    background: var(--light);
    border-radius: 20px;
    padding: 20px;
    margin-bottom: 20px;
    border: 1px solid var(--border);
    transition: all 0.3s;
}

.report-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.05);
}

.report-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    flex-wrap: wrap;
    gap: 10px;
}

.report-title {
    font-size: 16px;
    font-weight: 600;
    color: var(--dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.report-title i {
    font-size: 20px;
    color: var(--primary);
}

.report-summary {
    display: flex;
    justify-content: space-between;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--border);
    flex-wrap: wrap;
    gap: 10px;
}

.report-stat {
    text-align: center;
    flex: 1;
}

.report-stat-value {
    font-size: 18px;
    font-weight: 700;
    color: var(--dark);
}

.report-stat-label {
    font-size: 11px;
    color: var(--gray);
}

.report-actions {
    display: flex;
    gap: 10px;
}

.btn-report {
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-view {
    background: var(--primary);
    color: white;
}

.btn-view:hover {
    background: var(--primary-dark);
    transform: translateY(-1px);
}

.btn-download {
    background: var(--success);
    color: white;
}

.btn-download:hover {
    background: #219a52;
    transform: translateY(-1px);
}

/* Alert Styles */
.alert-custom {
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
}

.alert-success {
    background: #d1fae5;
    color: #065f46;
    border-left: 4px solid var(--success);
}

.alert-danger {
    background: #fee2e2;
    color: #c0392b;
    border-left: 4px solid var(--danger);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
}

.empty-state i {
    font-size: 64px;
    color: #e5e7eb;
    margin-bottom: 16px;
}

.empty-state h4 {
    font-size: 18px;
    color: var(--gray);
    margin-bottom: 8px;
}

.empty-state p {
    font-size: 13px;
    color: #9ca3af;
}

/* Responsive */
@media (max-width: 992px) {
    .profile-grid {
        grid-template-columns: 1fr;
    }
    
    .profile-sidebar {
        position: relative;
        top: 0;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .form-group-full {
        grid-column: span 1;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .profile-wrapper {
        padding: 16px;
    }
    
    .profile-nav {
        flex-direction: column;
    }
    
    .nav-links {
        justify-content: center;
    }
    
    .card-header {
        padding: 20px;
    }
    
    .card-body {
        padding: 20px;
    }
    
    .report-summary {
        flex-direction: column;
    }
    
    .report-actions {
        flex-direction: column;
    }
    
    .btn-report {
        text-align: center;
        justify-content: center;
    }
}
</style>

<div class="profile-wrapper">
    <!-- Header Navigation -->
    <div class="profile-nav">
        <div class="nav-links">
            <?php if($_SESSION['role'] == 'super_admin'): ?>
                <a href="admin/dashboard.php" class="nav-link-custom">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="admin/users.php" class="nav-link-custom">
                    <i class="fas fa-users"></i> Staff
                </a>
                <a href="admin/products.php" class="nav-link-custom">
                    <i class="fas fa-utensils"></i> Menu
                </a>
                <a href="admin/sales.php" class="nav-link-custom">
                    <i class="fas fa-chart-line"></i> Orders
                </a>
            <?php else: ?>
                <a href="pos/index.php" class="nav-link-custom primary">
                    <i class="fas fa-shopping-cart"></i> POS System
                </a>
            <?php endif; ?>
        </div>
        <button onclick="goBack()" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back
        </button>
    </div>

    <!-- Profile Grid -->
    <div class="profile-grid">
        <!-- Sidebar -->
        <div class="profile-sidebar">
            <div class="sidebar-cover"></div>
            <div class="sidebar-avatar">
                <div class="avatar-circle">
                    <div class="avatar-inner">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </div>
            <div class="sidebar-info">
                <div class="sidebar-name"><?php echo htmlspecialchars($user['name']); ?></div>
                <div class="sidebar-email"><?php echo htmlspecialchars($user['email']); ?></div>
                <div class="sidebar-badge">
                    <i class="fas <?php echo $user['role'] == 'super_admin' ? 'fa-crown' : 'fa-user-check'; ?>"></i>
                    <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>
                </div>
            </div>
            <div class="sidebar-menu">
                <a href="?tab=profile" class="menu-item <?php echo $tab == 'profile' ? 'active' : ''; ?>">
                    <i class="fas fa-user"></i> Profile Information
                </a>
                <?php if($user_role != 'super_admin'): ?>
                    <a href="?tab=reports" class="menu-item <?php echo $tab == 'reports' ? 'active' : ''; ?>">
                        <i class="fas fa-file-alt"></i> My Reports
                    </a>
                    <a href="?tab=stats" class="menu-item <?php echo $tab == 'stats' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-pie"></i> My Statistics
                    </a>
                    <a href="?tab=activity" class="menu-item <?php echo $tab == 'activity' ? 'active' : ''; ?>">
                        <i class="fas fa-history"></i> Recent Activity
                    </a>
                <?php endif; ?>
                <a href="change-password.php" class="menu-item">
                    <i class="fas fa-key"></i> Change Password
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div>
            <?php if($tab == 'profile'): ?>
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-user-circle"></i> Profile Information</h2>
                </div>
                <div class="card-body">
                    <?php if(isset($success)): ?>
                        <div class="alert-custom alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    <?php if(isset($error)): ?>
                        <div class="alert-custom alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-grid">
                            <div>
                                <label class="form-label"><i class="fas fa-user"></i> Full Name</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            <div>
                                <label class="form-label"><i class="fas fa-envelope"></i> Email Address</label>
                                <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                <small class="text-muted">Email cannot be changed</small>
                            </div>
                            <div>
                                <label class="form-label"><i class="fas fa-user-tag"></i> Username</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                            </div>
                            <div>
                                <label class="form-label"><i class="fas fa-phone"></i> Phone Number</label>
                                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>">
                            </div>
                            <div class="form-group-full">
                                <label class="form-label"><i class="fas fa-map-marker-alt"></i> Location</label>
                                <textarea name="location" class="form-control" rows="2"><?php echo htmlspecialchars($user['location']); ?></textarea>
                            </div>
                            <div class="form-group-full">
                                <label class="form-label"><i class="fas fa-info-circle"></i> Bio / About</label>
                                <textarea name="bio" class="form-control" rows="3" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($user['bio']); ?></textarea>
                            </div>
                        </div>
                        <button type="submit" name="update_profile" class="btn-update">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </div>
            
            <?php elseif($tab == 'reports' && $user_role != 'super_admin'): ?>
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-file-alt"></i> My Reports</h2>
                </div>
                <div class="card-body">
                    <?php
                    // Get user's daily sales reports
                    $daily_reports = mysqli_query($conn, "SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as total_transactions,
                        SUM(total) as total_revenue,
                        SUM(discount) as total_discount,
                        SUM(payable) as net_revenue
                        FROM sales 
                        WHERE user_id = $user_id 
                        GROUP BY DATE(created_at) 
                        ORDER BY date DESC 
                        LIMIT 7");
                    
                    // Get user's monthly reports
                    $monthly_reports = mysqli_query($conn, "SELECT 
                        DATE_FORMAT(created_at, '%Y-%m') as month,
                        COUNT(*) as total_transactions,
                        SUM(total) as total_revenue,
                        SUM(discount) as total_discount,
                        SUM(payable) as net_revenue
                        FROM sales 
                        WHERE user_id = $user_id 
                        GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
                        ORDER BY month DESC 
                        LIMIT 6");
                    ?>
                    
                    <!-- Daily Reports -->
                    <h3 style="font-size: 16px; margin-bottom: 15px; color: var(--dark);">
                        <i class="fas fa-calendar-day"></i> Daily Reports (Last 7 Days)
                    </h3>
                    <?php if(mysqli_num_rows($daily_reports) > 0): ?>
                        <?php while($report = mysqli_fetch_assoc($daily_reports)): ?>
                        <div class="report-card">
                            <div class="report-header">
                                <div class="report-title">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?php echo date('F j, Y', strtotime($report['date'])); ?>
                                </div>
                                <div class="report-date">
                                    <i class="fas fa-receipt"></i> <?php echo $report['total_transactions']; ?> orders
                                </div>
                            </div>
                            <div class="report-summary">
                                <div class="report-stat">
                                    <div class="report-stat-value">KES <?php echo number_format($report['total_revenue'], 2); ?></div>
                                    <div class="report-stat-label">Revenue</div>
                                </div>
                                <div class="report-stat">
                                    <div class="report-stat-value">KES <?php echo number_format($report['total_discount'], 2); ?></div>
                                    <div class="report-stat-label">Discount</div>
                                </div>
                                <div class="report-stat">
                                    <div class="report-stat-value">KES <?php echo number_format($report['net_revenue'], 2); ?></div>
                                    <div class="report-stat-label">Net Revenue</div>
                                </div>
                            </div>
                            <div class="report-actions">
                                <a href="generate-report.php?type=daily&date=<?php echo $report['date']; ?>" class="btn-report btn-view">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <a href="generate-report.php?type=daily&date=<?php echo $report['date']; ?>&download=pdf" class="btn-report btn-download">
                                    <i class="fas fa-download"></i> Download PDF
                                </a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-line"></i>
                            <h4>No Daily Reports</h4>
                            <p>No sales data available for daily reports</p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Monthly Reports -->
                    <h3 style="font-size: 16px; margin: 30px 0 15px; color: var(--dark);">
                        <i class="fas fa-calendar-month"></i> Monthly Reports
                    </h3>
                    <?php if(mysqli_num_rows($monthly_reports) > 0): ?>
                        <?php while($report = mysqli_fetch_assoc($monthly_reports)): ?>
                        <div class="report-card">
                            <div class="report-header">
                                <div class="report-title">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?php echo date('F Y', strtotime($report['month'] . '-01')); ?>
                                </div>
                                <div class="report-date">
                                    <i class="fas fa-receipt"></i> <?php echo $report['total_transactions']; ?> orders
                                </div>
                            </div>
                            <div class="report-summary">
                                <div class="report-stat">
                                    <div class="report-stat-value">KES <?php echo number_format($report['total_revenue'], 2); ?></div>
                                    <div class="report-stat-label">Revenue</div>
                                </div>
                                <div class="report-stat">
                                    <div class="report-stat-value">KES <?php echo number_format($report['total_discount'], 2); ?></div>
                                    <div class="report-stat-label">Discount</div>
                                </div>
                                <div class="report-stat">
                                    <div class="report-stat-value">KES <?php echo number_format($report['net_revenue'], 2); ?></div>
                                    <div class="report-stat-label">Net Revenue</div>
                                </div>
                            </div>
                            <div class="report-actions">
                                <a href="generate-report.php?type=monthly&month=<?php echo $report['month']; ?>" class="btn-report btn-view">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <a href="generate-report.php?type=monthly&month=<?php echo $report['month']; ?>&download=pdf" class="btn-report btn-download">
                                    <i class="fas fa-download"></i> Download PDF
                                </a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-chart-line"></i>
                            <h4>No Monthly Reports</h4>
                            <p>No sales data available for monthly reports</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php elseif($tab == 'stats' && $user_role != 'super_admin'): ?>
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-chart-pie"></i> My Statistics</h2>
                </div>
                <div class="card-body">
                    <?php
                    $total_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count, SUM(total) as total FROM sales WHERE user_id = $user_id"));
                    $today_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count, SUM(total) as total FROM sales WHERE user_id = $user_id AND DATE(created_at) = CURDATE()"));
                    $total_items = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(si.quantity) as total FROM sale_items si JOIN sales s ON si.sale_id = s.id WHERE s.user_id = $user_id"));
                    $this_month = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count, SUM(total) as total FROM sales WHERE user_id = $user_id AND MONTH(created_at) = MONTH(CURDATE())"));
                    $last_month = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total) as total FROM sales WHERE user_id = $user_id AND MONTH(created_at) = MONTH(CURDATE() - INTERVAL 1 MONTH)"));
                    $growth = $last_month['total'] > 0 ? (($this_month['total'] - $last_month['total']) / $last_month['total']) * 100 : 0;
                    ?>
                    
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-value"><?php echo number_format($total_sales['count'] ?? 0); ?></div>
                            <div class="stat-label">Total Orders</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="stat-value">KES <?php echo number_format($total_sales['total'] ?? 0, 2); ?></div>
                            <div class="stat-label">Total Revenue</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-calendar-day"></i>
                            </div>
                            <div class="stat-value"><?php echo number_format($today_sales['count'] ?? 0); ?></div>
                            <div class="stat-label">Today's Orders</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-boxes"></i>
                            </div>
                            <div class="stat-value"><?php echo number_format($total_items['total'] ?? 0); ?></div>
                            <div class="stat-label">Items Sold</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-calendar-week"></i>
                            </div>
                            <div class="stat-value">KES <?php echo number_format($this_month['total'] ?? 0, 2); ?></div>
                            <div class="stat-label">This Month</div>
                            <?php if($growth != 0): ?>
                                <small style="margin-top: 5px; display: block; color: <?php echo $growth > 0 ? '#27ae60' : '#e74c3c'; ?>">
                                    <?php echo $growth > 0 ? '↑' : '↓'; ?> <?php echo abs(round($growth, 1)); ?>% from last month
                                </small>
                            <?php endif; ?>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-chart-simple"></i>
                            </div>
                            <div class="stat-value">KES <?php echo number_format(($total_sales['total'] / max(1, $total_sales['count'])) ?? 0, 2); ?></div>
                            <div class="stat-label">Avg. Order Value</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php elseif($tab == 'activity' && $user_role != 'super_admin'): ?>
            <div class="content-card">
                <div class="card-header">
                    <h2><i class="fas fa-history"></i> Recent Activity</h2>
                </div>
                <div class="card-body">
                    <?php
                    $sales = mysqli_query($conn, "SELECT * FROM sales WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 15");
                    if(mysqli_num_rows($sales) > 0):
                    ?>
                    <div class="activity-list">
                        <?php while($sale = mysqli_fetch_assoc($sales)): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">
                                    Order Completed - Invoice #<?php echo $sale['invoice_no']; ?>
                                </div>
                                <div class="activity-detail">
                                    Amount: <strong>KES <?php echo number_format($sale['total'], 2); ?></strong>
                                    | Payment: <?php echo ucfirst($sale['payment_method']); ?>
                                    <?php if($sale['discount'] > 0): ?>
                                    | Discount: KES <?php echo number_format($sale['discount'], 2); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-time">
                                    <i class="far fa-clock"></i> <?php echo date('F j, Y \a\t g:i A', strtotime($sale['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-history"></i>
                        <h4>No Activity Yet</h4>
                        <p>Your recent orders will appear here</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function goBack() {
    if (document.referrer && document.referrer !== "") {
        window.location.href = document.referrer;
    } else {
        <?php if($_SESSION['role'] == 'super_admin'): ?>
            window.location.href = 'admin/dashboard.php';
        <?php else: ?>
            window.location.href = 'pos/index.php';
        <?php endif; ?>
    }
}
</script>

<?php include 'includes/footer.php'; ?>