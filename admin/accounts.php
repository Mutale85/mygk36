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
    <title>Accounts - Business Management</title>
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
            <div class="col-md-12 col-lg-12">
                <div class="main-content">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2><i class="fas fa-calculator me-2"></i>Chart of Accounts</h2>
                            <p class="text-muted">Manage your business accounts and financial structure</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAccountModal">
                            <i class="fas fa-plus me-2"></i>New Account
                        </button>
                    </div>
                    
                    <!-- Accounts by Type -->
                    <div id="accounts-container">
                        <!-- Accounts will be loaded here via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Account Modal -->
    <div class="modal fade" id="addAccountModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Create New Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addAccountForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="account_type_id" class="form-label">Account Type *</label>
                                <select class="form-select" id="account_type_id" name="account_type_id" required>
                                    <option value="">Select Account Type</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="account_code" class="form-label">Account Code</label>
                                <input type="text" class="form-control" id="account_code" name="account_code" placeholder="e.g., 1001">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="account_name" class="form-label">Account Name *</label>
                            <input type="text" class="form-control" id="account_name" name="account_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="opening_balance" class="form-label">Opening Balance (ZMW)</label>
                                <input type="number" class="form-control currency-input" id="opening_balance" name="opening_balance" step="0.01" value="0">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="currency" class="form-label">Currency</label>
                                <select class="form-select" id="currency" name="currency">
                                    <option value="ZMW" selected>ZMW - Zambian Kwacha</option>
                                    <option value="USD">USD - US Dollar</option>
                                    <option value="EUR">EUR - Euro</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Account Modal -->
    <div class="modal fade" id="editAccountModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editAccountForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">
                        <!-- Form fields will be populated by JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Account Access Modal -->
    <div class="modal fade" id="accountAccessModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-shield-alt me-2"></i>Account Access Control</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 id="access-account-name">Account Access</h6>
                        <button class="btn btn-sm btn-primary" onclick="showGrantAccessModal()">
                            <i class="fas fa-plus me-1"></i>Grant Access
                        </button>
                    </div>
                    <div id="access-list">
                        <!-- Access list will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Grant Access Modal -->
    <div class="modal fade" id="grantAccessModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Grant Account Access</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="grantAccessForm">
                    <div class="modal-body">
                        <input type="hidden" id="access_account_id" name="account_id">
                        
                        <div class="mb-3">
                            <label for="access_employee_id" class="form-label">Employee *</label>
                            <select class="form-select" id="access_employee_id" name="employee_id" required>
                                <option value="">Select Employee</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="access_level" class="form-label">Access Level *</label>
                            <select class="form-select" id="access_level" name="access_level" required>
                                <option value="view">View Only</option>
                                <option value="transact">View & Transact</option>
                                <option value="full">Full Access</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Grant Access</button>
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
                    <p>Are you sure you want to delete this account?</p>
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
        let currentAccountId = null;
        
        $(document).ready(function() {
            loadAccounts();
            loadAccountTypes();
            loadEmployees();
            
            // Form submissions
            $('#addAccountForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                data.currency = data.currency || 'ZMW';
                
                $.ajax({
                    url: '../ajax/accounts',
                    type: 'POST',
                    data: { action: 'create', ...data },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Account created successfully', 'success');
                            $('#addAccountModal').modal('hide');
                            $('#addAccountForm')[0].reset();
                            loadAccounts();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
            
            $('#editAccountForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                const id = $('#edit_id').val();
                
                $.ajax({
                    url: '../ajax/accounts',
                    type: 'POST',
                    data: { action: 'update', id: id, ...data },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Account updated successfully', 'success');
                            $('#editAccountModal').modal('hide');
                            loadAccounts();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
            
            $('#grantAccessForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                
                $.ajax({
                    url: '../ajax/account_access',
                    type: 'POST',
                    data: { action: 'grant', ...data },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Access granted successfully', 'success');
                            $('#grantAccessModal').modal('hide');
                            loadAccountAccess(currentAccountId);
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
        });
        
        function loadAccounts() {
            $.ajax({
                url: '../ajax/accounts',
                type: 'GET',
                data: { action: 'list' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        renderAccounts(response.data);
                    }
                }
            });
        }
        
        function renderAccounts(accounts) {
            let html = '';
            
            if (accounts.length === 0) {
                html = `
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-calculator fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">No accounts found</h4>
                            <p class="text-muted">Create your first account to get started</p>
                        </div>
                    </div>
                `;
            } else {
                // Group accounts by type
                const groupedAccounts = {};
                accounts.forEach(account => {
                    if (!groupedAccounts[account.account_type_name]) {
                        groupedAccounts[account.account_type_name] = [];
                    }
                    groupedAccounts[account.account_type_name].push(account);
                });
                
                Object.keys(groupedAccounts).forEach(typeName => {
                    html += `
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5><i class="fas fa-folder me-2"></i>${typeName}</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                    `;
                    
                    groupedAccounts[typeName].forEach(account => {
                        html += `
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0">${account.account_name}</h6>
                                            ${BusinessManager.getStatusBadge(account.status)}
                                        </div>
                                        
                                        <p class="card-text text-muted small">
                                            ${account.account_code ? `Code: ${account.account_code}<br>` : ''}
                                            ${account.description || 'No description'}
                                        </p>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fw-bold text-primary">
                                                ${account.currency} ${parseFloat(account.current_balance).toLocaleString()}
                                            </span>
                                            <small class="text-muted">${account.account_type_name}</small>
                                        </div>
                                        
                                        <div class="btn-group btn-group-sm w-100">
                                            <button class="btn btn-outline-info" onclick="viewAccount(${account.id})">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-outline-primary" onclick="editAccount(${account.id})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-outline-warning" onclick="manageAccess(${account.id}, '${account.account_name}')">
                                                <i class="fas fa-shield-alt"></i>
                                            </button>
                                            <button class="btn btn-outline-danger" onclick="deleteAccount(${account.id})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    
                    html += `
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            
            $('#accounts-container').html(html);
        }
        
        function loadAccountTypes() {
            $.ajax({
                url: '../ajax/accounts',
                type: 'GET',
                data: { action: 'get_types' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">Select Account Type</option>';
                        response.data.forEach(type => {
                            options += `<option value="${type.id}">${type.name}</option>`;
                        });
                        $('#account_type_id').html(options);
                    }
                }
            });
        }
        
        function loadEmployees() {
            $.ajax({
                url: '../ajax/account_access',
                type: 'GET',
                data: { action: 'get_employees' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">Select Employee</option>';
                        response.data.forEach(employee => {
                            options += `<option value="${employee.id}">${employee.full_name} (${employee.employee_id})</option>`;
                        });
                        $('#access_employee_id').html(options);
                    }
                }
            });
        }
        
        function editAccount(id) {
            $.ajax({
                url: '../ajax/accounts',
                type: 'GET',
                data: { action: 'get', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const account = response.data;
                        $('#edit_id').val(account.id);
                        
                        // Load account types for dropdown
                        loadAccountTypes().then(() => {
                            $('#editAccountForm').html(`
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_account_type_id" class="form-label">Account Type *</label>
                                        <select class="form-select" id="edit_account_type_id" name="account_type_id" required>
                                            <option value="">Select Account Type</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_account_code" class="form-label">Account Code</label>
                                        <input type="text" class="form-control" id="edit_account_code" name="account_code" value="${account.account_code || ''}">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_account_name" class="form-label">Account Name *</label>
                                    <input type="text" class="form-control" id="edit_account_name" name="account_name" value="${account.account_name}" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_description" class="form-label">Description</label>
                                    <textarea class="form-control" id="edit_description" name="description" rows="3">${account.description || ''}</textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="edit_opening_balance" class="form-label">Opening Balance (ZMW)</label>
                                        <input type="number" class="form-control currency-input" id="edit_opening_balance" name="opening_balance" step="0.01" value="${account.opening_balance}">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="edit_currency" class="form-label">Currency</label>
                                        <select class="form-select" id="edit_currency" name="currency">
                                            <option value="ZMW" ${account.currency === 'ZMW' ? 'selected' : ''}>ZMW - Zambian Kwacha</option>
                                            <option value="USD" ${account.currency === 'USD' ? 'selected' : ''}>USD - US Dollar</option>
                                            <option value="EUR" ${account.currency === 'EUR' ? 'selected' : ''}>EUR - Euro</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="edit_status" class="form-label">Status</label>
                                        <select class="form-select" id="edit_status" name="status">
                                            <option value="active" ${account.status === 'active' ? 'selected' : ''}>Active</option>
                                            <option value="inactive" ${account.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                                        </select>
                                    </div>
                                </div>
                            `);
                            
                            // Set selected account type
                            $('#edit_account_type_id').val(account.account_type_id);
                            
                            $('#editAccountModal').modal('show');
                        });
                    }
                }
            });
        }
        
        function deleteAccount(id) {
            $('#confirmDelete').off('click').on('click', function() {
                BusinessManager.deleteRecord('accounts', id, function() {
                    $('#deleteModal').modal('hide');
                });
            });
            $('#deleteModal').modal('show');
        }
        
        function manageAccess(accountId, accountName) {
            currentAccountId = accountId;
            $('#access-account-name').text(`${accountName} - Access Control`);
            $('#access_account_id').val(accountId);
            loadAccountAccess(accountId);
            $('#accountAccessModal').modal('show');
        }
        
        function loadAccountAccess(accountId) {
            $.ajax({
                url: '../ajax/account_access',
                type: 'GET',
                data: { action: 'list', account_id: accountId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        renderAccountAccess(response.data);
                    }
                }
            });
        }
        
        function renderAccountAccess(accessList) {
            let html = '';
            
            if (accessList.length === 0) {
                html = '<p class="text-muted">No access granted yet.</p>';
            } else {
                accessList.forEach(access => {
                    html += `
                        <div class="card mb-2">
                            <div class="card-body py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>${access.employee_name}</strong><br>
                                        <small class="text-muted">${access.employee_id}</small>
                                    </div>
                                    <div class="text-end">
                                        ${BusinessManager.getStatusBadge(access.access_level)}
                                        <br>
                                        <small class="text-muted">Granted: ${BusinessManager.formatDate(access.granted_at)}</small>
                                    </div>
                                    <button class="btn btn-sm btn-outline-danger" onclick="revokeAccess(${access.id})">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            
            $('#access-list').html(html);
        }
        
        function showGrantAccessModal() {
            $('#grantAccessModal').modal('show');
        }
        
        function revokeAccess(accessId) {
            if (confirm('Are you sure you want to revoke this access?')) {
                $.ajax({
                    url: '../ajax/account_access',
                    type: 'POST',
                    data: { action: 'revoke', id: accessId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Access revoked successfully', 'success');
                            loadAccountAccess(currentAccountId);
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            }
        }
        
        function viewAccount(id) {
            // This would typically show account details and transactions
            alert('View account details for ID: ' + id);
        }
    </script>
</body>
</html>
