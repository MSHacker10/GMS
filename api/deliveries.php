<?php
require_once '../config/database.php';
requireAuth();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

if (!$conn) {
    sendError('Database connection failed', 500);
}

// GET - Fetch all deliveries/pickups
if ($method === 'GET') {
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    $action_type = $_GET['action_type'] ?? null;
    
    $sql = "SELECT * FROM deliveries WHERE 1=1";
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
    
    if ($action_type) {
        $sql .= " AND action_type = ?";
        $params[] = $action_type;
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
    
    $deliveries = [];
    while ($row = $result->fetch_assoc()) {
        $deliveries[] = $row;
    }
    
    sendSuccess($deliveries);
}

// POST - Add new delivery/pickup
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $date = $data['date'] ?? date('Y-m-d');
    $customer_name = $data['customer_name'] ?? '';
    $mobile = $data['mobile'] ?? '';
    $cylinder_type = $data['cylinder_type'] ?? '';
    $quantity = $data['quantity'] ?? 0;
    $action_type = $data['action_type'] ?? '';
    $driver_name = $data['driver_name'] ?? null;
    $remarks = $data['remarks'] ?? null;
    
    // Validation
    if (empty($customer_name) || empty($mobile) || empty($cylinder_type) || $quantity <= 0 || empty($action_type)) {
        sendError('All required fields must be filled');
    }
    
    if (!in_array($cylinder_type, ['Small', 'Medium', 'Large'])) {
        sendError('Invalid cylinder type');
    }
    
    if (!in_array($action_type, ['Delivery', 'Pickup'])) {
        sendError('Invalid action type');
    }
    
    $stmt = $conn->prepare("INSERT INTO deliveries (date, customer_name, mobile, cylinder_type, quantity, action_type, driver_name, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssisss", $date, $customer_name, $mobile, $cylinder_type, $quantity, $action_type, $driver_name, $remarks);
    
    if ($stmt->execute()) {
        sendSuccess(['id' => $conn->insert_id], 'Record added successfully');
    } else {
        sendError('Failed to add record: ' . $stmt->error, 500);
    }
    
    $stmt->close();
}

// PUT - Update delivery/pickup record
if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'] ?? 0;
    if ($id <= 0) {
        sendError('Invalid ID');
    }

    $date = $data['date'] ?? date('Y-m-d');
    $customer_name = $data['customer_name'] ?? '';
    $mobile = $data['mobile'] ?? '';
    $cylinder_type = $data['cylinder_type'] ?? '';
    $quantity = $data['quantity'] ?? 0;
    $action_type = $data['action_type'] ?? '';
    $driver_name = $data['driver_name'] ?? null;
    $remarks = $data['remarks'] ?? null;

    if (empty($customer_name) || empty($mobile) || empty($cylinder_type) || $quantity <= 0 || empty($action_type)) {
        sendError('All required fields must be filled');
    }

    $stmt = $conn->prepare("UPDATE deliveries SET date = ?, customer_name = ?, mobile = ?, cylinder_type = ?, quantity = ?, action_type = ?, driver_name = ?, remarks = ? WHERE id = ?");
    $stmt->bind_param("ssssisssi", $date, $customer_name, $mobile, $cylinder_type, $quantity, $action_type, $driver_name, $remarks, $id);
    
    if ($stmt->execute()) {
        sendSuccess([], 'Record updated successfully');
    } else {
        sendError('Failed to update record: ' . $stmt->error, 500);
    }
    
    $stmt->close();
}

// DELETE - Delete delivery/pickup
if ($method === 'DELETE') {
    $id = $_GET['id'] ?? 0;
    
    if ($id <= 0) {
        sendError('Invalid ID');
    }
    
    $stmt = $conn->prepare("DELETE FROM deliveries WHERE id = ?");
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
