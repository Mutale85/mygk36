<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../');
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Function to send SMS via Zamtel API
function sendSMS($phone, $message) {
    $apiKey = 'YOUR_API_KEY'; // Replace with actual API key
    $senderId = 'YOUR_SENDER_ID'; // Replace with actual sender ID

    $url = "https://bulksms.zamtel.co.zm/api/v2.1/action/send/api_key/{$apiKey}/contacts/" . urlencode($phone) . "/senderId/{$senderId}/message/" . urlencode($message);

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 10
        ]
    ]);

    $response = file_get_contents($url, false, $context);
    if ($response === FALSE) {
        error_log('SMS sending failed for phone: ' . $phone);
    } else {
        error_log('SMS sent successfully to: ' . $phone);
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $property_id = (int)$_POST['property_id'];
                $phone_number = sanitize($_POST['phone_number']);
                $full_name = sanitize($_POST['full_name']);
                $email = sanitize($_POST['email']);
                $address = sanitize($_POST['address']);
                $rent_amount = (float)$_POST['rent_amount'];
                $lease_start_date = $_POST['lease_start_date'];
                $lease_end_date = $_POST['lease_end_date'];
                $status = sanitize($_POST['status']);
                
                // Generate password
                $password = generatePassword();
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                try {
                    $stmt = $pdo->prepare("INSERT INTO tenants (property_id, phone_number, password, full_name, email, address, rent_amount, lease_start_date, lease_end_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$property_id, $phone_number, $hashed_password, $full_name, $email, $address, $rent_amount, $lease_start_date, $lease_end_date, $status]);
                    
                    // Update property status to occupied
                    $stmt = $pdo->prepare("UPDATE properties SET status = 'occupied' WHERE id = ? AND user_id = ?");
                    $stmt->execute([$property_id, $user_id]);

                    // Send SMS with login credentials
                    $smsMessage = "Welcome! Your login credentials: Phone: $phone_number, Password: $password. Login at: https://mygk360.com/tenant/login";
                    sendSMS($phone_number, $smsMessage);

                    $message = "Tenant added successfully! Login credentials: Phone: $phone_number, Password: $password";
                } catch (Exception $e) {
                    $error = 'Error adding tenant: ' . $e->getMessage();
                }
                break;
                
            case 'edit':
                $id = (int)$_POST['id'];
                $property_id = (int)$_POST['property_id'];
                $phone_number = sanitize($_POST['phone_number']);
                $full_name = sanitize($_POST['full_name']);
                $email = sanitize($_POST['email']);
                $address = sanitize($_POST['address']);
                $rent_amount = (float)$_POST['rent_amount'];
                $lease_start_date = $_POST['lease_start_date'];
                $lease_end_date = $_POST['lease_end_date'];
                $status = sanitize($_POST['status']);
                
                try {
                    $stmt = $pdo->prepare("UPDATE tenants SET property_id = ?, phone_number = ?, full_name = ?, email = ?, address = ?, rent_amount = ?, lease_start_date = ?, lease_end_date = ?, status = ? WHERE id = ?");
                    $stmt->execute([$property_id, $phone_number, $full_name, $email, $address, $rent_amount, $lease_start_date, $lease_end_date, $status, $id]);
                    $message = 'Tenant updated successfully!';
                } catch (Exception $e) {
                    $error = 'Error updating tenant: ' . $e->getMessage();
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                try {
                    // Get property ID before deleting
                    $stmt = $pdo->prepare("SELECT property_id FROM tenants WHERE id = ?");
                    $stmt->execute([$id]);
                    $tenant = $stmt->fetch();
                    
                    $stmt = $pdo->prepare("DELETE FROM tenants WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    // Update property status to available if no other tenants
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM tenants WHERE property_id = ? AND status = 'active'");
                    $stmt->execute([$tenant['property_id']]);
                    $result = $stmt->fetch();
                    
                    if ($result['count'] == 0) {
                        $stmt = $pdo->prepare("UPDATE properties SET status = 'available' WHERE id = ? AND user_id = ?");
                        $stmt->execute([$tenant['property_id'], $user_id]);
                    }
                    
                    $message = 'Tenant deleted successfully!';
                } catch (Exception $e) {
                    $error = 'Error deleting tenant: ' . $e->getMessage();
                }
                break;
                
            case 'reset_password':
                $id = (int)$_POST['id'];
                $new_password = generatePassword();
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                try {
                    $stmt = $pdo->prepare("UPDATE tenants SET password = ? WHERE id = ?");
                    $stmt->execute([$hashed_password, $id]);
                    $message = "Password reset successfully! New password: $new_password";
                } catch (Exception $e) {
                    $error = 'Error resetting password: ' . $e->getMessage();
                }
                break;
        }
    }
}

// Get properties for dropdown (exclude occupied properties)
$stmt = $pdo->prepare("SELECT * FROM properties WHERE user_id = ? AND status != 'occupied' ORDER BY title");
$stmt->execute([$user_id]);
$properties = $stmt->fetchAll();

// Get tenants with property information
$stmt = $pdo->prepare("SELECT t.*, p.title as property_title, p.address as property_address 
                      FROM tenants t 
                      JOIN properties p ON t.property_id = p.id 
                      WHERE p.user_id = ? 
                      ORDER BY t.created_at DESC");
$stmt->execute([$user_id]);
$tenants = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenants - Business Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../dist/css/main.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/js/intlTelInput.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/css/intlTelInput.css" rel="stylesheet">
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
                            <h2><i class="fas fa-users me-2"></i>Tenants Management</h2>
                            <p class="text-muted">Manage your property tenants</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTenantModal">
                            <i class="fas fa-plus me-2"></i>Add Tenant
                        </button>
                    </div>
                    
                    <!-- Messages -->
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Tenants Grid -->
                    <div class="row">
                        <?php if (empty($tenants)): ?>
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                    <h4 class="text-muted">No tenants found</h4>
                                    <p class="text-muted">Add your first tenant to get started</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($tenants as $tenant): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card tenant-card h-100">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <h5 class="card-title mb-0"><?php echo $tenant['full_name']; ?></h5>
                                                <span class="badge bg-<?php echo $tenant['status'] == 'active' ? 'success' : ($tenant['status'] == 'inactive' ? 'warning' : 'danger'); ?>">
                                                    <?php echo ucfirst($tenant['status']); ?>
                                                </span>
                                            </div>
                                            
                                            <p class="card-text">
                                                <i class="fas fa-phone me-2"></i><?php echo $tenant['phone_number']; ?><br>
                                                <i class="fas fa-home me-2"></i><?php echo $tenant['property_title']; ?><br>
                                                <i class="fas fa-money-bill-wave me-2"></i>ZMW <?php echo number_format($tenant['rent_amount'], 2); ?>/month
                                            </p>
                                            
                                            <?php if ($tenant['lease_start_date'] && $tenant['lease_end_date']): ?>
                                                <p class="card-text">
                                                    <small class="text-muted">
                                                        Lease: <?php echo date('M d, Y', strtotime($tenant['lease_start_date'])); ?> - 
                                                        <?php echo date('M d, Y', strtotime($tenant['lease_end_date'])); ?>
                                                    </small>
                                                </p>
                                            <?php endif; ?>
                                            
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    Added: <?php echo date('M d, Y', strtotime($tenant['created_at'])); ?>
                                                </small>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-info" onclick="viewTenant(<?php echo $tenant['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-outline-primary" onclick="editTenant(<?php echo $tenant['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-outline-warning" onclick="resetPassword(<?php echo $tenant['id']; ?>, '<?php echo htmlspecialchars($tenant['full_name']); ?>')">
                                                        <i class="fas fa-key"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger" onclick="deleteTenant(<?php echo $tenant['id']; ?>, '<?php echo htmlspecialchars($tenant['full_name']); ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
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
    
    <!-- Add Tenant Modal -->
    <div class="modal fade" id="addTenantModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Tenant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="addTenantForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="property_id" class="form-label">Property *</label>
                                <select class="form-select" id="property_id" name="property_id" required onchange="populateAddress()">
                                    <option value="">Select Property</option>
                                    <?php foreach ($properties as $property): ?>
                                        <option value="<?php echo $property['id']; ?>" data-address="<?php echo htmlspecialchars($property['address']); ?>"><?php echo $property['title']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone_number" class="form-label">Phone Number *</label>
                                <input type="tel" class="form-control" id="phone_number" name="phone_number" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="rent_amount" class="form-label">Rent Amount (ZMW)</label>
                                <input type="number" class="form-control" id="rent_amount" name="rent_amount" step="0.01" min="0">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="lease_start_date" class="form-label">Lease Start Date</label>
                                <input type="date" class="form-control" id="lease_start_date" name="lease_start_date">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="lease_end_date" class="form-label">Lease End Date</label>
                                <input type="date" class="form-control" id="lease_end_date" name="lease_end_date">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="terminated">Terminated</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Tenant</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Tenant Modal -->
    <div class="modal fade" id="editTenantModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Tenant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="editTenantForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <!-- Form fields will be populated by JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Tenant</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Delete Tenant Modal -->
    <div class="modal fade" id="deleteTenantModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Delete Tenant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="deleteTenantForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" id="delete_id">
                        <p>Are you sure you want to delete tenant "<span id="delete_name"></span>"?</p>
                        <p class="text-muted">This action cannot be undone.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Tenant</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-key me-2"></i>Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="resetPasswordForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="id" id="reset_id">
                        <p>Are you sure you want to reset the password for tenant "<span id="reset_name"></span>"?</p>
                        <p class="text-muted">A new password will be generated and displayed.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">Reset Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Tenant Modal -->
    <div class="modal fade" id="viewTenantModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-eye me-2"></i>Tenant Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewTenantContent">
                    <!-- Content loaded dynamically -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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

            // Initialize tel.js for phone input
            const phoneInput = document.getElementById('phone_number');
            if (phoneInput) {
                const telInput = window.intlTelInput(phoneInput, {
                    initialCountry: 'zm',
                    preferredCountries: ['zm', 'bw', 'zw'],
                    utilsScript: 'https://cdn.jsdelivr.net/npm/intl-tel-input@18.1.1/build/js/utils.js'
                });

                // Store the telInput instance for form submission
                phoneInput.telInput = telInput;
            }
        });

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }

        function editTenant(id) {
            // This would typically fetch tenant data via AJAX
            // For now, we'll just show the modal
            document.getElementById('edit_id').value = id;
            new bootstrap.Modal(document.getElementById('editTenantModal')).show();
        }
        
        function deleteTenant(id, name) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_name').textContent = name;
            new bootstrap.Modal(document.getElementById('deleteTenantModal')).show();
        }
        
        function resetPassword(id, name) {
            document.getElementById('reset_id').value = id;
            document.getElementById('reset_name').textContent = name;
            new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
        }
        
        function viewTenant(id) {
            // Fetch tenant data via AJAX
            fetch(`../ajax/tenants.php?action=get&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const tenant = data.data;
                        let html = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Tenant Information</h6>
                                    <table class="table table-sm">
                                        <tr><th>ID:</th><td>${tenant.id}</td></tr>
                                        <tr><th>Full Name:</th><td>${tenant.full_name}</td></tr>
                                        <tr><th>Phone:</th><td>${tenant.phone_number}</td></tr>
                                        <tr><th>Email:</th><td>${tenant.email || 'N/A'}</td></tr>
                                        <tr><th>Property:</th><td>${tenant.property_title}</td></tr>
                                        <tr><th>Address:</th><td>${tenant.property_address || 'N/A'}</td></tr>
                                        <tr><th>Rent Amount:</th><td>ZMW ${parseFloat(tenant.rent_amount).toLocaleString()}</td></tr>
                                        <tr><th>Status:</th><td><span class="badge bg-${tenant.status == 'active' ? 'success' : (tenant.status == 'inactive' ? 'warning' : 'danger')}">${tenant.status.toUpperCase()}</span></td></tr>
                                        <tr><th>Lease Start:</th><td>${tenant.lease_start_date || 'N/A'}</td></tr>
                                        <tr><th>Lease End:</th><td>${tenant.lease_end_date || 'N/A'}</td></tr>
                                        <tr><th>Created:</th><td>${new Date(tenant.created_at).toLocaleString()}</td></tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6>Login Credentials</h6>
                                    <p><strong>Phone:</strong> ${tenant.phone_number}</p>
                                    <p><strong>Password:</strong> <span id="password-display">Click to reveal</span></p>
                                    <button class="btn btn-sm btn-warning" onclick="revealPassword(${tenant.id})">
                                        <i class="fas fa-eye me-1"></i>Reveal Password (45s)
                                    </button>
                                </div>
                            </div>
                        `;

                        document.getElementById('viewTenantContent').innerHTML = html;
                        new bootstrap.Modal(document.getElementById('viewTenantModal')).show();
                    } else {
                        alert('Error loading tenant data: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error fetching tenant data:', error);
                    alert('Error loading tenant data');
                });
        }

        function revealPassword(id) {
            fetch(`../ajax/tenants.php?action=reset_password&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const passwordDisplay = document.getElementById('password-display');
                        passwordDisplay.textContent = data.password;

                        // Hide after 45 seconds
                        setTimeout(() => {
                            passwordDisplay.textContent = 'Click to reveal';
                        }, 45000);
                    } else {
                        alert('Error resetting password: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error resetting password');
                });
        }

        function populateAddress() {
            const propertySelect = document.getElementById('property_id');
            const addressField = document.getElementById('address');
            const selectedOption = propertySelect.options[propertySelect.selectedIndex];

            if (selectedOption.value) {
                addressField.value = selectedOption.getAttribute('data-address');
            } else {
                addressField.value = '';
            }
        }

        // Function to send SMS via Zamtel API
        function sendSMS(phone, message) {
            return fetch(`https://bulksms.zamtel.co.zm/api/v2.1/action/send/api_key/YOUR_API_KEY/contacts/${encodeURIComponent(phone)}/senderId/YOUR_SENDER_ID/message/${encodeURIComponent(message)}`, {
                method: 'GET'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('SMS sent successfully');
                } else {
                    console.error('SMS failed:', data.message);
                }
            })
            .catch(error => {
                console.error('Error sending SMS:', error);
            });
        }

        // Update phone number before form submission
        document.getElementById('addTenantForm').addEventListener('submit', function(e) {
            const phoneInput = document.getElementById('phone_number');
            if (phoneInput && phoneInput.telInput) {
                const fullPhone = phoneInput.telInput.getNumber();
                phoneInput.value = fullPhone;
            }
        });
    </script>
</body>
</html>
