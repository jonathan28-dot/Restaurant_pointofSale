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
/* Admin Sidebar Styles - Desktop Normal View */
.admin-sidebar {
    position: fixed;
    left: 0;
    top: 72px;
    bottom: 0;
    width: 280px;
    background: linear-gradient(180deg, #ffffff 0%, #f8f9fa 100%);
    box-shadow: 2px 0 15px rgba(0,0,0,0.08);
    z-index: 99;
    display: flex;
    flex-direction: column;
    transition: width 0.3s ease;
    overflow-x: hidden;
}

/* Sidebar Header */
.admin-sidebar-header {
    padding: 20px;
    border-bottom: 1px solid #e9ecef;
    background: white;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.admin-sidebar-header h5 {
    margin: 0;
    color: #333;
    font-weight: 700;
    font-size: 18px;
    transition: all 0.3s ease;
}

.admin-sidebar-header p {
    margin: 5px 0 0;
    font-size: 12px;
    color: #6c757d;
    transition: all 0.3s ease;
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
    white-space: nowrap;
}

.admin-nav-link:hover {
    background: rgb(233, 236, 239);
    color: #d35400;
}

.admin-nav-link.active {
    background: linear-gradient(135deg, #d35400 0%, #9a6bca 100%);
    color: white;
    box-shadow: 0 4px 10px rgba(211, 84, 0, 0.3);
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
    transition: all 0.3s ease;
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
    transition: all 0.3s ease;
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
    transition: all 0.3s ease;
}

.admin-sidebar-footer .admin-nav-link {
    padding: 10px 12px;
    margin: 0;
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
    transition: all 0.3s ease;
}

/* Section Title */
.sidebar-section-title {
    padding: 12px 20px 8px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #6c757d;
    transition: all 0.3s ease;
    white-space: nowrap;
}

/* Main content adjustment */
.with-sidebar {
    margin-left: 280px;
    padding: 20px;
    min-height: 100vh;
    transition: margin-left 0.3s ease;
}

/* ============================================ */
/* COLLAPSED SIDEBAR - ONLY ICONS */
/* ============================================ */
.sidebar-collapsed .admin-sidebar {
    width: 80px;
}

.sidebar-collapsed .admin-sidebar-header h5,
.sidebar-collapsed .admin-sidebar-header p,
.sidebar-collapsed .admin-nav-link span,
.sidebar-collapsed .admin-nav-badge,
.sidebar-collapsed .sidebar-section-title,
.sidebar-collapsed .sidebar-divider {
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

.sidebar-collapsed .admin-sidebar-footer .admin-nav-link span {
    display: none;
}

.sidebar-collapsed .admin-sidebar-footer {
    padding: 15px 0;
}

.sidebar-collapsed .admin-nav-item {
    margin: 2px 0;
}

.sidebar-collapsed .with-sidebar {
    margin-left: 80px;
}

/* ============================================ */
/* COLLAPSE BUTTON - FIXED POSITION */
/* ============================================ */
.sidebar-collapse-btn {
    position: fixed;
    left: 268px;
    top: 85px;
    width: 28px;
    height: 28px;
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    border: none;
    border-radius: 50%;
    cursor: pointer;
    z-index: 1000;
    text-align: center;
    line-height: 28px;
    font-size: 12px;
    color: white;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    display: flex;
    align-items: center;
    justify-content: center;
}

.sidebar-collapse-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(211, 84, 0, 0.4);
}

/* When sidebar is collapsed, move button */
.sidebar-collapsed .sidebar-collapse-btn {
    left: 68px;
}

/* ============================================ */
/* MOBILE RESPONSIVE - ONLY FOR SMALL DEVICES */
/* ============================================ */
@media (max-width: 992px) {
    /* Sidebar becomes hidden by default */
    .admin-sidebar {
        transform: translateX(-100%);
        top: 64px;
        width: 280px;
        z-index: 1050;
        box-shadow: 2px 0 20px rgba(0,0,0,0.15);
        transition: transform 0.3s ease;
    }
    
    /* Remove collapsed style on mobile */
    .sidebar-collapsed .admin-sidebar {
        width: 280px;
        transform: translateX(-100%);
    }
    
    .sidebar-collapsed .admin-sidebar.open {
        transform: translateX(0);
    }
    
    .sidebar-collapsed .with-sidebar {
        margin-left: 0;
    }
    
    /* When open class is added */
    .admin-sidebar.open {
        transform: translateX(0);
    }
    
    /* Main content full width */
    .with-sidebar {
        margin-left: 0;
    }
    
    /* Hamburger button visible only on mobile */
    .hamburger-btn {
        display: flex !important;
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
    
    /* Hide collapse button on mobile */
    .sidebar-collapse-btn {
        display: none !important;
    }
}

/* Desktop - hide hamburger button and overlay */
@media (min-width: 993px) {
    .hamburger-btn {
        display: none !important;
    }
    
    .sidebar-overlay {
        display: none !important;
    }
    
    .sidebar-close-btn {
        display: none !important;
    }
}

/* Hamburger Menu Button Style */
.hamburger-btn {
    background: none;
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    color: #4a5568;
    font-size: 20px;
    margin-left: auto;
    order: 2;
}

.hamburger-btn:hover {
    background: #f0f0f0;
    color: #d35400;
}

/* Sidebar close button (only on mobile) */
.sidebar-close-btn {
    background: none;
    border: none;
    font-size: 20px;
    cursor: pointer;
    color: #6c757d;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    transition: all 0.2s;
}

.sidebar-close-btn:hover {
    background: #f0f0f0;
    color: #d35400;
}

/* Adjust header actions for mobile */
@media (max-width: 992px) {
    .header-actions {
        order: 1;
    }
    
    .hamburger-btn {
        order: 3;
    }
    
    .logo-area {
        order: 0;
        flex: 1;
    }
}

/* Adjust header logo area for hamburger */
.modern-header .logo-area {
    display: flex;
    align-items: center;
    gap: 8px;
}

.modern-header .header-actions {
    display: flex;
    align-items: center;
    gap: 16px;
}
</style>

<!-- Sidebar Overlay (only for mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Admin Sidebar -->
<div class="admin-sidebar" id="adminSidebar">
    <!-- Sidebar Header -->
    <div class="admin-sidebar-header">
        <div>
            <h5>Restaurant Admin</h5>
            <p>Management Dashboard</p>
        </div>
        <button class="sidebar-close-btn" id="sidebarCloseBtn">
            <i class="fas fa-times"></i>
        </button>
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
                    <span>Sales</span>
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
                <a href="<?php echo $base_path; ?>staff.php" class="admin-nav-link <?php echo $current_page == 'staff.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-tie"></i>
                    <span>Staff Management</span>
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
        
        <!-- Promotions Section -->
        <div class="sidebar-section-title">PROMOTIONS</div>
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
        </ul>
        
        <!-- Reports Section -->
        <div class="sidebar-section-title">REPORTS</div>
        <ul class="admin-nav">
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>sales-summary.php" class="admin-nav-link <?php echo $current_page == 'sales-summary.php' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Sales Summary</span>
                </a>
            </li>
            <li class="admin-nav-item">
                <a href="<?php echo $base_path; ?>reports.php" class="admin-nav-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-line"></i>
                    <span>Sales Reports</span>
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
    
    <!-- Collapse Button -->
    <div class="sidebar-collapse-btn" id="sidebarCollapseBtn">
        <i class="fas fa-chevron-left"></i>
    </div>
</div>

<script>
// Desktop Sidebar Collapse Functionality
function initDesktopSidebar() {
    if(window.innerWidth > 992) {
        // Check localStorage for saved state
        let sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        const collapseBtn = document.getElementById('sidebarCollapseBtn');
        
        if(sidebarCollapsed) {
            document.body.classList.add('sidebar-collapsed');
            if(collapseBtn) {
                const icon = collapseBtn.querySelector('i');
                icon.classList.remove('fa-chevron-left');
                icon.classList.add('fa-chevron-right');
            }
        }
        
        // Collapse button click
        if(collapseBtn) {
            collapseBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                document.body.classList.toggle('sidebar-collapsed');
                const isCollapsed = document.body.classList.contains('sidebar-collapsed');
                localStorage.setItem('sidebarCollapsed', isCollapsed);
                
                const icon = this.querySelector('i');
                if(isCollapsed) {
                    icon.classList.remove('fa-chevron-left');
                    icon.classList.add('fa-chevron-right');
                } else {
                    icon.classList.remove('fa-chevron-right');
                    icon.classList.add('fa-chevron-left');
                }
            });
        }
    }
}

// Mobile Sidebar Functionality (hamburger menu)
function initMobileSidebar() {
    if(window.innerWidth <= 992) {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const closeBtn = document.getElementById('sidebarCloseBtn');
        
        // Add hamburger button to header after profile
        const headerActions = document.querySelector('.header-actions');
        if(headerActions && !document.querySelector('.hamburger-btn')) {
            const hamburgerBtn = document.createElement('button');
            hamburgerBtn.className = 'hamburger-btn';
            hamburgerBtn.innerHTML = '<i class="fas fa-bars"></i>';
            hamburgerBtn.onclick = function(e) {
                e.stopPropagation();
                sidebar.classList.add('open');
                overlay.classList.add('show');
                document.body.style.overflow = 'hidden';
            };
            headerActions.appendChild(hamburgerBtn);
        }
        
        // Close sidebar function
        function closeSidebar() {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
            document.body.style.overflow = '';
        }
        
        // Close button click
        if(closeBtn) {
            closeBtn.onclick = closeSidebar;
        }
        
        // Overlay click
        if(overlay) {
            overlay.onclick = closeSidebar;
        }
        
        // Escape key
        document.addEventListener('keydown', function(e) {
            if(e.key === 'Escape' && sidebar.classList.contains('open')) {
                closeSidebar();
            }
        });
    }
}

// Run on load
if(document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        initDesktopSidebar();
        initMobileSidebar();
    });
} else {
    initDesktopSidebar();
    initMobileSidebar();
}

// Handle window resize
window.addEventListener('resize', function() {
    if(window.innerWidth > 992) {
        // Remove hamburger button if exists
        const hamburgerBtn = document.querySelector('.hamburger-btn');
        if(hamburgerBtn) hamburgerBtn.remove();
        
        // Reset mobile sidebar state
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if(sidebar) sidebar.classList.remove('open');
        if(overlay) overlay.classList.remove('show');
        document.body.style.overflow = '';
        
        // Re-init desktop sidebar
        initDesktopSidebar();
    } else if(window.innerWidth <= 992 && !document.querySelector('.hamburger-btn')) {
        // Remove desktop collapsed class on mobile
        document.body.classList.remove('sidebar-collapsed');
        
        // Re-add hamburger button when resizing to mobile
        initMobileSidebar();
    }
});

// Active link highlighting
document.querySelectorAll('.admin-nav-link').forEach(link => {
    const href = link.getAttribute('href');
    if(href && window.location.href.includes(href) && href !== '#' && href !== '') {
        document.querySelectorAll('.admin-nav-link').forEach(l => l.classList.remove('active'));
        link.classList.add('active');
    }
});
</script>