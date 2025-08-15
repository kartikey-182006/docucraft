<?php
require 'config.php';
session_start();

// Optional filter via GET ?filter=pending
$filter = $_GET['filter'] ?? 'pending';

$sql = "SELECT a.approval_id, a.doc_id, d.title, a.user_id as approver_id, u.username as approver_name, a.status, a.approved_at, d.uploaded_by
        FROM approvals a
        JOIN documents d ON a.doc_id = d.doc_id
        JOIN users u ON a.user_id = u.user_id";

if ($filter === 'pending') {
    $sql .= " WHERE a.status = 'pending'";
} elseif ($filter === 'approved') {
    $sql .= " WHERE a.status = 'approved'";
} elseif ($filter === 'rejected') {
    $sql .= " WHERE a.status = 'rejected'";
}

$sql .= " ORDER BY a.approval_id DESC LIMIT 500";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

json_exit(['status'=>'success','data'=>$rows]);
