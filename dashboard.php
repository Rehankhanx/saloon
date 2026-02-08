<?php
require_once 'config/db.php';

if (!isLoggedIn() || !isStaff()) {
    redirect('login.php');
}

$settings = getSettings();
$salonName = $settings['salon_name'] ?? 'Smart Salon';

// Handle actions
$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['call_next'])) {
        $bookingId = (int)$_POST['booking_id'];
        $booking = $conn->query("SELECT * FROM bookings WHERE id = $bookingId")->fetch_assoc();
        
        // Find appropriate chair based on customer preference
        $chairId = null;
        
        // If customer preferred a specific barber and that chair is free, use it
        if ($booking['preferred_chair_id']) {
            $prefChair = $conn->query("SELECT * FROM chairs WHERE id = {$booking['preferred_chair_id']} AND status = 'free' AND is_active = 1")->fetch_assoc();
            if ($prefChair) {
                $chairId = $prefChair['id'];
            }
        }
        
        // If preferred chair not available or no preference, find any free chair
        if (!$chairId) {
            $freeChair = $conn->query("SELECT * FROM chairs WHERE status = 'free' AND is_active = 1 ORDER BY chair_number LIMIT 1")->fetch_assoc();
            if ($freeChair) {
                $chairId = $freeChair['id'];
            }
        }
        
        if ($chairId) {
            // Update booking
            $conn->query("UPDATE bookings SET status = 'serving', chair_id = $chairId, started_at = NOW() WHERE id = $bookingId");
            
            // Update chair
            $conn->query("UPDATE chairs SET status = 'busy', current_booking_id = $bookingId WHERE id = $chairId");
            
            $chairInfo = $conn->query("SELECT chair_number, barber_name FROM chairs WHERE id = $chairId")->fetch_assoc();
            $message = "✅ Customer #{$booking['ticket_no']} called to Chair {$chairInfo['chair_number']} ({$chairInfo['barber_name']})";
            $messageType = 'success';
        } else {
            $message = '❌ No free chairs available! Please wait for a chair to become free.';
            $messageType = 'error';
        }
    }
    
    if (isset($_POST['mark_done'])) {
        $bookingId = (int)$_POST['booking_id'];
        
        // Get booking and chair info
        $bookingResult = $conn->query("SELECT * FROM bookings WHERE id = $bookingId");
        $booking = $bookingResult->fetch_assoc();
        $chairId = $booking['chair_id'];
        
        // Mark booking as done
        $conn->query("UPDATE bookings SET status = 'done', completed_at = NOW() WHERE id = $bookingId");
        
        // Free the chair
        if ($chairId) {
            $conn->query("UPDATE chairs SET status = 'free', current_booking_id = NULL WHERE id = $chairId");
            
            // RECALCULATE times for all waiting customers of this barber
            $updatedCount = recalculateTimesForBarber($chairId);
            
            // Also recalculate for "any barber" customers
            $updatedAny = recalculateTimesForAnyBarber();
            
            $message = "✅ Service completed! Chair freed. Updated times for {$updatedCount} waiting customers.";
            $messageType = 'success';
        } else {
            $message = '✅ Service marked as completed!';
            $messageType = 'success';
        }
    }
    
    if (isset($_POST['cancel_booking'])) {
        $bookingId = (int)$_POST['booking_id'];
        $booking = $conn->query("SELECT * FROM bookings WHERE id = $bookingId")->fetch_assoc();
        
        $conn->query("UPDATE bookings SET status = 'cancelled' WHERE id = $bookingId");
        
        // If booking had a preferred chair, recalculate times
        if ($booking['preferred_chair_id']) {
            recalculateTimesForBarber($booking['preferred_chair_id']);
        }
        recalculateTimesForAnyBarber();
        
        $message = 'Booking cancelled and times updated';
        $messageType = 'info';
    }
}

// Get queue data
$waiting = $conn->query("SELECT b.*, c.barber_name as preferred_barber FROM bookings b LEFT JOIN chairs c ON b.preferred_chair_id = c.id WHERE b.status = 'waiting' AND DATE(b.created_at) = CURDATE() ORDER BY b.id ASC");
$serving = $conn->query("SELECT b.*, c.chair_number, c.barber_name FROM bookings b LEFT JOIN chairs c ON b.chair_id = c.id WHERE b.status = 'serving' ORDER BY b.started_at ASC");
$completed = $conn->query("SELECT * FROM bookings WHERE status = 'done' AND DATE(completed_at) = CURDATE() ORDER BY completed_at DESC LIMIT 20");
$chairs = $conn->query("SELECT * FROM chairs WHERE is_active = 1 ORDER BY chair_number");

// Get stats
$todayCustomers = $conn->query("SELECT COUNT(*) as cnt FROM bookings WHERE status = 'done' AND DATE(completed_at) = CURDATE()")->fetch_assoc()['cnt'];
$todayRevenue = $conn->query("SELECT COALESCE(SUM(service_price), 0) as total FROM bookings WHERE status = 'done' AND DATE(completed_at) = CURDATE()")->fetch_assoc()['total'];
$waitingCount = $waiting->num_rows;
$freeChairs = $conn->query("SELECT COUNT(*) as cnt FROM chairs WHERE status = 'free' AND is_active = 1")->fetch_assoc()['cnt'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo $salonName; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-gradient-to-r from-purple-600 to-indigo-600 text-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center py-3">
                <a href="dashboard.php" class="flex items-center space-x-2">
                    <i class="fas fa-cut text-xl md:text-2xl"></i>
                    <span class="text-lg md:text-xl font-bold hidden sm:inline"><?php echo $salonName; ?></span>
                </a>
                
                <!-- Mobile Menu Button -->
                <button onclick="toggleNav()" class="md:hidden text-xl p-2">
                    <i class="fas fa-bars"></i>
                </button>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-2 lg:space-x-4">
                    <a href="dashboard.php" class="bg-white/20 px-3 py-2 rounded-lg text-sm">
                        <i class="fas fa-list-ol mr-1"></i> Queue
                    </a>
                    <?php if (isAdmin()): ?>
                    <a href="admin/services.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-scissors mr-1"></i> Services
                    </a>
                    <a href="admin/chairs.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-chair mr-1"></i> Chairs
                    </a>
                    <a href="admin/users.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-users mr-1"></i> Users
                    </a>
                    <a href="admin/reports.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-chart-bar mr-1"></i> Reports
                    </a>
                    <a href="admin/settings.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-cog mr-1"></i> Settings
                    </a>
                    <?php endif; ?>
                    <div class="flex items-center space-x-2 ml-2 pl-2 border-l border-white/30">
                        <span class="text-sm hidden lg:inline"><i class="fas fa-user mr-1"></i> <?php echo $_SESSION['name']; ?></span>
                        <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-2 rounded-lg transition text-sm">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Mobile Menu -->
            <div id="navMenu" class="hidden md:hidden pb-4 space-y-2">
                <a href="dashboard.php" class="block bg-white/20 px-3 py-2 rounded-lg">
                    <i class="fas fa-list-ol mr-2"></i> Queue Management
                </a>
                <?php if (isAdmin()): ?>
                <a href="admin/services.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg">
                    <i class="fas fa-scissors mr-2"></i> Services
                </a>
                <a href="admin/chairs.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg">
                    <i class="fas fa-chair mr-2"></i> Chairs
                </a>
                <a href="admin/users.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg">
                    <i class="fas fa-users mr-2"></i> Users
                </a>
                <a href="admin/reports.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg">
                    <i class="fas fa-chart-bar mr-2"></i> Reports
                </a>
                <a href="admin/settings.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg">
                    <i class="fas fa-cog mr-2"></i> Settings
                </a>
                <?php endif; ?>
                <div class="pt-2 border-t border-white/30">
                    <span class="block px-3 py-2"><i class="fas fa-user mr-2"></i><?php echo $_SESSION['name']; ?></span>
                    <a href="logout.php" class="block bg-red-500 px-3 py-2 rounded-lg mt-2">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-4 md:py-6 px-4">
        <?php if ($message): ?>
        <div class="<?php echo $messageType === 'success' ? 'bg-green-100 border-green-300 text-green-700' : ($messageType === 'error' ? 'bg-red-100 border-red-300 text-red-700' : 'bg-blue-100 border-blue-300 text-blue-700'); ?> border px-4 py-3 rounded-lg mb-4 text-sm">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>
        
        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 mb-4 md:mb-6">
            <div class="bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded-xl p-3 md:p-4">
                <h4 class="text-xs opacity-80">Waiting</h4>
                <p class="text-2xl md:text-3xl font-bold"><?php echo $waitingCount; ?></p>
            </div>
            <div class="bg-gradient-to-r from-green-500 to-emerald-500 text-white rounded-xl p-3 md:p-4">
                <h4 class="text-xs opacity-80">Free Chairs</h4>
                <p class="text-2xl md:text-3xl font-bold"><?php echo $freeChairs; ?></p>
            </div>
            <div class="bg-gradient-to-r from-blue-500 to-indigo-500 text-white rounded-xl p-3 md:p-4">
                <h4 class="text-xs opacity-80">Completed</h4>
                <p class="text-2xl md:text-3xl font-bold"><?php echo $todayCustomers; ?></p>
            </div>
            <div class="bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-xl p-3 md:p-4">
                <h4 class="text-xs opacity-80">Revenue</h4>
                <p class="text-lg md:text-2xl font-bold"><?php echo formatCurrency($todayRevenue); ?></p>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-4 md:gap-6">
            <!-- Waiting Queue -->
            <div class="bg-white rounded-xl shadow-lg p-4 md:p-5">
                <h3 class="text-base md:text-lg font-bold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-clock text-amber-500 mr-2"></i>Waiting (<?php echo $waitingCount; ?>)
                </h3>
                <div class="space-y-3 max-h-[400px] md:max-h-[500px] overflow-y-auto">
                    <?php if ($waiting->num_rows > 0): ?>
                        <?php while ($b = $waiting->fetch_assoc()): 
                            $position = getQueuePosition($b['id']);
                        ?>
                        <div class="bg-amber-50 rounded-lg p-3 border border-amber-200">
                            <div class="flex justify-between items-start mb-2">
                                <span class="text-xl md:text-2xl font-bold text-amber-600"><?php echo $b['ticket_no']; ?></span>
                                <span class="text-xs text-gray-500"><?php echo date('g:i A', strtotime($b['estimated_time'])); ?></span>
                            </div>
                            <p class="font-medium text-sm"><?php echo htmlspecialchars($b['customer_name']); ?></p>
                            <p class="text-xs text-gray-600"><?php echo $b['service_name']; ?> (<?php echo $b['service_duration']; ?> min)</p>
                            <p class="text-xs text-purple-600 font-medium"><?php echo formatCurrency($b['service_price']); ?></p>
                            
                            <?php if ($b['preferred_barber']): ?>
                            <p class="text-xs text-blue-600 mt-1 bg-blue-50 inline-block px-2 py-1 rounded">
                                <i class="fas fa-user-tie mr-1"></i>Wants: <?php echo htmlspecialchars($b['preferred_barber']); ?>
                            </p>
                            <?php else: ?>
                            <p class="text-xs text-gray-500 mt-1">
                                <i class="fas fa-random mr-1"></i>Any barber
                            </p>
                            <?php endif; ?>
                            
                            <p class="text-xs text-gray-500 mt-1">Queue Position: #<?php echo $position; ?></p>
                            
                            <div class="flex gap-2 mt-3">
                                <form method="POST" class="flex-1">
                                    <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                    <button type="submit" name="call_next" class="w-full bg-green-500 text-white py-2 rounded-lg hover:bg-green-600 transition text-xs font-medium">
                                        <i class="fas fa-phone mr-1"></i>Call to Chair
                                    </button>
                                </form>
                                <form method="POST" onsubmit="return confirm('Cancel this booking?')">
                                    <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                    <button type="submit" name="cancel_booking" class="bg-red-100 text-red-600 px-3 py-2 rounded-lg hover:bg-red-200 transition text-xs">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-8 text-sm">No waiting customers</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- In Service -->
            <div class="bg-white rounded-xl shadow-lg p-4 md:p-5">
                <h3 class="text-base md:text-lg font-bold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-cut text-green-500 mr-2"></i>In Service (<?php echo $serving->num_rows; ?>)
                </h3>
                <div class="space-y-3">
                    <?php if ($serving->num_rows > 0): ?>
                        <?php while ($b = $serving->fetch_assoc()): 
                            $startTime = strtotime($b['started_at']);
                            $endTime = $startTime + ($b['service_duration'] * 60);
                            $remainingMin = max(0, round(($endTime - time()) / 60));
                            $progress = min(100, ((time() - $startTime) / ($b['service_duration'] * 60)) * 100);
                        ?>
                        <div class="bg-green-50 rounded-lg p-3 border border-green-200">
                            <div class="flex justify-between items-start mb-2">
                                <span class="text-xl md:text-2xl font-bold text-green-600"><?php echo $b['ticket_no']; ?></span>
                                <span class="bg-green-500 text-white px-2 py-1 rounded text-xs">
                                    Chair <?php echo $b['chair_number']; ?> - <?php echo htmlspecialchars($b['barber_name']); ?>
                                </span>
                            </div>
                            <p class="font-medium text-sm"><?php echo htmlspecialchars($b['customer_name']); ?></p>
                            <p class="text-xs text-gray-600"><?php echo $b['service_name']; ?> (<?php echo $b['service_duration']; ?> min)</p>
                            
                            <!-- Progress bar -->
                            <div class="mt-2 bg-gray-200 rounded-full h-2">
                                <div class="bg-green-500 h-2 rounded-full transition-all" style="width: <?php echo $progress; ?>%"></div>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                Started: <?php echo date('g:i A', $startTime); ?> 
                                <span class="text-amber-600 font-medium">(~<?php echo $remainingMin; ?> min left)</span>
                            </p>
                            
                            <form method="POST" class="mt-3">
                                <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                <button type="submit" name="mark_done" class="w-full bg-blue-500 text-white py-2 rounded-lg hover:bg-blue-600 transition text-xs font-medium">
                                    <i class="fas fa-check mr-1"></i>Mark Done & Free Chair
                                </button>
                            </form>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-8 text-sm">No customers being served</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Completed Today -->
            <div class="bg-white rounded-xl shadow-lg p-4 md:p-5">
                <h3 class="text-base md:text-lg font-bold text-gray-800 mb-3 flex items-center">
                    <i class="fas fa-check-circle text-blue-500 mr-2"></i>Completed Today
                </h3>
                <div class="space-y-2 max-h-[400px] md:max-h-[500px] overflow-y-auto">
                    <?php if ($completed->num_rows > 0): ?>
                        <?php while ($b = $completed->fetch_assoc()): ?>
                        <div class="bg-blue-50 rounded-lg p-3 border border-blue-200">
                            <div class="flex justify-between items-center">
                                <span class="font-bold text-blue-600"><?php echo $b['ticket_no']; ?></span>
                                <span class="text-xs text-gray-500"><?php echo date('g:i A', strtotime($b['completed_at'])); ?></span>
                            </div>
                            <p class="text-xs text-gray-600"><?php echo htmlspecialchars($b['customer_name']); ?> - <?php echo $b['service_name']; ?></p>
                            <p class="text-xs text-green-600 font-medium"><?php echo formatCurrency($b['service_price']); ?></p>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-8 text-sm">No completed services today</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleNav() {
            document.getElementById('navMenu').classList.toggle('hidden');
        }
        // Auto refresh every 30 seconds
        setTimeout(() => location.reload(), 30000);
    </script>
</body>
</html>
