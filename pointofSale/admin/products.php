<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Auto-generate alphanumeric barcode function (no logging)
function generateBarcode() {
    global $conn;
    
    // Generate alphanumeric barcode: 2 letters + 6 digits
    $letters = '';
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; // Removed similar looking characters (I, O)
    for ($i = 0; $i < 2; $i++) {
        $letters .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    $numbers = str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
    $barcode = $letters . $numbers;
    
    // Check if barcode already exists (no logging, just check)
    $check = mysqli_query($conn, "SELECT id FROM products WHERE barcode = '$barcode'");
    if(mysqli_num_rows($check) > 0) {
        // Recursively generate new one if duplicate (very rare)
        return generateBarcode();
    }
    return $barcode;
}

// Handle Add/Edit/Delete
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['action'])) {
        if($_POST['action'] == 'add') {
            // Auto-generate barcode if not provided
            $barcode = !empty($_POST['barcode']) ? mysqli_real_escape_string($conn, $_POST['barcode']) : generateBarcode();
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : 'NULL';
            $price = floatval($_POST['price']);
            $description = mysqli_real_escape_string($conn, $_POST['description']);
            
            // Handle image upload
            $image_name = '';
            if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $target_dir = "../uploads/menu/";
                if(!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                $image_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image']['name']));
                $target_file = $target_dir . $image_name;
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
                
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if(in_array($imageFileType, $allowed_types)) {
                    move_uploaded_file($_FILES['image']['tmp_name'], $target_file);
                } else {
                    $_SESSION['error'] = "Invalid image format. Allowed: JPG, JPEG, PNG, GIF, WEBP";
                    header("Location: products.php");
                    exit();
                }
            }
            
            $query = "INSERT INTO products (barcode, name, category_id, price, description, image, created_at) 
                      VALUES ('$barcode', '$name', $category_id, $price, '$description', '$image_name', NOW())";
            
            if(mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Menu item added successfully! Barcode: $barcode";
            } else {
                $_SESSION['error'] = "Error adding menu item: " . mysqli_error($conn);
            }
        } 
        elseif($_POST['action'] == 'edit') {
            $id = (int)$_POST['id'];
            $barcode = mysqli_real_escape_string($conn, $_POST['barcode']);
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : 'NULL';
            $price = floatval($_POST['price']);
            $description = mysqli_real_escape_string($conn, $_POST['description']);
            
            // Get current image
            $current_result = mysqli_query($conn, "SELECT image FROM products WHERE id=$id");
            $current = mysqli_fetch_assoc($current_result);
            $image_name = $current['image'];
            
            // Handle new image upload
            if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $target_dir = "../uploads/menu/";
                if(!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                // Delete old image
                if($image_name && file_exists($target_dir . $image_name)) {
                    unlink($target_dir . $image_name);
                }
                $image_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image']['name']));
                $target_file = $target_dir . $image_name;
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
                
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                if(in_array($imageFileType, $allowed_types)) {
                    move_uploaded_file($_FILES['image']['tmp_name'], $target_file);
                }
            }
            
            $query = "UPDATE products SET barcode='$barcode', name='$name', category_id=$category_id, price=$price, description='$description', image='$image_name' WHERE id=$id";
            if(mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Menu item updated successfully!";
            } else {
                $_SESSION['error'] = "Error updating menu item: " . mysqli_error($conn);
            }
        } 
        elseif($_POST['action'] == 'delete') {
            // Verify admin password before deleting
            $id = (int)$_POST['id'];
            $password = $_POST['admin_password'];
            
            // Get current admin/super admin info
            $admin_id = $_SESSION['user_id'];
            $admin_query = mysqli_query($conn, "SELECT password FROM users WHERE id = $admin_id AND role IN ('admin', 'super_admin')");
            $admin = mysqli_fetch_assoc($admin_query);
            
            if($admin && password_verify($password, $admin['password'])) {
                // Password verified, proceed with deletion
                $item_result = mysqli_query($conn, "SELECT image FROM products WHERE id=$id");
                $item = mysqli_fetch_assoc($item_result);
                if($item['image'] && file_exists("../uploads/menu/" . $item['image'])) {
                    unlink("../uploads/menu/" . $item['image']);
                }
                if(mysqli_query($conn, "DELETE FROM products WHERE id=$id")) {
                    $_SESSION['success'] = "Menu item deleted successfully!";
                } else {
                    $_SESSION['error'] = "Error deleting menu item: " . mysqli_error($conn);
                }
            } else {
                $_SESSION['error'] = "Invalid password! Product deletion failed.";
            }
        }
        header("Location: products.php");
        exit();
    }
}

// Get menu counts
$total_products = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM products"))['count'];

// ORDER BY name ASC for alphabetical order
$products = mysqli_query($conn, "SELECT p.*, c.name as category_name 
                                FROM products p 
                                LEFT JOIN categories c ON p.category_id = c.id 
                                ORDER BY p.name ASC");

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

include '../includes/header.php';
include 'sidebar.php';
?>

<style>
/* Notification Toast */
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

/* Menu Summary Cards */
.menu-summary {
    display: flex;
    gap: 20px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.summary-card {
    flex: 1;
    min-width: 200px;
    background: white;
    border-radius: 16px;
    padding: 18px;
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
    width: 50px;
    height: 50px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    background: #eef2ff;
    color: #d35400;
}

.summary-info h3 {
    font-size: 24px;
    font-weight: 700;
    margin: 0;
    color: #1f2937;
}

.summary-info p {
    margin: 0;
    font-size: 12px;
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
    max-width: 700px;
    margin: 60px auto;
    background: #ffffff;
    border-radius: 24px;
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

.modal-header {
    padding: 20px 24px;
    border-bottom: 1px solid #eef2f6;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h5 {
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

.modal-body {
    padding: 24px;
    max-height: 65vh;
    overflow-y: auto;
}

.modal-footer {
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
    background: #fafbfc;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #d35400;
    box-shadow: 0 0 0 3px rgba(211, 84, 0, 0.1);
}

.form-row {
    display: flex;
    gap: 15px;
    margin-bottom: 18px;
}

.form-row .form-group {
    flex: 1;
    margin-bottom: 0;
}

/* Image Preview */
.image-preview {
    width: 100px;
    height: 100px;
    border-radius: 12px;
    object-fit: cover;
    margin-top: 10px;
    border: 1px solid #e9ecef;
    background: #f8f9fa;
}

.image-upload-area {
    border: 2px dashed #e1e5e9;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    background: #fafbfc;
}

.image-upload-area:hover {
    border-color: #d35400;
    background: #f0f4ff;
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
    box-shadow: 0 5px 15px rgba(211, 84, 0, 0.4);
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

/* Table Styles */
.products-table-container {
    max-height: 500px;
    overflow-y: auto;
    overflow-x: auto;
    border-radius: 12px;
    border: 1px solid #e9ecef;
}

.products-table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
}

.products-table thead {
    position: sticky;
    top: 0;
    background: #f8f9fa;
    z-index: 10;
}

.products-table thead th {
    padding: 12px 15px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
    color: #495057;
    border-bottom: 2px solid #dee2e6;
    background: #f8f9fa;
    white-space: nowrap;
}

.products-table tbody td {
    padding: 10px 15px;
    border-bottom: 1px solid #e9ecef;
    font-size: 13px;
    vertical-align: middle;
    white-space: nowrap;
}

.products-table tbody tr:hover {
    background: #f8f9fa;
}

.table-image {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    object-fit: cover;
    background: #f8f9fa;
}

.action-buttons {
    display: flex;
    gap: 8px;
    white-space: nowrap;
}

.btn-action {
    padding: 6px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-edit {
    background: #ffc107;
    color: #333;
}

.btn-edit:hover {
    background: #e0a800;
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

/* Sorting Indicators */
.sort-header {
    cursor: pointer;
    user-select: none;
    position: relative;
    padding-right: 20px;
}

.sort-header:hover {
    background: #e9ecef;
}

.sort-header::after {
    content: '↕️';
    position: absolute;
    right: 5px;
    opacity: 0.5;
    font-size: 10px;
}

.sort-header.asc::after {
    content: '↑';
    opacity: 1;
}

.sort-header.desc::after {
    content: '↓';
    opacity: 1;
}

body.modal-open .top-header,
body.modal-open .admin-sidebar,
body.modal-open .with-sidebar {
    filter: blur(4px);
    opacity: 0.5;
    pointer-events: none;
}

body.modal-open {
    overflow: hidden;
}

/* Password Input Styles */
.password-input-wrapper {
    position: relative;
}

.password-input-wrapper input {
    padding-right: 40px;
}

.toggle-password {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #6c757d;
}

/* Generate Barcode Button */
.generate-barcode-btn {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    background: #d35400;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
}

.barcode-input-wrapper {
    position: relative;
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
    
    .action-buttons {
        flex-direction: column;
        gap: 5px;
    }
    
    .btn-action {
        width: 100%;
        justify-content: center;
    }
    
    .menu-summary {
        flex-direction: column;
    }
}
</style>

<div class="with-sidebar">
    <div class="container-fluid">
        <!-- Toast Notification Container -->
        <div id="toastContainer"></div>
        
        <?php if(isset($_SESSION['success'])): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    showToast('<?php echo $_SESSION['success']; ?>', 'success');
                });
            </script>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    showToast('<?php echo $_SESSION['error']; ?>', 'error');
                });
            </script>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <!-- Menu Summary Cards -->
        <div class="menu-summary">
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <div class="summary-info">
                    <h3><?php echo $total_products; ?></h3>
                    <p>Total Menu Items</p>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon">
                    <i class="fas fa-tags"></i>
                </div>
                <div class="summary-info">
                    <h3><?php echo mysqli_num_rows($categories); ?></h3>
                    <p>Categories</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-utensils"></i> Restaurant Menu Management</h5>
                <button class="btn btn-primary btn-sm float-end" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add Menu Item
                </button>
            </div>
            <div class="card-body">
                <!-- Search Bar -->
                <div class="table-actions-header">
                    <div class="search-box">
                        <input type="text" id="searchInput" placeholder="Search by name, barcode, category..." onkeyup="searchProducts()">
                        <button onclick="searchProducts()"><i class="fas fa-search"></i> Search</button>
                    </div>
                </div>
                
                <!-- Scrollable Table -->
                <div class="products-table-container">
                    <table class="products-table" id="productsTable">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th class="sort-header" onclick="sortTable(1)">Item Name</th>
                                <th class="sort-header" onclick="sortTable(2)">Category</th>
                                <th class="sort-header" onclick="sortTable(3)">Price</th>
                                <th>Description</th>
                                <th class="sort-header" onclick="sortTable(5)">Date Added</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="productsTableBody">
                            <?php 
                            // Reset products pointer
                            mysqli_data_seek($products, 0);
                            while($row = mysqli_fetch_assoc($products)): 
                            ?>
                            <tr>
                                <td>
                                    <?php if($row['image'] && file_exists("../uploads/menu/" . $row['image'])): ?>
                                        <img src="../uploads/menu/<?php echo $row['image']; ?>" class="table-image" alt="<?php echo htmlspecialchars($row['name']); ?>">
                                    <?php else: ?>
                                        <div class="table-image" style="display: flex; align-items: center; justify-content: center; background: #f0f0f0;">
                                            <i class="fas fa-image" style="font-size: 24px; color: #ccc;"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($row['barcode']); ?></small>
                                 </td>
                                <td><?php echo $row['category_name'] ?: 'Uncategorized'; ?></td>
                                <td>KES <?php echo number_format($row['price'], 2); ?></td>
                                <td><?php echo htmlspecialchars(substr($row['description'], 0, 50)); ?> <?php echo strlen($row['description']) > 50 ? '...' : ''; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-edit" onclick='openEditModal(<?php echo $row['id']; ?>, "<?php echo htmlspecialchars(addslashes($row['barcode'])); ?>", "<?php echo htmlspecialchars(addslashes($row['name'])); ?>", "<?php echo $row['category_id']; ?>", "<?php echo $row['price']; ?>", "<?php echo htmlspecialchars(addslashes($row['description'])); ?>", "<?php echo $row['image']; ?>")'>
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn-action btn-delete" onclick="openDeleteModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars(addslashes($row['name'])); ?>')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                 </td>
                             </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3 text-muted">
                    <small>Showing <span id="visibleCount"><?php echo $total_products; ?></span> menu items</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ADD MENU ITEM MODAL -->
<div id="addModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header" style="background: linear-gradient(135deg, #d35400 0%, #764ba2 100%); color: white;">
            <h5><i class="fas fa-plus-circle"></i> Add New Menu Item</h5>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form method="POST" id="addProductForm" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> Barcode / SKU</label>
                        <div class="barcode-input-wrapper">
                            <input type="text" name="barcode" id="add_barcode" class="form-control" placeholder="Leave empty to auto-generate">
                            <button type="button" class="generate-barcode-btn" onclick="generateAndSetBarcode('add_barcode')">
                                <i class="fas fa-sync-alt"></i> Generate
                            </button>
                        </div>
                        <small class="text-muted">Leave empty for auto-generation (Format: AB123456)</small>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-utensils"></i> Item Name <span style="color: red;">*</span></label>
                        <input type="text" name="name" id="add_name" class="form-control" required placeholder="Enter item name">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tags"></i> Category</label>
                        <select name="category_id" id="add_category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php 
                            // Reset categories pointer
                            mysqli_data_seek($categories, 0);
                            while($cat = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Price <span style="color: red;">*</span></label>
                        <input type="number" name="price" id="add_price" class="form-control" step="0.01" required placeholder="0.00">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Item Image</label>
                    <div class="image-upload-area" onclick="document.getElementById('add_image').click()">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 40px; color: #d35400;"></i>
                        <p>Click to upload image</p>
                        <small>Supported formats: JPG, PNG, GIF, WEBP</small>
                    </div>
                    <input type="file" name="image" id="add_image" style="display: none;" accept="image/*" onchange="previewImage(this, 'add_preview')">
                    <img id="add_preview" class="image-preview" style="display: none;">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Description</label>
                    <textarea name="description" id="add_description" class="form-control" rows="3" placeholder="Item description, ingredients, etc..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary-custom" id="submitAdd">Save Menu Item</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MENU ITEM MODAL -->
<div id="editModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header" style="background: #ffc107; color: #333;">
            <h5><i class="fas fa-edit"></i> Edit Menu Item</h5>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form method="POST" id="editProductForm" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="current_image" id="edit_current_image">
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> Barcode / SKU</label>
                        <div class="barcode-input-wrapper">
                            <input type="text" name="barcode" id="edit_barcode" class="form-control" required>
                            <button type="button" class="generate-barcode-btn" onclick="generateAndSetBarcode('edit_barcode')">
                                <i class="fas fa-sync-alt"></i> Generate
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-utensils"></i> Item Name <span style="color: red;">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tags"></i> Category</label>
                        <select name="category_id" id="edit_category_id" class="form-control">
                            <option value="">Select Category</option>
                            <?php 
                            // Reset categories pointer
                            mysqli_data_seek($categories, 0);
                            while($cat = mysqli_fetch_assoc($categories)): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Price <span style="color: red;">*</span></label>
                        <input type="number" name="price" id="edit_price" class="form-control" step="0.01" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Item Image</label>
                    <div id="current_image_container" style="margin-bottom: 10px;"></div>
                    <div class="image-upload-area" onclick="document.getElementById('edit_image').click()">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 40px; color: #d35400;"></i>
                        <p>Click to change image</p>
                        <small>Supported formats: JPG, PNG, GIF, WEBP</small>
                    </div>
                    <input type="file" name="image" id="edit_image" style="display: none;" accept="image/*" onchange="previewImage(this, 'edit_preview')">
                    <img id="edit_preview" class="image-preview" style="display: none;">
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Description</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-warning-custom" id="submitEdit">Update Menu Item</button>
            </div>
        </form>
    </div>
</div>

<!-- DELETE CONFIRMATION MODAL WITH PASSWORD -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal-card" style="max-width: 450px;">
        <div class="modal-header" style="background: #dc3545; color: white;">
            <h5><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h5>
            <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
        </div>
        <form method="POST" id="deleteProductForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                
                <div style="text-align: center;">
                    <i class="fas fa-trash-alt" style="font-size: 60px; color: #dc3545; margin-bottom: 20px;"></i>
                    <h4>Delete Menu Item?</h4>
                    <p>Are you sure you want to delete this menu item?</p>
                    <p id="productNameWarning" style="color: #ff9800; font-weight: bold;"></p>
                    <p style="color: #dc3545; font-weight: bold; margin-bottom: 20px;">⚠️ This action cannot be undone!</p>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Enter Admin Password to Confirm <span style="color: red;">*</span></label>
                    <div class="password-input-wrapper">
                        <input type="password" name="admin_password" id="admin_password" class="form-control" required placeholder="Enter your password">
                        <span class="toggle-password" onclick="togglePassword('admin_password')">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    <small class="text-muted">Please enter your admin password to delete this item</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-danger-custom" id="confirmDeleteBtn">Yes, Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = document.querySelector(`#${inputId} + .toggle-password i`);
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'fas fa-eye';
    }
}

// Function to generate alphanumeric barcode (no logging)
function generateRandomBarcode() {
    const letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ'; // Excluding I and O to avoid confusion
    let barcode = '';
    
    // Generate 2 letters
    for (let i = 0; i < 2; i++) {
        barcode += letters.charAt(Math.floor(Math.random() * letters.length));
    }
    
    // Generate 6 digits
    const numbers = Math.floor(Math.random() * 999999).toString().padStart(6, '0');
    barcode += numbers;
    
    return barcode;
}

// Function to generate and set barcode
function generateAndSetBarcode(inputId) {
    const barcode = generateRandomBarcode();
    document.getElementById(inputId).value = barcode;
    showToast('Barcode generated: ' + barcode, 'success');
}

// Image preview function
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Toast notification function
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) return;
    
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

// Sorting functionality
let sortColumn = 1;
let sortDirection = 'asc';

function sortTable(columnIndex) {
    if (sortColumn === columnIndex) {
        sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
        sortColumn = columnIndex;
        sortDirection = 'asc';
    }
    
    document.querySelectorAll('.sort-header').forEach((th, idx) => {
        th.classList.remove('asc', 'desc');
        if (idx === columnIndex) {
            th.classList.add(sortDirection);
        }
    });
    
    const table = document.getElementById('productsTable');
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort((a, b) => {
        let aValue = a.cells[columnIndex]?.textContent.trim() || '';
        let bValue = b.cells[columnIndex]?.textContent.trim() || '';
        
        if (columnIndex === 3) {
            aValue = parseFloat(aValue.replace(/[^0-9.-]/g, '')) || 0;
            bValue = parseFloat(bValue.replace(/[^0-9.-]/g, '')) || 0;
        }
        
        if (sortDirection === 'asc') {
            return aValue > bValue ? 1 : -1;
        } else {
            return aValue < bValue ? 1 : -1;
        }
    });
    
    rows.forEach(row => tbody.appendChild(row));
}

function searchProducts() {
    let input = document.getElementById('searchInput');
    let filter = input.value.toLowerCase();
    let table = document.getElementById('productsTable');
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

function openAddModal() {
    document.getElementById('addModal').style.display = 'block';
    document.body.classList.add('modal-open');
    document.getElementById('add_barcode').value = '';
    document.getElementById('add_name').value = '';
    document.getElementById('add_category_id').value = '';
    document.getElementById('add_price').value = '';
    document.getElementById('add_description').value = '';
    document.getElementById('add_image').value = '';
    document.getElementById('add_preview').style.display = 'none';
    // Auto-generate barcode for new items
    setTimeout(() => {
        generateAndSetBarcode('add_barcode');
    }, 100);
}

function openEditModal(id, barcode, name, category_id, price, description, image) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_barcode').value = barcode || '';
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_category_id').value = category_id || '';
    document.getElementById('edit_price').value = price;
    document.getElementById('edit_description').value = description || '';
    document.getElementById('edit_current_image').value = image || '';
    
    // Show current image
    const currentContainer = document.getElementById('current_image_container');
    if(image) {
        currentContainer.innerHTML = `
            <div style="margin-bottom: 10px;">
                <label>Current Image:</label><br>
                <img src="../uploads/menu/${image}" class="image-preview" style="display: block;">
            </div>
        `;
    } else {
        currentContainer.innerHTML = '';
    }
    
    document.getElementById('edit_image').value = '';
    document.getElementById('edit_preview').style.display = 'none';
    document.getElementById('editModal').style.display = 'block';
    document.body.classList.add('modal-open');
}

function openDeleteModal(id, name) {
    document.getElementById('delete_id').value = id;
    document.getElementById('productNameWarning').innerHTML = `⚠️ You are about to delete "${name}"`;
    document.getElementById('admin_password').value = '';
    document.getElementById('deleteModal').style.display = 'block';
    document.body.classList.add('modal-open');
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.classList.remove('modal-open');
}

// Add password validation before submit
document.getElementById('deleteProductForm')?.addEventListener('submit', function(e) {
    const password = document.getElementById('admin_password').value;
    if (!password) {
        e.preventDefault();
        showToast('Please enter your admin password to delete this product', 'error');
        return false;
    }
    
    const submitBtn = document.getElementById('confirmDeleteBtn');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
    submitBtn.disabled = true;
});

document.getElementById('addProductForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitAdd');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;
});

document.getElementById('editProductForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitEdit');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    submitBtn.disabled = true;
});

window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) {
        event.target.style.display = 'none';
        document.body.classList.remove('modal-open');
    }
}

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

document.getElementById('searchInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchProducts();
    }
});

// Initialize eye icons for password fields
document.addEventListener('DOMContentLoaded', function() {
    // Add eye icon for password fields
    const passwordFields = document.querySelectorAll('.password-input-wrapper');
    passwordFields.forEach(field => {
        const icon = field.querySelector('.toggle-password i');
        if (icon) {
            icon.className = 'fas fa-eye';
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>