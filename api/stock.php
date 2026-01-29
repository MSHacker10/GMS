<?php
require_once '../config/database.php';
requireAuth();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

if (!$conn) {
    sendError('Database connection failed', 500);
}

// GET - Fetch current stock
if ($method === 'GET') {
    $cylinder_type = $_GET['cylinder_type'] ?? null;
    
    if ($cylinder_type) {
        $stmt = $conn->prepare("SELECT * FROM stock_log WHERE cylinder_type = ?");
        $stmt->bind_param("s", $cylinder_type);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $stock = $result->fetch_assoc();
            sendSuccess($stock);
        } else {
            sendError('Cylinder type not found');
        }
        
        $stmt->close();
    } else {
        // Get all stock
        $result = $conn->query("SELECT * FROM stock_log ORDER BY FIELD(cylinder_type, 'Small', 'Medium', 'Large')");
        
        $stocks = [];
        while ($row = $result->fetch_assoc()) {
            $stocks[] = $row;
        }
        
        sendSuccess($stocks);
    }
}

// POST - Adjust stock manually
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $cylinder_type = $data['cylinder_type'] ?? '';
    $empty_stock = isset($data['empty_stock']) ? (int)$data['empty_stock'] : 0;
    $filled_stock = isset($data['filled_stock']) ? (int)$data['filled_stock'] : 0;
    
    if (empty($cylinder_type)) {
        sendError('Cylinder type is required');
    }
    
    $total_stock = $empty_stock + $filled_stock;
    
    $stmt = $conn->prepare("UPDATE stock_log SET empty_stock = ?, filled_stock = ?, total_stock = ? WHERE cylinder_type = ?");
    $stmt->bind_param("iiis", $empty_stock, $filled_stock, $total_stock, $cylinder_type);
    
    if ($stmt->execute()) {
        sendSuccess([], 'Stock adjusted successfully');
    } else {
        sendError('Failed to adjust stock: ' . $stmt->error, 500);
    }
    
    $stmt->close();
}
?>
