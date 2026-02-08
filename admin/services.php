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
    if (isset($_POST['add_service'])) {
        $name = sanitize($_POST['name']);
        $price = (float)$_POST['price'];
        $duration = (int)$_POST['duration'];
        $description = sanitize($_POST['description']);
        
        $stmt = $conn->prepare("INSERT INTO services (name, price, duration, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sdis", $name, $price, $duration, $description);
        if ($stmt->execute()) {
            $message = 'Service added successfully!';
        } else {
            $error = 'Error adding service';
        }
    }
    
    if (isset($_POST['update_service'])) {
        $id = (int)$_POST['service_id'];
        $name = sanitize($_POST['name']);
        $price = (float)$_POST['price'];
        $duration = (int)$_POST['duration'];
        $description = sanitize($_POST['description']);
        
        $stmt = $conn->prepare("UPDATE services SET name = ?, price = ?, duration = ?, description = ? WHERE id = ?");
        $stmt->bind_param("sdisi", $name, $price, $duration, $description, $id);
        if ($stmt->execute()) {
            $message = 'Service updated successfully!';
        } else {
            $error = 'Error updating service';
        }
    }
    
    if (isset($_POST['delete_service'])) {
        $id = (int)$_POST['service_id'];
        $conn->query("UPDATE services SET is_active = 0 WHERE id = $id");
        $message = 'Service deleted!';
    }
    
    if (isset($_POST['restore_service'])) {
        $id = (int)$_POST['service_id'];
        $conn->query("UPDATE services SET is_active = 1 WHERE id = $id");
        $message = 'Service restored!';
    }
}

$services = $conn->query("SELECT * FROM services ORDER BY is_active DESC, name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services - <?php echo $salonName; ?></title>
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
                    <a href="services.php" class="bg-white/20 px-3 py-2 rounded-lg text-sm">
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
                <a href="services.php" class="block bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-scissors mr-2"></i>Services</a>
                <a href="chairs.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-chair mr-2"></i>Chairs</a>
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

        <div class="grid lg:grid-cols-3 gap-4 md:gap-6">
            <!-- Add Service Form -->
            <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
                <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-plus text-purple-500 mr-2"></i>Add Service
                </h3>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm">Service Name</label>
                        <input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm" placeholder="e.g., Haircut">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-700 mb-1 text-sm">Price (<?php echo $settings['currency'] ?? 'PKR'; ?>)</label>
                            <input type="number" name="price" required min="0" step="1" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm" placeholder="500">
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-1 text-sm">Duration (min)</label>
                            <input type="number" name="duration" required min="1" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm" placeholder="30">
                        </div>
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm">Description (Optional)</label>
                        <textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm" placeholder="Service description..."></textarea>
                    </div>
                    <button type="submit" name="add_service" class="w-full bg-purple-600 text-white py-2 rounded-lg hover:bg-purple-700 text-sm">
                        <i class="fas fa-plus mr-1"></i> Add Service
                    </button>
                </form>
            </div>

            <!-- Services List -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-lg p-4 md:p-6">
                <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-scissors text-purple-500 mr-2"></i>All Services
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="text-left py-3 px-2 md:px-4">Service</th>
                                <th class="text-left py-3 px-2 md:px-4">Price</th>
                                <th class="text-left py-3 px-2 md:px-4">Duration</th>
                                <th class="text-left py-3 px-2 md:px-4">Status</th>
                                <th class="text-left py-3 px-2 md:px-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($s = $services->fetch_assoc()): ?>
                            <tr class="border-t <?php echo !$s['is_active'] ? 'bg-gray-50 opacity-60' : ''; ?>">
                                <td class="py-3 px-2 md:px-4 font-medium"><?php echo htmlspecialchars($s['name']); ?></td>
                                <td class="py-3 px-2 md:px-4"><?php echo formatCurrency($s['price']); ?></td>
                                <td class="py-3 px-2 md:px-4"><?php echo $s['duration']; ?> min</td>
                                <td class="py-3 px-2 md:px-4">
                                    <?php if ($s['is_active']): ?>
                                        <span class="bg-green-100 text-green-700 px-2 py-1 rounded text-xs">Active</span>
                                    <?php else: ?>
                                        <span class="bg-red-100 text-red-700 px-2 py-1 rounded text-xs">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-2 md:px-4">
                                    <button onclick="editService(<?php echo $s['id']; ?>, '<?php echo addslashes($s['name']); ?>', <?php echo $s['price']; ?>, <?php echo $s['duration']; ?>, '<?php echo addslashes($s['description'] ?? ''); ?>')" class="text-blue-600 hover:text-blue-800 mr-2">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($s['is_active']): ?>
                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this service?')">
                                        <input type="hidden" name="service_id" value="<?php echo $s['id']; ?>">
                                        <button type="submit" name="delete_service" class="text-red-600 hover:text-red-800">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="service_id" value="<?php echo $s['id']; ?>">
                                        <button type="submit" name="restore_service" class="text-green-600 hover:text-green-800">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full p-6">
            <h3 class="text-xl font-bold mb-4">Edit Service</h3>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="service_id" id="editId">
                <div>
                    <label class="block text-gray-700 mb-1 text-sm">Service Name</label>
                    <input type="text" name="name" id="editName" required class="w-full px-3 py-2 border rounded-lg">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm">Price (<?php echo $settings['currency'] ?? 'PKR'; ?>)</label>
                        <input type="number" name="price" id="editPrice" step="1" min="0" required class="w-full px-3 py-2 border rounded-lg">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm">Duration (min)</label>
                        <input type="number" name="duration" id="editDuration" min="1" required class="w-full px-3 py-2 border rounded-lg">
                    </div>
                </div>
                <div>
                    <label class="block text-gray-700 mb-1 text-sm">Description</label>
                    <textarea name="description" id="editDescription" rows="2" class="w-full px-3 py-2 border rounded-lg"></textarea>
                </div>
                <div class="flex gap-3">
                    <button type="submit" name="update_service" class="flex-1 bg-purple-600 text-white py-2 rounded-lg">Save</button>
                    <button type="button" onclick="closeModal()" class="flex-1 bg-gray-200 py-2 rounded-lg">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleNav() {
            document.getElementById('navMenu').classList.toggle('hidden');
        }
        
        function editService(id, name, price, duration, description) {
            document.getElementById('editId').value = id;
            document.getElementById('editName').value = name;
            document.getElementById('editPrice').value = price;
            document.getElementById('editDuration').value = duration;
            document.getElementById('editDescription').value = description;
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
