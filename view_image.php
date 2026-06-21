<?php
session_start();

// Check authentication
if (!isset($_SESSION['logged_in'])) {
    http_response_code(403);
    echo 'Access denied. Please login.';
    exit;
}

require_once 'includes/db.php';

$type = $_GET['type'] ?? '';
$id = intval($_GET['id'] ?? 0);

if (!$id || !in_array($type, ['photo', 'signature'])) {
    http_response_code(400);
    echo 'Invalid request';
    exit;
}

// Get member image path
$stmt = $pdo->prepare("SELECT photo_path, signature_path, id as member_id FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    http_response_code(404);
    echo 'Member not found';
    exit;
}

// Check authorization
$imagePath = $type === 'photo' ? $member['photo_path'] : $member['signature_path'];

if (!$imagePath || !file_exists($imagePath)) {
    // Return default placeholder
    $placeholder = $type === 'photo' ? 'images/default-avatar.png' : 'images/default-signature.png';
    if (file_exists($placeholder)) {
        $imagePath = $placeholder;
    } else {
        http_response_code(404);
        echo 'Image not found';
        exit;
    }
}

// For members, only allow viewing their own images
if ($_SESSION['role'] === 'member') {
    // Get member_id from session
    $userStmt = $pdo->prepare("SELECT member_id FROM users WHERE id = ?");
    $userStmt->execute([$_SESSION['user_id']]);
    $user = $userStmt->fetch();
    
    if (!$user || $user['member_id'] != $id) {
        http_response_code(403);
        echo 'Access denied. You can only view your own images.';
        exit;
    }
}

// Serve the image
$mimeType = mime_content_type($imagePath);
header('Content-Type: ' . $mimeType);
header('Cache-Control: private, max-age=3600');
readfile($imagePath);
exit;
?>
