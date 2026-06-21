<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dark_mode = $_POST['dark_mode'] ?? '0';
    $_SESSION['dark_mode'] = ($dark_mode === '1');
    
    // Also save to localStorage via JavaScript, but we set session for PHP pages
    echo json_encode(['success' => true, 'dark_mode' => $_SESSION['dark_mode']]);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>
