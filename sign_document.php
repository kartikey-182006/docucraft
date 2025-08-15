<?php
// sign_document.php - mark as signed and log in downloads as 'signed'
require 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    json_exit(['status'=>'error','message'=>'Not authenticated']);
}

$doc_id = isset($_POST['doc_id']) ? (int)$_POST['doc_id'] : 0;
if (!$doc_id) json_exit(['status'=>'error','message'=>'doc_id required']);

$user_id = $_SESSION['user_id'];
$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

try {
    $pdo->beginTransaction();

    // mark document signed
    $stmt = $pdo->prepare("UPDATE documents SET status='signed' WHERE doc_id = :doc");
    $stmt->execute([':doc'=>$doc_id]);

    // insert into downloads as action 'signed'
    $stmt = $pdo->prepare("INSERT INTO downloads (doc_id, user_id, action, ip_address, user_agent) VALUES (:doc, :user, 'signed', :ip, :ua)");
    $stmt->execute([':doc'=>$doc_id, ':user'=>$user_id, ':ip'=>$ip, ':ua'=>$ua]);

    // optional: add version note
    $stmt = $pdo->prepare("INSERT INTO versions (doc_id, changed_by, change_note) VALUES (:doc, :user, :note)");
    $stmt->execute([':doc'=>$doc_id, ':user'=>$user_id, ':note'=>'Document signed']);

    $pdo->commit();
    json_exit(['status'=>'success','message'=>'Document signed']);
} catch (Exception $e) {
    $pdo->rollBack();
    json_exit(['status'=>'error','message'=>$e->getMessage()]);
}
