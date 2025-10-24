<?php
require_once '../config/database.php';

// Check if tenant is logged in
if (!isTenantLoggedIn()) {
    redirect('../tenant/login');
}

$tenant_id = $_SESSION['tenant_id'];
$property_id = $_SESSION['property_id'];

// Get tenant information
$stmt = $pdo->prepare("SELECT t.*, p.title as property_title, p.description as property_description, 
                      p.address as property_address, p.property_type, p.monthly_rent as property_rent,
                      c.name as category_name
                      FROM tenants t 
                      JOIN properties p ON t.property_id = p.id 
                      JOIN categories c ON p.category_id = c.id
                      WHERE t.id = ?");
$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch();

// Get property images
$stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC");
$stmt->execute([$property_id]);
$images = $stmt->fetchAll();

// Calculate lease days remaining
$lease_days_remaining = 0;
if ($tenant['lease_end_date']) {
    $today = new DateTime();
    $lease_end = new DateTime($tenant['lease_end_date']);
    $lease_days_remaining = $today->diff($lease_end)->days;
    if ($today > $lease_end) {
        $lease_days_remaining = -$lease_days_remaining;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Portal - Dashboard</title>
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
                <div class="main-content p-4" id="mainContent">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2>Welcome, <?php echo $tenant['full_name']; ?>!</h2>
                            <p class="text-muted">Here's your property information and account details.</p>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Last login: <?php echo date('M d, Y H:i'); ?></small>
                        </div>
                    </div>
                    
                    <!-- Property Information -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-home me-2"></i>My Property</h5>
                                </div>
                                <div class="card-body">
                                    <h4><?php echo $tenant['property_title']; ?></h4>
                                    <p class="text-muted"><?php echo $tenant['category_name']; ?> - <?php echo ucfirst($tenant['property_type']); ?></p>
                                    
                                    <?php if ($tenant['property_description']): ?>
                                        <p><?php echo $tenant['property_description']; ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if ($tenant['property_address']): ?>
                                        <p><i class="fas fa-map-marker-alt me-2"></i><?php echo $tenant['property_address']; ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>Monthly Rent:</strong> ZMW <?php echo number_format($tenant['property_rent'], 2); ?>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Property Type:</strong> <?php echo ucfirst($tenant['property_type']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-calendar me-2"></i>Lease Information</h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($tenant['lease_start_date'] && $tenant['lease_end_date']): ?>
                                        <p><strong>Lease Period:</strong></p>
                                        <p><?php echo date('M d, Y', strtotime($tenant['lease_start_date'])); ?> - 
                                           <?php echo date('M d, Y', strtotime($tenant['lease_end_date'])); ?></p>
                                        
                                        <div class="alert alert-<?php echo $lease_days_remaining > 30 ? 'success' : ($lease_days_remaining > 0 ? 'warning' : 'danger'); ?>">
                                            <?php if ($lease_days_remaining > 0): ?>
                                                <i class="fas fa-clock me-2"></i><?php echo $lease_days_remaining; ?> days remaining
                                            <?php elseif ($lease_days_remaining == 0): ?>
                                                <i class="fas fa-exclamation-triangle me-2"></i>Lease expires today
                                            <?php else: ?>
                                                <i class="fas fa-times-circle me-2"></i>Lease expired <?php echo abs($lease_days_remaining); ?> days ago
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">No lease information available</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Property Images -->
                    <?php if (!empty($images)): ?>
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-images me-2"></i>Property Images</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <?php foreach ($images as $image): ?>
                                                <div class="col-md-3 mb-3">
                                                    <img src="../<?php echo $image['image_path']; ?>" class="img-fluid property-image rounded" alt="Property Image">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Account Information -->
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-user me-2"></i>Account Information</h5>
                                </div>
                                <div class="card-body">
                                    <p><strong>Name:</strong> <?php echo $tenant['full_name']; ?></p>
                                    <p><strong>Phone:</strong> <?php echo $tenant['phone_number']; ?></p>
                                    <?php if ($tenant['email']): ?>
                                        <p><strong>Email:</strong> <?php echo $tenant['email']; ?></p>
                                    <?php endif; ?>
                                    <?php if ($tenant['address']): ?>
                                        <p><strong>Address:</strong> <?php echo $tenant['address']; ?></p>
                                    <?php endif; ?>
                                    <p><strong>Status:</strong> 
                                        <span class="badge bg-<?php echo $tenant['status'] == 'active' ? 'success' : ($tenant['status'] == 'inactive' ? 'warning' : 'danger'); ?>">
                                            <?php echo ucfirst($tenant['status']); ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-info-circle me-2"></i>Quick Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <a href="property" class="btn btn-outline-primary">
                                            <i class="fas fa-home me-2"></i>View Property Details
                                        </a>
                                        <a href="maintenance" class="btn btn-outline-warning">
                                            <i class="fas fa-tools me-2"></i>Request Maintenance
                                        </a>
                                        <a href="documents" class="btn btn-outline-info">
                                            <i class="fas fa-file-alt me-2"></i>View Documents
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Added mobile menu toggle script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggle = document.getElementById('mobileMenuToggle');
        const mainContent = document.getElementById('mainContent');
        
        toggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
            mainContent.classList.toggle('show');
        });
        
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
            mainContent.classList.remove('show');
        });
    });
    </script>
</body>
</html>
