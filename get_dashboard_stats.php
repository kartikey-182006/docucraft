<?php
require 'config.php';
session_start();

// Stats: pending approvals, docs today, active users
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM approvals WHERE status='pending'");
    $pendingApprovals = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM documents WHERE DATE(uploaded_at)=CURDATE()");
    $docsToday = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role != 'viewer'");
    $stmt->execute();
    $activeUsers = (int)$stmt->fetchColumn();

    json_exit([
        'status'=>'success',
        'pendingApprovals'=>$pendingApprovals,
        'documentsToday'=>$docsToday,
        'activeUsers'=>$activeUsers
    ]);
} catch (Exception $e) {
    json_exit(['status'=>'error','message'=>$e->getMessage()]);
}
