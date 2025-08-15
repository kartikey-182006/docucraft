<?php
// update_status.php - Update approval/document status using doc_id or docName
require 'config.php';
session_start();

// Read incoming JSON
$input = json_decode(file_get_contents('php://input'), true);
$docId   = isset($input['doc_id']) ? (int)$input['doc_id'] : 0;
$docName = isset($input['docName']) ? trim($input['docName']) : '';
$status  = isset($input['status']) ? trim(strtolower($input['status'])) : '';

if (!$docId && !$docName) {
    json_exit(['status' => 'error', 'message' => 'Either doc_id or docName is required']);
}

if (!in_array($status, ['pending','approved','rejected','signed'])) {
    json_exit(['status' => 'error', 'message' => 'Invalid status']);
}

try {
    // If no doc_id provided, try to find it from docName
    if (!$docId && $docName) {
        $stmt = $pdo->prepare("SELECT doc_id FROM documents WHERE title = :title LIMIT 1");
        $stmt->execute([':title' => $docName]);
        $docId = (int)$stmt->fetchColumn();
        if (!$docId) {
            json_exit(['status' => 'error', 'message' => 'Document not found by name']);
        }
    }

    // Update documents.status
    $stmt = $pdo->prepare("UPDATE documents SET status = :status WHERE doc_id = :doc");
    $stmt->execute([':status' => $status, ':doc' => $docId]);

    // Update approvals table for latest pending entry (if relevant)
    if (in_array($status, ['approved','rejected'])) {
        $stmt = $pdo->prepare("
            UPDATE approvals 
            SET status = :status, approved_at = NOW() 
            WHERE doc_id = :doc AND status = 'pending'
            ORDER BY approval_id ASC 
            LIMIT 1
        ");
        $stmt->execute([':status' => $status, ':doc' => $docId]);
    }

    json_exit(['status' => 'success', 'message' => 'Status updated', 'doc_id' => $docId]);
} catch (Exception $e) {
    json_exit(['status' => 'error', 'message' => $e->getMessage()]);
}
