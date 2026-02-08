<?php
require_once '../config/db.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$settings = getSettings();
$salonName = $settings['salon_name'] ?? 'Smart Salon';

// Handle settings update
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        $salon_name = sanitize($_POST['salon_name']);
        $address = sanitize($_POST['address']);
        $phone = sanitize($_POST['phone']);
        $email = sanitize($_POST['email']);
        $currency = sanitize($_POST['currency']);
        $opening_time = sanitize($_POST['opening_time']);
        $closing_time = sanitize($_POST['closing_time']);
        
        $sql = "UPDATE settings SET 
            salon_name = '$salon_name',
            address = '$address',
            phone = '$phone',
            email = '$email',
            currency = '$currency',
            opening_time = '$opening_time',
            closing_time = '$closing_time'
            WHERE id = 1";
        
        if ($conn->query($sql)) {
            $message = 'Settings updated successfully!';
            // Refresh settings
            $settings = getSettings();
            $salonName = $settings['salon_name'];
        } else {
            $error = 'Error updating settings: ' . $conn->error;
        }
    }
    
    if (isset($_POST['reset_counter'])) {
        $conn->query("UPDATE settings SET ticket_counter = 0");
        $message = 'Ticket counter reset to 0';
        $settings = getSettings();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - <?php echo $salonName; ?></title>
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
                <a href="../dashboard.php" class="flex items-center space-x-2">
                    <i class="fas fa-cut text-xl md:text-2xl"></i>
                    <span class="text-lg md:text-xl font-bold hidden sm:inline"><?php echo $salonName; ?></span>
                </a>
                <button onclick="toggleNav()" class="md:hidden text-xl">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="hidden md:flex items-center space-x-2 lg:space-x-4">
                    <a href="../dashboard.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-list-ol mr-1"></i> Queue
                    </a>
                    <a href="services.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-scissors mr-1"></i> Services
                    </a>
                    <a href="chairs.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-chair mr-1"></i> Chairs
                    </a>
                    <a href="users.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-users mr-1"></i> Users
                    </a>
                    <a href="reports.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-chart-bar mr-1"></i> Reports
                    </a>
                    <a href="settings.php" class="bg-white/20 px-3 py-2 rounded-lg text-sm">
                        <i class="fas fa-cog mr-1"></i> Settings
                    </a>
                    <a href="../logout.php" class="bg-red-500 hover:bg-red-600 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
            <div id="navMenu" class="hidden md:hidden pb-4 space-y-2">
                <a href="../dashboard.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-list-ol mr-2"></i>Queue</a>
                <a href="services.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-scissors mr-2"></i>Services</a>
                <a href="chairs.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-chair mr-2"></i>Chairs</a>
                <a href="users.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-users mr-2"></i>Users</a>
                <a href="reports.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-chart-bar mr-2"></i>Reports</a>
                <a href="settings.php" class="block bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-cog mr-2"></i>Settings</a>
                <a href="../logout.php" class="block bg-red-500 px-3 py-2 rounded-lg mt-2"><i class="fas fa-sign-out-alt mr-2"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto py-4 md:py-8 px-4">
        <?php if ($message): ?>
        <div class="bg-green-100 border border-green-300 text-green-700 px-4 py-3 rounded-lg mb-4 text-sm">
            <i class="fas fa-check-circle mr-2"></i><?php echo $message; ?>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm">
            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
        </div>
        <?php endif; ?>

        <div class="grid lg:grid-cols-2 gap-4 md:gap-6">
            <!-- Shop Settings -->
            <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
                <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-store text-purple-500 mr-2"></i>Shop Information
                </h3>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm font-medium">Salon Name</label>
                        <input type="text" name="salon_name" required 
                            value="<?php echo htmlspecialchars($settings['salon_name']); ?>"
                            class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm font-medium">Address</label>
                        <textarea name="address" rows="2"
                            class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-700 mb-1 text-sm font-medium">Phone</label>
                            <input type="tel" name="phone"
                                value="<?php echo htmlspecialchars($settings['phone'] ?? ''); ?>"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-1 text-sm font-medium">Email</label>
                            <input type="email" name="email"
                                value="<?php echo htmlspecialchars($settings['email'] ?? ''); ?>"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm font-medium">Currency</label>
                        <select name="currency" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                            <option value="PKR" <?php echo ($settings['currency'] ?? 'PKR') === 'PKR' ? 'selected' : ''; ?>>PKR (Pakistani Rupee)</option>
                            <option value="USD" <?php echo ($settings['currency'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                            <option value="EUR" <?php echo ($settings['currency'] ?? '') === 'EUR' ? 'selected' : ''; ?>>EUR (Euro)</option>
                            <option value="GBP" <?php echo ($settings['currency'] ?? '') === 'GBP' ? 'selected' : ''; ?>>GBP (British Pound)</option>
                            <option value="AED" <?php echo ($settings['currency'] ?? '') === 'AED' ? 'selected' : ''; ?>>AED (UAE Dirham)</option>
                            <option value="SAR" <?php echo ($settings['currency'] ?? '') === 'SAR' ? 'selected' : ''; ?>>SAR (Saudi Riyal)</option>
                            <option value="INR" <?php echo ($settings['currency'] ?? '') === 'INR' ? 'selected' : ''; ?>>INR (Indian Rupee)</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-700 mb-1 text-sm font-medium">Opening Time</label>
                            <input type="time" name="opening_time"
                                value="<?php echo $settings['opening_time'] ?? '09:00'; ?>"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-1 text-sm font-medium">Closing Time</label>
                            <input type="time" name="closing_time"
                                value="<?php echo $settings['closing_time'] ?? '22:00'; ?>"
                                class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                        </div>
                    </div>
                    <button type="submit" name="update_settings" class="w-full bg-purple-600 text-white py-2.5 rounded-lg hover:bg-purple-700 text-sm font-medium">
                        <i class="fas fa-save mr-2"></i>Save Settings
                    </button>
                </form>
            </div>

            <!-- System Info & Actions -->
            <div class="space-y-4 md:space-y-6">
                <!-- Current Status -->
                <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
                    <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                        <i class="fas fa-info-circle text-blue-500 mr-2"></i>System Status
                    </h3>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 text-sm">Current Ticket Counter</span>
                            <span class="font-bold text-purple-600 text-lg"><?php echo str_pad($settings['ticket_counter'], 3, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 text-sm">Active Services</span>
                            <?php 
                            $activeServices = $conn->query("SELECT COUNT(*) as cnt FROM services WHERE is_active = 1")->fetch_assoc()['cnt'];
                            ?>
                            <span class="font-bold text-green-600"><?php echo $activeServices; ?></span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 text-sm">Active Chairs/Barbers</span>
                            <?php 
                            $activeChairs = $conn->query("SELECT COUNT(*) as cnt FROM chairs WHERE is_active = 1")->fetch_assoc()['cnt'];
                            ?>
                            <span class="font-bold text-green-600"><?php echo $activeChairs; ?></span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 text-sm">Today's Bookings</span>
                            <?php 
                            $todayBookings = $conn->query("SELECT COUNT(*) as cnt FROM bookings WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['cnt'];
                            ?>
                            <span class="font-bold text-blue-600"><?php echo $todayBookings; ?></span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                            <span class="text-gray-600 text-sm">Registered Customers</span>
                            <?php 
                            $totalCustomers = $conn->query("SELECT COUNT(*) as cnt FROM customers")->fetch_assoc()['cnt'];
                            ?>
                            <span class="font-bold text-purple-600"><?php echo $totalCustomers; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
                    <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                        <i class="fas fa-bolt text-amber-500 mr-2"></i>Quick Actions
                    </h3>
                    <div class="space-y-3">
                        <form method="POST" onsubmit="return confirm('Reset ticket counter to 0? This is usually done at the start of a new day.')">
                            <button type="submit" name="reset_counter" class="w-full bg-amber-500 text-white py-2.5 rounded-lg hover:bg-amber-600 text-sm font-medium">
                                <i class="fas fa-redo mr-2"></i>Reset Ticket Counter (New Day)
                            </button>
                        </form>
                        <a href="../display.php" target="_blank" class="block w-full bg-blue-500 text-white py-2.5 rounded-lg hover:bg-blue-600 text-sm font-medium text-center">
                            <i class="fas fa-tv mr-2"></i>Open Queue Display (TV Mode)
                        </a>
                        <a href="reports.php" class="block w-full bg-green-500 text-white py-2.5 rounded-lg hover:bg-green-600 text-sm font-medium text-center">
                            <i class="fas fa-chart-bar mr-2"></i>View Reports
                        </a>
                        <a href="chairs.php" class="block w-full bg-purple-500 text-white py-2.5 rounded-lg hover:bg-purple-600 text-sm font-medium text-center">
                            <i class="fas fa-user-tie mr-2"></i>Manage Barbers/Chairs
                        </a>
                    </div>
                </div>

                <!-- Danger Zone -->
                <div class="bg-red-50 border border-red-200 rounded-xl p-4 md:p-6">
                    <h3 class="text-lg font-bold text-red-800 mb-4">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Danger Zone
                    </h3>
                    <p class="text-red-600 text-sm mb-4">These actions cannot be undone. Use with caution.</p>
                    <a href="../setup.php" onclick="return confirm('This will RESET the entire database. All bookings, customers, and settings will be lost. Continue?')"
                        class="block w-full bg-red-600 text-white py-2.5 rounded-lg hover:bg-red-700 text-sm font-medium text-center">
                        <i class="fas fa-database mr-2"></i>Reset Entire Database
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleNav() {
            document.getElementById('navMenu').classList.toggle('hidden');
        }
    </script>
</body>
</html>
