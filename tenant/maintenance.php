<?php
require_once '../config/database.php';

// Check if tenant is logged in
if (!isTenantLoggedIn()) {
    redirect('../tenant/login');
}

$tenant_id = $_SESSION['tenant_id'];
$property_id = $_SESSION['property_id'];

// Get tenant information
$stmt = $pdo->prepare("SELECT t.*, p.title as property_title FROM tenants t 
                      JOIN properties p ON t.property_id = p.id WHERE t.id = ?");
$stmt->execute([$tenant_id]);
$tenant = $stmt->fetch();

// Get maintenance reports
$stmt = $pdo->prepare("SELECT * FROM property_reports WHERE tenant_id = ? ORDER BY created_at DESC");
$stmt->execute([$tenant_id]);
$reports = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance - Tenant Portal</title>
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
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2><i class="fas fa-tools me-2"></i>Maintenance Requests</h2>
                            <p class="text-muted">Report property issues and track their status</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reportIssueModal">
                            <i class="fas fa-plus me-2"></i>Report Issue
                        </button>
                    </div>
                    
                    <!-- Reports List -->
                    <div class="row">
                        <?php if (empty($reports)): ?>
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-body text-center py-5">
                                        <i class="fas fa-clipboard-list fa-4x text-muted mb-3"></i>
                                        <h5 class="text-muted">No maintenance requests yet</h5>
                                        <p class="text-muted">Click "Report Issue" to submit your first maintenance request</p>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($reports as $report): ?>
                                <div class="col-md-6 mb-4">
                                    <div class="card h-100">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0">
                                                <i class="fas fa-wrench me-2"></i><?php echo ucfirst(str_replace('_', ' ', $report['issue_type'])); ?>
                                            </h6>
                                            <span class="badge bg-<?php 
                                                echo $report['status'] == 'resolved' ? 'success' : 
                                                    ($report['status'] == 'in_progress' ? 'primary' : 
                                                    ($report['status'] == 'pending' ? 'warning' : 'secondary')); 
                                            ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $report['status'])); ?>
                                            </span>
                                        </div>
                                        <div class="card-body">
                                            <p class="card-text"><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                                            
                                            <?php if ($report['audio_path']): ?>
                                                <div class="mb-2">
                                                    <audio controls class="w-100">
                                                        <source src="../<?php echo $report['audio_path']; ?>" type="audio/webm">
                                                    </audio>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php 
                                            $images = !empty($report['images']) ? json_decode($report['images'], true) : [];
                                            if (!empty($images)): 
                                            ?>
                                                <div class="row g-2 mb-2">
                                                    <?php foreach ($images as $image): ?>
                                                        <div class="col-4">
                                                            <img src="../<?php echo $image; ?>" class="img-fluid rounded" alt="Issue image">
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i>
                                                Reported: <?php echo date('M d, Y H:i', strtotime($report['created_at'])); ?>
                                            </small>
                                            
                                            <?php if ($report['admin_notes']): ?>
                                                <div class="alert alert-info mt-3 mb-0">
                                                    <strong>Admin Response:</strong><br>
                                                    <?php echo nl2br(htmlspecialchars($report['admin_notes'])); ?>
                                                </div>
                                            <?php endif; ?>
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
    
    <!-- Report Issue Modal -->
    <div class="modal fade" id="reportIssueModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-tools me-2"></i>Report Property Issue</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="reportForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Issue Type</label>
                            <select class="form-select" name="issue_type" required>
                                <option value="">Select issue type...</option>
                                <option value="plumbing">Plumbing</option>
                                <option value="electrical">Electrical</option>
                                <option value="heating_cooling">Heating/Cooling</option>
                                <option value="appliances">Appliances</option>
                                <option value="structural">Structural</option>
                                <option value="pest_control">Pest Control</option>
                                <option value="security">Security</option>
                                <option value="cleaning">Cleaning</option>
                                <option value="noise">Noise</option>
                                <option value="parking">Parking</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="1" placeholder="Describe the issue in detail..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Audio Recording (Optional)</label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-primary" id="recordBtn">
                                    <i class="fas fa-microphone me-2"></i>Start Recording
                                </button>
                                <button type="button" class="btn btn-outline-danger d-none" id="stopBtn">
                                    <i class="fas fa-stop me-2"></i>Stop Recording
                                </button>
                            </div>
                            <audio id="audioPlayback" controls class="w-100 mt-2 d-none"></audio>
                            <input type="hidden" name="audio_data" id="audioData">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Images (Optional, max 5)</label>
                            <input type="file" class="form-control" name="images[]" accept="image/*" multiple>
                            <small class="text-muted">You can upload up to 5 images</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Report</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
    
    let mediaRecorder;
    let audioChunks = [];
    
    $('#recordBtn').on('click', function() {
        navigator.mediaDevices.getUserMedia({ audio: true })
            .then(stream => {
                mediaRecorder = new MediaRecorder(stream);
                mediaRecorder.start();
                
                $('#recordBtn').addClass('d-none');
                $('#stopBtn').removeClass('d-none');
                
                mediaRecorder.addEventListener('dataavailable', event => {
                    audioChunks.push(event.data);
                });
                
                mediaRecorder.addEventListener('stop', () => {
                    const audioBlob = new Blob(audioChunks, { type: 'audio/webm' });
                    const audioUrl = URL.createObjectURL(audioBlob);
                    const audio = document.getElementById('audioPlayback');
                    audio.src = audioUrl;
                    audio.classList.remove('d-none');
                    
                    // Convert to base64
                    const reader = new FileReader();
                    reader.readAsDataURL(audioBlob);
                    reader.onloadend = function() {
                        $('#audioData').val(reader.result);
                    };
                    
                    stream.getTracks().forEach(track => track.stop());
                });
            });
    });
    
    $('#stopBtn').on('click', function() {
        mediaRecorder.stop();
        $('#stopBtn').addClass('d-none');
        $('#recordBtn').removeClass('d-none');
    });
    
    $('#reportForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('action', 'create');
        
        $.ajax({
            url: '../ajax/property_reports.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    alert('Issue reported successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
            }
        });
    });
    </script>
</body>
</html>
