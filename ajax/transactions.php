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
            $account_id = (int)$_POST['account_id'];
            $transaction_date = $_POST['transaction_date'];
            $reference = sanitize($_POST['reference']);
            $description = sanitize($_POST['description']);
            $amount = (float)$_POST['amount'];
            $transaction_type = sanitize($_POST['transaction_type']);
            $category = sanitize($_POST['category']);
            
            // Verify account belongs to user
            $stmt = $pdo->prepare("SELECT id FROM accounts WHERE id = ? AND user_id = ?");
            $stmt->execute([$account_id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Account not found']);
                exit;
            }
            
            $debit_amount = $transaction_type === 'debit' ? $amount : 0;
            $credit_amount = $transaction_type === 'credit' ? $amount : 0;
            
            $pdo->beginTransaction();
            
            // Insert transaction
            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, account_id, transaction_date, reference, description, debit_amount, credit_amount, transaction_type, category, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $account_id, $transaction_date, $reference, $description, $debit_amount, $credit_amount, $transaction_type, $category, $user_id]);
            
            // Update account balance
            if ($transaction_type === 'debit') {
                $stmt = $pdo->prepare("UPDATE accounts SET current_balance = current_balance + ? WHERE id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE accounts SET current_balance = current_balance - ? WHERE id = ?");
            }
            $stmt->execute([$amount, $account_id]);
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'message' => 'Transaction recorded successfully!']);
            break;
            
        case 'update':
            $id = (int)$_POST['id'];
            $account_id = (int)$_POST['account_id'];
            $transaction_date = $_POST['transaction_date'];
            $reference = sanitize($_POST['reference']);
            $description = sanitize($_POST['description']);
            $amount = (float)$_POST['amount'];
            $transaction_type = sanitize($_POST['transaction_type']);
            $category = sanitize($_POST['category']);
            
            // Get original transaction
            $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $original = $stmt->fetch();
            
            if (!$original) {
                echo json_encode(['success' => false, 'message' => 'Transaction not found']);
                exit;
            }
            
            $pdo->beginTransaction();
            
            // Reverse original transaction
            if ($original['transaction_type'] === 'debit') {
                $stmt = $pdo->prepare("UPDATE accounts SET current_balance = current_balance - ? WHERE id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE accounts SET current_balance = current_balance + ? WHERE id = ?");
            }
            $stmt->execute([$original['debit_amount'] + $original['credit_amount'], $original['account_id']]);
            
            // Apply new transaction
            $debit_amount = $transaction_type === 'debit' ? $amount : 0;
            $credit_amount = $transaction_type === 'credit' ? $amount : 0;
            
            if ($transaction_type === 'debit') {
                $stmt = $pdo->prepare("UPDATE accounts SET current_balance = current_balance + ? WHERE id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE accounts SET current_balance = current_balance - ? WHERE id = ?");
            }
            $stmt->execute([$amount, $account_id]);
            
            // Update transaction
            $stmt = $pdo->prepare("UPDATE transactions SET account_id = ?, transaction_date = ?, reference = ?, description = ?, debit_amount = ?, credit_amount = ?, transaction_type = ?, category = ? WHERE id = ?");
            $stmt->execute([$account_id, $transaction_date, $reference, $description, $debit_amount, $credit_amount, $transaction_type, $category, $id]);
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'message' => 'Transaction updated successfully!']);
            break;
            
        case 'delete':
            $id = (int)$_POST['id'];
            
            // Get transaction
            $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $transaction = $stmt->fetch();
            
            if (!$transaction) {
                echo json_encode(['success' => false, 'message' => 'Transaction not found']);
                exit;
            }
            
            $pdo->beginTransaction();
            
            // Reverse transaction
            if ($transaction['transaction_type'] === 'debit') {
                $stmt = $pdo->prepare("UPDATE accounts SET current_balance = current_balance - ? WHERE id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE accounts SET current_balance = current_balance + ? WHERE id = ?");
            }
            $stmt->execute([$transaction['debit_amount'] + $transaction['credit_amount'], $transaction['account_id']]);
            
            // Delete transaction
            $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
            $stmt->execute([$id]);
            
            $pdo->commit();
            
            echo json_encode(['success' => true, 'message' => 'Transaction deleted successfully!']);
            break;
            
        case 'list':
            $account_id = isset($_GET['account_id']) ? (int)$_GET['account_id'] : null;
            
            if ($account_id) {
                $stmt = $pdo->prepare("SELECT t.*, a.account_name, a.account_code 
                                      FROM transactions t 
                                      JOIN accounts a ON t.account_id = a.id 
                                      WHERE t.user_id = ? AND t.account_id = ? 
                                      ORDER BY t.transaction_date DESC, t.created_at DESC");
                $stmt->execute([$user_id, $account_id]);
            } else {
                $stmt = $pdo->prepare("SELECT t.*, a.account_name, a.account_code 
                                      FROM transactions t 
                                      JOIN accounts a ON t.account_id = a.id 
                                      WHERE t.user_id = ? 
                                      ORDER BY t.transaction_date DESC, t.created_at DESC");
                $stmt->execute([$user_id]);
            }
            
            $transactions = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $transactions]);
            break;
            
        case 'get':
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT t.*, a.account_name, a.account_code 
                                  FROM transactions t 
                                  JOIN accounts a ON t.account_id = a.id 
                                  WHERE t.id = ? AND t.user_id = ?");
            $stmt->execute([$id, $user_id]);
            $transaction = $stmt->fetch();
            
            if ($transaction) {
                echo json_encode(['success' => true, 'data' => $transaction]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Transaction not found']);
            }
            break;
            
        case 'get_summary':
            $stmt = $pdo->prepare("SELECT 
                                  COUNT(*) as total_transactions,
                                  SUM(debit_amount) as total_debits,
                                  SUM(credit_amount) as total_credits,
                                  AVG(debit_amount + credit_amount) as average_transaction
                                  FROM transactions 
                                  WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $summary = $stmt->fetch();
            
            echo json_encode(['success' => true, 'data' => $summary]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
