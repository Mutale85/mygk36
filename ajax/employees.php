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
            $employee_id = sanitize($_POST['employee_id']);
            $full_name = sanitize($_POST['full_name']);
            $phone_number = sanitize($_POST['phone_number']);
            $email = sanitize($_POST['email']);
            $position = sanitize($_POST['position']);
            $salary = (float)$_POST['salary'];
            $hire_date = $_POST['hire_date'];
            $status = sanitize($_POST['status']);
            
            $stmt = $pdo->prepare("INSERT INTO employees (user_id, employee_id, full_name, phone_number, email, position, salary, hire_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $employee_id, $full_name, $phone_number, $email, $position, $salary, $hire_date, $status]);
            
            echo json_encode(['success' => true, 'message' => 'Employee added successfully!']);
            break;
            
        case 'update':
            $id = (int)$_POST['id'];
            $employee_id = sanitize($_POST['employee_id']);
            $full_name = sanitize($_POST['full_name']);
            $phone_number = sanitize($_POST['phone_number']);
            $email = sanitize($_POST['email']);
            $position = sanitize($_POST['position']);
            $salary = (float)$_POST['salary'];
            $hire_date = $_POST['hire_date'];
            $status = sanitize($_POST['status']);
            
            $stmt = $pdo->prepare("UPDATE employees SET employee_id = ?, full_name = ?, phone_number = ?, email = ?, position = ?, salary = ?, hire_date = ?, status = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$employee_id, $full_name, $phone_number, $email, $position, $salary, $hire_date, $status, $id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Employee updated successfully!']);
            break;
            
        case 'delete':
            $id = (int)$_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Employee deleted successfully!']);
            break;
            
        case 'list':
            $stmt = $pdo->prepare("SELECT * FROM employees WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$user_id]);
            $employees = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $employees]);
            break;
            
        case 'get':
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $employee = $stmt->fetch();
            
            if ($employee) {
                echo json_encode(['success' => true, 'data' => $employee]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Employee not found']);
            }
            break;
            
        case 'get_for_dropdown':
            $stmt = $pdo->prepare("SELECT id, full_name, employee_id FROM employees WHERE user_id = ? AND status = 'active' ORDER BY full_name");
            $stmt->execute([$user_id]);
            $employees = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $employees]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
