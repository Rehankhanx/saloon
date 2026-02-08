<?php
require_once '../config/db.php';

$settings = getSettings();
$salonName = $settings['salon_name'] ?? 'Smart Salon';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $phone = sanitize($_POST['phone']);
    $email = sanitize($_POST['email']);
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Validation
    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } else {
        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM customers WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Username already exists';
        } else {
            // Check if phone exists
            $stmt = $conn->prepare("SELECT id FROM customers WHERE phone = ?");
            $stmt->bind_param("s", $phone);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = 'Phone number already registered';
            } else {
                // Create account
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO customers (username, password, name, phone, email) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $username, $hashedPassword, $name, $phone, $email);
                
                if ($stmt->execute()) {
                    $success = 'Account created successfully! You can now login.';
                } else {
                    $error = 'Error creating account. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo $salonName; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-purple-600 to-indigo-700 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl p-5 md:p-8 max-w-md w-full">
        <div class="text-center mb-6">
            <a href="../index.php" class="inline-flex items-center space-x-2 text-purple-600 mb-3">
                <i class="fas fa-cut text-2xl"></i>
                <span class="text-xl font-bold"><?php echo $salonName; ?></span>
            </a>
            <h2 class="text-xl md:text-2xl font-bold text-gray-800">Create Account</h2>
            <p class="text-gray-500 text-sm">Register to book appointments faster</p>
        </div>
        
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-4 text-sm">
            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-4 text-sm">
            <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
            <a href="login.php" class="underline font-medium ml-2">Login Now</a>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="space-y-3 md:space-y-4">
            <div>
                <label class="block text-gray-700 font-medium mb-1 text-sm">Full Name *</label>
                <input type="text" name="name" required
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500"
                    placeholder="Enter your full name"
                    value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
            </div>
            
            <div>
                <label class="block text-gray-700 font-medium mb-1 text-sm">Phone Number *</label>
                <input type="tel" name="phone" required
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500"
                    placeholder="03XX-XXXXXXX"
                    value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
            </div>
            
            <div>
                <label class="block text-gray-700 font-medium mb-1 text-sm">Email (Optional)</label>
                <input type="email" name="email"
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500"
                    placeholder="your@email.com"
                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            
            <div>
                <label class="block text-gray-700 font-medium mb-1 text-sm">Username *</label>
                <input type="text" name="username" required
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500"
                    placeholder="Choose a username"
                    value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-gray-700 font-medium mb-1 text-sm">Password *</label>
                    <input type="password" name="password" required minlength="6"
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500"
                        placeholder="Min 6 chars">
                </div>
                <div>
                    <label class="block text-gray-700 font-medium mb-1 text-sm">Confirm *</label>
                    <input type="password" name="confirm_password" required
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500"
                        placeholder="Confirm">
                </div>
            </div>
            
            <button type="submit" 
                class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-3 rounded-lg font-bold hover:opacity-90 transition">
                <i class="fas fa-user-plus mr-2"></i>Create Account
            </button>
        </form>
        
        <div class="mt-6 text-center text-sm">
            <p class="text-gray-600">
                Already have an account? 
                <a href="login.php" class="text-purple-600 font-medium hover:underline">Login</a>
            </p>
            <a href="../index.php" class="text-gray-500 hover:underline mt-2 inline-block">
                <i class="fas fa-arrow-left mr-1"></i> Book as Guest
            </a>
        </div>
    </div>
</body>
</html>
