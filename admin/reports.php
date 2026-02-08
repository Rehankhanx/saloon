<?php
require_once '../config/db.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$settings = getSettings();
$salonName = $settings['salon_name'] ?? 'Smart Salon';

// Get date filter
$dateFilter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Get stats
$todayCustomers = $conn->query("SELECT COUNT(*) as cnt FROM bookings WHERE status = 'done' AND DATE(completed_at) = '$dateFilter'")->fetch_assoc()['cnt'];
$todayRevenue = $conn->query("SELECT COALESCE(SUM(service_price), 0) as total FROM bookings WHERE status = 'done' AND DATE(completed_at) = '$dateFilter'")->fetch_assoc()['total'];

// Average wait time
$waitTimeResult = $conn->query("SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, started_at)) as avg_wait FROM bookings WHERE status = 'done' AND started_at IS NOT NULL AND DATE(completed_at) = '$dateFilter'");
$avgWait = round($waitTimeResult->fetch_assoc()['avg_wait'] ?? 0);

// Average service time
$serviceTimeResult = $conn->query("SELECT AVG(TIMESTAMPDIFF(MINUTE, started_at, completed_at)) as avg_service FROM bookings WHERE status = 'done' AND started_at IS NOT NULL AND DATE(completed_at) = '$dateFilter'");
$avgService = round($serviceTimeResult->fetch_assoc()['avg_service'] ?? 0);

// Service breakdown
$serviceStats = $conn->query("SELECT service_name, COUNT(*) as count, SUM(service_price) as revenue FROM bookings WHERE status = 'done' AND DATE(completed_at) = '$dateFilter' GROUP BY service_name ORDER BY revenue DESC");

// Weekly stats
$weeklyStats = $conn->query("SELECT DATE(completed_at) as date, COUNT(*) as customers, SUM(service_price) as revenue FROM bookings WHERE status = 'done' AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(completed_at) ORDER BY date DESC");

// Monthly summary
$monthlyStats = $conn->query("SELECT MONTH(completed_at) as month, YEAR(completed_at) as year, COUNT(*) as customers, SUM(service_price) as revenue FROM bookings WHERE status = 'done' AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY YEAR(completed_at), MONTH(completed_at) ORDER BY year DESC, month DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo $salonName; ?></title>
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
                    <a href="reports.php" class="bg-white/20 px-3 py-2 rounded-lg text-sm">
                        <i class="fas fa-chart-bar mr-1"></i> Reports
                    </a>
                    <a href="settings.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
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
                <a href="reports.php" class="block bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-chart-bar mr-2"></i>Reports</a>
                <a href="settings.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-cog mr-2"></i>Settings</a>
                <a href="../logout.php" class="block bg-red-500 px-3 py-2 rounded-lg mt-2"><i class="fas fa-sign-out-alt mr-2"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto py-4 md:py-8 px-4">
        <!-- Date Filter -->
        <div class="bg-white rounded-xl shadow-lg p-4 mb-4 md:mb-6">
            <form method="GET" class="flex flex-wrap items-center gap-3 md:gap-4">
                <label class="font-medium text-gray-700 text-sm md:text-base">Select Date:</label>
                <input type="date" name="date" value="<?php echo $dateFilter; ?>" 
                    class="px-3 md:px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm"
                    onchange="this.form.submit()">
                <a href="reports.php" class="text-purple-600 hover:underline text-sm">Today</a>
            </form>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6 mb-4 md:mb-8">
            <div class="bg-gradient-to-r from-purple-500 to-indigo-500 text-white rounded-xl p-4 md:p-6">
                <h4 class="text-xs md:text-sm opacity-80">Customers</h4>
                <p class="text-2xl md:text-4xl font-bold"><?php echo $todayCustomers; ?></p>
                <p class="text-xs opacity-60"><?php echo date('d M', strtotime($dateFilter)); ?></p>
            </div>
            <div class="bg-gradient-to-r from-green-500 to-emerald-500 text-white rounded-xl p-4 md:p-6">
                <h4 class="text-xs md:text-sm opacity-80">Revenue</h4>
                <p class="text-xl md:text-3xl font-bold"><?php echo formatCurrency($todayRevenue); ?></p>
                <p class="text-xs opacity-60"><?php echo date('d M', strtotime($dateFilter)); ?></p>
            </div>
            <div class="bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded-xl p-4 md:p-6">
                <h4 class="text-xs md:text-sm opacity-80">Avg Wait</h4>
                <p class="text-2xl md:text-4xl font-bold"><?php echo $avgWait; ?> <span class="text-lg">min</span></p>
            </div>
            <div class="bg-gradient-to-r from-blue-500 to-cyan-500 text-white rounded-xl p-4 md:p-6">
                <h4 class="text-xs md:text-sm opacity-80">Avg Service</h4>
                <p class="text-2xl md:text-4xl font-bold"><?php echo $avgService; ?> <span class="text-lg">min</span></p>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-4 md:gap-6">
            <!-- Service Breakdown -->
            <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
                <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-chart-pie text-purple-500 mr-2"></i>Service Breakdown
                </h3>
                <div class="space-y-3 md:space-y-4">
                    <?php if ($serviceStats->num_rows > 0): ?>
                        <?php while ($s = $serviceStats->fetch_assoc()): ?>
                        <div class="flex justify-between items-center p-3 md:p-4 bg-gray-50 rounded-lg">
                            <div>
                                <p class="font-medium text-sm md:text-base"><?php echo htmlspecialchars($s['service_name']); ?></p>
                                <p class="text-xs md:text-sm text-gray-500"><?php echo $s['count']; ?> customers</p>
                            </div>
                            <p class="text-lg md:text-xl font-bold text-green-600"><?php echo formatCurrency($s['revenue']); ?></p>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-8 text-sm">No data for this date</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Weekly Summary -->
            <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
                <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-calendar-week text-purple-500 mr-2"></i>Last 7 Days
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="text-left py-3 px-2 md:px-4">Date</th>
                                <th class="text-left py-3 px-2 md:px-4">Customers</th>
                                <th class="text-left py-3 px-2 md:px-4">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($weeklyStats->num_rows > 0): ?>
                                <?php while ($w = $weeklyStats->fetch_assoc()): ?>
                                <tr class="border-t">
                                    <td class="py-3 px-2 md:px-4"><?php echo date('d M', strtotime($w['date'])); ?></td>
                                    <td class="py-3 px-2 md:px-4"><?php echo $w['customers']; ?></td>
                                    <td class="py-3 px-2 md:px-4 font-bold text-green-600"><?php echo formatCurrency($w['revenue']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-gray-500">No data available</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Monthly Summary -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-lg p-4 md:p-6">
                <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-calendar-alt text-purple-500 mr-2"></i>Monthly Summary
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="text-left py-3 px-2 md:px-4">Month</th>
                                <th class="text-left py-3 px-2 md:px-4">Total Customers</th>
                                <th class="text-left py-3 px-2 md:px-4">Total Revenue</th>
                                <th class="text-left py-3 px-2 md:px-4">Avg/Day</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($monthlyStats->num_rows > 0): ?>
                                <?php while ($m = $monthlyStats->fetch_assoc()): 
                                    $monthName = date('F Y', mktime(0, 0, 0, $m['month'], 1, $m['year']));
                                    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $m['month'], $m['year']);
                                    $avgPerDay = round($m['revenue'] / $daysInMonth);
                                ?>
                                <tr class="border-t">
                                    <td class="py-3 px-2 md:px-4 font-medium"><?php echo $monthName; ?></td>
                                    <td class="py-3 px-2 md:px-4"><?php echo $m['customers']; ?></td>
                                    <td class="py-3 px-2 md:px-4 font-bold text-green-600"><?php echo formatCurrency($m['revenue']); ?></td>
                                    <td class="py-3 px-2 md:px-4 text-gray-500"><?php echo formatCurrency($avgPerDay); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-gray-500">No data available</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
