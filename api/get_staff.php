<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../db/config.php';

$db = getDB();

$role   = isset($_GET['role'])   ? clean($_GET['role'])   : '';
$status = isset($_GET['status']) ? clean($_GET['status']) : 'active';

$where = "WHERE s.status = '$status'";
if ($role) $where .= " AND s.role = '$role'";

$result = $db->query("
    SELECT s.*, 
           GROUP_CONCAT(sh.shift_name SEPARATOR ', ') as shifts
    FROM staff s
    LEFT JOIN staff_shifts ss ON ss.staff_id = s.id
    LEFT JOIN shifts sh ON sh.id = ss.shift_id
    $where
    GROUP BY s.id
    ORDER BY s.role, s.full_name
");

$staff = [];
while ($row = $result->fetch_assoc()) {
    $staff[] = $row;
}

jsonResponse(['success' => true, 'staff' => $staff, 'count' => count($staff)]);
?>