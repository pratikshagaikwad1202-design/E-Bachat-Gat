<?php
require_once 'includes/db.php';

$password = 'password';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Generated hash: " . $hash . "\n\n";

// Update admin
$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
$stmt->execute([$hash]);
echo "Admin password reset to: password\n";

// Update sakshi
$stmt2 = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'sakshi'");
$stmt2->execute([$hash]);
echo "Sakshi password reset to: password\n";

echo "\nDone! You can now login with:\n";
echo "Username: admin, Password: password\n";
echo "Username: sakshi, Password: password\n";
?>
