<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../');
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get property details
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM properties p
                      JOIN categories c ON p.category_id = c.id
                      WHERE p.id = ? AND p.user_id = ?");
$stmt->execute([$property_id, $user_id]);
$property = $stmt->fetch();

if (!$property) {
    redirect('properties');
}

// Get property images
$stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, created_at DESC");
$stmt->execute([$property_id]);
$images = $stmt->fetchAll();

// Get tenants for this property
$stmt = $pdo->prepare("SELECT * FROM tenants WHERE property_id = ? ORDER BY status DESC, created_at DESC");
$stmt->execute([$property_id]);
$tenants = $stmt->fetchAll();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'edit':
                $title = sanitize($_POST['title']);
                $description = sanitize($_POST['description']);
                $property_type = sanitize($_POST['property_type']);
                $category_id = (int)$_POST['category_id'];
                $address = sanitize($_POST['address']);
                $monthly_rent = (float)$_POST['monthly_rent'];
                $status = sanitize($_POST['status']);

                try {
                    $stmt = $pdo->prepare("UPDATE properties SET title = ?, description = ?, property_type = ?, category_id = ?, address = ?, monthly_rent = ?, status = ? WHERE id = ? AND user_id = ?");
                    $stmt->execute([$title, $description, $property_type, $category_id, $address, $monthly_rent, $status, $property_id, $user_id]);
                    $message = 'Property updated successfully!';
                    // Refresh property data
                    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM properties p JOIN categories c ON p.category_id = c.id WHERE p.id = ? AND p.user_id = ?");
                    $stmt->execute([$property_id, $user_id]);
                    $property = $stmt->fetch();
                } catch (Exception $e) {
                    $error = 'Error updating property: ' . $e->getMessage();
                }
                break;

            case 'delete':
                try {
                    // Delete images first
                    $stmt = $pdo->prepare("SELECT image_path FROM property_images WHERE property_id = ?");
                    $stmt->execute([$property_id]);
                    $images_to_delete = $stmt->fetchAll();

                    foreach ($images_to_delete as $image) {
                        $file_path = '../' . $image['image_path'];
                        if (file_exists($file_path)) {
                            unlink($file_path);
                        }
                    }

                    $stmt = $pdo->prepare("DELETE FROM property_images WHERE property_id = ?");
                    $stmt->execute([$property_id]);

                    $stmt = $pdo->prepare("DELETE FROM properties WHERE id = ? AND user_id = ?");
                    $stmt->execute([$property_id, $user_id]);

                    redirect('properties');
                } catch (Exception $e) {
                    $error = 'Error deleting property: ' . $e->getMessage();
                }
                break;

            case 'upload_images':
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
                                $is_primary = count($images) == 0 ? 1 : 0; // First image is primary if no images exist
                                $stmt = $pdo->prepare("INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, ?)");
                                $stmt->execute([$property_id, 'uploads/properties/' . $filename, $is_primary]);
                            }
                        }
                    }
                    $message = 'Images uploaded successfully!';
                    // Refresh images
                    $stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, created_at DESC");
                    $stmt->execute([$property_id]);
                    $images = $stmt->fetchAll();
                }
                break;

            case 'delete_image':
                $image_id = (int)$_POST['image_id'];
                $stmt = $pdo->prepare("SELECT image_path FROM property_images WHERE id = ? AND property_id = ?");
                $stmt->execute([$image_id, $property_id]);
                $image = $stmt->fetch();

                if ($image) {
                    $file_path = '../' . $image['image_path'];
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                    $stmt = $pdo->prepare("DELETE FROM property_images WHERE id = ?");
                    $stmt->execute([$image_id]);
                    $message = 'Image deleted successfully!';
                    // Refresh images
                    $stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, created_at DESC");
                    $stmt->execute([$property_id]);
                    $images = $stmt->fetchAll();
                }
                break;

            case 'set_primary':
                $image_id = (int)$_POST['image_id'];
                // Remove primary from all images
                $stmt = $pdo->prepare("UPDATE property_images SET is_primary = 0 WHERE property_id = ?");
                $stmt->execute([$property_id]);
                // Set new primary
                $stmt = $pdo->prepare("UPDATE property_images SET is_primary = 1 WHERE id = ? AND property_id = ?");
                $stmt->execute([$image_id, $property_id]);
                $message = 'Primary image updated!';
                // Refresh images
                $stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, created_at DESC");
                $stmt->execute([$property_id]);
                $images = $stmt->fetchAll();
                break;
        }
    }
}

// Get categories for edit form
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($property['title']); ?> - Property Details</title>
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
                            <h2><i class="fas fa-home me-2"></i><?php echo htmlspecialchars($property['title']); ?></h2>
                            <p class="text-muted">Property Details & Management</p>
                        </div>
                        <div>
                            <button class="btn btn-primary me-2" onclick="editProperty()">
                                <i class="fas fa-edit me-2"></i>Edit Property
                            </button>
                            <button class="btn btn-danger" onclick="deleteProperty()">
                                <i class="fas fa-trash me-2"></i>Delete Property
                            </button>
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

                    <div class="row">
                        <!-- Property Images -->
                        <div class="col-lg-8 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-images me-2"></i>Property Images</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($images)): ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-image fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">No images uploaded</p>
                                        </div>
                                    <?php else: ?>
                                        <!-- Primary Image -->
                                        <div class="mb-3 position-relative">
                                            <?php
                                            $primary_image = array_filter($images, function($img) { return $img['is_primary']; });
                                            $primary_image = reset($primary_image);
                                            if ($primary_image): ?>
                                                <img src="../<?php echo $primary_image['image_path']; ?>" class="img-fluid property-image w-100" alt="Primary Property Image">
                                                <span class="primary-badge">Primary</span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Image Gallery -->
                                        <div class="row image-gallery">
                                            <?php foreach ($images as $image): ?>
                                                <div class="col-md-3 mb-3">
                                                    <div class="position-relative">
                                                        <img src="../<?php echo $image['image_path']; ?>" class="img-fluid" alt="Property Image"
                                                             onclick="viewImage('<?php echo $image['image_path']; ?>')">
                                                        <?php if ($image['is_primary']): ?>
                                                            <span class="primary-badge">Primary</span>
                                                        <?php endif; ?>
                                                        <div class="mt-2">
                                                            <button class="btn btn-sm btn-outline-primary me-1" onclick="setPrimary(<?php echo $image['id']; ?>)">
                                                                <i class="fas fa-star"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteImage(<?php echo $image['id']; ?>)">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Upload Images -->
                                    <div class="mt-3">
                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="hidden" name="action" value="upload_images">
                                            <div class="input-group">
                                                <input type="file" class="form-control" name="images[]" multiple accept="image/*" required>
                                                <button class="btn btn-outline-primary" type="submit">
                                                    <i class="fas fa-upload me-2"></i>Upload Images
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Property Details -->
                        <div class="col-lg-4">
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5><i class="fas fa-info-circle me-2"></i>Property Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <strong>Title:</strong><br>
                                        <?php echo htmlspecialchars($property['title']); ?>
                                    </div>

                                    <div class="mb-3">
                                        <strong>Category:</strong><br>
                                        <?php echo htmlspecialchars($property['category_name']); ?>
                                    </div>

                                    <div class="mb-3">
                                        <strong>Type:</strong><br>
                                        <span class="badge bg-secondary"><?php echo ucfirst($property['property_type']); ?></span>
                                    </div>

                                    <div class="mb-3">
                                        <strong>Status:</strong><br>
                                        <span class="badge bg-<?php echo $property['status'] == 'available' ? 'success' : ($property['status'] == 'occupied' ? 'primary' : 'warning'); ?>">
                                            <?php echo ucfirst($property['status']); ?>
                                        </span>
                                    </div>

                                    <?php if ($property['monthly_rent'] > 0): ?>
                                        <div class="mb-3">
                                            <strong>Value/Price:</strong><br>
                                            ZMW <?php echo number_format($property['monthly_rent'], 2); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($property['address']): ?>
                                        <div class="mb-3">
                                            <strong>Address:</strong><br>
                                            <?php echo nl2br(htmlspecialchars($property['address'])); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($property['description']): ?>
                                        <div class="mb-3">
                                            <strong>Description:</strong><br>
                                            <?php echo nl2br(htmlspecialchars($property['description'])); ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="mb-3">
                                        <strong>Created:</strong><br>
                                        <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($property['created_at'])); ?></small>
                                    </div>

                                    <div class="mb-3">
                                        <strong>Last Updated:</strong><br>
                                        <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($property['updated_at'])); ?></small>
                                    </div>
                                </div>
                            </div>

                            <!-- Tenants -->
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-users me-2"></i>Tenants (<?php echo count($tenants); ?>)</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($tenants)): ?>
                                        <p class="text-muted">No tenants assigned</p>
                                    <?php else: ?>
                                        <?php foreach ($tenants as $tenant): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                                <div>
                                                    <strong><?php echo htmlspecialchars($tenant['full_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo $tenant['phone_number']; ?></small>
                                                </div>
                                                <span class="badge bg-<?php echo $tenant['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($tenant['status']); ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_title" class="form-label">Property Title *</label>
                                <input type="text" class="form-control" id="edit_title" name="title" value="<?php echo htmlspecialchars($property['title']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_category_id" class="form-label">Category *</label>
                                <select class="form-select" id="edit_category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" <?php echo $category['id'] == $property['category_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_property_type" class="form-label">Property Type *</label>
                                <select class="form-select" id="edit_property_type" name="property_type" required>
                                    <option value="">Select Type</option>
                                    <option value="residential" <?php echo $property['property_type'] == 'residential' ? 'selected' : ''; ?>>Residential</option>
                                    <option value="commercial" <?php echo $property['property_type'] == 'commercial' ? 'selected' : ''; ?>>Commercial</option>
                                    <option value="industrial" <?php echo $property['property_type'] == 'industrial' ? 'selected' : ''; ?>>Industrial</option>
                                    <option value="land" <?php echo $property['property_type'] == 'land' ? 'selected' : ''; ?>>Land/Plot</option>
                                    <option value="vehicle" <?php echo $property['property_type'] == 'vehicle' ? 'selected' : ''; ?>>Vehicle</option>
                                    <option value="other" <?php echo $property['property_type'] == 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_monthly_rent" class="form-label">Value/Price (ZMW) <small class="text-muted">(Optional)</small></label>
                                <input type="number" class="form-control" id="edit_monthly_rent" name="monthly_rent" step="0.01" min="0" value="<?php echo $property['monthly_rent'] ?: ''; ?>" placeholder="Enter value or leave blank">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Description</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"><?php echo htmlspecialchars($property['description']); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="edit_address" class="form-label">Address</label>
                            <textarea class="form-control" id="edit_address" name="address" rows="2"><?php echo htmlspecialchars($property['address']); ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_status" class="form-label">Status</label>
                                <select class="form-select" id="edit_status" name="status">
                                    <option value="available" <?php echo $property['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="occupied" <?php echo $property['status'] == 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                                    <option value="maintenance" <?php echo $property['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Property</button>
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
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <p>Are you sure you want to delete property "<strong><?php echo htmlspecialchars($property['title']); ?></strong>"?</p>
                        <p class="text-muted">This action cannot be undone and will also delete all associated images.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Property</button>
                    </div>
                </form>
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

        function editProperty() {
            new bootstrap.Modal(document.getElementById('editPropertyModal')).show();
        }

        function deleteProperty() {
            new bootstrap.Modal(document.getElementById('deletePropertyModal')).show();
        }

        function viewImage(imagePath) {
            document.getElementById('modalImage').src = '../' + imagePath;
            new bootstrap.Modal(document.getElementById('imageModal')).show();
        }

        function setPrimary(imageId) {
            if (confirm('Set this image as the primary image?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="set_primary">
                    <input type="hidden" name="image_id" value="${imageId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteImage(imageId) {
            if (confirm('Delete this image?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_image">
                    <input type="hidden" name="image_id" value="${imageId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>