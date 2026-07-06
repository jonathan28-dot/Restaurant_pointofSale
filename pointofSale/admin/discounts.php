<?php
// Set default timezone to fix hour calculation
date_default_timezone_set('Africa/Nairobi'); // East Africa Time

require_once '../config/db.php';
if(!isSuperAdmin()) redirect('../pos/index.php');

// Function to safely execute queries and handle errors
function safe_query($conn, $query) {
    $result = mysqli_query($conn, $query);
    if(!$result) {
        error_log("MySQL Error: " . mysqli_error($conn) . " in query: " . $query);
        return false;
    }
    return $result;
}

// Auto-deactivate expired discounts (only those with end_date)
$deactivate_query = "UPDATE discounts SET active=0 WHERE active=1 AND end_date IS NOT NULL AND end_date < NOW()";
safe_query($conn, $deactivate_query);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['action'])) {
        if($_POST['action'] == 'update') {
            $type = mysqli_real_escape_string($conn, $_POST['type']);
            $value = floatval($_POST['value']);
            $duration_type = mysqli_real_escape_string($conn, $_POST['duration_type']);
            $start_date = null;
            $end_date = null;
            $is_recurring_weekend = 0;
            
            // Calculate dates based on duration type
            if($duration_type == 'days') {
                $days = (int)$_POST['duration_days'];
                $start_date = date('Y-m-d H:i:s');
                $end_date = date('Y-m-d H:i:s', strtotime("+$days days"));
            }
            elseif($duration_type == 'weeks') {
                $weeks = (int)$_POST['duration_weeks'];
                $start_date = date('Y-m-d H:i:s');
                $end_date = date('Y-m-d H:i:s', strtotime("+$weeks weeks"));
            }
            elseif($duration_type == 'weekend') {
                // Set for upcoming weekend (Friday 5pm to Monday 8am)
                $now = new DateTime();
                $dayOfWeek = $now->format('N');
                
                // Find next Friday
                $daysUntilFriday = (5 - $dayOfWeek + 7) % 7;
                if($daysUntilFriday == 0 && $now->format('H') >= 17) {
                    $daysUntilFriday = 7;
                }
                
                $start_date = (new DateTime())->modify("+$daysUntilFriday days")->setTime(17, 0, 0)->format('Y-m-d H:i:s');
                $end_date = (new DateTime())->modify("+" . ($daysUntilFriday + 3) . " days")->setTime(8, 0, 0)->format('Y-m-d H:i:s');
                $is_recurring_weekend = isset($_POST['recurring_weekend']) ? 1 : 0;
            }
            elseif($duration_type == 'custom') {
                if(!empty($_POST['start_date'])) {
                    $start_date = date('Y-m-d H:i:s', strtotime($_POST['start_date']));
                }
                if(!empty($_POST['end_date'])) {
                    $end_date = date('Y-m-d H:i:s', strtotime($_POST['end_date']));
                }
            }
            else {
                // Permanent discount - no expiry
                $start_date = null;
                $end_date = null;
            }
            
            // Deactivate all discounts first
            safe_query($conn, "UPDATE discounts SET active=0");
            
            // Insert new discount
            $start_date_sql = $start_date ? "'$start_date'" : "NULL";
            $end_date_sql = $end_date ? "'$end_date'" : "NULL";
            
            $query = "INSERT INTO discounts (type, value, start_date, end_date, duration_type, is_recurring_weekend, active) 
                      VALUES ('$type', '$value', $start_date_sql, $end_date_sql, '$duration_type', $is_recurring_weekend, 1)";
            
            if(safe_query($conn, $query)) {
                $_SESSION['success'] = "Discount activated successfully!";
            } else {
                $_SESSION['error'] = "Error saving discount. Please try again.";
            }
            
            header("Location: discounts.php");
            exit();
        } 
        elseif($_POST['action'] == 'deactivate') {
            $id = (int)$_POST['id'];
            safe_query($conn, "UPDATE discounts SET active=0 WHERE id=$id");
            $_SESSION['success'] = "Discount deactivated successfully!";
            header("Location: discounts.php");
            exit();
        }
        elseif($_POST['action'] == 'delete') {
            $id = (int)$_POST['id'];
            safe_query($conn, "DELETE FROM discounts WHERE id=$id");
            $_SESSION['success'] = "Discount deleted successfully!";
            header("Location: discounts.php");
            exit();
        }
    }
}

// Get current active discount
$current_query = safe_query($conn, "SELECT * FROM discounts WHERE active=1 ORDER BY id DESC LIMIT 1");
$current_discount = ($current_query && mysqli_num_rows($current_query) > 0) ? mysqli_fetch_assoc($current_query) : null;

// Check if the active discount has expired
$is_expired = false;
if($current_discount && !empty($current_discount['end_date']) && $current_discount['end_date'] != '0000-00-00 00:00:00') {
    $is_expired = strtotime($current_discount['end_date']) < time();
}

// Get all discounts for history
$history_query = safe_query($conn, "SELECT * FROM discounts ORDER BY id DESC LIMIT 20");
$has_history = ($history_query && mysqli_num_rows($history_query) > 0);

include '../includes/header.php';
include 'sidebar.php';
?>

<style>
.discount-timer {
    background: linear-gradient(135deg, #e67d22f7 0%, #764ba2 100%);
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 20px;
    color: white;
    text-align: center;
}

.timer-digits {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.timer-block {
    text-align: center;
    background: rgba(255,255,255,0.2);
    padding: 10px;
    border-radius: 10px;
    min-width: 70px;
}

.timer-block .number {
    font-size: 36px;
    font-weight: bold;
    font-family: monospace;
}

.timer-block .label {
    font-size: 10px;
    opacity: 0.8;
    margin-top: 5px;
}

.duration-options {
    display: flex;
    gap: 10px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

.duration-btn {
    flex: 1;
    padding: 10px;
    border: 2px solid #dee2e6;
    background: white;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
}

.duration-btn.active {
    border-color: #e67e22;
    background: #fff3e6;
    color: #e67e22;
}

.duration-fields {
    display: none;
    animation: fadeIn 0.3s;
}

.duration-fields.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

.stats-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    margin-bottom: 15px;
}

.stats-card h3 {
    font-size: 24px;
    margin: 10px 0;
    color: #e67e22;
}

.countdown-badge {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: linear-gradient(135deg, #e67e22, #d35400);
    color: white;
    padding: 12px 20px;
    border-radius: 50px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    z-index: 1000;
    display: none;
    align-items: center;
    gap: 10px;
    cursor: pointer;
}

.countdown-badge.show {
    display: flex;
}

.recurring-checkbox {
    margin-top: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 8px;
}

@media (max-width: 768px) {
    .timer-block {
        min-width: 50px;
        padding: 5px;
    }
    .timer-block .number {
        font-size: 20px;
    }
}
</style>

<div class="with-sidebar">
    <div class="container-fluid">
        <!-- Floating Countdown Badge -->
        <div id="countdownBadge" class="countdown-badge">
            <i class="fas fa-clock"></i>
            <span>Discount ends in: </span>
            <span id="countdownTimer" class="time"></span>
        </div>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-percent"></i> Active Discount</h5>
                    </div>
                    <div class="card-body">
                        <?php if($current_discount): ?>
                            <?php if($is_expired): ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>Discount Expired!</strong> This discount has expired. Please create a new discount below.
                                </div>
                            <?php endif; ?>
                            
                            <div class="alert alert-success">
                                <strong><i class="fas fa-tag"></i> Current Discount:</strong><br>
                                <?php if($current_discount['type'] == 'percentage'): ?>
                                    🎉 <strong><?php echo $current_discount['value']; ?>% OFF</strong> on all items!
                                <?php else: ?>
                                    🎉 <strong>KES <?php echo number_format($current_discount['value'], 2); ?> OFF</strong> on total bill!
                                <?php endif; ?>
                                
                                <?php if($current_discount['duration_type'] == 'permanent'): ?>
                                    <br><small><i class="fas fa-infinity"></i> Permanent discount - No expiry</small>
                                <?php elseif(!empty($current_discount['end_date']) && $current_discount['end_date'] != '0000-00-00 00:00:00'): ?>
                                    <br><small><i class="fas fa-calendar-alt"></i> Valid until: <?php echo date('Y-m-d H:i', strtotime($current_discount['end_date'])); ?></small>
                                <?php endif; ?>
                            </div>
                            
                            <?php if(!empty($current_discount['end_date']) && $current_discount['end_date'] != '0000-00-00 00:00:00' && !$is_expired): ?>
                            <div class="discount-timer" id="discountTimer">
                                <div class="timer-title"><i class="fas fa-hourglass-half"></i> Discount Ends In:</div>
                                <div class="timer-digits" id="timerDigits">
                                    <div class="timer-block">
                                        <div class="number" id="daysCount">00</div>
                                        <div class="label">Days</div>
                                    </div>
                                    <div class="timer-block">
                                        <div class="number" id="hoursCount">00</div>
                                        <div class="label">Hours</div>
                                    </div>
                                    <div class="timer-block">
                                        <div class="number" id="minutesCount">00</div>
                                        <div class="label">Minutes</div>
                                    </div>
                                    <div class="timer-block">
                                        <div class="number" id="secondsCount">00</div>
                                        <div class="label">Seconds</div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No active discount at the moment.<br>
                                <small>Create a new discount below to attract more customers!</small>
                            </div>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <form method="POST" id="discountForm">
                            <input type="hidden" name="action" value="update">
                            
                            <div class="mb-3">
                                <label><i class="fas fa-tag"></i> Discount Type</label>
                                <select name="type" class="form-control" required>
                                    <option value="percentage">Percentage (%) - X% off</option>
                                    <option value="fixed">Fixed Amount (KES) - KES X off</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label><i class="fas fa-dollar-sign"></i> Discount Value</label>
                                <input type="number" name="value" class="form-control" step="0.01" required placeholder="Enter discount value">
                                <small class="text-muted">For percentage: enter 0-100. For fixed: enter amount in KES.</small>
                            </div>
                            
                            <div class="mb-3">
                                <label><i class="fas fa-clock"></i> Duration</label>
                                <div class="duration-options">
                                    <div class="duration-btn" data-duration="permanent">
                                        <i class="fas fa-infinity"></i><br>Permanent
                                    </div>
                                    <div class="duration-btn" data-duration="days">
                                        <i class="fas fa-calendar-day"></i><br>Days
                                    </div>
                                    <div class="duration-btn" data-duration="weeks">
                                        <i class="fas fa-calendar-week"></i><br>Weeks
                                    </div>
                                    <div class="duration-btn" data-duration="weekend">
                                        <i class="fas fa-calendar-weekend"></i><br>Weekend
                                    </div>
                                    <div class="duration-btn" data-duration="custom">
                                        <i class="fas fa-calendar-alt"></i><br>Custom Date
                                    </div>
                                </div>
                                <input type="hidden" name="duration_type" id="duration_type" value="permanent">
                            </div>
                            
                            <!-- Days Duration -->
                            <div id="days_fields" class="duration-fields">
                                <div class="mb-3">
                                    <label>Duration (Days)</label>
                                    <select name="duration_days" class="form-control">
                                        <option value="1">1 Day</option>
                                        <option value="2">2 Days</option>
                                        <option value="3">3 Days</option>
                                        <option value="5">5 Days</option>
                                        <option value="7">7 Days (1 Week)</option>
                                        <option value="14">14 Days (2 Weeks)</option>
                                        <option value="30">30 Days (1 Month)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Weeks Duration -->
                            <div id="weeks_fields" class="duration-fields">
                                <div class="mb-3">
                                    <label>Duration (Weeks)</label>
                                    <select name="duration_weeks" class="form-control">
                                        <option value="1">1 Week</option>
                                        <option value="2">2 Weeks</option>
                                        <option value="3">3 Weeks</option>
                                        <option value="4">4 Weeks (1 Month)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Weekend Duration -->
                            <div id="weekend_fields" class="duration-fields">
                                <div class="mb-3">
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> Weekend discount runs from <strong>Friday 5:00 PM</strong> to <strong>Monday 8:00 AM</strong>
                                    </div>
                                    <div class="recurring-checkbox">
                                        <input type="checkbox" name="recurring_weekend" id="recurring_weekend" value="1">
                                        <label for="recurring_weekend">
                                            <i class="fas fa-sync-alt"></i> Make this a recurring weekend discount (applies every weekend)
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Custom Date Range -->
                            <div id="custom_fields" class="duration-fields">
                                <div class="mb-3">
                                    <label>Start Date & Time</label>
                                    <input type="datetime-local" name="start_date" class="form-control">
                                </div>
                                <div class="mb-3">
                                    <label>End Date & Time</label>
                                    <input type="datetime-local" name="end_date" class="form-control">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-save"></i> Activate Discount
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
                                        <th>Duration</th>
                                        <th>Valid Until</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($has_history): ?>
                                        <?php while($discount = mysqli_fetch_assoc($history_query)): ?>
                                        <?php 
                                        $is_expired_record = !empty($discount['end_date']) && $discount['end_date'] != '0000-00-00 00:00:00' && strtotime($discount['end_date']) < time();
                                        $is_active_record = ($discount['active'] == 1) && !$is_expired_record;
                                        ?>
                                        <tr>
                                            <td><?php echo ucfirst($discount['type']); ?></td>
                                            <td><?php echo $discount['type'] == 'percentage' ? $discount['value'].'%' : 'KES '.number_format($discount['value'], 2); ?></td>
                                            <td><?php echo ucfirst($discount['duration_type']); ?></td>
                                            <td>
                                                <?php if(!empty($discount['end_date']) && $discount['end_date'] != '0000-00-00 00:00:00'): ?>
                                                    <?php echo date('Y-m-d H:i', strtotime($discount['end_date'])); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">No expiry</span>
                                                <?php endif; ?>
                                              </td>
                                            <td>
                                                <?php if($is_active_record): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php elseif($is_expired_record): ?>
                                                    <span class="badge bg-secondary">Expired</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                              </td>
                                            <td>
                                                <?php if($is_active_record): ?>
                                                    <form method="POST" style="display:inline" onsubmit="return confirm('Deactivate this discount?')">
                                                        <input type="hidden" name="action" value="deactivate">
                                                        <input type="hidden" name="id" value="<?php echo $discount['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-warning" title="Deactivate">
                                                            <i class="fas fa-ban"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this discount permanently?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo $discount['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                              </td>
                                          </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">
                                                <i class="fas fa-info-circle"></i> No discount history found
                                            </td>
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
                        $total_query = safe_query($conn, "SELECT SUM(total) as total, SUM(discount) as total_discount, COUNT(*) as count FROM sales");
                        $total_sales = ($total_query && mysqli_num_rows($total_query) > 0) ? mysqli_fetch_assoc($total_query) : ['total' => 0, 'total_discount' => 0, 'count' => 0];
                        ?>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="stats-card">
                                    <i class="fas fa-chart-line" style="color: #e67e22; font-size: 32px;"></i>
                                    <h3>KES <?php echo number_format($total_sales['total'] ?? 0, 2); ?></h3>
                                    <p>Total Sales Revenue</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stats-card">
                                    <i class="fas fa-gift" style="color: #28a745; font-size: 32px;"></i>
                                    <h3>KES <?php echo number_format($total_sales['total_discount'] ?? 0, 2); ?></h3>
                                    <p>Total Discount Given</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stats-card">
                                    <i class="fas fa-shopping-cart" style="color: #17a2b8; font-size: 32px;"></i>
                                    <h3><?php echo $total_sales['count'] ?? 0; ?></h3>
                                    <p>Total Sales with Discount</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Duration selector
document.querySelectorAll('.duration-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const duration = this.dataset.duration;
        
        document.querySelectorAll('.duration-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        document.querySelectorAll('.duration-fields').forEach(field => {
            field.classList.remove('active');
        });
        
        if(duration !== 'permanent') {
            const targetField = document.getElementById(`${duration}_fields`);
            if(targetField) targetField.classList.add('active');
        }
        
        document.getElementById('duration_type').value = duration;
    });
});

// Timer countdown - FIXED with proper 24-hour calculation
<?php if($current_discount && !empty($current_discount['end_date']) && $current_discount['end_date'] != '0000-00-00 00:00:00' && !$is_expired): ?>
// Get the end time from PHP (already in correct timezone)
const endDateTimeString = "<?php echo date('Y-m-d H:i:s', strtotime($current_discount['end_date'])); ?>";
const endTime = new Date(endDateTimeString).getTime();

console.log("End Time:", new Date(endTime));
console.log("Current Time:", new Date());

function updateCountdown() {
    const now = new Date().getTime();
    let distance = endTime - now;
    
    if(distance < 0) {
        const timerDigits = document.getElementById('timerDigits');
        if(timerDigits) {
            timerDigits.innerHTML = '<div class="timer-block" style="width:100%"><div class="number">EXPIRED</div><div class="label">Discount has ended</div></div>';
        }
        const badge = document.getElementById('countdownBadge');
        if(badge) badge.classList.remove('show');
        clearInterval(timerInterval);
        setTimeout(() => location.reload(), 3000);
        return;
    }
    
    // Calculate using total seconds approach - ensures 24 hours = 1 day exactly
    const totalSeconds = Math.floor(distance / 1000);
    const days = Math.floor(totalSeconds / 86400); // 86400 seconds = 24 hours
    const remainingSeconds = totalSeconds % 86400;
    const hours = Math.floor(remainingSeconds / 3600);
    const minutes = Math.floor((remainingSeconds % 3600) / 60);
    const seconds = remainingSeconds % 60;
    
    // Debug output to check calculations
    console.log("Days:", days, "Hours:", hours, "Minutes:", minutes, "Seconds:", seconds);
    
    const daysElem = document.getElementById('daysCount');
    const hoursElem = document.getElementById('hoursCount');
    const minutesElem = document.getElementById('minutesCount');
    const secondsElem = document.getElementById('secondsCount');
    
    if(daysElem) daysElem.textContent = String(days).padStart(2, '0');
    if(hoursElem) hoursElem.textContent = String(hours).padStart(2, '0');
    if(minutesElem) minutesElem.textContent = String(minutes).padStart(2, '0');
    if(secondsElem) secondsElem.textContent = String(seconds).padStart(2, '0');
    
    const timerDisplay = document.getElementById('countdownTimer');
    if(timerDisplay) {
        if(days > 0) {
            timerDisplay.innerHTML = `${days}d ${hours}h ${minutes}m`;
        } else if(hours > 0) {
            timerDisplay.innerHTML = `${hours}h ${minutes}m ${seconds}s`;
        } else {
            timerDisplay.innerHTML = `${minutes}m ${seconds}s`;
        }
    }
    
    const badge = document.getElementById('countdownBadge');
    if(badge && !badge.classList.contains('show')) {
        badge.classList.add('show');
    }
}

const timerInterval = setInterval(updateCountdown, 1000);
updateCountdown();
<?php endif; ?>

// Set default selection to Permanent
document.querySelector('.duration-btn[data-duration="permanent"]').click();

// Form validation
document.getElementById('discountForm').addEventListener('submit', function(e) {
    const value = parseFloat(document.querySelector('input[name="value"]').value);
    const type = document.querySelector('select[name="type"]').value;
    
    if(isNaN(value) || value <= 0) {
        e.preventDefault();
        alert('Please enter a valid discount value greater than 0');
        return false;
    }
    
    if(type === 'percentage' && value > 100) {
        e.preventDefault();
        alert('Percentage discount cannot exceed 100%');
        return false;
    }
    
    const durationType = document.getElementById('duration_type').value;
    if(durationType === 'custom') {
        const startDate = document.querySelector('input[name="start_date"]').value;
        const endDate = document.querySelector('input[name="end_date"]').value;
        
        if(!startDate || !endDate) {
            e.preventDefault();
            alert('Please select both start and end dates');
            return false;
        }
        
        if(new Date(startDate) >= new Date(endDate)) {
            e.preventDefault();
            alert('End date must be after start date');
            return false;
        }
    }
    
    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    if(submitBtn) {
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Activating...';
        submitBtn.disabled = true;
    }
});
</script>

<?php include '../includes/footer.php'; ?>