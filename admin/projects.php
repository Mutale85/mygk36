<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../');
}

$user_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects - Business Management</title>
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
                            <h2><i class="fas fa-project-diagram me-2"></i>Project Management</h2>
                            <p class="text-muted">Plan and track your business projects</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                            <i class="fas fa-plus me-2"></i>New Project
                        </button>
                    </div>
                    
                    <!-- Projects Grid -->
                    <div class="row" id="projects-container">
                        <!-- Projects will be loaded here via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Project Modal -->
    <div class="modal fade" id="addProjectModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Create New Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addProjectForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="title" class="form-label">Project Title *</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="planning">Planning</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="on_hold">On Hold</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="budget" class="form-label">Budget (ZMW)</label>
                                <input type="number" class="form-control currency-input" id="budget" name="budget" step="0.01" min="0">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="initial_expenditure" class="form-label">Initial Expenditure (ZMW)</label>
                            <input type="number" class="form-control currency-input" id="initial_expenditure" name="initial_expenditure" step="0.01" min="0" value="0">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Project Modal -->
    <div class="modal fade" id="editProjectModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editProjectForm">
                    <div class="modal-body p-3">
                        <input type="hidden" id="edit_id" name="id">
                        <!-- Form fields will be populated by JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Project Details Modal -->
    <div class="modal fade" id="projectDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-eye me-2"></i>Project Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div id="project-info">
                                <!-- Project information will be loaded here -->
                            </div>
                            
                            <!-- Tasks Section -->
                            <div class="mt-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5><i class="fas fa-tasks me-2"></i>Project Tasks</h5>
                                    <button class="btn btn-sm btn-primary" onclick="addTask()">
                                        <i class="fas fa-plus me-1"></i>Add Task
                                    </button>
                                </div>
                                <div id="tasks-container">
                                    <!-- Tasks will be loaded here -->
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6><i class="fas fa-chart-line me-2"></i>Progress</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label for="progress-slider" class="form-label">Progress: <span id="progress-value">0</span>%</label>
                                        <input type="range" class="form-range" id="progress-slider" min="0" max="100" value="0">
                                    </div>
                                    <button class="btn btn-success w-100" onclick="updateProgress()">
                                        <i class="fas fa-save me-2"></i>Update Progress
                                    </button>
                                </div>
                            </div>
                            
                            <div class="card mt-3">
                                <div class="card-header">
                                    <h6><i class="fas fa-money-bill-wave me-2"></i>Budget Utilization</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-2">
                                        <small class="text-muted">Budget: ZMW <span id="budget-amount">0</span></small>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted">Total Expenditure: ZMW <span id="total-expenditure">0</span></small>
                                    </div>
                                    <div class="mb-3">
                                        <div class="progress">
                                            <div class="progress-bar" id="budget-progress-bar" style="width: 0%"></div>
                                        </div>
                                        <small class="text-muted">Utilization: <span id="budget-utilization">0%</span></small>
                                    </div>
                                    <button class="btn btn-primary w-100" onclick="showAddExpenditureModal()">
                                        <i class="fas fa-plus me-2"></i>Add Expenditure
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Task Modal -->
    <div class="modal fade" id="addTaskModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Task</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addTaskForm">
                    <div class="modal-body">
                        <input type="hidden" id="task_project_id" name="project_id">
                        
                        <div class="mb-3">
                            <label for="task_title" class="form-label">Task Title *</label>
                            <input type="text" class="form-control" id="task_title" name="title" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="task_description" class="form-label">Description</label>
                            <textarea class="form-control" id="task_description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="assigned_to" class="form-label">Assign To</label>
                                <select class="form-select" id="assigned_to" name="assigned_to">
                                    <option value="">Select Employee</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="priority" class="form-label">Priority</label>
                                <select class="form-select" id="priority" name="priority">
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="due_date" class="form-label">Due Date</label>
                            <input type="date" class="form-control" id="due_date" name="due_date">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Task</button>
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
                    <p>Are you sure you want to delete this project?</p>
                    <p class="text-muted">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">Delete</button>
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
                    <div class="modal-body">
                        <input type="hidden" id="expenditure_project_id" name="project_id">
                        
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
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/main.js"></script>
    <script>
        let currentProjectId = null;
        
        $(document).ready(function() {
            loadProjects();
            loadEmployees();
            
            // Form submissions
            $('#addProjectForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                BusinessManager.createRecord('projects', Object.fromEntries(formData), function() {
                    $('#addProjectModal').modal('hide');
                    $('#addProjectForm')[0].reset();
                });
            });
            
            $('#editProjectForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const id = $('#edit_id').val();
                BusinessManager.updateRecord('projects', id, Object.fromEntries(formData), function() {
                    $('#editProjectModal').modal('hide');
                });
            });
            
            $('#addTaskForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                $.ajax({
                    url: '../ajax/projects',
                    type: 'POST',
                    data: { action: 'add_task', ...Object.fromEntries(formData) },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Task added successfully', 'success');
                            $('#addTaskModal').modal('hide');
                            loadProjectTasks(currentProjectId);
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });

            $('#addExpenditureForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                $.ajax({
                    url: '../ajax/projects',
                    type: 'POST',
                    data: { action: 'add_expenditure', ...Object.fromEntries(formData) },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Expenditure added successfully', 'success');
                            $('#addExpenditureModal').modal('hide');
                            $('#addExpenditureForm')[0].reset();
                            // Refresh project details to update budget utilization
                            viewProject(currentProjectId);
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
            
            // Progress slider
            $('#progress-slider').on('input', function() {
                $('#progress-value').text($(this).val());
            });
        });
        
        function loadProjects() {
            $.ajax({
                url: '../ajax/projects',
                type: 'GET',
                data: { action: 'list' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        renderProjects(response.data);
                    }
                }
            });
        }
        
        function renderProjects(projects) {
            let html = '';
            
            if (projects.length === 0) {
                html = `
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-project-diagram fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No projects found</h4>
                            <p class="text-muted">Create your first project to get started</p>
                        </div>
                    </div>
                `;
            } else {
                projects.forEach(project => {
                    const progress = project.progress || 0;
                    const totalTasks = project.total_tasks || 0;
                    const completedTasks = project.completed_tasks || 0;
                    
                    const budget = parseFloat(project.budget || 0);
                    const initialExpenditure = parseFloat(project.initial_expenditure || 0);
                    const totalExpenditures = parseFloat(project.total_expenditures || 0);
                    const totalExpenditure = initialExpenditure + totalExpenditures;
                    const utilizationPercent = budget > 0 ? (totalExpenditure / budget * 100).toFixed(1) : 0;

                    html += `
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card project-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h5 class="card-title">${project.title}</h5>
                                        ${BusinessManager.getStatusBadge(project.status)}
                                    </div>

                                    <p class="card-text text-muted">${project.description || 'No description'}</p>

                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <small>Progress</small>
                                            <small>${progress}%</small>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar" style="width: ${progress}%"></div>
                                        </div>
                                    </div>

                                    <div class="row text-center mb-3">
                                        <div class="col-4">
                                            <small class="text-muted">Tasks</small>
                                            <div class="fw-bold">${completedTasks}/${totalTasks}</div>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted">Budget</small>
                                            <div class="fw-bold">ZMW ${budget.toLocaleString()}</div>
                                        </div>
                                        <div class="col-4">
                                            <small class="text-muted">Utilization</small>
                                            <div class="fw-bold">${utilizationPercent}%</div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            ${project.start_date ? BusinessManager.formatDate(project.start_date) : 'No start date'}
                                        </small>
                                        <div class="btn-group btn-group-sm">
                                            <a href="project-details?id=${btoa(project.id)}" class="btn btn-outline-info">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button class="btn btn-outline-primary" onclick="editProject(${project.id})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" onclick="deleteProject(${project.id})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            
            $('#projects-container').html(html);
        }
        
        function viewProject(id) {
            currentProjectId = id;

            $.ajax({
                url: '../ajax/projects',
                type: 'GET',
                data: { action: 'get', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const project = response.data;
                        const budget = parseFloat(project.budget || 0);
                        const initialExpenditure = parseFloat(project.initial_expenditure || 0);

                        // Fetch expenditures
                        $.ajax({
                            url: '../ajax/projects',
                            type: 'GET',
                            data: { action: 'get_expenditures', project_id: id },
                            dataType: 'json',
                            success: function(expResponse) {
                                if (expResponse.success) {
                                    const expenditures = expResponse.data;
                                    const totalExpenditure = initialExpenditure + expenditures.reduce((sum, exp) => sum + parseFloat(exp.amount), 0);
                                    const utilizationPercent = budget > 0 ? (totalExpenditure / budget * 100).toFixed(1) : 0;
                                    const progressBarClass = utilizationPercent > 100 ? 'bg-danger' : utilizationPercent > 75 ? 'bg-warning' : 'bg-success';

                                    $('#project-info').html(`
                                        <h4>${project.title}</h4>
                                        <p class="text-muted">${project.description || 'No description'}</p>
                                        <div class="row">
                                            <div class="col-md-3">
                                                <strong>Status:</strong><br>
                                                ${BusinessManager.getStatusBadge(project.status)}
                                            </div>
                                            <div class="col-md-3">
                                                <strong>Start Date:</strong><br>
                                                ${project.start_date ? BusinessManager.formatDate(project.start_date) : 'Not set'}
                                            </div>
                                            <div class="col-md-3">
                                                <strong>End Date:</strong><br>
                                                ${project.end_date ? BusinessManager.formatDate(project.end_date) : 'Not set'}
                                            </div>
                                            <div class="col-md-3">
                                                <strong>Budget:</strong><br>
                                                ZMW ${budget.toLocaleString()}
                                            </div>
                                        </div>
                                    `);

                                    $('#budget-amount').text(budget.toLocaleString());
                                    $('#total-expenditure').text(totalExpenditure.toLocaleString());
                                    $('#budget-utilization').text(`${utilizationPercent}%`);
                                    $('#budget-progress-bar').css('width', `${Math.min(utilizationPercent, 100)}%`).removeClass('bg-success bg-warning bg-danger').addClass(progressBarClass);

                                    $('#progress-slider').val(project.progress || 0);
                                    $('#progress-value').text(project.progress || 0);

                                    loadProjectTasks(id);
                                    $('#projectDetailsModal').modal('show');
                                }
                            }
                        });
                    }
                }
            });
        }
        
        function editProject(id) {
            $.ajax({
                url: '../ajax/projects',
                type: 'GET',
                data: { action: 'get', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const project = response.data;
                        $('#edit_id').val(project.id);
                        $('#editProjectModal .modal-body').html(`
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="edit_title" class="form-label">Project Title *</label>
                                    <input type="text" class="form-control" id="edit_title" name="title" value="${project.title}" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="edit_status" class="form-label">Status</label>
                                    <select class="form-select" id="edit_status" name="status">
                                        <option value="planning" ${project.status === 'planning' ? 'selected' : ''}>Planning</option>
                                        <option value="in_progress" ${project.status === 'in_progress' ? 'selected' : ''}>In Progress</option>
                                        <option value="on_hold" ${project.status === 'on_hold' ? 'selected' : ''}>On Hold</option>
                                        <option value="completed" ${project.status === 'completed' ? 'selected' : ''}>Completed</option>
                                        <option value="cancelled" ${project.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="edit_description" class="form-label">Description</label>
                                <textarea class="form-control" id="edit_description" name="description" rows="3">${project.description || ''}</textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="edit_start_date" class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="edit_start_date" name="start_date" value="${project.start_date || ''}">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="edit_end_date" class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="edit_end_date" name="end_date" value="${project.end_date || ''}">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="edit_budget" class="form-label">Budget (ZMW)</label>
                                    <input type="number" class="form-control currency-input" id="edit_budget" name="budget" step="0.01" min="0" value="${project.budget || ''}">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="edit_initial_expenditure" class="form-label">Initial Expenditure (ZMW)</label>
                                <input type="number" class="form-control currency-input" id="edit_initial_expenditure" name="initial_expenditure" step="0.01" min="0" value="${project.initial_expenditure || 0}">
                            </div>
                        `);
                        
                        $('#editProjectModal').modal('show');
                    }
                }
            });
        }
        
        function deleteProject(id) {
            $('#confirmDelete').off('click').on('click', function() {
                BusinessManager.deleteRecord('projects', id, function() {
                    $('#deleteModal').modal('hide');
                });
            });
            $('#deleteModal').modal('show');
        }
        
        function loadProjectTasks(projectId) {
            $.ajax({
                url: '../ajax/projects',
                type: 'GET',
                data: { action: 'get_tasks', project_id: projectId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        renderTasks(response.data);
                    }
                }
            });
        }
        
        function renderTasks(tasks) {
            let html = '';
            
            if (tasks.length === 0) {
                html = '<p class="text-muted">No tasks added yet.</p>';
            } else {
                tasks.forEach(task => {
                    html += `
                        <div class="card mb-2">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1">${task.title}</h6>
                                        <small class="text-muted">${task.description || 'No description'}</small>
                                        ${task.assigned_employee ? `<br><small class="text-primary">Assigned to: ${task.assigned_employee}</small>` : ''}
                                    </div>
                                    <div class="text-end">
                                        ${BusinessManager.getStatusBadge(task.status)}
                                        <br>
                                        <small class="badge bg-${task.priority === 'high' ? 'danger' : task.priority === 'medium' ? 'warning' : 'info'}">${task.priority}</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            
            $('#tasks-container').html(html);
        }
        
        function addTask() {
            $('#task_project_id').val(currentProjectId);
            $('#addTaskModal').modal('show');
        }
        
        function updateProgress() {
            const progress = $('#progress-slider').val();
            BusinessManager.updateProjectProgress(currentProjectId, progress);
        }
        
        function loadEmployees() {
            $.ajax({
                url: '../ajax/employees',
                type: 'GET',
                data: { action: 'get_for_dropdown' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">Select Employee</option>';
                        response.data.forEach(employee => {
                            options += `<option value="${employee.id}">${employee.full_name} (${employee.employee_id})</option>`;
                        });
                        $('#assigned_to').html(options);
                    }
                }
            });
        }

        function showAddExpenditureModal() {
            $('#expenditure_project_id').val(currentProjectId);
            $('#addExpenditureModal').modal('show');
        }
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

    </script>
</body>
</html>
