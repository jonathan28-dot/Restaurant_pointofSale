<?php
require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['action'])) {
        if($_POST['action'] == 'update') {
            $type = $_POST['type'];
            $value = $_POST['value'];
            $active = isset($_POST['active']) ? 1 : 0;
            
            // Deactivate all discounts first
            mysqli_query($conn, "UPDATE discounts SET active=0");
            
            // Insert new discount
            $query = "INSERT INTO discounts (type, value, active) VALUES ('$type', '$value', $active)";
            mysqli_query($conn, $query);
            
            header("Location: discounts.php");
            exit();
        } elseif($_POST['action'] == 'deactivate') {
            $id = $_POST['id'];
            mysqli_query($conn, "UPDATE discounts SET active=0 WHERE id=$id");
            header("Location: discounts.php");
            exit();
        }
    }
}

$current_discount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM discounts WHERE active=1 ORDER BY updated_at DESC LIMIT 1"));
$discount_history = mysqli_query($conn, "SELECT * FROM discounts ORDER BY updated_at DESC LIMIT 10");

include '../includes/header.php';
include 'sidebar.php';
?>

<div class="with-sidebar">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-percent"></i> Active Discount</h5>
                    </div>
                    <div class="card-body">
                        <?php if($current_discount): ?>
                            <div class="alert alert-success">
                                <strong>Current Discount:</strong> 
                                <?php if($current_discount['type'] == 'percentage'): ?>
                                    <?php echo $current_discount['value']; ?>% OFF on all items
                                <?php else: ?>
                                    KES <?php echo number_format($current_discount['value'], 2); ?> OFF on total bill
                                <?php endif; ?>
                                <br>
                                <small>Last updated: <?php echo date('Y-m-d H:i', strtotime($current_discount['updated_at'])); ?></small>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">No active discount at the moment.</div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="update">
                            <div class="mb-3">
                                <label>Discount Type</label>
                                <select name="type" class="form-control" required>
                                    <option value="percentage" <?php echo ($current_discount && $current_discount['type'] == 'percentage') ? 'selected' : ''; ?>>Percentage (%)</option>
                                    <option value="fixed" <?php echo ($current_discount && $current_discount['type'] == 'fixed') ? 'selected' : ''; ?>>Fixed Amount (KES)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label>Discount Value</label>
                                <input type="number" name="value" class="form-control" step="0.01" required value="<?php echo $current_discount['value'] ?? ''; ?>">
                                <small class="text-muted">For percentage: enter value between 0-100. For fixed: enter amount in KES.</small>
                            </div>
                            <div class="mb-3 form-check">
                                <input type="checkbox" name="active" class="form-check-input" id="active" <?php echo ($current_discount && $current_discount['active']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="active">Activate this discount immediately</label>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Discount
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-history"></i> Discount History</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead>
                                    <tr>
                                        <th>Type</th>
                                        <th>Value</th>
                                        <th>Status</th>
                                        <th>Updated At</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($discount_history) > 0): ?>
                                        <?php while($discount = mysqli_fetch_assoc($discount_history)): ?>
                                        <tr>
                                            <td>
                                                <span class="badge <?php echo $discount['type'] == 'percentage' ? 'bg-info' : 'bg-primary'; ?>">
                                                    <?php echo ucfirst($discount['type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo $discount['type'] == 'percentage' ? $discount['value'].'%' : 'KES '.number_format($discount['value'], 2); ?>
                                            </td>
                                            <td>
                                                <?php if($discount['active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('Y-m-d H:i', strtotime($discount['updated_at'])); ?></td>
                                            <td>
                                                <?php if($discount['active']): ?>
                                                    <form method="POST" style="display:inline">
                                                        <input type="hidden" name="action" value="deactivate">
                                                        <input type="hidden" name="id" value="<?php echo $discount['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Deactivate this discount?')">
                                                            <i class="fas fa-ban"></i> Deactivate
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center">No discount history found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Discount Stats -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar"></i> Discount Impact</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get discount impact statistics
                        $total_sales = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total) as total, SUM(discount) as total_discount, COUNT(*) as count FROM sales"));
                        $avg_discount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(discount) as avg_discount FROM sales WHERE discount > 0"));
                        ?>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="stats-card">
                                    <i class="fas fa-chart-line fa-2x" style="color: #d35400;"></i>
                                    <h3>KES <?php echo number_format($total_sales['total'] ?? 0, 2); ?></h3>
                                    <p>Total Sales Revenue</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stats-card">
                                    <i class="fas fa-gift fa-2x" style="color: #28a745;"></i>
                                    <h3>KES <?php echo number_format($total_sales['total_discount'] ?? 0, 2); ?></h3>
                                    <p>Total Discount Given</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stats-card">
                                    <i class="fas fa-percent fa-2x" style="color: #ffc107;"></i>
                                    <h3>KES <?php echo number_format($avg_discount['avg_discount'] ?? 0, 2); ?></h3>
                                    <p>Average Discount per Sale</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>