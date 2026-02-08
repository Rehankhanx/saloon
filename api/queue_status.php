<?php
require_once '../config/db.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache');

$data = [
    'serving' => [],
    'waiting' => [],
    'chairs' => [],
    'timestamp' => date('Y-m-d H:i:s')
];

// Get currently serving
$serving = $conn->query("
    SELECT b.*, c.chair_number, c.barber_name 
    FROM bookings b 
    LEFT JOIN chairs c ON b.chair_id = c.id 
    WHERE b.status = 'serving' 
    ORDER BY b.started_at ASC
");

while ($row = $serving->fetch_assoc()) {
    $startTime = strtotime($row['started_at']);
    $endTime = $startTime + ($row['service_duration'] * 60);
    $remainingMin = max(0, round(($endTime - time()) / 60));
    
    $data['serving'][] = [
        'ticket_no' => $row['ticket_no'],
        'customer_name' => $row['customer_name'],
        'service_name' => $row['service_name'],
        'service_duration' => $row['service_duration'],
        'chair_id' => $row['chair_id'],
        'chair_number' => $row['chair_number'],
        'barber_name' => $row['barber_name'],
        'started_at' => $row['started_at'],
        'remaining_min' => $remainingMin
    ];
}

// Get waiting queue with preferred barber info
$waiting = $conn->query("
    SELECT b.*, c.barber_name as preferred_barber 
    FROM bookings b 
    LEFT JOIN chairs c ON b.preferred_chair_id = c.id 
    WHERE b.status = 'waiting' AND DATE(b.created_at) = CURDATE() 
    ORDER BY b.id ASC 
    LIMIT 10
");

while ($row = $waiting->fetch_assoc()) {
    $data['waiting'][] = [
        'ticket_no' => $row['ticket_no'],
        'customer_name' => $row['customer_name'],
        'service_name' => $row['service_name'],
        'service_duration' => $row['service_duration'],
        'estimated_time' => date('g:i A', strtotime($row['estimated_time'])),
        'preferred_barber' => $row['preferred_barber'],
        'preferred_chair_id' => $row['preferred_chair_id']
    ];
}

// Get all active chairs with current booking info and waiting count
$chairs = $conn->query("
    SELECT c.*, b.ticket_no as current_ticket, b.customer_name as current_customer, b.service_name as current_service
    FROM chairs c 
    LEFT JOIN bookings b ON c.current_booking_id = b.id 
    WHERE c.is_active = 1 
    ORDER BY c.chair_number
");

while ($row = $chairs->fetch_assoc()) {
    // Count waiting customers for this specific barber
    $waitingCount = $conn->query("
        SELECT COUNT(*) as cnt FROM bookings 
        WHERE status = 'waiting' 
        AND preferred_chair_id = {$row['id']} 
        AND DATE(created_at) = CURDATE()
    ")->fetch_assoc()['cnt'];
    
    $data['chairs'][] = [
        'id' => $row['id'],
        'chair_number' => $row['chair_number'],
        'barber_name' => $row['barber_name'],
        'status' => $row['status'],
        'current_ticket' => $row['current_ticket'],
        'current_customer' => $row['current_customer'],
        'current_service' => $row['current_service'],
        'waiting_count' => $waitingCount
    ];
}

echo json_encode($data);
?>
