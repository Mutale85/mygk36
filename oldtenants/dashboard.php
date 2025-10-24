<?php
require_once '../config/database.php';

// Check if tenant is logged in
if (!isset($_SESSION['tenant_id'])) {
    redirect('../');
}

$tenant_id = $_SESSION['tenant_id'];

// Get tenant information
$stmt = $pdo->prepare("SELECT t.*, p.title as property_title, p.address as property_address, p.property_type 
                      FROM tenants t 
                      JOIN properties p ON t.property_id = p.id 
                      WHERE t.id = ?");
$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch();

if (!$tenant) {
    redirect('../');
}

// Calculate lease days remaining
$lease_end = strtotime($tenant['lease_end_date']);
$today = time();
$days_remaining = max(0, floor(($lease_end - $today) / (60 * 60 * 24)));

// Get payment history (if payment tracking exists)
$stmt = $pdo->prepare("SELECT * FROM tenant_payments WHERE tenant_id = ? ORDER BY payment_date DESC LIMIT 5");
$stmt->execute([$tenant_id]);
$recent_payments = $stmt->fetchAll();

// Calculate payment status
$current_month = date('Y-m');
$stmt = $pdo->prepare("SELECT COUNT(*) as paid FROM tenant_payments WHERE tenant_id = ? AND DATE_FORMAT(payment_date, '%Y-%m') = ? AND status = 'paid'");
$stmt->execute([$tenant_id, $current_month]);
$payment_status = $stmt->fetch();
$is_paid_this_month = $payment_status['paid'] > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../dist/css/main.css" rel="stylesheet">
</head>
<body>
    <!-- Mobile menu toggle button -->
    <button class="mobile-menu-toggle btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Dark mode toggle button -->
    <div class="theme-toggle" onclick="toggleTheme()" title="Toggle Dark Mode">
        <i class="fas fa-moon" id="theme-icon"></i>
    </div>
    
    <!-- Sidebar overlay for mobile -->
    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar" id="sidebar">
                    <div class="p-3">
                        <h4 class="text-white mb-4">
                            <i class="fas fa-user me-2"></i>Tenant Portal
                        </h4>
                        <nav class="nav flex-column">
                            <a class="nav-link active" href="dashboard">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                            <a class="nav-link" href="payments">
                                <i class="fas fa-money-bill-wave me-2"></i>Payments
                            </a>
                            <a class="nav-link" href="maintenance">
                                <i class="fas fa-tools me-2"></i>Maintenance
                            </a>
                            <a class="nav-link" href="documents">
                                <i class="fas fa-file-alt me-2"></i>Documents
                            </a>
                            <a class="nav-link" href="profile">
                                <i class="fas fa-user-circle me-2"></i>Profile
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
            <div class="col-md-9 col-lg-10">
                <div class="main-content p-4">
                    <!-- Header -->
                    <div class="mb-4">
                        <h2>Welcome, <?php echo $tenant['full_name']; ?>!</h2>
                        <p class="text-muted">Here's your rental information and updates.</p>
                    </div>
                    
                    <!-- Key Statistics -->
                    <div class="row mb-4">
                        <div class="col-6 col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-home fa-2x mb-2"></i>
                                    <h3 class="h5"><?php echo $tenant['property_title']; ?></h3>
                                    <p class="mb-0">Your Property</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                                    <h3>ZMW <?php echo number_format($tenant['rent_amount'], 0); ?></h3>
                                    <p class="mb-0">Monthly Rent</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-calendar-alt fa-2x mb-2"></i>
                                    <h3><?php echo $days_remaining; ?></h3>
                                    <p class="mb-0">Days Remaining</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-<?php echo $is_paid_this_month ? 'check-circle text-success' : 'exclamation-circle text-warning'; ?> fa-2x mb-2"></i>
                                    <h3 class="h5"><?php echo $is_paid_this_month ? 'Paid' : 'Pending'; ?></h3>
                                    <p class="mb-0">Payment Status</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Property Information -->
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h5><i class="fas fa-info-circle me-2"></i>Property Details</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <strong>Property Name:</strong><br>
                                        <span class="text-muted"><?php echo $tenant['property_title']; ?></span>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Address:</strong><br>
                                        <span class="text-muted"><?php echo $tenant['property_address']; ?></span>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Property Type:</strong><br>
                                        <span class="text-muted"><?php echo ucfirst($tenant['property_type']); ?></span>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Lease Period:</strong><br>
                                        <span class="text-muted">
                                            <?php echo date('M d, Y', strtotime($tenant['lease_start_date'])); ?> - 
                                            <?php echo date('M d, Y', strtotime($tenant['lease_end_date'])); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <strong>Status:</strong><br>
                                        <span class="badge bg-<?php echo $tenant['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($tenant['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-4">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h5><i class="fas fa-history me-2"></i>Recent Payments</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_payments)): ?>
                                        <p class="text-muted">No payment history available.</p>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Your rent is <strong>ZMW <?php echo number_format($tenant['rent_amount'], 0); ?></strong> per month.
                                            Please contact your landlord for payment instructions.
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($recent_payments as $payment): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                                <div>
                                                    <strong><?php echo date('M Y', strtotime($payment['payment_date'])); ?></strong><br>
                                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></small>
                                                </div>
                                                <div class="text-end">
                                                    <span class="badge bg-<?php echo $payment['status'] == 'paid' ? 'success' : 'warning'; ?>">
                                                        <?php echo ucfirst($payment['status']); ?>
                                                    </span><br>
                                                    <strong>ZMW <?php echo number_format($payment['amount'], 0); ?></strong>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6 col-md-3 mb-3">
                                            <a href="payments" class="btn btn-outline-primary w-100">
                                                <i class="fas fa-money-bill-wave d-block mb-2"></i>
                                                Make Payment
                                            </a>
                                        </div>
                                        <div class="col-6 col-md-3 mb-3">
                                            <button class="btn btn-outline-warning w-100" data-bs-toggle="modal" data-bs-target="#reportIssueModal">
                                                <i class="fas fa-exclamation-triangle d-block mb-2"></i>
                                                Report Issue
                                            </button>
                                        </div>
                                        <div class="col-6 col-md-3 mb-3">
                                            <a href="documents" class="btn btn-outline-info w-100">
                                                <i class="fas fa-file-alt d-block mb-2"></i>
                                                View Documents
                                            </a>
                                        </div>
                                        <div class="col-6 col-md-3 mb-3">
                                            <a href="profile" class="btn btn-outline-secondary w-100">
                                                <i class="fas fa-user-circle d-block mb-2"></i>
                                                Update Profile
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- My Reports -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-clipboard-list me-2"></i>My Reports</h5>
                                </div>
                                <div class="card-body">
                                    <div id="reports-list">
                                        <div class="text-center py-3">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Report Issue Modal -->
    <div class="modal fade" id="reportIssueModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Report Property Issue</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="reportIssueForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="issue_type" class="form-label">Issue Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="issue_type" name="issue_type" required>
                                <option value="">Select issue type...</option>
                                <option value="plumbing">Plumbing</option>
                                <option value="electrical">Electrical</option>
                                <option value="structural">Structural Damage</option>
                                <option value="appliances">Appliances</option>
                                <option value="hvac">Heating/Cooling (HVAC)</option>
                                <option value="pest_control">Pest Control</option>
                                <option value="security">Security Issues</option>
                                <option value="landscaping">Landscaping</option>
                                <option value="noise">Noise Complaint</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="priority" class="form-label">Priority</label>
                            <select class="form-select" id="priority" name="priority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="description" name="description" rows="4" required placeholder="Please describe the issue in detail..."></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Audio Recording (Optional)</label>
                            <div class="d-flex gap-2 mb-2">
                                <button type="button" class="btn btn-sm btn-outline-primary" id="startRecording">
                                    <i class="fas fa-microphone me-1"></i>Start Recording
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="stopRecording" disabled>
                                    <i class="fas fa-stop me-1"></i>Stop Recording
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="playRecording" disabled>
                                    <i class="fas fa-play me-1"></i>Play
                                </button>
                            </div>
                            <div id="recordingStatus" class="text-muted small"></div>
                            <audio id="audioPlayback" class="w-100 mt-2" style="display: none;" controls></audio>
                            <input type="hidden" id="audioData" name="audio_data">
                        </div>
                        
                        <div class="mb-3">
                            <label for="images" class="form-label">Images (Optional)</label>
                            <input type="file" class="form-control" id="images" name="images[]" multiple accept="image/*">
                            <small class="text-muted">You can upload multiple images (max 5)</small>
                            <div id="imagePreview" class="mt-2 d-flex flex-wrap gap-2"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-1"></i>Submit Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Report Details Modal -->
    <div class="modal fade" id="reportDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-info-circle me-2"></i>Report Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="reportDetailsContent">
                    <!-- Content loaded dynamically -->
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Dark mode toggle functionality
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
        
        // Load saved theme preference
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
                document.getElementById('theme-icon').classList.remove('fa-moon');
                document.getElementById('theme-icon').classList.add('fa-sun');
            }
        });
        
        // Mobile sidebar toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }
        
        // Audio recording functionality
        let mediaRecorder;
        let audioChunks = [];
        let audioBlob;
        
        document.getElementById('startRecording').addEventListener('click', async function() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                mediaRecorder = new MediaRecorder(stream);
                audioChunks = [];
                
                mediaRecorder.ondataavailable = (event) => {
                    audioChunks.push(event.data);
                };
                
                mediaRecorder.onstop = () => {
                    audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                    const audioUrl = URL.createObjectURL(audioBlob);
                    document.getElementById('audioPlayback').src = audioUrl;
                    document.getElementById('audioPlayback').style.display = 'block';
                    document.getElementById('playRecording').disabled = false;
                    document.getElementById('recordingStatus').textContent = 'Recording saved';
                    
                    // Stop all tracks
                    stream.getTracks().forEach(track => track.stop());
                };
                
                mediaRecorder.start();
                document.getElementById('startRecording').disabled = true;
                document.getElementById('stopRecording').disabled = false;
                document.getElementById('recordingStatus').textContent = 'Recording...';
            } catch (err) {
                alert('Error accessing microphone: ' + err.message);
            }
        });
        
        document.getElementById('stopRecording').addEventListener('click', function() {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
                document.getElementById('startRecording').disabled = false;
                document.getElementById('stopRecording').disabled = true;
            }
        });
        
        // Image preview functionality
        document.getElementById('images').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = '';
            
            const files = Array.from(e.target.files).slice(0, 5); // Max 5 images
            files.forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.width = '100px';
                    img.style.height = '100px';
                    img.style.objectFit = 'cover';
                    img.className = 'rounded border';
                    preview.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
        
        // Form submission handler
        document.getElementById('reportIssueForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'create');
            
            // Add audio if recorded
            if (audioBlob) {
                formData.append('audio', audioBlob, 'recording.webm');
            }
            
            try {
                const response = await fetch('../ajax/property_reports.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Report submitted successfully! The property owner has been notified.');
                    bootstrap.Modal.getInstance(document.getElementById('reportIssueModal')).hide();
                    this.reset();
                    document.getElementById('imagePreview').innerHTML = '';
                    document.getElementById('audioPlayback').style.display = 'none';
                    audioBlob = null;
                    loadReports();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (err) {
                alert('Error submitting report: ' + err.message);
            }
        });
        
        // Function to load tenant's reports
        async function loadReports() {
            try {
                const response = await fetch('../ajax/property_reports.php?action=list');
                const result = await response.json();
                
                if (result.success) {
                    const reportsList = document.getElementById('reports-list');
                    
                    if (result.data.length === 0) {
                        reportsList.innerHTML = '<p class="text-muted text-center">No reports submitted yet.</p>';
                        return;
                    }
                    
                    let html = '<div class="table-responsive"><table class="table table-hover"><thead><tr><th>Date</th><th>Issue Type</th><th>Priority</th><th>Status</th><th>Action</th></tr></thead><tbody>';
                    
                    result.data.forEach(report => {
                        const statusColors = {
                            'pending': 'warning',
                            'in_progress': 'info',
                            'resolved': 'success',
                            'closed': 'secondary'
                        };
                        
                        const priorityColors = {
                            'low': 'secondary',
                            'medium': 'primary',
                            'high': 'warning',
                            'urgent': 'danger'
                        };
                        
                        html += `
                            <tr>
                                <td>${new Date(report.created_at).toLocaleDateString()}</td>
                                <td>${report.issue_type.replace('_', ' ').toUpperCase()}</td>
                                <td><span class="badge bg-${priorityColors[report.priority]}">${report.priority.toUpperCase()}</span></td>
                                <td><span class="badge bg-${statusColors[report.status]}">${report.status.replace('_', ' ').toUpperCase()}</span></td>
                                <td><button class="btn btn-sm btn-outline-primary" onclick="viewReport(${report.id})"><i class="fas fa-eye"></i> View</button></td>
                            </tr>
                        `;
                    });
                    
                    html += '</tbody></table></div>';
                    reportsList.innerHTML = html;
                }
            } catch (err) {
                console.error('Error loading reports:', err);
            }
        }
        
        // Function to view report details
        async function viewReport(reportId) {
            try {
                const response = await fetch(`../ajax/property_reports.php?action=get&id=${reportId}`);
                const result = await response.json();
                
                if (result.success) {
                    const report = result.data;
                    let html = `
                        <div class="mb-3">
                            <strong>Issue Type:</strong> ${report.issue_type.replace('_', ' ').toUpperCase()}<br>
                            <strong>Priority:</strong> <span class="badge bg-primary">${report.priority.toUpperCase()}</span><br>
                            <strong>Status:</strong> <span class="badge bg-info">${report.status.replace('_', ' ').toUpperCase()}</span><br>
                            <strong>Submitted:</strong> ${new Date(report.created_at).toLocaleString()}
                        </div>
                        <div class="mb-3">
                            <strong>Description:</strong><br>
                            <p>${report.description}</p>
                        </div>
                    `;
                    
                    if (report.audio_path) {
                        html += `
                            <div class="mb-3">
                                <strong>Audio Recording:</strong><br>
                                <audio controls class="w-100"><source src="${report.audio_path}" type="audio/webm"></audio>
                            </div>
                        `;
                    }
                    
                    if (report.images && report.images.length > 0) {
                        html += '<div class="mb-3"><strong>Images:</strong><br><div class="d-flex flex-wrap gap-2">';
                        report.images.forEach(img => {
                            html += `<img src="${img}" class="rounded border" style="width: 150px; height: 150px; object-fit: cover;">`;
                        });
                        html += '</div></div>';
                    }
                    
                    if (report.admin_notes) {
                        html += `
                            <div class="alert alert-info">
                                <strong>Admin Notes:</strong><br>
                                ${report.admin_notes}
                            </div>
                        `;
                    }
                    
                    document.getElementById('reportDetailsContent').innerHTML = html;
                    new bootstrap.Modal(document.getElementById('reportDetailsModal')).show();
                }
            } catch (err) {
                alert('Error loading report details: ' + err.message);
            }
        }
        
        // Load reports on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadReports();
        });
    </script>
</body>
</html>
