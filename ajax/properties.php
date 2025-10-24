<?php
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'create':
            $title = sanitize($_POST['title']);
            $description = sanitize($_POST['description']);
            $property_type = sanitize($_POST['property_type']);
            $category_id = (int)$_POST['category_id'];
            $address = sanitize($_POST['address']);
            $monthly_rent = !empty($_POST['monthly_rent']) ? (float)$_POST['monthly_rent'] : null;
            $status = sanitize($_POST['status']);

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
            
            echo json_encode(['success' => true, 'message' => 'Property added successfully!', 'id' => $property_id]);
            break;
            
        case 'update':
            $id = (int)$_POST['id'];
            $title = sanitize($_POST['title']);
            $description = sanitize($_POST['description']);
            $property_type = sanitize($_POST['property_type']);
            $category_id = (int)$_POST['category_id'];
            $address = sanitize($_POST['address']);
            $monthly_rent = !empty($_POST['monthly_rent']) ? (float)$_POST['monthly_rent'] : null;
            $status = sanitize($_POST['status']);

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
            
            echo json_encode(['success' => true, 'message' => 'Property updated successfully!']);
            break;

        case 'delete_image':
            $image_id = (int)$_POST['image_id'];
            $stmt = $pdo->prepare("SELECT image_path FROM property_images WHERE id = ? AND property_id IN (SELECT id FROM properties WHERE user_id = ?)");
            $stmt->execute([$image_id, $user_id]);
            $image = $stmt->fetch();

            if ($image) {
                $file_path = '../' . $image['image_path'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
                $stmt = $pdo->prepare("DELETE FROM property_images WHERE id = ?");
                $stmt->execute([$image_id]);
                echo json_encode(['success' => true, 'message' => 'Image deleted successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Image not found']);
            }
            break;
            
        case 'delete':
            $id = (int)$_POST['id'];
            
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
            
            echo json_encode(['success' => true, 'message' => 'Property deleted successfully!']);
            break;
            
        case 'list':
            $stmt = $pdo->prepare("SELECT p.*, c.name as category_name, 
                                  (SELECT COUNT(*) FROM tenants WHERE property_id = p.id AND status = 'active') as tenant_count,
                                  (SELECT image_path FROM property_images WHERE property_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                                  FROM properties p 
                                  JOIN categories c ON p.category_id = c.id 
                                  WHERE p.user_id = ? 
                                  ORDER BY p.created_at DESC");
            $stmt->execute([$user_id]);
            $properties = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $properties]);
            break;
            
        case 'get':
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM properties p
                                  JOIN categories c ON p.category_id = c.id
                                  WHERE p.id = ? AND p.user_id = ?");
            $stmt->execute([$id, $user_id]);
            $property = $stmt->fetch();

            if ($property) {
                // Get images
                $stmt = $pdo->prepare("SELECT * FROM property_images WHERE property_id = ? ORDER BY is_primary DESC");
                $stmt->execute([$id]);
                $property['images'] = $stmt->fetchAll();

                // Get all categories for dropdown
                $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
                $categories = $stmt->fetchAll();

                echo json_encode(['success' => true, 'data' => $property, 'categories' => $categories]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Property not found']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
