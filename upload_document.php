<?php
// upload_document.php - accepts CSV or a simple title upload
require 'config.php';
session_start();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    json_exit(['status'=>'error','message'=>'Not authenticated']);
}

$uploader = $_SESSION['user_id'];

// Handle file upload (CSV) or title
if (!empty($_FILES['csvFile']['tmp_name'])) {
    $tmp = $_FILES['csvFile']['tmp_name'];
    $origName = $_FILES['csvFile']['name'];
    $title = pathinfo($origName, PATHINFO_FILENAME);

    // Save one document row per CSV upload. We keep the CSV content as meta (optional).
    $csvContent = file_get_contents($tmp);
    $meta = json_encode(['filename'=>$origName,'csv_preview'=>substr($csvContent,0,2000)]);

    $stmt = $pdo->prepare("INSERT INTO documents (title, uploaded_by, meta) VALUES (:title, :uploader, :meta)");
    $stmt->execute([':title'=>$title, ':uploader'=>$uploader, ':meta'=>$meta]);
    $doc_id = $pdo->lastInsertId();

    // Create a default approval row (for demo): assign to manager(s)
    // For production you'd supply actual approver user_ids and step_order.
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE role='manager' LIMIT 1");
    $stmt->execute();
    $manager = $stmt->fetchColumn();
    if ($manager) {
        $pdo->prepare("INSERT INTO approvals (doc_id, user_id, step_order) VALUES (:doc, :user, 1)")
            ->execute([':doc'=>$doc_id, ':user'=>$manager]);
    }

    json_exit(['status'=>'success','message'=>'Uploaded CSV as document','doc_id'=>$doc_id]);
} else {
    $title = $_POST['title'] ?? '';
    if (!$title) json_exit(['status'=>'error','message'=>'No file or title provided']);

    $stmt = $pdo->prepare("INSERT INTO documents (title, uploaded_by) VALUES (:title, :uploader)");
    $stmt->execute([':title'=>$title, ':uploader'=>$uploader]);
    $doc_id = $pdo->lastInsertId();
    json_exit(['status'=>'success','doc_id'=>$doc_id]);
}
