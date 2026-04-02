<?php
require_once 'config/db.php';
if(!isLoggedIn()) redirect('login.php');

$user_id = $_SESSION['user_id'];

// Handle reply to notification
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reply_notification'])) {
    $parent_id = (int)$_POST['parent_id'];
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $title = "RE: " . mysqli_real_escape_string($conn, $_POST['original_title']);
    
    // Get super admin (sender of original notification)
    $original = mysqli_fetch_assoc(mysqli_query($conn, "SELECT sender_id FROM notifications WHERE id = $parent_id"));
    $super_admin_id = $original['sender_id'];
    
    // Insert reply as a new notification
    $query = "INSERT INTO notifications (user_id, sender_id, title, message, type, parent_id, is_replied) 
              VALUES ($super_admin_id, $user_id, '$title', '$message', 'reply', $parent_id, 1)";
    
    if(mysqli_query($conn, $query)) {
        // Mark original as replied
        mysqli_query($conn, "UPDATE notifications SET is_replied = 1 WHERE id = $parent_id");
        $_SESSION['success'] = "Reply sent successfully!";
    } else {
        $_SESSION['error'] = "Error sending reply!";
    }
    header("Location: user-notifications.php");
    exit();
}

// Mark notification as read
if(isset($_GET['mark_read'])) {
    $id = (int)$_GET['mark_read'];
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE id = $id AND user_id = $user_id");
    header("Location: user-notifications.php");
    exit();
}

// Mark all as read
if(isset($_GET['mark_all_read'])) {
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");
    header("Location: user-notifications.php");
    exit();
}

// Delete notification
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM notifications WHERE id = $id AND user_id = $user_id");
    $_SESSION['success'] = "Notification deleted!";
    header("Location: user-notifications.php");
    exit();
}

// Get all notifications for this user
$notifications = mysqli_query($conn, "SELECT n.*, u.name as sender_name 
                                      FROM notifications n 
                                      LEFT JOIN users u ON n.sender_id = u.id 
                                      WHERE n.user_id = $user_id 
                                      ORDER BY n.created_at DESC");

// Get unread count
$unread_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM notifications WHERE user_id = $user_id AND is_read = 0"))['count'];

include 'includes/header.php';

// Include sidebar for super admin
if($_SESSION['role'] == 'super_admin') {
    include 'admin/sidebar.php';
    $main_class = 'with-sidebar';
} else {
    $main_class = '';
}
?>

<style>
/* Notifications Page Styles */
.notifications-container {
    max-width: 1200px;
    margin: 0 auto;
}

.notifications-header {
    margin-bottom: 30px;
}

.stats-row {
    display: flex;
    gap: 20px;
    margin-bottom: 30px;
    flex-wrap: wrap;
}

.stat-box {
    background: white;
    padding: 20px;
    border-radius: 15px;
    flex: 1;
    min-width: 150px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.stat-box i {
    font-size: 32px;
    color: #667eea;
    margin-bottom: 10px;
}

.stat-box h3 {
    font-size: 28px;
    margin: 10px 0;
    color: #333;
}

.stat-box p {
    color: #666;
    margin: 0;
    font-size: 13px;
}

.action-buttons {
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.notification-card {
    background: white;
    border-radius: 12px;
    margin-bottom: 15px;
    padding: 20px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    transition: all 0.3s;
    position: relative;
}

.notification-card:hover {
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.notification-card.unread {
    background: #e8f0fe;
    border-left: 4px solid #667eea;
}

.notification-card.reply {
    background: #f0f7e8;
    border-left: 4px solid #28a745;
    margin-left: 30px;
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
    color: #333;
}

.notification-badge {
    padding: 3px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
}

.badge-info { background: #17a2b8; color: white; }
.badge-success { background: #28a745; color: white; }
.badge-warning { background: #ffc107; color: #333; }
.badge-danger { background: #dc3545; color: white; }
.badge-reply { background: #20c997; color: white; }

.notification-message {
    color: #555;
    margin-bottom: 15px;
    line-height: 1.5;
}

.notification-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    color: #999;
    flex-wrap: wrap;
    gap: 10px;
}

.notification-actions {
    display: flex;
    gap: 10px;
}

.btn-sm {
    padding: 5px 12px;
    font-size: 12px;
    border-radius: 8px;
    cursor: pointer;
    border: none;
    transition: all 0.2s;
}

.btn-outline-primary {
    background: transparent;
    border: 1px solid #667eea;
    color: #667eea;
}

.btn-outline-primary:hover {
    background: #667eea;
    color: white;
}

.btn-outline-danger {
    background: transparent;
    border: 1px solid #dc3545;
    color: #dc3545;
}

.btn-outline-danger:hover {
    background: #dc3545;
    color: white;
}

.btn-primary {
    background: #667eea;
    color: white;
    border: none;
}

.btn-primary:hover {
    background: #5a67d8;
}
.nav-buttons {
    margin-bottom: 20px;
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.nav-buttons .btn-nav {
    padding: 10px 24px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.nav-buttons .btn-nav i {
    font-size: 14px;
}

.nav-buttons .btn-admin {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
}

.nav-buttons .btn-admin:hover {
    transform: translateX(-3px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

.nav-buttons .btn-pos {
    background: #28a745;
    color: white;
    border: none;
}

.nav-buttons .btn-pos:hover {
    background: #218838;
    transform: translateX(-3px);
}

.nav-buttons .btn-back {
    background: #6c757d;
    color: white;
    border: none;
}

.nav-buttons .btn-back:hover {
    background: #5a6268;
    transform: translateX(-3px);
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
    max-width: 550px;
    margin: 60px auto;
    background: white;
    border-radius: 20px;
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

.modal-header-custom {
    padding: 20px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-close {
    background: rgba(0, 0, 0, 0.1);
    border: none;
    font-size: 24px;
    cursor: pointer;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.2s;
}

.modal-close:hover {
    background: rgba(0, 0, 0, 0.2);
    transform: scale(1.1);
}

.modal-body-custom {
    padding: 24px;
    max-height: 60vh;
    overflow-y: auto;
}

.modal-footer-custom {
    padding: 16px 24px;
    background: #f8f9fa;
    border-top: 1px solid #eef2f6;
    display: flex;
    justify-content: flex-end;
    gap: 12px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 14px;
    color: #333;
}

.form-group label i {
    margin-right: 8px;
    color: #667eea;
}

.form-group textarea {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #e1e5e9;
    border-radius: 12px;
    font-size: 14px;
    transition: all 0.2s;
    box-sizing: border-box;
    background: #fafbfc;
    resize: vertical;
    min-height: 120px;
    font-family: inherit;
}

.form-group textarea:focus {
    outline: none;
    border-color: #667eea;
    background: white;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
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

.btn-primary-custom {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.btn-primary-custom:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

.btn-secondary-custom {
    background: #6c757d;
    color: white;
}

.alert {
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Conversation Thread */
.conversation-thread {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #e9ecef;
}

.original-message {
    background: #f8f9fa;
    padding: 12px;
    border-radius: 10px;
    margin-bottom: 15px;
    font-size: 13px;
}

/* Responsive */
@media (max-width: 768px) {
    .stats-row {
        flex-direction: column;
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

/* Blur effect when modal open */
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

<div class="<?php echo $main_class; ?>">
    <div class="notifications-container">
        <div class="notifications-header">
            <h2><i class="fas fa-bell"></i> My Notifications</h2>
            <p class="text-muted">View all notifications and reply to messages from admin</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-row">
            <div class="stat-box">
                <i class="fas fa-envelope"></i>
                <h3><?php echo mysqli_num_rows($notifications); ?></h3>
                <p>Total Notifications</p>
            </div>
            <div class="stat-box">
                <i class="fas fa-envelope-open"></i>
                <h3><?php echo $unread_count; ?></h3>
                <p>Unread</p>
            </div>
            <div class="stat-box">
                <i class="fas fa-reply"></i>
                <h3><?php 
                    $replied = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM notifications WHERE user_id = $user_id AND is_replied = 1"));
                    echo $replied['count'];
                ?></h3>
                <p>Replied</p>
            </div>
        </div>
        <div class="nav-buttons">
                    <?php if($_SESSION['role'] == 'super_admin'): ?>
                        <a href="admin/dashboard.php" class="btn-nav btn-admin">
                            <i class="fas fa-tachometer-alt"></i> Go to Admin Dashboard
                        </a>
                        <a href="admin/users.php" class="btn-nav btn-admin">
                            <i class="fas fa-users"></i> Manage Users
                        </a>
                        <a href="admin/products.php" class="btn-nav btn-admin">
                            <i class="fas fa-boxes"></i> Manage Products
                        </a>
                    <?php else: ?>
                        <a href="pos/index.php" class="btn-nav btn-pos">
                            <i class="fas fa-shopping-cart"></i> Go to POS System
                        </a>
                    <?php endif; ?>
                    <!-- <button onclick="goBack()" class="btn-nav btn-back">
                        <i class="fas fa-arrow-left"></i> Back
                    </button> -->
                </div>
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <?php if($unread_count > 0): ?>
                        <a href="?mark_all_read=1" class="btn-sm btn-primary" onclick="return confirm('Mark all notifications as read?')">
                            <i class="fas fa-check-double"></i> Mark All as Read
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Notifications List -->
                <?php if(mysqli_num_rows($notifications) > 0): ?>
                    <?php while($notif = mysqli_fetch_assoc($notifications)): ?>
                        <div class="notification-card <?php echo $notif['is_read'] ? '' : 'unread'; ?> <?php echo $notif['type'] == 'reply' ? 'reply' : ''; ?>">
                            <div class="notification-header">
                                <div class="notification-title">
                                    <?php echo htmlspecialchars($notif['title']); ?>
                                </div>
                                <div>
                                    <span class="notification-badge badge-<?php echo $notif['type']; ?>">
                                        <?php 
                                        if($notif['type'] == 'reply') echo '<i class="fas fa-reply"></i> Reply';
                                        elseif($notif['type'] == 'info') echo '<i class="fas fa-info-circle"></i> Info';
                                        elseif($notif['type'] == 'success') echo '<i class="fas fa-check-circle"></i> Success';
                                        elseif($notif['type'] == 'warning') echo '<i class="fas fa-exclamation-triangle"></i> Warning';
                                        elseif($notif['type'] == 'danger') echo '<i class="fas fa-bell"></i> Urgent';
                                        else echo ucfirst($notif['type']);
                                        ?>
                                    </span>
                                    <?php if(!$notif['is_read']): ?>
                                        <span class="notification-badge badge-warning" style="background: #ffc107; color: #333;">New</span>
                                    <?php endif; ?>
                                    <?php if($notif['is_replied']): ?>
                                        <span class="notification-badge badge-success"><i class="fas fa-check"></i> Replied</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="notification-message">
                                <?php echo nl2br(htmlspecialchars($notif['message'])); ?>
                            </div>
                            
                            <?php if($notif['parent_id']): ?>
                                <div class="conversation-thread">
                                    <div class="original-message">
                                        <strong><i class="fas fa-reply"></i> Original Message:</strong>
                                        <?php 
                                        $parent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT message FROM notifications WHERE id = {$notif['parent_id']}"));
                                        echo nl2br(htmlspecialchars($parent['message']));
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="notification-footer">
                                <div>
                                    <i class="far fa-clock"></i> <?php echo date('F j, Y g:i A', strtotime($notif['created_at'])); ?>
                                    <?php if($notif['sender_name']): ?>
                                        <i class="fas fa-user ms-3"></i> From: <?php echo htmlspecialchars($notif['sender_name']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="notification-actions">
                                    <?php if(!$notif['is_read']): ?>
                                        <a href="?mark_read=<?php echo $notif['id']; ?>" class="btn-sm btn-outline-primary">
                                            <i class="fas fa-check"></i> Mark Read
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if($notif['type'] != 'reply' && !$notif['is_replied']): ?>
                                        <button class="btn-sm btn-outline-primary" onclick="openReplyModal(<?php echo $notif['id']; ?>, '<?php echo addslashes($notif['title']); ?>')">
                                            <i class="fas fa-reply"></i> Reply
                                        </button>
                                    <?php endif; ?>
                                    
                                    <a href="?delete=<?php echo $notif['id']; ?>" class="btn-sm btn-outline-danger" onclick="return confirm('Delete this notification?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-bell-slash fa-4x mb-3" style="color: #ddd;"></i>
                            <h5>No Notifications</h5>
                            <p class="text-muted">You don't have any notifications yet</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

<!-- Reply Modal -->
<div id="replyModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header-custom" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;">
            <h5><i class="fas fa-reply"></i> Reply to Notification</h5>
            <button class="modal-close" onclick="closeModal('replyModal')" style="color: white;">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body-custom">
                <input type="hidden" name="reply_notification" value="1">
                <input type="hidden" name="parent_id" id="reply_parent_id">
                <input type="hidden" name="original_title" id="reply_original_title">
                
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Subject</label>
                    <input type="text" id="reply_subject" class="form-control" readonly style="background: #f0f0f0;">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Your Message *</label>
                    <textarea name="message" id="reply_message" rows="5" required placeholder="Type your reply here..."></textarea>
                </div>
            </div>
            <div class="modal-footer-custom">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('replyModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary-custom">Send Reply</button>
            </div>
        </form>
    </div>
</div>

<script>
function openReplyModal(id, title) {
    document.getElementById('reply_parent_id').value = id;
    document.getElementById('reply_original_title').value = title;
    document.getElementById('reply_subject').value = 'RE: ' + title;
    document.getElementById('reply_message').value = '';
    document.getElementById('replyModal').style.display = 'block';
    document.body.classList.add('modal-open');
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.classList.remove('modal-open');
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) {
        event.target.style.display = 'none';
        document.body.classList.remove('modal-open');
    }
}

// Close with Escape key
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

<?php include 'includes/footer.php'; ?>