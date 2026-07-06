<?php
require_once 'config/db.php';

if (isLoggedIn()) {
    if ($_SESSION['role'] == 'super_admin') {
        header("Location: admin/dashboard.php");
        exit();
    } else {
        header("Location: pos/index.php");
        exit();
    }
}

$error = '';
$success = '';
$token = isset($_GET['token']) ? $_GET['token'] : '';

// Debug - show what token we received
if ($token) {
    // First, check if token exists in database
    $query = "SELECT * FROM password_resets WHERE token = '$token'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $reset_data = mysqli_fetch_assoc($result);
        
        // Check if token is used
        if ($reset_data['used'] == 1) {
            $error = "This reset link has already been used.";
        }
        // Check if token is expired
        elseif (strtotime($reset_data['expires_at']) < time()) {
            $error = "This reset link has expired. Expired at: " . $reset_data['expires_at'];
        }
        else {
            // Token is valid
            $valid_token = true;
            $user_id = $reset_data['user_id'];
            $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id"));
        }
    } else {
        $error = "Token not found in database. Token received: " . substr($token, 0, 30);
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $token = $_POST['token'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters!";
    } else {
        // Get reset data
        $query = "SELECT * FROM password_resets WHERE token = '$token' AND used = 0";
        $result = mysqli_query($conn, $query);
        
        if (mysqli_num_rows($result) == 1) {
            $reset = mysqli_fetch_assoc($result);
            
            // Check expiry
            if (strtotime($reset['expires_at']) > time()) {
                $user_id = $reset['user_id'];
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $update = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";
                if (mysqli_query($conn, $update)) {
                    // Mark token as used
                    mysqli_query($conn, "UPDATE password_resets SET used = 1 WHERE token = '$token'");
                    $success = "Password reset successfully! You can now login.";
                } else {
                    $error = "Error updating password.";
                }
            } else {
                $error = "Reset link has expired.";
            }
        } else {
            $error = "Invalid reset token.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #d35400 0%, #9a6bca 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .reset-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
            padding: 40px 35px;
        }
        .logo-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #d35400 0%, #9a6bca 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
        }
        .logo-icon i { font-size: 28px; color: white; }
        h2 { text-align: center; font-size: 24px; font-weight: 700; margin-bottom: 10px; }
        .alert-custom {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .alert-danger { background: #fee2e2; border-left: 3px solid #dc3545; color: #dc3545; }
        .alert-success { background: #d1fae5; border-left: 3px solid #10b981; color: #065f46; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-wrapper i {
            position: absolute;
            left: 12px;
            color: #adb5bd;
        }
        .input-wrapper input {
            width: 100%;
            padding: 12px 12px 12px 40px;
            border: 1.5px solid #e9ecef;
            border-radius: 10px;
        }
        .password-toggle {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            cursor: pointer;
        }
        .btn-reset {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #d35400 0%, #9a6bca 100%);
            border: none;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #667eea; text-decoration: none; }
        .info-box {
            background: #e3f2fd;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="reset-card">
        <div class="logo-icon"><i class="fas fa-key"></i></div>
        <h2>Reset Password</h2>
        
        <?php if(isset($valid_token) && $valid_token && isset($user)): ?>
            <div class="info-box">
                <i class="fas fa-user"></i> Resetting password for: <strong><?php echo htmlspecialchars($user['email']); ?></strong>
            </div>
            
            <?php if($error): ?>
                <div class="alert-custom alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert-custom alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
                <div class="back-link">
                    <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
                </div>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="reset_password" value="1">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="form-group">
                        <label>New Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="new_password" id="new_password" required placeholder="Minimum 6 characters">
                            <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                                <i class="fas fa-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" name="confirm_password" id="confirm_password" required placeholder="Confirm password">
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-reset">Reset Password</button>
                </form>
                <div class="back-link">
                    <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
                </div>
            <?php endif; ?>
            
        <?php elseif($token): ?>
            <div class="alert-custom alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error ?: "Invalid reset link. Please request a new one."; ?>
            </div>
            <div class="back-link">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
            </div>
            
        <?php else: ?>
            <div class="alert-custom alert-danger">
                <i class="fas fa-exclamation-circle"></i> No reset token provided. Please request a new password reset link.
            </div>
            <div class="back-link">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function togglePassword(fieldId) {
            const input = document.getElementById(fieldId);
            const icon = input.parentElement.querySelector('.password-toggle i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        }
    </script>
</body>
</html>