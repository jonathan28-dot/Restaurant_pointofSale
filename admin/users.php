<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Handle Add/Edit/Delete/Password Change
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['action'])) {
        if($_POST['action'] == 'add') {
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $username = mysqli_real_escape_string($conn, $_POST['username']);
            $email = mysqli_real_escape_string($conn, $_POST['email']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $role = $_POST['role'];
            $phone = mysqli_real_escape_string($conn, $_POST['phone']);
            $location = mysqli_real_escape_string($conn, $_POST['location']);
            
            $query = "INSERT INTO users (name, username, email, password, role, phone, location) 
                      VALUES ('$name', '$username', '$email', '$password', '$role', '$phone', '$location')";
            if(mysqli_query($conn, $query)) {
                $user_id = mysqli_insert_id($conn);
                
                // Send notification to new user
                $title = "Welcome to the System";
                $message = "Your account has been created successfully! You can now log in and start using the system.\n\nUsername: $username\nPassword: " . $_POST['password'];
                sendNotification($user_id, $title, $message, 'success');
                
                $_SESSION['success'] = "User added successfully!";
            } else {
                $_SESSION['error'] = "Error adding user: " . mysqli_error($conn);
            }
        } elseif($_POST['action'] == 'edit') {
            $id = $_POST['id'];
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $username = mysqli_real_escape_string($conn, $_POST['username']);
            $email = mysqli_real_escape_string($conn, $_POST['email']);
            $role = $_POST['role'];
            $phone = mysqli_real_escape_string($conn, $_POST['phone']);
            $location = mysqli_real_escape_string($conn, $_POST['location']);
            
            $query = "UPDATE users SET name='$name', username='$username', email='$email', role='$role', phone='$phone', location='$location' WHERE id=$id";
            if(mysqli_query($conn, $query)) {
                // Send notification to user about profile update
                $title = "Profile Updated";
                $message = "Your profile information has been updated successfully.";
                sendNotification($id, $title, $message, 'info');
                
                $_SESSION['success'] = "User updated successfully!";
            } else {
                $_SESSION['error'] = "Error updating user: " . mysqli_error($conn);
            }
        } elseif($_POST['action'] == 'delete') {
            $id = $_POST['id'];
            if(mysqli_query($conn, "DELETE FROM users WHERE id=$id")) {
                $_SESSION['success'] = "User deleted successfully!";
            } else {
                $_SESSION['error'] = "Error deleting user!";
            }
        } elseif($_POST['action'] == 'change_password') {
            $id = $_POST['user_id'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            if($new_password !== $confirm_password) {
                $_SESSION['error'] = "Passwords do not match!";
            } elseif(strlen($new_password) < 6) {
                $_SESSION['error'] = "Password must be at least 6 characters!";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $query = "UPDATE users SET password = '$hashed_password' WHERE id = $id";
                if(mysqli_query($conn, $query)) {
                    // Send notification about password change
                    $title = "Password Changed";
                    $message = "Your password has been changed by the administrator.";
                    sendNotification($id, $title, $message, 'warning');
                    
                    $_SESSION['success'] = "Password changed successfully!";
                } else {
                    $_SESSION['error'] = "Error changing password: " . mysqli_error($conn);
                }
            }
            header("Location: users.php");
            exit();
        }
        header("Location: users.php");
        exit();
    }
}

// Function to send notification
function sendNotification($user_id, $title, $message, $type = 'info') {
    global $conn;
    $sender_id = $_SESSION['user_id'];
    $title = mysqli_real_escape_string($conn, $title);
    $message = mysqli_real_escape_string($conn, $message);
    $type = mysqli_real_escape_string($conn, $type);
    
    $query = "INSERT INTO notifications (user_id, sender_id, title, message, type) 
              VALUES ($user_id, $sender_id, '$title', '$message', '$type')";
    return mysqli_query($conn, $query);
}

// Get user counts
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users"))['count'];
$total_admins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'admin'"))['count'];
$total_super_admins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'super_admin'"))['count'];

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY created_at DESC");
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

.toast-notification.error {
    border-left: 4px solid #ef4444;
}

.toast-icon {
    font-size: 20px;
}

.toast-icon.success { color: #10b981; }
.toast-icon.error { color: #ef4444; }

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

/* User Summary Cards */
.user-summary {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.summary-card {
    flex: 1;
    min-width: 180px;
    background: white;
    border-radius: 16px;
    padding: 7px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    transition: all 0.3s;
}

.summary-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.summary-icon {
    width: 30px;
    height: 30px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}

.summary-icon.total { background: #eef2ff; color: #6366f1; }
.summary-icon.admins { background: #dcfce7; color: #10b981; }
.summary-icon.super { background: #fed7aa; color: #f59e0b; }

.summary-info h3 {
    font-size: 18px;
    font-weight: 700;
    margin: 0;
    color: #1f2937;
}

.summary-info p {
    margin: 0;
    font-size: 11px;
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

.modal-header-custom h5 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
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
    box-sizing: border-box;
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
    background: linear-gradient(135deg, #d35400 0%, #764ba2 100%);
    color: white;
}

.btn-primary-custom:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

.btn-warning-custom {
    background: #ffc107;
    color: #333;
}

.btn-warning-custom:hover {
    background: #e0a800;
}

.btn-danger-custom {
    background: #dc3545;
    color: white;
}

.btn-secondary-custom {
    background: #6c757d;
    color: white;
}

.btn-info-custom {
    background: #17a2b8;
    color: white;
}

.btn-info-custom:hover {
    background: #138496;
}

/* Table Styles */
.users-table-container {
    max-height: 500px;
    overflow-y: auto;
    overflow-x: auto;
    border-radius: 12px;
    border: 1px solid #e9ecef;
}

.users-table {
    width: 100%;
    min-width: 1100px;
    border-collapse: collapse;
}

.users-table thead {
    position: sticky;
    top: 0;
    background: #f8f9fa;
    z-index: 10;
}

.users-table thead th {
    padding: 12px 15px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
    color: #495057;
    border-bottom: 2px solid #dee2e6;
    background: #f8f9fa;
    white-space: nowrap;
}

.users-table tbody td {
    padding: 10px 15px;
    border-bottom: 1px solid #e9ecef;
    font-size: 13px;
    vertical-align: middle;
    white-space: nowrap;
}

.users-table tbody tr:hover {
    background: #f8f9fa;
}

.action-buttons {
    display: inline;
    gap: 6px;
    flex-wrap: wrap;
}

.btn-action {
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.btn-edit {
    background: #ffc107;
    color: #333;
}

.btn-edit:hover {
    background: #e0a800;
    transform: translateY(-1px);
}

.btn-password {
    background: #3b82f6;
    color: white;
}

.btn-password:hover {
    background: #2563eb;
    transform: translateY(-1px);
}

.btn-notify {
    background: #17a2b8;
    color: white;
}

.btn-notify:hover {
    background: #138496;
    transform: translateY(-1px);
}

.btn-delete {
    background: #dc3545;
    color: white;
}

.btn-delete:hover {
    background: #c82333;
    transform: translateY(-1px);
}

/* Table Actions Header */
.table-actions-header {
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.search-box {
    display: flex;
    gap: 10px;
    align-items: center;
}

.search-box input {
    padding: 8px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    width: 250px;
    font-size: 13px;
}

.search-box button {
    padding: 8px 15px;
    background: #d35400;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
}

.role-filter select {
    padding: 8px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 13px;
}

.badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
}

.bg-danger { background: #dc3545; color: white; }
.bg-primary { background: #d35400; color: white; }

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

@media (max-width: 768px) {
    .table-actions-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-box {
        width: 100%;
    }
    
    .search-box input {
        flex: 1;
    }
    
    .role-filter {
        width: 100%;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 5px;
    }
    
    .btn-action {
        width: 100%;
        justify-content: center;
    }
    
    .user-summary {
        flex-direction: column;
    }
}
</style>

<div class="with-sidebar">
    <div class="container-fluid">
        <!-- Toast Notification Container -->
        <div id="toastContainer"></div>
        
        <!-- User Summary Cards -->
        <div class="user-summary">
            <div class="summary-card">
                <div class="summary-icon total">
                    <i class="fas fa-users"></i>
                </div>
                <div class="summary-info">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon admins">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="summary-info">
                    <h3><?php echo $total_admins; ?></h3>
                    <p>Admins / Cashiers</p>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon super">
                    <i class="fas fa-crown"></i>
                </div>
                <div class="summary-info">
                    <h3><?php echo $total_super_admins; ?></h3>
                    <p>Super Admins</p>
                </div>
            </div>
        </div>

        <!-- Notification Button -->
        <div class="row mb-3">
            <div class="col-12">
                <button class="btn btn-info-custom" onclick="openNotificationModal()">
                    <i class="fas fa-bell"></i> Send Notification to All Users
                </button>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-users"></i> User Management</h5>
                <button class="btn btn-primary btn-sm float-end" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add User
                </button>
            </div>
            <div class="card-body">
                <!-- Search and Filter Bar -->
                <div class="table-actions-header">
                    <div class="search-box">
                        <input type="text" id="searchInput" placeholder="Search by name, username, email..." onkeyup="searchUsers()">
                        <button onclick="searchUsers()"><i class="fas fa-search"></i> Search</button>
                    </div>
                    <div class="role-filter">
                        <select id="roleFilter" onchange="filterByRole()">
                            <option value="all">All Roles</option>
                            <option value="super_admin">Super Admin</option>
                            <option value="admin">Admin / Cashier</option>
                        </select>
                    </div>
                </div>
                
                <!-- Scrollable Table -->
                <div class="users-table-container">
                    <table class="users-table" id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Phone</th>
                                <th>Location</th>
                                <th>Date Joined</th>
                                <th>Actions</th>
                             </thead>
                        <tbody id="usersTableBody">
                            <?php while($row = mysqli_fetch_assoc($users)): ?>
                                <tr data-role="<?php echo $row['role']; ?>">
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $row['role'] == 'super_admin' ? 'bg-danger' : 'bg-primary'; ?>">
                                            <i class="fas <?php echo $row['role'] == 'super_admin' ? 'fa-crown' : 'fa-user'; ?>"></i>
                                            <?php echo ucfirst(str_replace('_', ' ', $row['role'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $row['phone'] ?: 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($row['location']) ?: 'N/A'; ?></td>
                                    <td><?php echo date('Y-m-d', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-edit" onclick='openEditModal(<?php echo $row['id']; ?>, "<?php echo htmlspecialchars(addslashes($row['name'])); ?>", "<?php echo htmlspecialchars(addslashes($row['username'])); ?>", "<?php echo htmlspecialchars(addslashes($row['email'])); ?>", "<?php echo $row['role']; ?>", "<?php echo $row['phone']; ?>", "<?php echo htmlspecialchars(addslashes($row['location'])); ?>")'>
                                                <i class="fas fa-edit"></i> 
                                            </button>
                                            <button class="btn-action btn-password" onclick='openPasswordModal(<?php echo $row['id']; ?>, "<?php echo htmlspecialchars(addslashes($row['name'])); ?>")'>
                                                <i class="fas fa-key"></i> 
                                            </button>
                                            <button class="btn-action btn-notify" onclick='openSingleNotificationModal(<?php echo $row['id']; ?>, "<?php echo htmlspecialchars(addslashes($row['name'])); ?>")'>
                                                <i class="fas fa-bell"></i> 
                                            </button>
                                            <button class="btn-action btn-delete" onclick="openDeleteModal(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-trash"></i> 
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Table Footer with Count -->
                <div class="mt-3 text-muted">
                    <small>Showing <span id="visibleCount"><?php echo mysqli_num_rows($users); ?></span> users</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ADD USER MODAL -->
<div id="addModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header-custom" style="background: linear-gradient(135deg, #d35400 0%, #764ba2 100%); color: white;">
            <h5><i class="fas fa-user-plus"></i> Add New User</h5>
            <button class="modal-close" onclick="closeModal('addModal')" style="color: white;">&times;</button>
        </div>
        <form method="POST" id="addUserForm" onsubmit="return validateAddForm()">
            <div class="modal-body-custom">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Full Name *</label>
                    <input type="text" name="name" id="add_name" required placeholder="Enter full name">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user-tag"></i> Username *</label>
                    <input type="text" name="username" id="add_username" required placeholder="Enter username">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address *</label>
                    <input type="email" name="email" id="add_email" required placeholder="email@example.com">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-key"></i> Password *</label>
                    <input type="password" name="password" id="add_password" required placeholder="Minimum 6 characters">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user-shield"></i> Role *</label>
                    <select name="role">
                        <option value="admin">Admin / Cashier</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Phone Number</label>
                    <input type="tel" name="phone" id="add_phone" placeholder="+254 700 000000">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location</label>
                    <textarea name="location" id="add_location" rows="2" placeholder="Enter address"></textarea>
                </div>
            </div>
            <div class="modal-footer-custom">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary-custom" id="submitAdd">Save User</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT USER MODAL -->
<div id="editModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header-custom" style="background: #ffc107; color: #333;">
            <h5><i class="fas fa-user-edit"></i> Edit User</h5>
            <button class="modal-close" onclick="closeModal('editModal')" style="color: #333;">&times;</button>
        </div>
        <form method="POST" id="editUserForm">
            <div class="modal-body-custom">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Full Name *</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user-tag"></i> Username *</label>
                    <input type="text" name="username" id="edit_username" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email Address *</label>
                    <input type="email" name="email" id="edit_email" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-user-shield"></i> Role *</label>
                    <select name="role" id="edit_role">
                        <option value="admin">Admin / Cashier</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Phone Number</label>
                    <input type="tel" name="phone" id="edit_phone">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location</label>
                    <textarea name="location" id="edit_location" rows="2"></textarea>
                </div>
                
                <div style="background: #e3f2fd; padding: 12px; border-radius: 10px; margin-top: 10px;">
                    <small><i class="fas fa-info-circle"></i> Password cannot be changed here. Use "Password" button to change password.</small>
                </div>
            </div>
            <div class="modal-footer-custom">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-warning-custom" id="submitEdit">Update User</button>
            </div>
        </form>
    </div>
</div>

<!-- CHANGE PASSWORD MODAL -->
<div id="passwordModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header-custom" style="background: #3b82f6; color: white;">
            <h5><i class="fas fa-key"></i> Change Password for <span id="passwordUserName"></span></h5>
            <button class="modal-close" onclick="closeModal('passwordModal')" style="color: white;">&times;</button>
        </div>
        <form method="POST" id="changePasswordForm">
            <div class="modal-body-custom">
                <input type="hidden" name="action" value="change_password">
                <input type="hidden" name="user_id" id="password_user_id">
                
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> New Password *</label>
                    <input type="password" name="new_password" id="new_password" required placeholder="Minimum 6 characters">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Confirm Password *</label>
                    <input type="password" name="confirm_password" id="confirm_password" required placeholder="Confirm new password">
                </div>
                
                <div style="background: #fff3cd; padding: 12px; border-radius: 10px; margin-top: 10px;">
                    <small><i class="fas fa-info-circle"></i> The user will receive a notification about this password change.</small>
                </div>
            </div>
            <div class="modal-footer-custom">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('passwordModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary-custom" id="submitPassword">Change Password</button>
            </div>
        </form>
    </div>
</div>

<!-- DELETE CONFIRMATION MODAL -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal-card" style="max-width: 450px;">
        <div class="modal-header-custom" style="background: #dc3545; color: white;">
            <h5><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h5>
            <button class="modal-close" onclick="closeModal('deleteModal')" style="color: white;">&times;</button>
        </div>
        <form method="POST" id="deleteUserForm">
            <div class="modal-body-custom" style="text-align: center;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                
                <i class="fas fa-trash-alt" style="font-size: 60px; color: #dc3545; margin-bottom: 20px;"></i>
                <h4>Delete User?</h4>
                <p>Are you sure you want to delete this user?</p>
                <p style="color: #dc3545; font-weight: bold;">⚠️ This action cannot be undone!</p>
            </div>
            <div class="modal-footer-custom">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-danger-custom" id="confirmDelete">Yes, Delete</button>
            </div>
        </form>
    </div>
</div>

<!-- SEND NOTIFICATION TO ALL USERS MODAL -->
<div id="notificationAllModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header-custom" style="background: linear-gradient(135deg, #d35400 0%, #764ba2 100%); color: white;">
            <h5><i class="fas fa-bell"></i> Send Notification to All Users</h5>
            <button class="modal-close" onclick="closeModal('notificationAllModal')" style="color: white;">&times;</button>
        </div>
        <form method="POST" action="send-notification.php" id="notificationAllForm">
            <div class="modal-body-custom">
                <input type="hidden" name="send_to" value="all">
                
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Notification Title *</label>
                    <input type="text" name="title" id="notify_title" required placeholder="e.g., Important Update">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope-open-text"></i> Message *</label>
                    <textarea name="message" id="notify_message" rows="4" required placeholder="Enter your notification message here..."></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Notification Type</label>
                    <select name="type" id="notify_type">
                        <option value="info">📘 Information</option>
                        <option value="success">✅ Success</option>
                        <option value="warning">⚠️ Warning</option>
                        <option value="danger">🔴 Urgent</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer-custom">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('notificationAllModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary-custom" id="submitNotification">Send to All Users</button>
            </div>
        </form>
    </div>
</div>

<!-- SEND NOTIFICATION TO SINGLE USER MODAL -->
<div id="notificationSingleModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header-custom" style="background: #17a2b8; color: white;">
            <h5><i class="fas fa-bell"></i> Send Notification to <span id="single_user_name"></span></h5>
            <button class="modal-close" onclick="closeModal('notificationSingleModal')" style="color: white;">&times;</button>
        </div>
        <form method="POST" action="send-notification.php" id="notificationSingleForm">
            <div class="modal-body-custom">
                <input type="hidden" name="send_to" value="single">
                <input type="hidden" name="user_id" id="single_user_id">
                
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Notification Title *</label>
                    <input type="text" name="title" id="single_notify_title" required placeholder="e.g., Important Update">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-envelope-open-text"></i> Message *</label>
                    <textarea name="message" id="single_notify_message" rows="4" required placeholder="Enter your notification message here..."></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Notification Type</label>
                    <select name="type" id="single_notify_type">
                        <option value="info">📘 Information</option>
                        <option value="success">✅ Success</option>
                        <option value="warning">⚠️ Warning</option>
                        <option value="danger">🔴 Urgent</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer-custom">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('notificationSingleModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary-custom" id="submitSingleNotification">Send Notification</button>
            </div>
        </form>
    </div>
</div>

<script>
// Toast notification function
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast-notification ${type}`;
    
    let icon = '';
    let title = '';
    if (type === 'success') {
        icon = '<i class="fas fa-check-circle toast-icon success"></i>';
        title = 'Success!';
    } else if (type === 'error') {
        icon = '<i class="fas fa-exclamation-circle toast-icon error"></i>';
        title = 'Error!';
    }
    
    toast.innerHTML = `
        ${icon}
        <div class="toast-content">
            <div class="toast-title">${title}</div>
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

// Display PHP session messages as toasts
<?php if(isset($_SESSION['success'])): ?>
    showToast('<?php echo $_SESSION['success']; ?>', 'success');
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if(isset($_SESSION['error'])): ?>
    showToast('<?php echo $_SESSION['error']; ?>', 'error');
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

function searchUsers() {
    let input = document.getElementById('searchInput');
    let filter = input.value.toLowerCase();
    let table = document.getElementById('usersTable');
    let rows = table.getElementsByTagName('tr');
    let visibleCount = 0;
    
    for (let i = 1; i < rows.length; i++) {
        let row = rows[i];
        let text = row.textContent.toLowerCase();
        if (text.indexOf(filter) > -1) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    }
    document.getElementById('visibleCount').innerHTML = visibleCount;
}

function filterByRole() {
    let filter = document.getElementById('roleFilter').value;
    let table = document.getElementById('usersTable');
    let rows = table.getElementsByTagName('tr');
    let visibleCount = 0;
    
    for (let i = 1; i < rows.length; i++) {
        let row = rows[i];
        let role = row.getAttribute('data-role');
        
        if (filter === 'all' || role === filter) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    }
    document.getElementById('visibleCount').innerHTML = visibleCount;
}

function openAddModal() {
    document.getElementById('addModal').style.display = 'block';
    document.body.classList.add('modal-open');
    document.getElementById('add_name').value = '';
    document.getElementById('add_username').value = '';
    document.getElementById('add_email').value = '';
    document.getElementById('add_password').value = '';
    document.getElementById('add_phone').value = '';
    document.getElementById('add_location').value = '';
}

function openEditModal(id, name, username, email, role, phone, location) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_username').value = username;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_role').value = role;
    document.getElementById('edit_phone').value = phone || '';
    document.getElementById('edit_location').value = location || '';
    document.getElementById('editModal').style.display = 'block';
    document.body.classList.add('modal-open');
}

function openPasswordModal(id, name) {
    document.getElementById('password_user_id').value = id;
    document.getElementById('passwordUserName').textContent = name;
    document.getElementById('new_password').value = '';
    document.getElementById('confirm_password').value = '';
    document.getElementById('passwordModal').style.display = 'block';
    document.body.classList.add('modal-open');
}

function openDeleteModal(id) {
    document.getElementById('delete_id').value = id;
    document.getElementById('deleteModal').style.display = 'block';
    document.body.classList.add('modal-open');
}

function openNotificationModal() {
    document.getElementById('notificationAllModal').style.display = 'block';
    document.body.classList.add('modal-open');
    document.getElementById('notify_title').value = '';
    document.getElementById('notify_message').value = '';
}

function openSingleNotificationModal(id, name) {
    document.getElementById('single_user_id').value = id;
    document.getElementById('single_user_name').textContent = name;
    document.getElementById('notificationSingleModal').style.display = 'block';
    document.body.classList.add('modal-open');
    document.getElementById('single_notify_title').value = '';
    document.getElementById('single_notify_message').value = '';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.classList.remove('modal-open');
}

function validateAddForm() {
    var password = document.getElementById('add_password').value;
    if(password.length < 6) {
        alert('Password must be at least 6 characters long!');
        return false;
    }
    return true;
}

// Form submission with loading state
document.getElementById('addUserForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitAdd');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;
});

document.getElementById('editUserForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitEdit');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    submitBtn.disabled = true;
});

document.getElementById('changePasswordForm')?.addEventListener('submit', function(e) {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;
    
    if(newPass !== confirmPass) {
        e.preventDefault();
        alert('Passwords do not match!');
        return false;
    }
    if(newPass.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters!');
        return false;
    }
    
    const submitBtn = document.getElementById('submitPassword');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Changing...';
    submitBtn.disabled = true;
});

document.getElementById('deleteUserForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('confirmDelete');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
    submitBtn.disabled = true;
});

document.getElementById('notificationAllForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitNotification');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    submitBtn.disabled = true;
});

document.getElementById('notificationSingleForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitSingleNotification');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    submitBtn.disabled = true;
});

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

// Search on Enter key
document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchUsers();
    }
});
</script>

<?php include '../includes/footer.php'; ?>