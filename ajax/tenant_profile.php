<?php
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if tenant is logged in
if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];
$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'update_profile':
            $full_name = $_POST['full_name'] ?? '';
            $phone_number = $_POST['phone_number'] ?? '';
            $email = $_POST['email'] ?? null;
            $address = $_POST['address'] ?? null;
            
            $stmt = $pdo->prepare("UPDATE tenants 
                SET full_name = ?, phone_number = ?, email = ?, address = ? 
                WHERE id = ?");
            
            $stmt->execute([$full_name, $phone_number, $email, $address, $tenant_id]);
            
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
            break;
            
        case 'change_password':
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM tenants WHERE id = ?");
            $stmt->execute([$tenant_id]);
            $tenant = $stmt->fetch();
            
            if (!password_verify($current_password, $tenant['password'])) {
                echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
                exit;
            }
            
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE tenants SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $tenant_id]);
            
            echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
