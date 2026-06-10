<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'POST required'], 405);
}

require_once '../db/config.php';

$input    = json_decode(file_get_contents('php://input'), true);
$staffId  = clean($input['staff_id'] ?? '');
$tripId   = (int)($input['trip_id'] ?? 0);

if (!$staffId || !$tripId) {
    jsonResponse(['success' => false, 'error' => 'Missing staff_id or trip_id'], 400);
}

$db = getDB();

// Get staff
$stmt = $db->prepare("SELECT * FROM staff WHERE staff_id = ? AND status = 'active'");
$stmt->bind_param('s', $staffId);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$staff) {
    jsonResponse(['success' => false, 'error' => 'Staff not found or inactive'], 404);
}

// Get trip
$stmt = $db->prepare("SELECT * FROM trips WHERE id = ? AND status IN ('scheduled','ongoing')");
$stmt->bind_param('i', $tripId);
$stmt->execute();
$trip = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$trip) {
    jsonResponse(['success' => false, 'error' => 'Trip not found or not active'], 404);
}

// Check if already scanned
$stmt = $db->prepare("SELECT id FROM attendance WHERE trip_id = ? AND staff_id = ?");
$stmt->bind_param('ii', $tripId, $staff['id']);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing) {
    jsonResponse([
        'success'  => false,
        'error'    => 'Already scanned for this trip',
        'staff'    => $staff['full_name'],
        'staff_id' => $staffId
    ]);
}

// Record attendance
$stmt = $db->prepare("INSERT INTO attendance (trip_id, staff_id, status) VALUES (?, ?, 'present')");
$stmt->bind_param('ii', $tripId, $staff['id']);
$stmt->execute();
$stmt->close();

// Update trip to ongoing if scheduled
if ($trip['status'] === 'scheduled') {
    $db->query("UPDATE trips SET status = 'ongoing', started_at = NOW() WHERE id = $tripId");
}

jsonResponse([
    'success'    => true,
    'message'    => 'Scanned successfully!',
    'staff_name' => $staff['full_name'],
    'staff_id'   => $staffId,
    'role'       => $staff['role'],
    'trip_id'    => $tripId
]);
?>