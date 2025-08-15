<?php
require 'config.php';
session_start();

$doc_id = isset($_GET['doc_id']) ? (int)$_GET['doc_id'] : 0;
if (!$doc_id) {
    json_exit(['status'=>'error','message'=>'doc_id required']);
}

$stmt = $pdo->prepare("SELECT v.version_id, v.change_note, v.created_at, v.changed_by, u.username
                       FROM versions v
                       JOIN users u ON v.changed_by = u.user_id
                       WHERE v.doc_id = :doc_id
                       ORDER BY v.created_at DESC");
$stmt->execute([':doc_id'=>$doc_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

json_exit(['status'=>'success','data'=>$rows]);
