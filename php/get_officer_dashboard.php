<?php
require_once 'config.php';
header('Content-Type: application/json');

// Check if user is logged in and is an officer
if (!isLoggedIn() || !isOfficer()) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Access denied. Officers only.'
    ]);
    exit;
}

try {
    $db = new Database();
    $conn = $db->connect();
    
    // Get statistics
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) as total_payments,
            SUM(CASE WHEN status = 'Verified' THEN 1 ELSE 0 END) as verified,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
        FROM payments
        WHERE YEAR(payment_date) = YEAR(CURDATE())
    ");
    $stmt->execute();
    $paymentStats = $stmt->fetch();
    
    // Get open requests count
    $stmt = $conn->prepare("
        SELECT COUNT(*) as open_requests
        FROM requests
        WHERE status IN ('Pending', 'In Progress')
    ");
    $stmt->execute();
    $requestStats = $stmt->fetch();
    
    $stats = array_merge($paymentStats, $requestStats);
    
    // Get pending payments for verification
    $stmt = $conn->prepare("
        SELECT 
            p.payment_id,
            p.amount_paid,
            p.payment_date,
            p.reference_number,
            p.payment_method,
            p.status,
            ft.fee_name,
            u.first_name,
            u.last_name,
            u.student_number,
            CONCAT(u.first_name, ' ', u.last_name) as student_name
        FROM payments p
        JOIN users u ON p.user_id = u.user_id
        JOIN fee_types ft ON p.fee_type_id = ft.fee_type_id
        WHERE p.status = 'Pending'
        ORDER BY p.payment_date DESC
        LIMIT 20
    ");
    $stmt->execute();
    $pendingPayments = $stmt->fetchAll();
    
    // Get all payments (for history)
    $stmt = $conn->prepare("
        SELECT 
            p.payment_id,
            p.amount_paid,
            p.payment_date,
            p.verification_date,
            p.status,
            ft.fee_name,
            u.student_number,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            CONCAT(vo.first_name, ' ', vo.last_name) as verified_by_name
        FROM payments p
        JOIN users u ON p.user_id = u.user_id
        JOIN fee_types ft ON p.fee_type_id = ft.fee_type_id
        LEFT JOIN officers o ON p.verified_by = o.officer_id
        LEFT JOIN users vo ON o.user_id = vo.user_id
        ORDER BY p.payment_date DESC
        LIMIT 50
    ");
    $stmt->execute();
    $allPayments = $stmt->fetchAll();
    
    // Get student requests
    $stmt = $conn->prepare("
        SELECT 
            r.request_id,
            r.request_type,
            r.details,
            r.status,
            r.created_at,
            r.updated_at,
            u.student_number,
            CONCAT(u.first_name, ' ', u.last_name) as student_name,
            u.email as student_email
        FROM requests r
        JOIN users u ON r.user_id = u.user_id
        ORDER BY 
            CASE 
                WHEN r.status = 'Pending' THEN 1
                WHEN r.status = 'In Progress' THEN 2
                ELSE 3
            END,
            r.created_at DESC
        LIMIT 50
    ");
    $stmt->execute();
    $requests = $stmt->fetchAll();
    
    // Get announcements
    $stmt = $conn->prepare("
        SELECT 
            a.announcement_id,
            a.title,
            a.content,
            a.post_date,
            a.event_date,
            a.is_pinned,
            a.is_active,
            CONCAT(u.first_name, ' ', u.last_name) as posted_by_name
        FROM announcements a
        JOIN officers o ON a.posted_by = o.officer_id
        JOIN users u ON o.user_id = u.user_id
        ORDER BY a.is_pinned DESC, a.post_date DESC
        LIMIT 20
    ");
    $stmt->execute();
    $announcements = $stmt->fetchAll();
    
    // Get events
    $stmt = $conn->prepare("
        SELECT 
            e.event_id,
            e.event_name,
            e.description,
            e.start_date,
            e.end_date,
            e.start_time,
            e.end_time,
            e.location,
            e.is_mandatory,
            CONCAT(u.first_name, ' ', u.last_name) as created_by_name,
            (SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.event_id) as attendance_count
        FROM events e
        JOIN officers o ON e.created_by = o.officer_id
        JOIN users u ON o.user_id = u.user_id
        ORDER BY e.start_date DESC
        LIMIT 20
    ");
    $stmt->execute();
    $events = $stmt->fetchAll();
    
    // Get recent activity log
    $stmt = $conn->prepare("
        SELECT 
            al.action,
            al.timestamp,
            CONCAT(u.first_name, ' ', u.last_name) as user_name,
            u.student_number
        FROM audit_log al
        JOIN users u ON al.user_id = u.user_id
        ORDER BY al.timestamp DESC
        LIMIT 30
    ");
    $stmt->execute();
    $activityLog = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'stats' => $stats,
            'pending_payments' => $pendingPayments,
            'all_payments' => $allPayments,
            'requests' => $requests,
            'announcements' => $announcements,
            'events' => $events,
            'activity_log' => $activityLog
        ]
    ]);
    
} catch(PDOException $e) {
    error_log('Officer dashboard error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while loading dashboard data'
    ]);
}
?>