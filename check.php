<?php
require_once 'config/db.php';

$settings = getSettings();
$salonName = $settings['salon_name'] ?? 'Smart Salon';

$booking = null;
$position = 0;
$searched = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['ticket'])) {
    $searched = true;
    $ticketNo = isset($_GET['ticket']) ? $_GET['ticket'] : $_POST['ticket_no'];
    $ticketNo = str_pad(preg_replace('/[^0-9]/', '', $ticketNo), 3, '0', STR_PAD_LEFT);
    
    $stmt = $conn->prepare("SELECT b.*, 
        c.barber_name as current_barber, 
        c.chair_number, 
        pc.barber_name as preferred_barber 
        FROM bookings b 
        LEFT JOIN chairs c ON b.chair_id = c.id 
        LEFT JOIN chairs pc ON b.preferred_chair_id = pc.id 
        WHERE b.ticket_no = ? AND DATE(b.created_at) = CURDATE()");
    $stmt->bind_param("s", $ticketNo);
    $stmt->execute();
    $result = $stmt->get_result();
    $booking = $result->fetch_assoc();
    
    if ($booking && $booking['status'] === 'waiting') {
        $position = getQueuePosition($booking['id']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Status - <?php echo $salonName; ?></title>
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
            <div class="flex justify-between items-center py-3 md:py-4">
                <a href="index.php" class="flex items-center space-x-2">
                    <i class="fas fa-cut text-xl md:text-2xl"></i>
                    <span class="text-lg md:text-xl font-bold truncate max-w-[150px] md:max-w-none"><?php echo $salonName; ?></span>
                </a>
                <div class="flex items-center space-x-2 md:space-x-4">
                    <a href="index.php" class="hover:bg-white/20 px-2 md:px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-calendar-plus"></i><span class="hidden md:inline ml-1">Book</span>
                    </a>
                    <a href="check.php" class="bg-white/20 px-2 md:px-3 py-2 rounded-lg text-sm">
                        <i class="fas fa-search"></i><span class="hidden md:inline ml-1">Status</span>
                    </a>
                    <a href="display.php" class="hover:bg-white/20 px-2 md:px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-tv"></i><span class="hidden md:inline ml-1">Queue</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-2xl mx-auto py-6 md:py-10 px-4">
        <div class="text-center mb-6">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 mb-2">Check Your Status</h1>
            <p class="text-gray-600 text-sm">Enter your ticket number to see your position</p>
        </div>
        
        <div class="bg-white rounded-xl shadow-xl p-4 md:p-6">
            <form method="POST" class="flex gap-2 md:gap-3 mb-6">
                <input type="text" name="ticket_no" 
                    class="flex-1 px-4 py-3 border border-gray-300 rounded-lg text-lg focus:ring-2 focus:ring-purple-500"
                    placeholder="Ticket No (e.g., 001)"
                    value="<?php echo isset($ticketNo) ? $ticketNo : ''; ?>"
                    autofocus>
                <button type="submit" 
                    class="bg-purple-600 text-white px-5 md:px-6 rounded-lg font-medium hover:bg-purple-700 transition">
                    <i class="fas fa-search"></i>
                </button>
            </form>
            
            <?php if ($searched): ?>
                <?php if ($booking): ?>
                <div class="border-2 rounded-xl p-4 md:p-6 <?php echo $booking['status'] === 'serving' ? 'border-green-300 bg-green-50' : ($booking['status'] === 'waiting' ? 'border-amber-300 bg-amber-50' : 'border-blue-300 bg-blue-50'); ?>">
                    <div class="text-center mb-4">
                        <p class="text-4xl md:text-5xl font-bold text-purple-600 mb-2"><?php echo $booking['ticket_no']; ?></p>
                        <?php
                        $statusColors = [
                            'waiting' => 'bg-amber-100 text-amber-700 border-amber-300',
                            'serving' => 'bg-green-100 text-green-700 border-green-300',
                            'done' => 'bg-blue-100 text-blue-700 border-blue-300',
                            'cancelled' => 'bg-red-100 text-red-700 border-red-300'
                        ];
                        $statusIcons = [
                            'waiting' => 'fa-clock',
                            'serving' => 'fa-cut',
                            'done' => 'fa-check-circle',
                            'cancelled' => 'fa-times-circle'
                        ];
                        $statusText = [
                            'waiting' => 'Waiting in Queue',
                            'serving' => 'Being Served Now!',
                            'done' => 'Completed',
                            'cancelled' => 'Cancelled'
                        ];
                        ?>
                        <span class="inline-block px-4 py-2 rounded-full text-sm md:text-base font-medium border <?php echo $statusColors[$booking['status']]; ?>">
                            <i class="fas <?php echo $statusIcons[$booking['status']]; ?> mr-2"></i>
                            <?php echo $statusText[$booking['status']]; ?>
                        </span>
                    </div>
                    
                    <div class="space-y-2 text-sm md:text-base">
                        <div class="flex justify-between py-2 border-b border-gray-200">
                            <span class="text-gray-500">Customer</span>
                            <span class="font-medium"><?php echo htmlspecialchars($booking['customer_name']); ?></span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-200">
                            <span class="text-gray-500">Service</span>
                            <span class="font-medium"><?php echo $booking['service_name']; ?></span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-200">
                            <span class="text-gray-500">Duration</span>
                            <span class="font-medium"><?php echo $booking['service_duration']; ?> minutes</span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-200">
                            <span class="text-gray-500">Price</span>
                            <span class="font-medium text-purple-600"><?php echo formatCurrency($booking['service_price']); ?></span>
                        </div>
                        
                        <?php if ($booking['preferred_barber']): ?>
                        <div class="flex justify-between py-2 border-b border-gray-200">
                            <span class="text-gray-500">Preferred Barber</span>
                            <span class="font-medium text-blue-600"><?php echo htmlspecialchars($booking['preferred_barber']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($booking['status'] === 'waiting'): ?>
                        <div class="flex justify-between py-2 border-b border-gray-200">
                            <span class="text-gray-500">Estimated Time</span>
                            <span class="font-bold text-green-600 text-lg"><?php echo date('g:i A', strtotime($booking['estimated_time'])); ?></span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-200">
                            <span class="text-gray-500">Position in Queue</span>
                            <span class="font-bold text-purple-600 text-xl">#<?php echo $position; ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($booking['status'] === 'serving' && $booking['chair_number']): ?>
                        <div class="flex justify-between py-2 border-b border-gray-200">
                            <span class="text-gray-500">Chair</span>
                            <span class="font-bold text-green-600">Chair <?php echo $booking['chair_number']; ?></span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-gray-200">
                            <span class="text-gray-500">Barber</span>
                            <span class="font-bold text-green-600"><?php echo htmlspecialchars($booking['current_barber']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($booking['status'] === 'waiting'): ?>
                    <div class="mt-4 bg-amber-100 rounded-lg p-3 text-center">
                        <p class="text-amber-700 text-sm">
                            <i class="fas fa-info-circle mr-2"></i>
                            Please wait for your turn. You will be called soon.
                            <?php if ($booking['preferred_barber']): ?>
                            <br><span class="font-medium">You are in <?php echo htmlspecialchars($booking['preferred_barber']); ?>'s queue.</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php elseif ($booking['status'] === 'serving'): ?>
                    <div class="mt-4 bg-green-100 rounded-lg p-3 text-center">
                        <p class="text-green-700 text-sm font-medium">
                            <i class="fas fa-check-circle mr-2"></i>
                            Please proceed to <strong>Chair <?php echo $booking['chair_number']; ?></strong> - <?php echo htmlspecialchars($booking['current_barber']); ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="bg-red-50 border border-red-200 rounded-xl p-6 text-center">
                    <i class="fas fa-times-circle text-4xl md:text-5xl text-red-500 mb-3"></i>
                    <p class="text-lg md:text-xl font-bold text-red-600">Ticket Not Found</p>
                    <p class="text-gray-600 text-sm">Please check the ticket number and try again</p>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <div class="mt-6 text-center space-y-3">
            <a href="index.php" class="text-purple-600 hover:underline">
                <i class="fas fa-calendar-plus mr-1"></i> Book New Appointment
            </a>
            <br>
            <a href="display.php" class="text-gray-500 hover:underline text-sm">
                <i class="fas fa-tv mr-1"></i> View Queue Display
            </a>
        </div>
    </div>
    
    <?php if ($booking && $booking['status'] === 'waiting'): ?>
    <script>
        // Auto refresh every 15 seconds for waiting tickets
        setTimeout(() => location.reload(), 15000);
    </script>
    <?php endif; ?>
</body>
</html>
