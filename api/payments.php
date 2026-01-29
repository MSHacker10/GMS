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

// GET - Fetch all payments
if ($method === 'GET') {
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    $payment_status = $_GET['payment_status'] ?? null;
    $customer_name = $_GET['customer_name'] ?? null;
    
    $sql = "SELECT * FROM payments WHERE 1=1";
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
    
    if ($payment_status) {
        $sql .= " AND payment_status = ?";
        $params[] = $payment_status;
        $types .= "s";
    }
    
    if ($customer_name) {
        $sql .= " AND customer_name LIKE ?";
        $params[] = "%$customer_name%";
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
    
    $payments = [];
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }
    
    sendSuccess($payments);
}

// POST - Add new payment
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $date = $data['date'] ?? date('Y-m-d');
    $customer_name = $data['customer_name'] ?? '';
    $mobile = $data['mobile'] ?? null;
    $amount = $data['amount'] ?? 0;
    $payment_type = $data['payment_type'] ?? 'Cash';
    $payment_status = $data['payment_status'] ?? 'Paid';
    $remarks = $data['remarks'] ?? null;
    
    // Validation
    if (empty($customer_name) || $amount <= 0) {
        sendError('Customer name and amount are required');
    }
    
    if (!in_array($payment_type, ['Cash', 'Credit'])) {
        sendError('Invalid payment type');
    }
    
    if (!in_array($payment_status, ['Paid', 'Pending'])) {
        sendError('Invalid payment status');
    }
    
    $stmt = $conn->prepare("INSERT INTO payments (date, customer_name, mobile, amount, payment_type, payment_status, remarks) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssdsss", $date, $customer_name, $mobile, $amount, $payment_type, $payment_status, $remarks);
    
    if ($stmt->execute()) {
        sendSuccess(['id' => $conn->insert_id], 'Payment record added successfully');
    } else {
        sendError('Failed to add record: ' . $stmt->error, 500);
    }
    
    $stmt->close();
}

// PUT - Update payment record
if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'] ?? 0;
    if ($id <= 0) {
        sendError('Invalid ID');
    }

    $amount = $data['amount'] ?? 0;
    $payment_type = $data['payment_type'] ?? '';
    $payment_status = $data['payment_status'] ?? '';
    $remarks = $data['remarks'] ?? '';
    
    if ($amount < 0 || !in_array($payment_type, ['Cash', 'Credit']) || !in_array($payment_status, ['Paid', 'Pending'])) {
        sendError('Invalid data provided for update');
    }
    
    $stmt = $conn->prepare("UPDATE payments SET amount = ?, payment_type = ?, payment_status = ?, remarks = ? WHERE id = ?");
    $stmt->bind_param("dsssi", $amount, $payment_type, $payment_status, $remarks, $id);
    
    if ($stmt->execute()) {
        sendSuccess([], 'Payment updated successfully');
    } else {
        sendError('Failed to update payment record', 500);
    }
    
    $stmt->close();
}

// DELETE - Delete payment
if ($method === 'DELETE') {
    $id = $_GET['id'] ?? 0;
    
    if ($id <= 0) {
        sendError('Invalid ID');
    }
    
    $stmt = $conn->prepare("DELETE FROM payments WHERE id = ?");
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
