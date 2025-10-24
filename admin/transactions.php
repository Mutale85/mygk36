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
    <title>Transactions - Business Management</title>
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
                            <h2><i class="fas fa-exchange-alt me-2"></i>Transactions</h2>
                            <p class="text-muted">Record and manage financial transactions</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
                            <i class="fas fa-plus me-2"></i>New Transaction
                        </button>
                    </div>
                    
                    <!-- Transaction Summary -->
                    <div class="row mb-4" id="transaction-summary">
                        <!-- Summary will be loaded here -->
                    </div>
                    
                    <!-- Transactions Table -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5><i class="fas fa-list me-2"></i>Transaction Records</h5>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary" onclick="loadTransactions()">
                                        <i class="fas fa-sync me-1"></i>All Transactions
                                    </button>
                                    <button class="btn btn-outline-success" onclick="loadTransactions('debit')">
                                        <i class="fas fa-arrow-up me-1"></i>Debits
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="loadTransactions('credit')">
                                        <i class="fas fa-arrow-down me-1"></i>Credits
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Account</th>
                                            <th>Reference</th>
                                            <th>Description</th>
                                            <th>Type</th>
                                            <th>Amount</th>
                                            <th>Category</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="transactions-table">
                                        <!-- Transactions will be loaded here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Transaction Modal -->
    <div class="modal fade" id="addTransactionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Record New Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="addTransactionForm">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="account_id" class="form-label">Account *</label>
                                <select class="form-select" id="account_id" name="account_id" required>
                                    <option value="">Select Account</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="transaction_date" class="form-label">Transaction Date *</label>
                                <input type="date" class="form-control" id="transaction_date" name="transaction_date" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="reference" class="form-label">Reference</label>
                                <input type="text" class="form-control" id="reference" name="reference" placeholder="e.g., INV-001, REC-001">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="category" class="form-label">Category</label>
                                <input type="text" class="form-control" id="category" name="category" placeholder="e.g., Sales, Rent, Utilities">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="transaction_type" class="form-label">Transaction Type *</label>
                                <select class="form-select" id="transaction_type" name="transaction_type" required>
                                    <option value="">Select Type</option>
                                    <option value="debit">Debit (Income/Increase)</option>
                                    <option value="credit">Credit (Expense/Decrease)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="amount" class="form-label">Amount (ZMW) *</label>
                                <input type="number" class="form-control currency-input" id="amount" name="amount" step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Record Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Transaction Modal -->
    <div class="modal fade" id="editTransactionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editTransactionForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_id" name="id">
                        <!-- Form fields will be populated by JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Transaction</button>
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
                    <p>Are you sure you want to delete this transaction?</p>
                    <p class="text-muted">This action cannot be undone and will affect account balances.</p>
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
        let currentTransactionId = null;
        let currentFilter = null;
        
        $(document).ready(function() {
            loadTransactions();
            loadAccounts();
            loadTransactionSummary();
            
            // Set default transaction date to today
            $('#transaction_date').val(new Date().toISOString().split('T')[0]);
            
            // Form submissions
            $('#addTransactionForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                
                $.ajax({
                    url: '../ajax/transactions',
                    type: 'POST',
                    data: { action: 'create', ...data },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Transaction recorded successfully', 'success');
                            $('#addTransactionModal').modal('hide');
                            this.reset();
                            $('#transaction_date').val(new Date().toISOString().split('T')[0]);
                            loadTransactions();
                            loadTransactionSummary();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
            
            $('#editTransactionForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const data = Object.fromEntries(formData);
                const id = $('#edit_id').val();
                
                $.ajax({
                    url: '../ajax/transactions',
                    type: 'POST',
                    data: { action: 'update', id: id, ...data },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            BusinessManager.showAlert('Transaction updated successfully', 'success');
                            $('#editTransactionModal').modal('hide');
                            loadTransactions();
                            loadTransactionSummary();
                        } else {
                            BusinessManager.showAlert(response.message, 'danger');
                        }
                    }
                });
            });
        });
        
        function loadTransactions(filter = null) {
            currentFilter = filter;
            const data = { action: 'list' };
            if (filter) {
                data.filter = filter;
            }
            
            $.ajax({
                url: '../ajax/transactions',
                type: 'GET',
                data: data,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        renderTransactions(response.data);
                    }
                }
            });
        }
        
        function renderTransactions(transactions) {
            let html = '';
            
            if (transactions.length === 0) {
                html = `
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <i class="fas fa-exchange-alt fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No transactions found</p>
                        </td>
                    </tr>
                `;
            } else {
                transactions.forEach(transaction => {
                    const amount = transaction.debit_amount > 0 ? transaction.debit_amount : transaction.credit_amount;
                    const typeClass = transaction.transaction_type === 'debit' ? 'success' : 'danger';
                    const typeIcon = transaction.transaction_type === 'debit' ? 'arrow-up' : 'arrow-down';
                    
                    html += `
                        <tr>
                            <td>${BusinessManager.formatDate(transaction.transaction_date)}</td>
                            <td>
                                <div>
                                    <strong>${transaction.account_name}</strong><br>
                                    <small class="text-muted">${transaction.account_code || 'No code'}</small>
                                </div>
                            </td>
                            <td>${transaction.reference || '-'}</td>
                            <td>${transaction.description}</td>
                            <td>
                                <span class="badge bg-${typeClass}">
                                    <i class="fas fa-${typeIcon} me-1"></i>${transaction.transaction_type.toUpperCase()}
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold text-${typeClass}">
                                    ZMW ${parseFloat(amount).toLocaleString()}
                                </span>
                            </td>
                            <td>${transaction.category || '-'}</td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary" onclick="editTransaction(${transaction.id})">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="deleteTransaction(${transaction.id})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                });
            }
            
            $('#transactions-table').html(html);
        }
        
        function loadTransactionSummary() {
            $.ajax({
                url: '../ajax/transactions',
                type: 'GET',
                data: { action: 'get_summary' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const summary = response.data;
                        $('#transaction-summary').html(`
                            <div class="col-md-3 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-receipt fa-2x mb-2"></i>
                                        <h3>${summary.total_transactions || 0}</h3>
                                        <p class="mb-0">Total Transactions</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-arrow-up fa-2x mb-2"></i>
                                        <h3>ZMW ${parseFloat(summary.total_debits || 0).toLocaleString()}</h3>
                                        <p class="mb-0">Total Debits</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-arrow-down fa-2x mb-2"></i>
                                        <h3>ZMW ${parseFloat(summary.total_credits || 0).toLocaleString()}</h3>
                                        <p class="mb-0">Total Credits</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="card stat-card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-chart-line fa-2x mb-2"></i>
                                        <h3>ZMW ${parseFloat(summary.average_transaction || 0).toLocaleString()}</h3>
                                        <p class="mb-0">Average Transaction</p>
                                    </div>
                                </div>
                            </div>
                        `);
                    }
                }
            });
        }
        
        function loadAccounts() {
            $.ajax({
                url: '../ajax/accounts',
                type: 'GET',
                data: { action: 'list' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        let options = '<option value="">Select Account</option>';
                        response.data.forEach(account => {
                            if (account.status === 'active') {
                                options += `<option value="${account.id}">${account.account_name} (${account.account_code || 'No code'})</option>`;
                            }
                        });
                        $('#account_id').html(options);
                    }
                }
            });
        }
        
        function editTransaction(id) {
            $.ajax({
                url: '../ajax/transactions',
                type: 'GET',
                data: { action: 'get', id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const transaction = response.data;
                        $('#edit_id').val(transaction.id);
                        
                        // Load accounts for dropdown
                        loadAccounts().then(() => {
                            $('#editTransactionForm').html(`
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_account_id" class="form-label">Account *</label>
                                        <select class="form-select" id="edit_account_id" name="account_id" required>
                                            <option value="">Select Account</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_transaction_date" class="form-label">Transaction Date *</label>
                                        <input type="date" class="form-control" id="edit_transaction_date" name="transaction_date" value="${transaction.transaction_date}" required>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_reference" class="form-label">Reference</label>
                                        <input type="text" class="form-control" id="edit_reference" name="reference" value="${transaction.reference || ''}">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_category" class="form-label">Category</label>
                                        <input type="text" class="form-control" id="edit_category" name="category" value="${transaction.category || ''}">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_description" class="form-label">Description *</label>
                                    <textarea class="form-control" id="edit_description" name="description" rows="3" required>${transaction.description}</textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_transaction_type" class="form-label">Transaction Type *</label>
                                        <select class="form-select" id="edit_transaction_type" name="transaction_type" required>
                                            <option value="debit" ${transaction.transaction_type === 'debit' ? 'selected' : ''}>Debit (Income/Increase)</option>
                                            <option value="credit" ${transaction.transaction_type === 'credit' ? 'selected' : ''}>Credit (Expense/Decrease)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_amount" class="form-label">Amount (ZMW) *</label>
                                        <input type="number" class="form-control currency-input" id="edit_amount" name="amount" step="0.01" min="0" value="${transaction.debit_amount + transaction.credit_amount}" required>
                                    </div>
                                </div>
                            `);
                            
                            // Set selected account
                            $('#edit_account_id').val(transaction.account_id);
                            
                            $('#editTransactionModal').modal('show');
                        });
                    }
                }
            });
        }
        
        function deleteTransaction(id) {
            currentTransactionId = id;
            
            $('#confirmDelete').off('click').on('click', function() {
                BusinessManager.deleteRecord('transactions', id, function() {
                    $('#deleteModal').modal('hide');
                });
            });
            
            $('#deleteModal').modal('show');
        }
    </script>
</body>
</html>
