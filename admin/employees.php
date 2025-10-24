<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../');
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $employee_id = sanitize($_POST['employee_id']);
                $full_name = sanitize($_POST['full_name']);
                $phone_number = sanitize($_POST['phone_number']);
                $email = sanitize($_POST['email']);
                $position = sanitize($_POST['position']);
                $salary = (float)$_POST['salary'];
                $hire_date = $_POST['hire_date'];
                $status = sanitize($_POST['status']);
                
                try {
                    $stmt = $pdo->prepare("INSERT INTO employees (user_id, employee_id, full_name, phone_number, email, position, salary, hire_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$user_id, $employee_id, $full_name, $phone_number, $email, $position, $salary, $hire_date, $status]);
                    $message = 'Employee added successfully!';
                } catch (Exception $e) {
                    $error = 'Error adding employee: ' . $e->getMessage();
                }
                break;
                
            case 'edit':
                $id = (int)$_POST['id'];
                $employee_id = sanitize($_POST['employee_id']);
                $full_name = sanitize($_POST['full_name']);
                $phone_number = sanitize($_POST['phone_number']);
                $email = sanitize($_POST['email']);
                $position = sanitize($_POST['position']);
                $salary = (float)$_POST['salary'];
                $hire_date = $_POST['hire_date'];
                $status = sanitize($_POST['status']);
                
                try {
                    $stmt = $pdo->prepare("UPDATE employees SET employee_id = ?, full_name = ?, phone_number = ?, email = ?, position = ?, salary = ?, hire_date = ?, status = ? WHERE id = ? AND user_id = ?");
                    $stmt->execute([$employee_id, $full_name, $phone_number, $email, $position, $salary, $hire_date, $status, $id, $user_id]);
                    $message = 'Employee updated successfully!';
                } catch (Exception $e) {
                    $error = 'Error updating employee: ' . $e->getMessage();
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                try {
                    $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ? AND user_id = ?");
                    $stmt->execute([$id, $user_id]);
                    $message = 'Employee deleted successfully!';
                } catch (Exception $e) {
                    $error = 'Error deleting employee: ' . $e->getMessage();
                }
                break;
        }
    }
}

// Get employees
$stmt = $pdo->prepare("SELECT * FROM employees WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$employees = $stmt->fetchAll();

// Calculate statistics
$total_employees = count($employees);
$active_employees = count(array_filter($employees, function($emp) { return $emp['status'] == 'active'; }));
$total_salary = array_sum(array_column($employees, 'salary'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees - Business Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../dist/css/main.css" rel="stylesheet">
</head>
<body>
    <?php include "addon_toggle.php";?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include "addon_side_nav.php";?>
            
            <!-- Main Content -->
            <div class="col-md-12">
            <!-- Main Content -->

            <div class="col-md-12">
                <div class="main-content p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2><i class="fas fa-user-tie me-2"></i>Employees Management</h2>
                            <p class="text-muted">Manage your business employees</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
                            <i class="fas fa-plus me-2"></i>Add Employee
                        </button>
                    </div>
                    
                    <!-- Messages -->
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-users fa-2x mb-2"></i>
                                    <h3><?php echo $total_employees; ?></h3>
                                    <p class="mb-0">Total Employees</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-user-check fa-2x mb-2"></i>
                                    <h3><?php echo $active_employees; ?></h3>
                                    <p class="mb-0">Active Employees</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                                    <h3>$<?php echo number_format($total_salary, 2); ?></h3>
                                    <p class="mb-0">Total Monthly Salary</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Employees Grid -->
                    <div class="row">
                        <?php if (empty($employees)): ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No employees found</h4>
                                    <p class="text-muted">Add your first employee to get started</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($employees as $employee): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card employee-card h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <h5 class="card-title mb-0"><?php echo $employee['full_name']; ?></h5>
                                                <span class="badge bg-<?php echo $employee['status'] == 'active' ? 'success' : ($employee['status'] == 'inactive' ? 'warning' : 'danger'); ?>">
                                                    <?php echo ucfirst($employee['status']); ?>
                                                </span>
                                            </div>
                                            
                                            <p class="card-text">
                                                <i class="fas fa-id-badge me-2"></i><?php echo $employee['employee_id']; ?><br>
                                                <i class="fas fa-briefcase me-2"></i><?php echo $employee['position']; ?><br>
                                                <i class="fas fa-phone me-2"></i><?php echo $employee['phone_number']; ?><br>
                                                <?php if ($employee['email']): ?>
                                                    <i class="fas fa-envelope me-2"></i><?php echo $employee['email']; ?><br>
                                                <?php endif; ?>
                                                <i class="fas fa-dollar-sign me-2"></i>$<?php echo number_format($employee['salary'], 2); ?>/month
                                            </p>
                                            
                                            <?php if ($employee['hire_date']): ?>
                                                <p class="card-text">
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        Hired: <?php echo date('M d, Y', strtotime($employee['hire_date'])); ?>
                                                    </small>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    Added: <?php echo date('M d, Y', strtotime($employee['created_at'])); ?>
                                                </small>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-info" onclick="viewEmployee(<?php echo $employee['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-outline-primary" onclick="editEmployee(<?php echo $employee['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger" onclick="deleteEmployee(<?php echo $employee['id']; ?>, '<?php echo htmlspecialchars($employee['full_name']); ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Employee Modal -->
    <div class="modal fade" id="addEmployeeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="employee_id" class="form-label">Employee ID *</label>
                                <input type="text" class="form-control" id="employee_id" name="employee_id" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone_number" class="form-label">Phone Number *</label>
                                <input type="tel" class="form-control" id="phone_number" name="phone_number" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="position" class="form-label">Position *</label>
                                <input type="text" class="form-control" id="position" name="position" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="salary" class="form-label">Monthly Salary ($)</label>
                                <input type="number" class="form-control" id="salary" name="salary" step="0.01" min="0">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="hire_date" class="form-label">Hire Date</label>
                                <input type="date" class="form-control" id="hire_date" name="hire_date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="terminated">Terminated</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Employee Modal -->
    <div class="modal fade" id="editEmployeeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editEmployeeForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <!-- Form fields will be populated by JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Employee Modal -->
    <div class="modal fade" id="deleteEmployeeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="deleteEmployeeForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" id="delete_id">
                        <p>Are you sure you want to delete employee "<span id="delete_name"></span>"?</p>
                        <p class="text-muted">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/main.js"></script>
    <script>
        function toggleTheme() {
            document.body.classList.toggle('dark-mode');
            const icon = document.getElementById('theme-icon');
            if (document.body.classList.contains('dark-mode')) {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
                localStorage.setItem('theme', 'dark');
            } else {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
                icon.classList.add('fa-moon');
                localStorage.setItem('theme', 'light');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
                document.getElementById('theme-icon').classList.remove('fa-moon');
                document.getElementById('theme-icon').classList.add('fa-sun');
            }
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        function editEmployee(id) {
            // This would typically fetch employee data via AJAX
            // For now, we'll just show the modal
            document.getElementById('edit_id').value = id;
            new bootstrap.Modal(document.getElementById('editEmployeeModal')).show();
        }
        
        function deleteEmployee(id, name) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_name').textContent = name;
            new bootstrap.Modal(document.getElementById('deleteEmployeeModal')).show();
        }
        
        function viewEmployee(id) {
            // This would typically show employee details
            alert('View employee details for ID: ' + id);
        }
    </script>
</body>
</html>
