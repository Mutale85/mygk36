<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../');
}

$user_id = $_SESSION['user_id'];

// Get dashboard statistics
$stats = [];

// Total properties
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM properties WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats['properties'] = $stmt->fetch()['total'];

// Total tenants
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tenants t 
                      JOIN properties p ON t.property_id = p.id 
                      WHERE p.user_id = ? AND t.status = 'active'");
$stmt->execute([$user_id]);
$stats['tenants'] = $stmt->fetch()['total'];

// Total employees
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM employees WHERE user_id = ? AND status = 'active'");
$stmt->execute([$user_id]);
$stats['employees'] = $stmt->fetch()['total'];

// Monthly revenue
$stmt = $pdo->prepare("SELECT SUM(rent_amount) as total FROM tenants t 
                      JOIN properties p ON t.property_id = p.id 
                      WHERE p.user_id = ? AND t.status = 'active'");
$stmt->execute([$user_id]);
$stats['revenue'] = $stmt->fetch()['total'] ?? 0;

$stmt = $pdo->prepare("SELECT SUM(ep.amount) as total FROM employee_payments ep 
                      JOIN employees e ON ep.employee_id = e.id 
                      WHERE e.user_id = ? AND ep.payment_date >= DATE_FORMAT(NOW(), '%Y-%m-01') AND ep.status = 'paid'");
$stmt->execute([$user_id]);
$stats['monthly_expenses'] = $stmt->fetch()['total'] ?? 0;

$stats['net_profit'] = $stats['revenue'] - $stats['monthly_expenses'];

// Recent properties
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM properties p 
                      JOIN categories c ON p.category_id = c.id 
                      WHERE p.user_id = ? 
                      ORDER BY p.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_properties = $stmt->fetchAll();

// Recent tenants
$stmt = $pdo->prepare("SELECT t.*, p.title as property_title FROM tenants t 
                      JOIN properties p ON t.property_id = p.id 
                      WHERE p.user_id = ? 
                      ORDER BY t.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_tenants = $stmt->fetchAll();

// Recent transactions
$stmt = $pdo->prepare("SELECT t.*, a.account_name FROM transactions t 
                      JOIN accounts a ON t.account_id = a.id 
                      WHERE t.user_id = ? ORDER BY t.created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Business Management</title>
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
                <div class="main-content p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2>Welcome back, <?php echo $_SESSION['user_name']; ?>!</h2>
                            <p class="text-muted">Here's what's happening with your business today.</p>
                        </div>
                        <div class="text-end d-none d-md-block">
                            <small class="text-muted">Last login: <?php echo date('M d, Y H:i'); ?></small>
                        </div>
                    </div>
                    
                    <!-- Reduced to 6 key statistics with same-sized cards -->
                    <div class="row mb-4">
                        <div class="col-6 col-md-4 col-lg-2 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-home fa-2x mb-2"></i>
                                    <h3><?php echo $stats['properties']; ?></h3>
                                    <p class="mb-0">Properties</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-users fa-2x mb-2"></i>
                                    <h3><?php echo $stats['tenants']; ?></h3>
                                    <p class="mb-0">Active Tenants</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-user-tie fa-2x mb-2"></i>
                                    <h3><?php echo $stats['employees']; ?></h3>
                                    <p class="mb-0">Employees</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-arrow-up fa-2x mb-2 text-success"></i>
                                    <h3 class="text-success">ZMW <?php echo number_format($stats['revenue'], 0); ?></h3>
                                    <p class="mb-0">Revenue</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-arrow-down fa-2x mb-2 text-danger"></i>
                                    <h3 class="text-danger">ZMW <?php echo number_format($stats['monthly_expenses'], 0); ?></h3>
                                    <p class="mb-0">Expenses</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-4 col-lg-2 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-chart-line fa-2x mb-2 text-primary"></i>
                                    <h3 class="text-primary">ZMW <?php echo number_format($stats['net_profit'], 0); ?></h3>
                                    <p class="mb-0">Net Profit</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Activity -->
                    <div class="row">
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h5><i class="fas fa-home me-2"></i>Recent Properties</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_properties)): ?>
                                        <p class="text-muted">No properties added yet.</p>
                                    <?php else: ?>
                                        <?php foreach ($recent_properties as $property): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                                <div>
                                                    <strong><?php echo $property['title']; ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo $property['category_name']; ?></small>
                                                </div>
                                                <span class="badge bg-<?php echo $property['status'] == 'available' ? 'success' : ($property['status'] == 'occupied' ? 'primary' : 'warning'); ?>">
                                                    <?php echo ucfirst($property['status']); ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h5><i class="fas fa-users me-2"></i>Recent Tenants</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_tenants)): ?>
                                        <p class="text-muted">No tenants added yet.</p>
                                    <?php else: ?>
                                        <?php foreach ($recent_tenants as $tenant): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                                <div>
                                                    <strong><?php echo $tenant['full_name']; ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo $tenant['property_title']; ?></small>
                                                </div>
                                                <span class="badge bg-<?php echo $tenant['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($tenant['status']); ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h5><i class="fas fa-exchange-alt me-2"></i>Recent Transactions</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_transactions)): ?>
                                        <p class="text-muted">No recent transactions</p>
                                    <?php else: ?>
                                        <?php foreach ($recent_transactions as $transaction): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                                <div>
                                                    <strong><?php echo $transaction['account_name']; ?></strong><br>
                                                    <small class="text-muted"><?php echo substr($transaction['description'], 0, 30); ?></small>
                                                </div>
                                                <div class="text-end">
                                                    <span class="badge bg-<?php echo $transaction['transaction_type'] == 'debit' ? 'success' : 'danger'; ?>">
                                                        <?php echo $transaction['transaction_type'] == 'debit' ? '+' : '-'; ?>ZMW <?php echo number_format($transaction['debit_amount'] + $transaction['credit_amount'], 0); ?>
                                                    </span><br>
                                                    <small class="text-muted"><?php echo date('M d', strtotime($transaction['transaction_date'])); ?></small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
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
