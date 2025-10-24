<div class="col-md-3 col-lg-2 px-0">
    <div class="sidebar" id="sidebar">
        <div class="p-3">
            <h4 class="text-white mb-4">
                <i class="fas fa-building me-2"></i>Business Mgmt
            </h4>
            <nav class="nav flex-column">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'properties.php' ? 'active' : ''; ?>" href="properties">
                    <i class="fas fa-home me-2"></i>Properties
                </a>
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'tenants.php' ? 'active' : ''; ?>" href="tenants">
                    <i class="fas fa-users me-2"></i>Tenants
                </a>
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'employees.php' ? 'active' : ''; ?>" href="employees">
                    <i class="fas fa-user-tie me-2"></i>Employees
                </a>
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'projects.php' ? 'active' : ''; ?>" href="projects">
                    <i class="fas fa-project-diagram me-2"></i>Projects
                </a>
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'payments.php' ? 'active' : ''; ?>" href="payments">
                    <i class="fas fa-money-bill-wave me-2"></i>Payments
                </a>
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'accounts.php' ? 'active' : ''; ?>" href="accounts">
                    <i class="fas fa-wallet me-2"></i>Accounts
                </a>
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'transactions.php' ? 'active' : ''; ?>" href="transactions">
                    <i class="fas fa-exchange-alt me-2"></i>Transactions
                </a>
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>" href="categories">
                    <i class="fas fa-tags me-2"></i>Categories
                </a>
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'property-reports.php' ? 'active' : ''; ?>" href="property-reports">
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