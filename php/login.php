<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$position = trim($_POST['position'] ?? '');
$studentNumber = trim($_POST['student_number'] ?? '');
$password = $_POST['password'] ?? '';

// Validate input
if (empty($studentNumber) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please fill in all required fields'
    ]);
    exit;
}

try {
    $db = new Database();
    $conn = $db->connect();
    
    // Check if user exists
    $stmt = $conn->prepare("
        SELECT * FROM users 
        WHERE student_number = :student_number 
        AND status = 'Active'
    ");
    $stmt->execute(['student_number' => $studentNumber]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid student number or password'
        ]);
        exit;
    }
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid student number or password'
        ]);
        exit;
    }
    
    // Check if logging in as officer
    $isOfficer = false;
    $officerData = null;
    
    if (!empty($position)) {
        $stmt = $conn->prepare("
            SELECT * FROM officers 
            WHERE user_id = :user_id 
            AND position = :position 
            AND is_active = TRUE
        ");
        $stmt->execute([
            'user_id' => $user['user_id'],
            'position' => $position
        ]);
        $officerData = $stmt->fetch();
        
        if (!$officerData) {
            echo json_encode([
                'success' => false,
                'message' => 'You are not authorized for the selected position'
            ]);
            exit;
        }
        
        $isOfficer = true;
    }
    
    // Log the login
    $stmt = $conn->prepare("
        INSERT INTO audit_log (user_id, action, ip_address) 
        VALUES (:user_id, :action, :ip)
    ");
    $stmt->execute([
        'user_id' => $user['user_id'],
        'action' => $isOfficer ? "Officer Login - {$position}" : "Student Login",
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    ]);
    
    // Set session variables
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['student_number'] = $user['student_number'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['year_level'] = $user['year_level'];
    $_SESSION['program'] = $user['program'];
    $_SESSION['is_officer'] = $isOfficer;
    
    if ($isOfficer) {
        $_SESSION['officer_id'] = $officerData['officer_id'];
        $_SESSION['position'] = $officerData['position'];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful! Redirecting...',
        'redirect' => $isOfficer ? 'officer/dashboard.html' : 'student/dashboard.html',
        'user' => [
            'name' => $_SESSION['full_name'],
            'student_number' => $user['student_number'],
            'is_officer' => $isOfficer,
            'position' => $isOfficer ? $position : null
        ]
    ]);
    
} catch(PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again later.'
    ]);
}
?>