<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../');
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $title = sanitize($_POST['title']);
                $description = sanitize($_POST['description']);
                $property_type = sanitize($_POST['property_type']);
                $category_id = (int)$_POST['category_id'];
                $address = sanitize($_POST['address']);
                $monthly_rent = (float)$_POST['monthly_rent'];
                $status = sanitize($_POST['status']);
                
                try {
                    $stmt = $pdo->prepare("INSERT INTO properties (user_id, category_id, title, description, property_type, address, monthly_rent, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$user_id, $category_id, $title, $description, $property_type, $address, $monthly_rent, $status]);
                    $property_id = $pdo->lastInsertId();
                    
                    // Handle image uploads
                    if (!empty($_FILES['images']['name'][0])) {
                        $upload_dir = '../uploads/properties/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
                            if ($_FILES['images']['error'][$i] == 0) {
                                $file_extension = pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION);
                                $filename = $property_id . '_' . time() . '_' . $i . '.' . $file_extension;
                                $file_path = $upload_dir . $filename;
                                
                                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $file_path)) {
                                    $is_primary = $i == 0 ? 1 : 0;
                                    $stmt = $pdo->prepare("INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, ?)");
                                    $stmt->execute([$property_id, 'uploads/properties/' . $filename, $is_primary]);
                                }
                            }
                        }
                    }
                    
                    $message = 'Property added successfully!';
                } catch (Exception $e) {
                    $error = 'Error adding property: ' . $e->getMessage();
                }
                break;
                
            case 'edit':
                $id = (int)$_POST['id'];
                $title = sanitize($_POST['title']);
                $description = sanitize($_POST['description']);
                $property_type = sanitize($_POST['property_type']);
                $category_id = (int)$_POST['category_id'];
                $address = sanitize($_POST['address']);
                $monthly_rent = (float)$_POST['monthly_rent'];
                $status = sanitize($_POST['status']);
                
                try {
                    $stmt = $pdo->prepare("UPDATE properties SET title = ?, description = ?, property_type = ?, category_id = ?, address = ?, monthly_rent = ?, status = ? WHERE id = ? AND user_id = ?");
                    $stmt->execute([$title, $description, $property_type, $category_id, $address, $monthly_rent, $status, $id, $user_id]);
                    
                    // Handle image uploads
                    if (!empty($_FILES['images']['name'][0])) {
                        $upload_dir = '../uploads/properties/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }
                        
                        for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
                            if ($_FILES['images']['error'][$i] == 0) {
                                $file_extension = pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION);
                                $filename = $id . '_' . time() . '_' . $i . '.' . $file_extension;
                                $file_path = $upload_dir . $filename;
                                
                                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $file_path)) {
                                    $is_primary = $i == 0 ? 1 : 0;
                                    $stmt = $pdo->prepare("INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, ?)");
                                    $stmt->execute([$id, 'uploads/properties/' . $filename, $is_primary]);
                                }
                            }
                        }
                    }
                    
                    $message = 'Property updated successfully!';
                } catch (Exception $e) {
                    $error = 'Error updating property: ' . $e->getMessage();
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                try {
                    // Delete images first
                    $stmt = $pdo->prepare("SELECT image_path FROM property_images WHERE property_id = ?");
                    $stmt->execute([$id]);
                    $images = $stmt->fetchAll();
                    
                    foreach ($images as $image) {
                        $file_path = '../' . $image['image_path'];
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM property_images WHERE property_id = ?");
                    $stmt->execute([$id]);
                    
                    $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ? AND user_id = ?");
                    $stmt->execute([$id, $user_id]);
                    $message = 'Property deleted successfully!';
                } catch (Exception $e) {
                    $error = 'Error deleting property: ' . $e->getMessage();
                }
                break;
        }
    }
}

// Get categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Get properties with categories
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name,
                      (SELECT COUNT(*) FROM tenants WHERE property_id = p.id AND status = 'active') as tenant_count,
                      (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                      FROM properties p
                      JOIN categories c ON p.category_id = c.id
                      WHERE p.user_id = ?
                      ORDER BY p.created_at DESC");
$stmt->execute([$user_id]);
$properties = $stmt->fetchAll();

// Calculate additional statistics
$total_value = 0;
$available_count = 0;
$occupied_count = 0;
$maintenance_count = 0;

foreach ($properties as $property) {
    if ($property['monthly_rent'] > 0) {
        $total_value += $property['monthly_rent'];
    }
    switch ($property['status']) {
        case 'available':
            $available_count++;
            break;
        case 'occupied':
            $occupied_count++;
            break;
        case 'maintenance':
            $maintenance_count++;
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties - Business Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../dist/css/main.css" rel="stylesheet">
</head>
<body>
    <?php include "addon_toggle.php";?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include "addon_side_nav.php";?>
            
            <!-- Main Content -->
            <div class="col-md-12">
                <div class="main-content p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2><i class="fas fa-home me-2"></i>Properties Management</h2>
                            <p class="text-muted">Manage your rental and commercial properties</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPropertyModal">
                            <i class="fas fa-plus me-2"></i>Add Property
                        </button>
                    </div>
                    
                    <!-- Properties Summary -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-home fa-1x mb-2 text-primary"></i>
                                    <h3><?php echo count($properties); ?></h3>
                                    <p class="mb-0">Total Properties</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-building fa-1x mb-2 text-success"></i>
                                    <h3><?php echo count(array_filter($properties, function($p) { return $p['property_type'] == 'residential'; })); ?></h3>
                                    <p class="mb-0">Residential</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-store fa-1x mb-2 text-warning"></i>
                                    <h3><?php echo count(array_filter($properties, function($p) { return $p['property_type'] == 'commercial'; })); ?></h3>
                                    <p class="mb-0">Commercial</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-industry fa-1x mb-2 text-info"></i>
                                    <h3><?php echo count(array_filter($properties, function($p) { return $p['property_type'] == 'industrial'; })); ?></h3>
                                    <p class="mb-0">Industrial</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-1x mb-2 text-success"></i>
                                    <h3><?php echo $available_count; ?></h3>
                                    <p class="mb-0">Available</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-user-check fa-1x mb-2 text-primary"></i>
                                    <h3><?php echo $occupied_count; ?></h3>
                                    <p class="mb-0">Occupied</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-tools fa-1x mb-2 text-warning"></i>
                                    <h3><?php echo $maintenance_count; ?></h3>
                                    <p class="mb-0">Maintenance</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-dollar-sign fa-1x mb-2 text-info"></i>
                                    <h3>ZMW <?php echo number_format($total_value, 2); ?></h3>
                                    <p class="mb-0">Total Value</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Messages -->
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Properties Grid -->
                    <div class="row">
                        <?php if (empty($properties)): ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-home fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No properties found</h4>
                                    <p class="text-muted">Add your first property to get started</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($properties as $property): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card property-card h-100">
                                        <?php if ($property['primary_image']): ?>
                                            <img src="../<?php echo $property['primary_image']; ?>" class="card-img-top property-image" alt="Property Image">
                                        <?php else: ?>
                                            <div class="card-img-top property-image bg-light d-flex align-items-center justify-content-center">
                                                <i class="fas fa-home fa-3x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="card-body">
                                            <h5 class="card-title"><?php echo $property['title']; ?></h5>
                                            <p class="card-text text-muted"><?php echo $property['category_name']; ?> - <?php echo ucfirst($property['property_type']); ?></p>
                                            <p class="card-text"><?php echo substr($property['description'], 0, 100) . (strlen($property['description']) > 100 ? '...' : ''); ?></p>

                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="badge bg-<?php echo $property['status'] == 'available' ? 'success' : ($property['status'] == 'occupied' ? 'primary' : 'warning'); ?>">
                                                    <?php echo ucfirst($property['status']); ?>
                                                </span>
                                                <?php if ($property['monthly_rent'] > 0): ?>
                                                    <strong class="text-primary">ZMW <?php echo number_format($property['monthly_rent'], 2); ?></strong>
                                                <?php else: ?>
                                                    <span class="text-muted">No price set</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="fas fa-users me-1"></i><?php echo $property['tenant_count']; ?> tenant(s)
                                                </small>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="property-details.php?id=<?php echo $property['id']; ?>" class="btn btn-outline-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <button class="btn btn-outline-primary" onclick="editProperty(<?php echo $property['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger" onclick="deleteProperty(<?php echo $property['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Property Modal -->
    <div class="modal fade" id="addPropertyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Property</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="title" class="form-label">Property Title *</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="category_id" class="form-label">Category *</label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="property_type" class="form-label">Property Type *</label>
                                <select class="form-select" id="property_type" name="property_type" required>
                                    <option value="">Select Type</option>
                                    <option value="residential">Residential</option>
                                    <option value="commercial">Commercial</option>
                                    <option value="industrial">Industrial</option>
                                    <option value="land">Land/Plot</option>
                                    <option value="vehicle">Vehicle</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="monthly_rent" class="form-label">Value/Price (ZMW) <small class="text-muted">(Optional)</small></label>
                                <input type="number" class="form-control" id="monthly_rent" name="monthly_rent" step="0.01" min="0" placeholder="Enter value or leave blank">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="available">Available</option>
                                    <option value="occupied">Occupied</option>
                                    <option value="maintenance">Maintenance</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="images" class="form-label">Property Images</label>
                                <input type="file" class="form-control" id="images" name="images[]" multiple accept="image/*">
                                <small class="form-text text-muted">You can select multiple images</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Property</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Property Modal -->
    <div class="modal fade" id="editPropertyModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Property</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editPropertyForm" enctype="multipart/form-data">
                    <div class="modal-body p-4">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <!-- Form fields will be populated by JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Property
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Property Modal -->
    <div class="modal fade" id="deletePropertyModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete Property</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="deletePropertyForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" id="delete_id">
                        <p>Are you sure you want to delete this property? This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Property</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/main.js"></script>
    <script>
        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const icon = document.getElementById('theme-icon');
            if (document.body.classList.contains('dark-mode')) {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
                localStorage.setItem('theme', 'dark');
            } else {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
                localStorage.setItem('theme', 'light');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
                document.getElementById('theme-icon').classList.remove('fa-moon');
                document.getElementById('theme-icon').classList.add('fa-sun');
            }
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        function editProperty(id) {
            // Fetch property data via AJAX
            fetch(`../ajax/properties.php?action=get&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const property = data.data;
                        document.getElementById('edit_id').value = property.id;

                        const editForm = document.getElementById('editPropertyForm');
                        editForm.innerHTML = `
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_title" class="form-label">Property Title *</label>
                                    <input type="text" class="form-control" id="edit_title" name="title" value="${property.title}" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_category_id" class="form-label">Category *</label>
                                    <select class="form-select" id="edit_category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        ${data.categories.map(cat => `<option value="${cat.id}" ${cat.id == property.category_id ? 'selected' : ''}>${cat.name}</option>`).join('')}
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_property_type" class="form-label">Property Type *</label>
                                    <select class="form-select" id="edit_property_type" name="property_type" required>
                                        <option value="">Select Type</option>
                                        <option value="residential" ${property.property_type == 'residential' ? 'selected' : ''}>Residential</option>
                                        <option value="commercial" ${property.property_type == 'commercial' ? 'selected' : ''}>Commercial</option>
                                        <option value="industrial" ${property.property_type == 'industrial' ? 'selected' : ''}>Industrial</option>
                                        <option value="land" ${property.property_type == 'land' ? 'selected' : ''}>Land/Plot</option>
                                        <option value="vehicle" ${property.property_type == 'vehicle' ? 'selected' : ''}>Vehicle</option>
                                        <option value="other" ${property.property_type == 'other' ? 'selected' : ''}>Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_monthly_rent" class="form-label">Value/Price (ZMW) <small class="text-muted">(Optional)</small></label>
                                    <input type="number" class="form-control" id="edit_monthly_rent" name="monthly_rent" step="0.01" min="0" value="${property.monthly_rent || ''}" placeholder="Enter value or leave blank">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="edit_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_description" name="description" rows="3">${property.description || ''}</textarea>
                            </div>

                            <div class="mb-3">
                                <label for="edit_address" class="form-label">Address</label>
                                <textarea class="form-control" id="edit_address" name="address" rows="2">${property.address || ''}</textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_status" class="form-label">Status</label>
                                    <select class="form-select" id="edit_status" name="status">
                                        <option value="available" ${property.status == 'available' ? 'selected' : ''}>Available</option>
                                        <option value="occupied" ${property.status == 'occupied' ? 'selected' : ''}>Occupied</option>
                                        <option value="maintenance" ${property.status == 'maintenance' ? 'selected' : ''}>Maintenance</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Property Images</label>
                                <div class="row" id="edit-images-preview">
                                    ${property.images.map((img, index) => `
                                        <div class="col-md-3 mb-2" data-image-id="${img.id}">
                                            <div class="position-relative">
                                                <img src="../${img.image_path}" class="img-fluid rounded" alt="Property Image" style="height: 100px; object-fit: cover;">
                                                <button type="button" class="btn btn-sm btn-outline-danger position-absolute top-0 end-0" onclick="removeImage(${img.id})">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                                <input type="file" class="form-control" id="edit_images" name="images[]" multiple accept="image/*">
                                <small class="form-text text-muted">You can select multiple images to add</small>
                            </div>
                        `;

                        new bootstrap.Modal(document.getElementById('editPropertyModal')).show();
                    }
                })
                .catch(error => {
                    console.error('Error fetching property data:', error);
                    alert('Error loading property data');
                });
        }
        
        function deleteProperty(id) {
            document.getElementById('delete_id').value = id;
            new bootstrap.Modal(document.getElementById('deletePropertyModal')).show();
        }
        
        function viewProperty(id) {
            window.location.href = 'property-details.php?id=' + id;
        }

        function removeImage(imageId) {
            if (confirm('Delete this image?')) {
                fetch('../ajax/properties.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete_image&image_id=${imageId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const imageDiv = document.querySelector(`[data-image-id="${imageId}"]`);
                        if (imageDiv) {
                            imageDiv.remove();
                        }
                        alert('Image deleted successfully');
                    } else {
                        alert('Error deleting image: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error deleting image');
                });
            }
        }
    </script>
</body>
</html>
