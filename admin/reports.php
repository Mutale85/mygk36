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
    <title>Reports - Business Management</title>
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
                            <h2><i class="fas fa-chart-bar me-2"></i>Financial Reports</h2>
                            <p class="text-muted">View and analyze your business financial data</p>
                        </div>
                        <div class="btn-group">
                            <button class="btn btn-outline-primary" onclick="generateReport('balance_sheet')">
                                <i class="fas fa-file-alt me-2"></i>Balance Sheet
                            </button>
                            <button class="btn btn-outline-success" onclick="generateReport('income_statement')">
                                <i class="fas fa-chart-line me-2"></i>Income Statement
                            </button>
                            <button class="btn btn-outline-info" onclick="generateReport('trial_balance')">
                                <i class="fas fa-balance-scale me-2"></i>Trial Balance
                            </button>
                        </div>
                    </div>
                    
                    <!-- Report Filters -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-filter me-2"></i>Report Filters</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label for="report_type" class="form-label">Report Type</label>
                                    <select class="form-select" id="report_type">
                                        <option value="balance_sheet">Balance Sheet</option>
                                        <option value="income_statement">Income Statement</option>
                                        <option value="trial_balance">Trial Balance</option>
                                        <option value="account_summary">Account Summary</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="date_from" class="form-label">From Date</label>
                                    <input type="date" class="form-control" id="date_from">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="date_to" class="form-label">To Date</label>
                                    <input type="date" class="form-control" id="date_to">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">&nbsp;</label>
                                    <button class="btn btn-primary d-block w-100" onclick="generateReport()">
                                        <i class="fas fa-search me-2"></i>Generate Report
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Report Content -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 id="report-title">Select a report to view</h5>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary" onclick="printReport()">
                                        <i class="fas fa-print me-1"></i>Print
                                    </button>
                                    <button class="btn btn-outline-success" onclick="exportReport()">
                                        <i class="fas fa-download me-1"></i>Export
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body" id="report-content">
                            <div class="text-center py-5">
                                <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                                <h4 class="text-muted">No report selected</h4>
                                <p class="text-muted">Choose a report type and click "Generate Report" to view your financial data</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/main.js"></script>
    <script>
        $(document).ready(function() {
            // Set default date range (current month)
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            
            $('#date_from').val(firstDay.toISOString().split('T')[0]);
            $('#date_to').val(lastDay.toISOString().split('T')[0]);
        });
        
        function generateReport(type = null) {
            const reportType = type || $('#report_type').val();
            const dateFrom = $('#date_from').val();
            const dateTo = $('#date_to').val();
            
            if (!dateFrom || !dateTo) {
                BusinessManager.showAlert('Please select date range', 'warning');
                return;
            }
            
            // Show loading
            $('#report-content').html(`
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3">Generating report...</p>
                </div>
            `);
            
            // Generate report based on type
            switch (reportType) {
                case 'balance_sheet':
                    generateBalanceSheet(dateFrom, dateTo);
                    break;
                case 'income_statement':
                    generateIncomeStatement(dateFrom, dateTo);
                    break;
                case 'trial_balance':
                    generateTrialBalance(dateFrom, dateTo);
                    break;
                case 'account_summary':
                    generateAccountSummary(dateFrom, dateTo);
                    break;
            }
        }
        
        function generateBalanceSheet(dateFrom, dateTo) {
            $('#report-title').text('Balance Sheet');
            
            // This would typically fetch data from the server
            // For now, showing a sample structure
            const html = `
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Account</th>
                                <th class="text-end">Amount (ZMW)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-primary">
                                <td><strong>ASSETS</strong></td>
                                <td class="text-end"><strong>0.00</strong></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Current Assets</td>
                                <td class="text-end">0.00</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Fixed Assets</td>
                                <td class="text-end">0.00</td>
                            </tr>
                            <tr class="table-warning">
                                <td><strong>LIABILITIES</strong></td>
                                <td class="text-end"><strong>0.00</strong></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Current Liabilities</td>
                                <td class="text-end">0.00</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Long-term Liabilities</td>
                                <td class="text-end">0.00</td>
                            </tr>
                            <tr class="table-success">
                                <td><strong>EQUITY</strong></td>
                                <td class="text-end"><strong>0.00</strong></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Owner's Equity</td>
                                <td class="text-end">0.00</td>
                            </tr>
                            <tr class="table-secondary">
                                <td><strong>TOTAL LIABILITIES & EQUITY</strong></td>
                                <td class="text-end"><strong>0.00</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <small class="text-muted">
                        Report generated on ${new Date().toLocaleDateString()} for period ${dateFrom} to ${dateTo}
                    </small>
                </div>
            `;
            
            $('#report-content').html(html);
        }
        
        function generateIncomeStatement(dateFrom, dateTo) {
            $('#report-title').text('Income Statement');
            
            const html = `
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Account</th>
                                <th class="text-end">Amount (ZMW)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="table-success">
                                <td><strong>REVENUE</strong></td>
                                <td class="text-end"><strong>0.00</strong></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Sales Revenue</td>
                                <td class="text-end">0.00</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Rental Income</td>
                                <td class="text-end">0.00</td>
                            </tr>
                            <tr class="table-danger">
                                <td><strong>EXPENSES</strong></td>
                                <td class="text-end"><strong>0.00</strong></td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Operating Expenses</td>
                                <td class="text-end">0.00</td>
                            </tr>
                            <tr>
                                <td>&nbsp;&nbsp;Administrative Expenses</td>
                                <td class="text-end">0.00</td>
                            </tr>
                            <tr class="table-primary">
                                <td><strong>NET INCOME</strong></td>
                                <td class="text-end"><strong>0.00</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <small class="text-muted">
                        Report generated on ${new Date().toLocaleDateString()} for period ${dateFrom} to ${dateTo}
                    </small>
                </div>
            `;
            
            $('#report-content').html(html);
        }
        
        function generateTrialBalance(dateFrom, dateTo) {
            $('#report-title').text('Trial Balance');
            
            const html = `
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Account</th>
                                <th class="text-end">Debit (ZMW)</th>
                                <th class="text-end">Credit (ZMW)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="3" class="text-center text-muted">No accounts found</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <small class="text-muted">
                        Report generated on ${new Date().toLocaleDateString()} for period ${dateFrom} to ${dateTo}
                    </small>
                </div>
            `;
            
            $('#report-content').html(html);
        }
        
        function generateAccountSummary(dateFrom, dateTo) {
            $('#report-title').text('Account Summary');
            
            const html = `
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th>Account</th>
                                <th>Type</th>
                                <th class="text-end">Opening Balance</th>
                                <th class="text-end">Current Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="text-center text-muted">No accounts found</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    <small class="text-muted">
                        Report generated on ${new Date().toLocaleDateString()} for period ${dateFrom} to ${dateTo}
                    </small>
                </div>
            `;
            
            $('#report-content').html(html);
        }
        
        function printReport() {
            window.print();
        }
        
        function exportReport() {
            BusinessManager.showAlert('Export functionality will be implemented', 'info');
        }
    </script>
</body>
</html>
