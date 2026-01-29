<?php
require_once 'config/database.php';

$conn = getDBConnection();
if (!$conn) {
    die("Connection failed");
}

echo "<h2>🔧 Gas Cylinder Logic v5.0 (Final Fix)</h2>";

// 1. Clear all old junk triggers
$triggers = [
    'after_delivery_insert', 'after_delivery', 'delivery_stock_trigger', 
    'update_stock_after_delivery', 'after_filling_insert'
];

foreach ($triggers as $t) {
    $conn->query("DROP TRIGGER IF EXISTS $t");
    echo "🗑️ Removed: $t<br>";
}

// 2. Install Clean Delivery Trigger (Send/Receive)
$deliver_trigger = "
CREATE TRIGGER after_delivery_insert 
AFTER INSERT ON deliveries
FOR EACH ROW
BEGIN
    IF NEW.action_type = 'Delivery' THEN
        -- SEND (Delivery): Dukan se bhari bottle bahar gayi
        UPDATE stock_log 
        SET filled_stock = filled_stock - NEW.quantity,
            total_stock = total_stock - NEW.quantity
        WHERE cylinder_type = NEW.cylinder_type;
    ELSEIF NEW.action_type = 'Pickup' THEN
        -- RECEIVE (Pickup): Dukan mein khali bottle aayi
        UPDATE stock_log 
        SET empty_stock = empty_stock + NEW.quantity,
            total_stock = total_stock + NEW.quantity
        WHERE cylinder_type = NEW.cylinder_type;
    END IF;
END";

// 3. Install Clean Filling Trigger (Conversion)
$filling_trigger = "
CREATE TRIGGER after_filling_insert 
AFTER INSERT ON fillings
FOR EACH ROW
BEGIN
    -- FILLING: Khali bottle bhari bottle mein badal gayi (Shop ke andar hi)
    UPDATE stock_log 
    SET empty_stock = empty_stock - NEW.quantity_filled,
        filled_stock = filled_stock + NEW.quantity_filled
    WHERE cylinder_type = NEW.cylinder_type;
END";

if ($conn->query($deliver_trigger) && $conn->query($filling_trigger)) {
    echo "<h3>✅ SUCCESS: Business Logic Re-installed Successfully.</h3>";
} else {
    echo "❌ ERROR: " . $conn->error . "<br>";
}

// 4. Reset Stock Data for Integrity
$conn->query("UPDATE stock_log SET total_stock = empty_stock + filled_stock");
echo "🎯 Updated: All stock totals re-calculated.<br>";

$conn->close();
echo "<h4>Flow Updated: Receive (adds to Total), Send (subtracts from Total).</h4>";
?>
