<?php
// Get current page name for active state
$current_page = basename($_SERVER['PHP_SELF']);
// Get base path for correct linking
$base_path = '';
if (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
    $base_path = '';
} else {
    $base_path = 'admin/';
}

// Get counts for badges (with error handling)
$low_stock_count = 0;
$low_stock_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM products WHERE stock <= 5 AND stock > 0");
if($low_stock_result && mysqli_num_rows($low_stock_result) > 0) {
    $low_stock = mysqli_fetch_assoc($low_stock_result);
    $low_stock_count = $low_stock['count'] ?? 0;
}

$active_discount = 0;
$discount_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM discounts WHERE active=1");
if($discount_result && mysqli_num_rows($discount_result) > 0) {
    $active_discount_data = mysqli_fetch_assoc($discount_result);
    $has_active_discount = ($active_discount_data['count'] ?? 0) > 0;
} else {
    $has_active_discount = false;
}

$unread_notifications = 0;
$notif_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
if($notif_result && mysqli_num_rows($notif_result) > 0) {
    $notif_data = mysqli_fetch_assoc($notif_result);
    $unread_notifications = $notif_data['count'] ?? 0;
}
?>
<style>
/* Admin Sidebar Styles - With Scrolling */
.admin-sidebar {
    position: fixed;
    left: 0;
    top: 70px;
    bottom: 0;
    width: 280px;
    background: linear-gradient(180deg, #ffffff 0%, #f8f9fa 100%);
    box-shadow: 2px 0 15px rgba(0,0,0,0.08);
    z-index: 99;
    display: flex;
    flex-direction: column;
    transition: all 0.3s ease;
}

/* Sidebar Header */
.admin-sidebar-header {
    padding: 20px;
    border-bottom: 1px solid #e9ecef;
    background: white;
}

.admin-sidebar-header h5 {
    margin: 0;
    color: #333;
    font-weight: 700;
    font-size: 18px;
}

.admin-sidebar-header p {
    margin: 5px 0 0;
    font-size: 12px;
    color: #6c757d;
}

/* Scrollable Navigation Area */
.admin-sidebar-nav {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 10px 0;
}

/* Custom Scrollbar */
.admin-sidebar-nav::-webkit-scrollbar {
    width: 5px;
}

.admin-sidebar-nav::-webkit-scrollbar-track {
    background: #f1f1f1;
}

.admin-sidebar-nav::-webkit-scrollbar-thumb {
    background: #d35400;
    border-radius: 10px;
}

.admin-sidebar-nav::-webkit-scrollbar-thumb:hover {
    background: #5a67d8;
}

/* Navigation List */
.admin-nav {
    list-style: none;
    padding: 0;
    margin: 0;
}

.admin-nav-item {
    margin: 2px 8px;
    border-radius: 12px;
    transition: all 0.3s ease;
}

.admin-nav-item:hover {
    background: #f0f0f0;
}

.admin-nav-link {
    display: flex;
    align-items: center;
    padding: 12px 16px;
    color: #4a5568;
    text-decoration: none;
    transition: all 0.3s ease;
    gap: 12px;
    border-radius: 12px;
    font-size: 14px;
    font-weight: 500;
}

.admin-nav-link:hover {
    background: rgb(233, 236, 239);
    color: #d35400;
    transform: translateX(5px);
}

.admin-nav-link.active {
    background: linear-gradient(135deg, #d35400 0%, #9a6bca 100%);
    color: white;
    box-shadow: 0 4px 10px rgba(102, 126, 234, 0.3);
}

.admin-nav-link.active i {
    color: white;
}

.admin-nav-link i {
    width: 22px;
    font-size: 18px;
    color: #53525296;
    transition: all 0.3s ease;
}

.admin-nav-link span {
    flex: 1;
}

.admin-nav-badge {
    background: #ff4757;
    color: white;
    border-radius: 20px;
    padding: 2px 8px;
    font-size: 10px;
    font-weight: bold;
    min-width: 20px;
    text-align: center;
}

.admin-nav-badge.success {
    background: #28a745;
}

.admin-nav-badge.warning {
    background: #ffc107;
    color: #333;
}

/* Sidebar Footer */
.admin-sidebar-footer {
    padding: 15px 20px;
    border-top: 1px solid #e9ecef;
    background: white;
    margin-top: auto;
}

.admin-sidebar-footer .admin-nav-link {
    padding: 10px 12px;
    margin: 0;
}

.admin-sidebar-footer .admin-nav-link:hover {
    transform: none;
}

.admin-sidebar-footer .text-danger {
    color: #dc3545 !important;
}

.admin-sidebar-footer .text-danger i {
    color: #dc3545 !important;
}

/* Divider */
.sidebar-divider {
    height: 1px;
    background: #e9ecef;
    margin: 10px 16px;
}

/* Section Title */
.sidebar-section-title {
    padding: 12px 20px 8px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #6c757d;
}

/* Main content adjustment */
.with-sidebar {
    margin-left: 280px;
    padding: 20px;
    min-height: 100vh;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .admin-sidebar {
        transform: translateX(-100%);
        top: 60px;
        width: 280px;
        z-index: 1050;
    }
    
    .admin-sidebar.show {
        transform: translateX(0);
    }
    
    .with-sidebar {
        margin-left: 0;
    }
    
    .sidebar-toggle {
        display: block;
        position: fixed;
        left: 15px;
        top: 80px;
        z-index: 100;
        background: #d35400;
        color: white;
        border: none;
        border-radius: 10px;
        padding: 10px 15px;
        cursor: pointer;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        font-size: 14px;
        font-weight: 500;
    }
    
    .sidebar-toggle i {
        margin-right: 5px;
    }
}

.sidebar-toggle {
    display: none;
}

/* Sidebar overlay for mobile */
.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1040;
}

.sidebar-overlay.show {
    display: block;
}

/* Collapsed state for desktop (optional) */
@media (min-width: 769px) {
    .sidebar-collapsed .admin-sidebar {
        width: 70px;
    }
    
    .sidebar-collapsed .admin-sidebar-header h5,
    .sidebar-collapsed .admin-sidebar-header p,
    .sidebar-collapsed .admin-nav-link span,
    .sidebar-collapsed .admin-nav-badge,
    .sidebar-collapsed .sidebar-section-title {
        display: none;
    }
    
    .sidebar-collapsed .admin-nav-link {
        justify-content: center;
        padding: 12px;
    }
    
    .sidebar-collapsed .admin-nav-link i {
        margin: 0;
        font-size: 20px;
    }
    
    .sidebar-collapsed .with-sidebar {
        margin-left: 70px;
    }
    
    .sidebar-collapse-btn {
        display: block;
    }
}

.sidebar-collapse-btn {
    display: none;
    position: absolute;
    right: -12px;
    top: 20px;
    width: 24px;
    height: 24px;
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 50%;
    cursor: pointer;
    z-index: 100;
    text-align: center;
    line-height: 22px;
    font-size: 12px;
    color: #d35400;
}

.sidebar-collapse-btn:hover {
    background: #d35400;
    color: white;
}
</style>

<!-- Sidebar Toggle Button for Mobile -->
<button class="sidebar-toggle" id="sidebarToggle">
    <i class="fas fa-bars"></i> Menu
</button>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Admin Sidebar -->
<div class="admin-sidebar" id="adminSidebar">
    <!-- Sidebar Header -->
    <div class="admin-sidebar-header">
        <h5>Restaurant Admin</h5>
        <p>Management Dashboard</p>
    </div>
    
    <!-- Scrollable Navigation Area -->
    <div class="admin-sidebar-nav">
        <!-- Main Navigation -->
        <div class="sidebar-section-title">MAIN</div>
        <ul class="admin-nav">
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>dashboard.php" class="admin-nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
        </ul>
    
        
        <!-- Menu Management Section -->
        <div class="sidebar-section-title">MENU MANAGEMENT</div>
        <ul class="admin-nav">
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>categories.php" class="admin-nav-link <?php echo $current_page == 'categories.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tags"></i>
                    <span>Categories</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>products.php" class="admin-nav-link <?php echo $current_page == 'products.php' ? 'active' : ''; ?>">
                    <i class="fas fa-utensils"></i>
                    <span>Menu Items</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>sales.php" class="admin-nav-link <?php echo $current_page == 'sales.php' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Orders</span>
                </a>
            </li>
        </ul>
        <!-- User Management Section -->
        <div class="sidebar-section-title">USER MANAGEMENT</div>
        <ul class="admin-nav">
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>users.php" class="admin-nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Staff Users</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>view-notifications.php" class="admin-nav-link <?php echo $current_page == 'view-notifications.php' ? 'active' : ''; ?>">
                    <i class="fas fa-bell"></i>
                    <span>Notifications</span>
                    <?php if($unread_notifications > 0): ?>
                        <span class="admin-nav-badge"><?php echo $unread_notifications; ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
        
        <!-- Sales & Reports Section -->
        <div class="sidebar-section-title">SALES & REPORTS</div>
        <ul class="admin-nav">
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>discounts.php" class="admin-nav-link <?php echo $current_page == 'discounts.php' ? 'active' : ''; ?>">
                    <i class="fas fa-percent"></i>
                    <span>Discounts</span>
                    <?php if($has_active_discount): ?>
                        <span class="admin-nav-badge success">Active</span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>reports.php" class="admin-nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i>
                    <span>Sales Reports</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="staff.php" class="admin-nav-link">
                    <i class="fas fa-users"></i>
                    <span>Staff Management</span>
                </a>
            </li>
            
        </ul>
        
        <!-- Communication Section -->
        <div class="sidebar-section-title">COMMUNICATION</div>
        <ul class="admin-nav">
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>send-notification.php" class="admin-nav-link <?php echo $current_page == 'send-notification.php' ? 'active' : ''; ?>">
                    <i class="fas fa-paper-plane"></i>
                    <span>Send Notification</span>
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Sidebar Footer -->
    <div class="admin-sidebar-footer">
        <a href="../pos/index.php" class="admin-nav-link">
            <i class="fas fa-shopping-cart"></i>
            <span>Take Order (POS)</span>
        </a>
        
        <div class="sidebar-divider"></div>
        <a href="../logout.php" class="admin-nav-link text-danger">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
    
    <!-- Collapse Button (Optional) -->
    <div class="sidebar-collapse-btn" id="sidebarCollapseBtn">
        <i class="fas fa-chevron-left"></i>
    </div>
</div>

<script>
// Sidebar toggle functionality for mobile
document.getElementById('sidebarToggle')?.addEventListener('click', function() {
    document.getElementById('adminSidebar').classList.toggle('show');
    document.getElementById('sidebarOverlay').classList.toggle('show');
});

// Close sidebar when clicking overlay
document.getElementById('sidebarOverlay')?.addEventListener('click', function() {
    document.getElementById('adminSidebar').classList.remove('show');
    this.classList.remove('show');
});

// Close sidebar on window resize if screen becomes larger
window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        document.getElementById('adminSidebar')?.classList.remove('show');
        document.getElementById('sidebarOverlay')?.classList.remove('show');
    }
});

// Sidebar collapse/expand functionality (optional)
let sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
if (sidebarCollapsed) {
    document.body.classList.add('sidebar-collapsed');
    document.getElementById('sidebarCollapseBtn')?.querySelector('i').classList.remove('fa-chevron-left');
    document.getElementById('sidebarCollapseBtn')?.querySelector('i').classList.add('fa-chevron-right');
}

document.getElementById('sidebarCollapseBtn')?.addEventListener('click', function() {
    document.body.classList.toggle('sidebar-collapsed');
    const isCollapsed = document.body.classList.contains('sidebar-collapsed');
    localStorage.setItem('sidebarCollapsed', isCollapsed);
    
    const icon = this.querySelector('i');
    if (isCollapsed) {
        icon.classList.remove('fa-chevron-left');
        icon.classList.add('fa-chevron-right');
    } else {
        icon.classList.remove('fa-chevron-right');
        icon.classList.add('fa-chevron-left');
    }
});

// Active link highlighting based on current page
document.querySelectorAll('.admin-nav-link').forEach(link => {
    const href = link.getAttribute('href');
    if (href && window.location.href.includes(href) && href !== '#') {
        link.classList.add('active');
        // Remove active from other links in same group
        link.parentElement.parentElement.querySelectorAll('.admin-nav-link').forEach(otherLink => {
            if (otherLink !== link) {
                otherLink.classList.remove('active');
            }
        });
    }
});
</script>