<?php
require_once '../config/database.php';
requireAuth();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'summary';
$conn = getDBConnection();

if (!$conn) {
    sendError('Database connection failed', 500);
}

// Dashboard Summary
if ($method === 'GET' && $action === 'summary') {
    $date_from = $_GET['date_from'] ?? date('Y-m-d');
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    
    // Get delivery stats
    $stmt = $conn->prepare("SELECT action_type, COUNT(*) as count, IFNULL(SUM(quantity), 0) as total_qty FROM deliveries WHERE date BETWEEN ? AND ? GROUP BY action_type");
    $stmt->bind_param("ss", $date_from, $date_to);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $delivery_count = 0;
    $delivery_qty = 0;
    $pickup_count = 0;
    $pickup_qty = 0;
    
    while ($row = $result->fetch_assoc()) {
        if ($row['action_type'] === 'Delivery') {
            $delivery_count = (int)$row['count'];
            $delivery_qty = (int)$row['total_qty'];
        } else {
            $pickup_count = (int)$row['count'];
            $pickup_qty = (int)$row['total_qty'];
        }
    }
    $stmt->close();
    
    // Get filling stats
    $stmt = $conn->prepare("SELECT COUNT(*) as count, IFNULL(SUM(quantity_filled), 0) as total_qty FROM fillings WHERE date BETWEEN ? AND ?");
    $stmt->bind_param("ss", $date_from, $date_to);
    $stmt->execute();
    $result = $stmt->get_result();
    $filling_stats = $result->fetch_assoc() ?: ['count' => 0, 'total_qty' => 0];
    $stmt->close();
    
    // Get payment stats
    $stmt = $conn->prepare("SELECT payment_status, COUNT(*) as count, IFNULL(SUM(amount), 0) as total_amount FROM payments WHERE date BETWEEN ? AND ? GROUP BY payment_status");
    $stmt->bind_param("ss", $date_from, $date_to);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $paid_count = 0;
    $paid_amount = 0;
    $pending_count = 0;
    $pending_amount = 0;
    
    while ($row = $result->fetch_assoc()) {
        if ($row['payment_status'] === 'Paid') {
            $paid_count = (int)$row['count'];
            $paid_amount = (float)$row['total_amount'];
        } else {
            $pending_count = (int)$row['count'];
            $pending_amount = (float)$row['total_amount'];
        }
    }
    // Get daily stats (Sent Today & Received Today)
    $today = date('Y-m-d');
    
    $stmt = $conn->prepare("SELECT IFNULL(SUM(quantity), 0) as sent_total FROM deliveries WHERE action_type = 'Delivery' AND date = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $sent_today = $stmt->get_result()->fetch_assoc()['sent_total'];
    $stmt->close();

    $stmt = $conn->prepare("SELECT IFNULL(SUM(quantity), 0) as received_total FROM deliveries WHERE action_type = 'Pickup' AND date = ?");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $received_today = $stmt->get_result()->fetch_assoc()['received_total'];
    $stmt->close();
    
    // Get recent activity (Joined with payments for status)
    $activity_sql = "
        SELECT 
            d.created_at, d.action_type, d.quantity, d.customer_name, d.cylinder_type,
            p.payment_status, p.amount as payment_amount
        FROM deliveries d
        LEFT JOIN payments p ON d.customer_name = p.customer_name AND d.date = p.date
        ORDER BY d.created_at DESC 
        LIMIT 15";
    $activity_result = $conn->query($activity_sql);
    $recent_activity = [];
    while ($row = $activity_result->fetch_assoc()) {
        $recent_activity[] = $row;
    }

    // Get current stock
    $stock_result = $conn->query("SELECT * FROM stock_log ORDER BY FIELD(cylinder_type, 'Small', 'Medium', 'Large')");
    $stock = [];
    $total_shop_stock = 0;
    if ($stock_result) {
        while ($row = $stock_result->fetch_assoc()) {
            $stock[] = $row;
            $total_shop_stock += (int)$row['total_stock'];
        }
    }
    
    sendSuccess([
        'deliveries' => [
            'sent_today' => (int)$sent_today
        ],
        'pickups' => [
            'received_today' => (int)$received_today
        ],
        'recent_activity' => $recent_activity,
        'total_shop_stock' => $total_shop_stock,
        'payments' => [
            'paid' => [
                'count' => $paid_count,
                'amount' => $paid_amount
            ],
            'pending' => [
                'count' => $pending_count,
                'amount' => $pending_amount
            ],
            'total_paid' => (float)$paid_amount,
            'total_paid_count' => (int)$paid_count
        ],
        'fillings' => [
            'count' => (int)$filling_stats['count'],
            'quantity' => (int)$filling_stats['total_qty']
        ],
        'stock' => $stock
    ]);
}

// Full History Report
if ($method === 'GET' && $action === 'history') {
    $date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    
    // 1. Get deliveries (Sent/Receive)
    $stmt = $conn->prepare("SELECT created_at, date, customer_name, action_type, quantity, cylinder_type, remarks FROM deliveries WHERE date BETWEEN ? AND ? ORDER BY created_at DESC");
    $stmt->bind_param("ss", $date_from, $date_to);
    $stmt->execute();
    $deliveries_res = $stmt->get_result();
    $history = [];
    while ($row = $deliveries_res->fetch_assoc()) {
        $history[] = [
            'timestamp' => $row['created_at'],
            'date' => $row['date'],
            'type' => $row['action_type'] === 'Delivery' ? 'Sent' : 'Receive',
            'customer' => $row['customer_name'],
            'details' => $row['cylinder_type'],
            'qty' => $row['quantity'],
            'amount' => '-',
            'remarks' => $row['remarks']
        ];
    }
    $stmt->close();

    // 2. Get payments
    $stmt = $conn->prepare("SELECT created_at, date, customer_name, amount, payment_type, payment_status, remarks FROM payments WHERE date BETWEEN ? AND ? ORDER BY created_at DESC");
    $stmt->bind_param("ss", $date_from, $date_to);
    $stmt->execute();
    $payments_res = $stmt->get_result();
    while ($row = $payments_res->fetch_assoc()) {
        $history[] = [
            'timestamp' => $row['created_at'],
            'date' => $row['date'],
            'type' => 'Payment',
            'customer' => $row['customer_name'],
            'details' => "{$row['payment_type']} ({$row['payment_status']})",
            'qty' => '-',
            'amount' => $row['amount'],
            'remarks' => $row['remarks']
        ];
    }
    $stmt->close();

    // Sort combined history by timestamp DESC
    usort($history, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });

    sendSuccess($history);
}

$conn->close();
sendError('Invalid request', 400);
?>
