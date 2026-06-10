<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../db/config.php';

$tripId = isset($_GET['trip_id']) ? (int)$_GET['trip_id'] : 0;

if (!$tripId) {
    jsonResponse(['success' => false, 'error' => 'Invalid trip ID'], 400);
}

$db = getDB();

$stmt = $db->prepare("
    SELECT a.scanned_at, a.status,
           s.full_name, s.staff_id, s.role, s.department
    FROM attendance a
    JOIN staff s ON s.id = a.staff_id
    WHERE a.trip_id = ?
    ORDER BY a.scanned_at ASC
");
$stmt->bind_param('i', $tripId);
$stmt->execute();
$result = $stmt->get_result();

$passengers = [];
while ($row = $result->fetch_assoc()) {
    $passengers[] = $row;
}
$stmt->close();

jsonResponse([
    'success'    => true,
    'trip_id'    => $tripId,
    'passengers' => $passengers,
    'count'      => count($passengers)
]);
?>