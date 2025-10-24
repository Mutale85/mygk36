<?php
require_once '../config/database.php';

// Check if tenant is logged in
if (!isTenantLoggedIn()) {
    redirect('../tenant/login');
}

$tenant_id = $_SESSION['tenant_id'];

// Get tenant documents
$stmt = $pdo->prepare("SELECT * FROM tenant_documents WHERE tenant_id = ? ORDER BY created_at DESC");
$stmt->execute([$tenant_id]);
$documents = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documents - Tenant Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../dist/css/main.css" rel="stylesheet">
</head>
<body>
    <!-- Added mobile menu toggle button and overlay -->
    <?php include "t_toggle.php"?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include "t_nav.php"?>
            
            <!-- Main Content -->
            <div class="col-md-12">
                <div class="main-content p-4">
                    <!-- Header -->
                    <div class="mb-4">
                        <h2><i class="fas fa-file-alt me-2"></i>My Documents</h2>
                        <p class="text-muted">Access your lease agreements and other important documents</p>
                    </div>
                    
                    <!-- Documents Grid -->
                    <div class="row">
                        <?php if (empty($documents)): ?>
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-body text-center py-5">
                                        <i class="fas fa-folder-open fa-4x text-muted mb-3"></i>
                                        <h5 class="text-muted">No documents available</h5>
                                        <p class="text-muted">Your lease agreements and other documents will appear here</p>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($documents as $doc): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <div class="text-center mb-3">
                                                <i class="fas fa-file-pdf fa-4x text-danger"></i>
                                            </div>
                                            <h5 class="card-title"><?php echo htmlspecialchars($doc['document_name']); ?></h5>
                                            <p class="card-text">
                                                <span class="badge bg-primary"><?php echo ucfirst(str_replace('_', ' ', $doc['document_type'])); ?></span>
                                            </p>
                                            <?php if ($doc['description']): ?>
                                                <p class="card-text text-muted small"><?php echo htmlspecialchars($doc['description']); ?></p>
                                            <?php endif; ?>
                                            <p class="card-text">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar me-1"></i>
                                                    Uploaded: <?php echo date('M d, Y', strtotime($doc['created_at'])); ?>
                                                </small>
                                            </p>
                                            <a href="../<?php echo $doc['file_path']; ?>" class="btn btn-primary w-100" download>
                                                <i class="fas fa-download me-2"></i>Download
                                            </a>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/main.js"></script>
    <!-- Added mobile menu toggle script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggle = document.getElementById('mobileMenuToggle');
        
        toggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        });
        
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    });
    </script>
</body>
</html>
