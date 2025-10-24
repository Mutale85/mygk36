<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../');
}

$user_id = $_SESSION['user_id'];

// Get report statistics
$stmt = $pdo->prepare("SELECT
                      COUNT(*) as total_reports,
                      SUM(CASE WHEN pr.status = 'pending' THEN 1 ELSE 0 END) as pending,
                      SUM(CASE WHEN pr.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                      SUM(CASE WHEN pr.status = 'resolved' THEN 1 ELSE 0 END) as resolved
                      FROM property_reports pr
                      JOIN properties p ON pr.property_id = p.id
                      WHERE p.user_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Reports - Business Management</title>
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
                            <h2><i class="fas fa-exclamation-triangle me-2"></i>Property Issue Reports</h2>
                            <p class="text-muted">Manage tenant-reported property issues</p>
                        </div>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-6 col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-clipboard-list fa-2x mb-2 text-primary"></i>
                                    <h3><?php echo $stats['total_reports']; ?></h3>
                                    <p class="mb-0">Total Reports</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x mb-2 text-warning"></i>
                                    <h3><?php echo $stats['pending']; ?></h3>
                                    <p class="mb-0">Pending</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-spinner fa-2x mb-2 text-info"></i>
                                    <h3><?php echo $stats['in_progress']; ?></h3>
                                    <p class="mb-0">In Progress</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 mb-3">
                            <div class="card stat-card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-2x mb-2 text-success"></i>
                                    <h3><?php echo $stats['resolved']; ?></h3>
                                    <p class="mb-0">Resolved</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Filters -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label for="filterStatus" class="form-label">Status</label>
                                    <select class="form-select" id="filterStatus">
                                        <option value="">All Statuses</option>
                                        <option value="pending">Pending</option>
                                        <option value="in_progress">In Progress</option>
                                        <option value="resolved">Resolved</option>
                                        <option value="closed">Closed</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="filterIssueType" class="form-label">Issue Type</label>
                                    <select class="form-select" id="filterIssueType">
                                        <option value="">All Types</option>
                                        <option value="plumbing">Plumbing</option>
                                        <option value="electrical">Electrical</option>
                                        <option value="structural">Structural</option>
                                        <option value="appliances">Appliances</option>
                                        <option value="hvac">HVAC</option>
                                        <option value="pest_control">Pest Control</option>
                                        <option value="security">Security</option>
                                        <option value="landscaping">Landscaping</option>
                                        <option value="noise">Noise</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="filterPriority" class="form-label">Priority</label>
                                    <select class="form-select" id="filterPriority">
                                        <option value="">All Priorities</option>
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                        <option value="urgent">Urgent</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">&nbsp;</label>
                                    <button class="btn btn-primary d-block w-100" onclick="loadReports()">
                                        <i class="fas fa-filter me-2"></i>Apply Filters
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reports List -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-list me-2"></i>All Reports</h5>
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
    
    <!-- Report Details Modal -->
    <div class="modal fade" id="reportDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-info-circle me-2"></i>Report Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="reportDetailsContent">
                    <!-- Content loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Update Report Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="updateStatusForm">
                    <input type="hidden" id="update_report_id" name="id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="update_status" class="form-label">Status</label>
                            <select class="form-select" id="update_status" name="status" required>
                                <option value="pending">Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="resolved">Resolved</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="admin_notes" class="form-label">Admin Notes</label>
                            <textarea class="form-control" id="admin_notes" name="admin_notes" rows="3" placeholder="Add notes about the resolution..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../dist/js/main.js"></script>
    <script>
        async function loadReports() {
            try {
                const response = await fetch('../ajax/property_reports?action=list');
                const result = await response.json();
                
                if (result.success) {
                    const reportsList = document.getElementById('reports-list');
                    
                    if (result.data.length === 0) {
                        reportsList.innerHTML = '<p class="text-muted text-center">No reports found.</p>';
                        return;
                    }
                    
                    // Apply filters
                    let filteredData = result.data;
                    const statusFilter = document.getElementById('filterStatus').value;
                    const issueTypeFilter = document.getElementById('filterIssueType').value;
                    const priorityFilter = document.getElementById('filterPriority').value;
                    
                    if (statusFilter) {
                        filteredData = filteredData.filter(r => r.status === statusFilter);
                    }
                    if (issueTypeFilter) {
                        filteredData = filteredData.filter(r => r.issue_type === issueTypeFilter);
                    }
                    if (priorityFilter) {
                        filteredData = filteredData.filter(r => r.priority === priorityFilter);
                    }
                    
                    let html = '<div class="table-responsive"><table class="table table-hover"><thead><tr><th>ID</th><th>Date</th><th>Property</th><th>Tenant</th><th>Issue Type</th><th>Priority</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
                    
                    filteredData.forEach(report => {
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
                                <td>#${report.id}</td>
                                <td>${new Date(report.created_at).toLocaleDateString()}</td>
                                <td>${report.property_title}</td>
                                <td>${report.tenant_name}<br><small class="text-muted">${report.tenant_phone}</small></td>
                                <td>${report.issue_type.replace('_', ' ').toUpperCase()}</td>
                                <td><span class="badge bg-${priorityColors[report.priority]}">${report.priority.toUpperCase()}</span></td>
                                <td><span class="badge bg-${statusColors[report.status]}">${report.status.replace('_', ' ').toUpperCase()}</span></td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewReport(${report.id})">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-success" onclick="updateStatus(${report.id}, '${report.status}')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </td>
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
        
        async function viewReport(reportId) {
            try {
                const response = await fetch(`../ajax/property_reports?action=get&id=${reportId}`);
                const result = await response.json();
                
                if (result.success) {
                    const report = result.data;
                    let html = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Report Information</h6>
                                <table class="table table-sm">
                                    <tr><th>Report ID:</th><td>#${report.id}</td></tr>
                                    <tr><th>Property:</th><td>${report.property_title}</td></tr>
                                    <tr><th>Tenant:</th><td>${report.tenant_name}<br><small>${report.tenant_phone}</small></td></tr>
                                    <tr><th>Issue Type:</th><td>${report.issue_type.replace('_', ' ').toUpperCase()}</td></tr>
                                    <tr><th>Priority:</th><td><span class="badge bg-primary">${report.priority.toUpperCase()}</span></td></tr>
                                    <tr><th>Status:</th><td><span class="badge bg-info">${report.status.replace('_', ' ').toUpperCase()}</span></td></tr>
                                    <tr><th>Submitted:</th><td>${new Date(report.created_at).toLocaleString()}</td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6>Description</h6>
                                <p>${report.description}</p>
                                ${report.admin_notes ? `<div class="alert alert-info"><strong>Admin Notes:</strong><br>${report.admin_notes}</div>` : ''}
                            </div>
                        </div>
                    `;
                    
                    if (report.audio_path) {
                        html += `
                            <div class="mt-3">
                                <h6>Audio Recording</h6>
                                <audio controls class="w-100"><source src="${report.audio_path}" type="audio/webm"></audio>
                            </div>
                        `;
                    }
                    
                    if (report.images && report.images.length > 0) {
                        html += '<div class="mt-3"><h6>Images</h6><div class="d-flex flex-wrap gap-2">';
                        report.images.forEach(img => {
                            html += `<a href="${img}" target="_blank"><img src="${img}" class="rounded border" style="width: 150px; height: 150px; object-fit: cover;"></a>`;
                        });
                        html += '</div></div>';
                    }
                    
                    if (report.history && report.history.length > 0) {
                        html += '<div class="mt-3"><h6>Status History</h6><ul class="list-group">';
                        report.history.forEach(h => {
                            html += `<li class="list-group-item"><strong>${h.old_status || 'New'}</strong> → <strong>${h.new_status}</strong><br><small>${new Date(h.created_at).toLocaleString()}</small>${h.notes ? '<br>' + h.notes : ''}</li>`;
                        });
                        html += '</ul></div>';
                    }
                    
                    document.getElementById('reportDetailsContent').innerHTML = html;
                    new bootstrap.Modal(document.getElementById('reportDetailsModal')).show();
                }
            } catch (err) {
                alert('Error loading report details: ' + err.message);
            }
        }
        
        function updateStatus(reportId, currentStatus) {
            document.getElementById('update_report_id').value = reportId;
            document.getElementById('update_status').value = currentStatus;
            document.getElementById('admin_notes').value = '';
            new bootstrap.Modal(document.getElementById('updateStatusModal')).show();
        }
        
        document.getElementById('updateStatusForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_status');
            
            try {
                const response = await fetch('../ajax/property_reports', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('Report status updated successfully!');
                    bootstrap.Modal.getInstance(document.getElementById('updateStatusModal')).hide();
                    loadReports();
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (err) {
                alert('Error updating status: ' + err.message);
            }
        });
        
        // Load reports on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadReports();
            
            // Load saved theme
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                document.body.classList.add('dark-mode');
                document.getElementById('theme-icon').classList.remove('fa-moon');
                document.getElementById('theme-icon').classList.add('fa-sun');
            }
        });
    </script>
</body>
</html>
