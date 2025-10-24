<?php
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if tenant is logged in
if (!isset($_SESSION['tenant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$tenant_id = $_SESSION['tenant_id'];

// Get tenant's property_id
$stmt = $pdo->prepare("SELECT property_id FROM tenants WHERE id = ?");
$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch();

if (!$tenant) {
    echo json_encode(['success' => false, 'message' => 'Tenant not found']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'create_payment':
            $amount = $_POST['amount'] ?? 0;
            $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
            $payment_method = $_POST['payment_method'] ?? 'cash';
            $reference_number = $_POST['reference_number'] ?? null;
            $description = $_POST['description'] ?? null;
            
            $stmt = $pdo->prepare("INSERT INTO tenant_payments 
                (tenant_id, property_id, amount, payment_date, payment_method, reference_number, description, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            
            $stmt->execute([
                $tenant_id,
                $tenant['property_id'],
                $amount,
                $payment_date,
                $payment_method,
                $reference_number,
                $description
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Payment recorded successfully']);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
