<?php
require_once '../config/database.php';

header('Content-Type: application/json');

// Generate random password function
function generatePassword($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $password;
}

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'get':
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT t.*, p.title as property_title, p.address as property_address FROM tenants t JOIN properties p ON t.property_id = p.id WHERE t.id = ? AND p.user_id = ?");
            $stmt->execute([$id, $user_id]);
            $tenant = $stmt->fetch();

            if ($tenant) {
                echo json_encode(['success' => true, 'data' => $tenant]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Tenant not found']);
            }
            break;

        case 'reset_password':
            $id = (int)$_POST['id'];
            $new_password = generatePassword();
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("UPDATE tenants SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $id]);

            echo json_encode(['success' => true, 'password' => $new_password]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>