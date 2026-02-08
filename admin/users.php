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
    if (isset($_POST['add_user'])) {
        $username = sanitize($_POST['username']);
        $name = sanitize($_POST['name']);
        $phone = sanitize($_POST['phone']);
        $role = sanitize($_POST['role']);
        $password = $_POST['password'];
        
        // Check if username exists
        $check = $conn->query("SELECT id FROM users WHERE username = '$username'");
        if ($check->num_rows > 0) {
            $error = 'Username already exists!';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, name, phone, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $hashedPassword, $name, $phone, $role);
            if ($stmt->execute()) {
                $message = 'User created successfully!';
            } else {
                $error = 'Error creating user';
            }
        }
    }
    
    if (isset($_POST['update_user'])) {
        $id = (int)$_POST['user_id'];
        $name = sanitize($_POST['name']);
        $phone = sanitize($_POST['phone']);
        $role = sanitize($_POST['role']);
        
        $conn->query("UPDATE users SET name = '$name', phone = '$phone', role = '$role' WHERE id = $id");
        $message = 'User updated successfully!';
    }
    
    if (isset($_POST['reset_password'])) {
        $id = (int)$_POST['user_id'];
        $newPassword = $_POST['new_password'];
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $id);
        if ($stmt->execute()) {
            $message = 'Password reset successfully!';
        }
    }
    
    if (isset($_POST['toggle_status'])) {
        $id = (int)$_POST['user_id'];
        $conn->query("UPDATE users SET is_active = NOT is_active WHERE id = $id AND id != " . $_SESSION['user_id']);
        $message = 'User status updated!';
    }
    
    if (isset($_POST['delete_user'])) {
        $id = (int)$_POST['user_id'];
        if ($id != $_SESSION['user_id']) {
            $conn->query("DELETE FROM users WHERE id = $id");
            $message = 'User deleted!';
        } else {
            $error = 'Cannot delete your own account!';
        }
    }
}

$users = $conn->query("SELECT * FROM users ORDER BY role, name");
$customers = $conn->query("SELECT * FROM customers ORDER BY name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - <?php echo $salonName; ?></title>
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
                    <a href="users.php" class="bg-white/20 px-3 py-2 rounded-lg text-sm">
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
                <a href="chairs.php" class="block hover:bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-chair mr-2"></i>Chairs</a>
                <a href="users.php" class="block bg-white/20 px-3 py-2 rounded-lg"><i class="fas fa-users mr-2"></i>Users</a>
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
            <!-- Add User Form -->
            <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
                <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-user-plus text-purple-500 mr-2"></i>Add Staff/Admin
                </h3>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm">Full Name *</label>
                        <input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm">Username *</label>
                        <input type="text" name="username" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm">Phone</label>
                        <input type="tel" name="phone" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm">Password *</label>
                        <input type="password" name="password" required minlength="6" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-1 text-sm">Role *</label>
                        <select name="role" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500 text-sm">
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <button type="submit" name="add_user" class="w-full bg-purple-600 text-white py-2 rounded-lg hover:bg-purple-700 text-sm">
                        <i class="fas fa-plus mr-1"></i> Create User
                    </button>
                </form>
            </div>

            <!-- Staff/Admin List -->
            <div class="lg:col-span-2 space-y-4 md:space-y-6">
                <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
                    <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                        <i class="fas fa-user-tie text-purple-500 mr-2"></i>Staff & Admins
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="text-left py-3 px-2 md:px-4">Name</th>
                                    <th class="text-left py-3 px-2 md:px-4">Username</th>
                                    <th class="text-left py-3 px-2 md:px-4">Role</th>
                                    <th class="text-left py-3 px-2 md:px-4">Status</th>
                                    <th class="text-left py-3 px-2 md:px-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($u = $users->fetch_assoc()): ?>
                                <tr class="border-t <?php echo !$u['is_active'] ? 'bg-gray-50 opacity-60' : ''; ?>">
                                    <td class="py-3 px-2 md:px-4 font-medium"><?php echo htmlspecialchars($u['name']); ?></td>
                                    <td class="py-3 px-2 md:px-4"><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td class="py-3 px-2 md:px-4">
                                        <span class="px-2 py-1 rounded text-xs <?php echo $u['role'] === 'admin' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'; ?>">
                                            <?php echo ucfirst($u['role']); ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-2 md:px-4">
                                        <?php if ($u['is_active']): ?>
                                            <span class="bg-green-100 text-green-700 px-2 py-1 rounded text-xs">Active</span>
                                        <?php else: ?>
                                            <span class="bg-red-100 text-red-700 px-2 py-1 rounded text-xs">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-2 md:px-4">
                                        <button onclick="resetPassword(<?php echo $u['id']; ?>, '<?php echo addslashes($u['name']); ?>')" class="text-orange-600 hover:text-orange-800 mr-2" title="Reset Password">
                                            <i class="fas fa-key"></i>
                                        </button>
                                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" name="toggle_status" class="text-blue-600 hover:text-blue-800 mr-2" title="Toggle Status">
                                                <i class="fas fa-toggle-<?php echo $u['is_active'] ? 'on' : 'off'; ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="inline" onsubmit="return confirm('Delete this user?')">
                                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" name="delete_user" class="text-red-600 hover:text-red-800" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <span class="text-gray-400 text-xs">(You)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Customers List -->
                <div class="bg-white rounded-xl shadow-lg p-4 md:p-6">
                    <h3 class="text-lg md:text-xl font-bold text-gray-800 mb-4">
                        <i class="fas fa-users text-green-500 mr-2"></i>Registered Customers
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="text-left py-3 px-2 md:px-4">Name</th>
                                    <th class="text-left py-3 px-2 md:px-4">Username</th>
                                    <th class="text-left py-3 px-2 md:px-4">Phone</th>
                                    <th class="text-left py-3 px-2 md:px-4">Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($customers->num_rows > 0): ?>
                                    <?php while ($c = $customers->fetch_assoc()): ?>
                                    <tr class="border-t">
                                        <td class="py-3 px-2 md:px-4 font-medium"><?php echo htmlspecialchars($c['name']); ?></td>
                                        <td class="py-3 px-2 md:px-4"><?php echo htmlspecialchars($c['username']); ?></td>
                                        <td class="py-3 px-2 md:px-4"><?php echo htmlspecialchars($c['phone']); ?></td>
                                        <td class="py-3 px-2 md:px-4"><?php echo date('d M Y', strtotime($c['created_at'])); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="py-4 text-center text-gray-500">No registered customers yet</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full p-6">
            <h3 class="text-xl font-bold mb-4"><i class="fas fa-key text-orange-500 mr-2"></i>Reset Password</h3>
            <p class="text-gray-600 mb-4">Reset password for: <strong id="resetUserName"></strong></p>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="user_id" id="resetUserId">
                <div>
                    <label class="block text-gray-700 mb-1 text-sm">New Password (min 6 characters)</label>
                    <input type="password" name="new_password" required minlength="6" class="w-full px-3 py-2 border rounded-lg">
                </div>
                <div class="flex gap-3">
                    <button type="submit" name="reset_password" class="flex-1 bg-orange-600 text-white py-2 rounded-lg hover:bg-orange-700">Reset Password</button>
                    <button type="button" onclick="closeResetModal()" class="flex-1 bg-gray-200 py-2 rounded-lg">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleNav() {
            document.getElementById('navMenu').classList.toggle('hidden');
        }
        
        function resetPassword(id, name) {
            document.getElementById('resetUserId').value = id;
            document.getElementById('resetUserName').textContent = name;
            document.getElementById('resetModal').classList.remove('hidden');
            document.getElementById('resetModal').classList.add('flex');
        }
        
        function closeResetModal() {
            document.getElementById('resetModal').classList.add('hidden');
            document.getElementById('resetModal').classList.remove('flex');
        }
    </script>
</body>
</html>
