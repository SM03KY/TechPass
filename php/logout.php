<?php
require_once 'config.php';

if (isLoggedIn()) {
    try {
        $db = new Database();
        $conn = $db->connect();
        
        // Log the logout
        $stmt = $conn->prepare("
            INSERT INTO audit_log (user_id, action, ip_address) 
            VALUES (:user_id, 'Logout', :ip)
        ");
        $stmt->execute([
            'user_id' => getCurrentUserId(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
    } catch(PDOException $e) {
        error_log('Logout log error: ' . $e->getMessage());
    }
}

// Destroy session
session_destroy();
header('Location: ../login_page.html');
exit;
?>