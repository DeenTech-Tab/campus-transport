<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

require_once '../db/config.php';

$input  = json_decode(file_get_contents('php://input'), true);
$tripId = (int)($input['trip_id'] ?? 0);
$status = clean($input['status'] ?? '');

$allowed = ['scheduled', 'ongoing', 'completed', 'cancelled'];
if (!$tripId || !in_array($status, $allowed)) {
    jsonResponse(['success' => false, 'error' => 'Invalid data'], 400);
}

$db = getDB();

$extra = '';
if ($status === 'ongoing')   $extra = ", started_at = NOW()";
if ($status === 'completed') $extra = ", ended_at = NOW()";

$db->query("UPDATE trips SET status = '$status' $extra WHERE id = $tripId");

jsonResponse(['success' => true, 'message' => "Trip #$tripId updated to $status"]);
?>