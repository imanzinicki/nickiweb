<?php
/**
 * Past Papers Hub - Download Handler
 */

require_once 'includes/db.php';

// Get paper ID
$paper_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : 'track';

if (!$paper_id) {
    http_response_code(400);
    exit('Invalid paper ID');
}

// Get paper details
try {
    $stmt = $pdo->prepare("SELECT * FROM past_papers WHERE id = ?");
    $stmt->execute([$paper_id]);
    $paper = $stmt->fetch();
} catch(PDOException $e) {
    http_response_code(500);
    exit('Database error');
}

if (!$paper) {
    http_response_code(404);
    exit('Paper not found');
}

// Check if file exists
$file_path = 'uploads/' . $paper['file_path'];
if (!file_exists($file_path)) {
    http_response_code(404);
    exit('File not found');
}

if ($action === 'download') {
    // Increment download counter
    try {
        $stmt = $pdo->prepare("UPDATE past_papers SET downloads = downloads + 1 WHERE id = ?");
        $stmt->execute([$paper_id]);
    } catch(PDOException $e) {
        // Continue even if counter update fails
    }

    // Set headers for file download
    $filename = sanitize_filename($paper['title']) . '.pdf';

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: private');
    header('Pragma: private');
    header('Expires: 0');

    // Output file
    readfile($file_path);
    exit();
} else {
    // Just track the download request (for AJAX calls)
    http_response_code(200);
    echo json_encode(['status' => 'success', 'message' => 'Download tracked']);
    exit();
}

function sanitize_filename($filename) {
    // Remove or replace invalid characters
    $filename = preg_replace('/[^a-zA-Z0-9\-_\.]/', '_', $filename);
    $filename = preg_replace('/_+/', '_', $filename);
    $filename = trim($filename, '_');
    return $filename;
}
?>