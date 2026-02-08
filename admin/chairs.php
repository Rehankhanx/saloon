<?php
require_once '../config/db.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$settings = getSettings();
$salonName = $settings['salon_name'] ?? 'Smart Salon';

// Handle actions
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_chair'])) {
        $barberName = sanitize($_POST['barber_name']);
        
        $maxNum = $conn->query("SELECT MAX(chair_number) as max FROM chairs")->fetch_assoc()['max'] ?? 0;
        $newNum = $maxNum + 1;
        
        $stmt = $conn->prepare("INSERT INTO chairs (chair_number, barber_name, status) VALUES (?, ?, 'free')");
        $stmt->bind_param("is", $newNum, $barberName);
        
        if ($stmt->execute()) {
            $message = "Chair $newNum ($barberName) added successfully!";
        } else {
            $error = "Error adding chair";
        }
    }
    
    if (isset($_POST['update_chair'])) {
        $id = (int)$_POST['chair_id'];
        $barberName = sanitize($_POST['barber_name']);
        
        $conn->query("UPDATE chairs SET barber_name = '$barberName' WHERE id = $id");
        $message = 'Barber name updated successfully!';
    }
    
    if (isset($_POST['delete_chair'])) {
        $id = (int)$_POST['chair_id'];
        
        // Check if chair is busy
        $chair = $conn->query("SELECT * FROM chairs WHERE id = $id")->fetch_assoc();
        if ($chair['status'] === 'busy') {
            $error = 'Cannot delete a busy chair! Mark the booking as done first.';
        } else {
            $conn->query("UPDATE chairs SET is_active = 0 WHERE id = $id");
            $message = 'Chair removed!';
        }
    }
    
    if (isset($_POST['restore_chair'])) {
        $id = (int)$_POST['chair_id'];
        $conn->query("UPDATE chairs SET is_active = 1 WHERE id = $id");
        $message = 'Chair restored!';
    }
    
    if (isset($_POST['free_chair'])) {
        $id = (int)$_POST['chair_id'];
        
        // Get booking and cancel it
        $chair = $conn->query("SELECT current_booking_id FROM chairs WHERE id = $id")->fetch_assoc();
        if ($chair['current_booking_id']) {
            $conn->query("UPDATE bookings SET status = 'cancelled' WHERE id = " . $chair['current_booking_id']);
        }
        
        $conn->query("UPDATE chairs SET status = 'free', current_booking_id = NULL WHERE id = $id");
        
        // Recalculate times for this barber's queue
        recalculateTimesForBarber($id);
        recalculateTimesForAnyBarber();
        
        $message = 'Chair freed and queue times updated!';
    }
}

$chairs = $conn->query("SELECT c.*, b.ticket_no, b.customer_name, b.service_name, b.started_at, b.service_duration 
    FROM chairs c 
    LEFT JOIN bookings b ON c.current_booking_id = b.id 
    ORDER BY c.is_active DESC, c.chair_number");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Chairs - <?php echo $salonName; ?></title>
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
                    <a href="chairs.php" class="bg-white/20 px-3 py-2 rounded-lg text-sm">
                        <i class="fas fa-chair mr-1"></i> Chairs
                    </a>
                    <a href="users.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
                        <i class="fas fa-users mr-1"></i> Users
                    </a>
                    <a href="reports.php" class="hover:bg-white/20 px-3 py-2 rounded-lg transition text-sm">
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
                <a href="chairs.php" class="block bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-chair mr-2"></i>Chairs</a>
                <a href="users.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-users mr-2"></i>Users</a>
                <a href="reports.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-chart-bar mr-2"></i>Reports</a>
                <a href="settings.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-cog mr-2"></i>Settings</a>
                <a href="../logout.php" class="block bg-red-500 px-3 py-2 rounded-lg mt-2"><i class="fas fa-sign-out-alt mr-2"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-6xl mx-auto py-4 md:py-8 px-4">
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

        <!-- Add Chair -->
        <div class="bg-white rounded-xl shadow-lg p-4 md:p-6 mb-4 md:mb-6">
            <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-plus-circle text-purple-500 mr-2"></i>Add New Barber/Chair
            </h3>
            <form method="POST" class="flex flex-col sm:flex-row gap-3">
                <input type="text" name="barber_name" required placeholder="Barber Name (e.g., Ali, Ahmed, Hassan)"
                    class="flex-1 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                <button type="submit" name="add_chair" class="bg-purple-600 text-white px-6 py-2 rounded-lg hover:bg-purple-700 text-sm font-medium">
                    <i class="fas fa-plus mr-2"></i>Add Barber
                </button>
            </form>
            <p class="text-xs text-gray-500 mt-2">
                <i class="fas fa-info-circle mr-1"></i>
                Each barber has their own queue. Customers can choose which barber they prefer.
            </p>
        </div>

        <!-- Chairs Grid -->
        <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
            <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-user-tie text-purple-500 mr-2"></i>All Barbers & Chairs
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php while ($c = $chairs->fetch_assoc()): 
                    // Get waiting count for this barber
                    $waitingCount = $conn->query("SELECT COUNT(*) as cnt FROM bookings WHERE status = 'waiting' AND preferred_chair_id = {$c['id']} AND DATE(created_at) = CURDATE()")->fetch_assoc()['cnt'];
                ?>
                <div class="rounded-xl p-4 md:p-5 <?php echo !$c['is_active'] ? 'bg-gray-100 opacity-60' : ($c['status'] === 'free' ? 'bg-green-50 border-2 border-green-300' : 'bg-red-50 border-2 border-red-300'); ?>">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center">
                            <div class="w-12 h-12 rounded-full <?php echo $c['status'] === 'free' ? 'bg-green-500' : 'bg-red-500'; ?> flex items-center justify-center text-white mr-3">
                                <i class="fas fa-user-tie text-xl"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800"><?php echo htmlspecialchars($c['barber_name']); ?></h4>
                                <p class="text-sm text-gray-600">Chair <?php echo $c['chair_number']; ?></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="px-2 py-1 rounded text-xs font-bold <?php echo $c['status'] === 'free' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'; ?>">
                                <?php echo strtoupper($c['status']); ?>
                            </span>
                            <?php if ($waitingCount > 0): ?>
                            <p class="text-xs text-purple-600 mt-1"><?php echo $waitingCount; ?> in queue</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if ($c['status'] === 'busy' && $c['ticket_no']): ?>
                    <div class="bg-white/70 rounded-lg p-3 mb-3 text-sm">
                        <div class="flex justify-between items-center mb-1">
                            <span class="font-bold text-purple-600">#<?php echo $c['ticket_no']; ?></span>
                            <span class="text-gray-500"><?php echo $c['service_name']; ?></span>
                        </div>
                        <p class="text-gray-700"><?php echo htmlspecialchars($c['customer_name']); ?></p>
                        <p class="text-xs text-gray-500 mt-1">
                            Started: <?php echo date('g:i A', strtotime($c['started_at'])); ?>
                            <?php
                            $endTime = strtotime($c['started_at']) + ($c['service_duration'] * 60);
                            $remainingMin = max(0, round(($endTime - time()) / 60));
                            ?>
                            <span class="text-amber-600 font-medium">(~<?php echo $remainingMin; ?> min left)</span>
                        </p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($c['is_active']): ?>
                    <div class="flex flex-wrap gap-2">
                        <button onclick="editChair(<?php echo $c['id']; ?>, '<?php echo addslashes($c['barber_name']); ?>')" 
                            class="flex-1 bg-blue-500 text-white py-2 rounded-lg hover:bg-blue-600 text-xs">
                            <i class="fas fa-edit mr-1"></i>Edit Name
                        </button>
                        
                        <?php if ($c['status'] === 'busy'): ?>
                        <form method="POST" class="flex-1" onsubmit="return confirm('Force free this chair? Current booking will be cancelled.')">
                            <input type="hidden" name="chair_id" value="<?php echo $c['id']; ?>">
                            <button type="submit" name="free_chair" class="w-full bg-amber-500 text-white py-2 rounded-lg hover:bg-amber-600 text-xs">
                                <i class="fas fa-unlock mr-1"></i>Force Free
                            </button>
                        </form>
                        <?php else: ?>
                        <form method="POST" class="flex-1" onsubmit="return confirm('Remove this barber/chair?')">
                            <input type="hidden" name="chair_id" value="<?php echo $c['id']; ?>">
                            <button type="submit" name="delete_chair" class="w-full bg-red-500 text-white py-2 rounded-lg hover:bg-red-600 text-xs">
                                <i class="fas fa-trash mr-1"></i>Remove
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="chair_id" value="<?php echo $c['id']; ?>">
                        <button type="submit" name="restore_chair" class="w-full bg-green-500 text-white py-2 rounded-lg hover:bg-green-600 text-xs">
                            <i class="fas fa-undo mr-1"></i>Restore Barber
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full p-6">
            <h3 class="text-xl font-bold mb-4"><i class="fas fa-edit text-blue-500 mr-2"></i>Edit Barber Name</h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="chair_id" id="editChairId">
                <div>
                    <label class="block text-gray-700 mb-1 text-sm">Barber Name</label>
                    <input type="text" name="barber_name" id="editBarberName" required 
                        class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500">
                </div>
                <div class="flex gap-3">
                    <button type="submit" name="update_chair" class="flex-1 bg-purple-600 text-white py-2 rounded-lg hover:bg-purple-700">Save</button>
                    <button type="button" onclick="closeModal()" class="flex-1 bg-gray-200 py-2 rounded-lg hover:bg-gray-300">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleNav() {
            document.getElementById('navMenu').classList.toggle('hidden');
        }
        
        function editChair(id, barberName) {
            document.getElementById('editChairId').value = id;
            document.getElementById('editBarberName').value = barberName;
            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('editModal').classList.add('flex');
        }
        
        function closeModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }
    </script>
</body>
</html>
