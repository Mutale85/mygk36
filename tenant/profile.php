<?php
require_once '../config/database.php';

// Check if tenant is logged in
if (!isTenantLoggedIn()) {
    redirect('../tenant/login');
}

$tenant_id = $_SESSION['tenant_id'];

// Get tenant information
$stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ?");
$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $phone_number = sanitize($_POST['phone_number']);
        $address = sanitize($_POST['address']);
        
        $stmt = $pdo->prepare("UPDATE tenants SET full_name = ?, email = ?, phone_number = ?, address = ? WHERE id = ?");
        if ($stmt->execute([$full_name, $email, $phone_number, $address, $tenant_id])) {
            $success = 'Profile updated successfully!';
            $_SESSION['tenant_name'] = $full_name;
            $_SESSION['tenant_phone'] = $phone_number;
            // Refresh tenant data
            $stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ?");
            $stmt->execute([$tenant_id]);
            $tenant = $stmt->fetch();
        } else {
            $error = 'Failed to update profile';
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (password_verify($current_password, $tenant['password'])) {
            if ($new_password === $confirm_password) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE tenants SET password = ? WHERE id = ?");
                if ($stmt->execute([$hashed_password, $tenant_id])) {
                    $success = 'Password changed successfully!';
                } else {
                    $error = 'Failed to change password';
                }
            } else {
                $error = 'New passwords do not match';
            }
        } else {
            $error = 'Current password is incorrect';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Tenant Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../dist/css/main.css" rel="stylesheet">
</head>
<body>
    <!-- Added mobile menu toggle button and overlay -->
    <?php include "t_toggle.php"?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include "t_nav.php"?>
            
            <!-- Main Content -->
            <div class="col-md-12">
                <div class="main-content p-4">
                    <!-- Header -->
                    <div class="mb-4">
                        <h2><i class="fas fa-user me-2"></i>My Profile</h2>
                        <p class="text-muted">Manage your personal information and account settings</p>
                    </div>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <div class="row">
                        <!-- Profile Information -->
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-user-edit me-2"></i>Profile Information</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Full Name</label>
                                            <input type="text" class="form-control" name="full_name" value="<?php echo htmlspecialchars($tenant['full_name']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($tenant['email']); ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Phone Number</label>
                                            <input type="tel" class="form-control" name="phone_number" value="<?php echo htmlspecialchars($tenant['phone_number']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Address</label>
                                            <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($tenant['address']); ?></textarea>
                                        </div>
                                        <button type="submit" name="update_profile" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Update Profile
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Change Password -->
                        <div class="col-lg-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-lock me-2"></i>Change Password</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST">
                                        <div class="mb-3">
                                            <label class="form-label">Current Password</label>
                                            <input type="password" class="form-control" name="current_password" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">New Password</label>
                                            <input type="password" class="form-control" name="new_password" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Confirm New Password</label>
                                            <input type="password" class="form-control" name="confirm_password" required>
                                        </div>
                                        <button type="submit" name="change_password" class="btn btn-warning">
                                            <i class="fas fa-key me-2"></i>Change Password
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <!-- Account Status -->
                            <div class="card mt-4">
                                <div class="card-header">
                                    <h5><i class="fas fa-info-circle me-2"></i>Account Status</h5>
                                </div>
                                <div class="card-body">
                                    <p><strong>Status:</strong> 
                                        <span class="badge bg-<?php echo $tenant['status'] == 'active' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($tenant['status']); ?>
                                        </span>
                                    </p>
                                    <p><strong>Tenant ID:</strong> <code><?php echo $tenant['id']; ?></code></p>
                                    <p><strong>Member Since:</strong> <?php echo date('M d, Y', strtotime($tenant['created_at'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/main.js"></script>
    <!-- Added mobile menu toggle script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggle = document.getElementById('mobileMenuToggle');
        
        toggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
        
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    });
    </script>
</body>
</html>
