<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $type = mysqli_real_escape_string($conn, $_POST['type']);
    $send_to = $_POST['send_to'];
    $sender_id = $_SESSION['user_id'];
    
    if($send_to == 'all') {
        // Send to all users
        $users = mysqli_query($conn, "SELECT id FROM users");
        $count = 0;
        while($user = mysqli_fetch_assoc($users)) {
            $query = "INSERT INTO notifications (user_id, sender_id, title, message, type) 
                      VALUES ({$user['id']}, $sender_id, '$title', '$message', '$type')";
            if(mysqli_query($conn, $query)) {
                $count++;
            }
        }
        $_SESSION['success'] = "Notification sent to $count users!";
    } elseif($send_to == 'admins') {
        // Send to admin/cashier only
        $users = mysqli_query($conn, "SELECT id FROM users WHERE role = 'admin'");
        $count = 0;
        while($user = mysqli_fetch_assoc($users)) {
            $query = "INSERT INTO notifications (user_id, sender_id, title, message, type) 
                      VALUES ({$user['id']}, $sender_id, '$title', '$message', '$type')";
            if(mysqli_query($conn, $query)) {
                $count++;
            }
        }
        $_SESSION['success'] = "Notification sent to $count admins!";
    } elseif($send_to == 'single') {
        $user_id = $_POST['user_id'];
        $query = "INSERT INTO notifications (user_id, sender_id, title, message, type) 
                  VALUES ($user_id, $sender_id, '$title', '$message', '$type')";
        if(mysqli_query($conn, $query)) {
            $_SESSION['success'] = "Notification sent successfully!";
        } else {
            $_SESSION['error'] = "Error sending notification: " . mysqli_error($conn);
        }
    }
    
    header("Location: view-notifications.php");
    exit();
}

// Get all users for dropdown
$users = mysqli_query($conn, "SELECT id, name, email, role FROM users ORDER BY name");
?>

<style>
/* Notification Form Styles */
.notification-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.notification-card {
    background: white;
    border-radius: 20px;
    border: 1px solid #e9ecef;
    overflow: hidden;
    margin-bottom: 24px;
}

.card-header {
    padding: 20px 24px;
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    color: white;
}

.card-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-body {
    padding: 24px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    font-size: 13px;
    color: #1f2937;
}

.form-group label i {
    margin-right: 8px;
    color: #d35400;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #e1e5e9;
    border-radius: 12px;
    font-size: 14px;
    transition: all 0.2s;
    background: #fafbfc;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #d35400;
    background: white;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.btn-send {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    border: none;
    padding: 12px 28px;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-send:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3);
}

.btn-cancel {
    background: #6c757d;
    color: white;
    border: none;
    padding: 12px 28px;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-cancel:hover {
    background: #5a6268;
}

.preview-box {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 16px;
    margin-top: 20px;
    border: 1px solid #e9ecef;
}

.preview-title {
    font-weight: 600;
    font-size: 14px;
    color: #1f2937;
    margin-bottom: 8px;
}

.preview-message {
    font-size: 13px;
    color: #6b7280;
    margin-bottom: 10px;
    line-height: 1.5;
}

.preview-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
}

.button-group {
    display: flex;
    gap: 12px;
    margin-top: 10px;
}

@media (max-width: 768px) {
    .notification-container {
        padding: 16px;
    }
    
    .button-group {
        flex-direction: column;
    }
    
    .btn-send, .btn-cancel {
        width: 100%;
        justify-content: center;
    }
}
</style>

<div class="with-sidebar">
    <div class="notification-container">
        <div class="notification-card">
            <div class="card-header">
                <h3><i class="fas fa-paper-plane"></i> Send Notification</h3>
            </div>
            <div class="card-body">
                <form method="POST" id="notificationForm">
                    <div class="form-group">
                        <label><i class="fas fa-users"></i> Send To</label>
                        <select name="send_to" id="send_to" class="form-control" required onchange="toggleUserSelect()">
                            <option value="all">📢 All Users</option>
                            <option value="admins">👥 All Admins / Cashiers Only</option>
                            <option value="single">👤 Specific User</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="user_select" style="display: none;">
                        <label><i class="fas fa-user"></i> Select User *</label>
                        <select name="user_id" class="form-control">
                            <option value="">-- Select User --</option>
                            <?php while($user = mysqli_fetch_assoc($users)): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo htmlspecialchars($user['name']); ?> (<?php echo ucfirst($user['role']); ?>) - <?php echo htmlspecialchars($user['email']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Notification Title *</label>
                        <input type="text" name="title" id="title" required placeholder="e.g., Important Update, System Maintenance" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-envelope-open-text"></i> Message *</label>
                        <textarea name="message" id="message" rows="5" required placeholder="Enter your notification message here..." class="form-control"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Notification Type</label>
                        <select name="type" id="type" class="form-control">
                            <option value="info">📘 Information (Blue)</option>
                            <option value="success">✅ Success (Green)</option>
                            <option value="warning">⚠️ Warning (Yellow)</option>
                            <option value="danger">🔴 Urgent (Red)</option>
                        </select>
                    </div>
                    
                    <!-- Live Preview -->
                    <div class="preview-box">
                        <div class="preview-title"><i class="fas fa-eye"></i> Live Preview</div>
                        <div id="preview_title" class="preview-title">Your notification title</div>
                        <div id="preview_message" class="preview-message">Your notification message will appear here...</div>
                        <div id="preview_type">
                            <span class="preview-badge" style="background: #17a2b8; color: white;">Information</span>
                        </div>
                    </div>
                    
                    <div class="button-group">
                        <a href="view-notifications.php" class="btn-cancel">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                        <button type="submit" class="btn-send" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> Send Notification
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle user select dropdown
function toggleUserSelect() {
    var sendTo = document.getElementById('send_to').value;
    var userSelect = document.getElementById('user_select');
    userSelect.style.display = sendTo == 'single' ? 'block' : 'none';
    
    var userSelectInput = userSelect.querySelector('select');
    if(userSelectInput) {
        userSelectInput.required = (sendTo == 'single');
    }
}

// Live preview
document.getElementById('title')?.addEventListener('input', function() {
    document.getElementById('preview_title').textContent = this.value || 'Your notification title';
});

document.getElementById('message')?.addEventListener('input', function() {
    document.getElementById('preview_message').textContent = this.value || 'Your notification message will appear here...';
});

document.getElementById('type')?.addEventListener('change', function() {
    var type = this.value;
    var previewType = document.getElementById('preview_type');
    var badge = previewType.querySelector('span');
    var colors = {
        'info': { bg: '#17a2b8', text: 'Information' },
        'success': { bg: '#10b981', text: 'Success' },
        'warning': { bg: '#f59e0b', text: 'Warning', color: '#333' },
        'danger': { bg: '#ef4444', text: 'Urgent' }
    };
    var color = colors[type];
    badge.style.background = color.bg;
    badge.textContent = color.text;
    if(color.color) badge.style.color = color.color;
    else badge.style.color = 'white';
});

// Form validation
document.getElementById('notificationForm')?.addEventListener('submit', function(e) {
    var title = document.getElementById('title').value.trim();
    var message = document.getElementById('message').value.trim();
    var sendTo = document.getElementById('send_to').value;
    
    if(title === '') {
        e.preventDefault();
        alert('Please enter a notification title');
        return false;
    }
    
    if(message === '') {
        e.preventDefault();
        alert('Please enter a notification message');
        return false;
    }
    
    if(sendTo === 'single') {
        var userId = document.querySelector('select[name="user_id"]').value;
        if(userId === '') {
            e.preventDefault();
            alert('Please select a user to send the notification to');
            return false;
        }
    }
    
    var submitBtn = document.getElementById('submitBtn');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    submitBtn.disabled = true;
    
    return true;
});

// Initialize preview
document.addEventListener('DOMContentLoaded', function() {
    toggleUserSelect();
    if(document.getElementById('title')) {
        document.getElementById('preview_title').textContent = document.getElementById('title').value || 'Your notification title';
    }
    if(document.getElementById('message')) {
        document.getElementById('preview_message').textContent = document.getElementById('message').value || 'Your notification message will appear here...';
    }
});
</script>

<?php include '../includes/footer.php'; ?>