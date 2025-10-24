<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'create':
            // Check if tenant is logged in
            if (!isTenantLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
                exit;
            }
            
            $tenant_id = $_SESSION['tenant_id'];
            
            // Get tenant's property
            $stmt = $pdo->prepare("SELECT property_id FROM tenants WHERE id = ?");
            $stmt->execute([$tenant_id]);
            $tenant = $stmt->fetch();
            
            if (!$tenant) {
                echo json_encode(['success' => false, 'message' => 'Tenant not found']);
                exit;
            }
            
            $property_id = $tenant['property_id'];
            $issue_type = sanitize($_POST['issue_type']);
            $description = sanitize($_POST['description']);
            $priority = sanitize($_POST['priority'] ?? 'medium');
            
            // Handle audio upload (base64 or file)
            $audio_path = null;
            if (isset($_POST['audio_data']) && !empty($_POST['audio_data'])) {
                // Handle base64 audio
                $audio_data = $_POST['audio_data'];
                if (preg_match('/^data:audio\/(\w+);base64,/', $audio_data, $matches)) {
                    $audio_ext = $matches[1];
                    $audio_base64 = substr($audio_data, strpos($audio_data, ',') + 1);
                    $audio_binary = base64_decode($audio_base64);

                    $upload_dir = '../uploads/reports/audio/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }

                    $audio_filename = 'audio_' . time() . '_' . uniqid() . '.' . $audio_ext;
                    $audio_path = $upload_dir . $audio_filename;

                    if (file_put_contents($audio_path, $audio_binary)) {
                        $audio_path = 'uploads/reports/audio/' . $audio_filename;
                    } else {
                        $audio_path = null;
                    }
                }
            } elseif (isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
                // Handle file upload
                $upload_dir = '../uploads/reports/audio/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $audio_ext = pathinfo($_FILES['audio']['name'], PATHINFO_EXTENSION);
                $audio_filename = 'audio_' . time() . '_' . uniqid() . '.' . $audio_ext;
                $audio_path = $upload_dir . $audio_filename;

                if (!move_uploaded_file($_FILES['audio']['tmp_name'], $audio_path)) {
                    $audio_path = null;
                } else {
                    $audio_path = 'uploads/reports/audio/' . $audio_filename;
                }
            }
            
            // Insert report
            $stmt = $pdo->prepare("INSERT INTO property_reports (tenant_id, property_id, issue_type, description, audio_path, priority) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$tenant_id, $property_id, $issue_type, $description, $audio_path, $priority]);
            $report_id = $pdo->lastInsertId();
            
            // Handle image uploads
            if (isset($_FILES['images'])) {
                $upload_dir = '../uploads/reports/images/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $files = $_FILES['images'];
                $file_count = count($files['name']);
                
                for ($i = 0; $i < $file_count; $i++) {
                    if ($files['error'][$i] === UPLOAD_ERR_OK) {
                        $image_ext = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
                        $image_filename = 'img_' . time() . '_' . uniqid() . '.' . $image_ext;
                        $image_path = $upload_dir . $image_filename;
                        
                        if (move_uploaded_file($files['tmp_name'][$i], $image_path)) {
                            $stmt = $pdo->prepare("INSERT INTO report_images (report_id, image_path) VALUES (?, ?)");
                            $stmt->execute([$report_id, $image_path]);
                        }
                    }
                }
            }
            
            // Send SMS notification (placeholder - configure with your SMS provider)
            sendSMSNotification($report_id, $issue_type, $description);
            
            echo json_encode(['success' => true, 'message' => 'Report submitted successfully!', 'report_id' => $report_id]);
            break;
            
        case 'list':
            if (isTenantLoggedIn()) {
                // Tenant viewing their own reports
                $tenant_id = $_SESSION['tenant_id'];
                $stmt = $pdo->prepare("SELECT pr.*, p.title as property_title 
                                      FROM property_reports pr 
                                      JOIN properties p ON pr.property_id = p.id 
                                      WHERE pr.tenant_id = ? 
                                      ORDER BY pr.created_at DESC");
                $stmt->execute([$tenant_id]);
            } elseif (isLoggedIn()) {
                // Admin viewing all reports for their properties
                $user_id = $_SESSION['user_id'];
                $stmt = $pdo->prepare("SELECT pr.*, p.title as property_title, t.full_name as tenant_name, t.phone_number as tenant_phone 
                                      FROM property_reports pr 
                                      JOIN properties p ON pr.property_id = p.id 
                                      JOIN tenants t ON pr.tenant_id = t.id 
                                      WHERE p.user_id = ? 
                                      ORDER BY pr.created_at DESC");
                $stmt->execute([$user_id]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
                exit;
            }
            
            $reports = $stmt->fetchAll();
            
            // Get images for each report
            foreach ($reports as &$report) {
                $stmt = $pdo->prepare("SELECT image_path FROM report_images WHERE report_id = ?");
                $stmt->execute([$report['id']]);
                $report['images'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
            
            echo json_encode(['success' => true, 'data' => $reports]);
            break;
            
        case 'get':
            $id = (int)$_GET['id'];
            
            if (isTenantLoggedIn()) {
                $tenant_id = $_SESSION['tenant_id'];
                $stmt = $pdo->prepare("SELECT pr.*, p.title as property_title 
                                      FROM property_reports pr 
                                      JOIN properties p ON pr.property_id = p.id 
                                      WHERE pr.id = ? AND pr.tenant_id = ?");
                $stmt->execute([$id, $tenant_id]);
            } elseif (isLoggedIn()) {
                $user_id = $_SESSION['user_id'];
                $stmt = $pdo->prepare("SELECT pr.*, p.title as property_title, t.full_name as tenant_name, t.phone_number as tenant_phone 
                                      FROM property_reports pr 
                                      JOIN properties p ON pr.property_id = p.id 
                                      JOIN tenants t ON pr.tenant_id = t.id 
                                      WHERE pr.id = ? AND p.user_id = ?");
                $stmt->execute([$id, $user_id]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
                exit;
            }
            
            $report = $stmt->fetch();
            
            if ($report) {
                // Get images
                $stmt = $pdo->prepare("SELECT image_path FROM report_images WHERE report_id = ?");
                $stmt->execute([$id]);
                $report['images'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
                
                // Get status history
                $stmt = $pdo->prepare("SELECT * FROM report_status_history WHERE report_id = ? ORDER BY created_at DESC");
                $stmt->execute([$id]);
                $report['history'] = $stmt->fetchAll();
                
                echo json_encode(['success' => true, 'data' => $report]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Report not found']);
            }
            break;
            
        case 'update_status':
            // Admin only
            if (!isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
                exit;
            }
            
            $user_id = $_SESSION['user_id'];
            $id = (int)$_POST['id'];
            $status = sanitize($_POST['status']);
            $admin_notes = sanitize($_POST['admin_notes'] ?? '');
            
            // Verify report belongs to user's property
            $stmt = $pdo->prepare("SELECT pr.status FROM property_reports pr 
                                  JOIN properties p ON pr.property_id = p.id 
                                  WHERE pr.id = ? AND p.user_id = ?");
            $stmt->execute([$id, $user_id]);
            $report = $stmt->fetch();
            
            if (!$report) {
                echo json_encode(['success' => false, 'message' => 'Report not found']);
                exit;
            }
            
            $old_status = $report['status'];
            
            // Update report status
            $resolved_at = ($status === 'resolved' || $status === 'closed') ? date('Y-m-d H:i:s') : null;
            $resolved_by = ($status === 'resolved' || $status === 'closed') ? $user_id : null;
            
            $stmt = $pdo->prepare("UPDATE property_reports SET status = ?, admin_notes = ?, resolved_by = ?, resolved_at = ? WHERE id = ?");
            $stmt->execute([$status, $admin_notes, $resolved_by, $resolved_at, $id]);
            
            // Log status change
            $stmt = $pdo->prepare("INSERT INTO report_status_history (report_id, old_status, new_status, changed_by, notes) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id, $old_status, $status, $user_id, $admin_notes]);
            
            echo json_encode(['success' => true, 'message' => 'Report status updated successfully!']);
            break;
            
        case 'get_stats':
            // Admin only
            if (!isLoggedIn()) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
                exit;
            }
            
            $user_id = $_SESSION['user_id'];
            
            $stmt = $pdo->prepare("SELECT 
                                  COUNT(*) as total_reports,
                                  SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                                  SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                                  SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
                                  SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed
                                  FROM property_reports pr 
                                  JOIN properties p ON pr.property_id = p.id 
                                  WHERE p.user_id = ?");
            $stmt->execute([$user_id]);
            $stats = $stmt->fetch();
            
            echo json_encode(['success' => true, 'data' => $stats]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// SMS notification function (placeholder - configure with your SMS provider)
function sendSMSNotification($report_id, $issue_type, $description) {
    // TODO: Configure with your SMS provider (e.g., Africa's Talking, Twilio)
    // For Zambia, Africa's Talking is recommended
    
    // Example configuration (uncomment and configure):
    /*
    $sms_api_key = 'YOUR_API_KEY';
    $sms_username = 'YOUR_USERNAME';
    $admin_phone = '+260XXXXXXXXX'; // Replace with admin phone number
    
    $message = "New Property Issue Report #$report_id\n";
    $message .= "Type: " . ucfirst(str_replace('_', ' ', $issue_type)) . "\n";
    $message .= "Description: " . substr($description, 0, 100) . "...\n";
    $message .= "Login to view details.";
    
    // Send SMS using your provider's API
    // Example for Africa's Talking:
    // $url = 'https://api.africastalking.com/version1/messaging';
    // $data = [
    //     'username' => $sms_username,
    //     'to' => $admin_phone,
    //     'message' => $message
    // ];
    // 
    // $ch = curl_init($url);
    // curl_setopt($ch, CURLOPT_POST, 1);
    // curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    // curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // curl_setopt($ch, CURLOPT_HTTPHEADER, [
    //     'apiKey: ' . $sms_api_key,
    //     'Content-Type: application/x-www-form-urlencoded'
    // ]);
    // $response = curl_exec($ch);
    // curl_close($ch);
    */
    
    // For now, just log the notification
    error_log("SMS Notification: New report #$report_id - $issue_type");
}
?>
