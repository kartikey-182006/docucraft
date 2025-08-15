<?php
// send_reset.php - simple reset link stub
require 'config.php';

$email = $_POST['email'] ?? '';
if (!$email) {
    json_exit(['status'=>'error','message'=>'Email required']);
}

$stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
$stmt->execute([':email'=>$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    // do not leak existence
    json_exit(['status'=>'success','message'=>'If that email exists, a reset link was sent.']);
}

// generate token (store in session or a token table; here we return a demo link)
$token = bin2hex(random_bytes(16));
$resetLink = sprintf('%s/reset_password.php?token=%s', (isset($_SERVER['HTTP_HOST']) ? 'http://'.$_SERVER['HTTP_HOST'] : ''), $token);

// NOTE: In production you must store $token with expiry tied to user_id and send email.
// We'll just return the link for demo/testing.
json_exit(['status'=>'success','message'=>'Reset link (demo).', 'reset_link'=>$resetLink]);
