<?php
require_once 'config/database.php';
$conn = getDBConnection();

echo "<h2>🔍 Diagnostic Data check</h2>";

echo "<h3>1. Stock Log Table</h3>";
$res = $conn->query("SELECT * FROM stock_log");
echo "<table border='1'><tr><th>Type</th><th>Empty</th><th>Filled</th><th>Total</th></tr>";
while($row = $res->fetch_assoc()) {
    echo "<tr><td>{$row['cylinder_type']}</td><td>{$row['empty_stock']}</td><td>{$row['filled_stock']}</td><td>{$row['total_stock']}</td></tr>";
}
echo "</table>";

echo "<h3>2. Recent Deliveries (Last 10)</h3>";
$res = $conn->query("SELECT * FROM deliveries ORDER BY id DESC LIMIT 10");
echo "<table border='1'><tr><th>ID</th><th>Date</th><th>Customer</th><th>Action</th><th>Qty</th><th>Cylinder</th></tr>";
while($row = $res->fetch_assoc()) {
    echo "<tr><td>{$row['id']}</td><td>{$row['date']}</td><td>{$row['customer_name']}</td><td>{$row['action_type']}</td><td>{$row['quantity']}</td><td>{$row['cylinder_type']}</td></tr>";
}
echo "</table>";

echo "<h3>3. Active Triggers Check</h3>";
$res = $conn->query("SHOW TRIGGERS");
while($row = $res->fetch_assoc()) {
    echo "<b>Trigger:</b> {$row['Trigger']} | <b>Event:</b> {$row['Event']} | <b>Table:</b> {$row['Table']} <br>";
}

$conn->close();
?>
