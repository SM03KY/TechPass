<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized'
    ]);
    exit;
}

try {
    $db = new Database();
    $conn = $db->connect();
    $userId = getCurrentUserId();
    
    // Get user's payment status
    $stmt = $conn->prepare("
        SELECT 
            ft.fee_type_id,
            ft.fee_name,
            ft.amount,
            ft.semester,
            ft.academic_year,
            COALESCE(SUM(p.amount_paid), 0) as paid,
            MAX(p.status) as payment_status,
            MAX(p.payment_date) as last_payment_date
        FROM fee_types ft
        LEFT JOIN payments p ON ft.fee_type_id = p.fee_type_id 
            AND p.user_id = :user_id 
            AND p.status IN ('Verified', 'Pending')
        WHERE ft.academic_year = '2024-2025'
        GROUP BY ft.fee_type_id, ft.fee_name, ft.amount, ft.semester, ft.academic_year
        ORDER BY ft.fee_type_id
    ");
    $stmt->execute(['user_id' => $userId]);
    $payments = $stmt->fetchAll();
    
    // Get upcoming events
    $stmt = $conn->prepare("
        SELECT 
            event_id,
            event_name,
            description,
            start_date,
            end_date,
            start_time,
            end_time,
            location,
            is_mandatory
        FROM events
        WHERE start_date >= CURDATE()
        ORDER BY start_date ASC, start_time ASC
        LIMIT 5
    ");
    $stmt->execute();
    $events = $stmt->fetchAll();
    
    // Get recent announcements
    $stmt = $conn->prepare("
        SELECT 
            announcement_id,
            title,
            content,
            post_date,
            event_date,
            is_pinned
        FROM announcements
        WHERE is_active = TRUE
        ORDER BY is_pinned DESC, post_date DESC
        LIMIT 5
    ");
    $stmt->execute();
    $announcements = $stmt->fetchAll();
    
    // Get user's pending requests
    $stmt = $conn->prepare("
        SELECT 
            request_id,
            request_type,
            details,
            status,
            created_at,
            updated_at
        FROM requests
        WHERE user_id = :user_id
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute(['user_id' => $userId]);
    $requests = $stmt->fetchAll();
    
    // Get user's attendance records
    $stmt = $conn->prepare("
        SELECT 
            a.attendance_id,
            e.event_name,
            e.start_date,
            a.time_in,
            a.status
        FROM attendance a
        JOIN events e ON a.event_id = e.event_id
        WHERE a.user_id = :user_id
        ORDER BY e.start_date DESC
        LIMIT 5
    ");
    $stmt->execute(['user_id' => $userId]);
    $attendance = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'payments' => $payments,
            'events' => $events,
            'announcements' => $announcements,
            'requests' => $requests,
            'attendance' => $attendance
        ]
    ]);
    
} catch(PDOException $e) {
    error_log('Dashboard error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while loading dashboard data'
    ]);
}
?>