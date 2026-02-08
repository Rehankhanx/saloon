<?php
require_once 'config/db.php';

$settings = getSettings();
$salonName = $settings['salon_name'] ?? 'Smart Salon';

// Check if customer is logged in
$customer = null;
if (isset($_SESSION['customer_id'])) {
    $custResult = $conn->query("SELECT * FROM customers WHERE id = " . $_SESSION['customer_id']);
    $customer = $custResult->fetch_assoc();
}

// Get active services
$services = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name");

// Get active chairs with barber names and their availability
$chairs = $conn->query("SELECT * FROM chairs WHERE is_active = 1 ORDER BY chair_number");

// Handle booking submission
$bookingSuccess = false;
$ticket = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book'])) {
    $name = $customer ? $customer['name'] : sanitize($_POST['customer_name']);
    $phone = $customer ? $customer['phone'] : sanitize($_POST['customer_phone']);
    $serviceId = (int)$_POST['service_id'];
    $preferredChairId = !empty($_POST['preferred_chair_id']) ? (int)$_POST['preferred_chair_id'] : null;
    $customerId = $customer ? $customer['id'] : null;
    
    // Get service details
    $serviceResult = $conn->query("SELECT * FROM services WHERE id = $serviceId");
    $service = $serviceResult->fetch_assoc();
    
    if ($service) {
        // Get next ticket number
        $conn->query("UPDATE settings SET ticket_counter = ticket_counter + 1");
        $counterResult = $conn->query("SELECT ticket_counter FROM settings LIMIT 1");
        $counter = $counterResult->fetch_assoc()['ticket_counter'];
        $ticketNo = str_pad($counter, 3, '0', STR_PAD_LEFT);
        
        // Calculate estimated time using SMART algorithm per barber
        $estimate = calculateEstimatedTime($service['duration'], $preferredChairId);
        $estimatedTime = $estimate['time'];
        
        // Insert booking
        $prefChairIdValue = $preferredChairId ? $preferredChairId : "NULL";
        $customerIdValue = $customerId ? $customerId : "NULL";
        
        $sql = "INSERT INTO bookings (ticket_no, customer_id, customer_name, customer_phone, service_id, service_name, service_price, service_duration, preferred_chair_id, estimated_time) 
                VALUES ('$ticketNo', $customerIdValue, '$name', '$phone', $serviceId, '{$service['name']}', {$service['price']}, {$service['duration']}, $prefChairIdValue, '$estimatedTime')";
        
        if ($conn->query($sql)) {
            $bookingSuccess = true;
            
            // Get barber name if preferred chair was selected
            $barberName = 'Any Available';
            if ($preferredChairId) {
                $chairResult = $conn->query("SELECT barber_name FROM chairs WHERE id = $preferredChairId");
                $chairData = $chairResult->fetch_assoc();
                $barberName = $chairData['barber_name'] ?? 'Any Available';
            }
            
            $ticket = [
                'ticket_no' => $ticketNo,
                'service' => $service['name'],
                'price' => $service['price'],
                'duration' => $service['duration'],
                'estimated_time' => $estimatedTime,
                'customer_name' => $name,
                'barber_name' => $barberName
            ];
        }
    }
}

// Reset queries for display
$services = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name");
$chairs = $conn->query("SELECT * FROM chairs WHERE is_active = 1 ORDER BY chair_number");

// Get barber availability info
$barberInfo = [];
$chairsForInfo = $conn->query("SELECT * FROM chairs WHERE is_active = 1 ORDER BY chair_number");
while ($ch = $chairsForInfo->fetch_assoc()) {
    $info = getBarberAvailability($ch['id']);
    $barberInfo[$ch['id']] = $info;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $salonName; ?> - Book Appointment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .service-card.selected { border-color: #9333ea; background-color: #faf5ff; }
        .barber-card.selected { border-color: #10b981; background-color: #ecfdf5; }
        @media print {
            body * { visibility: hidden; }
            #printTicket, #printTicket * { visibility: visible; }
            #printTicket { position: absolute; left: 0; top: 0; width: 80mm; }
        }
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
                
                <!-- Mobile Menu Button -->
                <button onclick="toggleMobileMenu()" class="md:hidden text-2xl p-2">
                    <i class="fas fa-bars"></i>
                </button>
                
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center space-x-2 lg:space-x-4">
                    <a href="index.php" class="bg-white/20 px-3 py-2 rounded-lg text-sm">
                        <i class="fas fa-calendar-plus mr-1"></i> Book Now
                    </a>
                    <a href="check.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-search mr-1"></i> Check Status
                    </a>
                    <a href="display.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-tv mr-1"></i> Queue
                    </a>
                    <?php if ($customer): ?>
                        <span class="text-sm"><i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($customer['name']); ?></span>
                        <a href="customer/logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-2 rounded-lg text-sm">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    <?php else: ?>
                        <a href="customer/login.php" class="bg-white/20 hover:bg-white/30 px-3 py-2 rounded-lg text-sm">
                            <i class="fas fa-user mr-1"></i> Login
                        </a>
                        <a href="login.php" class="bg-white text-purple-600 px-3 py-2 rounded-lg font-medium hover:bg-gray-100 text-sm">
                            <i class="fas fa-user-tie mr-1"></i> Staff
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Mobile Menu -->
            <div id="mobileMenu" class="hidden md:hidden pb-4 space-y-2">
                <a href="index.php" class="block bg-white/20 px-3 py-2 rounded-lg">
                    <i class="fas fa-calendar-plus mr-2"></i> Book Now
                </a>
                <a href="check.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg">
                    <i class="fas fa-search mr-2"></i> Check Status
                </a>
                <a href="display.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg">
                    <i class="fas fa-tv mr-2"></i> Queue Display
                </a>
                <?php if ($customer): ?>
                    <div class="px-3 py-2"><i class="fas fa-user mr-2"></i><?php echo htmlspecialchars($customer['name']); ?></div>
                    <a href="customer/logout.php" class="block bg-red-500 px-3 py-2 rounded-lg">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="customer/login.php" class="block bg-white/20 px-3 py-2 rounded-lg">
                        <i class="fas fa-user mr-2"></i> Customer Login
                    </a>
                    <a href="login.php" class="block bg-white text-purple-600 px-3 py-2 rounded-lg font-medium">
                        <i class="fas fa-user-tie mr-2"></i> Staff Login
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto py-4 md:py-8 px-4">
        <!-- Shop Info -->
        <div class="text-center mb-4 md:mb-6">
            <h1 class="text-2xl md:text-4xl font-bold text-gray-800 mb-1 md:mb-2"><?php echo $salonName; ?></h1>
            <?php if ($settings['address']): ?>
            <p class="text-gray-500 text-sm"><i class="fas fa-map-marker-alt mr-1"></i> <?php echo $settings['address']; ?></p>
            <?php endif; ?>
            <?php if ($settings['phone']): ?>
            <p class="text-gray-500 text-sm"><i class="fas fa-phone mr-1"></i> <?php echo $settings['phone']; ?></p>
            <?php endif; ?>
        </div>
        
        <div class="bg-white rounded-xl md:rounded-2xl shadow-xl p-4 md:p-8">
            <h2 class="text-xl md:text-2xl font-bold text-gray-800 mb-4 text-center">
                <i class="fas fa-calendar-plus text-purple-600 mr-2"></i>Book Your Appointment
            </h2>
            
            <form method="POST" id="bookingForm">
                <?php if (!$customer): ?>
                <div class="grid md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-gray-700 font-medium mb-2 text-sm">
                            <i class="fas fa-user mr-2 text-purple-500"></i>Your Name *
                        </label>
                        <input type="text" name="customer_name" required 
                            class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent text-sm"
                            placeholder="Enter your name">
                    </div>
                    <div>
                        <label class="block text-gray-700 font-medium mb-2 text-sm">
                            <i class="fas fa-phone mr-2 text-purple-500"></i>Phone Number *
                        </label>
                        <input type="tel" name="customer_phone" required 
                            class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent text-sm"
                            placeholder="03XX-XXXXXXX">
                    </div>
                </div>
                <div class="bg-blue-50 rounded-lg p-3 mb-4 text-sm">
                    <p class="text-blue-700">
                        <i class="fas fa-info-circle mr-2"></i>
                        <a href="customer/register.php" class="underline font-medium">Create an account</a> to book faster next time!
                    </p>
                </div>
                <?php else: ?>
                <div class="bg-green-50 rounded-lg p-4 mb-4">
                    <p class="text-green-700 font-medium text-sm">
                        <i class="fas fa-check-circle mr-2"></i>
                        Booking as: <strong><?php echo htmlspecialchars($customer['name']); ?></strong> (<?php echo htmlspecialchars($customer['phone']); ?>)
                    </p>
                </div>
                <?php endif; ?>
                
                <!-- Service Selection -->
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-3 text-sm">
                        <i class="fas fa-scissors mr-2 text-purple-500"></i>Select Service *
                    </label>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2 md:gap-3">
                        <?php while ($service = $services->fetch_assoc()): ?>
                        <div class="service-card cursor-pointer border-2 rounded-xl p-3 transition hover:border-purple-400 border-gray-200"
                            data-id="<?php echo $service['id']; ?>"
                            data-duration="<?php echo $service['duration']; ?>"
                            data-price="<?php echo $service['price']; ?>"
                            onclick="selectService(this, <?php echo $service['id']; ?>)">
                            <h4 class="font-bold text-gray-800 text-sm md:text-base"><?php echo $service['name']; ?></h4>
                            <p class="text-purple-600 font-bold text-sm"><?php echo formatCurrency($service['price']); ?></p>
                            <p class="text-xs text-gray-500"><i class="fas fa-clock mr-1"></i><?php echo $service['duration']; ?> min</p>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <input type="hidden" name="service_id" id="selectedService" required>
                </div>
                
                <!-- Barber Selection with Availability Info -->
                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-3 text-sm">
                        <i class="fas fa-user-tie mr-2 text-green-500"></i>Select Barber (Each barber has separate queue)
                    </label>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2 md:gap-3">
                        <!-- Any Available Option -->
                        <div class="barber-card cursor-pointer border-2 rounded-xl p-3 text-center transition hover:border-green-400 border-gray-200 selected"
                            data-id=""
                            onclick="selectBarber(this, '')">
                            <i class="fas fa-random text-2xl text-gray-400 mb-1"></i>
                            <p class="font-medium text-gray-700 text-sm">Any Barber</p>
                            <p class="text-xs text-gray-500">First Available</p>
                        </div>
                        <?php while ($chair = $chairs->fetch_assoc()): 
                            $info = $barberInfo[$chair['id']];
                        ?>
                        <div class="barber-card cursor-pointer border-2 rounded-xl p-3 text-center transition hover:border-green-400 border-gray-200"
                            data-id="<?php echo $chair['id']; ?>"
                            onclick="selectBarber(this, <?php echo $chair['id']; ?>)">
                            <i class="fas fa-user-tie text-2xl <?php echo $chair['status'] === 'free' ? 'text-green-500' : 'text-orange-500'; ?> mb-1"></i>
                            <p class="font-bold text-gray-700 text-sm"><?php echo htmlspecialchars($chair['barber_name']); ?></p>
                            <p class="text-xs <?php echo $chair['status'] === 'free' ? 'text-green-600' : 'text-orange-600'; ?>">
                                <?php echo $chair['status'] === 'free' ? 'Available Now' : 'Busy'; ?>
                            </p>
                            <?php if ($info['waiting_count'] > 0): ?>
                            <p class="text-xs text-purple-600 font-medium"><?php echo $info['waiting_count']; ?> waiting</p>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <input type="hidden" name="preferred_chair_id" id="selectedBarber" value="">
                    <p class="text-xs text-gray-500 mt-2">
                        <i class="fas fa-info-circle mr-1"></i> 
                        Each barber has their own queue. If you select a specific barber, your time will be calculated based on their schedule only.
                    </p>
                </div>
                
                <!-- Selected Service Info -->
                <div id="serviceInfo" class="hidden bg-purple-50 rounded-lg p-4 mb-4">
                    <div class="flex justify-between items-center text-sm">
                        <div>
                            <p class="text-gray-600">Selected Service</p>
                            <p id="selectedServiceName" class="font-bold text-purple-600 text-lg"></p>
                        </div>
                        <div class="text-right">
                            <p class="text-gray-600">Duration</p>
                            <p id="selectedDuration" class="font-bold text-purple-600"></p>
                        </div>
                    </div>
                </div>
                
                <button type="submit" name="book"
                    class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-3 md:py-4 rounded-lg font-bold text-base md:text-lg hover:opacity-90 transition">
                    <i class="fas fa-ticket-alt mr-2"></i>Book Now & Get Ticket
                </button>
            </form>
        </div>
        
        <!-- Quick Links -->
        <div class="mt-4 md:mt-6 grid grid-cols-2 gap-3 md:gap-4">
            <a href="check.php" class="bg-white rounded-xl p-4 shadow text-center hover:shadow-lg transition">
                <i class="fas fa-search text-xl md:text-2xl text-purple-600 mb-2"></i>
                <p class="font-medium text-gray-700 text-xs md:text-sm">Check Ticket Status</p>
            </a>
            <a href="display.php" class="bg-white rounded-xl p-4 shadow text-center hover:shadow-lg transition">
                <i class="fas fa-tv text-xl md:text-2xl text-purple-600 mb-2"></i>
                <p class="font-medium text-gray-700 text-xs md:text-sm">View Queue Display</p>
            </a>
        </div>
    </div>

    <!-- Booking Confirmation Modal -->
    <?php if ($bookingSuccess && $ticket): ?>
    <div id="confirmationModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
            <div class="bg-gradient-to-r from-green-500 to-emerald-500 text-white p-4 md:p-6 text-center">
                <i class="fas fa-check-circle text-4xl md:text-5xl mb-2"></i>
                <h2 class="text-xl md:text-2xl font-bold">Booking Confirmed!</h2>
            </div>
            <div class="p-4 md:p-6">
                <div id="printTicket" class="mx-auto border-2 border-dashed border-gray-300 rounded-lg p-4 text-center bg-white" style="max-width: 280px; font-family: 'Courier New', monospace;">
                    <p class="text-base font-bold border-b-2 border-dashed pb-2 mb-3">✂ <?php echo $salonName; ?> ✂</p>
                    <p class="text-4xl md:text-5xl font-bold text-purple-600"><?php echo $ticket['ticket_no']; ?></p>
                    <p class="text-xs text-gray-500 mb-3">Ticket Number</p>
                    <div class="text-left space-y-1 text-xs md:text-sm">
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($ticket['customer_name']); ?></p>
                        <p><strong>Service:</strong> <?php echo $ticket['service']; ?></p>
                        <p><strong>Duration:</strong> <?php echo $ticket['duration']; ?> minutes</p>
                        <p><strong>Price:</strong> <?php echo formatCurrency($ticket['price']); ?></p>
                        <p><strong>Barber:</strong> <?php echo htmlspecialchars($ticket['barber_name']); ?></p>
                        <p class="text-lg font-bold text-green-600 mt-2">
                            <strong>Est. Time:</strong> <?php echo date('g:i A', strtotime($ticket['estimated_time'])); ?>
                        </p>
                    </div>
                    <p class="text-xs text-gray-500 mt-3 pt-3 border-t-2 border-dashed">
                        Please arrive 5 minutes early<br>
                        <?php echo date('d M Y'); ?>
                    </p>
                    <?php if ($settings['phone']): ?>
                    <p class="text-xs text-gray-400 mt-2"><?php echo $settings['phone']; ?></p>
                    <?php endif; ?>
                </div>
                <div class="flex gap-3 mt-4">
                    <button onclick="window.print()" class="flex-1 bg-purple-600 text-white py-2.5 rounded-lg font-medium hover:bg-purple-700 text-sm">
                        <i class="fas fa-print mr-2"></i>Print
                    </button>
                    <a href="index.php" class="flex-1 bg-gray-200 text-gray-700 py-2.5 rounded-lg font-medium hover:bg-gray-300 text-center text-sm">
                        Close
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function toggleMobileMenu() {
            document.getElementById('mobileMenu').classList.toggle('hidden');
        }
        
        function selectService(element, serviceId) {
            document.querySelectorAll('.service-card').forEach(card => {
                card.classList.remove('selected');
            });
            element.classList.add('selected');
            document.getElementById('selectedService').value = serviceId;
            
            const serviceName = element.querySelector('h4').textContent;
            const duration = element.dataset.duration;
            
            document.getElementById('serviceInfo').classList.remove('hidden');
            document.getElementById('selectedServiceName').textContent = serviceName;
            document.getElementById('selectedDuration').textContent = duration + ' minutes';
        }
        
        function selectBarber(element, barberId) {
            document.querySelectorAll('.barber-card').forEach(card => {
                card.classList.remove('selected');
            });
            element.classList.add('selected');
            document.getElementById('selectedBarber').value = barberId;
        }
        
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            if (!document.getElementById('selectedService').value) {
                e.preventDefault();
                alert('Please select a service');
            }
        });
    </script>
</body>
</html>
