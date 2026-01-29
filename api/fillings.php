<?php
require_once '../config/database.php';
requireAuth();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

if (!$conn) {
    sendError('Database connection failed', 500);
}

// GET - Fetch all filling records
if ($method === 'GET') {
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    $cylinder_type = $_GET['cylinder_type'] ?? null;
    
    $sql = "SELECT * FROM fillings WHERE 1=1";
    $params = [];
    $types = "";
    
    if ($date_from) {
        $sql .= " AND date >= ?";
        $params[] = $date_from;
        $types .= "s";
    }
    
    if ($date_to) {
        $sql .= " AND date <= ?";
        $params[] = $date_to;
        $types .= "s";
    }
    
    if ($cylinder_type) {
        $sql .= " AND cylinder_type = ?";
        $params[] = $cylinder_type;
        $types .= "s";
    }
    
    $sql .= " ORDER BY date DESC, id DESC LIMIT 100";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
    
    $fillings = [];
    while ($row = $result->fetch_assoc()) {
        $fillings[] = $row;
    }
    
    sendSuccess($fillings);
}

// POST - Add new filling record
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $date = $data['date'] ?? date('Y-m-d');
    $cylinder_type = $data['cylinder_type'] ?? '';
    $quantity_filled = $data['quantity_filled'] ?? 0;
    $gas_weight = $data['gas_weight'] ?? null;
    $operator_name = $data['operator_name'] ?? null;
    
    // Validation
    if (empty($cylinder_type) || $quantity_filled <= 0) {
        sendError('Cylinder type and quantity are required');
    }
    
    if (!in_array($cylinder_type, ['Small', 'Medium', 'Large'])) {
        sendError('Invalid cylinder type');
    }
    
    $stmt = $conn->prepare("INSERT INTO fillings (date, cylinder_type, quantity_filled, gas_weight, operator_name) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssids", $date, $cylinder_type, $quantity_filled, $gas_weight, $operator_name);
    
    if ($stmt->execute()) {
        sendSuccess(['id' => $conn->insert_id], 'Filling record added successfully');
    } else {
        sendError('Failed to add record: ' . $stmt->error, 500);
    }
    
    $stmt->close();
}

// PUT - Update filling record
if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'] ?? 0;
    if ($id <= 0) {
        sendError('Invalid ID');
    }

    $date = $data['date'] ?? date('Y-m-d');
    $cylinder_type = $data['cylinder_type'] ?? '';
    $quantity_filled = $data['quantity_filled'] ?? 0;
    $gas_weight = $data['gas_weight'] ?? null;
    $operator_name = $data['operator_name'] ?? null;

    if (empty($cylinder_type) || $quantity_filled <= 0) {
        sendError('Cylinder type and quantity are required');
    }

    $stmt = $conn->prepare("UPDATE fillings SET date = ?, cylinder_type = ?, quantity_filled = ?, gas_weight = ?, operator_name = ? WHERE id = ?");
    $stmt->bind_param("ssidsi", $date, $cylinder_type, $quantity_filled, $gas_weight, $operator_name, $id);
    
    if ($stmt->execute()) {
        sendSuccess([], 'Filling record updated successfully');
    } else {
        sendError('Failed to update record: ' . $stmt->error, 500);
    }
    
    $stmt->close();
}

// DELETE - Delete filling record
if ($method === 'DELETE') {
    $id = $_GET['id'] ?? 0;
    
    if ($id <= 0) {
        sendError('Invalid ID');
    }
    
    $stmt = $conn->prepare("DELETE FROM fillings WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        sendSuccess([], 'Record deleted successfully');
    } else {
        sendError('Failed to delete record', 500);
    }
    
    $stmt->close();
}

$conn->close();
sendError('Invalid request method', 400);
?>
