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
    <title>Payments - Business Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../dist/css/main.css" rel="stylesheet">
</head>
<body>
<?php include 'addon_toggle.php'; ?>
<?php include 'addon_side_nav.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar">
                    <div class="p-3">
                        <h4 class="text-white mb-4">
                            <i class="fas fa-building me-2"></i>Business Mgmt
                        </h4>
                        <nav class="nav flex-column">
                            <a class="nav-link" href="dashboard">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                            <a class="nav-link" href="properties">
                                <i class="fas fa-home me-2"></i>Properties
                            </a>
                            <a class="nav-link" href="tenants">
                                <i class="fas fa-users me-2"></i>Tenants
                            </a>
                            <a class="nav-link" href="employees">
                                <i class="fas fa-user-tie me-2"></i>Employees
                            </a>
                            <a class="nav-link" href="projects">
                                <i class="fas fa-project-diagram me-2"></i>Projects
                            </a>
                            <a class="nav-link active" href="payments">
                                <i class="fas fa-money-bill-wave me-2"></i>Payments
                            </a>
                            <a class="nav-link" href="accounts">
                                <i class="fas fa-wallet me-2"></i>Accounts
                            </a>
                            <a class="nav-link" href="transactions">
                                <i class="fas fa-exchange-alt me-2"></i>Transactions
                            </a>
                            <a class="nav-link" href="categories">
                                <i class="fas fa-tags me-2"></i>Categories
                            </a>
                            <a class="nav-link" href="property-reports">
                                <i class="fas fa-clipboard-list me-2"></i>Property Reports
                            </a>
                            <hr class="text-white-50">
                            <a class="nav-link" href="../logout">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </nav>
                    </div>
                </div>
            </div>
            <!-- Main Content -->

            <div class="col-md-12">
                <div class="main-content">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2><i class="fas fa-money-bill-wave me-2"></i>Employee Payments</h2>
                            <p class="text-muted">Manage employee salary and payment records</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                            <i class="fas fa-plus me-2"></i>Record Payment
                        </button>
                    </div>
                    
                    <!-- Payment Summary -->
                    <div class="row mb-4" id="payment-summary">
                        <!-- Summary will be loaded here -->
                    </div>
                    
                    <!-- Payments Table -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-list me-2"></i>Payment Records</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Employee</th>
                                            <th>Amount</th>
                                            <th>Type</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Description</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="payments-table">
                                        <!-- Payments will be loaded here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Payment Modal -->
    <div class="modal fade" id="addPaymentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Record New Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addPaymentForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="employee_id" class="form-label">Employee *</label>
                                <select class="form-select" id="employee_id" name="employee_id" required>
                                    <option value="">Select Employee</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="payment_type" class="form-label">Payment Type *</label>
                                <select class="form-select" id="payment_type" name="payment_type" required>
                                    <option value="salary">Salary</option>
                                    <option value="bonus">Bonus</option>
                                    <option value="overtime">Overtime</option>
                                    <option value="advance">Advance</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="amount" class="form-label">Amount (ZMW) *</label>
                                <input type="number" class="form-control currency-input" id="amount" name="amount" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="payment_date" class="form-label">Payment Date *</label>
                                <input type="date" class="form-control" id="payment_date" name="payment_date" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Optional description for this payment"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Record Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Payment Modal -->
    <div class="modal fade" id="editPaymentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editPaymentForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">
                        <!-- Form fields will be populated by JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Process Payment Modal -->
    <div class="modal fade" id="processPaymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-check me-2"></i>Process Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to mark this payment as processed?</p>
                    <div id="payment-details">
                        <!-- Payment details will be shown here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="confirmProcess">Process Payment</button>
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
                    <p>Are you sure you want to delete this payment record?</p>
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
        let currentPaymentId = null;
        
        $(document).ready(function() {
            loadPayments();
            loadEmployees();
            loadPaymentSummary();
            
            // Set default payment date to today
            $('#payment_date').val(new Date().toISOString().split('T')[0]);
            
            // Form submissions
            $('#addPaymentForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                data.currency = 'ZMW';
                
                $.ajax({
                    url: '../ajax/payments',
                    type: 'POST',
                    data: { action: 'create', ...data },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Payment recorded successfully', 'success');
                            $('#addPaymentModal').modal('hide');
                            this.reset();
                            $('#payment_date').val(new Date().toISOString().split('T')[0]);
                            loadPayments();
                            loadPaymentSummary();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
            
            $('#editPaymentForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                const id = $('#edit_id').val();
                
                $.ajax({
                    url: '../ajax/payments',
                    type: 'POST',
                    data: { action: 'update', id: id, ...data },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Payment updated successfully', 'success');
                            $('#editPaymentModal').modal('hide');
                            loadPayments();
                            loadPaymentSummary();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
        });
        
        function loadPayments() {
            $.ajax({
                url: '../ajax/payments',
                type: 'GET',
                data: { action: 'list' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        renderPayments(response.data);
                    }
                }
            });
        }
        
        function renderPayments(payments) {
            let html = '';
            
            if (payments.length === 0) {
                html = `
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="fas fa-money-bill-wave fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No payment records found</p>
                        </td>
                    </tr>
                `;
            } else {
                payments.forEach(payment => {
                    html += `
                        <tr>
                            <td>
                                <div>
                                    <strong>${payment.employee_name}</strong><br>
                                    <small class="text-muted">${payment.employee_id}</small>
                                </div>
                            </td>
                            <td>
                                <span class="currency-zmw">ZMW ${parseFloat(payment.amount).toLocaleString()}</span>
                            </td>
                            <td>
                                <span class="badge bg-info">${payment.payment_type.charAt(0).toUpperCase() + payment.payment_type.slice(1)}</span>
                            </td>
                            <td>${BusinessManager.formatDate(payment.payment_date)}</td>
                            <td>${BusinessManager.getStatusBadge(payment.status)}</td>
                            <td>${payment.description || '-'}</td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary" onclick="editPayment(${payment.id})">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    ${payment.status === 'pending' ? `
                                        <button class="btn btn-outline-success" onclick="processPayment(${payment.id})">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    ` : ''}
                                    <button class="btn btn-outline-danger" onclick="deletePayment(${payment.id})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                });
            }
            
            $('#payments-table').html(html);
        }
        
        function loadPaymentSummary() {
            $.ajax({
                url: '../ajax/payments',
                type: 'GET',
                data: { action: 'get_payment_summary' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const summary = response.data;
                        $('#payment-summary').html(`
                            <div class="col-md-3 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-receipt fa-2x mb-2"></i>
                                        <h3>${summary.total_payments || 0}</h3>
                                        <p class="mb-0">Total Payments</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                                        <h3>ZMW ${parseFloat(summary.total_paid || 0).toLocaleString()}</h3>
                                        <p class="mb-0">Total Paid</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-clock fa-2x mb-2"></i>
                                        <h3>ZMW ${parseFloat(summary.total_pending || 0).toLocaleString()}</h3>
                                        <p class="mb-0">Pending Payments</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-chart-line fa-2x mb-2"></i>
                                        <h3>ZMW ${parseFloat(summary.average_payment || 0).toLocaleString()}</h3>
                                        <p class="mb-0">Average Payment</p>
                                    </div>
                                </div>
                            </div>
                        `);
                    }
                }
            });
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
                        $('#employee_id').html(options);
                    }
                }
            });
        }
        
        function editPayment(id) {
            $.ajax({
                url: '../ajax/payments',
                type: 'GET',
                data: { action: 'get', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const payment = response.data;
                        $('#edit_id').val(payment.id);
                        
                        // Load employees for dropdown
                        loadEmployees().then(() => {
                            $('#editPaymentForm').html(`
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_employee_id" class="form-label">Employee *</label>
                                        <select class="form-select" id="edit_employee_id" name="employee_id" required>
                                            <option value="">Select Employee</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_payment_type" class="form-label">Payment Type *</label>
                                        <select class="form-select" id="edit_payment_type" name="payment_type" required>
                                            <option value="salary" ${payment.payment_type === 'salary' ? 'selected' : ''}>Salary</option>
                                            <option value="bonus" ${payment.payment_type === 'bonus' ? 'selected' : ''}>Bonus</option>
                                            <option value="overtime" ${payment.payment_type === 'overtime' ? 'selected' : ''}>Overtime</option>
                                            <option value="advance" ${payment.payment_type === 'advance' ? 'selected' : ''}>Advance</option>
                                            <option value="other" ${payment.payment_type === 'other' ? 'selected' : ''}>Other</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_amount" class="form-label">Amount (ZMW) *</label>
                                        <input type="number" class="form-control currency-input" id="edit_amount" name="amount" step="0.01" min="0" value="${payment.amount}" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_payment_date" class="form-label">Payment Date *</label>
                                        <input type="date" class="form-control" id="edit_payment_date" name="payment_date" value="${payment.payment_date}" required>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_status" class="form-label">Status</label>
                                        <select class="form-select" id="edit_status" name="status">
                                            <option value="pending" ${payment.status === 'pending' ? 'selected' : ''}>Pending</option>
                                            <option value="paid" ${payment.status === 'paid' ? 'selected' : ''}>Paid</option>
                                            <option value="cancelled" ${payment.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_currency" class="form-label">Currency</label>
                                        <input type="text" class="form-control" id="edit_currency" name="currency" value="${payment.currency}" readonly>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_description" class="form-label">Description</label>
                                    <textarea class="form-control" id="edit_description" name="description" rows="3">${payment.description || ''}</textarea>
                                </div>
                            `);
                            
                            // Set selected employee
                            $('#edit_employee_id').val(payment.employee_id);
                            
                            $('#editPaymentModal').modal('show');
                        });
                    }
                }
            });
        }
        
        function processPayment(id) {
            currentPaymentId = id;
            
            $.ajax({
                url: '../ajax/payments',
                type: 'GET',
                data: { action: 'get', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const payment = response.data;
                        $('#payment-details').html(`
                            <div class="card">
                                <div class="card-body">
                                    <h6>${payment.employee_name}</h6>
                                    <p><strong>Amount:</strong> ZMW ${parseFloat(payment.amount).toLocaleString()}</p>
                                    <p><strong>Type:</strong> ${payment.payment_type.charAt(0).toUpperCase() + payment.payment_type.slice(1)}</p>
                                    <p><strong>Date:</strong> ${BusinessManager.formatDate(payment.payment_date)}</p>
                                </div>
                            </div>
                        `);
                        
                        $('#confirmProcess').off('click').on('click', function() {
                            BusinessManager.processPayment(id);
                            $('#processPaymentModal').modal('hide');
                        });
                        
                        $('#processPaymentModal').modal('show');
                    }
                }
            });
        }
        
        function deletePayment(id) {
            currentPaymentId = id;
            
            $('#confirmDelete').off('click').on('click', function() {
                BusinessManager.deleteRecord('payments', id, function() {
                    $('#deleteModal').modal('hide');
                });
            });
            
            $('#deleteModal').modal('show');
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
