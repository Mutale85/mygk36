<?php
require_once '../config/database.php';

// Check if tenant is logged in
if (!isTenantLoggedIn()) {
    redirect('../tenant/login');
}

$tenant_id = $_SESSION['tenant_id'];
$property_id = $_SESSION['property_id'];

// Get detailed property information
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, u.full_name as owner_name, u.phone_number as owner_phone
                      FROM properties p 
                      JOIN categories c ON p.category_id = c.id 
                      JOIN users u ON p.user_id = u.id
                      WHERE p.id = ?");
$stmt->execute([$property_id]);
$property = $stmt->fetch();

// Get tenant information
$stmt = $pdo->prepare("SELECT * FROM tenants WHERE id = ?");
$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch();

// Get all property images
$stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC");
$stmt->execute([$property_id]);
$images = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Property - Tenant Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            transition: all 0.3s;
            transform: translateX(-100%);
        }
        .sidebar.show {
            transform: translateX(0);
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 2px 0;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        .property-image {
            height: 300px;
            object-fit: cover;
        }
        .image-gallery {
            height: 200px;
            object-fit: cover;
        }
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            z-index: 998;
        }
        .sidebar-overlay.show {
            display: block;
        }
        .mobile-menu-toggle {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 999;
            display: none;
        }
        @media (max-width: 991.98px) {
            .mobile-menu-toggle {
                display: block;
            }
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                overflow-y: auto;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Toggle Button and Overlay -->
    <button class="mobile-menu-toggle btn btn-primary" id="mobileMenuToggle">
        <i class="fas fa-bars"></i>
    </button>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar" id="sidebar">
                    <div class="p-3">
                        <h4 class="text-white mb-4">
                            <i class="fas fa-home me-2"></i>Tenant Portal
                        </h4>
                        <nav class="nav flex-column">
                            <a class="nav-link" href="dashboard">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                            <a class="nav-link active" href="property">
                                <i class="fas fa-home me-2"></i>My Property
                            </a>
                            <a class="nav-link" href="payments">
                                <i class="fas fa-credit-card me-2"></i>Payments
                            </a>
                            <a class="nav-link" href="maintenance">
                                <i class="fas fa-tools me-2"></i>Maintenance
                            </a>
                            <a class="nav-link" href="documents">
                                <i class="fas fa-file-alt me-2"></i>Documents
                            </a>
                            <a class="nav-link" href="profile">
                                <i class="fas fa-user me-2"></i>Profile
                            </a>
                            <hr class="text-white-50">
                            <a class="nav-link" href="../logout">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </nav>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="main-content p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2><i class="fas fa-home me-2"></i>My Property</h2>
                            <p class="text-muted">Detailed information about your rental property</p>
                        </div>
                        <a href="dashboard" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                    
                    <!-- Property Details -->
                    <div class="row">
                        <div class="col-lg-8">
                            <!-- Property Images -->
                            <?php if (!empty($images)): ?>
                                <div class="card mb-4">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="fas fa-images me-2"></i>Property Images</h5>
                                        
                                        <!-- Main Image -->
                                        <?php if ($images[0]): ?>
                                            <div class="mb-3">
                                                <img src="../<?php echo $images[0]['image_path']; ?>" class="img-fluid property-image rounded" alt="Property Image">
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Image Gallery -->
                                        <?php if (count($images) > 1): ?>
                                            <div class="row">
                                                <?php for ($i = 1; $i < count($images); $i++): ?>
                                                    <div class="col-md-3 mb-2">
                                                        <img src="../<?php echo $images[$i]['image_path']; ?>" class="img-fluid image-gallery rounded" alt="Property Image">
                                                    </div>
                                                <?php endfor; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Property Information -->
                            <div class="card mb-4">
                                <div class="card-body">
                                    <h3 class="card-title"><?php echo $property['title']; ?></h3>
                                    <p class="text-muted"><?php echo $property['category_name']; ?> - <?php echo ucfirst($property['property_type']); ?></p>
                                    
                                    <?php if ($property['description']): ?>
                                        <div class="mb-4">
                                            <h5>Description</h5>
                                            <p><?php echo nl2br($property['description']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($property['address']): ?>
                                        <div class="mb-4">
                                            <h5><i class="fas fa-map-marker-alt me-2"></i>Address</h5>
                                            <p><?php echo nl2br($property['address']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <!-- Property Details Card -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5><i class="fas fa-info-circle me-2"></i>Property Details</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <strong>Property Type:</strong><br>
                                        <span class="badge bg-primary"><?php echo ucfirst($property['property_type']); ?></span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Category:</strong><br>
                                        <?php echo $property['category_name']; ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Monthly Rent:</strong><br>
                                        <span class="h5 text-success">ZMW <?php echo number_format($property['monthly_rent'], 2); ?></span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Status:</strong><br>
                                        <span class="badge bg-<?php echo $property['status'] == 'available' ? 'success' : ($property['status'] == 'occupied' ? 'primary' : 'warning'); ?>">
                                            <?php echo ucfirst($property['status']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Property ID:</strong><br>
                                        <code><?php echo $property['id']; ?></code>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Lease Information -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5><i class="fas fa-calendar me-2"></i>Lease Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <strong>Your Rent Amount:</strong><br>
                                        <span class="h5 text-primary">ZMW <?php echo number_format($tenant['rent_amount'], 2); ?>/month</span>
                                    </div>
                                    
                                    <?php if ($tenant['lease_start_date'] && $tenant['lease_end_date']): ?>
                                        <div class="mb-3">
                                            <strong>Lease Period:</strong><br>
                                            <?php echo date('M d, Y', strtotime($tenant['lease_start_date'])); ?> - 
                                            <?php echo date('M d, Y', strtotime($tenant['lease_end_date'])); ?>
                                        </div>
                                        
                                        <?php
                                        $today = new DateTime();
                                        $lease_end = new DateTime($tenant['lease_end_date']);
                                        $days_remaining = $today->diff($lease_end)->days;
                                        if ($today > $lease_end) {
                                            $days_remaining = -$days_remaining;
                                        }
                                        ?>
                                        
                                        <div class="alert alert-<?php echo $days_remaining > 30 ? 'success' : ($days_remaining > 0 ? 'warning' : 'danger'); ?>">
                                            <?php if ($days_remaining > 0): ?>
                                                <i class="fas fa-clock me-2"></i><?php echo $days_remaining; ?> days remaining
                                            <?php elseif ($days_remaining == 0): ?>
                                                <i class="fas fa-exclamation-triangle me-2"></i>Lease expires today
                                            <?php else: ?>
                                                <i class="fas fa-times-circle me-2"></i>Lease expired <?php echo abs($days_remaining); ?> days ago
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">No lease information available</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Contact Information -->
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-phone me-2"></i>Contact Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <strong>Property Owner:</strong><br>
                                        <?php echo $property['owner_name']; ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <strong>Owner Phone:</strong><br>
                                        <a href="tel:<?php echo $property['owner_phone']; ?>" class="text-decoration-none">
                                            <i class="fas fa-phone me-1"></i><?php echo $property['owner_phone']; ?>
                                        </a>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="tel:<?php echo $property['owner_phone']; ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-phone me-2"></i>Call Owner
                                        </a>
                                        <a href="maintenance" class="btn btn-outline-warning">
                                            <i class="fas fa-tools me-2"></i>Request Maintenance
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
    <!-- Mobile Menu Toggle Script -->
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
