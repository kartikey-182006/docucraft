<?php
// login.php
require 'config.php';
session_start();

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    json_exit(['status'=>'error','message'=>'Email and password required']);
}

$stmt = $pdo->prepare("SELECT user_id, username, email, password, role FROM users WHERE email = :email LIMIT 1");
$stmt->execute([':email'=>$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    json_exit(['status'=>'error','message'=>'User not found']);
}

// verify password
if (!password_verify($password, $user['password'])) {
    json_exit(['status'=>'error','message'=>'Invalid credentials']);
}

// create session
$_SESSION['user_id'] = $user['user_id'];
$_SESSION['role'] = $user['role'];
$_SESSION['username'] = $user['username'];

json_exit(['status'=>'success','role'=>$user['role'],'username'=>$user['username']]);
