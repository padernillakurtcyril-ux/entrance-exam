<?php
require_once '../includes/auth.php';
requireAdmin();

$db     = getDB();
$action = $_GET['action'] ?? '';
$id     = (int)($_GET['id'] ?? 0);
$ref    = $_GET['ref'] ?? 'dashboard';

if ($id && in_array($action, ['approve','reject'])) {
    $status = $action === 'approve' ? 'approved' : 'rejected';
    $stmt = $db->prepare("UPDATE users SET status=? WHERE id=?");
    $stmt->bind_param('si', $status, $id);
    $stmt->execute();
}

header("Location: $ref.php");
exit;
