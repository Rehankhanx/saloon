<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'salon_system');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

// Check connection
if ($conn->connect_error) {
    if (strpos($_SERVER['PHP_SELF'], 'setup.php') === false) {
        header("Location: setup.php");
        exit();
    }
}

// Select database if exists
if ($conn && !$conn->connect_error) {
    if (!$conn->select_db(DB_NAME)) {
        if (strpos($_SERVER['PHP_SELF'], 'setup.php') === false) {
            header("Location: setup.php");
            exit();
        }
    } else {
        $conn->set_charset("utf8mb4");
    }
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function sanitize($data) {
    global $conn;
    return $conn->real_escape_string(htmlspecialchars(trim($data)));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isCustomer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'customer';
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isStaff() {
    return isset($_SESSION['role']) && ($_SESSION['role'] === 'staff' || $_SESSION['role'] === 'admin');
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function getSettings() {
    global $conn;
    $result = $conn->query("SELECT * FROM settings LIMIT 1");
    return $result ? $result->fetch_assoc() : null;
}

function formatCurrency($amount) {
    $settings = getSettings();
    $currency = $settings['currency'] ?? 'PKR';
    return $currency . ' ' . number_format($amount, 0);
}

/**
 * SMART TIME CALCULATION PER BARBER
 * 
 * Each barber has their own independent queue.
 * Time is calculated based on:
 * 1. If barber is currently busy: when will they finish current service
 * 2. How many customers are waiting specifically for this barber
 * 3. Each waiting customer's service duration
 * 
 * If customer selects "Any barber" - find the earliest available barber
 */
function calculateEstimatedTime($serviceDuration, $preferredChairId = null) {
    global $conn;
    
    $now = time();
    $currentTime = date('Y-m-d H:i:s');
    
    // If specific barber is selected
    if ($preferredChairId) {
        return calculateTimeForSpecificBarber($preferredChairId, $serviceDuration, $now);
    }
    
    // If "Any barber" selected - find the earliest available
    return calculateTimeForAnyBarber($serviceDuration, $now);
}

/**
 * Calculate time for a specific barber
 */
function calculateTimeForSpecificBarber($chairId, $serviceDuration, $now) {
    global $conn;
    
    // Get chair info
    $chairResult = $conn->query("SELECT * FROM chairs WHERE id = $chairId AND is_active = 1");
    if ($chairResult->num_rows == 0) {
        return ['time' => date('Y-m-d H:i:s', strtotime("+60 minutes")), 'chair_id' => null, 'chair_name' => null];
    }
    $chair = $chairResult->fetch_assoc();
    
    // Start with current time
    $availableTime = $now;
    
    // If chair is busy, calculate when current service will finish
    if ($chair['status'] === 'busy' && $chair['current_booking_id']) {
        $bookingResult = $conn->query("SELECT started_at, service_duration FROM bookings WHERE id = " . $chair['current_booking_id']);
        if ($bookingResult->num_rows > 0) {
            $currentBooking = $bookingResult->fetch_assoc();
            $startedAt = strtotime($currentBooking['started_at']);
            $duration = (int)$currentBooking['service_duration'];
            $finishTime = $startedAt + ($duration * 60);
            
            if ($finishTime > $now) {
                $availableTime = $finishTime;
            }
        }
    }
    
    // Now add time for all WAITING customers who also prefer this barber
    $waitingResult = $conn->query("
        SELECT service_duration FROM bookings 
        WHERE status = 'waiting' 
        AND preferred_chair_id = $chairId 
        AND DATE(created_at) = CURDATE()
        ORDER BY id ASC
    ");
    
    while ($waiting = $waitingResult->fetch_assoc()) {
        $availableTime += ($waiting['service_duration'] * 60);
    }
    
    return [
        'time' => date('Y-m-d H:i:s', $availableTime),
        'chair_id' => $chairId,
        'chair_name' => $chair['barber_name']
    ];
}

/**
 * Calculate time for any available barber (find earliest)
 */
function calculateTimeForAnyBarber($serviceDuration, $now) {
    global $conn;
    
    // Get all active chairs
    $chairsResult = $conn->query("SELECT * FROM chairs WHERE is_active = 1 ORDER BY chair_number");
    
    $earliestTime = PHP_INT_MAX;
    $bestChairId = null;
    $bestChairName = null;
    
    while ($chair = $chairsResult->fetch_assoc()) {
        $chairId = $chair['id'];
        $availableTime = $now;
        
        // If chair is busy, calculate finish time
        if ($chair['status'] === 'busy' && $chair['current_booking_id']) {
            $bookingResult = $conn->query("SELECT started_at, service_duration FROM bookings WHERE id = " . $chair['current_booking_id']);
            if ($bookingResult->num_rows > 0) {
                $currentBooking = $bookingResult->fetch_assoc();
                $startedAt = strtotime($currentBooking['started_at']);
                $duration = (int)$currentBooking['service_duration'];
                $finishTime = $startedAt + ($duration * 60);
                
                if ($finishTime > $now) {
                    $availableTime = $finishTime;
                }
            }
        }
        
        // Add time for waiting customers who prefer this specific barber
        $waitingResult = $conn->query("
            SELECT service_duration FROM bookings 
            WHERE status = 'waiting' 
            AND preferred_chair_id = $chairId 
            AND DATE(created_at) = CURDATE()
            ORDER BY id ASC
        ");
        
        while ($waiting = $waitingResult->fetch_assoc()) {
            $availableTime += ($waiting['service_duration'] * 60);
        }
        
        // Also add customers with no preference (any barber) - distribute evenly
        // Count how many "any barber" customers each chair would get
        
        if ($availableTime < $earliestTime) {
            $earliestTime = $availableTime;
            $bestChairId = $chairId;
            $bestChairName = $chair['barber_name'];
        }
    }
    
    // If no chairs found
    if ($bestChairId === null) {
        return [
            'time' => date('Y-m-d H:i:s', strtotime("+60 minutes")),
            'chair_id' => null,
            'chair_name' => null
        ];
    }
    
    return [
        'time' => date('Y-m-d H:i:s', $earliestTime),
        'chair_id' => $bestChairId,
        'chair_name' => $bestChairName
    ];
}

/**
 * Recalculate estimated times for all waiting customers of a specific barber
 * Called when a service finishes early or is cancelled
 */
function recalculateTimesForBarber($chairId) {
    global $conn;
    
    $now = time();
    $availableTime = $now;
    
    // Check if chair is currently busy
    $chairResult = $conn->query("SELECT * FROM chairs WHERE id = $chairId");
    $chair = $chairResult->fetch_assoc();
    
    if ($chair['status'] === 'busy' && $chair['current_booking_id']) {
        $bookingResult = $conn->query("SELECT started_at, service_duration FROM bookings WHERE id = " . $chair['current_booking_id']);
        if ($bookingResult->num_rows > 0) {
            $currentBooking = $bookingResult->fetch_assoc();
            $startedAt = strtotime($currentBooking['started_at']);
            $duration = (int)$currentBooking['service_duration'];
            $finishTime = $startedAt + ($duration * 60);
            
            if ($finishTime > $now) {
                $availableTime = $finishTime;
            }
        }
    }
    
    // Get all waiting customers for this barber
    $waitingResult = $conn->query("
        SELECT id, service_duration FROM bookings 
        WHERE status = 'waiting' 
        AND preferred_chair_id = $chairId 
        AND DATE(created_at) = CURDATE()
        ORDER BY id ASC
    ");
    
    $updatedCount = 0;
    while ($waiting = $waitingResult->fetch_assoc()) {
        $newTime = date('Y-m-d H:i:s', $availableTime);
        $conn->query("UPDATE bookings SET estimated_time = '$newTime' WHERE id = " . $waiting['id']);
        $availableTime += ($waiting['service_duration'] * 60);
        $updatedCount++;
    }
    
    return $updatedCount;
}

/**
 * Recalculate times for customers with no barber preference
 */
function recalculateTimesForAnyBarber() {
    global $conn;
    
    // Get all waiting customers with no preference
    $waitingResult = $conn->query("
        SELECT id, service_duration FROM bookings 
        WHERE status = 'waiting' 
        AND (preferred_chair_id IS NULL OR preferred_chair_id = 0)
        AND DATE(created_at) = CURDATE()
        ORDER BY id ASC
    ");
    
    $updatedCount = 0;
    while ($waiting = $waitingResult->fetch_assoc()) {
        $estimate = calculateTimeForAnyBarber($waiting['service_duration'], time());
        $conn->query("UPDATE bookings SET estimated_time = '{$estimate['time']}' WHERE id = " . $waiting['id']);
        $updatedCount++;
    }
    
    return $updatedCount;
}

/**
 * Get queue position for a booking (within their barber's queue)
 */
function getQueuePosition($bookingId) {
    global $conn;
    
    // Get booking info
    $bookingResult = $conn->query("SELECT preferred_chair_id FROM bookings WHERE id = $bookingId");
    $booking = $bookingResult->fetch_assoc();
    
    if ($booking['preferred_chair_id']) {
        // Position in specific barber's queue
        $result = $conn->query("
            SELECT COUNT(*) as pos FROM bookings 
            WHERE status = 'waiting' 
            AND preferred_chair_id = {$booking['preferred_chair_id']}
            AND id < $bookingId 
            AND DATE(created_at) = CURDATE()
        ");
    } else {
        // Position in general queue
        $result = $conn->query("
            SELECT COUNT(*) as pos FROM bookings 
            WHERE status = 'waiting' 
            AND id < $bookingId 
            AND DATE(created_at) = CURDATE()
        ");
    }
    
    return $result->fetch_assoc()['pos'] + 1;
}

/**
 * Get barber availability info
 */
function getBarberAvailability($chairId) {
    global $conn;
    
    $chair = $conn->query("SELECT * FROM chairs WHERE id = $chairId")->fetch_assoc();
    $now = time();
    
    // Count waiting customers for this barber
    $waitingCount = $conn->query("
        SELECT COUNT(*) as cnt FROM bookings 
        WHERE status = 'waiting' 
        AND preferred_chair_id = $chairId 
        AND DATE(created_at) = CURDATE()
    ")->fetch_assoc()['cnt'];
    
    // Calculate next available time
    $estimate = calculateTimeForSpecificBarber($chairId, 0, $now);
    
    return [
        'chair_id' => $chairId,
        'barber_name' => $chair['barber_name'],
        'status' => $chair['status'],
        'waiting_count' => $waitingCount,
        'next_available' => $estimate['time']
    ];
}
?>
