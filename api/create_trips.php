<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

require_once '../db/config.php';

$db   = getDB();
$date = date('Y-m-d');

// Check if trips already exist for today
$existing = $db->query("SELECT COUNT(*) as cnt FROM trips WHERE trip_date = '$date'");
$row      = $existing->fetch_assoc();

if ($row['cnt'] > 0) {
    jsonResponse(['success' => false, 'error' => "Trips already created for today ($date)"]);
}

// Get all shifts with their bus and driver
$shifts = $db->query("
    SELECT s.*, r.bus_id, b.driver_id
    FROM shifts s
    LEFT JOIN routes r ON r.id = s.route_id
    LEFT JOIN buses b  ON b.id = r.bus_id
    WHERE b.id IS NOT NULL AND b.driver_id IS NOT NULL
");

$created = 0;
while ($shift = $shifts->fetch_assoc()) {
    $stmt = $db->prepare("
        INSERT INTO trips (shift_id, bus_id, driver_id, trip_date, status)
        VALUES (?, ?, ?, ?, 'scheduled')
    ");
    $stmt->bind_param('iiis', $shift['id'], $shift['bus_id'], $shift['driver_id'], $date);
    $stmt->execute();
    $stmt->close();
    $created++;
}

jsonResponse(['success' => true, 'created' => $created, 'date' => $date]);
?>