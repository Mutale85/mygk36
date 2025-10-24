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
            $username = sanitize($_POST['username']);
            $password = $_POST['password'];
            $full_name = sanitize($_POST['full_name']);
            $email = sanitize($_POST['email']);
            $phone_number = sanitize($_POST['phone_number']);
            $access_level = sanitize($_POST['access_level']);
            
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO system_users (user_id, username, password, full_name, email, phone_number, access_level) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $username, $hashed_password, $full_name, $email, $phone_number, $access_level]);
            
            echo json_encode(['success' => true, 'message' => 'System user created successfully!']);
            break;
            
        case 'update':
            $id = (int)$_POST['id'];
            $username = sanitize($_POST['username']);
            $full_name = sanitize($_POST['full_name']);
            $email = sanitize($_POST['email']);
            $phone_number = sanitize($_POST['phone_number']);
            $access_level = sanitize($_POST['access_level']);
            $status = sanitize($_POST['status']);
            
            $stmt = $pdo->prepare("UPDATE system_users SET username = ?, full_name = ?, email = ?, phone_number = ?, access_level = ?, status = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$username, $full_name, $email, $phone_number, $access_level, $status, $id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'System user updated successfully!']);
            break;
            
        case 'reset_password':
            $id = (int)$_POST['id'];
            $new_password = generatePassword();
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("UPDATE system_users SET password = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$hashed_password, $id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => "Password reset successfully! New password: $new_password"]);
            break;
            
        case 'delete':
            $id = (int)$_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM system_users WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'System user deleted successfully!']);
            break;
            
        case 'list':
            $stmt = $pdo->prepare("SELECT * FROM system_users WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$user_id]);
            $users = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $users]);
            break;
            
        case 'get':
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT * FROM system_users WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $user = $stmt->fetch();
            
            if ($user) {
                echo json_encode(['success' => true, 'data' => $user]);
            } else {
                echo json_encode(['success' => false, 'message' => 'System user not found']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
