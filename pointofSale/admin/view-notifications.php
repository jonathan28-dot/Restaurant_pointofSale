<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Mark notification as read
if(isset($_GET['mark_read'])) {
    $id = $_GET['mark_read'];
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE id = $id");
    header("Location: view-notifications.php");
    exit();
}

// Mark all as read
if(isset($_GET['mark_all_read'])) {
    mysqli_query($conn, "UPDATE notifications SET is_read = 1");
    header("Location: view-notifications.php");
    exit();
}

// Delete notification
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM notifications WHERE id = $id");
    $_SESSION['success'] = "Notification deleted!";
    header("Location: view-notifications.php");
    exit();
}

// Get all notifications with user info
$notifications = mysqli_query($conn, "SELECT n.*, u.name as user_name, u.email as user_email, 
                                      s.name as sender_name
                                      FROM notifications n 
                                      JOIN users u ON n.user_id = u.id 
                                      LEFT JOIN users s ON n.sender_id = s.id
                                      ORDER BY n.created_at DESC");

// Get statistics
$total_notifications = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM notifications"))['count'];
$unread_notifications = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM notifications WHERE is_read = 0"))['count'];

include '../includes/header.php';
include 'sidebar.php';
?>

<style>
/* Toast Notification */
.toast-notification {
    position: fixed;
    top: 80px;
    right: 20px;
    background: white;
    border-radius: 12px;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    z-index: 10001;
    animation: slideInRight 0.3s ease-out;
    max-width: 350px;
}

.toast-notification.success {
    border-left: 4px solid #10b981;
}

.toast-icon {
    font-size: 20px;
    color: #10b981;
}

.toast-content {
    flex: 1;
}

.toast-title {
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 2px;
}

.toast-message {
    font-size: 12px;
    color: #6b7280;
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(100px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.notifications-container {
    padding: 20px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 24px;
}

.stat-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    border: 1px solid #e9ecef;
    text-align: center;
}

.stat-value {
    font-size: 32px;
    font-weight: 700;
    color: #d35400;
    margin: 10px 0;
}

.stat-label {
    font-size: 13px;
    color: #6b7280;
}

.filter-section {
    background: white;
    border-radius: 16px;
    padding: 16px 20px;
    margin-bottom: 20px;
    border: 1px solid #e9ecef;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 8px 20px;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
}

.filter-btn.active {
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    color: white;
    border-color: transparent;
}

.notification-card {
    background: white;
    border-radius: 16px;
    margin-bottom: 15px;
    padding: 20px;
    border: 1px solid #e9ecef;
    transition: all 0.2s;
    position: relative;
}

.notification-card:hover {
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.notification-card.unread {
    background: #eef2ff;
    border-left: 4px solid #d35400;
}

.notification-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
    flex-wrap: wrap;
    gap: 10px;
}

.notification-title {
    font-size: 16px;
    font-weight: 600;
    color: #1f2937;
}

.notification-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
}

.badge-info { background: #e0f2fe; color: #0369a1; }
.badge-success { background: #d1fae5; color: #065f46; }
.badge-warning { background: #fed7aa; color: #9b2c1d; }
.badge-danger { background: #fee2e2; color: #991b1b; }

.notification-message {
    color: #4b5563;
    margin-bottom: 12px;
    line-height: 1.5;
}

.notification-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    color: #6b7280;
    flex-wrap: wrap;
    gap: 10px;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 8px;
}

.user-avatar {
    width: 28px;
    height: 28px;
    background: #eef2ff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    color: #d35400;
}

.notification-actions {
    display: flex;
    gap: 12px;
}

.notification-actions a {
    color: #6b7280;
    text-decoration: none;
    font-size: 12px;
    transition: color 0.2s;
}

.notification-actions a:hover {
    color: #d35400;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #6b7280;
}

.empty-state i {
    font-size: 64px;
    margin-bottom: 16px;
    opacity: 0.5;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .notification-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .notification-footer {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<div class="with-sidebar">
    <div class="notifications-container">
        <!-- Toast Container -->
        <div id="toastContainer"></div>
        
        <?php if(isset($_SESSION['success'])): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    showToast('<?php echo $_SESSION['success']; ?>', 'success');
                });
            </script>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="fas fa-bell"></i> All Notifications</h2>
                <p class="text-muted">View and manage all notifications sent to users</p>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-envelope fa-2x" style="color: #d35400;"></i>
                <div class="stat-value"><?php echo $total_notifications; ?></div>
                <div class="stat-label">Total Notifications</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-envelope-open fa-2x" style="color: #10b981;"></i>
                <div class="stat-value"><?php echo $total_notifications - $unread_notifications; ?></div>
                <div class="stat-label">Read Notifications</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-envelope fa-2x" style="color: #f59e0b;"></i>
                <div class="stat-value"><?php echo $unread_notifications; ?></div>
                <div class="stat-label">Unread Notifications</div>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="filter-section">
            <a href="send-notification.php" class="btn-filter" style="background: #d35400; color: white; border-color: #d35400;">
                <i class="fas fa-plus"></i> Send New Notification
            </a>
            <?php if($unread_notifications > 0): ?>
                <a href="?mark_all_read=1" class="btn-filter" onclick="return confirm('Mark all notifications as read?')">
                    <i class="fas fa-check-double"></i> Mark All as Read
                </a>
            <?php endif; ?>
            <button class="btn-filter" onclick="filterNotifications('all')">All</button>
            <button class="btn-filter" onclick="filterNotifications('unread')">Unread</button>
            <button class="btn-filter" onclick="filterNotifications('read')">Read</button>
        </div>
        
        <!-- Notifications List -->
        <?php if(mysqli_num_rows($notifications) > 0): ?>
            <?php while($notif = mysqli_fetch_assoc($notifications)): ?>
                <div class="notification-card <?php echo $notif['is_read'] ? '' : 'unread'; ?>" data-read="<?php echo $notif['is_read']; ?>">
                    <div class="notification-header">
                        <div class="notification-title">
                            <?php echo htmlspecialchars($notif['title']); ?>
                        </div>
                        <div>
                            <span class="notification-badge badge-<?php echo $notif['type']; ?>">
                                <?php 
                                if($notif['type'] == 'info') echo '📘 Info';
                                elseif($notif['type'] == 'success') echo '✅ Success';
                                elseif($notif['type'] == 'warning') echo '⚠️ Warning';
                                elseif($notif['type'] == 'danger') echo '🔴 Urgent';
                                else echo ucfirst($notif['type']);
                                ?>
                            </span>
                            <?php if(!$notif['is_read']): ?>
                                <span class="notification-badge" style="background: #ffc107; color: #333;">New</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="notification-message">
                        <?php echo nl2br(htmlspecialchars($notif['message'])); ?>
                    </div>
                    
                    <div class="notification-footer">
                        <div class="user-info">
                            <div class="user-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <strong><?php echo htmlspecialchars($notif['user_name']); ?></strong>
                                <br>
                                <small><?php echo htmlspecialchars($notif['user_email']); ?></small>
                            </div>
                        </div>
                        <div>
                            <i class="far fa-clock"></i> <?php echo date('F j, Y g:i A', strtotime($notif['created_at'])); ?>
                            <?php if($notif['sender_name']): ?>
                                <br><small>Sent by: <?php echo htmlspecialchars($notif['sender_name']); ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="notification-actions">
                            <?php if(!$notif['is_read']): ?>
                                <a href="?mark_read=<?php echo $notif['id']; ?>" title="Mark as read">
                                    <i class="fas fa-check-circle"></i> Mark Read
                                </a>
                            <?php endif; ?>
                            <a href="?delete=<?php echo $notif['id']; ?>" onclick="return confirm('Delete this notification?')" title="Delete">
                                <i class="fas fa-trash-alt"></i> Delete
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-bell-slash"></i>
                <h4>No Notifications</h4>
                <p>No notifications have been sent yet</p>
                <a href="send-notification.php" class="btn-filter" style="display: inline-block; margin-top: 15px; background: #d35400; color: white;">
                    <i class="fas fa-plus"></i> Send First Notification
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Toast notification function
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast-notification ${type}`;
    
    toast.innerHTML = `
        <i class="fas fa-check-circle toast-icon"></i>
        <div class="toast-content">
            <div class="toast-title">Success!</div>
            <div class="toast-message">${message}</div>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100px)';
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 3000);
}

function filterNotifications(type) {
    let cards = document.querySelectorAll('.notification-card');
    let visibleCount = 0;
    
    cards.forEach(card => {
        if(type === 'all') {
            card.style.display = 'block';
            visibleCount++;
        } else if(type === 'unread') {
            if(card.classList.contains('unread')) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        } else if(type === 'read') {
            if(!card.classList.contains('unread')) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        }
    });
    
    // Update active button
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
}
</script>

<?php include '../includes/footer.php'; ?>