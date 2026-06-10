<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../db/config.php';

$db = getDB();

$date   = isset($_GET['date'])   ? clean($_GET['date'])   : date('Y-m-d');
$status = isset($_GET['status']) ? clean($_GET['status']) : '';

$where = "WHERE t.trip_date = '$date'";
if ($status) $where .= " AND t.status = '$status'";

$result = $db->query("
    SELECT t.*,
           s.shift_name, s.shift_type, s.departure_time, s.arrival_time,
           b.bus_number, b.plate_number, b.capacity,
           r.route_name, r.start_point, r.end_point, r.stops,
           d.full_name as driver_name, d.staff_id as driver_staff_id,
           COUNT(a.id) as boarded_count
    FROM trips t
    LEFT JOIN shifts sh ON sh.id = t.shift_id
    LEFT JOIN shifts s  ON s.id  = t.shift_id
    LEFT JOIN buses b   ON b.id  = t.bus_id
    LEFT JOIN routes r  ON r.id  = s.route_id
    LEFT JOIN staff d   ON d.id  = t.driver_id
    LEFT JOIN attendance a ON a.trip_id = t.id AND a.status = 'present'
    $where
    GROUP BY t.id
    ORDER BY s.departure_time ASC
");

$trips = [];
while ($row = $result->fetch_assoc()) {
    $trips[] = $row;
}

jsonResponse(['success' => true, 'trips' => $trips, 'date' => $date]);
?>