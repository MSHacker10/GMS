<?php
require_once 'config/database.php';

$conn = getDBConnection();
if (!$conn) {
    die("Connection failed");
}

$queries = [
    "DROP TRIGGER IF EXISTS after_delivery_insert",
    "CREATE TRIGGER after_delivery_insert 
    AFTER INSERT ON deliveries
    FOR EACH ROW
    BEGIN
        IF NEW.action_type = 'Delivery' THEN
            -- Send: Decrease filled and total
            UPDATE stock_log 
            SET filled_stock = filled_stock - NEW.quantity,
                total_stock = total_stock - NEW.quantity
            WHERE cylinder_type = NEW.cylinder_type;
        ELSE
            -- Receive: Increase empty and total
            UPDATE stock_log 
            SET empty_stock = empty_stock + NEW.quantity,
                total_stock = total_stock + NEW.quantity
            WHERE cylinder_type = NEW.cylinder_type;
        END IF;
    END"
];

echo "<h3>Updating Stock Triggers (v4.0)...</h3>";
foreach ($queries as $q) {
    if ($conn->query($q)) {
        echo "✅ Success: " . substr($q, 0, 50) . "...<br>";
    } else {
        echo "❌ Error: " . $conn->error . "<br>";
    }
}

$conn->close();
echo "<h4>Done! Logistic logic updated. Total Stock now syncs with Send/Receive.</h4>";
?>
