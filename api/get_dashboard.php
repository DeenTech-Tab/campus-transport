<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../db/config.php';

$db   = getDB();
$date = date('Y-m-d');

// Total staff by role
$roleResult = $db->query("
    SELECT role, COUNT(*) as count 
    FROM staff WHERE status = 'active' 
    GROUP BY role
");
$staffByRole = [];
while ($row = $roleResult->fetch_assoc()) {
    $staffByRole[$row['role']] = (int)$row['count'];
}

// Today's trips
$tripsResult = $db->query("
    SELECT t.*, s.shift_name, s.shift_type, s.departure_time,
           b.bus_number, r.route_name,
           d.full_name as driver_name,
           COUNT(a.id) as boarded
    FROM trips t
    LEFT JOIN shifts s ON s.id = t.shift_id
    LEFT JOIN buses b  ON b.id = t.bus_id
    LEFT JOIN routes r ON r.id = s.route_id
    LEFT JOIN staff d  ON d.id = t.driver_id
    LEFT JOIN attendance a ON a.trip_id = t.id AND a.status = 'present'
    WHERE t.trip_date = '$date'
    GROUP BY t.id
    ORDER BY s.departure_time ASC
");
$todayTrips = [];
while ($row = $tripsResult->fetch_assoc()) {
    $todayTrips[] = $row;
}

// Today's attendance stats
$attResult = $db->query("
    SELECT 
        COUNT(DISTINCT a.staff_id) as present_today,
        COUNT(DISTINCT ss.staff_id) as total_assigned
    FROM staff_shifts ss
    LEFT JOIN trips t ON t.shift_id = ss.shift_id AND t.trip_date = '$date'
    LEFT JOIN attendance a ON a.trip_id = t.id AND a.staff_id = ss.staff_id
");
$attStats = $attResult->fetch_assoc();

// Recent scans
$scanResult = $db->query("
    SELECT a.scanned_at, s.full_name, s.staff_id, s.role,
           sh.shift_name, b.bus_number
    FROM attendance a
    JOIN staff s  ON s.id  = a.staff_id
    JOIN trips t  ON t.id  = a.trip_id
    JOIN shifts sh ON sh.id = t.shift_id
    JOIN buses b  ON b.id  = t.bus_id
    WHERE DATE(a.scanned_at) = '$date'
    ORDER BY a.scanned_at DESC
    LIMIT 10
");
$recentScans = [];
while ($row = $scanResult->fetch_assoc()) {
    $recentScans[] = $row;
}

// Bus status
$busResult = $db->query("
    SELECT b.*, d.full_name as driver_name,
           r.route_name,
           COUNT(DISTINCT a.staff_id) as onboard
    FROM buses b
    LEFT JOIN staff d ON d.id = b.driver_id
    LEFT JOIN routes r ON r.bus_id = b.id
    LEFT JOIN trips t ON t.bus_id = b.id AND t.trip_date = '$date' AND t.status = 'ongoing'
    LEFT JOIN attendance a ON a.trip_id = t.id AND a.status = 'present'
    WHERE b.status = 'active'
    GROUP BY b.id
");
$buses = [];
while ($row = $busResult->fetch_assoc()) {
    $buses[] = $row;
}

jsonResponse([
    'success'       => true,
    'date'          => $date,
    'staff_by_role' => $staffByRole,
    'today_trips'   => $todayTrips,
    'attendance'    => $attStats,
    'recent_scans'  => $recentScans,
    'buses'         => $buses,
    'total_staff'   => array_sum($staffByRole)
]);
?>