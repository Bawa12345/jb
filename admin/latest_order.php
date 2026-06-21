<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../includes/db.php';

// Return the latest order ID so the frontend can detect new orders
$latest = $pdo->query("SELECT id, customer_name, total_amount, created_at FROM orders ORDER BY id DESC LIMIT 1")->fetch();
header('Content-Type: application/json');
echo json_encode($latest ?: ['id' => 0]);
