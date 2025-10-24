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
            $account_type_id = (int)$_POST['account_type_id'];
            $account_name = sanitize($_POST['account_name']);
            $account_code = sanitize($_POST['account_code']);
            $description = sanitize($_POST['description']);
            $opening_balance = (float)$_POST['opening_balance'];
            $currency = sanitize($_POST['currency']);
            
            $stmt = $pdo->prepare("INSERT INTO accounts (user_id, account_type_id, account_name, account_code, description, opening_balance, current_balance, currency) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $account_type_id, $account_name, $account_code, $description, $opening_balance, $opening_balance, $currency]);
            
            echo json_encode(['success' => true, 'message' => 'Account created successfully!']);
            break;
            
        case 'update':
            $id = (int)$_POST['id'];
            $account_type_id = (int)$_POST['account_type_id'];
            $account_name = sanitize($_POST['account_name']);
            $account_code = sanitize($_POST['account_code']);
            $description = sanitize($_POST['description']);
            $opening_balance = (float)$_POST['opening_balance'];
            $currency = sanitize($_POST['currency']);
            $status = sanitize($_POST['status']);
            
            $stmt = $pdo->prepare("UPDATE accounts SET account_type_id = ?, account_name = ?, account_code = ?, description = ?, opening_balance = ?, currency = ?, status = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$account_type_id, $account_name, $account_code, $description, $opening_balance, $currency, $status, $id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Account updated successfully!']);
            break;
            
        case 'delete':
            $id = (int)$_POST['id'];
            
            // Check if account has transactions
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE account_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete account with existing transactions']);
                exit;
            }
            
            $stmt = $pdo->prepare("DELETE FROM accounts WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Account deleted successfully!']);
            break;
            
        case 'list':
            $stmt = $pdo->prepare("SELECT a.*, at.name as account_type_name 
                                  FROM accounts a 
                                  JOIN account_types at ON a.account_type_id = at.id 
                                  WHERE a.user_id = ? 
                                  ORDER BY at.name, a.account_name");
            $stmt->execute([$user_id]);
            $accounts = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $accounts]);
            break;
            
        case 'get':
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT a.*, at.name as account_type_name 
                                  FROM accounts a 
                                  JOIN account_types at ON a.account_type_id = at.id 
                                  WHERE a.id = ? AND a.user_id = ?");
            $stmt->execute([$id, $user_id]);
            $account = $stmt->fetch();
            
            if ($account) {
                echo json_encode(['success' => true, 'data' => $account]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Account not found']);
            }
            break;
            
        case 'get_types':
            $stmt = $pdo->query("SELECT * FROM account_types ORDER BY name");
            $types = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $types]);
            break;
            
        case 'get_balance':
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT current_balance FROM accounts WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $account = $stmt->fetch();
            
            if ($account) {
                echo json_encode(['success' => true, 'balance' => $account['current_balance']]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Account not found']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
