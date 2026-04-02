<?php
require_once '../config/db.php';
require_once '../includes/notifications.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $type = $_POST['type'];
    $send_to = $_POST['send_to'];
    
    if($send_to == 'all') {
        sendNotificationToAllUsers($title, $message, $type);
        $success = "Notification sent to all users!";
    } elseif($send_to == 'admins') {
        sendNotificationToAllUsers($title, $message, $type, 'super_admin');
        $success = "Notification sent to all admins!";
    } elseif($send_to == 'specific') {
        $user_id = $_POST['user_id'];
        sendNotification($user_id, $title, $message, $type);
        $success = "Notification sent!";
    }
}

$users = mysqli_query($conn, "SELECT id, name, email, role FROM users ORDER BY name");
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-bell"></i> Send Notification</h5>
                </div>
                <div class="card-body">
                    <?php if(isset($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label>Notification Title</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label>Message</label>
                            <textarea name="message" class="form-control" rows="4" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label>Notification Type</label>
                            <select name="type" class="form-control">
                                <option value="info">Information</option>
                                <option value="success">Success</option>
                                <option value="warning">Warning</option>
                                <option value="danger">Urgent</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label>Send To</label>
                            <select name="send_to" id="send_to" class="form-control" required onchange="toggleUserSelect()">
                                <option value="all">All Users</option>
                                <option value="admins">All Admins/Cashiers</option>
                                <option value="specific">Specific User</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="user_select" style="display: none;">
                            <label>Select User</label>
                            <select name="user_id" class="form-control">
                                <option value="">Select User</option>
                                <?php while($user = mysqli_fetch_assoc($users)): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['name']); ?> (<?php echo $user['role']; ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Send Notification</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleUserSelect() {
    var sendTo = document.getElementById('send_to').value;
    var userSelect = document.getElementById('user_select');
    userSelect.style.display = sendTo == 'specific' ? 'block' : 'none';
}
</script>

<?php include '../includes/footer.php'; ?>