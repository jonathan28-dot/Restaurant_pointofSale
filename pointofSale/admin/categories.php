<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Get category counts
$total_categories = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM categories"))['count'];
$total_products_in_categories = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM products WHERE category_id IS NOT NULL"))['count'];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['action'])) {
        if($_POST['action'] == 'add') {
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $query = "INSERT INTO categories (name) VALUES ('$name')";
            if(mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Category added successfully!";
            } else {
                $_SESSION['error'] = "Error adding category: " . mysqli_error($conn);
            }
        } elseif($_POST['action'] == 'edit') {
            $id = $_POST['id'];
            $name = mysqli_real_escape_string($conn, $_POST['name']);
            $query = "UPDATE categories SET name='$name' WHERE id=$id";
            if(mysqli_query($conn, $query)) {
                $_SESSION['success'] = "Category updated successfully!";
            } else {
                $_SESSION['error'] = "Error updating category: " . mysqli_error($conn);
            }
        } elseif($_POST['action'] == 'delete') {
            $id = $_POST['id'];
            if(mysqli_query($conn, "DELETE FROM categories WHERE id=$id")) {
                $_SESSION['success'] = "Category deleted successfully!";
            } else {
                $_SESSION['error'] = "Error deleting category: " . mysqli_error($conn);
            }
        }
        header("Location: categories.php");
        exit();
    }
}

$categories = mysqli_query($conn, "SELECT c.*, COUNT(p.id) as product_count 
                                  FROM categories c 
                                  LEFT JOIN products p ON c.id = p.category_id 
                                  GROUP BY c.id 
                                  ORDER BY c.created_at DESC");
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
    max-width: 500px;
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
    max-height: 60vh;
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

/* Form Group Styles */
.form-group {
    margin-bottom: 20px;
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

.form-group input {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #e1e5e9;
    border-radius: 12px;
    font-size: 14px;
    background: #fafbfc;
}

.form-group input:focus {
    outline: none;
    border-color: #d35400;
    background: white;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Button Styles */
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

/* Table Styles - Scrollable */
.categories-table-container {
    max-height: 500px;
    overflow-y: auto;
    overflow-x: auto;
    border-radius: 12px;
    border: 1px solid #e9ecef;
}

.categories-table {
    width: 100%;
    min-width: 700px;
    border-collapse: collapse;
}

.categories-table thead {
    position: sticky;
    top: 0;
    background: #f8f9fa;
    z-index: 10;
}

.categories-table thead th {
    padding: 12px 15px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
    color: #495057;
    border-bottom: 2px solid #dee2e6;
    background: #f8f9fa;
    white-space: nowrap;
}

.categories-table tbody td {
    padding: 10px 15px;
    border-bottom: 1px solid #e9ecef;
    font-size: 13px;
    vertical-align: middle;
}

.categories-table tbody tr:hover {
    background: #f8f9fa;
}

/* Action Buttons */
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

/* Badge */
.badge {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 500;
}

.bg-info {
    background: #e0f2fe;
    color: #0284c7;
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

@media (max-width: 768px) {
    .category-summary {
        flex-direction: column;
    }
    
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
       
        
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-tags"></i> Category Management</h5>
                <button class="btn btn-primary btn-sm float-end" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Add Category
                </button>
            </div>
            <div class="card-body">
                <!-- Search Bar -->
                <div class="table-actions-header">
                    <div class="search-box">
                        <input type="text" id="searchInput" placeholder="Search categories..." onkeyup="searchCategories()">
                        <button onclick="searchCategories()"><i class="fas fa-search"></i> Search</button>
                    </div>
                </div>
                
                <!-- Scrollable Table -->
                <div class="categories-table-container">
                    <table class="categories-table" id="categoriesTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Category Name</th>
                                <th>Created At</th>
                                <th>Number of Products</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="categoriesTableBody">
                            <?php while($row = mysqli_fetch_assoc($categories)): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <?php if($row['product_count'] > 0): ?>
                                        <span class="badge bg-info"><?php echo $row['product_count']; ?> products</span>
                                    <?php else: ?>
                                        <span class="text-muted">0 products</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-edit" onclick='openEditModal(<?php echo $row['id']; ?>, "<?php echo htmlspecialchars(addslashes($row['name'])); ?>")'>
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn-action btn-delete" onclick="openDeleteModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars(addslashes($row['name'])); ?>', <?php echo $row['product_count']; ?>)">
                                            <i class="fas fa-trash"></i> Delete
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
                    <small>Showing <span id="visibleCount"><?php echo mysqli_num_rows($categories); ?></span> categories</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ADD CATEGORY MODAL -->
<div id="addModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header" style="background: linear-gradient(135deg, #d35400 0%, #764ba2 100%); color: white;">
            <h5>
                <i class="fas fa-plus-circle"></i> Add New Category
            </h5>
            <button class="modal-close" onclick="closeModal('addModal')" style="color: white;">&times;</button>
        </div>
        <form method="POST" id="addCategoryForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Category Name <span style="color: red;">*</span></label>
                    <input type="text" name="name" id="add_name" class="form-control" required placeholder="Enter category name">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-primary-custom" id="submitAdd">Save Category</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT CATEGORY MODAL -->
<div id="editModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header" style="background: #ffc107; color: #333;">
            <h5>
                <i class="fas fa-edit"></i> Edit Category
            </h5>
            <button class="modal-close" onclick="closeModal('editModal')" style="color: #333;">&times;</button>
        </div>
        <form method="POST" id="editCategoryForm">
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Category Name <span style="color: red;">*</span></label>
                    <input type="text" name="name" id="edit_name" class="form-control" required placeholder="Enter category name">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-warning-custom" id="submitEdit">Update Category</button>
            </div>
        </form>
    </div>
</div>

<!-- DELETE CONFIRMATION MODAL -->
<div id="deleteModal" class="modal-overlay">
    <div class="modal-card" style="max-width: 450px;">
        <div class="modal-header" style="background: #dc3545; color: white;">
            <h5>
                <i class="fas fa-exclamation-triangle"></i> Confirm Delete
            </h5>
            <button class="modal-close" onclick="closeModal('deleteModal')" style="color: white;">&times;</button>
        </div>
        <form method="POST" id="deleteCategoryForm">
            <div class="modal-body" style="text-align: center;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                
                <i class="fas fa-trash-alt" style="font-size: 60px; color: #dc3545; margin-bottom: 20px;"></i>
                <h4 style="margin-bottom: 15px;">Delete Category?</h4>
                <p style="color: #666; margin-bottom: 10px;">Are you sure you want to delete this category?</p>
                <p id="productWarning" style="color: #ffc107; font-weight: bold;"></p>
                <p style="color: #dc3545; font-weight: bold;">⚠️ This action cannot be undone!</p>
                <p style="color: #999; font-size: 12px; margin-top: 10px;">Note: Products in this category will keep their category assignment removed.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-custom btn-secondary-custom" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn-custom btn-danger-custom" id="confirmDeleteBtn">Yes, Delete</button>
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

function searchCategories() {
    let input = document.getElementById('searchInput');
    let filter = input.value.toLowerCase();
    let table = document.getElementById('categoriesTable');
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
    document.getElementById('add_name').value = '';
}

function openEditModal(id, name) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('editModal').style.display = 'block';
    document.body.classList.add('modal-open');
}

function openDeleteModal(id, name, productCount) {
    document.getElementById('delete_id').value = id;
    document.getElementById('deleteModal').style.display = 'block';
    document.body.classList.add('modal-open');
    
    if (productCount > 0) {
        document.getElementById('productWarning').innerHTML = `⚠️ This category contains ${productCount} product(s). They will lose their category assignment!`;
        document.getElementById('productWarning').style.display = 'block';
    } else {
        document.getElementById('productWarning').style.display = 'none';
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    document.body.classList.remove('modal-open');
}

// Form submission with loading state
document.getElementById('addCategoryForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitAdd');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    submitBtn.disabled = true;
});

document.getElementById('editCategoryForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitEdit');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
    submitBtn.disabled = true;
});

document.getElementById('deleteCategoryForm')?.addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('confirmDeleteBtn');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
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
        searchCategories();
    }
});
</script>

<?php include '../includes/footer.php'; ?>