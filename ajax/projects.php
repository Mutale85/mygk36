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
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $budget = (float)$_POST['budget'];
            $status = sanitize($_POST['status']);
            $initial_expenditure = (float)$_POST['initial_expenditure'];

            $stmt = $pdo->prepare("INSERT INTO projects (user_id, title, description, start_date, end_date, budget, status, initial_expenditure) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $title, $description, $start_date, $end_date, $budget, $status, $initial_expenditure]);
            $project_id = $pdo->lastInsertId();

            echo json_encode(['success' => true, 'message' => 'Project created successfully!', 'id' => $project_id]);
            break;
            
        case 'update':
            $id = (int)$_POST['id'];
            $title = sanitize($_POST['title']);
            $description = sanitize($_POST['description']);
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $budget = (float)$_POST['budget'];
            $status = sanitize($_POST['status']);
            $initial_expenditure = (float)$_POST['initial_expenditure'];

            $stmt = $pdo->prepare("UPDATE projects SET title = ?, description = ?, start_date = ?, end_date = ?, budget = ?, status = ?, initial_expenditure = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$title, $description, $start_date, $end_date, $budget, $status, $initial_expenditure, $id, $user_id]);

            echo json_encode(['success' => true, 'message' => 'Project updated successfully!']);
            break;
            
        case 'update_progress':
            $id = (int)$_POST['id'];
            $progress = (int)$_POST['progress'];
            
            if ($progress >= 100) {
                $status = 'completed';
            } elseif ($progress > 0) {
                $status = 'in_progress';
            } else {
                $status = 'planning';
            }
            
            $stmt = $pdo->prepare("UPDATE projects SET progress = ?, status = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$progress, $status, $id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Project progress updated successfully!']);
            break;
            
        case 'delete':
            $id = (int)$_POST['id'];
            
            // Delete tasks first
            $stmt = $pdo->prepare("DELETE FROM project_tasks WHERE project_id = ?");
            $stmt->execute([$id]);
            
            $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Project deleted successfully!']);
            break;
            
        case 'list':
            $stmt = $pdo->prepare("SELECT p.*,
                                  (SELECT COUNT(*) FROM project_tasks WHERE project_id = p.id) as total_tasks,
                                  (SELECT COUNT(*) FROM project_tasks WHERE project_id = p.id AND status = 'completed') as completed_tasks,
                                  (SELECT COALESCE(SUM(amount), 0) FROM project_expenditures WHERE project_id = p.id) as total_expenditures
                                  FROM projects p
                                  WHERE p.user_id = ?
                                  ORDER BY p.created_at DESC");
            $stmt->execute([$user_id]);
            $projects = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => $projects]);
            break;
            
        case 'get':
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $project = $stmt->fetch();
            
            if ($project) {
                echo json_encode(['success' => true, 'data' => $project]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Project not found']);
            }
            break;
            
        case 'add_task':
            $project_id = (int)$_POST['project_id'];
            $title = sanitize($_POST['title']);
            $description = sanitize($_POST['description']);
            $assigned_to = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
            $due_date = $_POST['due_date'];
            $priority = sanitize($_POST['priority']);
            
            $stmt = $pdo->prepare("INSERT INTO project_tasks (project_id, title, description, assigned_to, due_date, priority) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$project_id, $title, $description, $assigned_to, $due_date, $priority]);
            
            echo json_encode(['success' => true, 'message' => 'Task added successfully!']);
            break;
            
        case 'update_task':
            $id = (int)$_POST['id'];
            $title = sanitize($_POST['title']);
            $description = sanitize($_POST['description']);
            $assigned_to = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;
            $due_date = $_POST['due_date'];
            $status = sanitize($_POST['status']);
            $priority = sanitize($_POST['priority']);
            
            $stmt = $pdo->prepare("UPDATE project_tasks SET title = ?, description = ?, assigned_to = ?, due_date = ?, status = ?, priority = ? WHERE id = ?");
            $stmt->execute([$title, $description, $assigned_to, $due_date, $status, $priority, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Task updated successfully!']);
            break;
            
        case 'delete_task':
            $id = (int)$_POST['id'];
            
            $stmt = $pdo->prepare("DELETE FROM project_tasks WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Task deleted successfully!']);
            break;
            
        case 'get_tasks':
            $project_id = (int)$_GET['project_id'];
            $stmt = $pdo->prepare("SELECT pt.*, e.full_name as assigned_employee
                                  FROM project_tasks pt
                                  LEFT JOIN employees e ON pt.assigned_to = e.id
                                  WHERE pt.project_id = ?
                                  ORDER BY pt.priority DESC, pt.created_at ASC");
            $stmt->execute([$project_id]);
            $tasks = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => $tasks]);
            break;

        case 'add_expenditure':
            $project_id = (int)$_POST['project_id'];
            $amount = (float)$_POST['amount'];
            $description = sanitize($_POST['description']);
            $date = $_POST['date'];

            if ($amount <= 0) {
                echo json_encode(['success' => false, 'message' => 'Amount must be greater than 0']);
                break;
            }

            // Verify project belongs to user
            $stmt = $pdo->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ?");
            $stmt->execute([$project_id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
                break;
            }

            $stmt = $pdo->prepare("INSERT INTO project_expenditures (project_id, amount, description, date) VALUES (?, ?, ?, ?)");
            $stmt->execute([$project_id, $amount, $description, $date]);

            echo json_encode(['success' => true, 'message' => 'Expenditure added successfully!']);
            break;

        case 'get_expenditures':
            $project_id = (int)$_GET['project_id'];
            // Verify project belongs to user
            $stmt = $pdo->prepare("SELECT id FROM projects WHERE id = ? AND user_id = ?");
            $stmt->execute([$project_id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
                break;
            }
            $stmt = $pdo->prepare("SELECT * FROM project_expenditures WHERE project_id = ? ORDER BY date DESC");
            $stmt->execute([$project_id]);
            $expenditures = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => $expenditures]);
            break;

        case 'update_expenditure':
            $id = (int)$_POST['id'];
            $amount = (float)$_POST['amount'];
            $description = sanitize($_POST['description']);
            $date = $_POST['date'];

            if ($amount <= 0) {
                echo json_encode(['success' => false, 'message' => 'Amount must be greater than 0']);
                break;
            }

            // Verify the expenditure belongs to user's project
            $stmt = $pdo->prepare("SELECT pe.id FROM project_expenditures pe JOIN projects p ON pe.project_id = p.id WHERE pe.id = ? AND p.user_id = ?");
            $stmt->execute([$id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
                break;
            }

            $stmt = $pdo->prepare("UPDATE project_expenditures SET amount = ?, description = ?, date = ? WHERE id = ?");
            $stmt->execute([$amount, $description, $date, $id]);

            echo json_encode(['success' => true, 'message' => 'Expenditure updated successfully!']);
            break;

        case 'delete_expenditure':
            $id = (int)$_POST['id'];

            // Verify the expenditure belongs to user's project
            $stmt = $pdo->prepare("SELECT pe.id FROM project_expenditures pe JOIN projects p ON pe.project_id = p.id WHERE pe.id = ? AND p.user_id = ?");
            $stmt->execute([$id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
                break;
            }

            $stmt = $pdo->prepare("DELETE FROM project_expenditures WHERE id = ?");
            $stmt->execute([$id]);

            echo json_encode(['success' => true, 'message' => 'Expenditure deleted successfully!']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
