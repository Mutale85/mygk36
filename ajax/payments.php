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
            $employee_id = (int)$_POST['employee_id'];
            $amount = (float)$_POST['amount'];
            $currency = sanitize($_POST['currency']);
            $payment_date = $_POST['payment_date'];
            $payment_type = sanitize($_POST['payment_type']);
            $description = sanitize($_POST['description']);
            
            // Verify employee belongs to user
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND user_id = ?");
            $stmt->execute([$employee_id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Employee not found']);
                exit;
            }
            
            $stmt = $pdo->prepare("INSERT INTO employee_payments (employee_id, amount, currency, payment_date, payment_type, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$employee_id, $amount, $currency, $payment_date, $payment_type, $description]);
            
            echo json_encode(['success' => true, 'message' => 'Payment record created successfully!']);
            break;
            
        case 'update':
            $id = (int)$_POST['id'];
            $amount = (float)$_POST['amount'];
            $currency = sanitize($_POST['currency']);
            $payment_date = $_POST['payment_date'];
            $payment_type = sanitize($_POST['payment_type']);
            $description = sanitize($_POST['description']);
            $status = sanitize($_POST['status']);
            
            // Verify payment belongs to user's employee
            $stmt = $pdo->prepare("SELECT ep.id FROM employee_payments ep 
                                  JOIN employees e ON ep.employee_id = e.id 
                                  WHERE ep.id = ? AND e.user_id = ?");
            $stmt->execute([$id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Payment record not found']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE employee_payments SET amount = ?, currency = ?, payment_date = ?, payment_type = ?, description = ?, status = ? WHERE id = ?");
            $stmt->execute([$amount, $currency, $payment_date, $payment_type, $description, $status, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Payment record updated successfully!']);
            break;
            
        case 'process':
            $id = (int)$_POST['id'];
            
            // Verify payment belongs to user's employee
            $stmt = $pdo->prepare("SELECT ep.id FROM employee_payments ep 
                                  JOIN employees e ON ep.employee_id = e.id 
                                  WHERE ep.id = ? AND e.user_id = ?");
            $stmt->execute([$id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Payment record not found']);
                exit;
            }
            
            $stmt = $pdo->prepare("UPDATE employee_payments SET status = 'paid' WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Payment processed successfully!']);
            break;
            
        case 'delete':
            $id = (int)$_POST['id'];
            
            // Verify payment belongs to user's employee
            $stmt = $pdo->prepare("SELECT ep.id FROM employee_payments ep 
                                  JOIN employees e ON ep.employee_id = e.id 
                                  WHERE ep.id = ? AND e.user_id = ?");
            $stmt->execute([$id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Payment record not found']);
                exit;
            }
            
            $stmt = $pdo->prepare("DELETE FROM employee_payments WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Payment record deleted successfully!']);
            break;
            
        case 'list':
            $stmt = $pdo->prepare("SELECT ep.*, e.full_name as employee_name, e.employee_id 
                                  FROM employee_payments ep 
                                  JOIN employees e ON ep.employee_id = e.id 
                                  WHERE e.user_id = ? 
                                  ORDER BY ep.payment_date DESC");
            $stmt->execute([$user_id]);
            $payments = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $payments]);
            break;
            
        case 'get':
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT ep.*, e.full_name as employee_name, e.employee_id 
                                  FROM employee_payments ep 
                                  JOIN employees e ON ep.employee_id = e.id 
                                  WHERE ep.id = ? AND e.user_id = ?");
            $stmt->execute([$id, $user_id]);
            $payment = $stmt->fetch();
            
            if ($payment) {
                echo json_encode(['success' => true, 'data' => $payment]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Payment record not found']);
            }
            break;
            
        case 'get_employee_payments':
            $employee_id = (int)$_GET['employee_id'];
            
            // Verify employee belongs to user
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND user_id = ?");
            $stmt->execute([$employee_id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Employee not found']);
                exit;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM employee_payments WHERE employee_id = ? ORDER BY payment_date DESC");
            $stmt->execute([$employee_id]);
            $payments = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $payments]);
            break;
            
        case 'get_payment_summary':
            $stmt = $pdo->prepare("SELECT 
                                  COUNT(*) as total_payments,
                                  SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
                                  SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
                                  AVG(amount) as average_payment
                                  FROM employee_payments ep 
                                  JOIN employees e ON ep.employee_id = e.id 
                                  WHERE e.user_id = ?");
            $stmt->execute([$user_id]);
            $summary = $stmt->fetch();
            
            echo json_encode(['success' => true, 'data' => $summary]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
