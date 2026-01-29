<?php
require_once 'config/database.php';

$conn = getDBConnection();
if (!$conn) {
    die("Connection failed");
}

echo "<h2>🚀 Gas Cylinder Ultimate Logic Fix (v6.1)</h2>";

// 1. Drop EVERYTHING related to triggers
$triggers = [
    'after_delivery_insert', 'after_delivery_update', 'after_delivery_delete',
    'after_filling_insert', 'after_filling_update', 'after_filling_delete'
];
foreach ($triggers as $t) {
    $conn->query("DROP TRIGGER IF EXISTS $t");
}
echo "🗑️ Cleared all old triggers.<br>";

// 2. Install Robust INSERT Trigger (Direct Store Inventory Model)
$conn->query("
CREATE TRIGGER after_delivery_insert 
AFTER INSERT ON deliveries
FOR EACH ROW
BEGIN
    IF NEW.action_type = 'Delivery' THEN
        -- SEND (Delivery): Dukan se bottle bahar gayi. Deduct from EMPTY and TOTAL.
        UPDATE stock_log 
        SET empty_stock = empty_stock - NEW.quantity,
            total_stock = total_stock - NEW.quantity
        WHERE cylinder_type = NEW.cylinder_type;
    ELSEIF NEW.action_type = 'Pickup' THEN
        -- RECEIVE (Pickup): Dukan mein bottle aayi. Add to EMPTY and TOTAL.
        UPDATE stock_log 
        SET empty_stock = empty_stock + NEW.quantity,
            total_stock = total_stock + NEW.quantity
        WHERE cylinder_type = NEW.cylinder_type;
    END IF;
END");

// 3. Install Robust UPDATE Trigger
$conn->query("
CREATE TRIGGER after_delivery_update 
AFTER UPDATE ON deliveries
FOR EACH ROW
BEGIN
    -- Undo old
    IF OLD.action_type = 'Delivery' THEN
        UPDATE stock_log SET empty_stock = empty_stock + OLD.quantity, total_stock = total_stock + OLD.quantity WHERE cylinder_type = OLD.cylinder_type;
    ELSE
        UPDATE stock_log SET empty_stock = empty_stock - OLD.quantity, total_stock = total_stock - OLD.quantity WHERE cylinder_type = OLD.cylinder_type;
    END IF;
    -- Apply new
    IF NEW.action_type = 'Delivery' THEN
        UPDATE stock_log SET empty_stock = empty_stock - NEW.quantity, total_stock = total_stock - NEW.quantity WHERE cylinder_type = NEW.cylinder_type;
    ELSE
        UPDATE stock_log SET empty_stock = empty_stock + NEW.quantity, total_stock = total_stock + NEW.quantity WHERE cylinder_type = NEW.cylinder_type;
    END IF;
END");

// 4. Install Robust DELETE Trigger
$conn->query("
CREATE TRIGGER after_delivery_delete 
AFTER DELETE ON deliveries
FOR EACH ROW
BEGIN
    IF OLD.action_type = 'Delivery' THEN
        UPDATE stock_log SET empty_stock = empty_stock + OLD.quantity, total_stock = total_stock + OLD.quantity WHERE cylinder_type = OLD.cylinder_type;
    ELSE
        UPDATE stock_log SET empty_stock = empty_stock - OLD.quantity, total_stock = total_stock - OLD.quantity WHERE cylinder_type = OLD.cylinder_type;
    END IF;
END");

echo "✅ Triggers updated for 'Delivery Deducts from Empty/Receive'.<br>";

// 5. Re-calculate entire stock log from history
echo "📊 Syncing stock data with history...<br>";
$conn->query("UPDATE stock_log SET empty_stock = 0, filled_stock = 0, total_stock = 0");

// Apply Receive (Pickup) -> + Empty, + Total
$conn->query("UPDATE stock_log s JOIN (SELECT cylinder_type, SUM(quantity) as qty FROM deliveries WHERE action_type='Pickup' GROUP BY cylinder_type) d ON s.cylinder_type = d.cylinder_type SET s.empty_stock = s.empty_stock + d.qty, s.total_stock = s.total_stock + d.qty");

// Apply Send (Delivery) -> - Empty, - Total (As requested by user)
$conn->query("UPDATE stock_log s JOIN (SELECT cylinder_type, SUM(quantity) as qty FROM deliveries WHERE action_type='Delivery' GROUP BY cylinder_type) d ON s.cylinder_type = d.cylinder_type SET s.empty_stock = s.empty_stock - d.qty, s.total_stock = s.total_stock - d.qty");

$conn->close();
echo "<h3>🏁 Final Logic Applied! SEND now subtracts from RECEIVE and TOTAL.</h3>";
?>
