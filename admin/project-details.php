<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../');
}

$user_id = $_SESSION['user_id'];

// Helper function for status badge
function getStatusBadge($status) {
    switch ($status) {
        case 'planning':
            return '<span class="badge bg-secondary">Planning</span>';
        case 'in_progress':
            return '<span class="badge bg-primary">In Progress</span>';
        case 'completed':
            return '<span class="badge bg-success">Completed</span>';
        case 'on_hold':
            return '<span class="badge bg-warning">On Hold</span>';
        case 'cancelled':
            return '<span class="badge bg-danger">Cancelled</span>';
        default:
            return '<span class="badge bg-secondary">Unknown</span>';
    }
}

// Get and decrypt project ID
$encrypted_id = $_GET['id'] ?? '';
if (empty($encrypted_id)) {
    redirect('projects');
}

try {
    $project_id = base64_decode($encrypted_id);
    if (!$project_id || !is_numeric($project_id)) {
        redirect('projects');
    }
    $project_id = (int)$project_id;

    // Verify project belongs to user
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND user_id = ?");
    $stmt->execute([$project_id, $user_id]);
    $project = $stmt->fetch();

    if (!$project) {
        redirect('projects');
    }
} catch (Exception $e) {
    redirect('projects');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Details - Business Management</title>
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
                <div class="main-content">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2><i class="fas fa-project-diagram me-2"></i>Project Details</h2>
                            <p class="text-muted">View and manage project information</p>
                        </div>
                        <div>
                            <a href="projects" class="btn btn-secondary me-2">
                                <i class="fas fa-arrow-left me-2"></i>Back to Projects
                            </a>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addExpenditureModal">
                                <i class="fas fa-plus me-2"></i>Add Expenditure
                            </button>
                        </div>
                    </div>

                    <!-- Project Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-info-circle me-2"></i>Project Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5><?php echo htmlspecialchars($project['title']); ?></h5>
                                    <p class="text-muted"><?php echo htmlspecialchars($project['description'] ?: 'No description'); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <div class="row">
                                        <div class="col-6">
                                            <strong>Status:</strong><br>
                                            <?php echo getStatusBadge($project['status']); ?>
                                        </div>
                                        <div class="col-6">
                                            <strong>Budget:</strong><br>
                                            ZMW <?php echo number_format($project['budget'] ?: 0, 2); ?>
                                        </div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-6">
                                            <strong>Start Date:</strong><br>
                                            <?php echo $project['start_date'] ? date('M d, Y', strtotime($project['start_date'])) : 'Not set'; ?>
                                        </div>
                                        <div class="col-6">
                                            <strong>End Date:</strong><br>
                                            <?php echo $project['end_date'] ? date('M d, Y', strtotime($project['end_date'])) : 'Not set'; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Budget Summary -->
                    <div class="row mb-4" id="budget-summary">
                        <!-- Summary will be loaded here -->
                    </div>

                    <!-- Completed Tasks -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-check-circle me-2"></i>Completed Tasks</h5>
                        </div>
                        <div class="card-body">
                            <div id="completed-tasks">
                                <!-- Tasks will be loaded here -->
                            </div>
                        </div>
                    </div>

                    <!-- Expenditures -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5><i class="fas fa-money-bill-wave me-2"></i>Financial Transactions</h5>
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addExpenditureModal">
                                    <i class="fas fa-plus me-1"></i>Add Transaction
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Description</th>
                                            <th>Amount</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="expenditures-table">
                                        <!-- Expenditures will be loaded here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Expenditure Modal -->
    <div class="modal fade" id="addExpenditureModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Expenditure</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addExpenditureForm">
                    <div class="modal-body p-3">
                        <div class="mb-3">
                            <label for="expenditure_amount" class="form-label">Amount (ZMW) *</label>
                            <input type="number" class="form-control currency-input" id="expenditure_amount" name="amount" step="0.01" min="0" required>
                        </div>

                        <div class="mb-3">
                            <label for="expenditure_description" class="form-label">Description *</label>
                            <textarea class="form-control" id="expenditure_description" name="description" rows="3" required></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="expenditure_date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="expenditure_date" name="date" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Expenditure</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Expenditure Modal -->
    <div class="modal fade" id="editExpenditureModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Expenditure</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editExpenditureForm">
                    <div class="modal-body p-3">
                        <!-- Form fields will be populated by JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Expenditure</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this expenditure?</p>
                    <p class="text-muted">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/main.js"></script>
    <script>
        let currentExpenditureId = null;

        $(document).ready(function() {
            loadBudgetSummary();
            loadCompletedTasks();
            loadExpenditures();

            // Form submissions
            $('#addExpenditureForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                $.ajax({
                    url: '../ajax/projects',
                    type: 'POST',
                    data: { action: 'add_expenditure', project_id: <?php echo $project_id; ?>, ...Object.fromEntries(formData) },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Expenditure added successfully', 'success');
                            $('#addExpenditureModal').modal('hide');
                            $('#addExpenditureForm')[0].reset();
                            $('#expenditure_date').val(new Date().toISOString().split('T')[0]);
                            loadBudgetSummary();
                            loadExpenditures();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });

            $('#editExpenditureForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const id = $('#edit_expenditure_id').val();
                $.ajax({
                    url: '../ajax/projects',
                    type: 'POST',
                    data: { action: 'update_expenditure', id: id, ...Object.fromEntries(formData) },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Expenditure updated successfully', 'success');
                            $('#editExpenditureModal').modal('hide');
                            loadBudgetSummary();
                            loadExpenditures();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
        });

        function loadBudgetSummary() {
            const budget = <?php echo $project['budget'] ?: 0; ?>;
            const initialExpenditure = <?php echo $project['initial_expenditure'] ?: 0; ?>;

            $.ajax({
                url: '../ajax/projects',
                type: 'GET',
                data: { action: 'get_expenditures', project_id: <?php echo $project_id; ?> },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const expenditures = response.data;
                        const totalExpenditure = initialExpenditure + expenditures.reduce((sum, exp) => sum + parseFloat(exp.amount), 0);
                        const utilizationPercent = budget > 0 ? (totalExpenditure / budget * 100).toFixed(1) : 0;

                        $('#budget-summary').html(`
                            <div class="col-md-4 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-money-bill-wave fa-1x mb-2"></i>
                                        <h3>ZMW ${totalExpenditure.toLocaleString()}</h3>
                                        <p class="mb-0">Total Spent</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-chart-line fa-1x mb-2"></i>
                                        <h3>ZMW ${budget.toLocaleString()}</h3>
                                        <p class="mb-0">Budget</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-percentage fa-1x mb-2"></i>
                                        <h3>${utilizationPercent}%</h3>
                                        <p class="mb-0">Budget Utilization</p>
                                    </div>
                                </div>
                            </div>
                        `);
                    }
                }
            });
        }

        function loadCompletedTasks() {
            $.ajax({
                url: '../ajax/projects',
                type: 'GET',
                data: { action: 'get_tasks', project_id: <?php echo $project_id; ?> },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const tasks = response.data.filter(task => task.status === 'completed');
                        let html = '';

                        if (tasks.length === 0) {
                            html = '<p class="text-muted">No completed tasks yet.</p>';
                        } else {
                            tasks.forEach(task => {
                                html += `
                                    <div class="card mb-2">
                                        <div class="card-body py-2">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1">${task.title}</h6>
                                                    <small class="text-muted">${task.description || 'No description'}</small>
                                                    ${task.assigned_employee ? `<br><small class="text-primary">Completed by: ${task.assigned_employee}</small>` : ''}
                                                </div>
                                                <div class="text-end">
                                                    <span class="badge bg-success">Completed</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                `;
                            });
                        }

                        $('#completed-tasks').html(html);
                    }
                }
            });
        }

        function loadExpenditures() {
            $.ajax({
                url: '../ajax/projects',
                type: 'GET',
                data: { action: 'get_expenditures', project_id: <?php echo $project_id; ?> },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        renderExpenditures(response.data);
                    }
                }
            });
        }

        function renderExpenditures(expenditures) {
            let html = '';

            if (expenditures.length === 0) {
                html = `
                    <tr>
                        <td colspan="4" class="text-center py-4">
                            <i class="fas fa-money-bill-wave fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No expenditures recorded</p>
                        </td>
                    </tr>
                `;
            } else {
                expenditures.forEach(expenditure => {
                    html += `
                        <tr>
                            <td>${BusinessManager.formatDate(expenditure.date)}</td>
                            <td>${expenditure.description}</td>
                            <td>
                                <span class="fw-bold text-danger">
                                    ZMW ${parseFloat(expenditure.amount).toLocaleString()}
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary" onclick="editExpenditure(${expenditure.id})">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="deleteExpenditure(${expenditure.id})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                });
            }

            $('#expenditures-table').html(html);
        }

        function editExpenditure(id) {
            $.ajax({
                url: '../ajax/projects',
                type: 'GET',
                data: { action: 'get_expenditures', project_id: <?php echo $project_id; ?> },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const expenditure = response.data.find(exp => exp.id === id);
                        if (expenditure) {
                            $('#editExpenditureModal .modal-body').html(`
                                <input type="hidden" id="edit_expenditure_id" name="id" value="${expenditure.id}">
                                <div class="mb-3">
                                    <label for="edit_expenditure_amount" class="form-label">Amount (ZMW) *</label>
                                    <input type="number" class="form-control currency-input" id="edit_expenditure_amount" name="amount" step="0.01" min="0" value="${expenditure.amount}" required>
                                </div>

                                <div class="mb-3">
                                    <label for="edit_expenditure_description" class="form-label">Description *</label>
                                    <textarea class="form-control" id="edit_expenditure_description" name="description" rows="3" required>${expenditure.description}</textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="edit_expenditure_date" class="form-label">Date</label>
                                    <input type="date" class="form-control" id="edit_expenditure_date" name="date" value="${expenditure.date}">
                                </div>
                            `);
                            $('#editExpenditureModal').modal('show');
                        }
                    }
                }
            });
        }

        function deleteExpenditure(id) {
            currentExpenditureId = id;

            $('#confirmDelete').off('click').on('click', function() {
                $.ajax({
                    url: '../ajax/projects',
                    type: 'POST',
                    data: { action: 'delete_expenditure', id: id },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Expenditure deleted successfully', 'success');
                            $('#deleteModal').modal('hide');
                            loadBudgetSummary();
                            loadExpenditures();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });

            $('#deleteModal').modal('show');
        }
    </script>
</body>
</html>