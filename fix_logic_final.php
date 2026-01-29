<?php
require_once 'config/database.php';

$conn = getDBConnection();
if (!$conn) {
    die("Connection failed");
}

echo "<h2>🛠️ Gas Cylinder Business Logic Fix (v5.0)</h2>";

// 1. Drop all possible triggers to clear any conflicts
$triggers_to_drop = [
    'after_delivery_insert',
    'after_delivery',
    'delivery_stock_trigger',
    'update_stock_after_delivery'
];

foreach ($triggers_to_drop as $t) {
    $conn->query("DROP TRIGGER IF EXISTS $t");
    echo "🗑️ Dropped trigger: $t (if existed)<br>";
}

// 2. Create the ROBUST trigger
$new_trigger = "
CREATE TRIGGER after_delivery_insert 
AFTER INSERT ON deliveries
FOR EACH ROW
BEGIN
    -- Trim and lower for safety
    SET @action = LOWER(TRIM(NEW.action_type));
    
    IF @action = 'delivery' THEN
        -- SEND (Delivery): Bottle leaves the shop
        -- Deduct from FILLED stock and TOTAL stock
        UPDATE stock_log 
        SET filled_stock = filled_stock - NEW.quantity,
            total_stock = total_stock - NEW.quantity
        WHERE cylinder_type = NEW.cylinder_type;
    ELSEIF @action = 'pickup' THEN
        -- RECEIVE (Pickup): Bottle enters the shop
        -- Add to EMPTY stock and TOTAL stock
        UPDATE stock_log 
        SET empty_stock = empty_stock + NEW.quantity,
            total_stock = total_stock + NEW.quantity
        WHERE cylinder_type = NEW.cylinder_type;
    END IF;
END";

if ($conn->query($new_trigger)) {
    echo "✅ Success: Robust Deliveries Trigger installed.<br>";
} else {
    echo "❌ Error installing trigger: " . $conn->error . "<br>";
}

// 3. Ensure Filling trigger is also robust
$conn->query("DROP TRIGGER IF EXISTS after_filling_insert");
$filling_trigger = "
CREATE TRIGGER after_filling_insert 
AFTER INSERT ON fillings
FOR EACH ROW
BEGIN
    -- Filling: Internal transfer. Empty -> Full. Total stays same.
    UPDATE stock_log 
    SET empty_stock = empty_stock - NEW.quantity_filled,
        filled_stock = filled_stock + NEW.quantity_filled
    WHERE cylinder_type = NEW.cylinder_type;
END";

if ($conn->query($filling_trigger)) {
    echo "✅ Success: Filling Trigger updated.<br>";
}

// 4. Final Data Integrity Check (Re-calculate Totals)
$conn->query("UPDATE stock_log SET total_stock = empty_stock + filled_stock");
echo "🎯 Updated: All stock totals re-calculated from current Empty/Filled counts.<br>";

$conn->close();
echo "<h3>Logic Fix Applied! Please Hard Refresh (Ctrl+Shift+R) your dashboard.</h3>";
?>
