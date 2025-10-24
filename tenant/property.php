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
                                                <img src="../<?php echo $images[0]['image_path']; ?>" class="img-fluid property-image rounded" alt="Property Image" onclick="viewImage('../<?php echo $images[0]['image_path']; ?>')">
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Image Gallery -->
                                        <?php if (count($images) > 1): ?>
                                            <div class="row">
                                                <?php for ($i = 1; $i < count($images); $i++): ?>
                                                    <div class="col-md-3 mb-2">
                                                        <img src="../<?php echo $images[$i]['image_path']; ?>" class="img-fluid image-gallery rounded" alt="Property Image" onclick="viewImage('../<?php echo $images[$i]['image_path']; ?>')">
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

    <!-- Image Modal -->
    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <img id="modalImage" src="" class="img-fluid w-100" alt="Property Image">
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/main.js"></script>
    <script>
        function viewImage(imagePath) {
            document.getElementById('modalImage').src = imagePath;
            new bootstrap.Modal(document.getElementById('imageModal')).show();
        }
    </script>
</body>
</html>
