<?php
if (!isset($_SESSION)) session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Get user info for header
$user_id = $_SESSION['user_id'];
$user_query = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$current_user = mysqli_fetch_assoc($user_query);

// Get unread notifications count
$notification_count = 0;
$notifications_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM notifications WHERE user_id = $user_id AND is_read = 0");
if($notifications_query) {
    $notification_count = mysqli_fetch_assoc($notifications_query)['count'];
}

// Get recent notifications (last 5)
$recent_notifications = mysqli_query($conn, "SELECT n.*, u.name as sender_name 
                                              FROM notifications n 
                                              LEFT JOIN users u ON n.sender_id = u.id 
                                              WHERE n.user_id = $user_id 
                                              ORDER BY n.created_at DESC LIMIT 5");

// Determine base path for assets
$base_path = '';
if (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
    $base_path = '../';
} elseif (strpos($_SERVER['PHP_SELF'], '/pos/') !== false) {
    $base_path = '../';
} else {
    $base_path = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f5f7fa;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            padding-top: 72px;
        }
        
        /* Modern White Header */
        .modern-header {
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05), 0 1px 2px rgba(0, 0, 0, 0.03);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 9999;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            backdrop-filter: blur(0);
            border-bottom: 1px solid #eef2f6;
        }
        
        /* Logo Area */
        .logo-area {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(102, 126, 234, 0.2);
        }
        
        .logo-icon i {
            font-size: 20px;
            color: white;
        }
        
        .logo-text h3 {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a2e;
            margin: 0;
            letter-spacing: -0.3px;
        }
        
        .logo-text p {
            font-size: 10px;
            font-weight: 500;
            color: #6c757d;
            margin: 0;
            letter-spacing: 0.3px;
        }
        
        /* Navigation Menu */
        .nav-menu {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f8f9fa;
            padding: 4px;
            border-radius: 40px;
        }
        
        .nav-link-custom {
            padding: 8px 20px;
            color: #4a5568;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            border-radius: 32px;
            transition: all 0.2s ease;
        }
        
        .nav-link-custom:hover {
            background: #e9ecef;
            color: #d35400;
        }
        
        .nav-link-custom.active {
            background: #ffffff;
            color: #d35400;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        /* Header Actions */
        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        /* Notification Icon */
        .notification-wrapper {
            position: relative;
        }
        
        .notification-btn {
            background: #f8f9fa;
            border: none;
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            color: #4a5568;
            font-size: 18px;
        }
        
        .notification-btn:hover {
            background: #e9ecef;
            color: #d35400;
        }
        
        .notification-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 10px;
            font-weight: 600;
            min-width: 18px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        /* Dropdown Menu */
        .dropdown-menu-modern {
            background: white;
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-top: 12px;
            min-width: 360px;
            overflow: hidden;
            animation: dropdownFade 0.2s ease;
            padding: 0;
        }
        
        @keyframes dropdownFade {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .dropdown-header-modern {
            padding: 16px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #eef2f6;
        }
        
        .dropdown-header-modern strong {
            font-size: 14px;
            color: #1a1a2e;
        }
        
        .mark-all-btn {
            background: none;
            border: none;
            color: #d35400;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 8px;
            transition: all 0.2s;
        }
        
        .mark-all-btn:hover {
            background: rgba(102, 126, 234, 0.1);
        }
        
        .notification-dropdown {
            max-height: 380px;
            overflow-y: auto;
        }
        
        .notification-item-modern {
            padding: 14px 20px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .notification-item-modern:hover {
            background: #fafbfc;
        }
        
        .notification-item-modern.unread {
            background: #f0f4ff;
        }
        
        .notification-title-modern {
            font-weight: 600;
            font-size: 13px;
            color: #1a1a2e;
            margin-bottom: 4px;
        }
        
        .notification-message-modern {
            font-size: 12px;
            color: #6c757d;
            margin-bottom: 6px;
            line-height: 1.4;
        }
        
        .notification-time-modern {
            font-size: 10px;
            color: #adb5bd;
        }
        
        .view-all-link {
            padding: 12px 20px;
            text-align: center;
            border-top: 1px solid #eef2f6;
            background: #fafbfc;
        }
        
        .view-all-link a {
            color: #d35400;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
        }
        
        .view-all-link a:hover {
            text-decoration: underline;
        }
        
        /* Profile Dropdown */
        .profile-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f8f9fa;
            border: none;
            padding: 6px 12px 6px 8px;
            border-radius: 40px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .profile-btn:hover {
            background: #e9ecef;
        }
        
        .profile-avatar-modern {
            width: 34px;
            height: 34px;
            background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 14px;
        }
        
        .profile-info-modern {
            text-align: left;
        }
        
        .profile-name-modern {
            font-size: 13px;
            font-weight: 600;
            color: #1a1a2e;
            margin: 0;
        }
        
        .profile-role-modern {
            font-size: 10px;
            color: #6c757d;
            margin: 0;
        }
        
        .profile-dropdown-modern {
            min-width: 280px;
            border-radius: 16px;
            border: none;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-top: 12px;
            padding: 8px 0;
        }
        
        .profile-header-modern {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #eef2f6;
        }
        
        .profile-avatar-large {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 28px;
            color: white;
        }
        
        .profile-name-large {
            font-size: 16px;
            font-weight: 600;
            color: #1a1a2e;
            margin-bottom: 4px;
        }
        
        .profile-email-large {
            font-size: 12px;
            color: #6c757d;
        }
        
        .dropdown-item-modern {
            padding: 10px 20px;
            color: #4a5568;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s;
            font-size: 13px;
        }
        
        .dropdown-item-modern:hover {
            background: #f8f9fa;
            color: #d35400;
        }
        
        .dropdown-item-modern i {
            width: 18px;
            font-size: 14px;
            color: #6c757d;
        }
        
        .dropdown-item-modern:hover i {
            color: #d35400;
        }
        
        .dropdown-divider-modern {
            height: 1px;
            background: #eef2f6;
            margin: 8px 0;
        }
        
        .text-danger-custom {
            color: #ef4444 !important;
        }
        
        .text-danger-custom i {
            color: #ef4444 !important;
        }
        
        /* Main Content */
        .main-content {
            padding: 24px 32px;
            min-height: calc(100vh - 72px);
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            body {
                padding-top: 64px;
            }
            
            .modern-header {
                padding: 0 16px;
                height: 64px;
            }
            
            .logo-text p {
                display: none;
            }
            
            .logo-icon {
                width: 34px;
                height: 34px;
            }
            
            .logo-icon i {
                font-size: 16px;
            }
            
            .logo-text h3 {
                font-size: 16px;
            }
            
            .nav-menu {
                display: none;
            }
            
            .profile-info-modern {
                display: none;
            }
            
            .profile-btn {
                padding: 6px;
            }
            
            .main-content {
                padding: 16px;
            }
            
            .dropdown-menu-modern {
                position: fixed !important;
                right: 12px !important;
                left: auto !important;
                top: 60px !important;
                min-width: 320px;
            }
            
            .profile-dropdown-modern {
                position: fixed !important;
                right: 12px !important;
                left: auto !important;
                top: 60px !important;
                min-width: 280px;
            }
        }
        
        /* Print Styles */
        @media print {
            .modern-header {
                display: none !important;
            }
            body {
                padding-top: 0;
            }
        }
        
        /* Custom Scrollbar */
        .notification-dropdown::-webkit-scrollbar {
            width: 4px;
        }
        
        .notification-dropdown::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        .notification-dropdown::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<!-- Modern Header -->
<header class="modern-header">
    <!-- Logo -->
    <div class="logo-area">
        <div class="logo-icon">
            <i class="fas fa-store"></i>
        </div>
        <div class="logo-text">
            <h3>My Point of Sale</h3>
            <p>Management System</p>
        </div>
    </div>
    
    <!-- Navigation Menu -->
    <div class="nav-menu">
        <?php if($_SESSION['role'] == 'super_admin'): ?>
            <a href="<?php echo $base_path; ?>admin/dashboard.php" class="nav-link-custom">Dashboard</a>
        <?php else: ?>
            <a href="<?php echo $base_path; ?>pos/index.php" class="nav-link-custom">POS System</a>
        <?php endif; ?>
    </div>
    
    <!-- Header Actions -->
    <div class="header-actions">
        <!-- Notifications -->
        <div class="notification-wrapper">
            <button class="notification-btn" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-bell"></i>
                <?php if($notification_count > 0): ?>
                    <span class="notification-badge"><?php echo $notification_count; ?></span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-modern dropdown-menu-end">
                <div class="dropdown-header-modern d-flex justify-content-between align-items-center">
                    <strong><i class="fas fa-bell me-2"></i> Notifications</strong>
                    <?php if($notification_count > 0): ?>
                        <button class="mark-all-btn" onclick="markAllAsRead()">Mark all read</button>
                    <?php endif; ?>
                </div>
                <div class="notification-dropdown">
                    <?php if(mysqli_num_rows($recent_notifications) > 0): ?>
                        <?php while($notification = mysqli_fetch_assoc($recent_notifications)): ?>
                            <div class="notification-item-modern <?php echo $notification['is_read'] ? '' : 'unread'; ?>" 
                                 onclick="markAsRead(<?php echo $notification['id']; ?>)">
                                <div class="notification-title-modern">
                                    <?php echo htmlspecialchars($notification['title']); ?>
                                    <?php if($notification['sender_name']): ?>
                                        <span class="text-muted ms-1" style="font-size: 10px;">from <?php echo htmlspecialchars($notification['sender_name']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="notification-message-modern">
                                    <?php echo htmlspecialchars(substr($notification['message'], 0, 80)); ?>
                                </div>
                                <div class="notification-time-modern">
                                    <i class="far fa-clock me-1"></i> <?php echo timeAgo($notification['created_at']); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-bell-slash fa-2x mb-2" style="color: #cbd5e1;"></i>
                            <p class="mb-0" style="font-size: 13px; color: #6c757d;">No notifications</p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="view-all-link">
                    <a href="<?php echo $base_path; ?>user-notifications.php">View All Notifications <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
        
        <!-- Profile Dropdown -->
        <div class="dropdown">
            <button class="profile-btn" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="profile-avatar-modern">
                    <i class="fas fa-user"></i>
                </div>
                <div class="profile-info-modern">
                    <p class="profile-name-modern"><?php echo htmlspecialchars($current_user['name']); ?></p>
                    <p class="profile-role-modern"><?php echo ucfirst(str_replace('_', ' ', $current_user['role'])); ?></p>
                </div>
                <i class="fas fa-chevron-down" style="color: #6c757d; font-size: 12px;"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end profile-dropdown-modern">
                <div class="profile-header-modern">
                    <div class="profile-avatar-large">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="profile-name-large"><?php echo htmlspecialchars($current_user['name']); ?></div>
                    <div class="profile-email-large"><?php echo htmlspecialchars($current_user['email']); ?></div>
                </div>
                <a class="dropdown-item-modern" href="<?php echo $base_path; ?>profile.php">
                    <i class="fas fa-user"></i> My Profile
                </a>
                <!-- <a class="dropdown-item-modern" href="<?php echo $base_path; ?>user-notifications.php">
                    <i class="fas fa-bell"></i> Notifications
                    <?php if($notification_count > 0): ?>
                        <span class="badge bg-danger float-end" style="background: #ef4444 !important;"><?php echo $notification_count; ?></span>
                    <?php endif; ?>
                </a> -->
                <a class="dropdown-item-modern" href="<?php echo $base_path; ?>change-password.php">
                    <i class="fas fa-key"></i> Change Password
                </a>
                <div class="dropdown-divider-modern"></div>
                <a class="dropdown-item-modern text-danger-custom" href="<?php echo $base_path; ?>logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>
</header>

<div class="main-content">

<script>
function markAsRead(notificationId) {
    fetch('<?php echo $base_path; ?>mark-notification-read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'notification_id=' + notificationId
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        }
    });
}

function markAllAsRead() {
    fetch('<?php echo $base_path; ?>mark-all-notifications-read.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        }
    });
}

// Fix dropdown z-index issue
document.addEventListener('DOMContentLoaded', function() {
    var dropdowns = document.querySelectorAll('.dropdown-toggle');
    dropdowns.forEach(function(dropdown) {
        dropdown.addEventListener('shown.bs.dropdown', function() {
            var menu = this.nextElementSibling;
            if (menu) {
                menu.style.zIndex = '10000';
            }
        });
    });
});
</script>

<?php
// Helper function for time ago
function timeAgo($timestamp) {
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    
    $minutes = round($time_difference / 60);
    $hours = round($time_difference / 3600);
    $days = round($time_difference / 86400);
    $weeks = round($time_difference / 604800);
    $months = round($time_difference / 2629440);
    $years = round($time_difference / 31553280);
    
    if($time_difference <= 60) {
        return "Just now";
    } elseif($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } elseif($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } elseif($days <= 7) {
        return ($days == 1) ? "yesterday" : "$days days ago";
    } elseif($weeks <= 4.3) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } elseif($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}
?>