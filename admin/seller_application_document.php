<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/seller_application.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
if (!canAccess('view_sellers') || !ensureSellerApplicationsSchema($pdo)) {
    http_response_code(403);
    exit('Access denied.');
}

$applicationId = (int)($_GET['id'] ?? 0);
$documentType = (string)($_GET['type'] ?? '');
$allowedDocuments = ['gstin_document', 'pan_document', 'aadhaar_document'];
if ($applicationId < 1 || !in_array($documentType, $allowedDocuments, true)) {
    http_response_code(400);
    exit('Invalid document request.');
}

$statement = $pdo->prepare("SELECT {$documentType} FROM seller_registration_applications WHERE id = ?");
$statement->execute([$applicationId]);
$relativePath = (string)$statement->fetchColumn();
$filename = basename($relativePath);
$storageDirectory = realpath(dirname(__DIR__) . '/private_storage/seller_applications');
$filePath = $storageDirectory ? $storageDirectory . DIRECTORY_SEPARATOR . $filename : '';

if ($filename === '' || !is_file($filePath)) {
    http_response_code(404);
    exit('Document not found.');
}

$mimeTypes = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
$extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
header('Content-Type: ' . ($mimeTypes[$extension] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: inline; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
