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
        case 'grant':
            $account_id = (int)$_POST['account_id'];
            $employee_id = (int)$_POST['employee_id'];
            $access_level = sanitize($_POST['access_level']);
            
            // Verify account belongs to user
            $stmt = $pdo->prepare("SELECT id FROM accounts WHERE id = ? AND user_id = ?");
            $stmt->execute([$account_id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Account not found']);
                exit;
            }
            
            // Verify employee belongs to user
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND user_id = ?");
            $stmt->execute([$employee_id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Employee not found']);
                exit;
            }
            
            $stmt = $pdo->prepare("INSERT INTO account_access (account_id, employee_id, access_level, granted_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE access_level = ?, granted_by = ?");
            $stmt->execute([$account_id, $employee_id, $access_level, $user_id, $access_level, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Access granted successfully!']);
            break;
            
        case 'revoke':
            $id = (int)$_POST['id'];
            
            // Verify access belongs to user's account
            $stmt = $pdo->prepare("SELECT aa.id FROM account_access aa 
                                  JOIN accounts a ON aa.account_id = a.id 
                                  WHERE aa.id = ? AND a.user_id = ?");
            $stmt->execute([$id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Access record not found']);
                exit;
            }
            
            $stmt = $pdo->prepare("DELETE FROM account_access WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Access revoked successfully!']);
            break;
            
        case 'list':
            $account_id = isset($_GET['account_id']) ? (int)$_GET['account_id'] : null;
            
            if ($account_id) {
                $stmt = $pdo->prepare("SELECT aa.*, e.full_name as employee_name, e.employee_id, u.full_name as granted_by_name
                                      FROM account_access aa 
                                      JOIN employees e ON aa.employee_id = e.id 
                                      JOIN users u ON aa.granted_by = u.id
                                      JOIN accounts a ON aa.account_id = a.id 
                                      WHERE a.user_id = ? AND aa.account_id = ? 
                                      ORDER BY aa.granted_at DESC");
                $stmt->execute([$user_id, $account_id]);
            } else {
                $stmt = $pdo->prepare("SELECT aa.*, e.full_name as employee_name, e.employee_id, u.full_name as granted_by_name, a.account_name
                                      FROM account_access aa 
                                      JOIN employees e ON aa.employee_id = e.id 
                                      JOIN users u ON aa.granted_by = u.id
                                      JOIN accounts a ON aa.account_id = a.id 
                                      WHERE a.user_id = ? 
                                      ORDER BY aa.granted_at DESC");
                $stmt->execute([$user_id]);
            }
            
            $access = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $access]);
            break;
            
        case 'get_employees':
            $stmt = $pdo->prepare("SELECT id, full_name, employee_id FROM employees WHERE user_id = ? AND status = 'active' ORDER BY full_name");
            $stmt->execute([$user_id]);
            $employees = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $employees]);
            break;
            
        case 'get_accounts':
            $stmt = $pdo->prepare("SELECT id, account_name, account_code FROM accounts WHERE user_id = ? AND status = 'active' ORDER BY account_name");
            $stmt->execute([$user_id]);
            $accounts = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $accounts]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
