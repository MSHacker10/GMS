<?php
require_once '../config/database.php';
requireAuth();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

if (!$conn) {
    sendError('Database connection failed', 500);
}

if ($method === 'POST') {
    $conn->begin_transaction();

    try {
        // Delete all data except users
        $conn->query("DELETE FROM deliveries");
        $conn->query("DELETE FROM fillings");
        $conn->query("DELETE FROM payments");
        
        // Reset stock to zero
        $conn->query("UPDATE stock_log SET empty_stock = 0, filled_stock = 0, total_stock = 0");

        $conn->commit();
        sendSuccess([], 'All records have been successfully reset.');
    } catch (Exception $e) {
        $conn->rollback();
        sendError('Failed to reset database: ' . $e->getMessage(), 500);
    }
} else {
    sendError('Method not allowed', 405);
}

$conn->close();
?>
