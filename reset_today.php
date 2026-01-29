<?php
require_once 'config/database.php';

$conn = getDBConnection();
if (!$conn) {
    die("Connection failed");
}

$today = date('Y-m-d');

echo "<h2>🧹 Resetting Today's Sales Data</h2>";

// This will delete records for today, and triggers will restore the stock
$sql = "DELETE FROM deliveries WHERE date = ? AND action_type = 'Delivery'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $today);

if ($stmt->execute()) {
    $count = $stmt->affected_rows;
    echo "✅ Success: $count delivery records for today have been deleted.<br>";
    echo "🔄 Stock has been automatically restored via database triggers.<br>";
} else {
    echo "❌ Error: " . $conn->error . "<br>";
}

$stmt->close();
$conn->close();

echo "<h3>Dashboard check karein, 'Sent Today' ab 0 ho gaya hoga.</h3>";
?>
