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
    <title>System Users - Business Management</title>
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
                            <h2><i class="fas fa-users-cog me-2"></i>System Users</h2>
                            <p class="text-muted">Manage system access and user permissions</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <i class="fas fa-plus me-2"></i>Add User
                        </button>
                    </div>
                    
                    <!-- Users Grid -->
                    <div class="row" id="users-container">
                        <!-- Users will be loaded here via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New System User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addUserForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="access_level" class="form-label">Access Level *</label>
                                <select class="form-select" id="access_level" name="access_level" required>
                                    <option value="">Select Access Level</option>
                                    <option value="admin">Administrator</option>
                                    <option value="manager">Manager</option>
                                    <option value="accountant">Accountant</option>
                                    <option value="viewer">Viewer</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone_number" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone_number" name="phone_number">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit System User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editUserForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">
                        <!-- Form fields will be populated by JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-key me-2"></i>Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to reset the password for this user?</p>
                    <p class="text-muted">A new password will be generated and displayed.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning" id="confirmReset">Reset Password</button>
                </div>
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
                    <p>Are you sure you want to delete this system user?</p>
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
        let currentUserId = null;
        
        $(document).ready(function() {
            loadUsers();
            
            // Form submissions
            $('#addUserForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                
                $.ajax({
                    url: '../ajax/system_users',
                    type: 'POST',
                    data: { action: 'create', ...data },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('System user created successfully', 'success');
                            $('#addUserModal').modal('hide');
                            this.reset();
                            loadUsers();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
            
            $('#editUserForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                const id = $('#edit_id').val();
                
                $.ajax({
                    url: '../ajax/system_users',
                    type: 'POST',
                    data: { action: 'update', id: id, ...data },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('System user updated successfully', 'success');
                            $('#editUserModal').modal('hide');
                            loadUsers();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
        });
        
        function loadUsers() {
            $.ajax({
                url: '../ajax/system_users',
                type: 'GET',
                data: { action: 'list' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        renderUsers(response.data);
                    }
                }
            });
        }
        
        function renderUsers(users) {
            let html = '';
            
            if (users.length === 0) {
                html = `
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-users-cog fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No system users found</h4>
                            <p class="text-muted">Add your first system user to get started</p>
                        </div>
                    </div>
                `;
            } else {
                users.forEach(user => {
                    const accessLevelColors = {
                        'admin': 'danger',
                        'manager': 'warning',
                        'accountant': 'info',
                        'viewer': 'secondary'
                    };
                    
                    html += `
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h5 class="card-title">${user.full_name}</h5>
                                        ${BusinessManager.getStatusBadge(user.status)}
                                    </div>
                                    
                                    <p class="card-text">
                                        <i class="fas fa-user me-2"></i>${user.username}<br>
                                        <i class="fas fa-envelope me-2"></i>${user.email || 'No email'}<br>
                                        <i class="fas fa-phone me-2"></i>${user.phone_number || 'No phone'}<br>
                                        <i class="fas fa-shield-alt me-2"></i>
                                        <span class="badge bg-${accessLevelColors[user.access_level]}">${user.access_level.charAt(0).toUpperCase() + user.access_level.slice(1)}</span>
                                    </p>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            Created: ${BusinessManager.formatDate(user.created_at)}
                                        </small>
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary" onclick="editUser(${user.id})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-warning" onclick="resetPassword(${user.id})">
                                                <i class="fas fa-key"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" onclick="deleteUser(${user.id})">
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
            
            $('#users-container').html(html);
        }
        
        function editUser(id) {
            $.ajax({
                url: '../ajax/system_users',
                type: 'GET',
                data: { action: 'get', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const user = response.data;
                        $('#edit_id').val(user.id);
                        
                        $('#editUserForm').html(`
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_username" class="form-label">Username *</label>
                                    <input type="text" class="form-control" id="edit_username" name="username" value="${user.username}" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_access_level" class="form-label">Access Level *</label>
                                    <select class="form-select" id="edit_access_level" name="access_level" required>
                                        <option value="admin" ${user.access_level === 'admin' ? 'selected' : ''}>Administrator</option>
                                        <option value="manager" ${user.access_level === 'manager' ? 'selected' : ''}>Manager</option>
                                        <option value="accountant" ${user.access_level === 'accountant' ? 'selected' : ''}>Accountant</option>
                                        <option value="viewer" ${user.access_level === 'viewer' ? 'selected' : ''}>Viewer</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_full_name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="edit_full_name" name="full_name" value="${user.full_name}" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="edit_email" name="email" value="${user.email || ''}">
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="edit_phone_number" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="edit_phone_number" name="phone_number" value="${user.phone_number || ''}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="edit_status" class="form-label">Status</label>
                                    <select class="form-select" id="edit_status" name="status">
                                        <option value="active" ${user.status === 'active' ? 'selected' : ''}>Active</option>
                                        <option value="inactive" ${user.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                                    </select>
                                </div>
                            </div>
                        `);
                        
                        $('#editUserModal').modal('show');
                    }
                }
            });
        }
        
        function resetPassword(id) {
            currentUserId = id;
            
            $('#confirmReset').off('click').on('click', function() {
                $.ajax({
                    url: '../ajax/system_users',
                    type: 'POST',
                    data: { action: 'reset_password', id: id },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert(response.message, 'success');
                            $('#resetPasswordModal').modal('hide');
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
            
            $('#resetPasswordModal').modal('show');
        }
        
        function deleteUser(id) {
            currentUserId = id;
            
            $('#confirmDelete').off('click').on('click', function() {
                BusinessManager.deleteRecord('system_users', id, function() {
                    $('#deleteModal').modal('hide');
                });
            });
            
            $('#deleteModal').modal('show');
        }
    </script>
</body>
</html>
