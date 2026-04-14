<?php
require_once 'config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Not authenticated',
        'redirect' => '../login_page.html'
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'user' => [
        'user_id' => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
        'student_number' => $_SESSION['student_number'],
        'email' => $_SESSION['email'],
        'year_level' => $_SESSION['year_level'],
        'program' => $_SESSION['program'],
        'is_officer' => $_SESSION['is_officer'] ?? false,
        'position' => $_SESSION['position'] ?? null
    ]
]);
?>